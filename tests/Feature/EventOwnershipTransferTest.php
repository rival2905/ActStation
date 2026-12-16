<?php

declare(strict_types=1);

use App\Contracts\EmailDelivery;
use App\Models\User;
use App\Modules\Event\Models\Event;
use App\Modules\Event\Models\EventOwnershipTransfer;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;

uses(DatabaseTransactions::class);

beforeEach(function (): void {
    Http::preventStrayRequests();
    $this->emailSpy = $this->spy(EmailDelivery::class);
    $this->memberRole = Role::firstOrCreate(['name' => 'member', 'guard_name' => 'web'], ['panel_access' => 'external']);
    $this->organizerRole = Role::firstOrCreate(['name' => 'organizer', 'guard_name' => 'web'], ['panel_access' => 'external']);
});

test('owner can initiate two-step transfer and recipient member becomes organizer and owner upon acceptance', function (): void {
    $owner = User::factory()->create(['is_active' => true, 'password' => Hash::make('secret123')]);
    $owner->assignRole($this->organizerRole);

    $recipient = User::factory()->create(['is_active' => true, 'email' => 'penerima.baru@example.test']);
    $recipient->assignRole($this->memberRole);

    $event = Event::factory()->create(['user_id' => $owner->id, 'status' => 'published', 'title' => 'Kejuaraan Basket Uji']);

    // Wrong password rejected
    $this->actingAs($owner)
        ->post(route('panel.organizer.events.ownership-transfer.store', $event), [
            'target_email' => $recipient->email,
            'current_password' => 'wrong-pass',
        ])
        ->assertSessionHasErrors('current_password');

    // Valid initiation
    $manageUrl = route('panel.organizer.events.manage', $event);
    $this->actingAs($owner)
        ->from($manageUrl)
        ->post(route('panel.organizer.events.ownership-transfer.store', $event), [
            'target_email' => $recipient->email,
            'current_password' => 'secret123',
            'note' => 'Serah terima ke ketua panitia baru',
        ])
        ->assertRedirect($manageUrl)
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success');

    $transfer = EventOwnershipTransfer::where('event_id', $event->id)->firstOrFail();
    expect($transfer->status)->toBe(EventOwnershipTransfer::STATUS_PENDING)
        ->and($transfer->from_user_id)->toBe($owner->id)
        ->and($transfer->to_user_id)->toBe($recipient->id)
        ->and($transfer->note)->toBe('Serah terima ke ketua panitia baru')
        ->and($event->fresh()->user_id)->toBe($owner->id);

    // Duplicate pending transfer rejected
    $otherUser = User::factory()->create(['is_active' => true]);
    $this->actingAs($owner)
        ->post(route('panel.organizer.events.ownership-transfer.store', $event), [
            'target_email' => $otherUser->email,
            'current_password' => 'secret123',
        ])
        ->assertSessionHasErrors('target_email');

    // Recipient sees review page and accepts
    $this->actingAs($recipient)
        ->get(route('panel.event-ownership-transfers.show', $transfer->token))
        ->assertOk()
        ->assertSee('Kejuaraan Basket Uji')
        ->assertSee('Serah terima ke ketua panitia baru')
        ->assertSee('Terima Kepemilikan Event');

    $this->actingAs($recipient)
        ->post(route('panel.event-ownership-transfers.accept', $transfer->token))
        ->assertRedirect(route('panel.organizer.events.manage', $event))
        ->assertSessionHasNoErrors();

    expect($event->fresh()->user_id)->toBe($recipient->id)
        ->and($recipient->fresh()->hasRole('organizer'))->toBeTrue()
        ->and($transfer->fresh()->status)->toBe(EventOwnershipTransfer::STATUS_ACCEPTED)
        ->and($transfer->fresh()->decided_at)->not->toBeNull();

    // New owner sees transfer history in workspace overview
    $this->actingAs($recipient)
        ->get(route('panel.organizer.events.manage', $event))
        ->assertOk()
        ->assertSee('Riwayat Penyerahan Kepemilikan')
        ->assertSee($owner->name)
        ->assertSee($recipient->name)
        ->assertSee('Diterima');

    // Old owner can no longer access organizer workspace
    $this->actingAs($owner)
        ->get(route('panel.organizer.events.manage', $event))
        ->assertForbidden();
});

