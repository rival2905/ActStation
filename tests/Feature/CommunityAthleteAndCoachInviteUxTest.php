<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Community\Models\Community;
use App\Modules\Community\Models\CommunityAthlete;
use App\Modules\Community\Models\CommunityCoach;
use App\Modules\Community\Models\CommunityOfficial;
use App\Modules\Community\Models\SportsPersonnelRole;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Role;

uses(DatabaseTransactions::class);

test('manager can add athlete and coach by email without needing user id', function (): void {
    $managerRole = Role::firstOrCreate(['name' => 'community_manager', 'guard_name' => 'web'], ['panel_access' => 'external']);
    $manager = User::factory()->create(['is_active' => true]);
    $manager->assignRole($managerRole);

    $community = Community::factory()->create(['subtype' => 'school', 'status' => 'verified', 'is_active' => true]);
    CommunityOfficial::create([
        'community_id' => $community->id,
        'user_id' => $manager->id,
        'position' => 'Ketua',
        'status' => 'active',
        'started_at' => now()->toDateString(),
    ]);

    $athlete = User::factory()->create(['email' => 'atlet.uji@example.test', 'is_active' => true]);
    $coach = User::factory()->create(['email' => 'pelatih.uji@example.test', 'is_active' => true]);
    $coachRole = SportsPersonnelRole::firstOrCreate(['code' => 'coach'], ['name' => 'Coach', 'is_active' => true, 'sort_order' => 1]);

    // Add athlete via email
    $this->actingAs($manager)
        ->post(route('panel.athletes.store'), [
            'panel_community_id' => $community->id,
            'email' => 'atlet.uji@example.test',
            'jersey_number' => 11,
            'position' => 'Point Guard',
            'joined_at' => now()->toDateString(),
        ])
        ->assertRedirect(route('panel.athletes.index'))
        ->assertSessionHasNoErrors();

    expect(CommunityAthlete::where('community_id', $community->id)->where('user_id', $athlete->id)->exists())->toBeTrue();

    // Unknown email shows friendly validation error
    $this->actingAs($manager)
        ->post(route('panel.athletes.store'), [
            'panel_community_id' => $community->id,
            'email' => 'tidak-ada@example.test',
            'joined_at' => now()->toDateString(),
        ])
        ->assertSessionHasErrors('email');

    // Add coach via email
    $this->actingAs($manager)
        ->post(route('panel.coaches.store'), [
            'panel_community_id' => $community->id,
            'email' => 'pelatih.uji@example.test',
            'sports_personnel_role_id' => $coachRole->id,
            'gender_scope' => 'all',
            'license' => 'Lisensi C PERBASI',
            'started_at' => now()->toDateString(),
        ])
        ->assertRedirect(route('panel.coaches.index'))
        ->assertSessionHasNoErrors();

    expect(CommunityCoach::where('community_id', $community->id)->where('user_id', $coach->id)->where('status', 'active')->exists())->toBeTrue();
});

test('manager can generate coach invite URL and logged-in user can apply via URL', function (): void {
    $managerRole = Role::firstOrCreate(['name' => 'community_manager', 'guard_name' => 'web'], ['panel_access' => 'external']);
    $manager = User::factory()->create(['is_active' => true]);
    $manager->assignRole($managerRole);

    $community = Community::factory()->create(['subtype' => 'school', 'status' => 'verified', 'is_active' => true]);
    CommunityOfficial::create([
        'community_id' => $community->id,
        'user_id' => $manager->id,
        'position' => 'Ketua',
        'status' => 'active',
        'started_at' => now()->toDateString(),
    ]);

    $coachRole = SportsPersonnelRole::firstOrCreate(['code' => 'coach'], ['name' => 'Coach', 'is_active' => true, 'sort_order' => 1]);

    $createResponse = $this->actingAs($manager)
        ->post(route('panel.invitations.store'), [
            'panel_community_id' => $community->id,
            'invite_type' => 'coach',
            'is_global' => 1,
            'expires_days' => 30,
        ])
        ->assertRedirect(route('panel.coaches.index'))
        ->assertSessionHas('invite_url');

    $inviteUrl = (string) session('invite_url');
    expect($inviteUrl)->toContain('/coach-invite/');

    $token = basename($inviteUrl);

    // Coach page displays the active invite URL
    $this->actingAs($manager)
        ->get(route('panel.coaches.index'))
        ->assertOk()
        ->assertSee($inviteUrl, false);

    // Another user opens coach invite URL and joins
    $applicant = User::factory()->create(['is_active' => true]);
    $this->actingAs($applicant)
        ->get($inviteUrl)
        ->assertOk()
        ->assertSee($community->name);

    $this->actingAs($applicant)
        ->post(route('coach-invitations.public.join', $token), [
            'sports_personnel_role_id' => $coachRole->id,
            'gender_scope' => 'male',
            'license' => 'Lisensi B',
        ])
        ->assertRedirect(route('coach-invitations.public.show', $token))
        ->assertSessionHas('success');

    expect(CommunityCoach::where('community_id', $community->id)
        ->where('user_id', $applicant->id)
        ->where('status', 'pending')
        ->exists())->toBeTrue();
});
