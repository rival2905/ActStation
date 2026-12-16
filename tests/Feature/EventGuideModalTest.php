<?php

declare(strict_types=1);

use App\Modules\Event\Models\Event;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;

uses(DatabaseTransactions::class);

test('event registration guide modal auto-opens only on first visit per IP', function (): void {
    $event = Event::factory()->create(['status' => 'published', 'registration_open' => true]);

    $ipA = '203.0.113.10';
    $ipB = '203.0.113.11';
    Cache::forget('event_guide_seen_ip:'.hash('sha256', $ipA));
    Cache::forget('event_guide_seen_ip:'.hash('sha256', $ipB));

    $url = route('events.show', $event->slug);

    // Kunjungan pertama IP A -> auto-open = 1
    $this->withServerVariables(['REMOTE_ADDR' => $ipA])
        ->get($url)
        ->assertOk()
        ->assertSee('id="eventRegistrationGuideModal"', false)
        ->assertSee('data-auto-open="1"', false);

    // Kunjungan kedua IP A -> auto-open = 0
    $this->withServerVariables(['REMOTE_ADDR' => $ipA])
        ->get($url)
        ->assertOk()
        ->assertSee('data-auto-open="0"', false);

    // Kunjungan pertama IP B -> auto-open = 1
    $this->withServerVariables(['REMOTE_ADDR' => $ipB])
        ->get($url)
        ->assertOk()
        ->assertSee('data-auto-open="1"', false);
});
