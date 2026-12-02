<?php

declare(strict_types=1);

namespace App\Modules\Continent\Services;

use App\Models\ActivityLog;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class ContinentAudience
{
    public function store(array $snapshot): array
    {
        return DB::transaction(function () use ($snapshot): array {
            $ref = $snapshot['account_ref'];
            DB::table('continent_audiences')->insertOrIgnore(['account_ref' => $ref]);
            $query = DB::table('continent_audiences')->where('account_ref', $ref);
            $row = $query->lockForUpdate()->first();
            abort_unless($row !== null, 503, 'audience_unavailable');
            if ($row->observed_at !== null) {
                abort_if($row->observed_at > $snapshot['observed_at'], 409, 'audience_snapshot_older');
                if ($row->observed_at === $snapshot['observed_at']) {
                    abort_unless((int) $row->count === $snapshot['count'], 409, 'audience_snapshot_conflict');

                    return $snapshot;
                }
            }
            $query->update(['count' => $snapshot['count'], 'observed_at' => $snapshot['observed_at']]);

            return $snapshot;
        }, 3);
    }

    public function summary(): array
    {
        $rows = Schema::hasTable('continent_audiences') ? DB::table('continent_audiences')->get()->keyBy('account_ref') : collect();
        $result = [];
        $now = CarbonImmutable::now('UTC');
        foreach (config('agent_office.continent_audience_accounts') as $ref => $platform) {
            $row = $rows->get($ref);
            $at = isset($row->observed_at) ? CarbonImmutable::parse($row->observed_at)->utc() : null;
            $fresh = $at?->betweenIncluded($now->subMinutes(90), $now) ?? false;
            $count = isset($row->count) ? (int) $row->count : null;
            $settings = $this->settings($row);
            ['target' => $target, 'mode' => $mode, 'manual_unlocked' => $manual] = $settings;
            $unlocked = match ($mode) {
                'auto' => $fresh && $count !== null && $target !== null && $count >= $target,
                'manual' => $manual,
                default => false,
            };
            $result[$ref] = compact('platform', 'at', 'fresh', 'count', 'unlocked') + $settings + ['revision' => $this->revision($settings)];
        }

        return $result;
    }

    public function configure(array $data, int $actor): void
    {
        abort_unless(Schema::hasTable('continent_audiences'), 503, 'audience_unavailable');
        DB::transaction(function () use ($data, $actor): void {
            $ref = $data['account_ref'];
            DB::table('continent_audiences')->insertOrIgnore(['account_ref' => $ref]);
            $query = DB::table('continent_audiences')->where('account_ref', $ref);
            $before = $this->settings($query->lockForUpdate()->first());
            abort_unless(hash_equals($this->revision($before), $data['revision']), 409, 'Pengaturan audiens berubah. Muat ulang halaman.');
            $after = ['mode' => $data['mode'], 'target' => isset($data['target']) ? (int) $data['target'] : null,
                'manual_unlocked' => $data['mode'] === 'manual' && (bool) $data['manual_unlocked']];
            if ($before !== $after) {
                $query->update($after);
                ActivityLog::create(['user_id' => $actor, 'event' => 'audience_settings',
                    'old_values' => ['account_ref' => $ref] + $before, 'new_values' => ['account_ref' => $ref] + $after]);
            }
        }, 3);
    }

    private function settings(?object $row): array
    {
        return ['mode' => $row->mode ?? 'off', 'target' => isset($row->target) ? (int) $row->target : null, 'manual_unlocked' => (bool) ($row->manual_unlocked ?? false)];
    }

    private function revision(array $settings): string
    {
        return hash('sha256', json_encode($settings, JSON_THROW_ON_ERROR));
    }
}
