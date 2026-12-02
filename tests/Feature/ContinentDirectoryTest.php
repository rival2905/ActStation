<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Continent\Services\ContinentRecap;
use App\Modules\Settings\Services\SettingService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

uses(DatabaseTransactions::class);

function continentDirectoryValue(): ?string
{
    return DB::table('settings')->where('group', 'continent')->where('key', 'citizen_directory')->value('value');
}

function continentDirectoryPayload(array $replace = []): array
{
    return array_replace([
        'published' => '1',
        'handles' => 'youtube:@fixture.name',
        'confirm_publication' => '1',
        'revision' => hash('sha256', continentDirectoryValue() ?? ''),
    ], $replace);
}

beforeEach(function (): void {
    if (getenv('AGENT_OFFICE_FIXTURE_TESTS') !== '1') {
        throw new RuntimeException('continent_directory_fixture_tests_required');
    }
    agentOfficeFixtureGuard();
    Http::preventStrayRequests();
    DB::table('settings')->where('group', 'continent')->where('key', 'citizen_directory')->delete();
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    Permission::findOrCreate('setting.update', 'web');
    $role = Role::create([
        'name' => 'continent-directory-fixture-'.bin2hex(random_bytes(6)),
        'guard_name' => 'web',
        'panel_access' => 'internal',
    ]);
    $this->directoryAdmin = User::factory()->create(['is_active' => true]);
    $this->directoryAdmin->assignRole($role);
    $this->directoryAdmin->givePermissionTo('setting.update');
    $this->directoryStaff = User::factory()->create(['is_active' => true]);
    $this->directoryStaff->assignRole($role);
});

afterEach(function (): void {
    app(PermissionRegistrar::class)->forgetCachedPermissions();
});

test('continent directory requires login for both admin reads and writes', function (): void {
    $this->get('/admin/continent')->assertRedirect('/admin/login');
    $this->put('/admin/continent', continentDirectoryPayload())->assertRedirect('/admin/login');
    $this->getJson('/admin/continent')->assertUnauthorized();
    $this->putJson('/admin/continent', continentDirectoryPayload())->assertUnauthorized();

    expect(continentDirectoryValue())->toBeNull();
});

test('continent directory denies internal users without setting update permission', function (): void {
    $this->actingAs($this->directoryStaff)->get('/admin/continent')->assertForbidden();
    $this->putJson('/admin/continent', continentDirectoryPayload())->assertForbidden();

    expect(continentDirectoryValue())->toBeNull();
});

test('continent directory denies external users even with setting update permission', function (): void {
    $role = Role::create([
        'name' => 'continent-directory-external-'.bin2hex(random_bytes(6)),
        'guard_name' => 'web',
        'panel_access' => 'external',
    ]);
    $user = User::factory()->create(['is_active' => true]);
    $user->assignRole($role);
    $user->givePermissionTo('setting.update');

    $this->actingAs($user)->get('/admin/continent')->assertForbidden();
    $this->putJson('/admin/continent', continentDirectoryPayload())->assertForbidden();
    expect(continentDirectoryValue())->toBeNull();
});

test('continent directory starts disabled and accepts an unpublished draft without confirmation', function (): void {
    $initialRevision = hash('sha256', '');
    $this->actingAs($this->directoryAdmin)->get('/admin/continent')->assertOk()
        ->assertSeeInOrder(['>ActStation Continent</div>', '>Jelajah Continent</span>'], escape: false)
        ->assertDontSee('>Monitoring Balas Komentar</span>', escape: false)
        ->assertViewHas('directory', fn (array $directory): bool => $directory['published'] === false && $directory['entries'] === [])
        ->assertSee($initialRevision);

    $payload = continentDirectoryPayload(['published' => '0', 'handles' => 'youtube:@fixture.private']);
    unset($payload['confirm_publication']);
    $this->put('/admin/continent', $payload)->assertRedirect('/admin/continent')->assertSessionHasNoErrors();
    expect(continentDirectoryValue())->not->toBeNull()->toContain('fixture.private');

    $this->get('/admin/continent')->assertOk()->assertSee('fixture.private')
        ->assertViewHas('directory', fn (array $directory): bool => $directory['published'] === false);
    $this->get('/continent')->assertOk()->assertDontSee('fixture.private');
    $this->getJson('/api/v1/continent/recap')->assertOk()->assertDontSee('fixture.private')
        ->assertJsonMissingPath('data.entries')->assertJsonMissingPath('data.directory');
});

