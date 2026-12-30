<?php

declare(strict_types=1);
use App\Contracts\EmailDelivery;
use App\Models\User;
use App\Modules\Wedding\Models\Wedding;
use App\Modules\Wedding\Models\WeddingItem;
use App\Modules\Wedding\Models\WeddingTemplate;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

uses(DatabaseTransactions::class);
beforeEach(function () {
    expect(DB::connection()->getDatabaseName())->toBe('db_actstation_test');
    Http::preventStrayRequests();
    $this->withoutVite();
    $role = Role::firstOrCreate(['name' => 'member', 'guard_name' => 'web'], ['panel_access' => 'external']);
    $admin = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web'], ['panel_access' => 'internal']);
    $admin->givePermissionTo('wedding.manage');
    $this->admin = User::factory()->create(['is_active' => true])->assignRole($admin);
    $this->owner = User::factory()->create(['is_active' => true])->assignRole($role);
    $this->other = User::factory()->create(['is_active' => true])->assignRole($role);
    $this->actingAs($this->owner);
    $this->api = '/api/v1/weddings';
    $this->createWedding = fn ($options = []) => $this->postJson($this->api, $options + ['action' => 'create', 'name' => 'Dara & Bima', 'data' => ['zone' => 'Asia/Jakarta', 'date' => '2030-04-04', 'budget' => 50000000]])->assertOk()->json('data.id');
    $this->wid = ($this->createWedding)();
    $this->path = $this->api.'/'.$this->wid;
    $this->send = fn ($v) => $this->postJson($this->path, $v + ['revision' => Wedding::find($this->wid)->revision]);
    $this->item = fn ($kind, $data) => ($this->send)(['action' => 'item', 'kind' => $kind, 'name' => 'Test '.$kind, 'data' => $data]);
    $this->state = fn ($state) => ($this->send)(['action' => 'status', 'status' => $state])->assertOk();
});
test('wedding pages and templates are private and work without a community', function () {
    $this->get('/panel/weddings')->assertOk()->assertSee('wedding-app');
    $this->get('/panel/weddings/'.$this->wid)->assertOk();
    $this->getJson($this->api)->assertOk();
    $this->getJson($this->api.'/admin')->assertForbidden();
    $this->actingAs($this->other)->getJson($this->path)->assertForbidden();
    ($this->item)('gift', ['category' => 'Pilihan', 'price' => 1, 'qty' => 1, 'status' => 'Belum'])->assertForbidden();
    $this->actingAs($this->admin)->get('/admin/weddings')->assertOk();
    $this->getJson($this->api.'/admin')->assertOk()->assertDontSee('Dara');
    $this->getJson($this->path)->assertForbidden();
});
test('gift snapshots keep overrides while affiliate links follow the active product and deletions stay personal', function () {
    $gift = WeddingItem::whereWeddingId($this->wid)->whereKind('gift')->firstOrFail();
    $p = WeddingTemplate::find($gift->template_id);
    $this->actingAs($this->admin)->postJson($this->api.'/admin', ['action' => 'template', 'kind' => 'product', 'id' => $p->id, 'version' => 1, 'name' => 'Nama baru', 'active' => true, 'data' => ['url' => 'https://example.org/shop?aff=12', 'affiliate' => true, 'price' => 6000] + $p->data])->assertOk();
    $this->actingAs($this->owner);
    $route = $this->path.'/products/'.$gift->id.'/url';
    $this->get($route)->assertRedirect('https://example.org/shop?aff=12');
    expect($p->fresh()->clicks)->toBe(1)->and($gift->fresh()->data['price'])->not->toBe(6000);
    ($this->send)(['action' => 'item', 'id' => $gift->id, 'name' => 'Pribadi', 'kind' => 'gift', 'data' => ['url' => 'https://example.org/mine'] + $gift->data])->assertOk();
    $this->get($route)->assertNotFound();
    ($this->send)(['action' => 'remove', 'id' => $gift->id])->assertOk();
    expect($gift->fresh()->trashed())->toBeTrue();
    $next = ($this->createWedding)();
    expect(WeddingItem::whereWeddingId($next)->whereTemplateId($p->id)->firstOrFail()->name)->toBe('Nama baru');
    ($this->send)(['action' => 'restoreItem', 'id' => $gift->id])->assertOk();
    ($this->send)(['action' => 'gifts', 'ids' => [$p->id]])->assertOk();
    expect(WeddingItem::whereWeddingId($this->wid)->whereTemplateId($p->id)->count())->toBe(1);
    ($this->item)('gift', ['category' => 'A', 'qty' => 1, 'price' => 0, 'url' => 'javascript:alert(1)', 'status' => 'Belum'])->assertUnprocessable();
});
test('payments cannot exceed a bill or be linked across weddings', function () {
    ($this->item)('bill', ['amount' => 100])->assertOk();
    $bill = WeddingItem::whereWeddingId($this->wid)->whereKind('bill')->firstOrFail();
    $payment = ['bill' => $bill->id, 'amount' => 80, 'date' => '2027-01-01'];
    ($this->item)('payment', $payment)->assertOk();
    ($this->item)('payment', $payment)->assertUnprocessable();
    ($this->send)(['action' => 'remove', 'id' => $bill->id])->assertUnprocessable();
    ($this->send)(['action' => 'status', 'status' => 'ready', 'revision' => 1])->assertConflict();
    $this->postJson($this->api.'/'.($this->createWedding)(), ['action' => 'item', 'kind' => 'payment', 'name' => 'Cross', 'data' => $payment, 'revision' => 1])->assertNotFound();
});
test('personal RSVP, gate scope, attendance and archive lifecycle', function () {
    ($this->item)('guest', ['session' => 'A', 'quota' => 2, 'contact' => 'Private'])->assertOk();
    $g = WeddingItem::whereWeddingId($this->wid)->whereKind('guest')->firstOrFail();
    ($this->state)('ready');
    ($this->send)(['action' => 'publish', 'published' => true, 'slug' => 'dara-bima-test'])->assertOk();
    $url = '/w/dara-bima-test/'.$g->pass;
    $this->get($url)->assertOk()->assertDontSee('Private');
    $this->postJson($url, ['attending' => 3])->assertUnprocessable();
    $this->post($url, ['attending' => 2])->assertRedirect();
    ($this->send)(['action' => 'invite', 'role' => 'gate', 'email' => $this->other->email, 'scope' => 'B'])->assertOk();
    $this->actingAs($this->other);
    ($this->send)(['action' => 'accept'])->assertOk()->assertJsonCount(0, 'data.items');
    $this->actingAs($this->owner);
    ($this->state)('live');
    $check = ['action' => 'checkin', 'pass' => $g->data['admission'], 'count' => 2, 'souvenir' => true];
    $this->actingAs($this->other);
    ($this->send)($check)->assertForbidden();
    $this->actingAs($this->owner);
    ($this->send)($check)->assertOk();
    ($this->send)($check)->assertUnprocessable();
    ($this->state)('archive');
    $this->get($url)->assertNotFound();
    ($this->item)('bill', ['amount' => 1])->assertForbidden();
    ($this->state)('restore');
    $this->actingAs($this->other)->getJson($this->path)->assertForbidden();
});

