<?php

declare(strict_types=1);

namespace App\Modules\Event\Http\Controllers\Panel;

use App\Contracts\CommunityLookup;
use App\Contracts\EmailDelivery;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Community\Models\Document;
use App\Modules\Event\Exceptions\RosterValidationException;
use App\Modules\Event\Models\Event;
use App\Modules\Event\Models\EventCategory;
use App\Modules\Event\Models\EventParticipant;
use App\Modules\Event\Models\RegistrationDraft;
use App\Modules\Event\Services\EventCommitteeAccess;
use App\Modules\Event\Services\RosterValidator;
use App\Modules\Event\Services\TeamPersonnelRoster;
use App\Modules\MasterData\Models\DocumentType;
use App\Modules\Payment\Models\Transaction;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

class OrganizerTeamController extends Controller
{
    public function __construct(
        private readonly RosterValidator $rosterValidator,
        private readonly CommunityLookup $communityLookup,
    ) {}

    public function index(Request $request, Event $event): View|JsonResponse
    {
        $this->authorizeOrganizer($event);

        $activeTab = (string) $request->input('tab', 'registered');
        if (! in_array($activeTab, ['registered', 'drafts'], true)) {
            $activeTab = 'registered';
        }

        $workspace = $request->routeIs('admin.*') ? 'admin' : 'organizer';
        $workspaceRoutePrefix = $workspace === 'admin' ? 'admin.events.workspace.' : 'panel.organizer.';
        $filters = $request->only(['category_id', 'status', 'search', 'sort', 'direction']);
        $search = trim((string) $request->input('search', ''));
        $perPage = max(5, min(100, (int) $request->input('per_page', 10)));

        $draftsQuery = RegistrationDraft::query()
            ->where('event_id', $event->id)
            ->whereNull('participant_id')
            ->with(['user', 'category']);

        if ($request->filled('category_id')) {
            $draftsQuery->where('event_category_id', $request->input('category_id'));
        }

        if ($activeTab === 'drafts') {
            if ($request->input('status') === 'draft_expired') {
                $draftsQuery->where('expires_at', '<=', now());
            } elseif ($request->input('status') === 'draft_active') {
                $draftsQuery->unexpired();
            }
        }

        $draftSort = (string) $request->input('sort', 'created_at');
        $draftDirection = strtolower((string) $request->input('direction', 'desc')) === 'asc' ? 'asc' : 'desc';
        $allowedDraftSorts = ['team_name', 'category', 'community', 'members_count', 'status', 'created_at', 'expires_at', 'updated_at'];
        if (! in_array($draftSort, $allowedDraftSorts, true)) {
            $draftSort = 'created_at';
        }

        $draftDirectSorts = ['created_at', 'expires_at', 'updated_at'];
        $needsPhpDraftFiltering = ($activeTab === 'drafts' && $search !== '')
            || ($activeTab === 'drafts' && ! in_array($draftSort, $draftDirectSorts, true));

        $draftCommunities = [];

        if ($needsPhpDraftFiltering) {
            $allDrafts = $draftsQuery->get();

            $draftCommunityIds = $allDrafts->pluck('community_id')->filter()->unique()->all();
            foreach ($draftCommunityIds as $cid) {
                $draftCommunities[$cid] = $this->communityLookup->find((int) $cid);
            }

            if ($search !== '') {
                $needle = mb_strtolower($search);
                $allDrafts = $allDrafts->filter(function (RegistrationDraft $d) use ($needle, $draftCommunities): bool {
                    $payload = $d->safePayload();
                    $teamName = (string) ($payload['team_name'] ?? '');
                    $contactPerson = (string) ($payload['contact_person'] ?? $d->user?->name ?? '');
                    $contactPhone = (string) ($payload['contact_phone'] ?? $d->user?->phone_number ?? '');
                    $communityName = (string) ($draftCommunities[$d->community_id]?->name ?? '');
                    $categoryName = (string) ($d->category?->name ?? '');
                    $userName = (string) ($d->user?->name ?? '');
                    $userEmail = (string) ($d->user?->email ?? '');

                    $haystack = mb_strtolower(implode(' ', [
                        (string) $d->id,
                        $teamName,
                        $contactPerson,
                        $contactPhone,
                        $communityName,
                        $categoryName,
                        $userName,
                        $userEmail,
                    ]));

                    return str_contains($haystack, $needle);
                })->values();
            }

            $allDrafts = $allDrafts->sortBy(function (RegistrationDraft $d) use ($draftSort, $draftCommunities): mixed {
                $payload = $d->safePayload();

                return match ($draftSort) {
                    'team_name' => mb_strtolower((string) ($payload['team_name'] ?? 'Tanpa Nama')),
                    'category' => mb_strtolower((string) ($d->category?->name ?? '')),
                    'community' => mb_strtolower((string) ($draftCommunities[$d->community_id]?->name ?? 'Komunitas #'.$d->community_id)),
                    'members_count' => count((array) ($payload['members'] ?? [])),
                    'status' => $d->isExpired() ? 1 : 0,
                    'expires_at' => $d->expires_at?->getTimestamp() ?? 0,
                    'updated_at' => $d->updated_at?->getTimestamp() ?? 0,
                    default => $d->created_at?->getTimestamp() ?? 0,
                };
            }, SORT_REGULAR, $draftDirection === 'desc')->values();

            $currentDraftPage = max(1, (int) $request->input('drafts_page', $request->input('page', 1)));
            $totalDrafts = $allDrafts->count();
            $pageItems = $allDrafts->forPage($currentDraftPage, $perPage)->values();

            $drafts = new LengthAwarePaginator(
                $pageItems,
                $totalDrafts,
                $perPage,
                $currentDraftPage,
                [
                    'path' => $request->url(),
                    'pageName' => 'drafts_page',
                    'query' => $request->query(),
                ]
            );
        } else {
            $draftsQuery->orderBy($draftSort, $draftDirection);
            $drafts = $draftsQuery->paginate($perPage, ['*'], 'drafts_page')->withQueryString();

            $draftCommunityIds = $drafts->pluck('community_id')->filter()->unique()->all();
            foreach ($draftCommunityIds as $cid) {
                $draftCommunities[$cid] = $this->communityLookup->find((int) $cid);
            }
        }

        if (($request->ajax() || $request->wantsJson()) && $activeTab === 'drafts') {
            $committeeAccess = app(EventCommitteeAccess::class);
            $canCancelDrafts = $workspace === 'admin'
                || $committeeAccess->allows($event, Auth::user(), 'teams.review')
                || $committeeAccess->owner($event, Auth::user());

            return response()->json([
                'data' => $drafts->getCollection()->map(function (RegistrationDraft $d) use ($event, $workspaceRoutePrefix, $draftCommunities, $canCancelDrafts): array {
                    $payload = $d->safePayload();
                    $teamName = (string) ($payload['team_name'] ?? 'Tanpa Nama');
                    $comm = $draftCommunities[$d->community_id] ?? null;
                    $contactPerson = (string) ($payload['contact_person'] ?? $d->user?->name ?? '-');
                    $contactPhone = (string) ($payload['contact_phone'] ?? $d->user?->phone_number ?? '-');
                    $members = (array) ($payload['members'] ?? []);
                    $isExpired = $d->isExpired();
                    $waDigits = ($contactPhone !== '' && $contactPhone !== '-')
                        ? (string) preg_replace('/[^0-9]/', '', $contactPhone)
                        : '';

                    return [
                        'id' => (string) $d->id,
                        'id_short' => substr((string) $d->id, 0, 8),
                        'team_name' => $teamName,
                        'inspection_url' => route($workspaceRoutePrefix.'teams.inspection.show', [
                            'event' => $event->id,
                            'kind' => 'draft',
                            'id' => $d->id,
                        ]),
                        'assist_url' => $canCancelDrafts ? route($workspaceRoutePrefix.'teams.drafts.assist.show', [
                            'event' => $event->id,
                            'draft' => $d->id,
                        ]) : null,
                        'can_assist' => $canCancelDrafts,
                        'cancel_url' => $canCancelDrafts ? route($workspaceRoutePrefix.'teams.drafts.destroy', [
                            'event' => $event->id,
                            'draft' => $d->id,
                        ]) : null,
                        'can_cancel' => $canCancelDrafts,
                        'community_missing' => $comm === null,
                        'category_name' => (string) ($d->category?->name ?? '-'),
                        'community_name' => (string) ($comm?->name ?? 'Komunitas #'.$d->community_id),
                        'user_name' => (string) ($d->user?->name ?? '-'),
                        'user_email' => (string) ($d->user?->email ?? ''),
                        'contact_person' => $contactPerson,
                        'contact_phone' => $contactPhone,
                        'wa_digits' => $waDigits,
                        'wa_url' => $waDigits !== '' ? 'https://wa.me/'.$waDigits : null,
                        'wa_follow_up_url' => $waDigits !== ''
                            ? 'https://wa.me/'.$waDigits.'?text='.urlencode('Halo '.$contactPerson.', kami dari panitia '.$event->title.' ingin menanyakan kelanjutan pendaftaran tim '.$teamName.'.')
                            : null,
                        'members_count' => count($members),
                        'is_expired' => $isExpired,
                        'status_label' => $isExpired ? 'Kadaluarsa' : 'Sedang Mengisi',
                        'status_badge_type' => $isExpired ? 'danger' : 'warning',
                        'created_at_formatted' => $d->created_at?->format('d M Y H:i') ?? '-',
                        'expires_at_formatted' => $d->expires_at?->format('d M Y H:i'),
                    ];
                })->values(),
                'current_page' => $drafts->currentPage(),
                'last_page' => $drafts->lastPage(),
                'per_page' => $drafts->perPage(),
                'total' => $drafts->total(),
                'from' => $drafts->firstItem() ?? 0,
                'to' => $drafts->lastItem() ?? 0,
            ]);
        }

        $query = EventParticipant::query()
            ->where('event_id', $event->id)
            ->with(['category', 'members.user', 'paymentVerifiedBy']);

        if ($request->filled('category_id')) {
            $query->where('event_category_id', $request->input('category_id'));
        }

        if ($activeTab === 'registered') {
            if ($request->filled('status')) {
                $query->where('status', $request->input('status'));
            }

            if ($search !== '') {
                $query->where(function ($q) use ($search): void {
                    $q->where('team_name', 'like', '%'.$search.'%')
                        ->orWhere('contact_person', 'like', '%'.$search.'%')
                        ->orWhere('contact_phone', 'like', '%'.$search.'%')
                        ->orWhereHas('category', fn ($cq) => $cq->where('name', 'like', '%'.$search.'%'));
                });
            }
        }

        $participantSort = (string) $request->input('sort', 'registered_at');
        $participantDirection = strtolower((string) $request->input('direction', 'desc')) === 'asc' ? 'asc' : 'desc';
        $allowedParticipantSorts = ['team_name', 'registered_at', 'status', 'payment_channel'];
        if ($activeTab === 'registered' && in_array($participantSort, $allowedParticipantSorts, true)) {
            $query->orderBy($participantSort, $participantDirection);
        } else {
            $query->latest('registered_at');
        }

        $participants = $query->paginate(20)->withQueryString();
        $categories = $event->categories;

        $paidParticipantIds = DB::table('transactions')
            ->where('payable_type', 'event_participant')
            ->where('status', 'paid')
            ->whereIn('payable_id', $participants->pluck('id'))
            ->pluck('payable_id')
            ->all();

        $allReferencedCodes = $categories->flatMap(fn ($c) => (array) ($c->required_documents ?? []))
            ->unique()
            ->filter()
            ->values()
            ->all();

        $participantDocumentTypes = DocumentType::query()
            ->where(function ($q) use ($allReferencedCodes): void {
                $q->where('is_active', true);
                if (! empty($allReferencedCodes)) {
                    $q->orWhereIn('code', $allReferencedCodes);
                }
            })
            ->orderBy('sort_order')
            ->get()
            ->keyBy('code');

        $currentParticipantIds = $participants->pluck('id')->all();
        $allMemberUserIds = $participants->flatMap(fn ($p) => $p->members->pluck('user_id'))
            ->unique()
            ->map(fn ($id): int => (int) $id)
            ->all();

        $allPageDocs = collect();
        if (! empty($currentParticipantIds) || ! empty($allMemberUserIds)) {
            $allPageDocs = Document::query()
                ->where(function ($q) use ($currentParticipantIds, $allMemberUserIds): void {
                    if (! empty($currentParticipantIds)) {
                        $q->where(function ($teamQ) use ($currentParticipantIds): void {
                            $teamQ->where('documentable_type', EventParticipant::class)
                                ->whereIn('documentable_id', $currentParticipantIds);
                        });
                    }
                    if (! empty($allMemberUserIds)) {
                        $q->orWhere(function ($athQ) use ($allMemberUserIds): void {
                            $athQ->where('documentable_type', User::class)
                                ->whereIn('documentable_id', $allMemberUserIds);
                        });
                    }
                })
                ->get();
        }

        $participantDocuments = [];

        foreach ($participants as $participant) {
            $actualSubtype = '';
            if ($participant->community_id) {
                $communitySummary = $this->communityLookup->find((int) $participant->community_id);
                $actualSubtype = (string) ($communitySummary?->subtype ?? '');
            }

            $reqDocs = $participant->category?->required_documents ?? [];
            $applicableTeamCodes = [];
            $applicableAthleteCodes = [];

            foreach ($reqDocs as $docCode) {
                $dt = $participantDocumentTypes->get($docCode);
                if ($dt && (empty($actualSubtype) || $dt->appliesToEntity($actualSubtype))) {
                    if ($dt->scope === 'team') {
                        $applicableTeamCodes[] = $docCode;
                    } elseif ($dt->scope === 'athlete') {
                        $applicableAthleteCodes[] = $docCode;
                    }
                }
            }

            $pMemberIds = $participant->members->pluck('user_id')->map(fn ($id): int => (int) $id)->all();

            $pDocs = $allPageDocs->filter(function ($doc) use ($participant, $applicableTeamCodes, $applicableAthleteCodes, $pMemberIds): bool {
                if ($doc->documentable_type === EventParticipant::class && (int) $doc->documentable_id === (int) $participant->id) {
                    return in_array($doc->category, $applicableTeamCodes, true);
                }
                if ($doc->documentable_type === User::class && in_array((int) $doc->documentable_id, $pMemberIds, true)) {
                    return in_array($doc->category, $applicableAthleteCodes, true);
                }

                return false;
            })->values();

            $participantDocuments[$participant->id] = $pDocs;
        }

        return view('panel.organizer.teams.index', compact(
            'event',
            'participants',
            'categories',
            'workspace',
            'paidParticipantIds',
            'participantDocuments',
            'participantDocumentTypes',
            'drafts',
            'draftCommunities',
            'activeTab',
            'filters',
            'draftSort',
            'draftDirection',
        ));
    }

