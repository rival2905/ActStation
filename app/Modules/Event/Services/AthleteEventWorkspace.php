<?php

declare(strict_types=1);

namespace App\Modules\Event\Services;

use App\Contracts\AthleteDocumentVault;
use App\Contracts\CommunityLookup;
use App\Contracts\RosterProvider;
use App\Contracts\TeamPersonnelProvider;
use App\Modules\Event\Models\EventParticipant;
use App\Modules\Event\Models\RegistrationDraft;
use App\Modules\MasterData\Models\DocumentType;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class AthleteEventWorkspace
{
    public function __construct(
        private readonly AthleteDocumentVault $vault,
        private readonly CommunityLookup $communityLookup,
        private readonly ?TeamPersonnelProvider $personnelProvider = null,
    ) {}

    /**
     * @return array{participants: Collection<int, EventParticipant>, drafts: SupportCollection<int, RegistrationDraft>}
     */
    public function getWorkspaceData(int $userId): array
    {
        $cacheKey = 'athlete_workspace_'.$userId;
        if (request()->attributes->has($cacheKey)) {
            return request()->attributes->get($cacheKey);
        }
        /** @var Collection<int, EventParticipant> $participants */
        $participants = EventParticipant::query()
            ->where(function ($q) use ($userId): void {
                $q->where('user_id', $userId)
                    ->orWhereHas('members', fn ($mq) => $mq->where('user_id', $userId))
                    ->orWhereHas('personnel', fn ($pq) => $pq->where('user_id', $userId));
            })
            ->with([
                'event',
                'category',
                'members' => fn ($mq) => $mq->where('user_id', $userId),
                'personnel' => fn ($pq) => $pq->where('user_id', $userId),
            ])
            ->latest('registered_at')
            ->get();

        foreach ($participants as $p) {
            $isAthlete = $p->members->isNotEmpty() || ((int) $p->user_id === $userId && $p->personnel->isEmpty() && $p->community_id === null);
            $roles = [];
            if ($p->members->isNotEmpty()) {
                $roles[] = 'Atlet';
            }
            foreach ($p->personnel as $person) {
                $roles[] = (string) ($person->role_name ?: 'Tenaga Pendukung');
            }
            if ((int) $p->user_id === $userId && $roles === []) {
                $roles[] = $p->community_id ? 'Pengurus Tim' : 'Peserta';
            }
            $p->is_athlete = $isAthlete;
            $p->user_roles = array_values(array_unique($roles));
            $p->tasks = $isAthlete ? $this->getRequiredAthleteDocumentsForParticipant($p, $userId) : [];
            $p->can_upload = $isAthlete && ! in_array($p->status, ['confirmed', 'cancelled', 'rejected'], true);
        }

        $rolesById = collect(($this->personnelProvider ?? app(TeamPersonnelProvider::class))->roles())
            ->keyBy('id');
        $roleNameById = $rolesById->pluck('name', 'id');

        $drafts = RegistrationDraft::query()
            ->whereNull('participant_id')
            ->unexpired()
            ->whereHas('event', fn ($query) => $query->where('status', 'published'))
            ->latest('created_at')
            ->orderByDesc('id')
            // ponytail: encrypted payload requires a batched scan; add a transactional roster index when scan latency warrants it.
            ->lazy(100)
            ->filter(function (RegistrationDraft $draft) use ($userId): bool {
                try {
                    if ($draft->isSubmitted() || $draft->isExpired()) {
                        return false;
                    }
                    $payload = $draft->payload ?? [];
                    if ((int) $draft->user_id === $userId) {
                        return true;
                    }
                } catch (DecryptException) {
                    return false;
                }
                foreach ((array) ($payload['members'] ?? []) as $member) {
                    if (is_array($member) && isset($member['user_id']) && (int) $member['user_id'] === $userId) {
                        return true;
                    }
                }
                foreach ((array) ($payload['personnel'] ?? []) as $person) {
                    if (is_array($person) && isset($person['user_id']) && (int) $person['user_id'] === $userId) {
                        return true;
                    }
                }

                return false;
            })
            ->collect();

        $drafts = new Collection($drafts->values()->all());
        $drafts->load(['event', 'category', 'user:id,name,phone_number']);
        $rosterProvider = app(RosterProvider::class);

        foreach ($drafts as $draft) {
            $payload = $draft->payload ?? [];
            $isAthlete = collect((array) ($payload['members'] ?? []))
                ->contains(fn ($m): bool => is_array($m) && isset($m['user_id']) && (int) $m['user_id'] === $userId);
            $personnelRoles = collect((array) ($payload['personnel'] ?? []))
                ->filter(fn ($p): bool => is_array($p) && isset($p['user_id']) && (int) $p['user_id'] === $userId)
                ->map(fn (array $p): string => (string) ($roleNameById->get((int) ($p['role_id'] ?? 0)) ?? 'Tenaga Pendukung'))
                ->values()
                ->all();

            $roles = [];
            if ($isAthlete) {
                $roles[] = 'Atlet';
            }
            $roles = array_merge($roles, $personnelRoles);
            if ((int) $draft->user_id === $userId && ! in_array('Pengurus Tim', $roles, true)) {
                $roles[] = 'Pengurus Tim';
            }

            $draft->is_athlete = $isAthlete;
            $draft->user_roles = array_values(array_unique($roles));
            $draft->athlete_pending_approval = $isAthlete && (int) $draft->community_id > 0
                && $rosterProvider->athleteMembershipStatus((int) $draft->community_id, $userId) === 'pending';
            $draft->pic_name = (string) ($payload['contact_person'] ?? $draft->user?->name ?? 'Pengurus / Pelatih Tim');
            $draft->pic_phone = ($payload['contact_phone'] ?? $draft->user?->phone_number) ?: null;
            $draft->license_slots = collect((array) ($payload['personnel'] ?? []))
                ->filter(function ($p) use ($userId, $rolesById): bool {
                    if (! is_array($p) || (int) ($p['user_id'] ?? 0) !== $userId) {
                        return false;
                    }
                    $role = $rolesById->get((int) ($p['role_id'] ?? 0));

                    return is_array($role) && in_array($role['code'] ?? '', ['coach', 'assistant_coach'], true);
                })
                ->map(function (array $p) use ($draft, $userId, $rolesById): array {
                    $rid = (int) $p['role_id'];
                    $role = $rolesById->get($rid);
                    $staged = $draft->files['personnel_licenses'][$userId][$rid] ?? null;

                    return [
                        'role_id' => $rid,
                        'role_name' => (string) ($role['name'] ?? 'Coach'),
                        'uploaded' => is_array($staged) ? $staged : null,
                    ];
                })
                ->values()
                ->all();
            $draft->tasks = $isAthlete ? $this->getRequiredAthleteDocumentsForDraft($draft, $userId) : [];
            $draft->can_upload = $isAthlete && ! $draft->isExpired() && ! $draft->isSubmitted() && $draft->event?->status === 'published';
            $draft->can_upload_license = ! empty($draft->license_slots) && ! $draft->isExpired() && ! $draft->isSubmitted() && $draft->event?->status === 'published';
        }

        $data = [
            'participants' => $participants,
            'drafts' => $drafts,
        ];
        request()->attributes->set($cacheKey, $data);

        return $data;
    }

    /** @return array{event_ids: list<int>, action_event_ids: list<int>, action_count: int} */
    public function actionSummary(int $userId): array
    {
        $data = $this->getWorkspaceData($userId);
        $registrations = $data['drafts']->concat($data['participants']->whereNotIn('status', ['cancelled', 'rejected']));
        $actions = $registrations->filter(fn ($registration): bool => (bool) $registration->can_upload
            && collect($registration->tasks)->contains(fn (array $task): bool => ! $task['exists'] || $task['status'] === 'rejected'));

        return [
            'event_ids' => $registrations->pluck('event_id')->map(fn ($id): int => (int) $id)->unique()->values()->all(),
            'action_event_ids' => $actions->pluck('event_id')->map(fn ($id): int => (int) $id)->unique()->values()->all(),
            'action_count' => $actions->count(),
        ];
    }

    /**
     * @return list<array{code: string, name: string, exists: bool, status: ?string}>
     */
    public function getRequiredAthleteDocumentsForDraft(RegistrationDraft $draft, int $userId): array
    {
        $category = $draft->category;
        $requiredDocs = (array) ($category?->required_documents ?? []);
        if (empty($requiredDocs)) {
            return [];
        }

        $communityId = (int) $draft->community_id;
        $community = $communityId > 0 ? $this->communityLookup->find($communityId) : null;
        $subtype = $community?->subtype ?? 'club';

        $docTypeModels = DocumentType::query()
            ->whereIn('code', $requiredDocs)
            ->get()
            ->keyBy('code');

        $applicableDocs = [];
        foreach ($requiredDocs as $docCode) {
            /** @var DocumentType|null $meta */
            $meta = $docTypeModels->get($docCode);
            if (! $meta) {
                continue;
            }
            if ($meta->scope !== 'athlete') {
                continue;
            }
            if (! $meta->appliesToEntity($subtype)) {
                continue;
            }
            $applicableDocs[$docCode] = $meta;
        }

        if (empty($applicableDocs)) {
            return [];
        }

        $summaries = $this->vault->summaries($userId, array_keys($applicableDocs));

        $tasks = [];
        foreach ($applicableDocs as $code => $meta) {
            $summary = $summaries[$code] ?? ['exists' => false, 'status' => null];
            $tasks[] = [
                'code' => $code,
                'name' => $meta->name,
                'exists' => (bool) ($summary['exists'] ?? false),
                'status' => $summary['status'] ?? null,
            ];
        }

        return $tasks;
    }

    /**
     * @return list<array{code: string, name: string, exists: bool, status: ?string}>
     */
    public function getRequiredAthleteDocumentsForParticipant(EventParticipant $participant, int $userId): array
    {
        $category = $participant->category;
        $requiredDocs = (array) ($category?->required_documents ?? []);
        if (empty($requiredDocs)) {
            return [];
        }

        $communityId = (int) $participant->community_id;
        $community = $communityId > 0 ? $this->communityLookup->find($communityId) : null;
        $subtype = $community?->subtype ?? 'club';

        $docTypeModels = DocumentType::query()
            ->whereIn('code', $requiredDocs)
            ->get()
            ->keyBy('code');

        $applicableDocs = [];
        foreach ($requiredDocs as $docCode) {
            /** @var DocumentType|null $meta */
            $meta = $docTypeModels->get($docCode);
            if (! $meta) {
                continue;
            }
            if ($meta->scope !== 'athlete') {
                continue;
            }
            if (! $meta->appliesToEntity($subtype)) {
                continue;
            }
            $applicableDocs[$docCode] = $meta;
        }

        if (empty($applicableDocs)) {
            return [];
        }

        $summaries = $this->vault->summaries($userId, array_keys($applicableDocs));

        $tasks = [];
        foreach ($applicableDocs as $code => $meta) {
            $summary = $summaries[$code] ?? ['exists' => false, 'status' => null];
            $tasks[] = [
                'code' => $code,
                'name' => $meta->name,
                'exists' => (bool) ($summary['exists'] ?? false),
                'status' => $summary['status'] ?? null,
            ];
        }

        return $tasks;
    }

    public function uploadDocument(int $userId, string $kind, string $id, string $code, UploadedFile $file): void
    {
        abort_unless(in_array($kind, ['draft', 'participant'], true), 404, 'Tipe pendaftaran tidak valid.');

        if ($kind === 'draft') {
            /** @var RegistrationDraft $draft */
            $draft = RegistrationDraft::query()->where('id', $id)->firstOrFail();

            abort_if($draft->isExpired() || $draft->isSubmitted(), 422, 'Draft pendaftaran sudah kedaluwarsa atau telah dikirimkan.');
            abort_unless($draft->event?->status === 'published', 403, 'Turnamen tidak aktif.');

            $payload = $draft->payload ?? [];
            $members = $payload['members'] ?? [];
            $isMember = false;
            if (is_array($members)) {
                foreach ($members as $member) {
                    if (isset($member['user_id']) && (int) $member['user_id'] === $userId) {
                        $isMember = true;
                        break;
                    }
                }
            }
            abort_unless($isMember, 403, 'Anda bukan anggota tim dalam draft pendaftaran ini.');

            $category = $draft->category;
            $requiredDocs = (array) ($category?->required_documents ?? []);
            abort_unless(in_array($code, $requiredDocs, true), 422, 'Dokumen tidak disyaratkan oleh kategori ini.');

            $communityId = (int) $draft->community_id;
            $community = $communityId > 0 ? $this->communityLookup->find($communityId) : null;
            $subtype = $community?->subtype ?? 'club';

            /** @var DocumentType|null $docType */
            $docType = DocumentType::query()->where('code', $code)->first();
            abort_unless($docType && $docType->scope === 'athlete' && $docType->appliesToEntity($subtype), 422, 'Dokumen tidak valid untuk atlet.');

            $this->vault->upload($userId, $code, $file);
            request()->attributes->remove('athlete_workspace_'.$userId);

            return;
        }

        // participant
        /** @var EventParticipant $participant */
        $participant = EventParticipant::query()->where('id', $id)->firstOrFail();

        abort_if(in_array($participant->status, ['confirmed', 'cancelled', 'rejected'], true), 422, 'Status partisipasi tidak mengizinkan pengunggahan dokumen.');

        $isOwn = (int) $participant->user_id === $userId || $participant->members()->where('user_id', $userId)->exists();
        abort_unless($isOwn, 403, 'Anda tidak memiliki akses ke partisipasi ini.');

        $category = $participant->category;
        $requiredDocs = (array) ($category?->required_documents ?? []);
        abort_unless(in_array($code, $requiredDocs, true), 422, 'Dokumen tidak disyaratkan oleh kategori ini.');

        $communityId = (int) $participant->community_id;
        $community = $communityId > 0 ? $this->communityLookup->find($communityId) : null;
        $subtype = $community?->subtype ?? 'club';

        /** @var DocumentType|null $docType */
        $docType = DocumentType::query()->where('code', $code)->first();
        abort_unless($docType && $docType->scope === 'athlete' && $docType->appliesToEntity($subtype), 422, 'Dokumen tidak valid untuk atlet.');

        $this->vault->upload($userId, $code, $file);
        request()->attributes->remove('athlete_workspace_'.$userId);
    }

    public function uploadPersonnelLicense(int $userId, string $draftId, int $roleId, UploadedFile $file): void
    {
        if ($file->getSize() > 1024 * 1024) {
            throw ValidationException::withMessages([
                'license' => 'Ukuran gambar lisensi tidak boleh melebihi 1 MB.',
            ]);
        }

        $mime = (string) $file->getMimeType();
        if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            throw ValidationException::withMessages([
                'license' => 'Format lisensi harus berupa gambar (JPG, PNG, atau WebP).',
            ]);
        }

        $allowedRoles = collect(($this->personnelProvider ?? app(TeamPersonnelProvider::class))->roles())
            ->filter(fn (array $role): bool => ! empty($role['is_active']) && in_array($role['code'] ?? '', ['coach', 'assistant_coach'], true))
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        abort_unless(in_array($roleId, $allowedRoles, true), 422, 'Unggahan lisensi hanya diperbolehkan untuk peran Coach dan Assistant Coach.');

        $storedPath = null;
        $oldPath = null;

        try {
            DB::transaction(function () use ($userId, $draftId, $roleId, $file, &$storedPath, &$oldPath): void {
                /** @var RegistrationDraft $draft */
                $draft = RegistrationDraft::query()->whereKey($draftId)->lockForUpdate()->firstOrFail();

                abort_if($draft->isSubmitted() || $draft->isExpired() || $draft->event?->status !== 'published', 422, 'Draft pendaftaran sudah tidak dapat diperbarui.');

                $payload = $draft->payload ?? [];
                $inPersonnel = collect((array) ($payload['personnel'] ?? []))
                    ->contains(fn ($row): bool => is_array($row) && (int) ($row['user_id'] ?? 0) === $userId && (int) ($row['role_id'] ?? 0) === $roleId);

                abort_unless($inPersonnel, 403, 'Anda tidak terdaftar dalam peran pelatih tersebut pada draft ini.');

                $files = $draft->files ?? [];
                if (isset($files['personnel_licenses'][$userId][$roleId]['staged_path'])) {
                    $oldPath = (string) $files['personnel_licenses'][$userId][$roleId]['staged_path'];
                }

                $storedPath = $file->store("registration_drafts/{$draft->id}/personnel", 'local');
                if (! $storedPath) {
                    throw new \RuntimeException('Gagal menyimpan file lisensi.');
                }

                $files['personnel_licenses'] ??= [];
                $files['personnel_licenses'][$userId] ??= [];
                $files['personnel_licenses'][$userId][$roleId] = [
                    'name' => basename($file->getClientOriginalName()),
                    'size' => $file->getSize(),
                    'mime' => $file->getMimeType(),
                    'staged_path' => $storedPath,
                    'field_key' => "personnel_licenses.{$userId}.{$roleId}",
                ];

                $draft->update([
                    'files' => $files,
                    'revision' => (int) $draft->revision + 1,
                ]);
            });
        } catch (\Throwable $e) {
            if ($storedPath) {
                Storage::disk('local')->delete($storedPath);
            }
            throw $e;
        }

        if ($oldPath && $oldPath !== $storedPath) {
            Storage::disk('local')->delete($oldPath);
        }

        request()->attributes->remove('athlete_workspace_'.$userId);
    }
}
