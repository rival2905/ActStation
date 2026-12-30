<?php

declare(strict_types=1);

namespace App\Modules\Wedding\Services;

use App\Modules\Wedding\Models\Wedding;
use App\Modules\Wedding\Models\WeddingItem;
use App\Modules\Wedding\Models\WeddingTemplate;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class WeddingGuests
{
    private function published(string $slug)
    {
        return Wedding::where('slug', $slug)->where('published', true)->whereNull('suspension')->whereNull('archived_at')->whereIn('status', ['planning', 'ready', 'live']);
    }

    private function guest(Wedding $w, string $pass): WeddingItem
    {
        $guest = WeddingItem::whereWeddingId($w->id)->whereKind('guest')->where('pass', $pass)->firstOrFail();
        abort_unless(hash_equals($guest->pass, $pass), 404);

        return $guest;
    }

    private function open(Wedding $w): bool
    {
        return $w->status !== 'live' && (empty($w->details['deadline']) || today($w->details['zone'])->toDateString() <= $w->details['deadline']);
    }

    public function page(string $slug, ?string $pass): array
    {
        $w = $this->published($slug)->firstOrFail();
        $guest = $pass ? $this->guest($w, $pass) : null;
        $profile = Arr::only($w->details, ['cover', 'venue', 'city', 'map', 'story', 'dress', 'greeting', 'zone', 'deadline']);
        $color = WeddingTemplate::whereKind('theme')->where('active', true)->find($w->details['theme'] ?? null)?->data['color'] ?? '#285b50';
        $events = WeddingItem::whereWeddingId($w->id)->whereKind('event')->get()->filter(fn ($i) => ! empty($i->data['public']))->sortBy(fn ($i) => $i->data['date'].$i->data['time']);

        return ['name' => $w->name, 'date' => $w->date, 'open' => $this->open($w), 'events' => $events, 'profile' => $profile, 'guest' => $guest, 'color' => $color];
    }

    public function rsvp(string $slug, string $pass, array $v): void
    {
        DB::transaction(function () use ($slug, $pass, $v) {
            $w = $this->published($slug)->lockForUpdate()->firstOrFail();
            WeddingAccess::check($this->open($w), 'RSVP sudah ditutup.');
            $guest = $this->guest($w, $pass);
            WeddingAccess::check((int) $v['attending'] <= $guest->data['quota'], 'Jumlah melebihi kuota.');
            $guest->update(['data' => array_replace($guest->data, ['attending' => (int) $v['attending'], 'wish' => $v['wish'] ?? null])]);
            $w->increment('revision');
        });
    }

    public function checkin(Wedding $w, object $m, array $v): void
    {
        abort_unless($w->status === 'live' && in_array($m->role, ['gate', 'owner', 'partner'], true), 403);
        $guest = WeddingItem::whereWeddingId($w->id)->whereKind('guest')->where('data->admission', $v['pass'])->firstOrFail();
        abort_unless(hash_equals($guest->data['admission'], $v['pass']), 404);
        $d = $guest->data;
        abort_if($m->role === 'gate' && $d['session'] !== $m->scope, 403);
        $count = (int) $v['count'];
        $take = $v['souvenir'] ?? false;
        WeddingAccess::check($count > 0 || $take, 'Masukkan jumlah hadir.');
        $d['checked'] = ($d['checked'] ?? 0) + $count;
        WeddingAccess::check($d['checked'] > 0 && $d['checked'] <= $d['quota'], 'Kuota tidak tersedia atau tamu belum hadir.');
        if ($take) {
            WeddingAccess::check(empty($d['souvenir']), 'Suvenir sudah diambil.');
            $d['souvenir'] = true;
        }
        $guest->update(['data' => $d]);
    }
}
