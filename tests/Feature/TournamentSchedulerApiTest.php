<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Event\Models\BracketNode;
use App\Modules\Event\Models\Event;
use App\Modules\Event\Models\EventCategory;
use App\Modules\Event\Models\EventParticipant;
use App\Modules\Event\Models\Game;
use App\Modules\Event\Models\TournamentPhase;
use App\Modules\Event\Models\TournamentPool;
use App\Modules\Event\Services\EventVenueService;
use App\Modules\MasterData\Models\SportCategory;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;

uses(DatabaseTransactions::class);

beforeEach(function (): void {
    $this->seed(RolePermissionSeeder::class);
    $this->admin = User::where('email', 'superadmin@actstation.test')->first();

    $this->sport = SportCategory::query()->firstOrCreate(
        ['slug' => 'basketball'],
        ['name' => 'Basketball', 'is_active' => true]
    );

    $this->event = Event::factory()->create([
        'sport_category_id' => $this->sport->id,
        'user_id' => $this->admin->id,
        'title' => 'Kejurda Basket 2026',
        'status' => 'published',
        'starts_at' => Carbon::now()->addDays(2),
        'ends_at' => Carbon::now()->addDays(5),
    ]);

    $this->category = EventCategory::factory()->create([
        'event_id' => $this->event->id,
        'name' => 'KU-18 Putra',
    ]);
});

test('organizer category filter and reset never affect a sibling bracket or an unrelated game', function (): void {
    $organizer = User::factory()->create();
    $organizer->assignRole('organizer');
    $this->event->update(['user_id' => $organizer->id]);
    $this->actingAs($organizer);
    $other = EventCategory::factory()->create(['event_id' => $this->event->id]);
    $base = '/panel/organizer/events/'.$this->event->id.'/scheduler/api';
    foreach ([$this->category, $other] as $category) {
        $phase = $this->postJson($base.'/phases', ['phase_type' => 'pool', 'name' => 'Grup', 'event_category_id' => $category->id, 'config' => ['pool_count' => 1]])->assertSuccessful()->json('data.id');
        EventParticipant::factory()->count(4)->create(['event_id' => $this->event->id, 'event_category_id' => $category->id, 'status' => 'confirmed']);
        $this->postJson($base.'/phases/'.$phase.'/generate')->assertSuccessful();
    }
    $unrelated = Game::create(['event_id' => $this->event->id, 'event_category_id' => $this->category->id, 'game_status' => 'scheduled']);
    $query = '?category_id='.$this->category->id;
    $config = $this->getJson($base.'/config'.$query)->assertOk()->assertJsonCount(1, 'data.phases')
        ->assertJsonCount(4, 'data.participants')->assertJsonCount(7, 'data.games')->json('data');
    $group = $config['phases'][0]['pools'][0];
    $teams = collect($group['teams'])->sortByDesc('seed')->pluck('event_participant_id')->values()->all();
    $this->postJson($base.'/assign-teams', ['phase_id' => $config['phases'][0]['id'], 'pool_id' => $group['id'], 'teams' => $teams])->assertOk();
    expect(TournamentPool::findOrFail($group['id'])->teams()->orderBy('seed')->pluck('event_participant_id')->all())->toBe($teams);
    $foreign = EventCategory::factory()->create(['event_id' => Event::factory()->create()->id]);
    $this->deleteJson($base.'/reset-all')->assertUnprocessable();
    $this->deleteJson($base.'/reset-all?category_id='.$foreign->id)->assertUnprocessable();
    $this->postJson($base.'/schedule/recalculate', ['category_id' => $foreign->id])->assertUnprocessable();
    $this->deleteJson($base.'/reset-all'.$query)->assertOk();
    expect($unrelated->fresh())->not->toBeNull()
        ->and($this->event->games()->where('event_category_id', $other->id)->count())->toBe(6)
        ->and($this->event->games()->where('event_category_id', $this->category->id)->count())->toBe(1);
    $this->event->games()->where('event_category_id', $other->id)->first()->update(['game_status' => 'finished']);
    $this->deleteJson($base.'/reset-all?category_id='.$other->id)->assertUnprocessable();
    $this->postJson($base.'/phases/'.$phase.'/generate')->assertUnprocessable();
    expect($this->event->games()->where('event_category_id', $other->id)->count())->toBe(6);
});

