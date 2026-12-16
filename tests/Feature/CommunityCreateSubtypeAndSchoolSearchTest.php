<?php

declare(strict_types=1);

use App\Contracts\EmailDelivery;
use App\Contracts\SchoolLookup;
use App\Models\User;
use App\Modules\Community\Models\Community;
use App\Modules\Community\Models\SchoolRegistration;
use App\Modules\Event\Models\Event;
use App\Modules\Event\Models\EventCategory;
use App\Services\EventRegistrationReturn;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

uses(DatabaseTransactions::class);

test('community create pre-selects subtype from event registration return category while remaining editable', function (): void {
    $role = Role::firstOrCreate(['name' => 'member', 'guard_name' => 'web'], ['panel_access' => 'external']);
    $user = User::factory()->create(['is_active' => true]);
    $user->assignRole($role);

    $event = Event::factory()->create(['status' => 'published', 'registration_open' => true]);
    $category = EventCategory::factory()->create([
        'event_id' => $event->id,
        'name' => 'Pelajar SMA Putra',
        'allow_club' => false,
        'allow_community' => true,
        'community_subtype' => 'school_sma',
        'allowed_community_subtypes' => ['school_sma'],
    ]);

    $this->actingAs($user)
        ->withSession([
            EventRegistrationReturn::SESSION_KEY => [
                'event_id' => $event->id,
                'category_id' => $category->id,
            ],
        ])
        ->get(route('panel.community.create'))
        ->assertOk()
        ->assertSee('<option value="school_sma" selected>', false)
        ->assertDontSee('<select name="subtype" id="subtype" disabled', false);
});

test('school lookup finds SMAN 1 Cipeundeuy across common naming variants and KBB alias', function (): void {
    DB::table('wilayah')->updateOrInsert(['kode' => '32'], ['nama' => 'JAWA BARAT']);
    DB::table('wilayah')->updateOrInsert(['kode' => '32.17'], ['nama' => 'KABUPATEN BANDUNG BARAT']);
    DB::table('schools')->updateOrInsert(['npsn' => '20206131'], [
        'name' => 'SMAN 1 CIPEUNDEUY',
        'school_level' => 'sma',
        'school_status' => 'negeri',
        'province_id' => '32',
        'city_id' => '32.17',
        'address' => 'JL. CINANGSI NANGGELENG CIPEUNDEUY',
    ]);

    $lookup = app(SchoolLookup::class);

    foreach (['SMAN 1 Cipeundeuy', 'SMA Negeri 1 Cipeundeuy', 'SMA N 1 Cipeundeuy', 'SMAN 1 Cipeundeuy KBB'] as $query) {
        $results = $lookup->search($query, 'school_sma');
        $kbb = collect($results)->firstWhere('npsn', '20206131');
        expect($kbb)->not->toBeNull("Expected SMAN 1 CIPEUNDEUY (KBB) to match query: {$query}")
            ->and($kbb->city_name)->toBe('KABUPATEN BANDUNG BARAT');
    }
});

test('school community creation stores uploaded logo in public community_logos disk instead of temp path', function (): void {
    Storage::fake('public');

    $emailMock = Mockery::mock(EmailDelivery::class);
    $emailMock->shouldReceive('send')->once()->andReturnNull();
    app()->instance(EmailDelivery::class, $emailMock);

    $role = Role::firstOrCreate(['name' => 'member', 'guard_name' => 'web'], ['panel_access' => 'external']);
    $user = User::factory()->create(['is_active' => true]);
    $user->assignRole($role);

    DB::table('wilayah')->updateOrInsert(['kode' => '32'], ['nama' => 'JAWA BARAT']);
    DB::table('wilayah')->updateOrInsert(['kode' => '32.17'], ['nama' => 'KABUPATEN BANDUNG BARAT']);
    $npsn = '99'.str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
    DB::table('schools')->insert([
        'npsn' => $npsn,
        'name' => 'SMA NEGERI UJI LOGO',
        'school_level' => 'sma',
        'school_status' => 'negeri',
        'province_id' => '32',
        'city_id' => '32.17',
        'address' => 'JL. UJI LOGO NO. 1',
    ]);

    $response = $this->actingAs($user)->post(route('panel.community.store'), [
        'subtype' => 'school_sma',
        'npsn' => $npsn,
        'name' => 'SMA NEGERI UJI LOGO',
        'province_id' => '32',
        'city_id' => '32.17',
        'contact_person' => 'Pembina Basket',
        'contact_phone' => '081234567890',
        'contact_email' => 'resmi-logo-test@sman-uji.sch.id',
        'logo' => UploadedFile::fake()->image('school-logo.png', 200, 200),
    ]);

    $response->assertRedirect();

    $community = Community::where('npsn', $npsn)->first();
    expect($community)->not->toBeNull()
        ->and($community->logo)->not->toBeNull()
        ->and($community->logo)->toStartWith('community_logos/')
        ->and($community->logo)->not->toContain('.tmp');

    Storage::disk('public')->assertExists($community->logo);
});

