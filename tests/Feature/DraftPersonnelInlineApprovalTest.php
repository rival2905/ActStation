<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Community\Models\Community;
use App\Modules\Community\Models\CommunityAthlete;
use App\Modules\Community\Models\CommunityCoach;
use App\Modules\Community\Models\CommunityInvitation;
use App\Modules\Community\Models\CommunityOfficial;
use App\Modules\Community\Models\SchoolRegistration;
use App\Modules\Community\Models\SportsPersonnelRole;
use App\Modules\Event\Models\Event;
use App\Modules\Event\Models\EventCategory;
use App\Modules\Event\Models\RegistrationDraft;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

uses(DatabaseTransactions::class);

test('draft owner can inline approve or reject pending coach request and auto-enroll into draft roster', function (): void {
    $memberRole = Role::firstOrCreate(['name' => 'member', 'guard_name' => 'web'], ['panel_access' => 'external']);
    $owner = User::factory()->create(['is_active' => true]);
    $owner->assignRole($memberRole);
    $coachUser = User::factory()->create(['is_active' => true, 'name' => 'Coach Budi']);
    $coachUser->assignRole($memberRole);
    $secondCoachUser = User::factory()->create(['is_active' => true, 'name' => 'Coach Ditolak']);
    $secondCoachUser->assignRole($memberRole);
    $stranger = User::factory()->create(['is_active' => true]);
    $stranger->assignRole($memberRole);

    $community = Community::factory()->create(['subtype' => 'school', 'is_active' => true, 'status' => 'verified']);
    CommunityOfficial::factory()->create(['community_id' => $community->id, 'user_id' => $owner->id, 'status' => 'active', 'ended_at' => null]);

    $coachRole = SportsPersonnelRole::firstOrCreate(['code' => 'coach'], ['name' => 'Coach', 'is_active' => true, 'sort_order' => 1]);
    $event = Event::factory()->create([
        'status' => 'published',
        'registration_open' => true,
        'personnel_requirements' => [['role_id' => $coachRole->id, 'min' => 1, 'max' => 1]],
    ]);
    $category = EventCategory::factory()->create(['event_id' => $event->id]);

    $draft = RegistrationDraft::create([
        'id' => (string) Str::uuid(),
        'event_id' => $event->id,
        'community_id' => $community->id,
        'user_id' => $owner->id,
        'event_category_id' => $category->id,
        'revision' => 1,
        'payload' => ['team_name' => 'Tim SMA Uji', 'personnel' => []],
    ]);

    $pendingApprove = CommunityCoach::create([
        'community_id' => $community->id,
        'user_id' => $coachUser->id,
        'sports_personnel_role_id' => $coachRole->id,
        'status' => 'pending',
        'gender_scope' => 'all',
        'started_at' => today(),
    ]);

    $pendingReject = CommunityCoach::create([
        'community_id' => $community->id,
        'user_id' => $secondCoachUser->id,
        'sports_personnel_role_id' => $coachRole->id,
        'status' => 'pending',
        'gender_scope' => 'all',
        'started_at' => today(),
    ]);

    // Step 2 renders pending coaches inline with Approve/Reject buttons
    $this->actingAs($owner)
        ->get(route('panel.community-events.create', ['slug' => $event->slug, 'draft_id' => $draft->id]))
        ->assertOk()
        ->assertSee('Menunggu Persetujuan Anda')
        ->assertSee('Coach Budi')
        ->assertSee('Setujui &amp; Masuk Roster', false);

    // Stranger cannot decide
    $this->actingAs($stranger)
        ->postJson(route('panel.registration-drafts.personnel-requests.decide', [$event->slug, $draft->id, $pendingApprove->id]), ['action' => 'approve'])
        ->assertForbidden();

    // Owner approves -> status active + auto-enrolled into draft payload['personnel']
    $this->actingAs($owner)
        ->postJson(route('panel.registration-drafts.personnel-requests.decide', [$event->slug, $draft->id, $pendingApprove->id]), ['action' => 'approve'])
        ->assertOk()
        ->assertJson([
            'status' => 'active',
            'auto_enrolled' => true,
            'revision' => 2,
        ]);

    expect($pendingApprove->fresh()->status)->toBe('active')
        ->and($draft->fresh()->payload['personnel'])->toBe([['user_id' => $coachUser->id, 'role_id' => $coachRole->id]]);

    // Owner rejects second coach -> status rejected, not enrolled
    $this->actingAs($owner)
        ->postJson(route('panel.registration-drafts.personnel-requests.decide', [$event->slug, $draft->id, $pendingReject->id]), ['action' => 'reject'])
        ->assertOk()
        ->assertJson([
            'status' => 'rejected',
            'auto_enrolled' => false,
        ]);

    expect($pendingReject->fresh()->status)->toBe('rejected')
        ->and($draft->fresh()->payload['personnel'])->toHaveCount(1);
});

