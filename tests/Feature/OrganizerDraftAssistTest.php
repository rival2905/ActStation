<?php

declare(strict_types=1);

use App\Contracts\EmailDelivery;
use App\Models\User;
use App\Modules\Community\Models\Document;
use App\Modules\Event\Models\Event;
use App\Modules\Event\Models\EventCategory;
use App\Modules\Event\Models\EventParticipant;
use App\Modules\Event\Models\RegistrationDraft;
use App\Modules\MasterData\Models\DocumentType;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

uses(DatabaseTransactions::class);

test('organizer can assist completing a draft team and submit it with audit logs', function (): void {
    Storage::fake('local');

    $emailMock = Mockery::mock(EmailDelivery::class);
    $emailMock->shouldReceive('send')->andReturnNull();
    app()->instance(EmailDelivery::class, $emailMock);

    $organizerRole = Role::firstOrCreate(['name' => 'organizer', 'guard_name' => 'web'], ['panel_access' => 'external']);
    $memberRole = Role::firstOrCreate(['name' => 'member', 'guard_name' => 'web'], ['panel_access' => 'external']);

    $owner = User::factory()->create(['is_active' => true]);
    $owner->assignRole($organizerRole);

    $stranger = User::factory()->create(['is_active' => true]);
    $stranger->assignRole($organizerRole);

    $registrant = User::factory()->create(['is_active' => true]);
    $registrant->assignRole($memberRole);

    $athlete = User::factory()->create(['name' => 'Atlet Bantu 1', 'gender' => 'male', 'birth_date' => '2009-04-15', 'is_active' => true]);
    $athlete->assignRole($memberRole);

    $coach = User::factory()->create(['name' => 'Coach Bantu', 'email' => 'coach.bantu@example.com', 'is_active' => true]);
    $coach->assignRole($memberRole);

    DocumentType::firstOrCreate(['code' => 'photo'], ['name' => 'Pasfoto', 'scope' => 'athlete']);
    DocumentType::firstOrCreate(['code' => 'school_team_letter'], ['name' => 'Surat Tim', 'scope' => 'team']);

    $event = Event::factory()->create([
        'user_id' => $owner->id,
        'title' => 'Kejuaraan Uji Bantuan Panitia',
        'starts_at' => '2026-12-20 08:00:00',
    ]);

    $category = EventCategory::factory()->create([
        'event_id' => $event->id,
        'name' => 'SMA Putra',
        'min_roster' => 1,
        'max_roster' => 12,
        'max_teams' => 8,
        'required_documents' => ['photo', 'school_team_letter'],
    ]);

    $draft = RegistrationDraft::create([
        'id' => (string) Str::uuid(),
        'event_id' => $event->id,
        'event_category_id' => $category->id,
        'community_id' => 0,
        'user_id' => $registrant->id,
        'payload' => [
            'team_name' => 'Tanpa Nama',
            'members' => [],
            'personnel' => [],
        ],
        'expires_at' => now()->subDay(),
    ]);

    // Unauthorized organizer is blocked
    $this->actingAs($stranger)
        ->get(route('panel.organizer.teams.drafts.assist.show', [$event->id, $draft->id]))
        ->assertForbidden();

    // Owner views assist page
    $this->actingAs($owner)
        ->get(route('panel.organizer.teams.drafts.assist.show', [$event->id, $draft->id]))
        ->assertOk()
        ->assertSee('Mode Bantuan Panitia');

    // 1. Update team info + extend expiry
    $this->actingAs($owner)
        ->put(route('panel.organizer.teams.drafts.assist.info', [$event->id, $draft->id]), [
            'team_name' => 'SMAN 1 Dibantu Panitia',
            'contact_person' => 'Pembina Sekolah',
            'contact_phone' => '081234567899',
            'extend_days' => 7,
        ])
        ->assertRedirect();

    $draft->refresh();
    expect($draft->safePayload()['team_name'])->toBe('SMAN 1 Dibantu Panitia')
        ->and($draft->isExpired())->toBeFalse();

    // 2. Upload team document
    $this->actingAs($owner)
        ->post(route('panel.organizer.teams.drafts.assist.team-document', [$event->id, $draft->id]), [
            'doc_code' => 'school_team_letter',
            'document_file' => UploadedFile::fake()->create('surat-tim.pdf', 100, 'application/pdf'),
        ])
        ->assertRedirect();

    // 3. Add athlete + update jersey + upload athlete document
    $this->actingAs($owner)
        ->post(route('panel.organizer.teams.drafts.assist.members.add', [$event->id, $draft->id]), [
            'user_id' => $athlete->id,
            'jersey_number' => '10',
            'position' => 'PG',
            'is_captain' => 1,
        ])
        ->assertRedirect();

    $this->actingAs($owner)
        ->post(route('panel.organizer.teams.drafts.assist.athlete-document', [$event->id, $draft->id]), [
            'user_id' => $athlete->id,
            'doc_code' => 'photo',
            'document_file' => UploadedFile::fake()->image('pasfoto.png', 200, 200),
        ])
        ->assertRedirect();

    expect(Document::where('documentable_type', User::class)->where('documentable_id', $athlete->id)->where('category', 'photo')->exists())->toBeTrue();

    // 4. Add coach / personnel
    $this->actingAs($owner)
        ->post(route('panel.organizer.teams.drafts.assist.personnel.add', [$event->id, $draft->id]), [
            'email' => 'coach.bantu@example.com',
            'role_name' => 'Head Coach',
        ])
        ->assertRedirect();

    // 5. Submit draft on behalf of participant
    $this->actingAs($owner)
        ->post(route('panel.organizer.teams.drafts.assist.submit', [$event->id, $draft->id]))
        ->assertRedirect(route('panel.organizer.teams.index', ['event' => $event->id, 'tab' => 'registered']));

    $draft->refresh();
    expect($draft->participant_id)->not->toBeNull();

    $participant = EventParticipant::with(['members', 'personnel'])->find($draft->participant_id);
    expect($participant)->not->toBeNull()
        ->and($participant->team_name)->toBe('SMAN 1 Dibantu Panitia')
        ->and($participant->members)->toHaveCount(1)
        ->and($participant->personnel)->toHaveCount(1)
        ->and(Document::where('documentable_type', EventParticipant::class)->where('documentable_id', $participant->id)->where('category', 'school_team_letter')->exists())->toBeTrue();

    // Audit log recorded
    expect(DB::table('activity_logs')->where('user_id', $owner->id)->where('event', 'draft_assist_submit')->exists())->toBeTrue();
});