test('album accepts an uploaded file without a date or link', function () {
    Storage::fake('local');
    $this->post($this->path, [
        'action' => 'item', 'kind' => 'album', 'name' => 'Akad',
        'revision' => Wedding::findOrFail($this->wid)->revision,
        'file' => UploadedFile::fake()->create('akad.jpg', 50, 'image/jpeg'),
    ], ['Accept' => 'application/json'])->assertOk();
    $album = WeddingItem::whereWeddingId($this->wid)->whereKind('album')->firstOrFail();
    $this->get($this->path.'/files/'.$album->id)->assertOk();
    $this->actingAs($this->other)->get($this->path.'/files/'.$album->id)->assertForbidden();
});

test('private documents cannot be fetched by a partner until shared', function () {
    Storage::fake('local');
    ($this->send)(['action' => 'invite', 'role' => 'partner', 'email' => $this->other->email])->assertOk();
    $this->actingAs($this->other);
    ($this->send)(['action' => 'accept'])->assertOk();
    $this->actingAs($this->owner);
    $input = ['action' => 'item', 'kind' => 'document', 'name' => 'Privat', 'data' => ['status' => 'Belum']];
    $this->post($this->path, $input + ['revision' => Wedding::findOrFail($this->wid)->revision, 'file' => UploadedFile::fake()->create('bukti.pdf', 50, 'application/pdf')], ['Accept' => 'application/json'])->assertOk();
    $doc = WeddingItem::whereWeddingId($this->wid)->where('name', 'Privat')->firstOrFail();
    $url = $this->path.'/files/'.$doc->id;
    $this->get($url)->assertOk();
    $this->actingAs($this->other)->get($url)->assertForbidden();
    $this->getJson($this->path)->assertDontSee('Privat');
    $this->actingAs($this->owner);
    $input['data']['shared'] = true;
    ($this->send)($input + ['id' => $doc->id])->assertOk();
    $this->actingAs($this->other)->get($url)->assertOk();
    ($this->send)(['action' => 'remove', 'id' => $doc->id])->assertForbidden();
});

