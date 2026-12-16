<?php

declare(strict_types=1);

use App\Contracts\EmailDelivery;
use App\Models\User;
use App\Modules\Community\Models\Community;
use App\Modules\Event\Models\Event;
use App\Modules\Event\Models\EventCategory;
use App\Modules\Event\Models\RegistrationDraft;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Role;

uses(DatabaseTransactions::class);

test('organizer can view draft teams tab in event teams page', function (): void {
    Role::firstOrCreate(['name' => 'organizer', 'guard_name' => 'web', 'panel_access' => 'external']);
    $organizer = User::factory()->create(['is_active' => true]);
    $organizer->assignRole('organizer');

    $event = Event::factory()->create([
        'user_id' => $organizer->id,
        'status' => 'published',
    ]);

    $category = EventCategory::factory()->create([
        'event_id' => $event->id,
        'name' => 'Kategori Uji',
    ]);

    $community = Community::factory()->create([
        'name' => 'Klub Uji Basket',
        'is_active' => true,
    ]);

    $draft = RegistrationDraft::create([
        'event_id' => $event->id,
        'event_category_id' => $category->id,
        'community_id' => $community->id,
        'user_id' => $organizer->id,
        'payload' => [
            'team_name' => 'Tim Harimau Draft',
            'contact_person' => 'Budi PIC',
            'contact_phone' => '08123456789',
            'members' => [
                ['user_id' => $organizer->id],
            ],
        ],
        'revision' => 1,
        'expires_at' => now()->addWeek(),
    ]);

    $response = $this->actingAs($organizer)
        ->get(route('panel.organizer.teams.index', ['event' => $event->id, 'tab' => 'drafts']));

    $response->assertOk()
        ->assertSee('Draft Pendaftaran')
        ->assertSee('Daftar Tim Status Draft')
        ->assertSee('Tim Harimau Draft')
        ->assertSee('/panel/organizer/events/'.$event->id.'/team-inspections/draft/'.$draft->id, false)
        ->assertSee('Budi PIC')
        ->assertSee('Sedang Mengisi');
});

test('organizer drafts tab supports ajax search, filter, sort, and pagination', function (): void {
    Role::firstOrCreate(['name' => 'organizer', 'guard_name' => 'web', 'panel_access' => 'external']);
    $organizer = User::factory()->create(['is_active' => true]);
    $organizer->assignRole('organizer');

    $event = Event::factory()->create([
        'user_id' => $organizer->id,
        'status' => 'published',
    ]);

    $categoryA = EventCategory::factory()->create([
        'event_id' => $event->id,
        'name' => 'KU-16 Putra',
    ]);

    $categoryB = EventCategory::factory()->create([
        'event_id' => $event->id,
        'name' => 'KU-18 Putri',
    ]);

    $community = Community::factory()->create([
        'name' => 'Klub Garuda',
        'is_active' => true,
    ]);

    RegistrationDraft::create([
        'event_id' => $event->id,
        'event_category_id' => $categoryA->id,
        'community_id' => $community->id,
        'user_id' => $organizer->id,
        'payload' => [
            'team_name' => 'Bravo Squad',
            'contact_person' => 'Andi',
            'contact_phone' => '08111111111',
            'members' => [['user_id' => $organizer->id]],
        ],
        'revision' => 1,
        'expires_at' => now()->addDays(5),
    ]);

    RegistrationDraft::create([
        'event_id' => $event->id,
        'event_category_id' => $categoryB->id,
        'community_id' => $community->id,
        'user_id' => $organizer->id,
        'payload' => [
            'team_name' => 'Alpha Eagles',
            'contact_person' => 'Citra',
            'contact_phone' => '08222222222',
            'members' => [['user_id' => $organizer->id], ['user_id' => $organizer->id]],
        ],
        'revision' => 1,
        'expires_at' => now()->subDay(),
    ]);

    // Search encrypted payload team_name via AJAX
    $searchResponse = $this->actingAs($organizer)
        ->getJson(route('panel.organizer.teams.index', [
            'event' => $event->id,
            'tab' => 'drafts',
            'search' => 'Alpha',
        ]));

    $searchResponse->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.team_name', 'Alpha Eagles')
        ->assertJsonPath('data.0.status_label', 'Kadaluarsa')
        ->assertJsonPath('data.0.members_count', 2);

    // Sort by team_name ascending via AJAX
    $sortResponse = $this->actingAs($organizer)
        ->getJson(route('panel.organizer.teams.index', [
            'event' => $event->id,
            'tab' => 'drafts',
            'sort' => 'team_name',
            'direction' => 'asc',
        ]));

    $sortResponse->assertOk()
        ->assertJsonPath('total', 2)
        ->assertJsonPath('data.0.team_name', 'Alpha Eagles')
        ->assertJsonPath('data.1.team_name', 'Bravo Squad');

    // Filter active only via AJAX
    $activeResponse = $this->actingAs($organizer)
        ->getJson(route('panel.organizer.teams.index', [
            'event' => $event->id,
            'tab' => 'drafts',
            'status' => 'draft_active',
        ]));

    $activeResponse->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.team_name', 'Bravo Squad')
        ->assertJsonPath('data.0.status_label', 'Sedang Mengisi');
});

