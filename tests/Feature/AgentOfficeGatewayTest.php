<?php

declare(strict_types=1);

use App\Models\AgentOfficePrincipal;
use App\Modules\Continent\Services\ContinentRecap;
use App\Services\AgentOfficePrivateDirectory;
use App\Services\AgentOfficeSecurity;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

function gatewayFixture(): array
{
    $c = config('database.connections.mysql');
    if (! app()->environment('testing') || $c['database'] !== 'db_actstation_test' || ! in_array($c['host'], ['127.0.0.1', 'localhost'], true) || ! empty($c['url']) || ! empty($c['read']) || ! empty($c['write']) || ! empty($c['unix_socket']) || DB::selectOne('SELECT DATABASE() AS db')->db !== 'db_actstation_test') {
        throw new RuntimeException('test_database_denied');
    }
    DB::beginTransaction();
    Http::preventStrayRequests();
    $dir = str_replace('\\', '/', getenv('TMPDIR')).'/gateway-'.bin2hex(random_bytes(8));
    mkdir($dir, 0700, true);
    if (PHP_OS_FAMILY === 'Windows') {
        (new Process(['powershell.exe', '-NoProfile', '-NonInteractive', '-Command', '$p=$env:GATEWAY_FIXTURE; $sid=[System.Security.Principal.WindowsIdentity]::GetCurrent().User.Value; icacls.exe $p /inheritance:r /grant:r "*$($sid):(OI)(CI)F"; exit $LASTEXITCODE'], null, ['GATEWAY_FIXTURE' => $dir]))->mustRun();
    }
    config(['agent_office.enabled' => true, 'agent_office.allow_loopback_http' => true, 'agent_office.master_key' => base64_encode(random_bytes(32)), 'agent_office.registry_path' => $dir.'/registry.enc', 'agent_office.state_path' => $dir.'/state.json', 'agent_office.audit_path' => $dir.'/audit.jsonl']);
    $principal = AgentOfficePrincipal::create(['name' => 'Synthetic gateway', 'enabled' => true]);
    $token = $principal->createToken('fixture', ['agent:health-read'], now()->addHour())->plainTextToken;
    $secret = random_bytes(32);
    $snapshot = ['version' => 1, 'enabled' => true, 'expires_at' => time() + 3600, 'allowlist' => [['cidr' => '127.0.0.1/32', 'expires_at' => null]], 'keys' => ['fixture-key' => ['secret' => base64_encode($secret), 'principal_id' => $principal->id, 'expires_at' => time() + 3600, 'enabled' => true]]];
    app(AgentOfficeSecurity::class)->publish($snapshot);

    return compact('dir', 'principal', 'token', 'secret', 'snapshot');
}

function gatewayHeaders(array $fixture, ?string $nonce = null, string $target = '/api/v1/internal/agent-office/system-health', string $body = ''): array
{
    $timestamp = (string) time();
    $nonce ??= bin2hex(random_bytes(32));
    $headers = $body === '' ? [] : ['Content-Type' => 'application/json', 'Idempotency-Key' => (string) Str::uuid()];
    $canonical = implode("\n", ['v1', $body === '' ? 'GET' : 'POST', $target, $timestamp, $nonce, 'fixture-key', hash('sha256', $fixture['token']), hash('sha256', $body), $headers['Idempotency-Key'] ?? '']);

    return $headers + ['Accept' => 'application/json', 'Authorization' => 'Bearer '.$fixture['token'], 'X-Agent-Key-Id' => 'fixture-key', 'X-Agent-Timestamp' => $timestamp, 'X-Agent-Nonce' => $nonce, 'X-Agent-Signature' => hash_hmac('sha256', $canonical, $fixture['secret'])];
}

