<?php

declare(strict_types=1);

use App\Models\ActivityLog;
use App\Models\User;
use App\Modules\Continent\Services\ContinentAudience;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

uses(DatabaseTransactions::class);

it('shows only configured public targets and separates settings, stale totals and manual decisions', function (): void {
    agentOfficeFixtureGuard();
    Http::preventStrayRequests();
    DB::table('continent_audiences')->delete();
    $ref = 'actstationcontinent-youtube';
    $service = app(ContinentAudience::class);
    $service->store(['account_ref' => $ref, 'count' => 222, 'observed_at' => now('UTC')->format('Y-m-d\TH:i:s\Z')]);
    $url = '/admin/continent/audience';
    $payload = ['account_ref' => $ref, 'mode' => 'auto', 'target' => 200, 'manual_unlocked' => '0', 'revision' => $service->summary()[$ref]['revision']];
    $this->get('/continent')->assertOk()->assertDontSee('Target subscriber dan follower');
    $this->put($url, $payload)->assertRedirect();
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    $role = Role::create(['name' => 'audience-fixture-'.bin2hex(random_bytes(6)), 'guard_name' => 'web', 'panel_access' => 'internal']);
    $admin = User::factory()->create();
    $admin->assignRole($role);
    $this->actingAs($admin)->put($url, $payload)->assertForbidden();
    $role->givePermissionTo(Permission::findOrCreate('setting.update', 'web'));
    $admin->unsetRelation('roles');
    $this->get('/admin/continent')->assertOk()->assertSee('Target subscriber dan follower')->assertSee('222');
    $this->put($url, array_replace($payload, ['target' => null]))->assertSessionHasErrors('target');
    $this->put($url, $payload)->assertRedirect('/admin/continent#audience');
    $this->put($url, $payload)->assertStatus(409);
    $this->get('/continent')->assertOk()->assertSee('222 / 200')->assertSee('Target terbuka')->assertDontSee('SirCuan · YouTube');
    $this->travel(91)->minutes();
    $this->get('/continent')->assertOk()->assertSee('222 / 200')->assertSee('Perlu pembaruan')->assertSee('Target terkunci');
    $payload['revision'] = $service->summary()[$ref]['revision'];
    $this->put($url, array_replace($payload, ['mode' => 'manual', 'manual_unlocked' => '1']))->assertRedirect();
    $this->get('/continent')->assertOk()->assertSee('Target terbuka');
    $payload['revision'] = $service->summary()[$ref]['revision'];
    $this->put($url, array_replace($payload, ['mode' => 'off', 'manual_unlocked' => '1']))->assertRedirect();
    $this->get('/continent')->assertOk()->assertDontSee('Target subscriber dan follower');
    expect(ActivityLog::query()->where('user_id', $admin->id)->where('event', 'audience_settings')->count())->toBe(3)
        ->and($service->summary()[$ref]['count'])->toBe(222);
    Http::assertNothingSent();
});
