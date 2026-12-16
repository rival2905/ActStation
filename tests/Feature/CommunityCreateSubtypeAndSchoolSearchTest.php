<?php

declare(strict_types=1);

use App\Contracts\SchoolLookup;
use App\Models\User;
use App\Modules\Event\Models\Event;
use App\Modules\Event\Models\EventCategory;
use App\Services\EventRegistrationReturn;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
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
