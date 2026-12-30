<?php

declare(strict_types=1);

namespace App\Modules\Wedding\Services;

use App\Models\User;
use App\Modules\Wedding\Models\Wedding;
use App\Modules\Wedding\Models\WeddingItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WeddingAccess
{
    public function member(Wedding $w, User $user): object
    {
        abort_unless($user->is_active, 403);
        if ($user->id === $w->owner_id) {
            return (object) ['role' => 'owner', 'scope' => null];
        }
        $m = DB::table('wedding_members')->where('wedding_id', $w->id)->where('user_id', $user->id)->whereNotNull('accepted_at')->first();
        abort_unless($m && (! $w->archived_at || $m->role === 'partner'), 403);

        return $m;
    }

    public function couple(object $m): bool
    {
        return in_array($m->role, ['owner', 'partner'], true);
    }

    public function kinds(object $m, Wedding $w): array
    {
        return match ($m->role) {
            'owner','partner' => array_keys(WeddingFields::items()),
            'wo' => ['task', 'event', 'run', 'song', 'board'],
            'family' => ['task', 'guest'],
            'vendor' => ['run', 'task'],
            'gate' => $w->status === 'live' ? ['guest'] : [],
            default => []
        };
    }

    public function visible(object $m, Wedding $w, WeddingItem $i, User $user): bool
    {
        if (! in_array($i->kind, $this->kinds($m, $w), true)) {
            return false;
        }
        if ($i->kind === 'document' && $i->attachment && $i->creator_id !== $user->id && ! ($i->data['shared'] ?? false)) {
            return false;
        }

        return match ($m->role) {
            'gate' => ($i->data['session'] ?? null) === $m->scope,
            'family','vendor' => ($i->data[$i->kind === 'guest' ? 'group' : 'pic'] ?? null) === $m->scope,
            default => true
        };
    }

    public function allowWrite(object $m, string $kind, array $data, Wedding $w): void
    {
        abort_unless(in_array($kind, $this->kinds($m, $w), true) && ! in_array($m->role, ['vendor', 'gate'], true), 403);
        if ($m->role === 'family') {
            abort_unless(($data[$kind === 'guest' ? 'group' : 'pic'] ?? null) === $m->scope, 403);
        }
    }

    public static function check(bool $ok, string $msg): void
    {
        if (! $ok) {
            throw ValidationException::withMessages(['wedding' => $msg]);
        }
    }

    public static function log(string $action, ?string $wedding = null, ?string $reason = null): void
    {
        DB::table('wedding_logs')->insert(['action' => $action, 'wedding_id' => $wedding, 'actor_id' => auth()->id(), 'reason' => $reason, 'created_at' => now()]);
    }
}