test('continent directory shows the Office import only to authorized admin without publishing it', function (): void {
    DB::table('continent_recaps')->where('id', 1)->update(['observed_at' => null]);
    $snapshot = ['observed_at' => gmdate('Y-m-d\TH:i:s\Z'), 'total' => 1,
        'by_platform' => ['instagram' => 0, 'tiktok' => 0, 'youtube' => 1, 'other' => 0],
        'usernames' => [['platform' => 'youtube', 'username' => 'fixture.private-import', 'building_name' => 'Rumah Élan', 'admission_comment' => "Mohon rumah <b>uji</b>\nTerima kasih"]]];
    app(ContinentRecap::class)->store($snapshot);

    $this->actingAs($this->directoryStaff)->get('/admin/continent')->assertForbidden()->assertDontSee('fixture.private-import');
    $this->actingAs($this->directoryAdmin)->get('/admin/continent')->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertSee('<table', escape: false)->assertSee('Cari username atau bangunan')->assertSee('Semua platform')
        ->assertViewHas('importedUsernames', $snapshot['usernames'])->assertSee('@fixture.private-import')->assertSee('Rumah Élan')
        ->assertSee('Mohon rumah <b>uji</b>')->assertDontSee('<b>uji</b>', escape: false);
    $this->get('/continent')->assertOk()->assertDontSee('fixture.private-import')->assertDontSee('Rumah Élan')->assertDontSee('Mohon rumah');
    $this->getJson('/api/v1/continent/recap')->assertOk()->assertDontSee('fixture.private-import')->assertDontSee('Mohon rumah')->assertJsonMissingPath('data.usernames');
    expect(continentDirectoryValue())->toBeNull();
});

test('continent directory publishes and withdraws with persisted revision readback', function (): void {
    $this->actingAs($this->directoryAdmin)->put('/admin/continent', continentDirectoryPayload())
        ->assertRedirect('/admin/continent')->assertSessionHasNoErrors();
    $saved = continentDirectoryValue();
    expect($saved)->not->toBeNull()->toContain('fixture.name');
    $revision = hash('sha256', $saved);
    expect($revision)->not->toBe(hash('sha256', ''));
    expect(app(SettingService::class)->get('citizen_directory'))->toBeNull();
    $audit = DB::table('activity_logs')->where('event', 'continent_directory')->where('user_id', $this->directoryAdmin->id)->value('new_values');
    expect(json_decode($audit, true, flags: JSON_THROW_ON_ERROR))->toMatchArray(['published' => true, 'count' => 1, 'revision' => $revision])
        ->and($audit)->not->toContain('fixture.name');

    $this->get('/admin/continent')->assertOk()->assertSee($revision)->assertSee('fixture.name')
        ->assertViewHas('directory', fn (array $directory): bool => $directory['published'] === true);
    $this->get('/continent')->assertOk()->assertSee('@fixture.n***')->assertDontSee('fixture.name');
    $this->getJson('/api/v1/continent/recap')->assertOk()->assertDontSee('fixture.name')
        ->assertJsonMissingPath('data.entries')->assertJsonMissingPath('data.directory');

    $this->put('/admin/continent', [
        'published' => '0',
        'handles' => 'youtube:@fixture.name',
        'revision' => $revision,
    ])->assertRedirect('/admin/continent')->assertSessionHasNoErrors();
    expect(continentDirectoryValue())->not->toBe($saved)->toContain('fixture.name');
    $this->get('/admin/continent')->assertOk()->assertSee(hash('sha256', continentDirectoryValue()))
        ->assertViewHas('directory', fn (array $directory): bool => $directory['published'] === false);
    $this->get('/continent')->assertOk()->assertDontSee('fixture.name');
    $this->getJson('/api/v1/continent/recap')->assertOk()->assertDontSee('fixture.name');
});

test('continent directory masks the entire short handle for guests but not for admins', function (): void {
    $this->actingAs($this->directoryAdmin)->put('/admin/continent', continentDirectoryPayload(['handles' => 'instagram:@q7']))->assertRedirect('/admin/continent');
    $this->get('/admin/continent')->assertOk()->assertSee('instagram:@q7');
    $this->app['auth']->forgetGuards();
    $this->assertGuest();
    $this->get('/continent')->assertOk()->assertSee('@**')->assertDontSee('@q7');
});

