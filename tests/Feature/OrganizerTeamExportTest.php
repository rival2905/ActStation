<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Community\Models\Document;
use App\Modules\Event\Models\Event;
use App\Modules\Event\Models\EventCategory;
use App\Modules\Event\Models\EventCommitteeMember;
use App\Modules\Event\Models\EventCommitteeRole;
use App\Modules\Event\Models\EventParticipant;
use App\Modules\Event\Models\EventParticipantMember;
use App\Modules\Event\Models\RegistrationDraft;
use App\Modules\MasterData\Models\DocumentType;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

uses(DatabaseTransactions::class);

test('organizer can export registered teams summary roster and print checklist plus drafts', function (): void {
    $organizerRole = Role::firstOrCreate(['name' => 'organizer', 'guard_name' => 'web'], ['panel_access' => 'external']);
    $memberRole = Role::firstOrCreate(['name' => 'member', 'guard_name' => 'web'], ['panel_access' => 'external']);

    $owner = User::factory()->create(['is_active' => true]);
    $owner->assignRole($organizerRole);

    $stranger = User::factory()->create(['is_active' => true]);
    $stranger->assignRole($organizerRole);

    $athlete = User::factory()->create([
        'name' => 'Raka Pratama Export',
        'gender' => 'male',
        'birth_date' => '2009-05-10',
        'is_active' => true,
    ]);
    $athlete->assignRole($memberRole);

    $event = Event::factory()->create([
        'user_id' => $owner->id,
        'title' => 'Kejuaraan Uji Export 2026',
        'starts_at' => '2026-12-20 08:00:00',
    ]);

    $category = EventCategory::factory()->create([
        'event_id' => $event->id,
        'name' => 'SMA Putra',
    ]);

    $participant = EventParticipant::withoutEvents(function () use ($event, $category, $owner): EventParticipant {
        return EventParticipant::create([
            'event_id' => $event->id,
            'event_category_id' => $category->id,
            'registrant_type' => 'community',
            'user_id' => $owner->id,
            'team_name' => '=SMA Uji Export',
            'contact_person' => 'Coach Uji',
            'contact_phone' => '081234567890',
            'status' => 'confirmed',
            'registered_at' => now(),
        ]);
    });

    EventParticipantMember::create([
        'event_participant_id' => $participant->id,
        'user_id' => $athlete->id,
        'team_role' => 'player',
        'jersey_number' => '11',
        'is_captain' => true,
        'position' => 'PG',
    ]);

    RegistrationDraft::create([
        'id' => (string) Str::uuid(),
        'event_id' => $event->id,
        'event_category_id' => $category->id,
        'community_id' => 999999,
        'user_id' => $owner->id,
        'payload' => [
            'team_name' => 'Tim Draft Uji',
            'contact_person' => 'PIC Draft',
            'contact_phone' => '081299998888',
            'members' => [
                ['user_id' => $athlete->id],
            ],
        ],
        'expires_at' => now()->addDays(2),
    ]);

    // Unauthorized organizer is blocked
    $this->actingAs($stranger)
        ->get(route('panel.organizer.teams.export', ['event' => $event->id, 'tab' => 'registered']))
        ->assertForbidden();

    // Registered teams summary CSV
    $summaryResponse = $this->actingAs($owner)
        ->get(route('panel.organizer.teams.export', ['event' => $event->id, 'tab' => 'registered', 'scope' => 'summary']));
    $summaryResponse->assertOk();
    $summaryCsv = $summaryResponse->streamedContent();
    expect($summaryCsv)->toStartWith("\xEF\xBB\xBF")
        ->and($summaryCsv)->toContain('Cek Hadir TM / Registrasi Ulang')
        ->and($summaryCsv)->toContain("'=SMA Uji Export")
        ->and($summaryCsv)->toContain('Coach Uji');

    // Registered teams detail roster CSV
    $rosterResponse = $this->actingAs($owner)
        ->get(route('panel.organizer.teams.export', ['event' => $event->id, 'tab' => 'registered', 'scope' => 'roster']));
    $rosterResponse->assertOk();
    $rosterCsv = $rosterResponse->streamedContent();
    expect($rosterCsv)->toContain('Raka Pratama Export')
        ->and($rosterCsv)->toContain('11')
        ->and($rosterCsv)->toContain('PG');

    // Print checklist view (registered)
    $this->actingAs($owner)
        ->get(route('panel.organizer.teams.export', ['event' => $event->id, 'tab' => 'registered', 'scope' => 'print']))
        ->assertOk()
        ->assertSee('Daftar Hadir &amp; Checklist Registrasi Ulang Tim', false)
        ->assertSee('=SMA Uji Export');

    // Drafts CSV export
    $draftResponse = $this->actingAs($owner)
        ->get(route('panel.organizer.teams.export', ['event' => $event->id, 'tab' => 'drafts', 'scope' => 'summary']));
    $draftResponse->assertOk();
    $draftCsv = $draftResponse->streamedContent();
    expect($draftCsv)->toContain('Tim Draft Uji')
        ->and($draftCsv)->toContain('PIC Draft')
        ->and($draftCsv)->toContain('Yang Harus Dilengkapi')
        ->and($draftCsv)->toContain('Catatan Follow-up Panitia');

    // Print checklist view (drafts)
    $this->actingAs($owner)
        ->get(route('panel.organizer.teams.export', ['event' => $event->id, 'tab' => 'drafts', 'scope' => 'print']))
        ->assertOk()
        ->assertSee('Daftar Follow-Up Draft Pendaftaran')
        ->assertSee('Yang Harus Dilengkapi')
        ->assertSee('Tim Draft Uji')
        ->assertSee('Tambahkan pelatih / ofisial tim');
});