test('phase generation is atomic and knockout reseeding removes prior byes', function (): void {
    $this->actingAs($this->admin);
    $base = '/admin/events/'.$this->event->id.'/scheduler/api';
    $input = ['event_category_id' => $this->category->id, 'name' => 'Grup', 'phase_type' => 'pool', 'generate' => true];
    $this->postJson($base.'/phases', $input)->assertUnprocessable();
    expect($this->event->tournamentPhases()->count())->toBe(0);
    $teams = EventParticipant::factory()->count(4)->create(['event_id' => $this->event->id, 'event_category_id' => $this->category->id])->pluck('id')->all();
    $phase = $this->postJson($base.'/phases', ['phase_type' => 'knockout', 'config' => ['bracket_size' => 4]] + $input)
        ->assertSuccessful()->assertJsonCount(3, 'data.games')->json('data.id');
    $this->postJson($base.'/assign-teams', ['phase_id' => $phase, 'teams' => array_slice($teams, 0, 3)])->assertOk();
    $final = BracketNode::where('tournament_phase_id', $phase)->where('round', 2)->firstOrFail();
    expect($final->game->team_a_id)->toBe($teams[0]);
    $this->postJson($base.'/assign-teams', ['phase_id' => $phase, 'teams' => $teams])->assertOk();
    expect($final->game->fresh()->team_a_id)->toBeNull();
    $this->postJson($base.'/assign-teams', ['phase_id' => $phase, 'teams' => [$teams[0], $teams[0], $teams[1]]])->assertUnprocessable();
});

