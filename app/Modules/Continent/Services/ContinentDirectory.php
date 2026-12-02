<?php

declare(strict_types=1);

namespace App\Modules\Continent\Services;

use App\Models\ActivityLog;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class ContinentDirectory
{
    private const GROUP = 'continent';

    private const KEY = 'citizen_directory';

    public function read(bool $admin = false): array
    {
        try {
            $raw = (string) $this->row()->value('value');
        } catch (QueryException $e) {
            if ($admin) {
                throw $e;
            }

            return ['published' => false, 'entries' => []];
        }
        $data = json_decode($raw, true, 8);
        $published = ($data['published'] ?? false) === true;
        $entries = ($admin || $published) ? ($data['entries'] ?? []) : [];
        if (! is_array($entries) || ! array_is_list($entries)) {
            $entries = [];
            $published = false;
        }
        foreach ($entries as $index => $entry) {
            $platform = $entry['platform'] ?? null;
            $username = $entry['username'] ?? null;
            if (! in_array($platform, ['instagram', 'tiktok', 'youtube'], true) || ! is_string($username) || ! preg_match('/\A[A-Za-z0-9._-]{1,60}\z/', $username)) {
                $entries = [];
                $published = false;
                break;
            }
            if (! $admin) {
                $username = substr($username, 0, -3).str_repeat('*', min(3, strlen($username)));
            }
            $entries[$index] = compact('platform', 'username');
        }

        return compact('published', 'entries') + ($admin ? ['revision' => hash('sha256', $raw)] : []);
    }

    public function save(string $revision, bool $published, array $entries, int $actorId): void
    {
        DB::transaction(function () use ($revision, $published, $entries, $actorId): void {
            $now = now();
            $row = $this->row()->lockForUpdate()->first(['id', 'value']);
            if ($row === null) {
                // Unique group/key plus transaction retry serialize the first save too.
                DB::table('settings')->insertOrIgnore(['group' => self::GROUP, 'key' => self::KEY, 'type' => 'json', 'created_at' => $now, 'updated_at' => $now]);
                $row = $this->row()->lockForUpdate()->first(['id', 'value']);
            }
            abort_unless($row !== null && hash_equals(hash('sha256', (string) $row->value), $revision), 409, 'Daftar berubah. Muat ulang pengaturan Jelajah Continent sebelum menyimpan.');

            $value = json_encode(['version' => (string) Str::uuid(), 'published' => $published, 'entries' => $entries], JSON_THROW_ON_ERROR);
            $this->row()->update(['value' => $value, 'updated_at' => $now]);
            ActivityLog::create([
                'user_id' => $actorId,
                'event' => 'continent_directory',
                'auditable_id' => $row->id,
                'new_values' => ['published' => $published, 'count' => count($entries), 'revision' => hash('sha256', $value)],
            ]);
        }, 3);
    }

    private function row(): Builder
    {
        return DB::table('settings')->where('group', self::GROUP)->where('key', self::KEY);
    }
}