test('organizer complete ZIP export bundles teams rosters and only category-scoped documents', function (): void {
    Storage::fake('local');

    $organizerRole = Role::firstOrCreate(['name' => 'organizer', 'guard_name' => 'web'], ['panel_access' => 'external']);
    $memberRole = Role::firstOrCreate(['name' => 'member', 'guard_name' => 'web'], ['panel_access' => 'external']);

    $owner = User::factory()->create(['is_active' => true]);
    $owner->assignRole($organizerRole);

    $athlete = User::factory()->create([
        'name' => 'Dimas Saputra ZIP',
        'gender' => 'male',
        'birth_date' => '2009-08-12',
        'is_active' => true,
    ]);
    $athlete->assignRole($memberRole);

    DocumentType::firstOrCreate(['code' => 'photo'], ['name' => 'Pasfoto', 'scope' => 'athlete']);
    DocumentType::firstOrCreate(['code' => 'school_team_letter'], ['name' => 'Surat Tim', 'scope' => 'team']);
    DocumentType::firstOrCreate(['code' => 'family_card'], ['name' => 'KK', 'scope' => 'athlete']);

    $event = Event::factory()->create([
        'user_id' => $owner->id,
        'title' => 'Kejuaraan ZIP 2026',
        'starts_at' => '2026-12-20 08:00:00',
    ]);

    $category = EventCategory::factory()->create([
        'event_id' => $event->id,
        'name' => 'SMA Putra',
        'required_documents' => ['photo', 'school_team_letter'],
    ]);

    $participant = EventParticipant::withoutEvents(function () use ($event, $category, $owner): EventParticipant {
        return EventParticipant::create([
            'event_id' => $event->id,
            'event_category_id' => $category->id,
            'registrant_type' => 'community',
            'user_id' => $owner->id,
            'team_name' => 'SMAN 1 ZIP',
            'contact_person' => 'Pembina ZIP',
            'contact_phone' => '081200001111',
            'status' => 'confirmed',
            'registered_at' => now(),
        ]);
    });

    EventParticipantMember::create([
        'event_participant_id' => $participant->id,
        'user_id' => $athlete->id,
        'team_role' => 'player',
        'jersey_number' => '7',
        'is_captain' => true,
        'position' => 'SG',
    ]);

    Storage::disk('local')->put('test_zip/surat.pdf', '%PDF-1.4 dummy');
    Storage::disk('local')->put('test_zip/pasfoto.png', 'png-dummy');
    Storage::disk('local')->put('test_zip/kk-private.pdf', 'secret-kk');

    Document::create([
        'documentable_type' => EventParticipant::class,
        'documentable_id' => $participant->id,
        'category' => 'school_team_letter',
        'name' => 'Surat Tugas SMAN 1.pdf',
        'file_path' => 'test_zip/surat.pdf',
        'status' => 'verified',
        'is_public' => false,
    ]);

    Document::create([
        'documentable_type' => User::class,
        'documentable_id' => $athlete->id,
        'category' => 'photo',
        'name' => 'Pasfoto Dimas.png',
        'file_path' => 'test_zip/pasfoto.png',
        'status' => 'verified',
        'is_public' => false,
    ]);

    // Unrelated private vault document NOT in category required_documents
    Document::create([
        'documentable_type' => User::class,
        'documentable_id' => $athlete->id,
        'category' => 'family_card',
        'name' => 'KK Rahasia.pdf',
        'file_path' => 'test_zip/kk-private.pdf',
        'status' => 'verified',
        'is_public' => false,
    ]);

    $response = $this->actingAs($owner)
        ->get(route('panel.organizer.teams.export', [
            'event' => $event->id,
            'tab' => 'registered',
            'scope' => 'complete',
        ]));

    $response->assertOk();
    $zipPath = $response->baseResponse->getFile()->getPathname();

    $zip = new ZipArchive;
    expect($zip->open($zipPath))->toBeTrue();

    $entries = [];
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $entries[] = $zip->getNameIndex($i);
    }
    $zip->close();

    expect($entries)->toContain('01_Ringkasan_Tim.csv')
        ->and($entries)->toContain('02_Detail_Roster_dan_Dokumen.csv')
        ->and(collect($entries)->contains(fn ($e) => str_contains($e, 'school_team_letter_')))->toBeTrue()
        ->and(collect($entries)->contains(fn ($e) => str_contains($e, 'photo_')))->toBeTrue()
        ->and(collect($entries)->contains(fn ($e) => str_contains($e, 'family_card')))->toBeFalse();

    // PDF Recapitulation table view (summary + per-team roster & document statuses)
    $this->actingAs($owner)
        ->get(route('panel.organizer.teams.export', [
            'event' => $event->id,
            'tab' => 'registered',
            'scope' => 'recap',
        ]))
        ->assertOk()
        ->assertSee('Rekapitulasi Peserta &amp; Registrasi Ulang Tim', false)
        ->assertSee('SMAN 1 ZIP')
        ->assertSee('Dimas Saputra ZIP')
        ->assertSee('Pasfoto')
        ->assertDontSee('KK Rahasia');
});