test('category scheduling reserves other matches with turnaround and preserves locked games', function (): void {
    $this->actingAs($this->admin);
    $base = '/admin/events/'.$this->event->id.'/scheduler/api';
    $venue = DB::table('venues')->insertGetId(['name' => 'GOR Test', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
    $court = DB::table('venue_courts')->insertGetId(['venue_id' => $venue, 'name' => 'A', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
    app(EventVenueService::class)->sync($this->event, [$venue], []);
    $settings = ['start_time' => '08:00', 'end_time_daily' => '17:00', 'break_between_games' => 15, 'durations' => ['default' => 45], 'venue_court_ids' => [$court]];
    $this->postJson($base.'/schedule-settings', $settings)->assertSuccessful();
    $this->postJson($base.'/schedule-settings', ['start_time' => '18:00'] + $settings)->assertUnprocessable();
    $this->postJson($base.'/schedule-settings', ['start_time' => '10:00', 'venue_court_ids' => [999999999]] + $settings)->assertUnprocessable();
    $this->postJson($base.'/schedule-breaks', ['date' => $this->event->starts_at->toDateString(), 'start_time' => '10:00', 'end_time' => '11:00'])->assertSuccessful();
    $config = $this->getJson($base.'/config')->assertOk()->assertJsonCount(1, 'data.schedule_breaks')->json('data');
    expect(substr($config['schedule_settings']['start_time'], 0, 5))->toBe('08:00');
    $other = EventCategory::factory()->create(['event_id' => $this->event->id]);
    $day = $this->event->starts_at->toDateString();
    $data = ['event_id' => $this->event->id, 'event_category_id' => $this->category->id, 'venue_court_id' => $court, 'game_status' => 'scheduled'];
    $sibling = Game::create(['event_category_id' => $other->id, 'game_time' => $day.' 08:00:00'] + $data);
    $live = Game::create(['game_status' => 'live', 'game_time' => $day.' 09:00:00'] + $data);
    $bye = Game::create(['is_bye' => true] + $data);
    $cancelled = Game::create(['game_status' => 'cancelled'] + $data);
    $target = Game::create($data);
    $this->postJson($base.'/schedule/recalculate', ['category_id' => $this->category->id])->assertOk()->assertJsonCount(1, 'data');
    expect($sibling->fresh()->game_time->format('H:i'))->toBe('08:00')
        ->and($live->fresh()->game_time->format('H:i'))->toBe('09:00')
        ->and($bye->fresh()->game_time)->toBeNull()->and($cancelled->fresh()->game_time)->toBeNull()
        ->and($target->fresh()->game_time->format('H:i'))->toBe('11:00');

    $bracket = $this->postJson($base.'/phases', ['event_category_id' => $this->category->id, 'phase_type' => 'knockout',
        'name' => 'Gugur', 'config' => ['bracket_size' => 4], 'generate' => true])->assertSuccessful()->json('data.id');
    $this->postJson($base.'/schedule/recalculate', ['category_id' => $this->category->id])->assertOk();
    $rounds = BracketNode::with('game')->where('tournament_phase_id', $bracket)->get()->groupBy('round');
    $lastSemi = $rounds[1]->max(fn ($node) => $node->game->game_time);
    expect($rounds[2]->first()->game->game_time->gte($lastSemi->copy()->addMinutes(60)))->toBeTrue();
});

test('route GET admin/events/{event}/scheduler merender view scheduler dengan event dan apiBase', function (): void {
    $response = $this->actingAs($this->admin)
        ->get(route('admin.events.scheduler', $this->event));

    $response->assertOk()
        ->assertViewIs('admin.events.scheduler')
        ->assertViewHas('event', $this->event)
        ->assertViewHas('apiBase', url("admin/events/{$this->event->id}/scheduler/api"));
});

test('user tanpa tournament.manage mendapat 403 di endpoint tulis', function (): void {
    $staff = User::factory()->create();
    $staff->assignRole('staff');

    // POST phases
    $this->actingAs($staff)
        ->postJson(route('admin.events.scheduler.api.phases.store', $this->event), [
            'event_category_id' => $this->category->id,
            'name' => 'Babak Grup',
            'phase_type' => 'pool',
        ])
        ->assertForbidden();

    // Finalize game
    $game = Game::create([
        'event_id' => $this->event->id,
        'event_category_id' => $this->category->id,
        'score_a' => 0,
        'score_b' => 0,
    ]);

    $this->actingAs($staff)
        ->postJson(route('admin.events.scheduler.api.finalize-game', [$this->event, $game]), [
            'score_a' => 20,
            'score_b' => 15,
        ])
        ->assertForbidden();
});

test('game event A tidak bisa diakses lewat URL event B dan menghasilkan 404', function (): void {
    $eventB = Event::factory()->create([
        'sport_category_id' => $this->sport->id,
        'user_id' => $this->admin->id,
        'title' => 'Turnamen B',
        'status' => 'published',
    ]);

    $gameA = Game::create([
        'event_id' => $this->event->id,
        'event_category_id' => $this->category->id,
    ]);

    // Akses via scheduler api
    $response = $this->actingAs($this->admin)
        ->putJson(route('admin.events.scheduler.api.games.update', [$eventB, $gameA]), [
            'score_a' => 10,
        ]);

    $response->assertNotFound();

    // Akses finalize via URL event B
    $finalizeResponse = $this->actingAs($this->admin)
        ->postJson(route('admin.events.scheduler.api.finalize-game', [$eventB, $gameA]), [
            'score_a' => 10,
            'score_b' => 8,
        ]);

    $finalizeResponse->assertNotFound();
});

test('finalize skor seri pada knockout menghasilkan 422 dengan shape {message, errors}', function (): void {
    $phase = TournamentPhase::create([
        'event_id' => $this->event->id,
        'event_category_id' => $this->category->id,
        'name' => 'Knockout Stage',
        'phase_type' => 'knockout',
    ]);

    $game = Game::create([
        'event_id' => $this->event->id,
        'event_category_id' => $this->category->id,
        'tournament_phase_id' => $phase->id,
    ]);

    BracketNode::create([
        'event_id' => $this->event->id,
        'event_category_id' => $this->category->id,
        'tournament_phase_id' => $phase->id,
        'phase' => 'knockout',
        'round' => 1,
        'match_order' => 1,
        'node_type' => 'match',
        'game_id' => $game->id,
    ]);

    $response = $this->actingAs($this->admin)
        ->postJson(route('admin.events.scheduler.api.finalize-game', [$this->event, $game]), [
            'score_a' => 50,
            'score_b' => 50,
        ]);

    $response->assertStatus(422)
        ->assertJsonStructure([
            'message',
            'errors',
        ]);

    expect($response->json('message'))->toContain('seri');
});

test('generate dua kali tidak menduplikasi records', function (): void {
    $phase = TournamentPhase::create([
        'event_id' => $this->event->id,
        'event_category_id' => $this->category->id,
        'name' => 'Pool Stage',
        'phase_type' => 'pool',
        'config' => [
            'pool_count' => 2,
            'round_robin_count' => 1,
        ],
    ]);

    $teams = EventParticipant::factory()->count(4)->create([
        'event_id' => $this->event->id,
        'event_category_id' => $this->category->id,
    ]);
    $teamIds = $teams->pluck('id')->all();

    // Generate pertama
    $this->actingAs($this->admin)
        ->postJson(route('admin.events.scheduler.api.phases.generate', [$this->event, $phase]), [
            'team_ids' => $teamIds,
            'config' => ['pool_count' => 2],
        ])
        ->assertOk();

    $initialPoolsCount = TournamentPool::where('tournament_phase_id', $phase->id)->count();
    $initialGamesCount = Game::where('tournament_phase_id', $phase->id)->count();

    expect($initialPoolsCount)->toBe(2)
        ->and($initialGamesCount)->toBeGreaterThan(0);

    // Generate kedua
    $this->actingAs($this->admin)
        ->postJson(route('admin.events.scheduler.api.phases.generate', [$this->event, $phase]), [
            'team_ids' => $teamIds,
            'config' => ['pool_count' => 2],
        ])
        ->assertOk();

    $secondPoolsCount = TournamentPool::where('tournament_phase_id', $phase->id)->count();
    $secondGamesCount = Game::where('tournament_phase_id', $phase->id)->count();

    expect($secondPoolsCount)->toBe($initialPoolsCount)
        ->and($secondGamesCount)->toBe($initialGamesCount);
});

test('CSV diawali BOM dan memuat header kolom', function (): void {
    $phase = TournamentPhase::create([
        'event_id' => $this->event->id,
        'event_category_id' => $this->category->id,
        'name' => 'Pool Stage',
        'phase_type' => 'pool',
        'config' => ['pool_count' => 1],
    ]);

    $teams = EventParticipant::factory()->count(2)->create([
        'event_id' => $this->event->id,
        'event_category_id' => $this->category->id,
    ]);

    $this->actingAs($this->admin)
        ->postJson(route('admin.events.scheduler.api.phases.generate', [$this->event, $phase]), [
            'team_ids' => $teams->pluck('id')->all(),
            'config' => ['pool_count' => 1],
        ])
        ->assertOk();

    $response = $this->actingAs($this->admin)
        ->get(route('admin.events.scheduler.api.export.standings-csv', [$this->event, 'phase_id' => $phase->id]));

    $response->assertOk();

    $content = $response->streamedContent();

    expect($content)->toStartWith("\xEF\xBB\xBF")
        ->and($content)->toContain('Pool;Rank;Team;Pld;W;D;L;PF;PA;DIFF;PTS');
});

test('JSON official tidak memuat email, phone, atau identity', function (): void {
    $referee = User::factory()->create([
        'name' => 'Budi Wasit',
        'email' => 'budi.referee@example.com',
    ]);
    $referee->givePermissionTo('tournament.official');

    $game = Game::create([
        'event_id' => $this->event->id,
        'event_category_id' => $this->category->id,
    ]);

    // Plot official
    $response = $this->actingAs($this->admin)
        ->postJson(route('admin.events.scheduler.api.games.officials', [$this->event, $game]), [
            'officials' => [
                ['user_id' => $referee->id, 'duty' => 'referee_1'],
            ],
        ]);

    $response->assertOk();

    $officialsData = $response->json('data.officials');
    expect($officialsData)->toBeArray()->toHaveCount(1);

    $official = $officialsData[0];
    expect($official)->toHaveKeys(['id', 'userId', 'user_id', 'name', 'duty'])
        ->and($official)->not->toHaveKey('email')
        ->and($official)->not->toHaveKey('phone')
        ->and($official)->not->toHaveKey('identity')
        ->and($official)->not->toHaveKey('nik')
        ->and($official['name'])->toBe('Budi Wasit')
        ->and($official['userId'])->toBe($referee->id);

    // List officials search endpoint
    $searchResponse = $this->actingAs($this->admin)
        ->getJson(route('admin.events.scheduler.api.officials', [$this->event, 'duty' => 'referee']));

    $searchResponse->assertOk();
    $list = $searchResponse->json('data');
    if (! empty($list)) {
        foreach ($list as $item) {
            expect($item)->not->toHaveKey('email')
                ->and($item)->not->toHaveKey('phone')
                ->and($item)->not->toHaveKey('identity');
        }
    }
});

test('config endpoint mengembalikan ringkasan turnamen lengkap', function (): void {
    $response = $this->actingAs($this->admin)
        ->getJson(route('admin.events.scheduler.api.config', $this->event));

    $response->assertOk()
        ->assertJsonStructure([
            'data' => [
                'id',
                'title',
                'slug',
                'status',
                'categories',
                'phases',
                'schedule_settings',
                'schedule_breaks',
                'courts',
                'participants',
            ],
        ]);
});

test('schedule settings, breaks, dan sync courts dapat dikelola', function (): void {
    // 1. Save schedule settings
    $settingsResponse = $this->actingAs($this->admin)
        ->postJson(route('admin.events.scheduler.api.schedule-settings.save', $this->event), [
            'start_time' => '08:00',
            'end_time_daily' => '21:00',
            'break_between_games' => 15,
            'durations' => ['pool' => 50],
        ]);

    $settingsResponse->assertSuccessful()
        ->assertJsonPath('data.break_between_games', 15);

    // 2. Store break
    $breakResponse = $this->actingAs($this->admin)
        ->postJson(route('admin.events.scheduler.api.schedule-breaks.store', $this->event), [
            'date' => '2026-10-15',
            'start_time' => '12:00',
            'end_time' => '13:00',
            'label' => 'Istirahat Siang',
        ]);

    $breakResponse->assertCreated()
        ->assertJsonPath('data.label', 'Istirahat Siang');

    $breakId = $breakResponse->json('data.id');

    // 3. Delete break
    $this->actingAs($this->admin)
        ->deleteJson(route('admin.events.scheduler.api.schedule-breaks.destroy', [$this->event, $breakId]))
        ->assertOk();

    // 4. Sync courts
    $venueId = DB::table('venues')->insertGetId([
        'name' => 'GOR Bulungan',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $court1Id = DB::table('venue_courts')->insertGetId([
        'venue_id' => $venueId,
        'name' => 'Lapangan 1',
        'is_indoor' => true,
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    app(EventVenueService::class)->sync($this->event, [$venueId], []);

    $syncResponse = $this->actingAs($this->admin)
        ->postJson(route('admin.events.scheduler.api.courts.sync', $this->event), [
            'venue_court_ids' => [$court1Id],
        ]);

    $syncResponse->assertOk();
    expect($this->event->eventCourts()->count())->toBe(1);
});

test('storePhase idempoten dan tidak melempar 1062 duplicate entry saat dipanggil ulang', function (): void {
    $res1 = $this->actingAs($this->admin)
        ->postJson(route('admin.events.scheduler.api.phases.store', $this->event), [
            'event_category_id' => $this->category->id,
            'name' => 'Babak Knockout',
            'phase_type' => 'knockout',
            'config' => [
                'bracket_size' => 8,
                'team_count' => 8,
                'third_place_match' => true,
                'cross_pool' => true,
                'seeding_method' => 'standings',
            ],
        ]);

    $res1->assertSuccessful();

    $res2 = $this->actingAs($this->admin)
        ->postJson(route('admin.events.scheduler.api.phases.store', $this->event), [
            'event_category_id' => $this->category->id,
            'name' => 'Babak Knockout Terupdate',
            'phase_type' => 'knockout',
            'config' => [
                'bracket_size' => 16,
                'team_count' => 16,
                'third_place_match' => false,
            ],
        ]);

    $res2->assertSuccessful();

    $phases = TournamentPhase::where('event_id', $this->event->id)
        ->where('event_category_id', $this->category->id)
        ->where('phase_type', 'knockout')
        ->get();

    expect($phases->count())->toBe(1)
        ->and($phases->first()->name)->toBe('Babak Knockout Terupdate');
});

test('API bagan gugur menerima peserta ganjil (11 tim), mendukung reseeding ke 12 tim, dan menjadwalkan laga aktif saja', function (): void {
    $this->actingAs($this->admin);
    $base = '/admin/events/'.$this->event->id.'/scheduler/api';

    $venue = DB::table('venues')->insertGetId(['name' => 'GOR Odd Test', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
    $court = DB::table('venue_courts')->insertGetId(['venue_id' => $venue, 'name' => 'Lap A', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
    app(EventVenueService::class)->sync($this->event, [$venue], [$court]);
    $this->postJson($base.'/schedule-settings', [
        'start_time' => '08:00',
        'end_time_daily' => '22:00',
        'break_between_games' => 0,
        'durations' => ['knockout' => 60],
        'venue_court_ids' => [$court],
    ])->assertSuccessful();

    $teams = EventParticipant::factory()->count(12)->create([
        'event_id' => $this->event->id,
        'event_category_id' => $this->category->id,
        'status' => 'confirmed',
    ])->pluck('id')->all();

    // Generate bagan untuk 11 tim (ganjil) + perebutan juara 3 -> struktur 16 slot (5 BYE)
    $phaseRes = $this->postJson($base.'/phases', [
        'event_category_id' => $this->category->id,
        'name' => 'Babak Gugur 11 Tim',
        'phase_type' => 'knockout',
        'generate' => true,
        'config' => [
            'bracket_size' => 11,
            'team_count' => 11,
            'third_place_match' => true,
        ],
    ])->assertSuccessful();

    $phaseId = $phaseRes->json('data.id');
    expect($phaseRes->json('data.config.team_count'))->toBe(11)
        ->and($phaseRes->json('data.config.bracket_size'))->toBe(16);

    // Seed 11 tim via assign-teams
    $this->postJson($base.'/assign-teams', [
        'phase_id' => $phaseId,
        'teams' => array_slice($teams, 0, 11),
    ])->assertOk();

    expect(Game::where('tournament_phase_id', $phaseId)->where('is_bye', true)->count())->toBe(5)
        ->and(Game::where('tournament_phase_id', $phaseId)->where('is_bye', false)->count())->toBe(11);

    // Seed #5 mendapat BYE saat 11 tim (lawan slot #12), dan Seed #2 berada di M8 slot B
    $seed5ByePresent = Game::where('tournament_phase_id', $phaseId)
        ->where('is_bye', true)
        ->where(fn ($q) => $q->where('team_a_id', $teams[4])->orWhere('team_b_id', $teams[4]))
        ->exists();
    $m8Game = BracketNode::with('game')
        ->where('tournament_phase_id', $phaseId)
        ->where('round', 1)
        ->where('match_order', 8)
        ->firstOrFail()
        ->game;
    expect($seed5ByePresent)->toBeTrue()
        ->and($m8Game->is_bye)->toBeTrue()
        ->and($m8Game->team_b_id)->toBe($teams[1]);

    // Re-seed ke 12 tim: BYE turun menjadi 4, laga aktif 12 (11 knockout + 3rd place)
    $this->postJson($base.'/assign-teams', [
        'phase_id' => $phaseId,
        'teams' => $teams,
    ])->assertOk();

    expect(TournamentPhase::findOrFail($phaseId)->config['team_count'])->toBe(12)
        ->and(Game::where('tournament_phase_id', $phaseId)->where('is_bye', true)->count())->toBe(4)
        ->and(Game::where('tournament_phase_id', $phaseId)->where('is_bye', false)->count())->toBe(12);

    // Recalculate schedule hanya mengisi game non-BYE
    $this->postJson($base.'/schedule/recalculate', ['category_id' => $this->category->id])->assertOk();

    $byeScheduled = Game::where('tournament_phase_id', $phaseId)->where('is_bye', true)->whereNotNull('game_time')->count();
    $playableScheduled = Game::where('tournament_phase_id', $phaseId)->where('is_bye', false)->whereNotNull('game_time')->count();

    expect($byeScheduled)->toBe(0)
        ->and($playableScheduled)->toBe(12);
});

test('lintas modul organizer dan publik menyembunyikan BYE serta menolak update skor live pada BYE', function (): void {
    $this->actingAs($this->admin);
    $base = '/admin/events/'.$this->event->id.'/scheduler/api';

    $teams = EventParticipant::factory()->count(14)->create([
        'event_id' => $this->event->id,
        'event_category_id' => $this->category->id,
        'status' => 'confirmed',
    ])->pluck('id')->all();

    $phaseId = $this->postJson($base.'/phases', [
        'event_category_id' => $this->category->id,
        'name' => 'Gugur 14 Tim',
        'phase_type' => 'knockout',
        'generate' => true,
        'config' => ['bracket_size' => 14, 'team_count' => 14, 'third_place_match' => true],
    ])->assertSuccessful()->json('data.id');

    $this->postJson($base.'/assign-teams', [
        'phase_id' => $phaseId,
        'teams' => $teams,
    ])->assertOk();

    $byeGame = Game::where('tournament_phase_id', $phaseId)->where('is_bye', true)->firstOrFail();

    // Update skor live pada laga BYE harus ditolak dan status tetap 'bye'
    $this->post(route('admin.events.workspace.results.recordScore', [$this->event, $byeGame]), [
        'score_a' => 12,
        'score_b' => 0,
        'finalize' => false,
    ])->assertSessionHas('error');

    expect($byeGame->fresh()->game_status)->toBe('bye')
        ->and($byeGame->fresh()->score_a)->toBeNull();

    // Halaman jadwal, hasil, dan tiket organizer tidak memuat baris BYE (14 laga aktif saja)
    $this->get(route('admin.events.workspace.scheduling.index', $this->event))
        ->assertOk()
        ->assertViewHas('games', fn ($games) => $games->count() === 14 && $games->every(fn ($g) => ! $g->is_bye && $g->game_status !== 'bye'));

    $this->get(route('admin.events.workspace.results.index', $this->event))
        ->assertOk()
        ->assertViewHas('games', fn ($games) => $games->count() === 14 && $games->every(fn ($g) => ! $g->is_bye && $g->game_status !== 'bye'));

    $this->get(route('admin.events.workspace.ticketing.index', $this->event))
        ->assertOk()
        ->assertViewHas('games', fn ($games) => $games->count() === 14 && $games->every(fn ($g) => ! $g->is_bye && $g->game_status !== 'bye'));

    // Halaman publik jadwal & turnamen merender 200 tanpa baris BYE
    $this->get(route('events.schedule', $this->event->slug))
        ->assertOk()
        ->assertViewHas('games', fn ($games) => $games->count() === 14 && $games->every(fn ($g) => ! $g->is_bye && $g->game_status !== 'bye'));

    $this->get(route('events.tournament', $this->event->slug))
        ->assertOk()
        ->assertDontSee('BYE');
});