function gatewayCleanup(array $fixture): void
{
    DB::rollBack();
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($fixture['dir'], FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($files as $file) {
        $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
    }
    rmdir($fixture['dir']);
}

test('gateway is disabled and rejects before any database query', function (): void {
    Http::preventStrayRequests();
    config(['agent_office.enabled' => false]);
    DB::listen(function (): never {
        throw new RuntimeException('gateway_queried_database');
    });
    $this->get('/api/v1/internal/agent-office/system-health')
        ->assertForbidden()
        ->assertJsonPath('meta.code', 'gateway_forbidden')
        ->assertJsonStructure(['message', 'errors', 'meta' => ['request_id']]);
});

test('audience aggregate publishes exact signed receipt with account scope and no recap mutation', function (): void {
    $f = gatewayFixture();
    try {
        config(['agent_office.continent_audience_enabled' => true]);
        $f['token'] = $f['principal']->createToken('audience', ['agent:continent-audience-publish'], now()->addHour())->plainTextToken;
        $f['principal']->forceFill(['continent_audience_accounts' => ['actstationcontinent-youtube']])->save();
        $snapshot = ['account_ref' => 'actstationcontinent-youtube', 'platform' => 'youtube', 'metric' => 'subscribers', 'count' => 123, 'observed_at' => gmdate('Y-m-d\TH:i:s\Z')];
        $recap = DB::table('continent_recaps')->where('id', 1)->first();
        $target = '/api/v1/internal/agent-office/continent/audience';
        $raw = json_encode($snapshot, JSON_THROW_ON_ERROR);
        $headers = gatewayHeaders($f, target: $target, body: $raw);
        $send = fn (array $headers, string $raw) => $this->call('POST', $target, [], [], [], $this->transformHeadersToServerVars($headers), $raw);
        config(['agent_office.continent_audience_enabled' => false]);
        $send($headers, $raw)->assertForbidden();
        config(['agent_office.continent_audience_enabled' => true]);
        $response = $send($headers, $raw)->assertOk()->assertExactJson(['data' => $snapshot]);
        $canonical = implode("\n", ['office-response-v1', '200', $headers['X-Agent-Nonce'], $response->headers->get('X-Office-Timestamp'), $response->headers->get('X-Office-Nonce'), hash('sha256', $response->getContent())]);
        $response->assertHeader('X-Office-Signature', hash_hmac('sha256', $canonical, $f['secret']));
        $send($headers, $raw)->assertStatus(409);
        $send(gatewayHeaders($f, target: $target, body: $raw), $raw)->assertOk()->assertExactJson(['data' => $snapshot]);
        foreach ([
            [403, ['account_ref' => 'sircuan-youtube']],
            [422, ['platform' => 'instagram', 'metric' => 'followers']],
            [422, ['count' => '123']], [422, ['count' => -1]], [422, ['count' => 9007199254740992]],
            [422, ['subscriber_ids' => ['fixture']]], [422, ['observed_at' => '2026-11-31T00:00:00Z']],
            [422, ['observed_at' => gmdate('Y-m-d\TH:i:s\Z', time() + 120)]],
            [422, ['observed_at' => gmdate('Y-m-d\TH:i:s\Z', time() - 90000)]],
            [409, ['count' => 124]],
            [409, ['observed_at' => gmdate('Y-m-d\TH:i:s\Z', time() - 60)]],
        ] as [$status, $diff]) {
            $body = json_encode(array_replace($snapshot, $diff), JSON_THROW_ON_ERROR);
            $send(gatewayHeaders($f, target: $target, body: $body), $body)->assertStatus($status);
        }
        $send(gatewayHeaders($f, target: $target, body: $raw), $raw.' ')->assertForbidden();
        $health = $f;
        $health['token'] = $f['principal']->createToken('health-only', ['agent:health-read'], now()->addHour())->plainTextToken;
        $send(gatewayHeaders($health, target: $target, body: $raw), $raw)->assertForbidden();
        expect(DB::table('continent_audiences')->where('account_ref', $snapshot['account_ref'])->value('count'))->toBe(123);
        expect((array) DB::table('continent_recaps')->where('id', 1)->first())->toBe((array) $recap);
        Http::assertNothingSent();
    } finally {
        gatewayCleanup($f);
    }
});

test('citizen recap uses a dedicated signed grant and keeps identities private', function (): void {
    $f = gatewayFixture();
    try {
        $target = '/api/v1/internal/agent-office/continent/recap';
        $snapshot = ['observed_at' => gmdate('Y-m-d\TH:i:s\Z'), 'total' => 17, 'by_platform' => ['instagram' => 11, 'tiktok' => 3, 'youtube' => 2, 'other' => 1]];
        $body = json_encode($snapshot, JSON_THROW_ON_ERROR);
        $send = function (array $headers, string $raw, array $server = []) use ($target) {
            $server += ['CONTENT_TYPE' => 'application/json', 'REQUEST_URI' => $target];
            foreach ($headers as $key => $value) {
                if ($key !== 'Content-Type') {
                    $server['HTTP_'.strtoupper(str_replace('-', '_', $key))] = $value;
                }
            }

            $uri = ($server['HTTPS'] ?? null) === 'on' ? 'https://localhost'.$target : $target;

            return $this->call('POST', $uri, [], [], [], $server, $raw);
        };
        config(['agent_office.continent_recap_enabled' => true]);
        $send(gatewayHeaders($f, target: $target, body: $body), $body)->assertForbidden();
        $f['token'] = $f['principal']->createToken('recap', ['agent:continent-recap-publish'], now()->addHour())->plainTextToken;
        $headers = gatewayHeaders($f, target: $target, body: $body);
        config(['agent_office.continent_recap_enabled' => false]);
        $send($headers, $body)->assertForbidden();
        config(['agent_office.continent_recap_enabled' => true]);
        $send($headers, $body.' ')->assertForbidden();
        $accepted = $send($headers, $body)->assertOk()->assertJsonPath('data.total', 17)->assertHeader('X-Office-Request-Nonce', $headers['X-Agent-Nonce']);
        $responseTs = $accepted->headers->get('X-Office-Timestamp');
        $responseNonce = $accepted->headers->get('X-Office-Nonce');
        $canonical = implode("\n", ['office-response-v1', '200', $headers['X-Agent-Nonce'], $responseTs, $responseNonce, hash('sha256', $accepted->getContent())]);
        $accepted->assertHeader('X-Office-Signature', hash_hmac('sha256', $canonical, $f['secret']));
        $send($headers, $body)->assertConflict();
        $send(gatewayHeaders($f, target: $target, body: $body), $body)->assertOk()->assertJsonPath('data.by_platform.instagram', 11);
        $bad = json_encode($snapshot + ['username' => 'private-sentinel'], JSON_THROW_ON_ERROR);
        $send(gatewayHeaders($f, target: $target, body: $bad), $bad)->assertUnprocessable()->assertDontSee('private-sentinel');
        $older = json_encode(array_replace($snapshot, ['observed_at' => gmdate('Y-m-d\TH:i:s\Z', time() - 60)]), JSON_THROW_ON_ERROR);
        $send(gatewayHeaders($f, target: $target, body: $older), $older)->assertConflict();
        $this->getJson('/api/v1/continent/recap')->assertOk()->assertJsonPath('data.total', 17)
            ->assertJsonPath('data.by_platform', $snapshot['by_platform'])->assertJsonMissingPath('data.directory')->assertDontSee('private-sentinel');
        $this->get('/continent')->assertOk()->assertSee('17')->assertDontSee('private-sentinel');

        $withNames = array_replace($snapshot, ['observed_at' => gmdate('Y-m-d\TH:i:s\Z', time() + 1), 'usernames' => [
            ['platform' => 'tiktok', 'username' => 'private-sentinel', 'building_name' => 'Rumah Élan', 'admission_comment' => "Private source comment 🐱\nSecond line"],
        ]]);
        $raw = json_encode($withNames, JSON_THROW_ON_ERROR);
        $send(gatewayHeaders($f, target: $target, body: $raw), $raw)->assertOk()
            ->assertJsonPath('data.usernames_sha256', hash('sha256', json_encode($withNames['usernames'], JSON_THROW_ON_ERROR)))
            ->assertDontSee('private-sentinel')->assertDontSee('Private source comment');
        $send(gatewayHeaders($f, target: $target, body: $raw), $raw)->assertOk();
        $ciphertext = DB::table('continent_recaps')->where('id', 1)->value('private_usernames');
        expect($ciphertext)->toBeString()->not->toContain('private-sentinel');
        [, $imported] = app(ContinentRecap::class)->adminSnapshot();
        expect($imported)->toBe($withNames['usernames']);
        $this->get('/admin/continent')->assertRedirect('/admin/login');
        $this->getJson('/api/v1/continent/recap')->assertOk()->assertJsonMissingPath('data.usernames')->assertDontSee('private-sentinel');
        $this->get('/continent')->assertOk()->assertDontSee('private-sentinel');

        $changed = json_encode(array_replace($withNames, ['usernames' => []]), JSON_THROW_ON_ERROR);
        $send(gatewayHeaders($f, target: $target, body: $changed), $changed)->assertConflict();
        $extra = $withNames;
        $extra['usernames'][0]['comment'] = 'not-allowed';
        $bad = json_encode($extra, JSON_THROW_ON_ERROR);
        $send(gatewayHeaders($f, target: $target, body: $bad), $bad)->assertUnprocessable()->assertDontSee('not-allowed');
        $invalidComment = $withNames;
        $invalidComment['usernames'][0]['admission_comment'] = ['private-invalid-shape'];
        $bad = json_encode($invalidComment, JSON_THROW_ON_ERROR);
        $send(gatewayHeaders($f, target: $target, body: $bad), $bad)->assertUnprocessable()->assertDontSee('private-invalid-shape');
        $withNames['usernames'][] = ['platform' => 'tiktok', 'username' => 'PRIVATE-SENTINEL'];
        $duplicate = json_encode($withNames, JSON_THROW_ON_ERROR);
        $send(gatewayHeaders($f, target: $target, body: $duplicate), $duplicate)->assertUnprocessable();

        $registry = $f['snapshot'];
        $registry['version']++;
        $registry['allowlist'][] = ['cidr' => '192.0.2.1/32', 'expires_at' => null];
        app(AgentOfficeSecurity::class)->publish($registry);
        $send(gatewayHeaders($f, target: $target, body: $raw), $raw, ['REMOTE_ADDR' => '192.0.2.1', 'HTTPS' => 'on'])->assertForbidden();
        $send(gatewayHeaders($f, target: $target, body: $body), $body, ['REMOTE_ADDR' => '192.0.2.1', 'HTTPS' => 'on'])->assertConflict();
    } finally {
        gatewayCleanup($f);
    }
});

test('signed persistent bot health measures database without external requests', function (): void {
    $f = gatewayFixture();
    try {
        $this->get('/api/v1/internal/agent-office/system-health', gatewayHeaders($f))
            ->assertOk()->assertJsonPath('data.status', 'healthy')->assertJsonPath('data.database', 'connected')
            ->assertJsonPath('data.n8n_status', 'not_checked')->assertJsonPath('meta.contract_version', 'agent-office.v1')
            ->assertJsonStructure(['data' => ['checked_at', 'latency_ms'], 'meta' => ['request_id']]);
        Http::assertNothingSent();
    } finally {
        gatewayCleanup($f);
    }
});

test('gateway rejects invalid signature before database and does not consume nonce', function (): void {
    $f = gatewayFixture();
    try {
        $headers = gatewayHeaders($f);
        $bad = $headers;
        $bad['X-Agent-Signature'] = str_repeat('0', 64);
        DB::enableQueryLog();
        DB::flushQueryLog();
        $this->get('/api/v1/internal/agent-office/system-health', $bad)->assertForbidden();
        expect(DB::getQueryLog())->toBe([]);
        DB::disableQueryLog();
        $this->get('/api/v1/internal/agent-office/system-health', $headers)->assertOk();
        $this->get('/api/v1/internal/agent-office/system-health', $headers)->assertStatus(409)->assertJsonPath('meta.code', 'gateway_replay');
    } finally {
        DB::disableQueryLog();
        gatewayCleanup($f);
    }
});

test('gateway does not trust spoofed forwarding and checks source before database', function (): void {
    $f = gatewayFixture();
    try {
        DB::enableQueryLog();
        DB::flushQueryLog();
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])->get('/api/v1/internal/agent-office/system-health', array_merge(gatewayHeaders($f), ['X-Forwarded-For' => '127.0.0.1', 'Forwarded' => 'for=127.0.0.1;proto=https']))->assertForbidden();
        expect(DB::getQueryLog())->toBe([]);
    } finally {
        DB::disableQueryLog();
        gatewayCleanup($f);
    }
});