test('owner can cancel pending transfer and recipient can reject pending transfer', function (): void {
    $owner = User::factory()->create(['is_active' => true, 'password' => Hash::make('secret123')]);
    $owner->assignRole($this->organizerRole);
    $recipient = User::factory()->create(['is_active' => true]);
    $recipient->assignRole($this->memberRole);
    $event = Event::factory()->create(['user_id' => $owner->id, 'status' => 'published']);

    // Create and cancel
    $this->actingAs($owner)
        ->post(route('panel.organizer.events.ownership-transfer.store', $event), [
            'target_email' => $recipient->email,
            'current_password' => 'secret123',
        ])
        ->assertSessionHasNoErrors();

    $first = EventOwnershipTransfer::where('event_id', $event->id)->firstOrFail();
    $this->actingAs($owner)
        ->delete(route('panel.organizer.events.ownership-transfer.cancel', [$event, $first]))
        ->assertSessionHasNoErrors();

    expect($first->fresh()->status)->toBe(EventOwnershipTransfer::STATUS_CANCELLED)
        ->and($event->fresh()->user_id)->toBe($owner->id);

    // Create again and recipient rejects
    $this->actingAs($owner)
        ->post(route('panel.organizer.events.ownership-transfer.store', $event), [
            'target_email' => $recipient->email,
            'current_password' => 'secret123',
        ])
        ->assertSessionHasNoErrors();

    $second = EventOwnershipTransfer::where('event_id', $event->id)->latest('id')->firstOrFail();
    $this->actingAs($recipient)
        ->post(route('panel.event-ownership-transfers.reject', $second->token))
        ->assertRedirect(route('panel.event-ownership-transfers.show', $second->token))
        ->assertSessionHasNoErrors();

    expect($second->fresh()->status)->toBe(EventOwnershipTransfer::STATUS_REJECTED)
        ->and($event->fresh()->user_id)->toBe($owner->id);
});

test('strangers cannot initiate, view, accept, reject, or cancel transfers and expired transfers are blocked', function (): void {
    $owner = User::factory()->create(['is_active' => true, 'password' => Hash::make('secret123')]);
    $owner->assignRole($this->organizerRole);
    $recipient = User::factory()->create(['is_active' => true]);
    $recipient->assignRole($this->memberRole);
    $stranger = User::factory()->create(['is_active' => true, 'password' => Hash::make('secret123')]);
    $stranger->assignRole($this->memberRole);
    $event = Event::factory()->create(['user_id' => $owner->id, 'status' => 'published']);

    // Stranger cannot initiate
    $this->actingAs($stranger)
        ->post(route('panel.organizer.events.ownership-transfer.store', $event), [
            'target_email' => $recipient->email,
            'current_password' => 'secret123',
        ])
        ->assertForbidden();

    $this->actingAs($owner)
        ->post(route('panel.organizer.events.ownership-transfer.store', $event), [
            'target_email' => $recipient->email,
            'current_password' => 'secret123',
        ])
        ->assertSessionHasNoErrors();

    $transfer = EventOwnershipTransfer::where('event_id', $event->id)->firstOrFail();

    // Stranger cannot view, accept, reject, or cancel
    $this->actingAs($stranger)->get(route('panel.event-ownership-transfers.show', $transfer->token))->assertForbidden();
    $this->actingAs($stranger)->post(route('panel.event-ownership-transfers.accept', $transfer->token))->assertForbidden();
    $this->actingAs($stranger)->post(route('panel.event-ownership-transfers.reject', $transfer->token))->assertForbidden();
    $this->actingAs($stranger)->delete(route('panel.organizer.events.ownership-transfer.cancel', [$event, $transfer]))->assertForbidden();

    // Expired transfer cannot be accepted
    $transfer->update(['expires_at' => now()->subMinute()]);
    $this->actingAs($recipient)
        ->post(route('panel.event-ownership-transfers.accept', $transfer->token))
        ->assertSessionHasErrors('transfer');

    expect($transfer->fresh()->status)->toBe(EventOwnershipTransfer::STATUS_EXPIRED)
        ->and($event->fresh()->user_id)->toBe($owner->id);
});