test('approved committee with teams.view can export full PDF recap for registered teams and drafts', function (): void {
    $organizerRole = Role::firstOrCreate(['name' => 'organizer', 'guard_name' => 'web'], ['panel_access' => 'external']);
    $memberRole = Role::firstOrCreate(['name' => 'member', 'guard_name' => 'web'], ['panel_access' => 'external']);

    $owner = User::factory()->create(['is_active' => true]);
    $owner->assignRole($organizerRole);

    $verifikator = User::factory()->create(['is_active' => true]);
    $verifikator->assignRole($memberRole);

    $dokumentasi = User::factory()->create(['is_active' => true]);
    $dokumentasi->assignRole($memberRole);

    $athlete = User::factory()->create(['name' => 'Atlet Draft Panitia', 'gender' => 'male', 'birth_date' => '2009-03-10', 'is_active' => true]);
    $athlete->assignRole($memberRole);

    $event = Event::factory()->create(['user_id' => $owner->id, 'title' => 'Event Uji Panitia Rekap', 'starts_at' => '2026-12-20 08:00:00']);
    $category = EventCategory::factory()->create(['event_id' => $event->id, 'name' => 'SMA Putra', 'required_documents' => ['photo']]);
    DocumentType::firstOrCreate(['code' => 'photo'], ['name' => 'Pasfoto', 'scope' => 'athlete']);

    $roleView = EventCommitteeRole::create([
        'event_id' => $event->id,
        'name' => 'Verifikator',
        'capabilities' => ['teams.view', 'teams.review'],
        'is_active' => true,
    ]);
    EventCommitteeMember::create([
        'event_id' => $event->id,
        'event_committee_role_id' => $roleView->id,
        'user_id' => $verifikator->id,
        'status' => 'approved',
        'consented_at' => now(),
    ]);

    $roleNoView = EventCommitteeRole::create([
        'event_id' => $event->id,
        'name' => 'Dokumentasi',
        'capabilities' => [],
        'is_active' => true,
    ]);
    EventCommitteeMember::create([
        'event_id' => $event->id,
        'event_committee_role_id' => $roleNoView->id,
        'user_id' => $dokumentasi->id,
        'status' => 'approved',
        'consented_at' => now(),
    ]);

    RegistrationDraft::create([
        'id' => (string) Str::uuid(),
        'event_id' => $event->id,
        'event_category_id' => $category->id,
        'community_id' => 0,
        'user_id' => $owner->id,
        'payload' => [
            'team_name' => 'Draft Uji Rekap Panitia',
            'contact_person' => 'PIC Draft Panitia',
            'contact_phone' => '081277776666',
            'members' => [
                ['user_id' => $athlete->id, 'jersey_number' => '9', 'position' => 'SF', 'is_captain' => true],
            ],
        ],
        'expires_at' => now()->addDays(3),
    ]);

    RegistrationDraft::create([
        'id' => (string) Str::uuid(),
        'event_id' => $event->id,
        'event_category_id' => $category->id,
        'community_id' => 0,
        'user_id' => $owner->id,
        'payload' => [
            'team_name' => 'Draft Kedaluwarsa Uji',
            'contact_person' => 'PIC Lama',
            'contact_phone' => '081200000000',
            'members' => [],
        ],
        'expires_at' => now()->subDay(),
    ]);

    // Committee without teams.view is forbidden
    $this->actingAs($dokumentasi)
        ->get(route('panel.organizer.teams.export', ['event' => $event->id, 'tab' => 'registered', 'scope' => 'recap']))
        ->assertForbidden();

    // Committee with teams.view can print full PDF recap for both registered and drafts
    $this->actingAs($verifikator)
        ->get(route('panel.organizer.teams.export', ['event' => $event->id, 'tab' => 'registered', 'scope' => 'recap']))
        ->assertOk()
        ->assertSee('Rekapitulasi Peserta &amp; Registrasi Ulang Tim', false);

    $this->actingAs($verifikator)
        ->get(route('panel.organizer.teams.export', ['event' => $event->id, 'tab' => 'drafts', 'scope' => 'recap', 'exclude_expired' => 1]))
        ->assertOk()
        ->assertSee('Rekapitulasi Lengkap Draft Pendaftaran &amp; Roster Atlet', false)
        ->assertSee('Draft Uji Rekap Panitia')
        ->assertSee('Atlet Draft Panitia')
        ->assertDontSee('Draft Kedaluwarsa Uji');

    // Without exclude_expired, expired draft is included
    $this->actingAs($verifikator)
        ->get(route('panel.organizer.teams.export', ['event' => $event->id, 'tab' => 'drafts', 'scope' => 'recap']))
        ->assertOk()
        ->assertSee('Draft Kedaluwarsa Uji');

    // Lembar Prepare & Absensi Pemain (blank jersey number + attendance checkbox) for drafts
    $this->actingAs($verifikator)
        ->get(route('panel.organizer.teams.export', ['event' => $event->id, 'tab' => 'drafts', 'scope' => 'prepare', 'exclude_expired' => 1]))
        ->assertOk()
        ->assertSee('Lembar Prepare &amp; Kehadiran Pemain', false)
        ->assertSee('Draft Uji Rekap Panitia')
        ->assertSee('Atlet Draft Panitia')
        ->assertSee('No. Punggung')
        ->assertSee('Hadir');
});