test('gateway denies stale wrong ability wildcard disabled and expired tokens', function (): void {
    $f = gatewayFixture();
    try {
        foreach ([['agent:health'], ['*'], ['agent:metrics-read']] as $abilities) {
            $f['token'] = $f['principal']->createToken('denied', $abilities, now()->addHour())->plainTextToken;
            $this->get('/api/v1/internal/agent-office/system-health', gatewayHeaders($f))->assertForbidden();
        }
        $f['token'] = $f['principal']->createToken('expired', ['agent:health-read'], now()->subMinute())->plainTextToken;
        $this->get('/api/v1/internal/agent-office/system-health', gatewayHeaders($f))->assertUnauthorized();
        $f['token'] = $f['principal']->createToken('valid', ['agent:health-read'], now()->addHour())->plainTextToken;
        $f['principal']->update(['enabled' => false]);
        $this->get('/api/v1/internal/agent-office/system-health', gatewayHeaders($f))->assertForbidden();
    } finally {
        gatewayCleanup($f);
    }
});

test('registry revocation corrupt state and audit failures deny subsequent health', function (): void {
    $f = gatewayFixture();
    try {
        $this->get('/api/v1/internal/agent-office/system-health', gatewayHeaders($f))->assertOk();
        $f['snapshot']['keys']['fixture-key']['enabled'] = false;
        $f['snapshot']['version']++;
        app(AgentOfficeSecurity::class)->publish($f['snapshot']);
        $this->get('/api/v1/internal/agent-office/system-health', gatewayHeaders($f))->assertForbidden();
        file_put_contents($f['dir'].'/registry.enc', 'broken');
        $this->get('/api/v1/internal/agent-office/system-health', gatewayHeaders($f))->assertStatus(503);
    } finally {
        gatewayCleanup($f);
    }
});

