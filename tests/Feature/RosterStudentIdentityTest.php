<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Community\Models\Community;
use App\Modules\Community\Models\CommunityAthlete;
use App\Modules\Community\Models\CommunityInvitation;
use App\Modules\Community\Services\RosterProviderService;
use App\Modules\Event\Models\Event;
use App\Modules\Event\Models\EventCategory;
use App\Modules\Event\Models\EventParticipant;
use App\Modules\Event\Models\RegistrationDraft;
use App\Modules\Event\Models\RegistrationDraftCandidate;
use App\Modules\Event\Services\RosterValidator;
use Illuminate\Encryption\Encrypter;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;

uses(DatabaseTransactions::class);

test('roster student identity uses target institution and decrypts leading zeros', function (string $subtype, ?string $type, ?string $value): void {
    $user = User::factory()->create(['is_active' => true]);
    $community = Community::factory()->create(['subtype' => $subtype]);
    CommunityAthlete::create(['community_id' => $community->id, 'user_id' => $user->id, 'status' => 'active', 'region_status' => 'verified', 'joined_at' => today(), 'nisn' => '0012345678', 'nim' => 'M2026001']);
    $other = Community::factory()->create(['subtype' => 'school']);
    CommunityAthlete::create(['community_id' => $other->id, 'user_id' => $user->id, 'status' => 'active', 'region_status' => 'verified', 'joined_at' => today(), 'nisn' => '9999999999']);
    $event = Event::factory()->create();
    $draft = RegistrationDraft::create(['user_id' => $user->id, 'community_id' => $community->id, 'event_id' => $event->id, 'payload' => [], 'revision' => 1, 'expires_at' => now()->addDay()]);
    $invitation = CommunityInvitation::create(['community_id' => $community->id, 'created_by' => $user->id, 'invite_type' => 'athlete', 'is_global' => true, 'token' => hash('sha256', $draft->id), 'status' => 'pending']);
    RegistrationDraftCandidate::create(['registration_draft_id' => $draft->id, 'user_id' => $user->id, 'community_invitation_id' => $invitation->id]);
    $service = new RosterProviderService;
    $eligible = $service->eligibleAthletes($community->id, 0)->first();
    expect($eligible->studentIdentifierType)->toBe($type)->and($eligible->studentIdentifierValue)->toBe($value);
    $candidate = $service->candidatesForDraft($draft->id, $community->id)->first()->jsonSerialize();
    expect($candidate['student_identifier_type'])->toBe($type)->and($candidate['student_identifier_value'])->toBe($value);
})->with([['school', 'nisn', '0012345678'], ['university', 'nim', 'M2026001'], ['club', null, null]]);

test('invalid-MAC nisn and nim do not crash roster eligibility or team verification', function (): void {
    $user = User::factory()->create([
        'is_active' => true,
        'gender' => 'male',
        'birth_date' => now()->subYears(16)->toDateString(),
    ]);
    $community = Community::factory()->create(['subtype' => 'school']);
    $membership = CommunityAthlete::create([
        'community_id' => $community->id,
        'user_id' => $user->id,
        'status' => 'active',
        'region_status' => 'verified',
        'joined_at' => today(),
    ]);

    $foreignEncrypter = new Encrypter(random_bytes(32), (string) config('app.cipher'));
    $foreignNisn = $foreignEncrypter->encrypt('0012345678');
    $foreignNim = $foreignEncrypter->encrypt('M2026001');

    DB::table('community_athletes')
        ->where('id', $membership->id)
        ->update(['nisn' => $foreignNisn, 'nim' => $foreignNim]);

    $freshMembership = $membership->fresh();
    expect($freshMembership->safeNisn())->toBeNull()
        ->and($freshMembership->safeNim())->toBeNull()
        ->and(DB::table('community_athletes')->where('id', $membership->id)->value('nisn'))->toBe($foreignNisn);

    $event = Event::factory()->create(['starts_at' => now()->addDays(5)]);
    $category = EventCategory::factory()->create([
        'event_id' => $event->id,
        'gender' => 'male',
        'min_roster' => 1,
        'max_roster' => 12,
        'min_age' => 14,
        'max_age' => 18,
    ]);

    $draft = RegistrationDraft::create([
        'user_id' => $user->id,
        'community_id' => $community->id,
        'event_id' => $event->id,
        'event_category_id' => $category->id,
        'payload' => [],
        'revision' => 1,
        'expires_at' => now()->addDay(),
    ]);
    $invitation = CommunityInvitation::create([
        'community_id' => $community->id,
        'created_by' => $user->id,
        'invite_type' => 'athlete',
        'is_global' => true,
        'token' => hash('sha256', $draft->id),
        'status' => 'pending',
    ]);
    RegistrationDraftCandidate::create([
        'registration_draft_id' => $draft->id,
        'user_id' => $user->id,
        'community_invitation_id' => $invitation->id,
    ]);

    $service = new RosterProviderService;
    $eligible = $service->eligibleAthletes($community->id, $category->id)->first();
    $candidate = $service->candidatesForDraft($draft->id, $community->id)->first();

    expect($eligible->studentIdentifierType)->toBe('nisn')
        ->and($eligible->studentIdentifierValue)->toBeNull()
        ->and($candidate->studentIdentifierType)->toBe('nisn')
        ->and($candidate->studentIdentifierValue)->toBeNull();

    $participant = EventParticipant::factory()->create([
        'event_id' => $event->id,
        'event_category_id' => $category->id,
        'community_id' => $community->id,
        'registrant_type' => 'community',
        'status' => 'registered',
    ]);

    app(RosterValidator::class)->validate($participant, [[
        'user_id' => $user->id,
        'jersey_number' => 7,
        'is_captain' => true,
        'position' => 'Guard',
        'team_role' => 'player',
    ]]);

    expect(true)->toBeTrue();
});