    public function downloadDocument(Event $event, EventParticipant $participant, int $document): StreamedResponse
    {
        $this->authorizeOrganizer($event);
        $this->authorizeParticipant($event, $participant);

        $participant->loadMissing(['category', 'members']);
        $category = $participant->category;
        abort_unless($category, 404, 'Kategori tidak ditemukan.');

        /** @var Document|null $doc */
        $doc = Document::query()->find($document);
        abort_unless($doc, 404, 'Berkas tidak ditemukan.');

        // Private files only
        abort_if((bool) $doc->is_public, 403, 'Akses ditolak: bukan berkas privat.');

        // Scope check: must belong to participant or roster member
        $memberIds = $participant->members->pluck('user_id')->map(fn ($id): int => (int) $id)->all();
        $isTeamDoc = $doc->documentable_type === EventParticipant::class && (int) $doc->documentable_id === (int) $participant->id;
        $isAthleteDoc = $doc->documentable_type === User::class && in_array((int) $doc->documentable_id, $memberIds, true);

        abort_unless($isTeamDoc || $isAthleteDoc, 403, 'Akses ditolak: berkas tidak terikat dengan tim ini.');

        // Scope doc code: must be a required applicable document for this category and entity
        $requiredDocuments = $category->required_documents ?? [];
        abort_unless(in_array($doc->category, $requiredDocuments, true), 403, 'Akses ditolak: jenis dokumen tidak termasuk persyaratan kategori.');

        $docType = DocumentType::query()->where('code', $doc->category)->first();
        abort_unless($docType, 404, 'Jenis dokumen tidak ditemukan.');

        $actualSubtype = '';
        if ($participant->community_id) {
            $communitySummary = $this->communityLookup->find((int) $participant->community_id);
            $actualSubtype = (string) ($communitySummary?->subtype ?? '');
        }

        if (! empty($actualSubtype)) {
            abort_unless($docType->appliesToEntity($actualSubtype), 403, 'Akses ditolak: dokumen tidak berlaku untuk entitas ini.');
        }

        if ($isTeamDoc) {
            abort_unless($docType->scope === 'team', 403, 'Akses ditolak: scope dokumen tidak sesuai tim.');
        } else {
            abort_unless($docType->scope === 'athlete', 403, 'Akses ditolak: scope dokumen tidak sesuai atlet.');
        }

        $filePath = (string) $doc->file_path;
        abort_if(empty($filePath), 404, 'Berkas fisik tidak ditemukan.');

        $name = $doc->name ?? $doc->category;

        if (Storage::disk('local')->exists($filePath)) {
            return Storage::disk('local')->download($filePath, $name);
        }

        if (Storage::disk('public')->exists($filePath)) {
            return Storage::disk('public')->download($filePath, $name);
        }

        abort(404, 'Berkas fisik tidak ditemukan.');
    }

    public function verify(Event $event, EventParticipant $participant): RedirectResponse
    {
        $this->authorizeOrganizer($event);
        $this->authorizeParticipant($event, $participant);

        return DB::transaction(function () use ($event, $participant): RedirectResponse {
            $event = Event::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();
            EventCategory::query()->whereKey($participant->event_category_id)->lockForUpdate()->firstOrFail();
            $participant = EventParticipant::query()->whereKey($participant->id)->lockForUpdate()->firstOrFail();
            $participant->loadMissing(['category', 'members']);

            $category = $participant->category;
            abort_unless($category, 422, 'Kategori peserta tidak ditemukan.');

            if (! in_array($participant->status, ['registered', 'revision_needed', 'verified'], true)
                && ! ($category->registration_flow === 'screening_first' && $participant->status === 'waiting_list')) {
                return back()->with('error', 'Status pendaftaran ini tidak dapat diverifikasi.');
            }
            $hasFee = (float) $category->registration_fee > 0;
            $flow = (string) $category->registration_flow;

            if ($participant->members->isEmpty()) {
                return back()->with('error', 'Roster peserta belum tersedia dan tidak dapat diverifikasi.');
            }

            try {
                $this->rosterValidator->validate($participant, $participant->members->map(fn ($member): array => [
                    'user_id' => (int) $member->user_id,
                    'jersey_number' => $member->jersey_number,
                    'is_captain' => (bool) $member->is_captain,
                    'position' => $member->position,
                    'team_role' => $member->team_role,
                ])->all());
            } catch (RosterValidationException $exception) {
                return back()->withErrors($exception->errors())->with('error', 'Roster tidak lolos validasi kategori.');
            }

            $personnelEvent = clone $event;
            $personnelEvent->personnel_requirements = $participant->personnel_requirements ?? [];
            app(TeamPersonnelRoster::class)->validate($personnelEvent, (int) $participant->community_id, $participant->personnel()->get(['user_id', 'role_id'])->toArray());

            $requiredDocuments = $category->required_documents ?? [];
            if (! empty($requiredDocuments)) {
                $documentTypes = DocumentType::query()->whereIn('code', $requiredDocuments)->get()->keyBy('code');

                foreach ($requiredDocuments as $docCode) {
                    if (! $documentTypes->has($docCode)) {
                        return back()->with('error', "Jenis dokumen [{$docCode}] tidak valid atau tidak terdaftar di sistem.");
                    }
                }

                $actualSubtype = '';
                if ($participant->community_id) {
                    $communitySummary = $this->communityLookup->find((int) $participant->community_id);
                    $actualSubtype = (string) ($communitySummary?->subtype ?? '');
                }

                $applicableRequiredDocs = [];
                foreach ($requiredDocuments as $docCode) {
                    $docMeta = $documentTypes->get($docCode);
                    if (! in_array($docMeta->scope, ['team', 'athlete'], true)) {
                        return back()->with('error', "Scope dokumen [{$docCode}] tidak valid.");
                    }

                    if (empty($actualSubtype) || $docMeta->appliesToEntity($actualSubtype)) {
                        $applicableRequiredDocs[] = $docCode;
                    }
                }

                if (! empty($applicableRequiredDocs)) {
                    $memberIds = $participant->members->pluck('user_id')->map(fn ($id): int => (int) $id)->all();

                    $athleteDocuments = Document::query()
                        ->where('documentable_type', User::class)
                        ->whereIn('documentable_id', $memberIds)
                        ->whereIn('category', $applicableRequiredDocs)
                        ->where('status', 'verified')
                        ->get()
                        ->filter(fn (Document $d) => ! empty($d->file_path) && (Storage::disk('local')->exists($d->file_path) || Storage::disk('public')->exists($d->file_path)));

                    $teamDocuments = Document::query()
                        ->where('documentable_type', EventParticipant::class)
                        ->where('documentable_id', $participant->id)
                        ->whereIn('category', $applicableRequiredDocs)
                        ->where('status', 'verified')
                        ->get()
                        ->filter(fn (Document $d) => ! empty($d->file_path) && (Storage::disk('local')->exists($d->file_path) || Storage::disk('public')->exists($d->file_path)));

                    foreach ($applicableRequiredDocs as $documentCode) {
                        $docMeta = $documentTypes->get($documentCode);
                        if ($docMeta->scope === 'team') {
                            if (! $teamDocuments->contains('category', $documentCode)) {
                                return back()->with('error', "Dokumen tim [{$documentCode}] belum diverifikasi atau berkas fisik tidak ditemukan.");
                            }

                            continue;
                        }

                        if ($docMeta->scope === 'athlete') {
                            $coveredMembers = $athleteDocuments->where('category', $documentCode)->pluck('documentable_id')->map(fn ($id): int => (int) $id);
                            if ($coveredMembers->unique()->count() !== count(array_unique($memberIds))) {
                                return back()->with('error', "Dokumen atlet [{$documentCode}] belum diverifikasi untuk seluruh roster.");
                            }

                            continue;
                        }
                    }
                }
            }

            if ($flow === 'screening_first') {
                $categoryFull = $category->max_teams !== null && $category->participants()->occupyingSlot()->whereKeyNot($participant->id)->count() >= $category->max_teams;
                $eventFull = $event->max_participants !== null && $event->participants()->occupyingSlot()->whereKeyNot($participant->id)->count() >= $event->max_participants;
                if ($categoryFull || $eventFull) {
                    if ($category->enable_waiting_list) {
                        $participant->update(['status' => 'waiting_list', 'waiting_list_order' => (int) $category->participants()->where('status', 'waiting_list')->max('waiting_list_order') + 1]);

                        return back()->with('success', 'Berkas lolos verifikasi, tetapi kuota penuh. Tim masuk daftar tunggu tanpa tagihan.');
                    }

                    return back()->with('error', 'Kuota peserta lolos verifikasi sudah penuh. Pengajuan belum mengambil slot.');
                }
            }

            if ($flow === 'screening_first' && $hasFee && in_array($participant->status, ['registered', 'revision_needed', 'waiting_list'], true)) {
                $hours = (int) ($category->payment_time_limit_hours ?? 24);
                $deadline = now()->addHours($hours);
                if ($event->starts_at !== null && $deadline->greaterThan($event->starts_at)) {
                    $deadline = $event->starts_at->copy();
                }

                if ($deadline->lessThanOrEqualTo(now())) {
                    return back()->with('error', 'Tenggat pembayaran sudah melewati waktu mulai event.');
                }

                DB::transaction(function () use ($participant, $category, $deadline): void {
                    $participant->update([
                        'status' => 'pending_payment',
                        'payment_deadline_at' => $deadline,
                        'waiting_list_order' => null,
                        'revision_notes' => null,
                    ]);

                    Transaction::firstOrCreate(
                        ['payable_type' => 'event_participant', 'payable_id' => $participant->id],
                        [
                            'user_id' => $participant->user_id,
                            'invoice_number' => 'INV-REG-'.strtoupper(Str::random(8)),
                            'type' => 'registration',
                            'amount' => $category->registration_fee,
                            'fee' => 0.00,
                            'total' => $category->registration_fee,
                            'status' => 'pending',
                            'expired_at' => $deadline,
                        ]
                    );
                });

                return back()->with('success', "Berkas tim [{$participant->team_name}] lolos verifikasi. Invoice berlaku {$hours} jam dan tidak melewati waktu mulai event.");
            }

            if ($hasFee) {
                $paid = Transaction::query()
                    ->where('payable_type', 'event_participant')
                    ->where('payable_id', $participant->id)
                    ->where('status', 'paid')
                    ->exists();
                if (! $paid) {
                    return back()->with('error', 'Pendaftaran berbayar belum dapat dikonfirmasi sebelum pembayaran lunas.');
                }
            }

            $participant->update(['status' => 'confirmed', 'revision_notes' => null, 'waiting_list_order' => null]);

            return back()->with('success', "Tim [{$participant->team_name}] berhasil diverifikasi dan roster resmi terkunci (Roster Lock).");
        });
    }