test('organizer and committee can export fast team report PDF with athlete photos and without document check columns', function (): void {
    Storage::fake('local');
    Storage::fake('public');

    $organizerRole = Role::firstOrCreate(['name' => 'organizer', 'guard_name' => 'web'], ['panel_access' => 'external']);
    $memberRole = Role::firstOrCreate(['name' => 'member', 'guard_name' => 'web'], ['panel_access' => 'external']);

    $owner = User::factory()->create(['is_active' => true]);
    $owner->assignRole($organizerRole);

    $stranger = User::factory()->create(['is_active' => true]);
    $stranger->assignRole($organizerRole);

    $verifikator = User::factory()->create(['is_active' => true]);
    $verifikator->assignRole($memberRole);

    DocumentType::firstOrCreate(['code' => 'photo'], ['name' => 'Pasfoto Formal Atlet', 'scope' => 'athlete']);
    DocumentType::firstOrCreate(['code' => 'student_card'], ['name' => 'Kartu Pelajar', 'scope' => 'athlete']);
    DocumentType::firstOrCreate(['code' => 'report_card'], ['name' => 'Halaman Biodata Raport Aktif / NISN', 'scope' => 'athlete']);
    DocumentType::firstOrCreate(['code' => 'school_team_letter'], ['name' => 'Surat Keterangan Sekolah untuk Tim', 'scope' => 'team']);

    $event = Event::factory()->create([
        'user_id' => $owner->id,
        'title' => 'Kejuaraan Laporan Foto 2026',
        'starts_at' => '2026-12-20 08:00:00',
    ]);

    $category = EventCategory::factory()->create([
        'event_id' => $event->id,
        'name' => 'Pelajar SMA Putra',
        'required_documents' => ['photo', 'student_card', 'report_card', 'school_team_letter'],
    ]);

    $roleView = EventCommitteeRole::create([
        'event_id' => $event->id,
        'name' => 'Verifikator',
        'capabilities' => ['teams.view'],
        'is_active' => true,
    ]);
    EventCommitteeMember::create([
        'event_id' => $event->id,
        'event_committee_role_id' => $roleView->id,
        'user_id' => $verifikator->id,
        'status' => 'approved',
        'consented_at' => now(),
    ]);

    Storage::disk('local')->put('athlete_documents/photo-doc.png', 'png-data');
    Storage::disk('public')->put('avatars/avatar-two.jpg', 'jpg-data');

    $athleteWithDocPhoto = User::factory()->create([
        'name' => 'Atlet Foto Dokumen',
        'gender' => 'male',
        'birth_date' => '2009-01-15',
        'is_active' => true,
    ]);
    $athleteWithDocPhoto->assignRole($memberRole);

    $athleteWithAvatar = User::factory()->create([
        'name' => 'Atlet Foto Avatar',
        'gender' => 'male',
        'birth_date' => '2009-02-20',
        'image' => 'avatars/avatar-two.jpg',
        'is_active' => true,
    ]);
    $athleteWithAvatar->assignRole($memberRole);

    $athleteNoPhoto = User::factory()->create([
        'name' => 'Atlet Tanpa Foto',
        'gender' => 'male',
        'birth_date' => '2009-03-25',
        'image' => null,
        'is_active' => true,
    ]);
    $athleteNoPhoto->assignRole($memberRole);

    $participant = EventParticipant::withoutEvents(function () use ($event, $category, $owner): EventParticipant {
        return EventParticipant::create([
            'event_id' => $event->id,
            'event_category_id' => $category->id,
            'registrant_type' => 'community',
            'user_id' => $owner->id,
            'team_name' => 'SMAN 1 Laporan',
            'contact_person' => 'Coach Laporan',
            'contact_phone' => '081233334444',
            'status' => 'confirmed',
            'registered_at' => now(),
        ]);
    });

    EventParticipantMember::create([
        'event_participant_id' => $participant->id,
        'user_id' => $athleteWithDocPhoto->id,
        'team_role' => 'player',
        'jersey_number' => '4',
        'is_captain' => true,
        'position' => 'PG',
    ]);
    EventParticipantMember::create([
        'event_participant_id' => $participant->id,
        'user_id' => $athleteWithAvatar->id,
        'team_role' => 'player',
        'jersey_number' => '8',
        'is_captain' => false,
        'position' => 'SG',
    ]);
    EventParticipantMember::create([
        'event_participant_id' => $participant->id,
        'user_id' => $athleteNoPhoto->id,
        'team_role' => 'player',
        'jersey_number' => '12',
        'is_captain' => false,
        'position' => 'SF',
    ]);

    Document::create([
        'documentable_type' => User::class,
        'documentable_id' => $athleteWithDocPhoto->id,
        'category' => 'photo',
        'name' => 'Pasfoto Atlet Satu.png',
        'file_path' => 'athlete_documents/photo-doc.png',
        'status' => 'verified',
        'is_public' => false,
    ]);

    $draftActive = RegistrationDraft::create([
        'id' => (string) Str::uuid(),
        'event_id' => $event->id,
        'event_category_id' => $category->id,
        'community_id' => 0,
        'user_id' => $owner->id,
        'payload' => [
            'team_name' => 'Draft Aktif Laporan',
            'contact_person' => 'PIC Draft',
            'contact_phone' => '081255556666',
            'members' => [
                ['user_id' => $athleteWithDocPhoto->id, 'jersey_number' => '4', 'position' => 'PG', 'is_captain' => true],
            ],
        ],
        'expires_at' => now()->addDays(2),
    ]);

    RegistrationDraft::create([
        'id' => (string) Str::uuid(),
        'event_id' => $event->id,
        'event_category_id' => $category->id,
        'community_id' => 0,
        'user_id' => $owner->id,
        'payload' => [
            'team_name' => 'Draft Expired Laporan',
            'contact_person' => 'PIC Lama',
            'contact_phone' => '081200000000',
            'members' => [],
        ],
        'expires_at' => now()->subDay(),
    ]);

    // Unauthorized organizer is forbidden
    $this->actingAs($stranger)
        ->get(route('panel.organizer.teams.export', ['event' => $event->id, 'tab' => 'registered', 'scope' => 'report']))
        ->assertForbidden();

    $expectedDocPhotoUrl = route('panel.organizer.teams.inspection.download', [
        'event' => $event->id,
        'kind' => 'participant',
        'id' => $participant->id,
        'owner' => $athleteWithDocPhoto->id,
        'code' => 'photo',
        'preview' => 1,
    ]);

    $this->actingAs($verifikator)
        ->get(route('panel.organizer.teams.export', ['event' => $event->id, 'tab' => 'registered', 'scope' => 'report']))
        ->assertOk()
        ->assertSee('Laporan Rekapitulasi Tim')
        ->assertSee('SMAN 1 Laporan')
        ->assertSee('Atlet Foto Dokumen')
        ->assertSee('Atlet Foto Avatar')
        ->assertSee('Atlet Tanpa Foto')
        ->assertSee('<img', false)
        ->assertSee($expectedDocPhotoUrl, false)
        ->assertSee('storage/avatars/avatar-two.jpg')
        ->assertSee('Tanpa Foto')
        ->assertDontSee('Kartu Pelajar')
        ->assertDontSee('Halaman Biodata Raport Aktif')
        ->assertDontSee('Cek Fisik')
        ->assertDontSee('Paraf');

    $expectedDraftPhotoUrl = route('panel.organizer.teams.inspection.download', [
        'event' => $event->id,
        'kind' => 'draft',
        'id' => $draftActive->id,
        'owner' => $athleteWithDocPhoto->id,
        'code' => 'photo',
        'preview' => 1,
    ]);

    $this->actingAs($owner)
        ->get(route('panel.organizer.teams.export', ['event' => $event->id, 'tab' => 'drafts', 'scope' => 'report', 'exclude_expired' => 1]))
        ->assertOk()
        ->assertSee('Laporan Rekapitulasi Draft Tim')
        ->assertSee('Draft Aktif Laporan')
        ->assertSee($expectedDraftPhotoUrl, false)
        ->assertDontSee('Draft Expired Laporan')
        ->assertDontSee('Kartu Pelajar')
        ->assertDontSee('Halaman Biodata Raport Aktif')
        ->assertDontSee('Cek Fisik')
        ->assertDontSee('Paraf');
});
