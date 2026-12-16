<?php

declare(strict_types=1);

namespace App\Modules\Communication\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Communication\Http\Requests\SocialRelayMonitorRequest;
use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Internal read-only monitor: every collected comment from arrival at Core to the reply result. No actions. */
final class SocialRelayMonitorController extends Controller
{
    public const STATUSES = [
        'masuk' => 'Masuk ke ActStation', 'di_office' => 'Diambil Office', 'terjadwal' => 'Terjadwal kirim', 'dieksekusi' => 'Sedang dikirim n8n',
        'terkirim' => 'Terbalas', 'gagal' => 'Gagal', 'tidak_pasti' => 'Tidak pasti, cek manual',
    ];

    public const PLATFORMS = ['instagram' => 'Instagram', 'youtube' => 'YouTube', 'tiktok' => 'TikTok'];

    public const ALLOWED_SORTS = ['received_at', 'platform', 'username', 'status', 'commented_at', 'scheduled_for'];

    private const STATUS_BADGES = [
        'masuk' => 'secondary',
        'di_office' => 'info',
        'terjadwal' => 'primary',
        'dieksekusi' => 'warning',
        'terkirim' => 'success',
        'gagal' => 'danger',
        'tidak_pasti' => 'warning',
    ];

    private const PLATFORM_ICONS = [
        'instagram' => 'fab fa-instagram',
        'youtube' => 'fab fa-youtube',
        'tiktok' => 'fab fa-tiktok',
    ];

    public function index(SocialRelayMonitorRequest $request): View|JsonResponse
    {
        $filters = $request->validated();
        $base = DB::table('social_relay_traces');
        $counts = (clone $base)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        $sort = (string) ($filters['sort'] ?? 'received_at');
        if (! in_array($sort, self::ALLOWED_SORTS, true)) {
            $sort = 'received_at';
        }
        $direction = strtolower((string) ($filters['direction'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';
        $perPage = (int) ($filters['per_page'] ?? 25);

        $query = (clone $base)
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['platform'] ?? null, fn ($q, $platform) => $q->where('platform', $platform))
            ->when($filters['from'] ?? null, fn ($q, $from) => $q->where('received_at', '>=', $from.' 00:00:00'))
            ->when($filters['until'] ?? null, fn ($q, $until) => $q->where('received_at', '<=', $until.' 23:59:59'))
            ->when(trim((string) ($filters['search'] ?? '')) !== '', function ($q) use ($filters): void {
                // Texts are encrypted at rest; search covers public identifiers only.
                $term = ltrim(trim($filters['search']), '@');
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';
                $q->where(fn ($q) => $q->where('username', 'like', $like)->orWhere('comment_id', $term)->orWhere('media_id', $term)->orWhere('reply_id', $term));
            });

        $traces = $query
            ->orderBy($sort, $direction)
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $now = CarbonImmutable::now('UTC');
        $traces->getCollection()->transform(function (object $row) use ($now): object {
            foreach (['comment_text', 'reply_text', 'dm_text'] as $field) {
                try {
                    $row->{$field} = $row->{$field} === null ? null : Crypt::decryptString($row->{$field});
                } catch (DecryptException) {
                    $row->{$field} = null;
                }
            }

            $row->subscriber_verified = false;
            if ($row->platform === 'youtube' && isset($row->subscriber_verified_at, $row->received_at)) {
                try {
                    $at = CarbonImmutable::parse(Crypt::decryptString($row->subscriber_verified_at));
                    $row->subscriber_verified = $at->betweenIncluded($now->subDay(), $now)
                        && $at->lte(CarbonImmutable::parse($row->received_at));
                } catch (DecryptException|InvalidFormatException) {
                    // Unreadable evidence is not proof of non-subscription.
                }
            }
            unset($row->subscriber_verified_at);

            return $row;
        });

        if ($request->ajax() || $request->wantsJson()) {
            $formatWib = static fn (?string $at): ?string => $at
                ? Carbon::parse($at, 'UTC')->timezone('Asia/Jakarta')->format('d M H:i')
                : null;

            return response()->json([
                'data' => $traces->getCollection()->map(function (object $row) use ($formatWib): array {
                    $laneLabel = null;
                    if (! empty($row->lane)) {
                        $laneLabel = 'ke: balasan publik'.($row->lane === 'reply_dm' ? ' + DM' : '');
                    }

                    $subscriberLabel = null;
                    if ($row->platform === 'youtube') {
                        $subscriberLabel = $row->subscriber_verified
                            ? 'Subscriber terverifikasi'
                            : 'Status subscriber belum diketahui';
                    }

                    return [
                        'id' => $row->id,
                        'platform' => (string) $row->platform,
                        'platform_label' => self::PLATFORMS[$row->platform] ?? (string) $row->platform,
                        'platform_icon' => self::PLATFORM_ICONS[$row->platform] ?? 'fas fa-globe',
                        'account_ref' => (string) ($row->account_ref ?? ''),
                        'username' => $row->username ? (string) $row->username : null,
                        'permalink' => $row->permalink ? (string) $row->permalink : null,
                        'lane_label' => $laneLabel,
                        'comment_id' => (string) ($row->comment_id ?? ''),
                        'comment_text_limited' => Str::limit($row->comment_text ?? '—', 160),
                        'commented_at_wib' => $formatWib($row->commented_at ?? null) ?? '—',
                        'subscriber_label' => $subscriberLabel,
                        'reply_text_limited' => $row->reply_text ? Str::limit($row->reply_text, 160) : null,
                        'dm_text_limited' => $row->dm_text ? Str::limit($row->dm_text, 120) : null,
                        'status' => (string) $row->status,
                        'status_label' => self::STATUSES[$row->status] ?? (string) $row->status,
                        'status_badge_type' => self::STATUS_BADGES[$row->status] ?? 'secondary',
                        'scheduled_for_wib' => ($row->status === 'terjadwal' && ! empty($row->scheduled_for))
                            ? $formatWib($row->scheduled_for)
                            : null,
                        'reply_id' => $row->reply_id ? (string) $row->reply_id : null,
                        'error_code' => $row->error_code ? (string) $row->error_code : null,
                        'steps' => [
                            ['label' => 'Masuk ActStation', 'at_wib' => $formatWib($row->received_at ?? null)],
                            ['label' => 'Diambil Office', 'at_wib' => $formatWib($row->office_received_at ?? null)],
                            ['label' => 'Jadwal kirim', 'at_wib' => $formatWib($row->scheduled_for ?? null)],
                            ['label' => 'Dikirim n8n', 'at_wib' => $formatWib($row->claimed_at ?? null)],
                            ['label' => 'Hasil diterima', 'at_wib' => $formatWib($row->result_at ?? null)],
                        ],
                    ];
                })->values(),
                'current_page' => $traces->currentPage(),
                'last_page' => $traces->lastPage(),
                'per_page' => $traces->perPage(),
                'total' => $traces->total(),
                'from' => $traces->firstItem() ?? 0,
                'to' => $traces->lastItem() ?? 0,
            ]);
        }

        return view('admin.social-relay.index', [
            'traces' => $traces,
            'counts' => $counts,
            'filters' => $filters,
            'statuses' => self::STATUSES,
            'platforms' => self::PLATFORMS,
            'sort' => $sort,
            'direction' => $direction,
        ]);
    }
}
