<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Role;

uses(DatabaseTransactions::class);

function shortLinkOrganizer(): User
{
    $role = Role::firstOrCreate(['name' => 'organizer', 'guard_name' => 'web'], ['panel_access' => 'external']);
    $user = User::factory()->create(['kyc_status' => 'verified', 'is_active' => true]);
    $user->assignRole($role);

    return $user;
}

test('an organizer can create share and revoke a short URL', function (): void {
    $owner = shortLinkOrganizer();
    $destination = 'https://example.com/daftar?sumber=event#jadwal';
    $index = '/panel/short-links';

    $this->actingAs($owner)->get('/panel/organizer/events')->assertOk()
        ->assertSee('href="'.url($index).'"', false)->assertSee('Short URL');
    $this->get($index)->assertOk()->assertSee('Belum ada link pendek.');
    $this->from($index)->post($index, ['destination' => $destination])->assertRedirect($index);

    $page = $this->get($index)->assertOk()->assertSee($destination)->assertSee('Salin');
    expect(preg_match('~(/s/[a-f0-9]{16})</span>~', $page->getContent(), $match))->toBe(1);
    $shortPath = $match[1];

    $this->actingAs(shortLinkOrganizer())->get($index)->assertOk()->assertDontSee($destination);
    $this->delete($index.'/'.basename($shortPath))->assertNotFound();

    auth()->forgetGuards();
    $this->get($shortPath.'?destination=https://example.org')->assertRedirect($destination)
        ->assertHeader('Referrer-Policy', 'no-referrer');

    $this->actingAs($owner)->delete($index.'/'.basename($shortPath))->assertRedirect($index);
    $this->get($shortPath)->assertNotFound();
});

test('short URL creation requires organizer access and a valid HTTP destination', function (): void {
    $index = '/panel/short-links';
    $this->get($index)->assertRedirect(route('panel.login'));

    $role = Role::firstOrCreate(['name' => 'member', 'guard_name' => 'web'], ['panel_access' => 'external']);
    $member = User::factory()->create();
    $member->assignRole($role);
    $this->actingAs($member)->get($index)->assertForbidden();
    $this->post($index, ['destination' => 'https://example.com'])->assertForbidden();

    $this->actingAs(shortLinkOrganizer());
    foreach (['javascript:alert(1)', '//example.com', 'https://user:pass@example.com', ['https://example.com']] as $invalid) {
        $this->from($index)->post($index, ['destination' => $invalid])
            ->assertRedirect($index)->assertSessionHasErrors('destination');
    }
    $this->get($index)->assertOk()->assertSee('Belum ada link pendek.');
});

test('organizers can choose a short URL alias that stays reserved after revocation', function (): void {
    $index = '/panel/short-links';
    $alias = 'daftar-turnamen';
    $destination = 'https://example.com/register';
    $owner = shortLinkOrganizer();
    $payload = ['destination' => $destination, 'alias' => $alias];

    $this->actingAs($owner)->get($index)->assertOk()->assertSee('name="alias"', false);
    $this->from($index)->post($index, $payload)->assertRedirect($index)->assertSessionHasNoErrors();
    $this->get($index)->assertOk()->assertSee('/s/'.$alias);
    $this->get('/s/'.$alias)->assertRedirect($destination);

    $other = shortLinkOrganizer();
    $this->actingAs($other)->from($index)->post($index, $payload)
        ->assertRedirect($index)->assertSessionHasErrors('alias');
    $this->delete($index.'/'.$alias)->assertNotFound();

    $this->actingAs($owner)->delete($index.'/'.$alias)->assertRedirect($index);
    $this->get($index)->assertOk()->assertDontSee('/s/'.$alias);
    $this->get('/s/'.$alias)->assertNotFound();
    $this->actingAs($other)->from($index)->post($index, $payload)
        ->assertRedirect($index)->assertSessionHasErrors('alias');
    $this->get('/s/'.$alias)->assertNotFound();
});

test('a custom alias rejects unsupported characters and accepts a blank value for automatic codes', function (): void {
    $index = '/panel/short-links';
    $destination = 'https://example.com';
    $this->actingAs(shortLinkOrganizer());

    foreach (['ab', 'a'.str_repeat('b', 16), 'Daftar-A', '-abc', 'abc-', 'abc/def', 'abc_def', ['daftar']] as $alias) {
        $this->from($index)->post($index, compact('alias', 'destination'))
            ->assertRedirect($index)->assertSessionHasErrors('alias');
    }
    $this->get($index)->assertOk()->assertSee('Belum ada link pendek.');
    $this->from($index)->post($index, ['destination' => $destination, 'alias' => ''])
        ->assertRedirect($index)->assertSessionHasNoErrors();
    $this->get($index)->assertOk()->assertSee('/s/');
});