test('quota binds principal across tokens and redacts secrets from audit', function (): void {
    $f = gatewayFixture();
    try {
        for ($i = 0; $i < 60; $i++) {
            $this->get('/api/v1/internal/agent-office/system-health', gatewayHeaders($f))->assertOk();
        }
        $second = $f['principal']->createToken('second', ['agent:health-read'], now()->addHour())->plainTextToken;
        $this->get('/api/v1/internal/agent-office/system-health', gatewayHeaders(array_merge($f, ['token' => $second])))
            ->assertStatus(429)->assertHeader('Retry-After');
        $audit = file_get_contents($f['dir'].'/audit.jsonl');
        expect($audit)->not->toContain($f['token'])->not->toContain($second)->not->toContain(base64_encode($f['secret']));
    } finally {
        gatewayCleanup($f);
    }
});

test('signed health rejects malformed input and unknown queries', function (): void {
    $f = gatewayFixture();
    try {
        foreach (['X-Agent-Timestamp' => (string) (time() - 61), 'X-Agent-Nonce' => 'invalid', 'Accept' => 'text/html', 'Authorization' => 'Bearer human-session', 'X-Agent-Key-Id' => 'unknown'] as $key => $value) {
            $h = gatewayHeaders($f);
            $h[$key] = $value;
            $this->get('/api/v1/internal/agent-office/system-health', $h)->assertForbidden();
        }
        $h = gatewayHeaders($f);
        $h['X-Agent-Key-Id'] = ['fixture-key', 'fixture-key'];
        $this->get('/api/v1/internal/agent-office/system-health', $h)->assertForbidden();
        $this->call('GET', '/api/v1/internal/agent-office/system-health', [], [], [], $this->transformHeadersToServerVars(gatewayHeaders($f)), 'body')->assertForbidden();
        $query = '/api/v1/internal/agent-office/system-health?unknown=1';
        $this->get($query, gatewayHeaders($f, target: $query))->assertStatus(422);
        $this->get($query, gatewayHeaders($f))->assertForbidden();
        $this->postJson('/api/v1/internal/agent-office/verify-team', [])->assertNotFound();
    } finally {
        gatewayCleanup($f);
    }
});