test('draft assist roster prioritizes incomplete athletes ahead of complete ones', function (): void {
    $organizerRole = Role::firstOrCreate(['name' => 'organizer', 'guard_name' => 'web'], ['panel_access' => 'external']);
    $memberRole = Role::firstOrCreate(['name' => 'member', 'guard_name' => 'web'], ['panel_access' => 'external']);

    $owner = User::factory()->create(['is_active' => true]);
    $owner->assignRole($organizerRole);

    $registrant = User::factory()->create(['is_active' => true]);
    $registrant->assignRole($memberRole);

    DocumentType::firstOrCreate(['code' => 'photo'], ['name' => 'Pasfoto', 'scope' => 'athlete']);
    DocumentType::firstOrCreate(['code' => 'student_card'], ['name' => 'Kartu Pelajar', 'scope' => 'athlete']);

    $event = Event::factory()->create([
        'user_id' => $owner->id,
        'title' => 'Kejuaraan Urutan Draft Assist',
        'starts_at' => '2026-12-20 08:00:00',
    ]);

    $category = EventCategory::factory()->create([
        'event_id' => $event->id,
        'name' => 'SMA Putra',
        'min_roster' => 1,
        'max_roster' => 12,
        'required_documents' => ['photo', 'student_card'],
    ]);

    $completeOne = User::factory()->create(['name' => 'Atlet Lengkap Satu', 'is_active' => true]);
    $incompleteOne = User::factory()->create(['name' => 'Atlet Kurang Dua Dok', 'is_active' => true]);
    $completeTwo = User::factory()->create(['name' => 'Atlet Lengkap Dua', 'is_active' => true]);
    $incompleteTwo = User::factory()->create(['name' => 'Atlet Kurang Satu Dok', 'is_active' => true]);

    foreach ([$completeOne, $completeTwo] as $user) {
        Document::create([
            'documentable_type' => User::class,
            'documentable_id' => $user->id,
            'category' => 'photo',
            'name' => 'Pasfoto.png',
            'file_path' => 'athlete_documents/sample.png',
            'status' => 'pending',
            'is_public' => false,
        ]);
        Document::create([
            'documentable_type' => User::class,
            'documentable_id' => $user->id,
            'category' => 'student_card',
            'name' => 'Kartu.png',
            'file_path' => 'athlete_documents/sample.png',
            'status' => 'pending',
            'is_public' => false,
        ]);
    }

    // Only 1 of 2 docs present for $incompleteTwo
    Document::create([
        'documentable_type' => User::class,
        'documentable_id' => $incompleteTwo->id,
        'category' => 'photo',
        'name' => 'Pasfoto.png',
        'file_path' => 'athlete_documents/sample.png',
        'status' => 'pending',
        'is_public' => false,
    ]);

    $draft = RegistrationDraft::create([
        'id' => (string) Str::uuid(),
        'event_id' => $event->id,
        'event_category_id' => $category->id,
        'community_id' => 0,
        'user_id' => $registrant->id,
        'payload' => [
            'team_name' => 'Tim Uji Urutan',
            'members' => [
                ['user_id' => $completeOne->id],
                ['user_id' => $incompleteOne->id],
                ['user_id' => $completeTwo->id],
                ['user_id' => $incompleteTwo->id],
            ],
            'personnel' => [],
        ],
        'expires_at' => now()->addDays(2),
    ]);

    $response = $this->actingAs($owner)
        ->get(route('panel.organizer.teams.drafts.assist.show', [$event->id, $draft->id]))
        ->assertOk()
        ->assertSee('Belum lengkap di atas')
        ->assertSee('Kurang 2')
        ->assertSee('Kurang 1')
        ->assertSee('Lengkap');

    $rosterRows = $response->viewData('rosterRows');

    expect($rosterRows->pluck('name')->all())->toBe([
        'Atlet Kurang Dua Dok',
        'Atlet Kurang Satu Dok',
        'Atlet Lengkap Satu',
        'Atlet Lengkap Dua',
    ])->and($rosterRows->pluck('no')->all())->toBe([1, 2, 3, 4]);
});