test('continent directory fails closed with damaged stored entries', function (): void {
    DB::table('settings')->insert(['group' => 'continent', 'key' => 'citizen_directory', 'type' => 'json', 'value' => json_encode([
        'published' => true,
        'entries' => [['platform' => 'youtube', 'username' => 'fixture.should-not-appear'], 'invalid-row'],
    ], JSON_THROW_ON_ERROR)]);

    $this->get('/continent')->assertOk()->assertSee('Daftar username belum dipublikasikan.')->assertDontSee('fixture.should-not-appear');
});

test('continent directory rejects stale revisions without overwriting current publication', function (): void {
    $stalePayload = continentDirectoryPayload(['handles' => 'youtube:@fixture.stale']);
    $this->actingAs($this->directoryAdmin)->put('/admin/continent', continentDirectoryPayload())
        ->assertRedirect('/admin/continent')->assertSessionHasNoErrors();
    $saved = continentDirectoryValue();

    $this->putJson('/admin/continent', $stalePayload)->assertConflict();
    $this->put('/admin/continent', $stalePayload)->assertConflict();
    expect(continentDirectoryValue())->toBe($saved);
    $this->get('/continent')->assertOk()->assertSee('@fixture.n***')->assertDontSee('fixture.s***');
});

test('continent directory requires fresh confirmation and ignores forged prior permission', function (): void {
    $this->actingAs($this->directoryAdmin)->put('/admin/continent', continentDirectoryPayload())
        ->assertRedirect('/admin/continent')->assertSessionHasNoErrors();
    $saved = continentDirectoryValue();
    $payload = continentDirectoryPayload(['handles' => 'youtube:@fixture.forged']);
    unset($payload['confirm_publication']);

    $this->putJson('/admin/continent', $payload)->assertUnprocessable()->assertJsonValidationErrors('confirm_publication');
    $this->putJson('/admin/continent', $payload + ['prior_permission' => '1'])
        ->assertUnprocessable()->assertJsonValidationErrors('confirm_publication');
    $this->putJson('/admin/continent', $payload + ['confirm_publication' => '0'])
        ->assertUnprocessable()->assertJsonValidationErrors('confirm_publication');
    expect(continentDirectoryValue())->toBe($saved);
    $this->get('/continent')->assertOk()->assertSee('@fixture.n***')->assertDontSee('fixture.for***');
});

test('continent directory rejects invalid input and duplicates without changing saved draft', function (array $replace, string $field): void {
    $this->actingAs($this->directoryAdmin)->put('/admin/continent', continentDirectoryPayload([
        'published' => '0', 'handles' => 'youtube:@fixture.private',
    ]))->assertRedirect('/admin/continent')->assertSessionHasNoErrors();
    $saved = continentDirectoryValue();

    $this->putJson('/admin/continent', continentDirectoryPayload($replace))
        ->assertUnprocessable()->assertJsonValidationErrors($field);
    expect(continentDirectoryValue())->toBe($saved);
    $this->get('/continent')->assertOk()->assertDontSee('fixture.private')->assertDontSee('fixture.invalid');
})->with([
    'invalid publication flag' => [['published' => 'yes'], 'published'],
    'array publication flag' => [['published' => ['1']], 'published'],
    'array handles' => [['handles' => ['youtube:@fixture.invalid']], 'handles'],
    'unsupported platform' => [['handles' => 'facebook:@fixture.invalid'], 'handles'],
    'external URL' => [['handles' => 'https://youtube.com/@fixture.invalid'], 'handles'],
    'HTML injection' => [['handles' => 'youtube:@<script>alert(1)</script>'], 'handles'],
    'duplicate handle' => [['handles' => "youtube:@fixture.invalid\nyoutube:@fixture.invalid"], 'handles'],
    'oversized handles' => [['handles' => str_repeat('a', 16001)], 'handles'],
    'missing revision' => [['revision' => null], 'revision'],
    'malformed revision' => [['revision' => 'not-a-sha256-hash'], 'revision'],
    'array revision' => [['revision' => ['forged']], 'revision'],
]);

test('continent directory validates ordinary HTML submissions before persistence', function (): void {
    $this->actingAs($this->directoryAdmin)->from('/admin/continent')
        ->put('/admin/continent', continentDirectoryPayload(['handles' => ['youtube:@fixture.invalid']]))
        ->assertRedirect('/admin/continent')->assertSessionHasErrors('handles');
    expect(continentDirectoryValue())->toBeNull();

    $payload = continentDirectoryPayload();
    unset($payload['confirm_publication']);
    $this->from('/admin/continent')->put('/admin/continent', $payload)
        ->assertRedirect('/admin/continent')->assertSessionHasErrors('confirm_publication');
    expect(continentDirectoryValue())->toBeNull();
});