test('audit and shared state failure cannot return healthy', function (): void {
    $f = gatewayFixture();
    try {
        config(['agent_office.audit_path' => $f['dir'].'/missing/audit.jsonl']);
        $this->get('/api/v1/internal/agent-office/system-health', gatewayHeaders($f))->assertStatus(503);
        config(['agent_office.audit_path' => $f['dir'].'/audit.jsonl']);
        file_put_contents($f['dir'].'/state.json', 'malformed');
        $this->get('/api/v1/internal/agent-office/system-health', gatewayHeaders($f))->assertStatus(503);
    } finally {
        gatewayCleanup($f);
    }
});

test('signed token revocation and principal binding are fresh', function (): void {
    $f = gatewayFixture();
    try {
        $f['snapshot']['keys']['fixture-key']['principal_id'] = $f['principal']->id + 1;
        $f['snapshot']['version']++;
        app(AgentOfficeSecurity::class)->publish($f['snapshot']);
        $this->get('/api/v1/internal/agent-office/system-health', gatewayHeaders($f))->assertForbidden();
        $f['snapshot']['keys']['fixture-key']['principal_id'] = $f['principal']->id;
        $f['snapshot']['version']++;
        app(AgentOfficeSecurity::class)->publish($f['snapshot']);
        $f['principal']->tokens()->delete();
        $this->get('/api/v1/internal/agent-office/system-health', gatewayHeaders($f))->assertUnauthorized();
    } finally {
        gatewayCleanup($f);
    }
});