    public function requestRevision(Request $request, Event $event, EventParticipant $participant): RedirectResponse
    {
        $this->authorizeOrganizer($event);
        $this->authorizeParticipant($event, $participant);

        if (in_array($participant->status, ['confirmed', 'cancelled', 'rejected'], true)) {
            return back()->with('error', 'Status pendaftaran saat ini tidak dapat diminta revisi.');
        }

        $validated = $request->validate([
            'revision_notes' => ['required', 'string', 'max:1000'],
        ]);

        $participant->update([
            'status' => 'revision_needed',
            'revision_notes' => $validated['revision_notes'],
        ]);

        return back()->with('success', "Catatan perbaikan berhasil dikirim ke manajer tim [{$participant->team_name}].");
    }

    public function confirmManualPayment(Event $event, EventParticipant $participant): RedirectResponse
    {
        $this->authorizeOrganizer($event);
        $this->authorizeParticipant($event, $participant);
        $participant->loadMissing(['category', 'members']);

        if ($participant->payment_channel !== 'manual_organizer' || ! $participant->payment_proof || $participant->status !== 'pending_payment') {
            return back()->with('error', 'Bukti pembayaran manual yang aktif wajib tersedia sebelum konfirmasi.');
        }

        $transaction = Transaction::query()
            ->where('payable_type', 'event_participant')
            ->where('payable_id', $participant->id)
            ->where('status', 'pending')
            ->first();
        if (! $transaction || ($transaction->expired_at !== null && now()->greaterThan($transaction->expired_at))) {
            return back()->with('error', 'Invoice pembayaran tidak aktif atau sudah kedaluwarsa.');
        }

        $paidAt = now();
        $flow = (string) $participant->category?->registration_flow;
        if (in_array($flow, ['payment_first', 'by_invitation'], true)
            && ($participant->category?->payment_start === null || $participant->category?->payment_end === null
                || $paidAt->lessThan($participant->category->payment_start) || $paidAt->greaterThan($participant->category->payment_end))) {
            return back()->with('error', 'Pembayaran manual berada di luar jendela pembayaran kategori.');
        }

        DB::transaction(function () use ($participant, $transaction, $paidAt): void {
            $transaction->update(['status' => 'paid', 'paid_at' => $paidAt]);
            $participant->update([
                'status' => $participant->category?->registration_flow === 'screening_first' ? 'confirmed' : 'registered',
                'payment_verified_at' => $paidAt,
                'payment_verified_by' => Auth::id(),
                'revision_notes' => null,
            ]);
        });

        return back()->with('success', "Pembayaran manual tim [{$participant->team_name}] telah diverifikasi lunas.");
    }

    public function destroyDraft(Request $request, Event $event, string $draft): RedirectResponse
    {
        if (! $request->routeIs('admin.*')) {
            $committeeAccess = app(EventCommitteeAccess::class);
            abort_unless(
                $committeeAccess->allows($event, Auth::user(), 'teams.review')
                || $committeeAccess->owner($event, Auth::user()),
                403,
                'Akses ditolak: Anda tidak memiliki izin untuk membatalkan draft tim.'
            );
        } elseif (! Auth::user()?->can('event-participant.delete') && ! Auth::user()?->hasRole('superadmin')) {
            abort(403, 'Akses ditolak: Anda tidak memiliki izin untuk membatalkan draft tim.');
        }

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $workspaceRoutePrefix = $request->routeIs('admin.*') ? 'admin.events.workspace.' : 'panel.organizer.';
        $stagedPaths = [];
        $teamLabel = 'Tanpa Nama';
        $registrantUser = null;

        $error = DB::transaction(function () use ($event, $draft, $validated, &$stagedPaths, &$teamLabel, &$registrantUser): ?string {
            $lockedDraft = RegistrationDraft::with('user:id,name,email,is_active')
                ->where('event_id', $event->id)
                ->whereKey($draft)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedDraft->participant_id !== null) {
                return 'Draft ini sudah diserahkan menjadi peserta resmi dan tidak dapat dibatalkan sebagai draft.';
            }

            $payload = $lockedDraft->safePayload();
            $teamLabel = (string) ($payload['team_name'] ?? 'Tanpa Nama');
            $registrantUser = $lockedDraft->user;

            try {
                $files = $lockedDraft->files;
                if (is_array($files)) {
                    foreach ((array) ($files['team_documents'] ?? []) as $doc) {
                        if (is_array($doc) && ! empty($doc['staged_path'])) {
                            $stagedPaths[] = (string) $doc['staged_path'];
                        }
                    }
                    foreach ((array) ($files['athlete_documents'] ?? []) as $docs) {
                        if (! is_array($docs)) {
                            continue;
                        }
                        foreach ($docs as $doc) {
                            if (is_array($doc) && ! empty($doc['staged_path'])) {
                                $stagedPaths[] = (string) $doc['staged_path'];
                            }
                        }
                    }
                    foreach ((array) ($files['personnel_licenses'] ?? []) as $roles) {
                        if (! is_array($roles)) {
                            continue;
                        }
                        foreach ($roles as $doc) {
                            if (is_array($doc) && ! empty($doc['staged_path'])) {
                                $stagedPaths[] = (string) $doc['staged_path'];
                            }
                        }
                    }
                }
            } catch (DecryptException) {
                // Skip undecryptable legacy staged files cleanly.
            }

            DB::table('activity_logs')->insert([
                'user_id' => Auth::id(),
                'event' => 'draft_cancelled',
                'auditable_type' => RegistrationDraft::class,
                'auditable_id' => null,
                'old_values' => json_encode([
                    'draft_id' => (string) $lockedDraft->id,
                    'event_id' => (int) $event->id,
                    'community_id' => (int) $lockedDraft->community_id,
                    'team_name' => $teamLabel,
                ]),
                'new_values' => json_encode([
                    'reason' => $validated['reason'] ?? null,
                ]),
                'ip_address' => request()->ip(),
                'user_agent' => substr((string) request()->userAgent(), 0, 255),
                'created_at' => now(),
            ]);

            $lockedDraft->delete();

            return null;
        });

        if ($error !== null) {
            return redirect()
                ->route($workspaceRoutePrefix.'teams.index', ['event' => $event->id, 'tab' => 'drafts'])
                ->with('error', $error);
        }

        foreach (array_unique($stagedPaths) as $path) {
            Storage::disk('local')->delete($path);
        }

        if ($registrantUser && ! empty($registrantUser->email) && app()->bound(EmailDelivery::class)) {
            try {
                $reasonText = trim((string) ($validated['reason'] ?? ''));
                $body = "Draft pendaftaran tim \"{$teamLabel}\" pada event {$event->title} telah dibatalkan oleh panitia.";
                if ($reasonText !== '') {
                    $body .= " Alasan: {$reasonText}.";
                }
                $body .= ' Silakan lakukan registrasi ulang dari awal melalui tombol di bawah ini.';

                app(EmailDelivery::class)->send([
                    'recipient_user_id' => $registrantUser->id,
                    'recipient_email' => (string) $registrantUser->email,
                    'recipient_name' => (string) ($registrantUser->name ?? 'Peserta'),
                    'subject' => "Draft Pendaftaran Tim Dibatalkan — {$event->title}",
                    'body' => $body,
                    'action_url' => route('events.register', $event->slug),
                    'action_label' => 'Daftar Ulang Sekarang',
                    'type' => 'information',
                    'attachments' => [],
                ]);
            } catch (\Throwable $e) {
                Log::warning('Gagal mengirim notifikasi email pembatalan draft: '.$e->getMessage(), [
                    'event_id' => $event->id,
                    'draft_id' => $draft,
                ]);
            }
        }

