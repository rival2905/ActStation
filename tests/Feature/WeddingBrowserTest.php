<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Wedding\Models\Wedding;
use App\Modules\Wedding\Models\WeddingItem;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;
use Symfony\Component\Process\Process;

uses(DatabaseTransactions::class);

test('wedding bundle renders mobile and desktop using isolated panel, admin and invitation responses', function () {
    expect(DB::connection()->getDatabaseName())->toBe('db_actstation_test');
    Http::preventStrayRequests();
    $user = User::factory()->create(['is_active' => true]);
    $user->assignRole(Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web'], ['panel_access' => 'both']));
    $this->actingAs($user);
    $api = '/api/v1/weddings';
    $id = $this->postJson($api, ['action' => 'create', 'name' => 'Dara & Bima', 'data' => ['zone' => 'Asia/Jakarta', 'budget' => 5000000, 'date' => '2031-01-01']])->assertOk()->json('data.id');
    $w = Wedding::findOrFail($id);
    $w->update(['status' => 'ready', 'published' => true]);
    $guest = WeddingItem::create(['name' => 'Tamu QA', 'pass' => Str::random(40), 'creator_id' => $user->id, 'kind' => 'guest', 'wedding_id' => $id, 'data' => ['quota' => 2, 'session' => 'Utama', 'admission' => Str::random(40)]]);
    $pages = [];
    foreach (['/panel/weddings', '/panel/weddings/'.$id, '/admin/weddings', $api, $api.'/'.$id, $api.'/admin', '/w/'.$w->slug.'/'.$guest->pass] as $url) {
        $pages[$url] = $this->get($url)->assertOk()->getContent();
    }
    $browser = new Process(['node', 'tests/wedding-browser-check.cjs'], base_path());
    $browser->setInput(json_encode($pages, JSON_THROW_ON_ERROR));
    $browser->setTimeout(90);
    $browser->run();
    expect($browser->getErrorOutput().$browser->getOutput())->toContain('Wedding screens OK');
})->skip(getenv('WEDDING_BROWSER') !== '1', 'Requires Vite build, Playwright Core and Chrome');