test('provision writes only private exclusive output and preserves older keys', function (): void {
    $f = gatewayFixture();
    try {
        $output = $f['dir'].'/operator.json';
        $this->artisan('agent-office:provision', ['--name' => 'Synthetic second bot', '--cidr' => ['::1/128'], '--output' => $output, '--days' => '1'])->assertSuccessful();
        expect(is_file($output))->toBeTrue();
        $snapshot = app(AgentOfficeSecurity::class)->snapshot();
        expect($snapshot['keys'])->toHaveCount(2)->toHaveKey('fixture-key');
        $count = AgentOfficePrincipal::count();
        $this->artisan('agent-office:provision', ['--name' => 'Duplicate output', '--cidr' => ['127.0.0.1/32'], '--output' => $output])->assertFailed();
        expect(AgentOfficePrincipal::count())->toBe($count);
        $this->artisan('agent-office:provision', ['--disable' => true])->assertSuccessful();
        $this->get('/api/v1/internal/agent-office/system-health', gatewayHeaders($f))->assertStatus(503);
    } finally {
        gatewayCleanup($f);
    }
});

test('gateway audit rotates atomically with bounded archives and preserves private acl', function (): void {
    $f = gatewayFixture();
    try {
        config(['agent_office.audit_max_bytes' => 256, 'agent_office.audit_max_archives' => 2]);
        for ($i = 0; $i < 6; $i++) {
            $this->get('/api/v1/internal/agent-office/system-health', gatewayHeaders($f))->assertOk();
        }
        // Seed a full oversized active audit log (> cap) like production after 5-6 days; next request recovers immediately.
        file_put_contents($f['dir'].'/audit.jsonl', str_repeat('{"oversized":true}'."\n", 30));
        @chmod($f['dir'].'/audit.jsonl', 0600);
        $this->get('/api/v1/internal/agent-office/system-health', gatewayHeaders($f))->assertOk();

        expect(is_file($f['dir'].'/audit.jsonl'))->toBeTrue()
            ->and(filesize($f['dir'].'/audit.jsonl'))->toBeLessThanOrEqual(256)
            ->and(is_file($f['dir'].'/audit.jsonl.1'))->toBeTrue()
            ->and(is_file($f['dir'].'/audit.jsonl.2'))->toBeTrue()
            ->and(is_file($f['dir'].'/audit.jsonl.3'))->toBeFalse();
        AgentOfficePrivateDirectory::verify($f['dir']);
        expect(AgentOfficeSecurity::appendAuditLine(public_path('audit-illegal.jsonl'), "{}\n"))->toBeFalse();
    } finally {
        gatewayCleanup($f);
    }
});
