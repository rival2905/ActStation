<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Community\Models\Community;
use App\Modules\Community\Models\SchoolRegistration;
use App\Modules\Event\Models\Event;
use App\Modules\Event\Models\EventCategory;
use App\Modules\Event\Services\RegistrationGuard;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Role;

uses(DatabaseTransactions::class);

test('unverified user is blocked from final team submission until email is verified', function (): void {
    $memberRole = Role::firstOrCreate(['name' => 'member', 'guard_name' => 'web'], ['panel_access' => 'external']);
    $user = User::factory()->create([
        'is_active' => true,
        'email_verified_at' => null,
    ]);
    $user->assignRole($memberRole);

    $community = Community::factory()->create([
        'subtype' => 'school',
        'status' => 'draft',
        'is_active' => true,
    ]);

    SchoolRegistration::create([
        'user_id' => $user->id,
        'community_id' => $community->id,
        'npsn' => '20251789',
        'contact_email' => $user->email,
        'email_hash' => hash('sha256', strtolower($user->email)),
        'status' => 'pending',
    ]);

    $event = Event::factory()->create([
        'status' => 'published',
        'registration_open' => true,
    ]);

    $category = EventCategory::factory()->create([
        'event_id' => $event->id,
    ]);

    $this->actingAs($user)
        ->get(route('panel.community-events.create', $event->slug))
        ->assertOk()
        ->assertSee('Email akun belum terverifikasi');

    $this->actingAs($user)
        ->postJson(route('panel.community-events.store', $event->slug), [
            'event_category_id' => $category->id,
            'team_name' => 'SMAN Uji Coba',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email']);
});

test('pending school community passes RegistrationGuard when managed by active registrant', function (): void {
    $user = User::factory()->create([
        'is_active' => true,
        'email_verified_at' => now(),
    ]);

    $community = Community::factory()->create([
        'subtype' => 'school',
        'status' => 'draft',
        'is_active' => true,
    ]);

    SchoolRegistration::create([
        'user_id' => $user->id,
        'community_id' => $community->id,
        'npsn' => '20251789',
        'contact_email' => $user->email,
        'email_hash' => hash('sha256', strtolower($user->email)),
        'status' => 'pending',
    ]);

    $event = Event::factory()->create([
        'status' => 'published',
        'registration_open' => true,
    ]);

    $category = EventCategory::factory()->create([
        'event_id' => $event->id,
        'allow_community' => true,
        'allowed_community_subtypes' => ['school'],
        'registration_flow' => 'screening_first',
    ]);

    app(RegistrationGuard::class)->validate(
        event: $event,
        category: $category,
        communityId: $community->id,
        teamName: 'SMAN 1 Cipeundeuy',
        registrationSource: 'community',
        communitySubtype: 'school',
        userId: $user->id,
    );

    expect(true)->toBeTrue();
});
