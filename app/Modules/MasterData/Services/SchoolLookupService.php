<?php

declare(strict_types=1);

namespace App\Modules\MasterData\Services;

use App\Contracts\DTOs\SchoolSummary;
use App\Contracts\SchoolLookup;
use App\Modules\MasterData\Models\School;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SchoolLookupService implements SchoolLookup
{
    public function findByNpsn(string $npsn): ?SchoolSummary
    {
        $trimmed = trim($npsn);
        if ($trimmed === '') {
            return null;
        }

        $school = School::with('city')->where('npsn', $trimmed)->first();
        if (! $school) {
            return null;
        }

        $isRegistered = DB::table('communities')
            ->whereNull('deleted_at')
            ->where('npsn', $school->npsn)
            ->exists();

        return new SchoolSummary(
            id: (int) $school->id,
            npsn: (string) $school->npsn,
            name: (string) $school->name,
            school_level: (string) $school->school_level,
            school_status: $school->school_status ? (string) $school->school_status : null,
            province_id: $school->province_id ? (string) $school->province_id : null,
            city_id: $school->city_id ? (string) $school->city_id : null,
            address: $school->address ? (string) $school->address : null,
            is_registered: $isRegistered,
            latitude: $school->latitude !== null ? (float) $school->latitude : null,
            longitude: $school->longitude !== null ? (float) $school->longitude : null,
            city_name: $school->city?->nama ? (string) $school->city->nama : null,
        );
    }

    /**
     * @return list<SchoolSummary>
     */
    public function search(string $query, ?string $level = null, ?string $cityId = null, int $limit = 20): array
    {
        $q = trim((string) preg_replace('/\s+/', ' ', $query));
        if (strlen($q) < 2) {
            return [];
        }

        $terms = [$q];
        $replacements = [
            '/\bsma\s+negeri\b/i' => 'SMAN',
            '/\bsma\s+n\b/i' => 'SMAN',
            '/\bsman\b/i' => 'SMA Negeri',
            '/\bsmp\s+negeri\b/i' => 'SMPN',
            '/\bsmp\s+n\b/i' => 'SMPN',
            '/\bsmpn\b/i' => 'SMP Negeri',
            '/\bsmk\s+negeri\b/i' => 'SMKN',
            '/\bsmk\s+n\b/i' => 'SMKN',
            '/\bsmkn\b/i' => 'SMK Negeri',
            '/\bsd\s+negeri\b/i' => 'SDN',
            '/\bsd\s+n\b/i' => 'SDN',
            '/\bsdn\b/i' => 'SD Negeri',
            '/\bma\s+negeri\b/i' => 'MAN',
            '/\bma\s+swasta\b/i' => 'MAS',
            '/\bkbb\b/i' => 'Bandung Barat',
        ];
        foreach ($replacements as $pattern => $replacement) {
            $variant = preg_replace($pattern, $replacement, $q);
            if (is_string($variant) && $variant !== '' && ! in_array($variant, $terms, true)) {
                $terms[] = $variant;
            }
        }

        $normalizedForTokens = (string) preg_replace(
            ['/\bsma\s+negeri\b/i', '/\bsma\s+n\b/i', '/\bsmp\s+negeri\b/i', '/\bsmp\s+n\b/i', '/\bsmk\s+negeri\b/i', '/\bsmk\s+n\b/i', '/\bkbb\b/i'],
            ['SMAN', 'SMAN', 'SMPN', 'SMPN', 'SMKN', 'SMKN', 'Bandung Barat'],
            $q
        );
        $tokens = array_values(array_filter(explode(' ', $normalizedForTokens), fn ($t) => strlen($t) >= 1));

        $levels = null;
        if ($level) {
            $levels = match ($level) {
                'school_sd', 'sd' => ['sd'],
                'school_smp', 'smp' => ['smp'],
                'school_sma', 'sma' => ['sma', 'smk', 'ma'],
                'smk' => ['smk'],
                default => [$level],
            };
        }

        $baseQuery = function () use ($levels, $cityId) {
            $queryBuilder = School::query()->with('city');
            if ($levels !== null) {
                $queryBuilder->whereIn('school_level', $levels);
            }
            if ($cityId) {
                $queryBuilder->where('city_id', $cityId);
            }

            return $queryBuilder;
        };

        // Fast path 1: Numeric NPSN prefix search (uses schools_npsn_unique index).
        if (ctype_digit($q)) {
            $schools = $baseQuery()
                ->where('npsn', 'like', "{$q}%")
                ->orderBy('npsn')
                ->limit($limit)
                ->get();
        } else {
            // Fast path 2: Direct school name match (no correlated wilayah subquery).
            $schools = $baseQuery()
                ->where(function ($sub) use ($terms): void {
                    foreach ($terms as $index => $term) {
                        if ($index === 0) {
                            $sub->where('name', 'like', "%{$term}%");
                        } else {
                            $sub->orWhere('name', 'like', "%{$term}%");
                        }
                    }
                })
                ->orderBy('name')
                ->limit($limit)
                ->get();

            // Fallback: Multi-token match across name, address, and cached city list (~514 Indonesian cities).
            if ($schools->count() < $limit && count($tokens) >= 2) {
                $allCities = Cache::remember('master_data:wilayah_cities:v1', 86400, static function (): array {
                    return DB::table('wilayah')
                        ->whereRaw('CHAR_LENGTH(kode) = 5')
                        ->pluck('nama', 'kode')
                        ->all();
                });

                $cityIdsByToken = [];
                foreach ($tokens as $token) {
                    if (strlen($token) >= 3) {
                        $matched = [];
                        foreach ($allCities as $kode => $nama) {
                            if (stripos((string) $nama, $token) !== false) {
                                $matched[] = (string) $kode;
                            }
                        }
                        $cityIdsByToken[$token] = $matched;
                    }
                }

                $existingIds = $schools->pluck('id')->all();
                $extra = $baseQuery()
                    ->when($existingIds !== [], fn ($qb) => $qb->whereNotIn('id', $existingIds))
                    ->where(function ($tokenQuery) use ($tokens, $cityIdsByToken): void {
                        foreach ($tokens as $token) {
                            $tokenQuery->where(function ($part) use ($token, $cityIdsByToken): void {
                                $part->where('name', 'like', "%{$token}%")
                                    ->orWhere('address', 'like', "%{$token}%");
                                if (! empty($cityIdsByToken[$token])) {
                                    $part->orWhereIn('city_id', $cityIdsByToken[$token]);
                                }
                            });
                        }
                    })
                    ->orderBy('name')
                    ->limit($limit - $schools->count())
                    ->get();

                $schools = $schools->concat($extra);
            }
        }

        if ($schools->isEmpty()) {
            return [];
        }

        $registeredNpsns = DB::table('communities')
            ->whereNull('deleted_at')
            ->whereIn('npsn', $schools->pluck('npsn'))
            ->pluck('npsn')
            ->flip();

        return $schools->map(fn (School $s) => new SchoolSummary(
            id: (int) $s->id,
            npsn: (string) $s->npsn,
            name: (string) $s->name,
            school_level: (string) $s->school_level,
            school_status: $s->school_status ? (string) $s->school_status : null,
            province_id: $s->province_id ? (string) $s->province_id : null,
            city_id: $s->city_id ? (string) $s->city_id : null,
            address: $s->address ? (string) $s->address : null,
            is_registered: isset($registeredNpsns[$s->npsn]),
            latitude: $s->latitude !== null ? (float) $s->latitude : null,
            longitude: $s->longitude !== null ? (float) $s->longitude : null,
            city_name: $s->city?->nama ? (string) $s->city->nama : null,
        ))->all();
    }

    public function deriveSubtypeToken(?string $schoolLevel): ?string
    {
        if (! $schoolLevel) {
            return null;
        }

        return match (strtolower($schoolLevel)) {
            'sd' => 'school_sd',
            'smp' => 'school_smp',
            'sma', 'smk' => 'school_sma',
            default => null,
        };
    }
}
