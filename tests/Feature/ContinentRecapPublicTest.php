<?php

declare(strict_types=1);

use App\Modules\Continent\Http\Requests\StoreContinentRecapRequest;
use App\Modules\Continent\Http\Resources\ContinentRecapResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

it('serves guest recap without creating data before migration', function () {
    Schema::shouldReceive('hasTable')->with('continent_recaps')->twice()->andReturn(false);
    Schema::shouldReceive('hasTable')->with('continent_audiences')->once()->andReturn(false);

    $this->getJson('/api/v1/continent/recap')->assertOk()->assertExactJson(['data' => [
        'total' => null,
        'observed_at' => null,
        'status' => 'empty',
        'by_platform' => null,
    ]]);
    $this->get('/continent')->assertOk()->assertSee('Belum ada sinkronisasi');
});

it('serves platform counts but not directory or private columns in the public recap API', function () {
    $resource = new ContinentRecapResource([
        'total' => 987,
        'observed_at' => '2026-12-01T00:00:00Z',
        'status' => 'stale',
        'by_platform' => ['instagram' => 811, 'tiktok' => 91, 'youtube' => 72, 'other' => 13],
        'directory' => ['instagram' => ['private-fixture']],
    ]);

    expect($resource->resolve(Request::create('/api/v1/continent/recap')))->toBe([
        'total' => 987,
        'observed_at' => '2026-12-01T00:00:00Z',
        'status' => 'stale',
        'by_platform' => ['instagram' => 811, 'tiktok' => 91, 'youtube' => 72, 'other' => 13],
    ]);
});

it('rejects literal and semantic recap contract violations', function () {
    $this->travelTo(now()->utc()->startOfSecond());
    $valid = [
        'observed_at' => now()->utc()->format('Y-m-d\TH:i:s\Z'),
        'total' => 10,
        'by_platform' => ['instagram' => 4, 'tiktok' => 3, 'youtube' => 2, 'other' => 1],
    ];
    $passes = function (array $payload): bool {
        $request = StoreContinentRecapRequest::create('/', 'POST', $payload);
        $validator = Validator::make($payload, $request->rules());
        $request->withValidator($validator);

        return $validator->passes();
    };

    expect($passes($valid))->toBeTrue();
    foreach (['10', 10.0, true, -1, null] as $invalid) {
        expect($passes(array_replace($valid, ['total' => $invalid])))->toBeFalse();
    }
    foreach (['4', 4.0, true, -1, null] as $invalid) {
        expect($passes(array_replace_recursive($valid, ['by_platform' => ['instagram' => $invalid]])))->toBeFalse();
    }
    expect($passes($valid + ['name' => 'must not be accepted']))->toBeFalse();
    expect($passes(array_replace_recursive($valid, ['by_platform' => ['extra' => 0]])))->toBeFalse();
    expect($passes(array_replace($valid, ['total' => 11])))->toBeFalse();
    foreach ([now()->addSeconds(61)->utc()->format('Y-m-d\TH:i:s\Z'), now()->subDay()->subSecond()->utc()->format('Y-m-d\TH:i:s\Z'), "2026-12-01T00:00:00Z\n", '2026-02-30T00:00:00Z'] as $invalid) {
        expect($passes(array_replace($valid, ['observed_at' => $invalid])))->toBeFalse();
    }
    $this->travelBack();
});
