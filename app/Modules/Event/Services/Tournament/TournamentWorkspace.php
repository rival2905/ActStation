<?php

declare(strict_types=1);

namespace App\Modules\Event\Services\Tournament;

use App\Modules\Event\Models\BracketNode;
use App\Modules\Event\Models\Event;
use App\Modules\Event\Models\EventScheduleSetting;
use App\Modules\Event\Models\Game;
use App\Modules\Event\Models\PoolTeam;
use App\Modules\Event\Models\TournamentPhase;
use App\Modules\Event\Models\TournamentPool;
use App\Modules\Event\Services\EventVenueService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TournamentWorkspace
{
    public function config(Event $event, ?int $categoryId): Event
    {
        $event->load('categories');
        $categoryId ??= $event->categories->first()?->id;
        $scope = fn ($query) => $query->where('event_category_id', $categoryId);
        $event->setAttribute('active_category_id', $categoryId);

        return $event->load([
            'tournamentPhases' => $scope,
            'tournamentPhases.pools.teams.participant',
            'tournamentPhases.bracketNodes.game.teamA',
            'tournamentPhases.bracketNodes.game.teamB',
            'tournamentPhases.games.teamA',
            'tournamentPhases.games.teamB',
            'games' => $scope, 'games.teamA', 'games.teamB', 'games.bracketNode',
            'scheduleSetting', 'scheduleBreaks', 'eventCourts',
            'participants' => $scope,
        ]);
    }

    public function storePhase(Event $event, array $data): TournamentPhase
    {
        return DB::transaction(function () use ($event, $data) {
            $event = Event::lockForUpdate()->findOrFail($event->id);
            $generate = $data['generate'] ?? false;
            unset($data['generate']);
            $query = $event->tournamentPhases()->where('event_category_id', $data['event_category_id'])
                ->where('phase_type', $data['phase_type']);
            if (isset($data['phase_order'])) {
                $query->where('phase_order', $data['phase_order']);
            }
            $phase = $query->lockForUpdate()->first();
            if ($phase) {
                $this->assertEditable($event, [$phase->id]);
                $data['phase_order'] ??= $phase->phase_order;
                $phase->update($data);
            } else {
                $data['phase_order'] ??= ['pool' => 1, 'knockout' => 2, 'placement' => 3][$data['phase_type']];
                $phase = $event->tournamentPhases()->create($data);
            }

            return $generate ? $this->generate($event, $phase, $data) : $phase;
        });
    }

    public function removePhase(Event $event, TournamentPhase $phase): void
    {
        DB::transaction(function () use ($event, $phase) {
            $event = Event::lockForUpdate()->findOrFail($event->id);
            $this->assertEditable($event, [$phase->id]);
            $phase->delete();
        });
    }

    public function assign(Event $event, array $input): TournamentPhase
    {
        return DB::transaction(function () use ($event, $input) {
            $event = Event::lockForUpdate()->findOrFail($event->id);
            $phase = $event->tournamentPhases()->lockForUpdate()->findOrFail($input['phase_id']);
            $this->assertEditable($event, [$phase->id], false);
            $teams = $input['standings'] ?? $input['teams'] ?? [];
            $ids = collect($teams)->map(fn ($team) => is_array($team)
                ? ($team['event_participant_id'] ?? $team['team_id'] ?? $team['id'] ?? null) : $team);
            $eligible = $event->participants()->where('event_category_id', $phase->event_category_id)
                ->whereNotIn('status', ['cancelled', 'rejected', 'waiting_list', 'revision_needed'])->pluck('id');
            if ($ids->count() < 2 || $ids->diff($eligible)->isNotEmpty() || $ids->duplicates()->isNotEmpty()) {
                throw ValidationException::withMessages(['teams' => 'Pilih tim berbeda dari kategori ini.']);
            }
            if ($phase->phase_type === 'pool') {
                $pool = $phase->pools()->findOrFail($input['pool_id'] ?? 0);
                $members = $pool->teams()->lockForUpdate()->get()->keyBy('event_participant_id');
                if ($ids->count() !== $members->count() || $ids->diff($members->keys())->isNotEmpty()) {
                    throw ValidationException::withMessages(['teams' => 'Anggota grup sudah berubah. Muat ulang data.']);
                }
                foreach ($ids->values() as $index => $id) {
                    $members[$id]->update(['seed' => $index + 1]);
                }
            } else {
                $slots = $phase->bracketNodes()->where('phase', 'knockout')->where('round', 1)->count() * 2;
                if ($ids->count() > $slots || $ids->count() <= $slots / 2) {
                    throw ValidationException::withMessages(['teams' => 'Jumlah tim tidak sesuai kapasitas bagan.']);
                }
                app(BracketSeeder::class)->seed($phase, $teams, $input['cross_pool'] ?? true);
                $phaseConfig = $phase->config ?? [];
                $phaseConfig['team_count'] = $ids->count();
                $phase->update(['config' => $phaseConfig]);
            }

            return $phase->fresh(['bracketNodes.game', 'games', 'pools.teams.participant']);
        });
    }

    public function generate(Event $event, TournamentPhase $phase, array $input): TournamentPhase
    {
        return DB::transaction(function () use ($event, $phase, $input) {
            $event = Event::lockForUpdate()->findOrFail($event->id);
            $phase = $event->tournamentPhases()->lockForUpdate()->findOrFail($phase->id);
            $this->assertEditable($event, [$phase->id]);
            $inputConfig = $input['config'] ?? [];
            if (isset($inputConfig['bracket_size']) && ! isset($inputConfig['team_count'])) {
                $inputConfig['team_count'] = $inputConfig['bracket_size'];
            }
            $config = array_replace($phase->config ?? [], $inputConfig);
            if ($phase->phase_type === 'pool') {
                $eligible = $event->participants()->where('event_category_id', $phase->event_category_id)
                    ->whereNotIn('status', ['cancelled', 'rejected', 'waiting_list', 'revision_needed'])
                    ->orderBy('id')->pluck('id')->all();
                $ids = array_map('intval', $input['team_ids'] ?? $eligible);
                if (array_diff($ids, $eligible) || count($ids) < 2 * max(1, (int) ($config['pool_count'] ?? 1))) {
                    throw ValidationException::withMessages(['team_ids' => 'Setiap grup perlu minimal dua tim dari kategori yang dipilih. Periksa daftar peserta.']);
                }
                app(PoolGenerator::class)->generate($phase, $ids, $config);
            } elseif ($phase->phase_type === 'knockout') {
                app(BracketGenerator::class)->generate($phase, $config);
            } elseif ($phase->phase_type === 'placement') {
                $knockout = $event->tournamentPhases()->where('event_category_id', $phase->event_category_id)
                    ->where('phase_type', 'knockout')->when(isset($input['knockout_phase_id']), fn ($q) => $q->whereKey($input['knockout_phase_id']))->first();
                if (! $knockout || $knockout->bracketNodes()->where('phase', 'knockout')->count() < 7) {
                    throw ValidationException::withMessages(['phase' => 'Babak peringkat 5–8 memerlukan bagan gugur minimal delapan tim.']);
                }
                app(PlacementGenerator::class)->generate($phase, $input['positions'] ?? $config['positions'] ?? [5, 7], $knockout);
            }

            return $phase->fresh(['pools.teams.participant', 'bracketNodes.game', 'games']);
        });
    }

    public function saveSettings(Event $event, array $settings, EventVenueService $venues): EventScheduleSetting
    {
        return DB::transaction(function () use ($event, $settings, $venues) {
            $event = Event::lockForUpdate()->findOrFail($event->id);
            if (isset($settings['venue_court_ids'])) {
                $venues->sync($event, $venues->venueIds($event), $settings['venue_court_ids']);
                unset($settings['venue_court_ids']);
            }

            return $event->scheduleSetting()->updateOrCreate([], $settings);
        });
    }

    private function assertEditable(Event $event, array $phaseIds, bool $replacesGames = true): void
    {
        $games = $event->games()->whereIn('tournament_phase_id', $phaseIds)
            ->lockForUpdate()->get(['id', 'game_status']);
        if ($replacesGames && $event->games()->whereIn('tournament_phase_id', $phaseIds)->whereHas('ticketCategories')->exists()) {
            throw ValidationException::withMessages(['phase' => 'Masih ada tiket yang terhubung ke pertandingan babak ini.']);
        }
        if ($games->contains(fn (Game $game) => in_array($game->game_status, ['live', 'ongoing', 'finished'], true))) {
            throw ValidationException::withMessages(['phase' => 'Babak yang sudah berjalan atau memiliki hasil tidak dapat dibuat ulang atau dihapus.']);
        }
    }

    public function reset(Event $event, int $categoryId, ?int $phaseId = null): void
    {
        DB::transaction(function () use ($event, $categoryId, $phaseId) {
            $event = Event::lockForUpdate()->findOrFail($event->id);
            $ids = $event->tournamentPhases()->where('event_category_id', $categoryId)
                ->when($phaseId, fn ($query) => $query->whereKey($phaseId))->lockForUpdate()->pluck('id')->all();
            $this->assertEditable($event, $ids);
            BracketNode::where('event_id', $event->id)->whereIn('tournament_phase_id', $ids)->delete();
            $event->games()->where('event_category_id', $categoryId)->whereIn('tournament_phase_id', $ids)->delete();
            $pools = TournamentPool::whereIn('tournament_phase_id', $ids);
            PoolTeam::whereIn('tournament_pool_id', $pools->pluck('id'))->delete();
            $pools->delete();
            TournamentPhase::whereIn('id', $ids)->update(['status' => 'draft']);
        });
    }
}