test('non-school community creation stores uploaded logo in public community_logos disk', function (): void {
    Storage::fake('public');

    $role = Role::firstOrCreate(['name' => 'member', 'guard_name' => 'web'], ['panel_access' => 'external']);
    Role::firstOrCreate(['name' => 'community_manager', 'guard_name' => 'web'], ['panel_access' => 'external']);
    $user = User::factory()->create(['is_active' => true]);
    $user->assignRole($role);

    DB::table('wilayah')->updateOrInsert(['kode' => '32'], ['nama' => 'JAWA BARAT']);
    DB::table('wilayah')->updateOrInsert(['kode' => '32.17'], ['nama' => 'KABUPATEN BANDUNG BARAT']);

    $clubName = 'Klub Uji Logo '.random_int(1000, 9999);

    $response = $this->actingAs($user)->post(route('panel.community.store'), [
        'subtype' => 'club',
        'name' => $clubName,
        'province_id' => '32',
        'city_id' => '32.17',
        'contact_person' => 'Manajer Klub',
        'contact_phone' => '081234567891',
        'contact_email' => 'klub-uji-logo@example.com',
        'logo' => UploadedFile::fake()->image('club-logo.png', 200, 200),
    ]);

    $response->assertRedirect();

    $community = Community::where('name', $clubName)->first();
    expect($community)->not->toBeNull()
        ->and($community->logo)->not->toBeNull()
        ->and($community->logo)->toStartWith('community_logos/')
        ->and($community->logo)->not->toContain('.tmp');

    Storage::disk('public')->assertExists($community->logo);
});

test('school registration page shows missing logo upload form and allows uploading logo', function (): void {
    Storage::fake('public');

    $role = Role::firstOrCreate(['name' => 'member', 'guard_name' => 'web'], ['panel_access' => 'external']);
    $owner = User::factory()->create(['is_active' => true]);
    $owner->assignRole($role);
    $otherUser = User::factory()->create(['is_active' => true]);
    $otherUser->assignRole($role);

    $npsn = '88'.str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
    $community = Community::create([
        'name' => 'SMAN UJI HALAMAN KEWENANGAN',
        'slug' => 'sman-uji-halaman-kewenangan-'.$npsn,
        'subtype' => 'school',
        'npsn' => $npsn,
        'logo' => 'C:/Temp/phpBROKEN.tmp',
        'status' => 'draft',
        'is_active' => true,
        'contact_email' => 'uji-kewenangan@sman.sch.id',
    ]);

    $registration = SchoolRegistration::create([
        'community_id' => $community->id,
        'user_id' => $owner->id,
        'npsn' => $npsn,
        'contact_email' => 'uji-kewenangan@sman.sch.id',
        'email_hash' => hash('sha256', 'uji-kewenangan@sman.sch.id'),
        'status' => 'pending',
        'admin_review_status' => 'pending',
        'evidence_disk' => 'local',
    ]);

    $this->actingAs($owner)
        ->get(route('panel.school-registrations.show', $registration->id))
        ->assertOk()
        ->assertSee('Logo sekolah belum diunggah atau tidak ditemukan')
        ->assertSee('Unggah Logo Sekolah');

    $this->actingAs($otherUser)
        ->post(route('panel.school-registrations.logo', $registration->id), [
            'logo' => UploadedFile::fake()->image('unauthorized.png', 120, 120),
        ])
        ->assertNotFound();

    $this->actingAs($owner)
        ->post(route('panel.school-registrations.logo', $registration->id), [
            'logo' => UploadedFile::fake()->image('school-reupload.png', 200, 200),
        ])
        ->assertRedirect();

    $community->refresh();
    expect($community->logo)->not->toBeNull()
        ->and($community->logo)->toStartWith('community_logos/')
        ->and($community->logo)->not->toContain('.tmp');

    Storage::disk('public')->assertExists($community->logo);

    $this->actingAs($owner)
        ->get(route('panel.school-registrations.show', $registration->id))
        ->assertOk()
        ->assertSee(Storage::url($community->logo))
        ->assertSee('Ganti Logo')
        ->assertDontSee('Logo sekolah belum diunggah atau tidak ditemukan');
});