test('draft owner can inline approve pending athlete candidate on their draft even without community update gate', function (): void {
    $memberRole = Role::firstOrCreate(['name' => 'member', 'guard_name' => 'web'], ['panel_access' => 'external']);
    $owner = User::factory()->create(['is_active' => true]);
    $owner->assignRole($memberRole);
    $athleteUser = User::factory()->create(['is_active' => true, 'name' => 'Atlet Baru Draft', 'gender' => 'male', 'birth_date' => '2009-05-01']);
    $athleteUser->assignRole($memberRole);
    $stranger = User::factory()->create(['is_active' => true]);
    $stranger->assignRole($memberRole);

    $community = Community::factory()->create(['subtype' => 'school', 'is_active' => true, 'status' => 'draft']);
    SchoolRegistration::create([
        'user_id' => $owner->id,
        'community_id' => $community->id,
        'npsn' => (string) ($community->npsn ?: random_int(70000000, 79999999)),
        'contact_email' => 'school-draft@example.test',
        'email_hash' => hash('sha256', 'school-draft@example.test'),
        'email_token_hash' => hash('sha256', 'tok'),
        'expires_at' => now()->addHour(),
        'status' => 'pending',
        'admin_review_status' => 'pending',
    ]);

    $event = Event::factory()->create(['status' => 'published', 'registration_open' => true]);
    $category = EventCategory::factory()->create(['event_id' => $event->id, 'gender' => 'male']);

    $draft = RegistrationDraft::create([
        'id' => (string) Str::uuid(),
        'event_id' => $event->id,
        'community_id' => $community->id,
        'user_id' => $owner->id,
        'event_category_id' => $category->id,
        'revision' => 1,
        'payload' => ['team_name' => 'Tim SMA Pending', 'members' => [['user_id' => $athleteUser->id]]],
    ]);

    $membership = CommunityAthlete::create([
        'community_id' => $community->id,
        'user_id' => $athleteUser->id,
        'status' => 'pending',
        'region_status' => 'pending',
        'initiated_by' => 'athlete',
        'joined_at' => now(),
    ]);

    $invitation = CommunityInvitation::create([
        'community_id' => $community->id,
        'registration_draft_id' => $draft->id,
        'event_category_id' => $category->id,
        'token' => hash('sha256', Str::random(48)),
        'invite_type' => 'athlete',
        'is_global' => true,
        'max_registrations' => 16,
        'status' => 'pending',
        'created_by' => $owner->id,
    ]);

    DB::table('registration_draft_candidates')->insert([
        'registration_draft_id' => $draft->id,
        'community_invitation_id' => $invitation->id,
        'user_id' => $athleteUser->id,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // Candidates API returns draft-scoped approval_url for pending school owner
    $expectedApprovalUrl = route('panel.registration-drafts.candidates.approve', [$event->slug, $draft->id, $athleteUser->id]);
    $this->actingAs($owner)
        ->getJson(route('panel.registration-drafts.candidates.index', [$event->slug, $draft->id]))
        ->assertOk()
        ->assertJsonPath('candidates.0.approval_url', $expectedApprovalUrl);

    // Stranger cannot approve
    $this->actingAs($stranger)->postJson($expectedApprovalUrl)->assertForbidden();

    // Pending school owner approves inline
    $this->actingAs($owner)
        ->postJson($expectedApprovalUrl)
        ->assertOk()
        ->assertJson(['membership_status' => 'active']);

    expect($membership->fresh()->status)->toBe('active');
});