test('bulk invite rolls back duplicates and check-in token cannot change RSVP', function () {
    $guest = ['name' => 'Keluarga', 'session' => 'Utama', 'quota' => 2];
    ($this->send)(['action' => 'guestImport', 'rows' => [$guest, $guest]])->assertUnprocessable();
    expect(WeddingItem::whereWeddingId($this->wid)->whereKind('guest')->count())->toBe(0);
    ($this->send)(['action' => 'guestImport', 'rows' => [$guest]])->assertOk();
    $g = WeddingItem::whereWeddingId($this->wid)->whereKind('guest')->firstOrFail();
    ($this->state)('ready');
    ($this->send)(['action' => 'publish', 'published' => true, 'slug' => 'uji-acara'])->assertOk();
    $this->postJson('/w/uji-acara/'.$g->data['admission'], ['attending' => 1])->assertNotFound();
    ($this->send)(['action' => 'invite', 'email' => $this->other->email, 'role' => 'gate', 'scope' => 'Utama'])->assertOk();
    ($this->state)('live');
    $this->actingAs($this->other);
    ($this->send)(['action' => 'accept'])->assertOk()->assertDontSee($g->pass)->assertDontSee('giftBudget');
    ($this->send)(['action' => 'checkin', 'pass' => $g->data['admission'], 'count' => 1])->assertOk();
    ($this->send)(['action' => 'checkin', 'pass' => $g->data['admission'], 'count' => 2])->assertUnprocessable();
    expect($g->fresh()->data['checked'])->toBe(1);
});

test('WO verification, quote, booking and single billing are isolated from planner access', function () {
    $business = $this->api.'/business';
    $this->actingAs($this->other)->postJson($business, ['action' => 'register', 'kind' => 'wo', 'name' => 'WO Test', 'data' => ['city' => 'Bogor', 'category' => 'Dekorasi', 'price' => 500, 'contact' => 'QA', 'note' => 'Paket test']])->assertOk();
    $p = DB::table('wedding_partners')->where('user_id', $this->other->id)->first();
    $this->actingAs($this->owner)->getJson($this->api)->assertDontSee('WO Test');
    $this->actingAs($this->admin)->postJson($this->api.'/admin', ['action' => 'verify', 'id' => $p->id, 'status' => 'approved', 'reason' => 'QA'])->assertOk();
    $this->actingAs($this->owner);
    $id = ($this->send)(['action' => 'request', 'id' => $p->id, 'date' => '2030-04-04', 'message' => 'Paket A'])->assertOk()->json('data.orders.0.id');
    $this->actingAs($this->other)->getJson($this->path)->assertForbidden();
    $this->postJson($business, ['action' => 'offer', 'id' => $id, 'price' => 5000, 'offer' => 'Paket sederhana'])->assertOk();
    $this->actingAs($this->owner);
    ($this->send)(['action' => 'book', 'id' => $id])->assertOk();
    ($this->send)(['action' => 'book', 'id' => $id])->assertUnprocessable();
    expect(WeddingItem::whereWeddingId($this->wid)->whereKind('bill')->sole()->data['amount'])->toBe(5000);
});

