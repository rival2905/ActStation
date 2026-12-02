<?php

declare(strict_types=1);

namespace App\Modules\Continent\Services;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\HttpException;

final class ContinentRecap
{
    public function publicSnapshot(): array
    {
        $empty = ['total' => null, 'observed_at' => null, 'status' => 'empty', 'by_platform' => null];

        try {
            if (! Schema::hasTable('continent_recaps')) {
                return $empty;
            }
            $row = DB::table('continent_recaps')->where('id', 1)->first(['observed_at', 'total', 'by_platform']);
            if ($row === null || $row->observed_at === null) {
                return $empty;
            }

            $stored = json_decode((string) $row->by_platform, true, 8);
            $platforms = [];
            foreach (['instagram', 'tiktok', 'youtube', 'other'] as $key) {
                $count = $stored[$key] ?? null;
                if (! is_int($count) || $count < 0) {
                    $platforms = null;
                    break;
                }
                $platforms[$key] = $count;
            }

            return [
                'total' => (int) $row->total,
                'observed_at' => $row->observed_at,
                // ponytail: stale after ingestion's 24-hour freshness window; no live polling.
                'status' => Carbon::parse($row->observed_at)->lt(Carbon::now('UTC')->subDay()) ? 'stale' : 'fresh',
                'by_platform' => $platforms,
            ];
        } catch (QueryException) {
            return array_replace($empty, ['status' => 'unavailable']);
        }
    }

    public function store(array $snapshot): array
    {
        // Caller supplies FormRequest-validated literal JSON only.
        try {
            return DB::transaction(function () use ($snapshot): array {
                $row = DB::table('continent_recaps')->where('id', 1)->lockForUpdate()->first();
                if ($row === null) {
                    throw new HttpException(503, 'continent_recap_unavailable');
                }
                $platforms = [];
                foreach (['instagram', 'tiktok', 'youtube', 'other'] as $platform) {
                    $platforms[$platform] = $snapshot['by_platform'][$platform];
                }
                $receipt = ['observed_at' => $snapshot['observed_at'], 'total' => $snapshot['total'], 'by_platform' => $platforms];
                $encoded = json_encode($platforms, JSON_THROW_ON_ERROR);
                $list = $snapshot['usernames'] ?? null;
                $names = $list === null ? null : json_encode(array_map(static fn (array $row): array => ['platform' => $row['platform'], 'username' => $row['username']] + array_intersect_key($row, ['building_name' => true]) + array_intersect_key($row, ['admission_comment' => true]), $list), JSON_THROW_ON_ERROR);
                $storedNames = $row->private_usernames ?? null;
                if ($names !== null) {
                    $receipt['usernames_sha256'] = hash('sha256', $names);
                }
                if ($row->observed_at !== null) {
                    if ($snapshot['observed_at'] < $row->observed_at) {
                        throw new HttpException(409, 'continent_recap_conflict');
                    }
                    if ($snapshot['observed_at'] === $row->observed_at) {
                        if ((int) $row->total !== $snapshot['total'] || json_decode($row->by_platform, true, 8, JSON_THROW_ON_ERROR) != $platforms
                            || ($storedNames === null ? null : Crypt::decryptString($storedNames)) !== $names) {
                            throw new HttpException(409, 'continent_recap_conflict');
                        }

                        return $receipt;
                    }
                }
                DB::table('continent_recaps')->where('id', 1)->update([
                    'observed_at' => $snapshot['observed_at'],
                    'total' => $snapshot['total'],
                    'by_platform' => $encoded,
                ] + ($names !== null || $storedNames !== null ? ['private_usernames' => $names === null ? null : Crypt::encryptString($names)] : []));

                return $receipt;
            }, 3);
        } catch (QueryException) {
            throw new HttpException(503, 'continent_recap_unavailable');
        }
    }

    public function adminSnapshot(): array
    {
        $snapshot = $this->publicSnapshot();
        if ($snapshot['observed_at'] === null) {
            return [$snapshot, null];
        }

        try {
            $raw = DB::table('continent_recaps')->where('id', 1)->where('observed_at', $snapshot['observed_at'])->value('private_usernames');

            return [$snapshot, $raw === null ? null : json_decode(Crypt::decryptString($raw), true, 8, JSON_THROW_ON_ERROR)];
        } catch (QueryException|DecryptException|\JsonException) {
            return [$snapshot, null];
        }
    }
}