test('organizer can cancel an unsubmitted or orphan team draft from drafts tab', function (): void {
    $sentEmails = [];
    app()->instance(EmailDelivery::class, new class($sentEmails) implements EmailDelivery
    {
        public function __construct(public array &$sentEmails) {}

        public function send(array $message): int|string
        {
            $this->sentEmails[] = $message;

            return 1;
        }
    });

    $organizerRole = Role::firstOrCreate(['name' => 'organizer', 'guard_name' => 'web']);
    $organizer = User::factory()->create(['is_active' => true]);
    $organizer->assignRole($organizerRole);

    $otherUser = User::factory()->create(['is_active' => true]);
    $otherUser->assignRole($organizerRole);

    $event = Event::factory()->create([
        'user_id' => $organizer->id,
        'status' => 'published',
    ]);
    $category = EventCategory::factory()->create(['event_id' => $event->id]);
    $community = Community::factory()->create(['is_active' => true]);

    $draft = RegistrationDraft::create([
        'id' => (string) Str::uuid(),
        'event_id' => $event->id,
        'community_id' => $community->id,
        'user_id' => $otherUser->id,
        'event_category_id' => $category->id,
        'revision' => 1,
        'payload' => ['team_name' => 'Orphan Draft Team'],
        'expires_at' => now()->addDays(3),
    ]);

    // Non-owner cannot cancel
    $this->actingAs($otherUser)
        ->delete(route('panel.organizer.teams.drafts.destroy', ['event' => $event->id, 'draft' => $draft->id]))
        ->assertForbidden();

    expect($sentEmails)->toBeEmpty();

    // Owner cancels draft with reason
    $this->actingAs($organizer)
        ->delete(route('panel.organizer.teams.drafts.destroy', ['event' => $event->id, 'draft' => $draft->id]), [
            'reason' => 'Komunitas sudah tidak ada',
        ])
        ->assertRedirect(route('panel.organizer.teams.index', ['event' => $event->id, 'tab' => 'drafts']))
        ->assertSessionHas('success');

    expect(RegistrationDraft::find($draft->id))->toBeNull()
        ->and($sentEmails)->toHaveCount(1)
        ->and($sentEmails[0]['recipient_email'])->toBe($otherUser->email)
        ->and($sentEmails[0]['action_label'])->toBe('Daftar Ulang Sekarang')
        ->and($sentEmails[0]['body'])->toContain('registrasi ulang dari awal')
        ->and($sentEmails[0]['body'])->toContain('Komunitas sudah tidak ada');
});
