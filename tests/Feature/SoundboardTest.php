<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Content\Models\SoundboardCategory;
use App\Modules\Content\Models\SoundboardPlaylist;
use App\Modules\Content\Models\SoundboardTrack;
use App\Modules\Event\Models\Event;
use App\Modules\Event\Models\EventCategory;
use App\Modules\Event\Models\EventCommitteeMember;
use App\Modules\Event\Models\EventCommitteeRole;
use App\Modules\Event\Models\EventParticipant;
use App\Modules\Event\Models\EventParticipantMember;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

uses(DatabaseTransactions::class);

test('admin can manage soundboard categories and tracks linked to sport categories', function (): void {
    Storage::fake('public');

    $adminRole = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web'], ['panel_access' => 'internal']);
    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole($adminRole);

    $sportId = DB::table('sport_categories')->where('is_active', true)->value('id')
        ?? DB::table('sport_categories')->insertGetId([
            'name' => 'Basketball',
            'slug' => 'basketball',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

    $this->actingAs($admin)
        ->get(route('admin.soundboard.index'))
        ->assertOk()
        ->assertSee('Soundboard &amp; Musik Pertandingan', false);

    $this->actingAs($admin)
        ->post(route('admin.soundboard.categories.store'), [
            'sport_category_id' => $sportId,
            'name' => 'Deck Uji Arena',
            'description' => 'Musik uji coba arena',
            'accent_color' => 'warning',
            'sort_order' => 10,
            'is_active' => 1,
        ])
        ->assertRedirect();

    $category = SoundboardCategory::where('name', 'Deck Uji Arena')->first();
    expect($category)->not->toBeNull()
        ->and($category->sport_category_id)->toBe((int) $sportId)
        ->and($category->accent_color)->toBe('warning');

    $fakeMp3 = UploadedFile::fake()->create('hype-track.mp3', 128, 'audio/mpeg');

    $this->actingAs($admin)
        ->post(route('admin.soundboard.tracks.store'), [
            'soundboard_category_id' => $category->id,
            'title' => 'Airhorn Hype',
            'hotkey' => 'q',
            'audio_file' => $fakeMp3,
            'duration_seconds' => 15,
            'sort_order' => 1,
            'is_active' => 1,
        ])
        ->assertRedirect();

    $track = SoundboardTrack::where('soundboard_category_id', $category->id)->first();
    expect($track)->not->toBeNull()
        ->and($track->title)->toBe('Airhorn Hype')
        ->and($track->hotkey)->toBe('Q')
        ->and($track->duration_seconds)->toBe(15);

    Storage::disk('public')->assertExists($track->audio_path);

    $this->actingAs($admin)
        ->put(route('admin.soundboard.tracks.update', $track), [
            'soundboard_category_id' => $category->id,
            'title' => 'Airhorn Hype Updated',
            'hotkey' => 'w',
            'duration_seconds' => 20,
            'sort_order' => 2,
            'is_active' => 1,
        ])
        ->assertRedirect();

    expect($track->fresh()->title)->toBe('Airhorn Hype Updated')
        ->and($track->fresh()->hotkey)->toBe('W');

    $audioPath = $track->audio_path;
    $this->actingAs($admin)
        ->delete(route('admin.soundboard.tracks.destroy', $track))
        ->assertRedirect();

    expect(SoundboardTrack::find($track->id))->toBeNull();
    Storage::disk('public')->assertMissing($audioPath);
});

test('panel soundboard renders active decks and blocks unauthorized roles', function (): void {
    $organizerRole = Role::firstOrCreate(['name' => 'organizer', 'guard_name' => 'web'], ['panel_access' => 'external']);
    $athleteRole = Role::firstOrCreate(['name' => 'athlete', 'guard_name' => 'web'], ['panel_access' => 'external']);

    $organizer = User::factory()->create(['is_active' => true]);
    $organizer->assignRole($organizerRole);

    $athlete = User::factory()->create(['is_active' => true]);
    $athlete->assignRole($athleteRole);

    $sportId = DB::table('sport_categories')->where('slug', 'basketball')->value('id')
        ?? DB::table('sport_categories')->where('is_active', true)->value('id');

    $category = SoundboardCategory::create([
        'sport_category_id' => $sportId,
        'name' => 'Deck Panel Test',
        'slug' => 'deck-panel-test-'.random_int(1000, 9999),
        'accent_color' => 'primary',
        'sort_order' => 1,
        'is_active' => true,
    ]);

    SoundboardTrack::create([
        'soundboard_category_id' => $category->id,
        'title' => 'Defense Chant Test',
        'hotkey' => '1',
        'audio_path' => 'soundboard/tracks/test/defense.mp3',
        'duration_seconds' => 12,
        'sort_order' => 1,
        'is_active' => true,
    ]);

    $this->actingAs($athlete)
        ->get(route('panel.soundboard.index'))
        ->assertForbidden();

    $this->actingAs($organizer)
        ->get(route('panel.soundboard.index', ['sport_category_id' => $sportId]))
        ->assertOk()
        ->assertSee('Soundboard &amp; DJ Arena', false)
        ->assertSee('Deck Panel Test')
        ->assertSee('Defense Chant Test');
});

test('user can create personal playlist attach detach tracks record usage and is isolated from other users', function (): void {
    $organizerRole = Role::firstOrCreate(['name' => 'organizer', 'guard_name' => 'web'], ['panel_access' => 'external']);
    $owner = User::factory()->create(['is_active' => true]);
    $owner->assignRole($organizerRole);

    $otherUser = User::factory()->create(['is_active' => true]);
    $otherUser->assignRole($organizerRole);

    $sportId = DB::table('sport_categories')->where('slug', 'basketball')->value('id')
        ?? DB::table('sport_categories')->where('is_active', true)->value('id');

    $category = SoundboardCategory::create([
        'sport_category_id' => $sportId,
        'name' => 'Deck Sumber Playlist',
        'slug' => 'deck-sumber-playlist-'.random_int(1000, 9999),
        'accent_color' => 'primary',
        'sort_order' => 1,
        'is_active' => true,
    ]);

    $track = SoundboardTrack::create([
        'soundboard_category_id' => $category->id,
        'title' => 'Buzzer Hype Track',
        'hotkey' => '1',
        'audio_path' => 'soundboard/tracks/test/buzzer.mp3',
        'duration_seconds' => 18,
        'sort_order' => 1,
        'is_active' => true,
    ]);

    $this->actingAs($owner)
        ->post(route('panel.soundboard.playlists.store'), [
            'name' => 'Playlist Final KBB',
            'description' => 'Lagu favorit final',
            'sport_category_id' => $sportId,
            'accent_color' => 'warning',
            'initial_track_id' => $track->id,
        ])
        ->assertRedirect();

    $playlist = SoundboardPlaylist::where('user_id', $owner->id)->where('name', 'Playlist Final KBB')->first();
    expect($playlist)->not->toBeNull()
        ->and($playlist->tracks()->count())->toBe(1);

    // Cross-user isolation
    $this->actingAs($otherUser)
        ->put(route('panel.soundboard.playlists.update', $playlist), ['name' => 'Hijack'])
        ->assertForbidden();
    $this->actingAs($otherUser)
        ->post(route('panel.soundboard.playlists.tracks.attach', $playlist), ['track_id' => $track->id])
        ->assertForbidden();
    $this->actingAs($otherUser)
        ->postJson(route('panel.soundboard.playlists.usage', $playlist), ['seconds' => 25])
        ->assertForbidden();
    $this->actingAs($otherUser)
        ->delete(route('panel.soundboard.playlists.destroy', $playlist))
        ->assertForbidden();

    // Owner records usage
    $this->actingAs($owner)
        ->postJson(route('panel.soundboard.playlists.usage', $playlist), ['seconds' => 45])
        ->assertOk()
        ->assertJson(['recorded' => true]);

    $playlist->refresh();
    expect($playlist->total_play_seconds)->toBe(45)
        ->and($playlist->play_count)->toBe(1)
        ->and($playlist->last_played_at)->not->toBeNull();

    // Owner updates, detaches track, and deletes playlist
    $this->actingAs($owner)
        ->put(route('panel.soundboard.playlists.update', $playlist), [
            'name' => 'Playlist Final KBB Edited',
            'accent_color' => 'success',
        ])
        ->assertRedirect();
    expect($playlist->fresh()->name)->toBe('Playlist Final KBB Edited');

    $this->actingAs($owner)
        ->delete(route('panel.soundboard.playlists.tracks.detach', [$playlist, $track]))
        ->assertRedirect();
    expect($playlist->tracks()->count())->toBe(0);

    $this->actingAs($owner)
        ->delete(route('panel.soundboard.playlists.destroy', $playlist))
        ->assertRedirect();
    expect(SoundboardPlaylist::find($playlist->id))->toBeNull();
});

test('approved committee members and active event players can access Alat sidebar tools', function (): void {
    $memberRole = Role::firstOrCreate(['name' => 'member', 'guard_name' => 'web'], ['panel_access' => 'external']);
    $organizerRole = Role::firstOrCreate(['name' => 'organizer', 'guard_name' => 'web'], ['panel_access' => 'external']);

    $owner = User::factory()->create(['is_active' => true]);
    $owner->assignRole($organizerRole);

    $committeeUser = User::factory()->create(['is_active' => true]);
    $committeeUser->assignRole($memberRole);

    $playerUser = User::factory()->create(['is_active' => true]);
    $playerUser->assignRole($memberRole);

    $event = Event::factory()->create(['user_id' => $owner->id]);
    $role = EventCommitteeRole::create([
        'event_id' => $event->id,
        'name' => 'Verifikator',
        'capabilities' => ['teams.view'],
        'is_active' => true,
    ]);
    EventCommitteeMember::create([
        'event_id' => $event->id,
        'event_committee_role_id' => $role->id,
        'user_id' => $committeeUser->id,
        'status' => 'approved',
        'consented_at' => now(),
    ]);

    $category = EventCategory::factory()->create(['event_id' => $event->id]);
    $participant = EventParticipant::withoutEvents(function () use ($event, $category, $owner) {
        return EventParticipant::create([
            'event_id' => $event->id,
            'event_category_id' => $category->id,
            'registrant_type' => 'individual',
            'user_id' => $owner->id,
            'team_name' => 'Tim Alat',
            'status' => 'confirmed',
            'registered_at' => now(),
        ]);
    });
    EventParticipantMember::create([
        'event_participant_id' => $participant->id,
        'user_id' => $playerUser->id,
        'team_role' => 'player',
        'jersey_number' => '8',
    ]);

    expect($committeeUser->getPanelHomeRoute())->toBe(route('panel.organizer.committee.mine'));

    foreach ([$committeeUser, $playerUser] as $actor) {
        $this->actingAs($actor)->get(route('panel.soundboard.index'))->assertOk();
        $this->actingAs($actor)->get(route('panel.photobooth.index'))->assertOk();
        $this->actingAs($actor)->get(route('panel.short-links.index'))->assertOk();
    }
});