test('draft assist prevents duplicate jersey numbers on add, update, and submit without database error', function (): void {
    $organizerRole = Role::firstOrCreate(['name' => 'organizer', 'guard_name' => 'web'], ['panel_access' => 'external']);
    $memberRole = Role::firstOrCreate(['name' => 'member', 'guard_name' => 'web'], ['panel_access' => 'external']);

    $owner = User::factory()->create(['is_active' => true]);
    $owner->assignRole($organizerRole);

    $registrant = User::factory()->create(['is_active' => true]);
    $registrant->assignRole($memberRole);

    $event = Event::factory()->create([
        'user_id' => $owner->id,
        'title' => 'Kejuaraan Cek Jersey Duplikat',
        'starts_at' => '2026-12-20 08:00:00',
    ]);

    $category = EventCategory::factory()->create([
        'event_id' => $event->id,
        'name' => 'SMA Putra',
        'min_roster' => 1,
        'max_roster' => 12,
        'max_teams' => 8,
        'required_documents' => [],
    ]);

    $athleteOne = User::factory()->create(['name' => 'Atlet Jersey A', 'is_active' => true]);
    $athleteTwo = User::factory()->create(['name' => 'Atlet Jersey B', 'is_active' => true]);
    $athleteThree = User::factory()->create(['name' => 'Atlet Jersey C', 'is_active' => true]);

    $draft = RegistrationDraft::create([
        'id' => (string) Str::uuid(),
        'event_id' => $event->id,
        'event_category_id' => $category->id,
        'community_id' => 0,
        'user_id' => $registrant->id,
        'payload' => [
            'team_name' => 'Tim Uji Jersey',
            'contact_person' => 'Pembina Tim',
            'contact_phone' => '081234567800',
            'members' => [
                ['user_id' => $athleteOne->id, 'jersey_number' => '1', 'position' => 'PG', 'is_captain' => true],
                ['user_id' => $athleteTwo->id, 'jersey_number' => '1', 'position' => 'SG', 'is_captain' => false],
            ],
            'personnel' => [],
        ],
        'expires_at' => now()->addDays(2),
    ]);

    // 1. Show page flags duplicate jersey and disables submit
    $showResponse = $this->actingAs($owner)
        ->get(route('panel.organizer.teams.drafts.assist.show', [$event->id, $draft->id]))
        ->assertOk()
        ->assertSee('dipakai ganda')
        ->assertSee('duplikat');

    expect($showResponse->viewData('canSubmitNow'))->toBeFalse();

    // 2. Submit fails gracefully with error flash (no 500 UniqueConstraintViolationException)
    $this->actingAs($owner)
        ->post(route('panel.organizer.teams.drafts.assist.submit', [$event->id, $draft->id]))
        ->assertRedirect()
        ->assertSessionHas('error');

    expect(EventParticipant::where('event_id', $event->id)->count())->toBe(0);

    // 3. Adding athlete with numerically duplicate jersey '01' is rejected
    $this->actingAs($owner)
        ->post(route('panel.organizer.teams.drafts.assist.members.add', [$event->id, $draft->id]), [
            'user_id' => $athleteThree->id,
            'jersey_number' => '01',
            'position' => 'SF',
        ])
        ->assertRedirect()
        ->assertSessionHas('error');

    // 4. Updating athlete to duplicate jersey is rejected
    $this->actingAs($owner)
        ->put(route('panel.organizer.teams.drafts.assist.members.update', [$event->id, $draft->id, $athleteTwo->id]), [
            'jersey_number' => '1',
            'position' => 'SG',
        ])
        ->assertRedirect()
        ->assertSessionHas('error');

    // 5. Fix duplicate jersey to '0', then submit succeeds cleanly
    $this->actingAs($owner)
        ->put(route('panel.organizer.teams.drafts.assist.members.update', [$event->id, $draft->id, $athleteTwo->id]), [
            'jersey_number' => '0',
            'position' => 'SG',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->actingAs($owner)
        ->post(route('panel.organizer.teams.drafts.assist.submit', [$event->id, $draft->id]))
        ->assertRedirect(route('panel.organizer.teams.index', ['event' => $event->id, 'tab' => 'registered']));

    $participant = EventParticipant::with('members')->where('event_id', $event->id)->first();
    expect($participant)->not->toBeNull();
    expect($participant->members->pluck('jersey_number', 'user_id')->all())->toBe([
        $athleteOne->id => 1,
        $athleteTwo->id => 0,
    ]);
});