test('no automatic access for internal superadmin and only one run timer at once', function () {
    $this->admin->assignRole(Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web'], ['panel_access' => 'both']));
    $this->actingAs($this->admin)->getJson($this->path)->assertForbidden();
    $this->actingAs($this->owner);
    $runs = WeddingItem::whereWeddingId($this->wid)->whereKind('run')->get();
    $cmd = ['action' => 'control', 'mode' => 'start'];
    ($this->send)($cmd + ['id' => $runs[0]->id])->assertForbidden();
    ($this->state)('live');
    ($this->send)($cmd + ['id' => $runs[0]->id])->assertOk();
    ($this->send)($cmd + ['id' => $runs[1]->id])->assertUnprocessable();
    ($this->state)('completed');
    expect($runs[0]->fresh()->data['mode'])->toBe('pause');
});

test('admin controls, support and opted-in daily reminders respect boundaries', function () {
    $mail = Mockery::mock(EmailDelivery::class);
    $mail->shouldReceive('send')->once()->withArgs(fn ($v) => $v['recipient_user_id'] === $this->owner->id && ! str_contains($v['body'], 'Privat'))->andReturn(1);
    $this->app->instance(EmailDelivery::class, $mail);
    $this->owner->forceFill(['email_verified_at' => now()])->save();
    ($this->state)('planning');
    ($this->send)(['action' => 'profile', 'name' => 'QA', 'data' => ['zone' => 'Asia/Jakarta', 'reminders' => true]])->assertOk();
    ($this->item)('task', ['status' => 'Belum', 'date' => today('Asia/Jakarta')->toDateString()])->assertOk();
    $this->artisan('weddings:remind')->assertSuccessful();
    $ticket = ($this->send)(['action' => 'ticket', 'message' => 'Minta bantuan'])->assertOk()->json('data.tickets.0.id');
    $this->actingAs($this->admin);
    $this->postJson($this->api.'/admin', ['action' => 'reply', 'id' => $ticket, 'reply' => 'Jawaban QA'])->assertOk();
    $this->postJson($this->api.'/admin', ['action' => 'settings', 'registration' => true, 'reminders' => true, 'publishing' => false, 'creation' => false, 'team_limit' => 5])->assertOk();
    $this->artisan('weddings:remind')->assertSuccessful();
    $this->artisan('weddings:remind')->assertSuccessful();
    $this->actingAs($this->owner);
    $this->getJson($this->path)->assertJsonPath('data.tickets.0.reply', 'Jawaban QA');
    ($this->send)(['action' => 'publish', 'published' => true, 'slug' => 'qa-cannot-publish'])->assertUnprocessable();
    $this->postJson($this->api, ['action' => 'create', 'name' => 'Tutup', 'data' => ['zone' => 'Asia/Jakarta']])->assertUnprocessable();
});

test('spreadsheet affiliate products are drafts and a custom package is copied only once', function () {
    $row = ['name' => 'Produk contoh', 'category' => 'Contoh', 'price' => 90000, 'qty' => 1, 'affiliate' => true, 'url' => 'https://example.org/product'];
    $this->actingAs($this->admin);
    $this->postJson($this->api.'/admin', ['action' => 'products', 'rows' => [$row]])->assertOk();
    $p = WeddingTemplate::whereKind('product')->where('name', $row['name'])->sole();
    expect($p->active)->toBeFalse();
    $this->postJson($this->api.'/admin', ['action' => 'template', 'id' => $p->id, 'kind' => 'product', 'data' => $p->data, 'name' => $p->name, 'version' => 1, 'active' => true])->assertOk();
    $this->postJson($this->api.'/admin', ['action' => 'template', 'kind' => 'package', 'data' => ['products' => [$p->id]], 'name' => 'Default baru', 'active' => true, 'is_default' => true])->assertOk();
    $this->actingAs($this->owner);
    $next = ($this->createWedding)();
    expect(WeddingItem::whereWeddingId($next)->whereKind('gift')->sole()->template_id)->toBe($p->id);
    expect(WeddingItem::whereWeddingId($this->wid)->whereKind('gift')->whereTemplateId($p->id)->count())->toBe(0);
    $blank = ($this->createWedding)(['package' => 0]);
    expect(WeddingItem::whereWeddingId($blank)->whereKind('gift')->count())->toBe(0);
    ($this->send)(['action' => 'scenario', 'name' => 'Hemat', 'amount' => 717171])->assertOk();
    expect(WeddingItem::whereWeddingId($this->wid)->whereKind('budget')->where('data->scenario', 'Hemat')->get()->sum(fn ($r) => $r->data['amount']))->toBe(717171);
});

test('ordered gifts require an actual amount before counting as paid', function () {
    $gift = ['category' => 'Pribadi', 'qty' => 2, 'price' => 25000, 'status' => 'Dipesan', 'paid' => true];
    ($this->item)('gift', $gift)->assertUnprocessable();
    ($this->item)('gift', $gift + ['actual' => 48000])->assertOk();
    $i = WeddingItem::whereWeddingId($this->wid)->where('name', 'Test gift')->sole();
    expect($i->data['actual'])->toBe(48000);
    ($this->send)(['action' => 'remove', 'id' => $i->id])->assertOk();
    ($this->send)(['action' => 'restoreItem', 'id' => $i->id])->assertOk();
});
