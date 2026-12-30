<?php

declare(strict_types=1);

namespace App\Modules\Wedding\Services;

use App\Models\User;
use App\Modules\Wedding\Models\Wedding;
use App\Modules\Wedding\Models\WeddingInquiry;
use App\Modules\Wedding\Models\WeddingItem;
use App\Modules\Wedding\Models\WeddingPartner;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WeddingPlanner
{
    public function __construct(private WeddingAccess $access, private WeddingCatalog $catalog, private WeddingRecords $records, private WeddingGuests $guests, private WeddingBusiness $business) {}

    public function index(User $user): array
    {
        abort_unless($user->is_active, 403);
        $members = DB::table('wedding_members')->where('user_id', $user->id)->get()->keyBy('wedding_id');
        $events = Wedding::where('owner_id', $user->id)->orWhereIn('id', $members->keys())->latest('updated_at')->get(['id', 'owner_id', 'status', 'date', 'name', 'archived_at', 'revision'])
            ->map(function ($w) use ($members) {
                $m = $members->get($w->id);
                $w->role = $m?->role ?? 'owner';
                $w->pending = $m && ! $m->accepted_at;

                return $w;
            })->filter(fn ($w) => ! $w->archived_at || ($this->access->couple($w) && ! $w->pending))->values();

        return ['events' => $events, 'templates' => $this->catalog->active(), 'profile' => WeddingFields::profile()] + $this->business->dashboard($user);
    }

    public function create(User $user, array $v): array
    {
        abort_unless($v['action'] === 'create', 422);
        WeddingAccess::check((bool) WeddingOperations::settings()->creation, 'Pembuatan pernikahan baru sedang ditutup.');

        return DB::transaction(function () use ($user, $v) {
            $w = Wedding::create(['owner_id' => $user->id, 'name' => $v['name'], 'date' => $v['data']['date'] ?? null, 'details' => $v['data'], 'slug' => Str::lower(Str::random(18)), 'status' => 'draft']);
            $this->catalog->initialize($w, isset($v['package']) ? (int) $v['package'] : null);
            WeddingAccess::log('create', $w->id);

            return ['id' => $w->id];
        });
    }

    public function show(User $u, string $id): array
    {
        $w = Wedding::findOrFail($id);
        $m = $this->access->member($w, $u);
        $couple = $this->access->couple($m);
        $rows = $this->records->rows($w, $m, $u);
        $kinds = $this->access->kinds($m, $w);
        $out = ['role' => $m->role, 'scope' => $m->scope, 'items' => $rows, 'fields' => Arr::only(WeddingFields::items(), $kinds),
            'event' => $couple ? $w : $w->only(['id', 'name', 'date', 'status', 'revision']), 'me' => $u->id];
        if (! $couple) {
            return $out;
        }
        $members = DB::table('wedding_members as m')->join('users as u', 'u.id', '=', 'm.user_id')->where('m.wedding_id', $id)->get(['m.id', 'm.role', 'm.scope', 'm.accepted_at', 'u.name']);

        return $out + ['tickets' => $m->role === 'owner' ? DB::table('wedding_tickets')->where('wedding_id', $id)->latest('id')->get() : [],
            'members' => $members, 'templates' => $this->catalog->active(), 'profile' => WeddingFields::profile(),
            'activity' => DB::table('wedding_logs')->where('wedding_id', $id)->latest('id')->limit(40)->get(),
            'directory' => WeddingPartner::whereStatus('approved')->get(['id', 'kind', 'name', 'data']),
            'orders' => WeddingInquiry::whereWeddingId($id)->latest()->get()];
    }

    public function product(User $user, string $id, int $item, string $slot): string
    {
        $w = Wedding::findOrFail($id);
        abort_unless($this->access->couple($this->access->member($w, $user)), 403);

        return $this->catalog->follow($w, $item, $slot);
    }

    public function update(User $u, string $id, array $v): array
    {
        DB::transaction(function () use ($u, $id, $v) {
            $w = Wedding::lockForUpdate()->findOrFail($id);
            $a = $v['action'];
            if (in_array($a, ['accept', 'refuse'], true)) {
                abort_if($w->archived_at || $w->status === 'cancelled', 403);
                $invite = DB::table('wedding_members')->where('wedding_id', $id)->where('user_id', $u->id)->whereNull('accepted_at');
                abort_unless($a === 'accept' ? $invite->update(['accepted_at' => now()]) : $invite->delete(), 403);
            } else {
                $m = $this->access->member($w, $u);
                abort_if((int) $v['revision'] !== $w->revision, 409, 'Ada perubahan baru. Muat ulang sebelum melanjutkan.');
                abort_if(($w->archived_at || $w->status === 'cancelled') && $a !== 'status', 403);
                match ($a) {
                    'ticket' => WeddingOperations::ticket($w, $m, $v),
                    'status' => $this->status($w, $m, $v['status']),
                    'invite','revoke' => $this->team($w, $m, $v),
                    'profile','publish' => $this->profile($w, $m, $v),
                    'scenario' => $this->access->couple($m) ? $this->catalog->scenario($w, $u->id, $v) : abort(403),
                    'gifts' => $this->access->couple($m) ? $this->catalog->gifts($w, $v['ids'], $u->id) : abort(403),
                    'guestImport' => $this->importGuests($w, $u, $m, $v),
                    'item','remove','restoreItem','resetPass' => $this->records->change($w, $m, $u, $v),
                    'control' => $this->records->control($w, $m, $v),
                    'checkin' => $this->guests->checkin($w, $m, $v),
                    'request','book','decline' => $m->role === 'owner' ? $this->business->order($w, $u, $v) : abort(403),
                    default => abort(422)
                };
            }
            $w->increment('revision');
            WeddingAccess::log($a.' '.($v['kind'] ?? $v['status'] ?? $v['mode'] ?? '').(isset($v['id']) ? ' #'.$v['id'] : ''), $id);
        });

        return $v['action'] === 'refuse' ? ['refused' => true] : $this->show($u, $id);
    }

    private function importGuests(Wedding $w, User $u, object $m, array $v): void
    {
        abort_unless($this->access->couple($m), 403);
        $seen = WeddingItem::whereWeddingId($w->id)->whereKind('guest')->get()->mapWithKeys(fn ($g) => [mb_strtolower($g->name.'|'.$g->data['session'].'|'.($g->data['contact'] ?? '')) => true])->all();
        foreach ($v['rows'] as $row) {
            $key = mb_strtolower($row['name'].'|'.$row['session'].'|'.($row['contact'] ?? ''));
            WeddingAccess::check(! isset($seen[$key]), 'Ada tamu ganda di sesi yang sama. Periksa nama dan kontak.');
            $seen[$key] = true;
            $this->records->change($w, $m, $u, ['action' => 'item', 'kind' => 'guest', 'name' => $row['name'], 'data' => Arr::except($row, 'name')]);
        }
    }

    private function status(Wedding $w, object $m, string $status): void
    {
        abort_unless($m->role === 'owner', 403);
        if ($status === 'restore') {
            WeddingAccess::check((bool) $w->archived_at, 'Acara belum diarsipkan.');
            $w->archived_at = null;
        } else {
            abort_if($w->archived_at, 403);
            if ($status === 'archive') {
                $w->archived_at = now();
            } else {
                $w->status = $status;
            }
        }
        if ($w->archived_at || ! in_array($w->status, ['planning', 'ready', 'live'], true)) {
            $w->published = false;
        }
        if ($status === 'restore' && $w->status === 'live') {
            $w->status = 'ready';
        }
        if ($w->archived_at || $w->status !== 'live') {
            foreach (WeddingItem::whereWeddingId($w->id)->whereKind('run')->get() as $r) {
                $d = $r->data;
                if (! empty($d['started'])) {
                    $r->update(['data' => array_replace($d, ['mode' => 'pause', 'elapsed' => ($d['elapsed'] ?? 0) + max(0, time() - $d['started']), 'started' => null])]);
                }
            }
        }
        if ($w->archived_at || $status === 'cancelled') {
            DB::table('wedding_members')->where('wedding_id', $w->id)->where(fn ($q) => $q->where('role', '!=', 'partner')->orWhereNull('accepted_at'))->delete();
        }
        $w->save();
    }

    private function team(Wedding $w, object $m, array $v): void
    {
        abort_unless($m->role === 'owner', 403);
        $members = DB::table('wedding_members')->where('wedding_id', $w->id);
        if ($v['action'] === 'revoke') {
            abort_unless($members->where('id', $v['id'])->delete(), 404);

            return;
        }
        WeddingAccess::check((clone $members)->count() < WeddingOperations::settings()->team_limit, 'Batas anggota pernikahan tercapai.');
        $target = User::where('email', $v['email'])->where('is_active', true)->first();
        WeddingAccess::check($target && $target->id !== $w->owner_id && $target->roles->whereIn('panel_access', ['external', 'both'])->isNotEmpty(), 'Gunakan email akun panel aktif lain.');
        WeddingAccess::check(! (clone $members)->where('user_id', $target->id)->exists(), 'Akun sudah diundang.');
        WeddingAccess::check($v['role'] !== 'partner' || ! (clone $members)->where('role', 'partner')->exists(), 'Sudah ada pasangan.');
        $members->insert(['wedding_id' => $w->id, 'user_id' => $target->id, 'role' => $v['role'], 'scope' => $v['scope'] ?? null, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function profile(Wedding $w, object $m, array $v): void
    {
        abort_unless($this->access->couple($m), 403);
        if ($v['action'] === 'publish') {
            abort_unless($m->role === 'owner', 403);
            WeddingAccess::check(! $v['published'] || WeddingOperations::settings()->publishing, 'Publikasi baru sedang ditutup.');
            WeddingAccess::check(! $v['published'] || (! $w->suspension && in_array($w->status, ['planning', 'ready', 'live'], true)), 'Mulai persiapan dahulu dan pastikan publikasi tidak ditangguhkan.');
            WeddingAccess::check(! Wedding::where('slug', $v['slug'])->where('id', '!=', $w->id)->exists(), 'Alamat ini sudah digunakan.');
            $w->update(Arr::only($v, ['published', 'slug']));

            return;
        }
        if ($m->role !== 'owner') {
            $v['data']['reminders'] = $w->details['reminders'] ?? false;
        }
        if (empty($w->details['budget']) && ! empty($v['data']['budget']) && ! WeddingItem::whereWeddingId($w->id)->whereKind('budget')->exists() && $this->catalog->active()->where('kind', 'budget')->sum(fn ($t) => (int) $t->data['percent']) === 100) {
            $this->catalog->scenario($w, $w->owner_id, ['name' => 'Awal', 'amount' => $v['data']['budget']]);
        }
        $date = $v['data']['date'] ?? null;
        if ($date !== $w->date) {
            foreach (WeddingItem::whereWeddingId($w->id)->whereKind('task')->get() as $task) {
                $d = $task->data;
                if (isset($d['offset']) && $d['status'] !== 'Selesai') {
                    $d['date'] = $date ? CarbonImmutable::parse($date)->addDays((int) $d['offset'])->toDateString() : null;
                    $task->update(['data' => $d]);
                }
            }
        }
        $w->update(['details' => $v['data'], 'name' => $v['name'], 'date' => $date]);
    }
}
