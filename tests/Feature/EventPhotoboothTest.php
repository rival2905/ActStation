<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Event\Models\Event;
use App\Modules\Event\Services\PhotoboothStudio;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

uses(DatabaseTransactions::class);

test('an existing booth without the Studio columns still accepts visitors with safe defaults', function (): void {
    $legacy = (new Event)->newFromBuilder(['status' => 'published', 'photobooth_enabled' => 1]);
    $design = app(PhotoboothStudio::class)->design($legacy);
    expect($legacy->photoboothIsOpen())->toBeTrue()
        ->and($design['template'])->toBe('magazine-cover')
        ->and($design['templates'])->toBe([])
        ->and($design['logo'])->toBeNull()
        ->and($design['preview'])->toBeFalse();
});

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

test('studio branding stays owner scoped and public access observes the Jakarta schedule', function (): void {
    Storage::fake('public');
    $owner = photoboothOrganizer();
    $event = Event::factory()->for($owner, 'user')->create(['status' => 'published']);
    $base = '/panel/photobooth/'.$event->id;
    $public = '/events/'.$event->slug.'/photobooth';
    $settings = [
        'template' => 'player-rookie', 'templates' => ['magazine-cover', 'player-rookie'],
        'caption' => 'Studio lokal', 'hashtag' => '#EventKita', 'placement' => 'top-left',
        'start' => '2027-02-11T08:00', 'end' => '2027-02-11T09:00',
        'color' => '#cdc911', 'count_views' => '1', 'official' => true,
    ];

    $this->get($base.'/preview')->assertRedirect(route('panel.login'));
    $this->actingAs(photoboothOrganizer())->get($base.'/settings')->assertNotFound();
    $this->get($base.'/preview')->assertNotFound();
    $this->put($base.'/settings', $settings)->assertNotFound();
    $this->actingAs($owner)->get($base.'/settings')->assertOk()->assertSee('Magazine Cover');
    $this->put($base.'/settings', $settings + [
        'logo' => UploadedFile::fake()->image('event.png', 80, 80),
        'background' => UploadedFile::fake()->image('back.jpg', 100, 100),
        'sponsor' => UploadedFile::fake()->image('sponsor.png', 50, 50),
    ])->assertSessionHasNoErrors()->assertRedirect($base.'/settings');
    $stored = $event->fresh()->photobooth_studio;
    Storage::disk('public')->assertExists([$stored['logo'], $stored['background'], $stored['sponsor']]);
    expect($stored)->not->toHaveKey('official');
    $this->get($base.'/preview')->assertOk()->assertViewHas('studio', fn ($s) => $s['preview'] === true
        && $s['logo'] === '/storage/'.$stored['logo'] && $s['templates'] === $settings['templates']);
    $this->get($public)->assertNotFound();
    $this->put($base)->assertRedirect();
    $this->travelTo(now('Asia/Jakarta')->setDate(2027, 2, 11)->setTime(7, 59));
    $this->get($public)->assertNotFound();
    $this->get(route('events.show', $event->slug))->assertDontSee(url($public));
    $this->travel(1)->minute();
    $this->get($public)->assertOk()->assertViewHas('studio', fn ($s) => ! $s['preview'] && $s['template'] === 'player-rookie'
        && $s['hashtag'] === '#EventKita' && ! isset($s['count_views']));
    $this->get(route('events.show', $event->slug))->assertSee(url($public));
    $this->travel(1)->hour();
    $this->get($public)->assertNotFound();
    $this->get($base.'/preview')->assertOk();
    expect($event->fresh()->photobooth_opens)->toBe(1);
    $this->put($base.'/settings', [
        'template' => 'magazine-cover', 'placement' => 'bottom-right', 'remove_logo' => '1',
    ])->assertSessionHasNoErrors();
    $this->get($public)->assertOk()->assertViewHas('studio', fn ($s) => $s['logo'] === null
        && $s['sponsor'] !== null && $s['templates'] === []);
    expect($event->fresh()->photobooth_opens)->toBe(1);
});

test('studio rejects unknown designs, external assets, invalid schedules and forged logos', function (): void {
    $owner = photoboothOrganizer();
    $event = Event::factory()->for($owner, 'user')->create(['status' => 'published']);
    $base = '/panel/photobooth/'.$event->id;
    $this->actingAs($owner)->put($base.'/settings', [
        'template' => 'unknown-design', 'templates' => ['magazine-cover'],
        'logo' => UploadedFile::fake()->createWithContent('fake.png', '<svg />'),
        'sponsor' => 'https://invalid.test/logo.png', 'color' => 'invalid', 'placement' => 'footer',
        'start' => '2027-02-11T08:00', 'end' => '2027-02-10T08:00',
    ])->assertSessionHasErrors(['template', 'templates', 'logo', 'sponsor', 'color', 'placement', 'end']);
    expect($event->fresh()->photobooth_studio)->toBeNull();
    $owner->update(['is_active' => false]);
    $this->get($base.'/settings')->assertForbidden();
    $this->get($base.'/preview')->assertForbidden();
    $this->put($base.'/settings')->assertForbidden();
});
