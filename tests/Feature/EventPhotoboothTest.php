<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Event\Models\Event;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Role;

uses(DatabaseTransactions::class);

function photoboothOrganizer(): User
{
    $role = Role::firstOrCreate(['name' => 'organizer', 'guard_name' => 'web'], ['panel_access' => 'external']);
    $user = User::factory()->create(['is_active' => true]);
    $user->assignRole($role);

    return $user;
}

test('photobooth is independent of scoreboard and lists only the organizers public events', function (): void {
    $owner = photoboothOrganizer();
    $mine = Event::factory()->for($owner, 'user')->create(['status' => 'published']);
    $draft = Event::factory()->for($owner, 'user')->create();
    $other = Event::factory()->create(['status' => 'published']);

    $this->get('/panel/photobooth')->assertRedirect(route('panel.login'));
    $this->actingAs($owner)->get('/panel/organizer/events')->assertOk()
        ->assertSee('href="'.url('/panel/photobooth').'"', false);
    $this->get('/panel/photobooth')->assertOk()->assertSee($mine->title)
        ->assertDontSee($draft->title)->assertDontSee($other->title)
        ->assertSee('Coba tanpa event')->assertDontSee('/events/'.$mine->slug.'/photobooth');
    $this->get('/panel/photobooth/demo')->assertOk()
        ->assertSee('event-photobooth-frames.js')->assertSee('event-photobooth-export.js')->assertSee('event-photobooth.js')
        ->assertSee('id="frame-grid"', false)->assertSee('id="capture-all"', false)
        ->assertSee('id="download-video"', false)->assertSee('id="combine-dialog"', false)
        ->assertSee('id="camera-consent" aria-describedby="privacy-note" checked', false)
        ->assertSee('Kamera menyala setelah tombol Nyalakan kamera ditekan.')
        ->assertHeader('Permissions-Policy', 'camera=(self), microphone=()');
});

test('only the active owner can enable a public booth and revoke its guest URL', function (): void {
    $owner = photoboothOrganizer();
    $event = Event::factory()->for($owner, 'user')->create(['status' => 'published']);
    $draft = Event::factory()->for($owner, 'user')->create();
    $public = '/events/'.$event->slug.'/photobooth';
    $manage = '/panel/photobooth/'.$event->id;
    $eventPage = route('events.show', $event->slug);

    $this->get($public)->assertNotFound();
    $this->get($eventPage)->assertOk()->assertDontSee(url($public));
    $this->actingAs(photoboothOrganizer())->put($manage)->assertNotFound();
    $this->actingAs($owner)->put('/panel/photobooth/'.$draft->id)->assertNotFound();
    $this->put($manage)->assertRedirect('/panel/photobooth');
    expect($event->fresh()->photobooth_enabled)->toBeTrue();
    $this->get('/panel/photobooth')->assertOk()->assertSee(url($public))->assertSee('Unduh QR');

    auth()->forgetGuards();
    $this->get($public)->assertOk()->assertSee($event->title)->assertSee(route('events.results', $event->slug))
        ->assertDontSee('id="camera-consent" aria-describedby="privacy-note" checked', false)
        ->assertSee('Saya setuju menyalakan kamera untuk mengambil foto.')
        ->assertHeader('Permissions-Policy', 'camera=(self), microphone=()');
    $this->get($eventPage)->assertOk()->assertSee(url($public));
    $event->update(['status' => 'cancelled']);
    $this->get($public)->assertNotFound();
    $event->update(['status' => 'completed']);
    $this->get($public)->assertOk();

    $this->actingAs(photoboothOrganizer())->delete($manage)->assertNotFound();
    $owner->update(['is_active' => false]);
    $this->actingAs($owner)->delete($manage)->assertForbidden();
    $owner->update(['is_active' => true]);
    $this->delete($manage)->assertRedirect('/panel/photobooth');
    expect($event->fresh()->photobooth_enabled)->toBeFalse();
    $this->get($public)->assertNotFound();
    $this->get($eventPage)->assertOk()->assertDontSee(url($public));
});