        return redirect()
            ->route($workspaceRoutePrefix.'teams.index', ['event' => $event->id, 'tab' => 'drafts'])
            ->with('success', "Draft pendaftaran tim [{$teamLabel}] berhasil dibatalkan dan notifikasi registrasi ulang telah dikirim ke akun pendaftar.");
    }

    public function destroy(Event $event, EventParticipant $participant): RedirectResponse
    {
        $this->authorizeOrganizer($event);
        $this->authorizeParticipant($event, $participant);

        if (request()->routeIs('admin.*') && ! Auth::user()?->can('event-participant.delete') && ! Auth::user()?->hasRole('superadmin')) {
            abort(403, 'Akses ditolak: Anda tidak memiliki izin untuk menghapus tim peserta.');
        }

        // 1. Cek pembayaran: HANYA yang belum bayar yang boleh dihapus
        $hasPaidTransaction = DB::table('transactions')
            ->where('payable_type', 'event_participant')
            ->where('payable_id', $participant->id)
            ->where('status', 'paid')
            ->exists();

        if ($hasPaidTransaction || $participant->payment_verified_at !== null) {
            return back()->with('error', "Tim [{$participant->team_name}] tidak dapat dihapus karena sudah memiliki pembayaran yang lunas (status paid). Lakukan proses refund atau pembatalan resmi terlebih dahulu.");
        }

        // 2. Cek apakah tim sudah terdaftar dalam jadwal pertandingan atau pool turnamen
        $inPool = $participant->poolTeams()->exists();
        $inGames = $participant->homeGames()->exists() || $participant->awayGames()->exists();
        if ($inPool || $inGames) {
            return back()->with('error', "Tim [{$participant->team_name}] tidak dapat dihapus karena sudah terdaftar dalam jadwal pertandingan atau pool turnamen.");
        }

        // 3. Cek status kompetisi
        if ($participant->status === 'attended') {
            return back()->with('error', "Tim [{$participant->team_name}] tidak dapat dihapus karena sudah berstatus hadir di kompetisi.");
        }

        $teamName = $participant->team_name;
        $category = $participant->category;

        DB::transaction(function () use ($participant, $category): void {
            // Hapus invoice/transaksi pending & expired yang belum terbayar
            DB::table('transactions')
                ->where('payable_type', 'event_participant')
                ->where('payable_id', $participant->id)
                ->whereIn('status', ['pending', 'expired'])
                ->delete();

            // Hapus dokumen tim terkait jika ada
            Document::query()
                ->where('documentable_type', EventParticipant::class)
                ->where('documentable_id', $participant->id)
                ->delete();

            // Reset token undangan terikat jika ada agar tidak tertahan
            DB::table('event_category_invitations')
                ->where('event_participant_id', $participant->id)
                ->update(['event_participant_id' => null, 'used_at' => null]);

            // Hapus tim peserta (anggota roster cascade otomatis via DB FK)
            $participant->delete();

            // Jika kategori memiliki waiting list dan kuota tim terbuka, promosikan antrean #1
            if ($category && $category->registration_flow !== 'screening_first' && $category->enable_waiting_list && $category->max_teams !== null) {
                $activeCount = $category->participants()
                    ->whereIn('status', ['registered', 'revision_needed', 'verified', 'pending_payment', 'confirmed'])
                    ->count();

                if ($activeCount < $category->max_teams) {
                    $nextWaiting = $category->participants()
                        ->where('status', 'waiting_list')
                        ->orderBy('waiting_list_order')
                        ->first();

                    if ($nextWaiting) {
                        $fee = (float) $category->registration_fee;
                        $flow = (string) $category->registration_flow;
                        $invoiceOnAdvance = $fee > 0 && in_array($flow, ['payment_first', 'by_invitation'], true);

                        $nextWaiting->update([
                            'status' => $invoiceOnAdvance ? 'pending_payment' : 'registered',
                            'waiting_list_order' => null,
                            'payment_deadline_at' => $invoiceOnAdvance ? $category->payment_end : null,
                        ]);

                        if ($invoiceOnAdvance) {
                            Transaction::firstOrCreate(
                                ['payable_type' => 'event_participant', 'payable_id' => $nextWaiting->id],
                                [
                                    'user_id' => $nextWaiting->user_id,
                                    'invoice_number' => 'INV-REG-'.strtoupper(Str::random(8)),
                                    'type' => 'registration',
                                    'amount' => $category->registration_fee,
                                    'fee' => 0.00,
                                    'total' => $category->registration_fee,
                                    'status' => 'pending',
                                    'expired_at' => $category->payment_end,
                                ]
                            );
                        }
                    }
                }
            }
        });

        return back()->with('success', "Tim [{$teamName}] berhasil dihapus dari daftar peserta.");
    }

    public function export(Request $request, Event $event): StreamedResponse|BinaryFileResponse|View
    {
        $this->authorizeOrganizer($event);

        $activeTab = (string) $request->input('tab', 'registered');
        if (! in_array($activeTab, ['registered', 'drafts'], true)) {
            $activeTab = 'registered';
        }

        $scope = (string) $request->input('scope', 'summary');
        if (! in_array($scope, ['summary', 'roster', 'print', 'complete', 'recap', 'prepare', 'report'], true)) {
            $scope = 'summary';
        }
        if ($activeTab === 'drafts' && $scope === 'roster') {
            $scope = 'summary';
        }
        $workspace = $request->routeIs('admin.*') ? 'admin' : 'organizer';

        $search = trim((string) $request->input('search', ''));
        $statusLabels = [
            'registered' => 'Menunggu Pemeriksaan',
            'revision_needed' => 'Perlu Revisi',
            'pending_payment' => 'Menunggu Pembayaran',
            'verified' => 'Lolos Pemeriksaan',
            'confirmed' => 'Terkonfirmasi',
            'attended' => 'Hadir / Terkunci',
            'waiting_list' => 'Daftar Tunggu',
            'rejected' => 'Ditolak',
            'cancelled' => 'Dibatalkan',
        ];

        $eventSlug = Str::slug($event->title) ?: 'event-'.$event->id;
        $timestamp = now()->format('Ymd-His');

        if ($activeTab === 'drafts') {
            $draftsQuery = RegistrationDraft::query()
                ->where('event_id', $event->id)
                ->whereNull('participant_id')
                ->with(['user', 'category'])
                ->latest('created_at');

            if ($request->filled('category_id')) {
                $draftsQuery->where('event_category_id', $request->input('category_id'));
            }
            if ($request->boolean('exclude_expired')) {
                $draftsQuery->unexpired();
            } elseif ($request->input('status') === 'draft_expired') {
                $draftsQuery->where('expires_at', '<=', now());
            } elseif ($request->input('status') === 'draft_active') {
                $draftsQuery->unexpired();
            }

            $allDrafts = $draftsQuery->get();
            $draftCommunities = [];
            $draftCommunityIds = $allDrafts->pluck('community_id')->filter()->unique()->values()->all();
            foreach ($draftCommunityIds as $cid) {
                $draftCommunities[$cid] = $this->communityLookup->find((int) $cid);
            }

            if ($search !== '') {
                $needle = mb_strtolower($search);
                $allDrafts = $allDrafts->filter(function (RegistrationDraft $d) use ($needle, $draftCommunities): bool {
                    $payload = $d->safePayload();
                    $haystack = mb_strtolower(implode(' ', [
                        (string) $d->id,
                        (string) ($payload['team_name'] ?? ''),
                        (string) ($payload['contact_person'] ?? $d->user?->name ?? ''),
                        (string) ($payload['contact_phone'] ?? $d->user?->phone_number ?? ''),
                        (string) ($draftCommunities[$d->community_id]?->name ?? ''),
                        (string) ($d->category?->name ?? ''),
                        (string) ($d->user?->name ?? ''),
                        (string) ($d->user?->email ?? ''),
                    ]));

                    return str_contains($haystack, $needle);
                })->values();
            }

            // Preload data to compute exact missing items ("Yang Harus Dilengkapi") per draft
            $draftRequiredCodes = $allDrafts
                ->flatMap(fn (RegistrationDraft $d): array => (array) ($d->category?->required_documents ?? []))
                ->unique()
                ->values()
                ->all();

            $draftDocTypes = DocumentType::query()
                ->whereIn('code', $draftRequiredCodes ?: ['__none__'])
                ->get()
                ->keyBy('code');

            $draftMemberIds = $allDrafts
                ->flatMap(fn (RegistrationDraft $d): array => collect((array) ($d->safePayload()['members'] ?? []))->pluck('user_id')->filter()->all())
                ->map(fn ($id): int => (int) $id)
                ->unique()
                ->values()
                ->all();

            $draftAthleteVaultDocs = Document::query()
                ->where('is_public', false)
                ->where('documentable_type', User::class)
                ->whereIn('documentable_id', $draftMemberIds ?: [-1])
                ->whereIn('category', $draftRequiredCodes ?: ['__none__'])
                ->get(['documentable_id', 'category'])
                ->groupBy('documentable_id')
                ->map(fn ($items) => $items->pluck('category')->unique()->all());

            $draftRows = $allDrafts->values()->map(function (RegistrationDraft $d, int $idx) use (
                $draftCommunities,
                $draftDocTypes,
                $draftAthleteVaultDocs
            ): array {
                $payload = $d->safePayload();
                $comm = $draftCommunities[$d->community_id] ?? null;
                $teamName = trim((string) ($payload['team_name'] ?? ''));
                $members = (array) ($payload['members'] ?? []);
                $membersCount = count($members);
                $personnelCount = count((array) ($payload['personnel'] ?? []));
                $minRoster = (int) ($d->category?->min_roster ?? 0);

                $draftFiles = [];
                try {
                    $rawFiles = $d->files;
                    if (is_array($rawFiles)) {
                        $draftFiles = $rawFiles;
                    }
                } catch (DecryptException) {
                    $draftFiles = [];
                }

                $missingItems = [];

                if ($teamName === '' || mb_strtolower($teamName) === 'tanpa nama') {
                    $missingItems[] = 'Isi nama tim';
                }

                if ($minRoster > 0 && $membersCount < $minRoster) {
                    if ($membersCount === 0) {
                        $missingItems[] = "Belum ada atlet di roster (minimal {$minRoster} atlet)";
                    } else {
                        $shortBy = $minRoster - $membersCount;
                        $missingItems[] = "Tambah minimal {$shortBy} atlet lagi ({$membersCount}/{$minRoster})";
                    }
                } elseif ($membersCount === 0) {
                    $missingItems[] = 'Belum ada atlet di roster';
                }

                // Required team & athlete documents check
                $actualSubtype = (string) ($comm?->subtype ?? '');
                $applicableTeamCodes = [];
                $applicableAthleteCodes = [];
                foreach ((array) ($d->category?->required_documents ?? []) as $code) {
                    $dt = $draftDocTypes->get($code);
                    if ($dt && ($actualSubtype === '' || $dt->appliesToEntity($actualSubtype))) {
                        if ($dt->scope === 'team') {
                            $applicableTeamCodes[] = $code;
                        } elseif ($dt->scope === 'athlete') {
                            $applicableAthleteCodes[] = $code;
                        }
                    }
                }

                $stagedTeamDocs = (array) ($draftFiles['team_documents'] ?? []);
                foreach ($applicableTeamCodes as $code) {
                    if (empty($stagedTeamDocs[$code])) {
                        $label = $draftDocTypes->get($code)?->name ?? $code;
                        $missingItems[] = "Unggah dokumen tim: {$label}";
                    }
                }

                if ($membersCount > 0 && ! empty($applicableAthleteCodes)) {
                    $stagedAthleteDocs = (array) ($draftFiles['athlete_documents'] ?? []);
                    $incompleteAthletes = 0;
                    $missingDocLabels = [];

                    foreach ($members as $member) {
                        $uid = (int) ($member['user_id'] ?? 0);
                        if ($uid <= 0) {
                            continue;
                        }
                        $vaultCats = (array) ($draftAthleteVaultDocs->get($uid) ?? []);
                        $stagedCats = array_keys((array) ($stagedAthleteDocs[$uid] ?? $stagedAthleteDocs[(string) $uid] ?? []));
                        $haveCats = array_unique(array_merge($vaultCats, $stagedCats));

                        $athleteMissing = false;
                        foreach ($applicableAthleteCodes as $code) {
                            if (! in_array($code, $haveCats, true)) {
                                $athleteMissing = true;
                                $missingDocLabels[$code] = $draftDocTypes->get($code)?->name ?? $code;
                            }
                        }
                        if ($athleteMissing) {
                            $incompleteAthletes++;
                        }
                    }

                    if ($incompleteAthletes > 0) {
                        $labelList = implode(', ', array_values($missingDocLabels));
                        $missingItems[] = "{$incompleteAthletes} atlet belum lengkap berkas ({$labelList})";
                    }
                }

                if ($personnelCount === 0) {
                    $missingItems[] = 'Tambahkan pelatih / ofisial tim';
                }

                if ($d->isExpired()) {
                    $missingItems[] = 'Draft kedaluwarsa (perlu perbarui / buat ulang)';
                }

                return [
                    'no' => $idx + 1,
                    'draft_id' => substr((string) $d->id, 0, 8),
                    'team_name' => $teamName !== '' ? $teamName : 'Tanpa Nama',
                    'category' => (string) ($d->category?->name ?? '-'),
                    'community' => $comm ? (string) $comm->name : 'Komunitas #'.$d->community_id.' (Tidak ditemukan)',
                    'account_name' => (string) ($d->user?->name ?? '-'),
                    'account_email' => (string) ($d->user?->email ?? '-'),
                    'contact_person' => (string) ($payload['contact_person'] ?? $d->user?->name ?? '-'),
                    'contact_phone' => (string) ($payload['contact_phone'] ?? $d->user?->phone_number ?? '-'),
                    'members_count' => $membersCount,
                    'min_roster' => $minRoster,
                    'status' => $d->isExpired() ? 'Kedaluwarsa' : 'Sedang Mengisi',
                    'updated_at' => $d->updated_at?->format('d/m/Y H:i') ?? '-',
                    'expires_at' => $d->expires_at?->format('d/m/Y H:i') ?? '-',
                    'missing_items' => $missingItems,
                    'missing_summary' => empty($missingItems) ? 'Lengkap — tinggal klik Daftarkan Tim' : implode('; ', $missingItems),
                ];
            });

            if ($scope === 'print') {
                return view('panel.organizer.teams.export-print', [
                    'event' => $event,
                    'activeTab' => 'drafts',
                    'rows' => $draftRows,
                    'generatedAt' => now(),
                ]);
            }

            if (in_array($scope, ['recap', 'prepare', 'report'], true)) {
                $viewName = match ($scope) {
                    'prepare' => 'panel.organizer.teams.export-prepare-pdf',
                    'report' => 'panel.organizer.teams.export-report-pdf',
                    default => 'panel.organizer.teams.export-recap-pdf',
                };

                return $this->exportDraftsRecapPdf(
                    $event,
                    $allDrafts,
                    $draftRows,
                    $draftCommunities,
                    $draftDocTypes,
                    $viewName,
                    $workspace
                );
            }

            if ($scope === 'complete') {
                return $this->exportDraftsCompleteZip($event, $allDrafts, $draftRows, $draftCommunities, $eventSlug, $timestamp);
            }

            $filename = "draft-tim-{$eventSlug}-{$timestamp}.csv";

            return response()->streamDownload(function () use ($draftRows): void {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");
                fputcsv($out, [
                    'No',
                    'ID Draft',
                    'Nama Tim (Draft)',
                    'Kategori',
                    'Komunitas / Sekolah',
                    'Akun Pendaftar',
                    'Email Pendaftar',
                    'Kontak PIC',
                    'No. HP / WhatsApp',
                    'Jumlah Atlet di Draft',
                    'Status Draft',
                    'Yang Harus Dilengkapi',
                    'Terakhir Diperbarui',
                    'Kedaluwarsa',
                    'Catatan Follow-up Panitia',
                ]);

                foreach ($draftRows as $row) {
                    fputcsv($out, array_map(fn ($v) => $this->sanitizeCsvCell($v), [
                        $row['no'],
                        $row['draft_id'],
                        $row['team_name'],
                        $row['category'],
                        $row['community'],
                        $row['account_name'],
                        $row['account_email'],
                        $row['contact_person'],
                        $row['contact_phone'],
                        $row['members_count'],
                        $row['status'],
                        $row['missing_summary'],
                        $row['updated_at'],
                        $row['expires_at'],
                        '',
                    ]));
                }
                fclose($out);
            }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        // Registered teams export
        $query = EventParticipant::query()
            ->where('event_id', $event->id)
            ->with(['category', 'members.user', 'personnel.user'])
            ->orderBy('event_category_id')
            ->orderBy('team_name');

        if ($request->filled('category_id')) {
            $query->where('event_category_id', $request->input('category_id'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('team_name', 'like', '%'.$search.'%')
                    ->orWhere('contact_person', 'like', '%'.$search.'%')
                    ->orWhere('contact_phone', 'like', '%'.$search.'%')
                    ->orWhereHas('category', fn ($cq) => $cq->where('name', 'like', '%'.$search.'%'));
            });
        }

        $participants = $query->get();

        $communities = [];
        foreach ($participants->pluck('community_id')->filter()->unique() as $cid) {
            $communities[$cid] = $this->communityLookup->find((int) $cid);
        }

        $paidIds = DB::table('transactions')
            ->where('payable_type', 'event_participant')
            ->where('status', 'paid')
            ->whereIn('payable_id', $participants->pluck('id'))
            ->pluck('payable_id')
            ->all();

        $teamRows = $participants->values()->map(function (EventParticipant $p, int $idx) use ($communities, $paidIds, $statusLabels): array {
            $fee = (float) ($p->category?->registration_fee ?? 0);
            $paymentStatus = $fee <= 0
                ? 'Gratis'
                : (in_array($p->id, $paidIds, true) || $p->payment_verified_at !== null ? 'Lunas' : 'Belum Lunas');

            $personnelNames = $p->personnel
                ->map(fn ($person): string => trim(($person->user?->name ?? 'Ofisial').' ('.($person->role_name ?: 'Ofisial').')'))
                ->implode('; ');

            return [
                'no' => $idx + 1,
                'team_name' => (string) $p->team_name,
                'category' => (string) ($p->category?->name ?? '-'),
                'community' => $p->community_id ? (string) ($communities[$p->community_id]?->name ?? 'Komunitas #'.$p->community_id) : 'Mandiri',
                'status' => $statusLabels[$p->status] ?? ucfirst((string) $p->status),
                'contact_person' => (string) ($p->contact_person ?? '-'),
                'contact_phone' => (string) ($p->contact_phone ?? '-'),
                'members_count' => $p->members->count(),
                'personnel_count' => $p->personnel->count(),
                'personnel_list' => $personnelNames !== '' ? $personnelNames : '-',
                'payment_status' => $paymentStatus,
                'registered_at' => $p->registered_at?->format('d/m/Y H:i') ?? '-',
                'revision_notes' => (string) ($p->revision_notes ?? ''),
            ];
        });

        if ($scope === 'print') {
            return view('panel.organizer.teams.export-print', [
                'event' => $event,
                'activeTab' => 'registered',
                'rows' => $teamRows,
                'generatedAt' => now(),
            ]);
        }

        if (in_array($scope, ['recap', 'prepare', 'report'], true)) {
            $viewName = match ($scope) {
                'prepare' => 'panel.organizer.teams.export-prepare-pdf',
                'report' => 'panel.organizer.teams.export-report-pdf',
                default => 'panel.organizer.teams.export-recap-pdf',
            };

            return $this->exportRegisteredRecapPdf(
                $event,
                $participants,
                $teamRows,
                $communities,
                $statusLabels,
                $viewName,
                $workspace
            );
        }

        if ($scope === 'complete') {
            return $this->exportRegisteredCompleteZip($event, $participants, $teamRows, $communities, $statusLabels, $eventSlug, $timestamp);
        }

        if ($scope === 'roster') {
            $filename = "roster-registrasi-ulang-{$eventSlug}-{$timestamp}.csv";

            return response()->streamDownload(function () use ($participants, $event, $statusLabels): void {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");
                fputcsv($out, [
                    'No',
                    'Nama Tim',
                    'Kategori',
                    'Status Tim',
                    'Nama Atlet',
                    'No. Punggung',
                    'Posisi',
                    'Kapten',
                    'Jenis Kelamin',
                    'Tanggal Lahir',
                    'Usia saat Event',
                    'Kontak PIC Tim',
                    'No. HP PIC',
                    'Cek Hadir / Berkas Fisik',
                ]);

                $no = 1;
                foreach ($participants as $p) {
                    $statusLabel = $statusLabels[$p->status] ?? ucfirst((string) $p->status);
                    foreach ($p->members as $member) {
                        $u = $member->user;
                        $dob = $u?->birth_date;
                        $age = ($dob && $event->starts_at) ? (int) floor($dob->diffInYears($event->starts_at)) : null;
                        $genderLabel = match ($u?->gender) {
                            'male' => 'Putra',
                            'female' => 'Putri',
                            default => '-',
                        };

                        fputcsv($out, array_map(fn ($v) => $this->sanitizeCsvCell($v), [
                            $no++,
                            $p->team_name,
                            $p->category?->name ?? '-',
                            $statusLabel,
                            $u?->name ?? 'Atlet #'.$member->user_id,
                            $member->jersey_number ?? '-',
                            $member->position ?? '-',
                            $member->is_captain ? 'Ya' : 'Tidak',
                            $genderLabel,
                            $dob ? $dob->format('d/m/Y') : '-',
                            $age !== null ? (string) $age : '-',
                            $p->contact_person ?? '-',
                            $p->contact_phone ?? '-',
                            '',
                        ]));
                    }
                }
                fclose($out);
            }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        $filename = "tim-registrasi-ulang-{$eventSlug}-{$timestamp}.csv";

        return response()->streamDownload(function () use ($teamRows): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'No',
                'Nama Tim',
                'Kategori',
                'Komunitas / Sekolah',
                'Status Tim',
                'Kontak PIC',
                'No. HP / WhatsApp',
                'Jumlah Atlet',
                'Jumlah Pelatih / Ofisial',
                'Daftar Pelatih / Ofisial',
                'Status Pembayaran',
                'Tanggal Daftar',
                'Catatan Revisi',
                'Cek Hadir TM / Registrasi Ulang',
                'Cek Berkas Fisik',
                'Paraf PIC',
            ]);

            foreach ($teamRows as $row) {
                fputcsv($out, array_map(fn ($v) => $this->sanitizeCsvCell($v), [
                    $row['no'],
                    $row['team_name'],
                    $row['category'],
                    $row['community'],
                    $row['status'],
                    $row['contact_person'],
                    $row['contact_phone'],
                    $row['members_count'],
                    $row['personnel_count'],
                    $row['personnel_list'],
                    $row['payment_status'],
                    $row['registered_at'],
                    $row['revision_notes'],
                    '',
                    '',
                    '',
                ]));
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function exportRegisteredRecapPdf(
        Event $event,
        Collection $participants,
        Collection $teamRows,
        array $communities,
        array $statusLabels,
        string $viewName = 'panel.organizer.teams.export-recap-pdf',
        string $workspace = 'organizer',
    ): View {
        $includePhotos = $viewName === 'panel.organizer.teams.export-report-pdf';
        $allRequiredCodes = $participants
            ->flatMap(fn (EventParticipant $p): array => (array) ($p->category?->required_documents ?? []))
            ->unique()
            ->values()
            ->all();

        $docTypes = DocumentType::query()
            ->whereIn('code', $allRequiredCodes ?: ['__none__'])
            ->get()
            ->keyBy('code');

        $participantIds = $participants->pluck('id')->all();
        $allMemberIds = $participants->flatMap(fn (EventParticipant $p) => $p->members->pluck('user_id'))->unique()->values()->all();

        $docs = Document::query()
            ->where('is_public', false)
            ->whereIn('category', $allRequiredCodes ?: ['__none__'])
            ->where(function ($q) use ($participantIds, $allMemberIds): void {
                $q->where(function ($tq) use ($participantIds): void {
                    $tq->where('documentable_type', EventParticipant::class)
                        ->whereIn('documentable_id', $participantIds ?: [-1]);
                })->orWhere(function ($aq) use ($allMemberIds): void {
                    $aq->where('documentable_type', User::class)
                        ->whereIn('documentable_id', $allMemberIds ?: [-1]);
                });
            })
            ->latest('id')
            ->get();

        $teamDocsByParticipant = $docs
            ->where('documentable_type', EventParticipant::class)
            ->groupBy('documentable_id');

        $athleteDocsByUser = $docs
            ->where('documentable_type', User::class)
            ->groupBy('documentable_id');

        $teamDetails = $participants->values()->map(function (EventParticipant $p, int $idx) use (
            $event,
            $communities,
            $statusLabels,
            $docTypes,
            $teamDocsByParticipant,
            $athleteDocsByUser,
            $includePhotos,
            $workspace
        ): array {
            $actualSubtype = $p->community_id ? (string) ($communities[$p->community_id]?->subtype ?? '') : '';
            $teamDocCols = [];
            $athleteDocCols = [];

            foreach ((array) ($p->category?->required_documents ?? []) as $code) {
                $dt = $docTypes->get($code);
                if ($dt && ($actualSubtype === '' || $dt->appliesToEntity($actualSubtype))) {
                    if ($dt->scope === 'team') {
                        $teamDocCols[$code] = $dt->name;
                    } elseif ($dt->scope === 'athlete') {
                        $athleteDocCols[$code] = $dt->name;
                    }
                }
            }

            $pTeamDocs = collect($teamDocsByParticipant->get($p->id, []))->unique('category');
            $teamDocStatuses = [];
            foreach ($teamDocCols as $code => $label) {
                $doc = $pTeamDocs->firstWhere('category', $code);
                $teamDocStatuses[] = [
                    'code' => $code,
                    'label' => $label,
                    'status' => $doc?->status ?? 'missing',
                ];
            }

            $categoryRequiresPhoto = isset($athleteDocCols['photo']);
            $athletes = $p->members->values()->map(function ($member, int $mIdx) use (
                $event,
                $p,
                $athleteDocCols,
                $athleteDocsByUser,
                $includePhotos,
                $workspace,
                $categoryRequiresPhoto
            ): array {
                $u = $member->user;
                $dob = $u?->birth_date;
                $age = ($dob && $event->starts_at) ? (int) floor($dob->diffInYears($event->starts_at)) : null;
                $uDocs = collect($athleteDocsByUser->get($member->user_id, []))->unique('category');

                $docStates = [];
                $missing = 0;
                foreach ($athleteDocCols as $code => $label) {
                    $doc = $uDocs->firstWhere('category', $code);
                    $state = $doc?->status ?? 'missing';
                    if ($state === 'missing' || $state === 'rejected') {
                        $missing++;
                    }
                    $docStates[$code] = $state;
                }

                $photoDoc = $includePhotos ? $uDocs->firstWhere('category', 'photo') : null;
                $photoUrl = $includePhotos
                    ? $this->resolveAthletePhotoUrl(
                        $event,
                        $workspace,
                        'participant',
                        $p->id,
                        $u,
                        $photoDoc instanceof Document ? $photoDoc : null,
                        null,
                        $categoryRequiresPhoto,
                    )
                    : null;

                return [
                    'no' => $mIdx + 1,
                    'name' => $u?->name ?? 'Atlet #'.$member->user_id,
                    'jersey' => $member->jersey_number ?? '-',
                    'position' => $member->position ?? '-',
                    'is_captain' => (bool) $member->is_captain,
                    'gender' => match ($u?->gender) {
                        'male' => 'Putra',
                        'female' => 'Putri',
                        default => '-',
                    },
                    'birth_date' => $dob ? $dob->format('d/m/Y') : '-',
                    'age' => $age !== null ? (string) $age : '-',
                    'doc_states' => $docStates,
                    'missing_count' => $missing,
                    'photo_url' => $photoUrl,
                ];
            });

            $personnel = $p->personnel->map(fn ($person): string => trim(($person->user?->name ?? 'Ofisial').' ('.($person->role_name ?: 'Ofisial').')'))->implode(', ');

            return [
                'no' => $idx + 1,
                'team_name' => (string) $p->team_name,
                'community' => $p->community_id ? (string) ($communities[$p->community_id]?->name ?? 'Komunitas #'.$p->community_id) : 'Mandiri',
                'category' => (string) ($p->category?->name ?? '-'),
                'status' => $statusLabels[$p->status] ?? ucfirst((string) $p->status),
                'contact_person' => (string) ($p->contact_person ?? '-'),
                'contact_phone' => (string) ($p->contact_phone ?? '-'),
                'personnel_list' => $personnel !== '' ? $personnel : '-',
                'team_docs' => $teamDocStatuses,
                'athlete_doc_cols' => $athleteDocCols,
                'athletes' => $athletes,
                'complete_athletes_count' => $athletes->where('missing_count', 0)->count(),
            ];
        });

        return view($viewName, [
            'event' => $event,
            'activeTab' => 'registered',
            'teamRows' => $teamRows,
            'teamDetails' => $teamDetails,
            'totalAthletes' => $teamDetails->sum(fn (array $t): int => $t['athletes']->count()),
            'totalOfficials' => $participants->sum(fn (EventParticipant $p): int => $p->personnel->count()),
            'generatedAt' => now(),
        ]);
    }

    private function exportDraftsRecapPdf(
        Event $event,
        Collection $drafts,
        Collection $draftRows,
        array $draftCommunities,
        Collection $docTypes,
        string $viewName = 'panel.organizer.teams.export-recap-pdf',
        string $workspace = 'organizer',
    ): View {
        $includePhotos = $viewName === 'panel.organizer.teams.export-report-pdf';
        $allMemberIds = $drafts
            ->flatMap(fn (RegistrationDraft $d): array => collect((array) ($d->safePayload()['members'] ?? []))->pluck('user_id')->filter()->all())
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        $allPersonnelIds = $drafts
            ->flatMap(fn (RegistrationDraft $d): array => collect((array) ($d->safePayload()['personnel'] ?? []))->pluck('user_id')->filter()->all())
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        $usersById = User::whereIn('id', array_unique(array_merge($allMemberIds, $allPersonnelIds)) ?: [-1])
            ->get()
            ->keyBy('id');

        $allRequiredCodes = $drafts
            ->flatMap(fn (RegistrationDraft $d): array => (array) ($d->category?->required_documents ?? []))
            ->unique()
            ->values()
            ->all();

        $athleteDocsByUser = Document::query()
            ->where('is_public', false)
            ->where('documentable_type', User::class)
            ->whereIn('documentable_id', $allMemberIds ?: [-1])
            ->whereIn('category', $allRequiredCodes ?: ['__none__'])
            ->latest('id')
            ->get()
            ->groupBy('documentable_id');

        $totalOfficials = 0;

        $teamDetails = $drafts->values()->map(function (RegistrationDraft $d, int $idx) use (
            $event,
            $draftRows,
            $draftCommunities,
            $docTypes,
            $usersById,
            $athleteDocsByUser,
            $includePhotos,
            $workspace,
            &$totalOfficials
        ): array {
            $payload = $d->safePayload();
            $rowMeta = $draftRows->get($idx) ?? [];
            $comm = $draftCommunities[$d->community_id] ?? null;
            $actualSubtype = (string) ($comm?->subtype ?? '');

            $draftFiles = [];
            try {
                $rawFiles = $d->files;
                if (is_array($rawFiles)) {
                    $draftFiles = $rawFiles;
                }
            } catch (DecryptException) {
                $draftFiles = [];
            }

            $teamDocCols = [];
            $athleteDocCols = [];
            foreach ((array) ($d->category?->required_documents ?? []) as $code) {
                $dt = $docTypes->get($code);
                if ($dt && ($actualSubtype === '' || $dt->appliesToEntity($actualSubtype))) {
                    if ($dt->scope === 'team') {
                        $teamDocCols[$code] = $dt->name;
                    } elseif ($dt->scope === 'athlete') {
                        $athleteDocCols[$code] = $dt->name;
                    }
                }
            }

            $stagedTeamDocs = (array) ($draftFiles['team_documents'] ?? []);
            $teamDocStatuses = [];
            foreach ($teamDocCols as $code => $label) {
                $hasStaged = ! empty($stagedTeamDocs[$code]['staged_path']);
                $teamDocStatuses[] = [
                    'code' => $code,
                    'label' => $label,
                    'status' => $hasStaged ? 'pending' : 'missing',
                ];
            }

            $categoryRequiresPhoto = isset($athleteDocCols['photo']);
            $stagedAthleteDocs = (array) ($draftFiles['athlete_documents'] ?? []);
            $athletes = collect((array) ($payload['members'] ?? []))->values()->map(function (array $m, int $mIdx) use (
                $event,
                $d,
                $usersById,
                $athleteDocCols,
                $athleteDocsByUser,
                $stagedAthleteDocs,
                $includePhotos,
                $workspace,
                $categoryRequiresPhoto
            ): array {
                $uid = (int) ($m['user_id'] ?? 0);
                $u = $usersById->get($uid);
                $dob = $u?->birth_date;
                $age = ($dob && $event->starts_at) ? (int) floor($dob->diffInYears($event->starts_at)) : null;
                $uDocs = collect($athleteDocsByUser->get($uid, []))->unique('category');
                $uStaged = (array) ($stagedAthleteDocs[$uid] ?? $stagedAthleteDocs[(string) $uid] ?? []);

                $docStates = [];
                $missing = 0;
                foreach ($athleteDocCols as $code => $label) {
                    $doc = $uDocs->firstWhere('category', $code);
                    if ($doc) {
                        $state = (string) $doc->status;
                    } elseif (! empty($uStaged[$code]['staged_path'])) {
                        $state = 'pending';
                    } else {
                        $state = 'missing';
                    }
                    if ($state === 'missing' || $state === 'rejected') {
                        $missing++;
                    }
                    $docStates[$code] = $state;
                }

                $photoDoc = $includePhotos ? $uDocs->firstWhere('category', 'photo') : null;
                $stagedPhoto = $includePhotos && isset($uStaged['photo']) && is_array($uStaged['photo']) ? $uStaged['photo'] : null;
                $photoUrl = $includePhotos
                    ? $this->resolveAthletePhotoUrl(
                        $event,
                        $workspace,
                        'draft',
                        (string) $d->id,
                        $u,
                        $photoDoc instanceof Document ? $photoDoc : null,
                        $stagedPhoto,
                        $categoryRequiresPhoto,
                    )
                    : null;

                return [
                    'no' => $mIdx + 1,
                    'name' => $u?->name ?? 'Atlet #'.$uid,
                    'jersey' => ! empty($m['jersey_number']) ? (string) $m['jersey_number'] : '-',
                    'position' => ! empty($m['position']) ? (string) $m['position'] : '-',
                    'is_captain' => (bool) ($m['is_captain'] ?? false),
                    'gender' => match ($u?->gender) {
                        'male' => 'Putra',
                        'female' => 'Putri',
                        default => '-',
                    },
                    'birth_date' => $dob ? $dob->format('d/m/Y') : '-',
                    'age' => $age !== null ? (string) $age : '-',
                    'doc_states' => $docStates,
                    'missing_count' => $missing,
                    'photo_url' => $photoUrl,
                ];
            });

            $personnelList = collect((array) ($payload['personnel'] ?? []));
            $totalOfficials += $personnelList->count();
            $personnelNames = $personnelList->map(function (array $p) use ($usersById): string {
                $u = $usersById->get((int) ($p['user_id'] ?? 0));
                $name = $u?->name ?? (string) ($p['name'] ?? 'Ofisial');

                return trim($name.' ('.($p['role_name'] ?? 'Ofisial').')');
            })->implode(', ');

            return [
                'no' => $idx + 1,
                'team_name' => (string) ($rowMeta['team_name'] ?? $payload['team_name'] ?? 'Tanpa Nama'),
                'community' => (string) ($rowMeta['community'] ?? ($comm?->name ?? 'Komunitas #'.$d->community_id)),
                'category' => (string) ($d->category?->name ?? '-'),
                'status' => $d->isExpired() ? 'Draft Kedaluwarsa' : 'Draft Aktif',
                'contact_person' => (string) ($rowMeta['contact_person'] ?? $payload['contact_person'] ?? $d->user?->name ?? '-'),
                'contact_phone' => (string) ($rowMeta['contact_phone'] ?? $payload['contact_phone'] ?? $d->user?->phone_number ?? '-'),
                'personnel_list' => $personnelNames !== '' ? $personnelNames : '-',
                'team_docs' => $teamDocStatuses,
                'athlete_doc_cols' => $athleteDocCols,
                'athletes' => $athletes,
                'complete_athletes_count' => $athletes->where('missing_count', 0)->count(),
                'missing_items' => (array) ($rowMeta['missing_items'] ?? []),
            ];
        });

        return view($viewName, [
            'event' => $event,
            'activeTab' => 'drafts',
            'teamRows' => $draftRows,
            'teamDetails' => $teamDetails,
            'totalAthletes' => $teamDetails->sum(fn (array $t): int => $t['athletes']->count()),
            'totalOfficials' => $totalOfficials,
            'generatedAt' => now(),
        ]);
    }

    private function exportRegisteredCompleteZip(
        Event $event,
        Collection $participants,
        Collection $teamRows,
        array $communities,
        array $statusLabels,
        string $eventSlug,
        string $timestamp,
    ): BinaryFileResponse {
        abort_unless(class_exists(ZipArchive::class), 500, 'Ekstensi ZIP tidak tersedia di server.');

        $allRequiredCodes = $participants
            ->flatMap(fn (EventParticipant $p): array => (array) ($p->category?->required_documents ?? []))
            ->unique()
            ->values()
            ->all();

        $docTypes = DocumentType::query()
            ->whereIn('code', $allRequiredCodes)
            ->get()
            ->keyBy('code');

        $participantIds = $participants->pluck('id')->all();
        $allMemberIds = $participants->flatMap(fn (EventParticipant $p) => $p->members->pluck('user_id'))->unique()->values()->all();

        $docs = Document::query()
            ->where('is_public', false)
            ->whereIn('category', $allRequiredCodes)
            ->where(function ($q) use ($participantIds, $allMemberIds): void {
                $q->where(function ($tq) use ($participantIds): void {
                    $tq->where('documentable_type', EventParticipant::class)
                        ->whereIn('documentable_id', $participantIds ?: [-1]);
                })->orWhere(function ($aq) use ($allMemberIds): void {
                    $aq->where('documentable_type', User::class)
                        ->whereIn('documentable_id', $allMemberIds ?: [-1]);
                });
            })
            ->latest('id')
            ->get();

        $teamDocsByParticipant = $docs
            ->where('documentable_type', EventParticipant::class)
            ->groupBy('documentable_id');

        $athleteDocsByUser = $docs
            ->where('documentable_type', User::class)
            ->groupBy('documentable_id');

        $tmpZip = tempnam(sys_get_temp_dir(), 'actstation_reg_');
        $zip = new ZipArchive;
        abort_unless($zip->open($tmpZip, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true, 500, 'Gagal membuat arsip ZIP.');

        // 1. 01_Ringkasan_Tim.csv
        $summaryCsv = $this->buildCsvString([
            'No', 'Nama Tim', 'Kategori', 'Komunitas / Sekolah', 'Status Tim',
            'Kontak PIC', 'No. HP / WhatsApp', 'Jumlah Atlet', 'Jumlah Ofisial',
            'Daftar Ofisial', 'Status Pembayaran', 'Tanggal Daftar', 'Catatan Revisi',
            'Cek Hadir TM', 'Cek Berkas Fisik', 'Paraf PIC',
        ], $teamRows->map(fn (array $row): array => [
            $row['no'], $row['team_name'], $row['category'], $row['community'], $row['status'],
            $row['contact_person'], $row['contact_phone'], $row['members_count'], $row['personnel_count'],
            $row['personnel_list'], $row['payment_status'], $row['registered_at'], $row['revision_notes'],
            '', '', '',
        ])->all());
        $zip->addFromString('01_Ringkasan_Tim.csv', $summaryCsv);

        // 2. Build roster + document status CSV & bundle actual scoped files
        $rosterRows = [];
        $rowNo = 1;

        foreach ($participants->values() as $teamIdx => $p) {
            $teamNum = str_pad((string) ($teamIdx + 1), 2, '0', STR_PAD_LEFT);
            $teamFolder = 'berkas/'.$teamNum.'_'.$this->sanitizeZipSegment((string) $p->team_name, 50);
            $statusLabel = $statusLabels[$p->status] ?? ucfirst((string) $p->status);
            $actualSubtype = $p->community_id ? (string) ($communities[$p->community_id]?->subtype ?? '') : '';

            $applicableTeamCodes = [];
            $applicableAthleteCodes = [];
            foreach ((array) ($p->category?->required_documents ?? []) as $code) {
                $dt = $docTypes->get($code);
                if ($dt && ($actualSubtype === '' || $dt->appliesToEntity($actualSubtype))) {
                    if ($dt->scope === 'team') {
                        $applicableTeamCodes[] = $code;
                    } elseif ($dt->scope === 'athlete') {
                        $applicableAthleteCodes[] = $code;
                    }
                }
            }

            // Bundle scoped team documents
            $pTeamDocs = collect($teamDocsByParticipant->get($p->id, []))
                ->filter(fn (Document $d): bool => in_array($d->category, $applicableTeamCodes, true))
                ->unique('category');

            $teamDocSummaryParts = [];
            foreach ($applicableTeamCodes as $code) {
                $doc = $pTeamDocs->firstWhere('category', $code);
                $label = $docTypes->get($code)?->name ?? $code;
                if ($doc && $this->addDocumentToZip($zip, $doc, $teamFolder.'/00_Dokumen_Tim', $code)) {
                    $teamDocSummaryParts[] = "{$label}: Ada ({$doc->status})";
                } else {
                    $teamDocSummaryParts[] = "{$label}: Belum Ada";
                }
            }
            $teamDocSummary = implode('; ', $teamDocSummaryParts) ?: '-';

            // Bundle scoped athlete documents
            foreach ($p->members as $memberIdx => $member) {
                $u = $member->user;
                $athleteName = $u?->name ?? 'Atlet_'.$member->user_id;
                $jersey = $member->jersey_number ? str_pad((string) $member->jersey_number, 2, '0', STR_PAD_LEFT) : str_pad((string) ($memberIdx + 1), 2, '0', STR_PAD_LEFT);
                $athleteFolder = $teamFolder.'/'.$jersey.'_'.$this->sanitizeZipSegment($athleteName, 40);

                $uDocs = collect($athleteDocsByUser->get($member->user_id, []))
                    ->filter(fn (Document $d): bool => in_array($d->category, $applicableAthleteCodes, true))
                    ->unique('category');

                $athleteDocParts = [];
                $missingCount = 0;
                foreach ($applicableAthleteCodes as $code) {
                    $doc = $uDocs->firstWhere('category', $code);
                    $label = $docTypes->get($code)?->name ?? $code;
                    if ($doc && $this->addDocumentToZip($zip, $doc, $athleteFolder, $code)) {
                        $athleteDocParts[] = "{$label}: Ada ({$doc->status})";
                    } else {
                        $athleteDocParts[] = "{$label}: Belum Ada";
                        $missingCount++;
                    }
                }

                $dob = $u?->birth_date;
                $age = ($dob && $event->starts_at) ? (int) floor($dob->diffInYears($event->starts_at)) : null;
                $genderLabel = match ($u?->gender) {
                    'male' => 'Putra',
                    'female' => 'Putri',
                    default => '-',
                };

                $rosterRows[] = [
                    $rowNo++,
                    $p->team_name,
                    $p->category?->name ?? '-',
                    $statusLabel,
                    $athleteName,
                    $member->jersey_number ?? '-',
                    $member->position ?? '-',
                    $member->is_captain ? 'Ya' : 'Tidak',
                    $genderLabel,
                    $dob ? $dob->format('d/m/Y') : '-',
                    $age !== null ? (string) $age : '-',
                    $missingCount === 0 ? 'Lengkap' : "Kurang {$missingCount} berkas",
                    implode('; ', $athleteDocParts) ?: '-',
                    $teamDocSummary,
                    $athleteFolder,
                    '',
                ];
            }
        }

        $rosterCsv = $this->buildCsvString([
            'No', 'Nama Tim', 'Kategori', 'Status Tim', 'Nama Atlet', 'No. Punggung',
            'Posisi', 'Kapten', 'Jenis Kelamin', 'Tanggal Lahir', 'Usia saat Event',
            'Kelengkapan Dokumen Atlet', 'Rincian Dokumen Atlet', 'Dokumen Tim',
            'Folder Berkas di ZIP', 'Cek Fisik TM',
        ], $rosterRows);
        $zip->addFromString('02_Detail_Roster_dan_Dokumen.csv', $rosterCsv);

        $zip->close();

        $filename = "paket-lengkap-registrasi-ulang-{$eventSlug}-{$timestamp}.zip";

        return response()->download($tmpZip, $filename, [
            'Content-Type' => 'application/zip',
        ])->deleteFileAfterSend(true);
    }

    private function exportDraftsCompleteZip(
        Event $event,
        Collection $drafts,
        Collection $draftRows,
        array $draftCommunities,
        string $eventSlug,
        string $timestamp,
    ): BinaryFileResponse {
        abort_unless(class_exists(ZipArchive::class), 500, 'Ekstensi ZIP tidak tersedia di server.');

        $allRequiredCodes = $drafts
            ->flatMap(fn (RegistrationDraft $d): array => (array) ($d->category?->required_documents ?? []))
            ->unique()
            ->values()
            ->all();

        $docTypes = DocumentType::query()
            ->whereIn('code', $allRequiredCodes)
            ->get()
            ->keyBy('code');

        $allMemberIds = $drafts
            ->flatMap(fn (RegistrationDraft $d): array => collect((array) ($d->safePayload()['members'] ?? []))->pluck('user_id')->filter()->all())
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        $usersById = User::whereIn('id', $allMemberIds ?: [-1])->get()->keyBy('id');

        $athleteDocsByUser = Document::query()
            ->where('is_public', false)
            ->where('documentable_type', User::class)
            ->whereIn('documentable_id', $allMemberIds ?: [-1])
            ->whereIn('category', $allRequiredCodes ?: ['__none__'])
            ->latest('id')
            ->get()
            ->groupBy('documentable_id');

        $tmpZip = tempnam(sys_get_temp_dir(), 'actstation_draft_');
        $zip = new ZipArchive;
        abort_unless($zip->open($tmpZip, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true, 500, 'Gagal membuat arsip ZIP.');

        $draftCsv = $this->buildCsvString([
            'No', 'ID Draft', 'Nama Tim (Draft)', 'Kategori', 'Komunitas / Sekolah',
            'Akun Pendaftar', 'Email Pendaftar', 'Kontak PIC', 'No. HP / WhatsApp',
            'Jumlah Atlet di Draft', 'Status Draft', 'Yang Harus Dilengkapi', 'Terakhir Diperbarui', 'Kedaluwarsa',
        ], $draftRows->map(fn (array $row): array => [
            $row['no'], $row['draft_id'], $row['team_name'], $row['category'], $row['community'],
            $row['account_name'], $row['account_email'], $row['contact_person'], $row['contact_phone'],
            $row['members_count'], $row['status'], $row['missing_summary'], $row['updated_at'], $row['expires_at'],
        ])->all());
        $zip->addFromString('01_Daftar_Draft_Tim.csv', $draftCsv);

        $rosterRows = [];
        $rowNo = 1;

        foreach ($drafts->values() as $idx => $d) {
            $payload = $d->safePayload();
            $teamName = (string) ($payload['team_name'] ?? 'Draft_'.substr((string) $d->id, 0, 8));
            $teamNum = str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT);
            $teamFolder = 'berkas_draft/'.$teamNum.'_'.$this->sanitizeZipSegment($teamName, 50);
            $actualSubtype = (string) ($draftCommunities[$d->community_id]?->subtype ?? '');

            $applicableAthleteCodes = [];
            foreach ((array) ($d->category?->required_documents ?? []) as $code) {
                $dt = $docTypes->get($code);
                if ($dt && $dt->scope === 'athlete' && ($actualSubtype === '' || $dt->appliesToEntity($actualSubtype))) {
                    $applicableAthleteCodes[] = $code;
                }
            }

            foreach ((array) ($payload['members'] ?? []) as $mIdx => $m) {
                $uid = (int) ($m['user_id'] ?? 0);
                if ($uid <= 0) {
                    continue;
                }
                $u = $usersById->get($uid);
                $athleteName = $u?->name ?? 'Atlet_'.$uid;
                $jersey = ! empty($m['jersey_number']) ? str_pad((string) $m['jersey_number'], 2, '0', STR_PAD_LEFT) : str_pad((string) ($mIdx + 1), 2, '0', STR_PAD_LEFT);
                $athleteFolder = $teamFolder.'/'.$jersey.'_'.$this->sanitizeZipSegment($athleteName, 40);

                $uDocs = collect($athleteDocsByUser->get($uid, []))
                    ->filter(fn (Document $doc): bool => in_array($doc->category, $applicableAthleteCodes, true))
                    ->unique('category');

                $parts = [];
                $missing = 0;
                foreach ($applicableAthleteCodes as $code) {
                    $doc = $uDocs->firstWhere('category', $code);
                    $label = $docTypes->get($code)?->name ?? $code;
                    if ($doc && $this->addDocumentToZip($zip, $doc, $athleteFolder, $code)) {
                        $parts[] = "{$label}: Ada ({$doc->status})";
                    } else {
                        $parts[] = "{$label}: Belum Ada";
                        $missing++;
                    }
                }

                $rosterRows[] = [
                    $rowNo++,
                    substr((string) $d->id, 0, 8),
                    $teamName,
                    $d->category?->name ?? '-',
                    $athleteName,
                    $m['jersey_number'] ?? '-',
                    $m['position'] ?? '-',
                    $missing === 0 ? 'Lengkap' : "Kurang {$missing} berkas",
                    implode('; ', $parts) ?: '-',
                    $athleteFolder,
                ];
            }
        }

        $rosterCsv = $this->buildCsvString([
            'No', 'ID Draft', 'Nama Tim (Draft)', 'Kategori', 'Nama Atlet', 'No. Punggung',
            'Posisi', 'Kelengkapan Dokumen', 'Rincian Dokumen', 'Folder Berkas di ZIP',
        ], $rosterRows);
        $zip->addFromString('02_Detail_Roster_Draft_dan_Dokumen.csv', $rosterCsv);

        $zip->close();

        $filename = "paket-lengkap-draft-{$eventSlug}-{$timestamp}.zip";

        return response()->download($tmpZip, $filename, [
            'Content-Type' => 'application/zip',
        ])->deleteFileAfterSend(true);
    }

    private function resolveAthletePhotoUrl(
        Event $event,
        string $workspace,
        string $kind,
        string|int $registrationId,
        ?User $user,
        ?Document $photoDoc,
        ?array $stagedPhoto,
        bool $categoryRequiresPhoto,
    ): ?string {
        if (! $user) {
            return null;
        }

        $prefix = $workspace === 'admin' ? 'admin.events.workspace.' : 'panel.organizer.';
        $allowedExtensions = ['jpg', 'jpeg', 'png'];

        if ($categoryRequiresPhoto) {
            if ($kind === 'draft' && is_array($stagedPhoto) && ! empty($stagedPhoto['staged_path'])) {
                $stagedPath = (string) $stagedPhoto['staged_path'];
                $ext = strtolower(pathinfo($stagedPath, PATHINFO_EXTENSION) ?: pathinfo((string) ($stagedPhoto['name'] ?? ''), PATHINFO_EXTENSION));
                if (in_array($ext, $allowedExtensions, true) && Storage::disk('local')->exists($stagedPath)) {
                    return route($prefix.'teams.inspection.download', [
                        'event' => $event->id,
                        'kind' => 'draft',
                        'id' => $registrationId,
                        'owner' => $user->id,
                        'code' => 'photo',
                        'preview' => 1,
                    ]);
                }
            }

            if ($photoDoc && ! empty($photoDoc->file_path)) {
                $docPath = (string) $photoDoc->file_path;
                $ext = strtolower(pathinfo($docPath, PATHINFO_EXTENSION) ?: pathinfo((string) ($photoDoc->name ?? ''), PATHINFO_EXTENSION));
                if (in_array($ext, $allowedExtensions, true) && Storage::disk('local')->exists($docPath)) {
                    return route($prefix.'teams.inspection.download', [
                        'event' => $event->id,
                        'kind' => $kind,
                        'id' => $registrationId,
                        'owner' => $user->id,
                        'code' => 'photo',
                        'preview' => 1,
                    ]);
                }
            }
        }

        if (! empty($user->image) && Storage::disk('public')->exists((string) $user->image)) {
            return asset('storage/'.ltrim((string) $user->image, '/'));
        }

        return null;
    }

    private function addDocumentToZip(ZipArchive $zip, Document $doc, string $folder, string $code): bool
    {
        $filePath = (string) $doc->file_path;
        if ($filePath === '') {
            return false;
        }

        $disk = null;
        if (Storage::disk('local')->exists($filePath)) {
            $disk = 'local';
        } elseif (Storage::disk('public')->exists($filePath)) {
            $disk = 'public';
        }

        if ($disk === null) {
            return false;
        }

        $ext = pathinfo($filePath, PATHINFO_EXTENSION) ?: pathinfo((string) $doc->name, PATHINFO_EXTENSION) ?: 'bin';
        $baseName = $this->sanitizeZipSegment(pathinfo((string) ($doc->name ?: $code), PATHINFO_FILENAME), 50);
        $entryName = "{$folder}/{$code}_{$baseName}.{$ext}";

        return $zip->addFile(Storage::disk($disk)->path($filePath), $entryName);
    }

    private function sanitizeZipSegment(string $name, int $maxLength = 50): string
    {
        $clean = preg_replace('/[^A-Za-z0-9._-]+/', '_', trim($name)) ?: 'item';
        $clean = trim($clean, '._-');

        return substr($clean !== '' ? $clean : 'item', 0, $maxLength);
    }

    /**
     * @param  list<string>  $headers
     * @param  list<list<mixed>>  $rows
     */
    private function buildCsvString(array $headers, array $rows): string
    {
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, "\xEF\xBB\xBF");
        fputcsv($stream, $headers);
        foreach ($rows as $row) {
            fputcsv($stream, array_map(fn ($v) => $this->sanitizeCsvCell($v), $row));
        }
        rewind($stream);
        $csv = (string) stream_get_contents($stream);
        fclose($stream);

        return $csv;
    }

    private function sanitizeCsvCell(mixed $value): string
    {
        $str = (string) ($value ?? '');
        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$str;
        }

        return $str;
    }

    private function authorizeOrganizer(Event $event): void
    {
        if (! request()->routeIs('admin.*')) {
            app(EventCommitteeAccess::class)->current($event);
        }
    }

    private function authorizeParticipant(Event $event, EventParticipant $participant): void
    {
        abort_unless((int) $participant->event_id === (int) $event->id, 404);
    }
}
