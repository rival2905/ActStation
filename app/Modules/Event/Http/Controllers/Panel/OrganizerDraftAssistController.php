<?php

declare(strict_types=1);

namespace App\Modules\Event\Http\Controllers\Panel;

use App\Contracts\CommunityLookup;
use App\Contracts\RosterProvider;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Community\Models\Document;
use App\Modules\Event\Models\Event;
use App\Modules\Event\Models\EventCategory;
use App\Modules\Event\Models\EventParticipant;
use App\Modules\Event\Models\EventParticipantMember;
use App\Modules\Event\Models\EventParticipantPersonnel;
use App\Modules\Event\Models\RegistrationDraft;
use App\Modules\Event\Services\EventCommitteeAccess;
use App\Modules\MasterData\Models\DocumentType;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class OrganizerDraftAssistController extends Controller
{
    public function __construct(
        private readonly CommunityLookup $communityLookup,
        private readonly RosterProvider $rosterProvider,
    ) {}

    public function show(Request $request, Event $event, RegistrationDraft $draft): View
    {
        $this->authorizeAssist($request, $event, $draft);

        $workspace = $request->routeIs('admin.*') ? 'admin' : 'organizer';
        $workspaceRoutePrefix = $workspace === 'admin' ? 'admin.events.workspace.' : 'panel.organizer.';

        $draft->loadMissing(['category', 'user']);
        $payload = $draft->safePayload();
        $draftFiles = $this->safeFiles($draft);
        $community = $draft->community_id ? $this->communityLookup->find((int) $draft->community_id) : null;
        $actualSubtype = (string) ($community?->subtype ?? '');

        $requiredCodes = (array) ($draft->category?->required_documents ?? []);
        $docTypes = DocumentType::query()
            ->whereIn('code', $requiredCodes ?: ['__none__'])
            ->get()
            ->keyBy('code');

        $applicableTeamDocs = [];
        $applicableAthleteDocs = [];
        foreach ($requiredCodes as $code) {
            $dt = $docTypes->get($code);
            if ($dt && ($actualSubtype === '' || $dt->appliesToEntity($actualSubtype))) {
                if ($dt->scope === 'team') {
                    $applicableTeamDocs[$code] = $dt->name;
                } elseif ($dt->scope === 'athlete') {
                    $applicableAthleteDocs[$code] = $dt->name;
                }
            }
        }

        $members = collect((array) ($payload['members'] ?? []));
        $memberUserIds = $members->pluck('user_id')->map(fn ($id): int => (int) $id)->filter()->unique()->values()->all();
        $memberUsers = User::whereIn('id', $memberUserIds ?: [-1])->get()->keyBy('id');

        $vaultDocs = Document::query()
            ->where('is_public', false)
            ->where('documentable_type', User::class)
            ->whereIn('documentable_id', $memberUserIds ?: [-1])
            ->whereIn('category', array_keys($applicableAthleteDocs) ?: ['__none__'])
            ->latest('id')
            ->get()
            ->groupBy('documentable_id');

        $stagedAthleteDocs = (array) ($draftFiles['athlete_documents'] ?? []);
        $stagedTeamDocs = (array) ($draftFiles['team_documents'] ?? []);
        $duplicateJerseys = $this->findDuplicateJerseys($members, $memberUsers);

        $rosterRows = $members->values()->map(function (array $m, int $idx) use ($memberUsers, $vaultDocs, $stagedAthleteDocs, $applicableAthleteDocs, $event, $duplicateJerseys): array {
            $uid = (int) ($m['user_id'] ?? 0);
            $u = $memberUsers->get($uid);
            $uVault = collect($vaultDocs->get($uid, []))->unique('category');
            $uStaged = (array) ($stagedAthleteDocs[$uid] ?? $stagedAthleteDocs[(string) $uid] ?? []);

            $docStates = [];
            $missingCount = 0;
            foreach ($applicableAthleteDocs as $code => $label) {
                $vaultDoc = $uVault->firstWhere('category', $code);
                $hasStaged = ! empty($uStaged[$code]['staged_path']);
                if ($vaultDoc) {
                    $docStates[$code] = ['present' => true, 'status' => $vaultDoc->status, 'source' => 'vault'];
                } elseif ($hasStaged) {
                    $docStates[$code] = ['present' => true, 'status' => 'staged', 'source' => 'draft'];
                } else {
                    $docStates[$code] = ['present' => false, 'status' => 'missing', 'source' => null];
                    $missingCount++;
                }
            }

            $dob = $u?->birth_date;
            $age = ($dob && $event->starts_at) ? (int) floor($dob->diffInYears($event->starts_at)) : null;
            $jerseyInt = $this->normalizeJerseyNumber($m['jersey_number'] ?? null);

            return [
                'no' => $idx + 1,
                'user_id' => $uid,
                'name' => $u?->name ?? 'Atlet #'.$uid,
                'email' => $u?->email ?? '-',
                'jersey_number' => (string) ($m['jersey_number'] ?? ''),
                'position' => (string) ($m['position'] ?? ''),
                'is_captain' => (bool) ($m['is_captain'] ?? false),
                'age' => $age,
                'doc_states' => $docStates,
                'missing_count' => $missingCount,
                'has_duplicate_jersey' => $jerseyInt !== null && isset($duplicateJerseys[$jerseyInt]),
            ];
        });

        $rosterRows = $rosterRows
            ->values()
            ->sort(static function (array $a, array $b): int {
                $aIncomplete = (($a['missing_count'] ?? 0) > 0 || ! empty($a['has_duplicate_jersey'])) ? 0 : 1;
                $bIncomplete = (($b['missing_count'] ?? 0) > 0 || ! empty($b['has_duplicate_jersey'])) ? 0 : 1;

                return [$aIncomplete, $a['no']] <=> [$bIncomplete, $b['no']];
            })
            ->values()
            ->map(static function (array $row, int $idx): array {
                $row['no'] = $idx + 1;

                return $row;
            });

        // Available community athletes not yet in draft
        $availableAthletes = collect();
        if ($draft->community_id) {
            try {
                $availableAthletes = collect($this->rosterProvider->activeRoster((int) $draft->community_id))
                    ->filter(fn ($a): bool => ! in_array((int) $a->userId, $memberUserIds, true))
                    ->values();
            } catch (\Throwable) {
                $availableAthletes = collect();
            }
        }

        // Personnel in draft
        $personnelList = collect((array) ($payload['personnel'] ?? []))->values();
        $personnelUserIds = $personnelList->pluck('user_id')->map(fn ($id): int => (int) $id)->filter()->unique()->values()->all();
        $personnelUsers = User::whereIn('id', $personnelUserIds ?: [-1])->get()->keyBy('id');

        $personnelRows = $personnelList->map(function (array $p, int $idx) use ($personnelUsers): array {
            $uid = (int) ($p['user_id'] ?? 0);
            $u = $personnelUsers->get($uid);

            return [
                'index' => $idx,
                'user_id' => $uid,
                'name' => $u?->name ?? (string) ($p['name'] ?? 'Ofisial #'.$uid),
                'email' => $u?->email ?? '-',
                'role_id' => (int) ($p['role_id'] ?? 1),
                'role_name' => (string) ($p['role_name'] ?? 'Pelatih'),
            ];
        });

        // Checklist summary
        $teamName = trim((string) ($payload['team_name'] ?? ''));
        $minRoster = (int) ($draft->category?->min_roster ?? 0);
        $maxRoster = (int) ($draft->category?->max_roster ?? 0);
        $missingChecklist = [];

        if ($teamName === '' || mb_strtolower($teamName) === 'tanpa nama') {
            $missingChecklist[] = 'Nama tim belum diisi.';
        }
        if ($minRoster > 0 && $rosterRows->count() < $minRoster) {
            $missingChecklist[] = 'Jumlah atlet kurang dari minimal ('.$rosterRows->count().'/'.$minRoster.').';
        }
        if ($maxRoster > 0 && $rosterRows->count() > $maxRoster) {
            $missingChecklist[] = 'Jumlah atlet melebihi batas maksimal ('.$rosterRows->count().'/'.$maxRoster.').';
        }
        foreach ($applicableTeamDocs as $code => $label) {
            if (empty($stagedTeamDocs[$code]['staged_path'])) {
                $missingChecklist[] = "Dokumen tim [{$label}] belum diunggah.";
            }
        }
        $incompleteAthleteCount = $rosterRows->where('missing_count', '>', 0)->count();
        if ($incompleteAthleteCount > 0) {
            $missingChecklist[] = "{$incompleteAthleteCount} atlet masih kekurangan berkas wajib.";
        }
        foreach ($duplicateJerseys as $jersey => $names) {
            $missingChecklist[] = "Nomor punggung #{$jersey} dipakai ganda oleh: ".implode(', ', $names).' — ubah salah satu atau kosongkan.';
        }

        return view('panel.organizer.teams.draft-assist', [
            'event' => $event,
            'draft' => $draft,
            'payload' => $payload,
            'community' => $community,
            'workspace' => $workspace,
            'workspaceRoutePrefix' => $workspaceRoutePrefix,
            'applicableTeamDocs' => $applicableTeamDocs,
            'applicableAthleteDocs' => $applicableAthleteDocs,
            'stagedTeamDocs' => $stagedTeamDocs,
            'rosterRows' => $rosterRows,
            'availableAthletes' => $availableAthletes,
            'personnelRows' => $personnelRows,
            'missingChecklist' => $missingChecklist,
            'canSubmitNow' => empty($missingChecklist) && $rosterRows->count() > 0,
        ]);
    }

    public function updateInfo(Request $request, Event $event, RegistrationDraft $draft): RedirectResponse
    {
        $this->authorizeAssist($request, $event, $draft);

        $validated = $request->validate([
            'team_name' => ['required', 'string', 'max:150'],
            'contact_person' => ['required', 'string', 'max:150'],
            'contact_phone' => ['required', 'string', 'max:30'],
            'extend_days' => ['nullable', 'integer', 'min:1', 'max:30'],
        ]);

        $payload = $draft->safePayload();
        $payload['team_name'] = trim($validated['team_name']);
        $payload['contact_person'] = trim($validated['contact_person']);
        $payload['contact_phone'] = trim($validated['contact_phone']);
        $draft->payload = $payload;

        if (! empty($validated['extend_days']) || $draft->isExpired()) {
            $days = (int) ($validated['extend_days'] ?? 7);
            $draft->expires_at = now()->addDays($days);
        }

        $draft->save();
        $this->logAssist($request, $event, $draft, 'organizer_assist_update_info', [
            'team_name' => $payload['team_name'],
        ]);

        return back()->with('success', 'Informasi tim & masa aktif draft berhasil diperbarui oleh panitia.');
    }

    public function uploadTeamDocument(Request $request, Event $event, RegistrationDraft $draft): RedirectResponse
    {
        $this->authorizeAssist($request, $event, $draft);

        $validated = $request->validate([
            'doc_code' => ['required', 'string', 'max:60'],
            'document_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $docCode = $validated['doc_code'];
        $requiredCodes = (array) ($draft->category?->required_documents ?? []);
        abort_unless(in_array($docCode, $requiredCodes, true), 422, 'Jenis dokumen tidak termasuk persyaratan kategori.');

        $file = $request->file('document_file');
        $storedPath = $file->store('draft_staging/'.$draft->id.'/team', 'local');

        $files = $this->safeFiles($draft);
        $oldPath = $files['team_documents'][$docCode]['staged_path'] ?? null;

        $files['team_documents'][$docCode] = [
            'staged_path' => $storedPath,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'uploaded_at' => now()->toIso8601String(),
            'assisted_by' => $request->user()->id,
        ];

        $draft->files = $files;
        $draft->save();

        if (is_string($oldPath) && $oldPath !== '' && $oldPath !== $storedPath && Storage::disk('local')->exists($oldPath)) {
            Storage::disk('local')->delete($oldPath);
        }

        $this->logAssist($request, $event, $draft, 'organizer_assist_upload_team_doc', ['doc_code' => $docCode]);

        return back()->with('success', 'Dokumen tim berhasil diunggah ke draft.');
    }

    public function uploadAthleteDocument(Request $request, Event $event, RegistrationDraft $draft): RedirectResponse
    {
        $this->authorizeAssist($request, $event, $draft);

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'doc_code' => ['required', 'string', 'max:60'],
            'document_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $uid = (int) $validated['user_id'];
        $docCode = $validated['doc_code'];
        $payload = $draft->safePayload();
        $inDraft = collect((array) ($payload['members'] ?? []))->contains(fn (array $m): bool => (int) ($m['user_id'] ?? 0) === $uid);
        abort_unless($inDraft, 422, 'Atlet tidak terdaftar di draft tim ini.');

        $requiredCodes = (array) ($draft->category?->required_documents ?? []);
        abort_unless(in_array($docCode, $requiredCodes, true), 422, 'Jenis dokumen tidak termasuk persyaratan kategori.');

        $docType = DocumentType::where('code', $docCode)->where('scope', 'athlete')->firstOrFail();
        $file = $request->file('document_file');
        $storedPath = $file->store('athlete_documents/'.$uid, 'local');

        $existing = Document::query()
            ->where('documentable_type', User::class)
            ->where('documentable_id', $uid)
            ->where('category', $docCode)
            ->where('is_public', false)
            ->latest('id')
            ->first();

        $oldPath = $existing?->file_path;

        if ($existing) {
            $existing->update([
                'name' => $docType->name.' - '.$file->getClientOriginalName(),
                'file_path' => $storedPath,
                'status' => 'pending',
                'verified_at' => null,
                'verified_by' => null,
            ]);
        } else {
            Document::create([
                'documentable_type' => User::class,
                'documentable_id' => $uid,
                'category' => $docCode,
                'name' => $docType->name.' - '.$file->getClientOriginalName(),
                'file_path' => $storedPath,
                'status' => 'pending',
                'is_public' => false,
            ]);
        }

        if (is_string($oldPath) && $oldPath !== '' && $oldPath !== $storedPath && Storage::disk('local')->exists($oldPath)) {
            Storage::disk('local')->delete($oldPath);
        }

        $this->logAssist($request, $event, $draft, 'organizer_assist_upload_athlete_doc', [
            'athlete_user_id' => $uid,
            'doc_code' => $docCode,
        ]);

        return back()->with('success', "Berkas [{$docType->name}] atlet berhasil diunggah.");
    }

    public function addMember(Request $request, Event $event, RegistrationDraft $draft): RedirectResponse
    {
        $this->authorizeAssist($request, $event, $draft);

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'jersey_number' => ['nullable', 'regex:/^\d{1,3}$/'],
            'position' => ['nullable', 'string', 'max:30'],
            'is_captain' => ['nullable', 'boolean'],
        ], [
            'jersey_number.regex' => 'Nomor punggung harus berupa angka 0–999.',
        ]);

        $uid = (int) $validated['user_id'];
        $payload = $draft->safePayload();
        $members = collect((array) ($payload['members'] ?? []));

        if ($members->contains(fn (array $m): bool => (int) ($m['user_id'] ?? 0) === $uid)) {
            return back()->with('info', 'Atlet tersebut sudah ada di roster draft.');
        }

        $jerseyInt = $this->normalizeJerseyNumber($validated['jersey_number'] ?? null);
        if ($jerseyInt !== null && $members->contains(fn (array $m): bool => $this->normalizeJerseyNumber($m['jersey_number'] ?? null) === $jerseyInt)) {
            return back()->withInput()->with('error', "Nomor punggung #{$jerseyInt} sudah dipakai oleh atlet lain di roster draft. Gunakan nomor lain atau kosongkan.");
        }

        $members->push([
            'user_id' => $uid,
            'jersey_number' => $jerseyInt !== null ? (string) $jerseyInt : '',
            'position' => trim((string) ($validated['position'] ?? '')),
            'is_captain' => $request->boolean('is_captain', false),
        ]);

        $payload['members'] = $members->values()->all();
        $draft->payload = $payload;
        $draft->save();

        $this->logAssist($request, $event, $draft, 'organizer_assist_add_member', ['athlete_user_id' => $uid]);

        return back()->with('success', 'Atlet berhasil ditambahkan ke roster draft.');
    }

    public function updateMember(Request $request, Event $event, RegistrationDraft $draft, int $userId): RedirectResponse
    {
        $this->authorizeAssist($request, $event, $draft);

        $validated = $request->validate([
            'jersey_number' => ['nullable', 'regex:/^\d{1,3}$/'],
            'position' => ['nullable', 'string', 'max:30'],
            'is_captain' => ['nullable', 'boolean'],
        ], [
            'jersey_number.regex' => 'Nomor punggung harus berupa angka 0–999.',
        ]);

        $payload = $draft->safePayload();
        $isCaptain = $request->boolean('is_captain', false);
        $jerseyInt = $this->normalizeJerseyNumber($validated['jersey_number'] ?? null);

        if ($jerseyInt !== null) {
            $duplicate = collect((array) ($payload['members'] ?? []))->contains(
                fn (array $m): bool => (int) ($m['user_id'] ?? 0) !== $userId
                    && $this->normalizeJerseyNumber($m['jersey_number'] ?? null) === $jerseyInt
            );
            if ($duplicate) {
                return back()->withInput()->with('error', "Nomor punggung #{$jerseyInt} sudah dipakai oleh atlet lain di roster draft. Gunakan nomor lain atau kosongkan.");
            }
        }

        $members = collect((array) ($payload['members'] ?? []))->map(function (array $m) use ($userId, $validated, $isCaptain, $jerseyInt): array {
            if ((int) ($m['user_id'] ?? 0) === $userId) {
                $m['jersey_number'] = $jerseyInt !== null ? (string) $jerseyInt : '';
                $m['position'] = trim((string) ($validated['position'] ?? ''));
                $m['is_captain'] = $isCaptain;
            } elseif ($isCaptain) {
                $m['is_captain'] = false;
            }

            return $m;
        })->values()->all();

        $payload['members'] = $members;
        $draft->payload = $payload;
        $draft->save();

        $this->logAssist($request, $event, $draft, 'organizer_assist_update_member', ['athlete_user_id' => $userId]);

        return back()->with('success', 'Data nomor punggung / posisi atlet diperbarui.');
    }

    public function removeMember(Request $request, Event $event, RegistrationDraft $draft, int $userId): RedirectResponse
    {
        $this->authorizeAssist($request, $event, $draft);

        $payload = $draft->safePayload();
        $payload['members'] = collect((array) ($payload['members'] ?? []))
            ->reject(fn (array $m): bool => (int) ($m['user_id'] ?? 0) === $userId)
            ->values()
            ->all();

        $draft->payload = $payload;
        $draft->save();

        $this->logAssist($request, $event, $draft, 'organizer_assist_remove_member', ['athlete_user_id' => $userId]);

        return back()->with('success', 'Atlet dikeluarkan dari roster draft.');
    }

    public function addPersonnel(Request $request, Event $event, RegistrationDraft $draft): RedirectResponse
    {
        $this->authorizeAssist($request, $event, $draft);

        $validated = $request->validate([
            'email' => ['required', 'email'],
            'role_name' => ['required', 'string', 'max:80'],
        ]);

        $user = User::where('email', trim($validated['email']))->where('is_active', true)->first();
        if (! $user) {
            return back()->with('error', 'Akun aktif dengan email tersebut tidak ditemukan di ActStation.');
        }

        $payload = $draft->safePayload();
        $personnel = collect((array) ($payload['personnel'] ?? []));

        if ($personnel->contains(fn (array $p): bool => (int) ($p['user_id'] ?? 0) === (int) $user->id)) {
            return back()->with('info', 'Pengguna tersebut sudah terdaftar sebagai pelatih/ofisial di draft.');
        }

        $personnel->push([
            'user_id' => $user->id,
            'name' => $user->name,
            'role_id' => 1,
            'role_name' => trim($validated['role_name']),
        ]);

        $payload['personnel'] = $personnel->values()->all();
        $draft->payload = $payload;
        $draft->save();

        $this->logAssist($request, $event, $draft, 'organizer_assist_add_personnel', ['personnel_user_id' => $user->id]);

        return back()->with('success', "{$user->name} berhasil ditambahkan sebagai {$validated['role_name']}.");
    }

    public function removePersonnel(Request $request, Event $event, RegistrationDraft $draft, int $index): RedirectResponse
    {
        $this->authorizeAssist($request, $event, $draft);

        $payload = $draft->safePayload();
        $personnel = array_values((array) ($payload['personnel'] ?? []));
        if (isset($personnel[$index])) {
            unset($personnel[$index]);
            $payload['personnel'] = array_values($personnel);
            $draft->payload = $payload;
            $draft->save();
            $this->logAssist($request, $event, $draft, 'organizer_assist_remove_personnel', ['index' => $index]);
        }

        return back()->with('success', 'Pelatih / ofisial dihapus dari draft.');
    }

    public function submitDraft(Request $request, Event $event, RegistrationDraft $draft): RedirectResponse
    {
        $this->authorizeAssist($request, $event, $draft);

        $draft->loadMissing(['category']);
        $category = $draft->category;
        abort_unless($category instanceof EventCategory, 422, 'Kategori pendaftaran tidak ditemukan.');

        $payload = $draft->safePayload();
        $draftFiles = $this->safeFiles($draft);
        $teamName = trim((string) ($payload['team_name'] ?? ''));
        $members = collect((array) ($payload['members'] ?? []))
            ->filter(fn ($m): bool => is_array($m) && (int) ($m['user_id'] ?? 0) > 0)
            ->unique(fn (array $m): int => (int) $m['user_id'])
            ->values();
        $personnel = collect((array) ($payload['personnel'] ?? []));

        if ($teamName === '' || mb_strtolower($teamName) === 'tanpa nama') {
            return back()->with('error', 'Nama tim wajib diisi sebelum mendaftarkan tim.');
        }

        $minRoster = (int) ($category->min_roster ?? 0);
        $maxRoster = (int) ($category->max_roster ?? 0);
        if ($minRoster > 0 && $members->count() < $minRoster) {
            return back()->with('error', "Jumlah atlet belum memenuhi minimal kategori ({$members->count()}/{$minRoster}).");
        }
        if ($maxRoster > 0 && $members->count() > $maxRoster) {
            return back()->with('error', "Jumlah atlet melebihi batas maksimal kategori ({$members->count()}/{$maxRoster}).");
        }

        $memberIds = $members->pluck('user_id')->map(fn ($id): int => (int) $id)->values()->all();
        $memberUsers = User::whereIn('id', $memberIds ?: [-1])->get()->keyBy('id');
        $duplicateJerseys = $this->findDuplicateJerseys($members, $memberUsers);
        if (! empty($duplicateJerseys)) {
            $summary = implode('; ', array_map(
                static fn (int $j, array $names): string => "#{$j} (".implode(', ', $names).')',
                array_keys($duplicateJerseys),
                $duplicateJerseys
            ));

            return back()->with('error', "Tidak dapat mendaftarkan tim karena nomor punggung duplikat: {$summary}. Ubah salah satu atau kosongkan terlebih dahulu.");
        }

        $newlyCopiedFiles = [];
        $actor = $request->user();

        try {
            $participant = DB::transaction(function () use (
                $event,
                $category,
                $draft,
                $payload,
                $draftFiles,
                $teamName,
                $members,
                $personnel,
                $actor,
                &$newlyCopiedFiles
            ): EventParticipant {
                $lockedDraft = RegistrationDraft::whereKey($draft->id)->lockForUpdate()->firstOrFail();
                abort_if($lockedDraft->participant_id !== null, 409, 'Draft ini sudah diserahkan menjadi peserta resmi.');

                $lockedCategory = EventCategory::whereKey($category->id)->lockForUpdate()->firstOrFail();
                $occupied = EventParticipant::where('event_category_id', $lockedCategory->id)->occupyingSlot()->count();
                $isFull = $lockedCategory->max_teams > 0 && $occupied >= $lockedCategory->max_teams;

                $status = ($isFull && $lockedCategory->enable_waiting_list) ? 'waiting_list' : 'registered';
                $waitingOrder = $status === 'waiting_list'
                    ? ((int) EventParticipant::where('event_category_id', $lockedCategory->id)->where('status', 'waiting_list')->max('waiting_list_order') + 1)
                    : null;

                $validCommunityId = ($lockedDraft->community_id && $this->communityLookup->find((int) $lockedDraft->community_id) !== null)
                    ? (int) $lockedDraft->community_id
                    : null;

                $participant = EventParticipant::create([
                    'event_id' => $event->id,
                    'event_category_id' => $lockedCategory->id,
                    'registrant_type' => $validCommunityId !== null ? 'community' : 'individual',
                    'community_id' => $validCommunityId,
                    'user_id' => $lockedDraft->user_id,
                    'team_name' => $teamName,
                    'contact_person' => (string) ($payload['contact_person'] ?? $lockedDraft->user?->name ?? '-'),
                    'contact_phone' => (string) ($payload['contact_phone'] ?? $lockedDraft->user?->phone_number ?? '-'),
                    'status' => $status,
                    'waiting_list_order' => $waitingOrder,
                    'registered_at' => now(),
                    'notes' => "Didaftarkan dengan bantuan panitia ({$actor->name}).",
                ]);

                foreach ($members as $m) {
                    $uid = (int) ($m['user_id'] ?? 0);
                    if ($uid <= 0) {
                        continue;
                    }
                    EventParticipantMember::create([
                        'event_participant_id' => $participant->id,
                        'user_id' => $uid,
                        'team_role' => 'player',
                        'jersey_number' => $this->normalizeJerseyNumber($m['jersey_number'] ?? null),
                        'is_captain' => (bool) ($m['is_captain'] ?? false),
                        'position' => ! empty($m['position']) ? (string) $m['position'] : null,
                    ]);
                }

                foreach ($personnel as $p) {
                    $uid = (int) ($p['user_id'] ?? 0);
                    if ($uid <= 0) {
                        continue;
                    }
                    EventParticipantPersonnel::firstOrCreate(
                        [
                            'event_participant_id' => $participant->id,
                            'user_id' => $uid,
                            'role_id' => (int) ($p['role_id'] ?? 1),
                        ],
                        [
                            'role_name' => (string) ($p['role_name'] ?? 'Pelatih'),
                        ]
                    );
                }

                // Copy staged team documents into EventParticipant documents
                $docTypes = DocumentType::whereIn('code', (array) ($lockedCategory->required_documents ?? []))->get()->keyBy('code');
                foreach ((array) ($draftFiles['team_documents'] ?? []) as $docCode => $meta) {
                    $stagedPath = (string) ($meta['staged_path'] ?? '');
                    if ($stagedPath !== '' && Storage::disk('local')->exists($stagedPath)) {
                        $ext = pathinfo($stagedPath, PATHINFO_EXTENSION) ?: 'pdf';
                        $destPath = 'participant_documents/'.Str::uuid().'.'.$ext;
                        Storage::disk('local')->copy($stagedPath, $destPath);
                        $newlyCopiedFiles[] = $destPath;

                        Document::create([
                            'documentable_type' => EventParticipant::class,
                            'documentable_id' => $participant->id,
                            'category' => (string) $docCode,
                            'name' => $docTypes->get($docCode)?->name ?? (string) ($meta['original_name'] ?? $docCode),
                            'file_path' => $destPath,
                            'status' => 'pending',
                            'is_public' => false,
                        ]);
                    }
                }

                $tombstonePayload = $payload;
                $tombstonePayload['_tombstone'] = true;
                $tombstonePayload['_submitted'] = true;
                $tombstonePayload['_participant_id'] = $participant->id;
                $tombstonePayload['_assisted_by'] = $actor->id;

                $lockedDraft->payload = $tombstonePayload;
                $lockedDraft->files = ['team_documents' => [], 'athlete_documents' => [], 'personnel_licenses' => []];
                $lockedDraft->participant_id = $participant->id;
                $lockedDraft->save();

                return $participant;
            });
        } catch (UniqueConstraintViolationException) {
            foreach ($newlyCopiedFiles as $path) {
                Storage::disk('local')->delete($path);
            }

            return back()->with('error', 'Gagal mendaftarkan tim karena terdapat data ganda pada roster (nomor punggung atau atlet duplikat). Periksa kembali roster tim.');
        } catch (\Throwable $e) {
            foreach ($newlyCopiedFiles as $path) {
                Storage::disk('local')->delete($path);
            }

            throw $e;
        }

        $this->logAssist($request, $event, $draft, 'organizer_assist_submit', [
            'participant_id' => $participant->id,
            'team_name' => $participant->team_name,
            'status' => $participant->status,
        ]);

        $workspaceRoutePrefix = $request->routeIs('admin.*') ? 'admin.events.workspace.' : 'panel.organizer.';

        return redirect()
            ->route($workspaceRoutePrefix.'teams.index', ['event' => $event->id, 'tab' => 'registered'])
            ->with('success', "Tim [{$participant->team_name}] berhasil didaftarkan oleh panitia atas nama peserta dan kini masuk daftar Tim Terdaftar.");
    }

    private function normalizeJerseyNumber(mixed $raw): ?int
    {
        $trimmed = trim((string) ($raw ?? ''));
        if ($trimmed === '' || ! ctype_digit($trimmed)) {
            return null;
        }

        $num = (int) $trimmed;

        return ($num >= 0 && $num <= 999) ? $num : null;
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $members
     * @param  Collection<int, User>  $usersById
     * @return array<int, list<string>>
     */
    private function findDuplicateJerseys(Collection $members, Collection $usersById): array
    {
        $byJersey = [];
        $seenUsers = [];

        foreach ($members as $m) {
            if (! is_array($m)) {
                continue;
            }
            $uid = (int) ($m['user_id'] ?? 0);
            if ($uid <= 0 || isset($seenUsers[$uid])) {
                continue;
            }
            $seenUsers[$uid] = true;

            $jerseyInt = $this->normalizeJerseyNumber($m['jersey_number'] ?? null);
            if ($jerseyInt === null) {
                continue;
            }

            $byJersey[$jerseyInt][] = $usersById->get($uid)?->name ?? ('Atlet #'.$uid);
        }

        return array_filter($byJersey, static fn (array $names): bool => count($names) > 1);
    }

    private function authorizeAssist(Request $request, Event $event, RegistrationDraft $draft): void
    {
        abort_unless((int) $draft->event_id === (int) $event->id, 404);
        abort_if($draft->participant_id !== null, 404, 'Draft ini sudah diserahkan menjadi tim terdaftar.');

        if ($request->routeIs('admin.*')) {
            abort_unless((bool) ($request->user()?->isInternal() && $request->user()->can('event-participant.update')), 403);
        } else {
            $access = app(EventCommitteeAccess::class);
            $user = $request->user();
            abort_unless((bool) ($user && ($access->owner($event, $user) || $access->allows($event, $user, 'teams.review'))), 403);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function safeFiles(RegistrationDraft $draft): array
    {
        try {
            $files = $draft->files;

            return is_array($files) ? $files : [];
        } catch (DecryptException) {
            return [];
        }
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    private function logAssist(Request $request, Event $event, RegistrationDraft $draft, string $action, array $meta = []): void
    {
        $eventName = $action === 'organizer_assist_submit' ? 'draft_assist_submit' : 'draft_assist';

        DB::table('activity_logs')->insert([
            'user_id' => $request->user()?->id,
            'event' => $eventName,
            'auditable_type' => RegistrationDraft::class,
            'auditable_id' => null,
            'old_values' => null,
            'new_values' => json_encode(array_merge([
                'assist_action' => $action,
                'event_id' => $event->id,
                'draft_id' => (string) $draft->id,
                'actor_name' => $request->user()?->name,
            ], $meta), JSON_UNESCAPED_UNICODE),
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 255, ''),
            'created_at' => now(),
        ]);
    }
}
