<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Community\Models\Community;
use App\Modules\Community\Models\CommunityAthlete;
use App\Modules\Community\Models\CommunityCoach;
use App\Modules\Community\Models\CommunityInvitation;
use App\Modules\Community\Models\CommunityOfficial;
use App\Modules\Community\Models\SchoolRegistration;
use App\Modules\Community\Services\CommunityCleanupService;
use App\Modules\Community\Services\SchoolOnboardingService;
use App\Modules\Event\Models\Event;
use App\Modules\Event\Models\EventCategory;
use App\Modules\Event\Models\RegistrationDraft;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;

uses(DatabaseTransactions::class);

test('deleting a school community cleans up orphan records and allows re-registration with the same NPSN', function (): void {
    $requester = User::factory()->create(['is_active' => true]);
    $athleteUser = User::factory()->create(['is_active' => true]);
    $coachUser = User::factory()->create(['is_active' => true]);

    $npsn = '20299988';
    $school = Community::factory()->create([
        'name' => 'SMA NEGERI UJI LEMBANG',
        'subtype' => 'school',
        'npsn' => $npsn,
        'status' => 'draft',
        'is_active' => true,
    ]);

    $schoolReg = SchoolRegistration::create([
        'community_id' => $school->id,
        'user_id' => $requester->id,
        'npsn' => $npsn,
        'contact_email' => 'uji.lembang@sch.id',
        'email_hash' => hash('sha256', 'uji.lembang@sch.id'),
        'status' => 'pending',
        'admin_review_status' => 'pending',
    ]);

    $official = CommunityOfficial::create([
        'community_id' => $school->id,
        'user_id' => $requester->id,
        'position' => 'manager',
        'status' => 'active',
        'started_at' => today(),
    ]);

    $athlete = CommunityAthlete::create([
        'community_id' => $school->id,
        'user_id' => $athleteUser->id,
        'status' => 'active',
        'joined_at' => now(),
    ]);

    $coach = CommunityCoach::create([
        'community_id' => $school->id,
        'user_id' => $coachUser->id,
        'gender_scope' => 'all',
        'status' => 'active',
        'started_at' => today(),
    ]);

    $invitation = CommunityInvitation::create([
        'community_id' => $school->id,
        'invite_type' => 'athlete',
        'is_global' => true,
        'token' => hash('sha256', 'test-token-123'),
        'status' => 'pending',
        'created_by' => $requester->id,
    ]);

    $event = Event::factory()->create(['status' => 'published']);
    $category = EventCategory::factory()->create(['event_id' => $event->id]);
    $draft = RegistrationDraft::create([
        'id' => (string) Str::uuid(),
        'event_id' => $event->id,
        'community_id' => $school->id,
        'user_id' => $requester->id,
        'event_category_id' => $category->id,
        'revision' => 1,
        'payload' => ['team_name' => 'SMA UJI'],
    ]);

    $stats = app(CommunityCleanupService::class)->cleanupDeletedCommunity($school);

    expect($stats['npsn_released'])->toBeTrue()
        ->and($stats['school_registrations'])->toBe(1)
        ->and($stats['officials'])->toBe(1)
        ->and($stats['athletes'])->toBe(1)
        ->and($stats['coaches'])->toBe(1)
        ->and($stats['invitations'])->toBe(1)
        ->and($stats['drafts'])->toBe(1)
        ->and($school->fresh()->trashed())->toBeTrue()
        ->and($school->fresh()->npsn)->toBeNull()
        ->and($schoolReg->fresh()->status)->toBe('rejected')
        ->and($official->fresh()->status)->toBe('inactive')
        ->and($athlete->fresh()->status)->toBe('left')
        ->and($coach->fresh()->status)->toBe('inactive')
        ->and($invitation->fresh()->status)->toBe('revoked')
        ->and(RegistrationDraft::find($draft->id))->toBeNull();

    // Same NPSN can now cleanly register again from scratch!
    $newReg = app(SchoolOnboardingService::class)->registerSchool($requester, [
        'name' => 'SMA NEGERI UJI LEMBANG',
        'npsn' => $npsn,
        'contact_email' => 'baru.lembang@sch.id',
        'province_id' => '32',
        'city_id' => '32.17',
    ]);

    expect($newReg->npsn)->toBe($npsn)
        ->and($newReg->status)->toBe('pending')
        ->and($newReg->community_id)->not->toBe($school->id);
});
