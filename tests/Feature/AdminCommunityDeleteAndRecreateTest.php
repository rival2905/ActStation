<?php

declare(strict_types=1);

use App\Contracts\EmailDelivery;
use App\Models\User;
use App\Modules\Community\Models\Community;
use App\Modules\Community\Models\CommunityAthlete;
use App\Modules\Community\Models\CommunityOfficial;
use App\Modules\Community\Models\SchoolRegistration;
use App\Modules\Event\Models\Event;
use App\Modules\Event\Models\EventCategory;
use App\Modules\Event\Models\EventParticipant;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(DatabaseTransactions::class);

test('deleting a school community from admin cleans up everything and lets the same user re-register the same school cleanly', function (): void {
    $emailMock = Mockery::mock(EmailDelivery::class);
    $emailMock->shouldReceive('send')->andReturnNull();
    app()->instance(EmailDelivery::class, $emailMock);

    $adminRole = Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web'], ['panel_access' => 'internal']);
    $deletePerm = Permission::firstOrCreate(['name' => 'community.delete', 'guard_name' => 'web']);
    $adminRole->givePermissionTo($deletePerm);
    $memberRole = Role::firstOrCreate(['name' => 'member', 'guard_name' => 'web'], ['panel_access' => 'external']);
    $managerRole = Role::firstOrCreate(['name' => 'community_manager', 'guard_name' => 'web'], ['panel_access' => 'external']);

    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole($adminRole);

    $user = User::factory()->create(['is_active' => true]);
    $user->assignRole([$memberRole, $managerRole]);

    $athlete = User::factory()->create(['is_active' => true]);
    $athlete->assignRole($memberRole);

    DB::table('wilayah')->updateOrInsert(['kode' => '32'], ['nama' => 'JAWA BARAT']);
    DB::table('wilayah')->updateOrInsert(['kode' => '32.17'], ['nama' => 'KABUPATEN BANDUNG BARAT']);
    $npsn = '77'.str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
    DB::table('schools')->insert([
        'npsn' => $npsn,
        'name' => 'SMAN UJI HAPUS ULANG',
        'school_level' => 'sma',
        'school_status' => 'negeri',
        'province_id' => '32',
        'city_id' => '32.17',
        'address' => 'JL. UJI HAPUS',
    ]);

    $community = Community::create([
        'name' => 'SMAN UJI HAPUS ULANG',
        'slug' => 'sman-uji-hapus-ulang-'.$npsn,
        'subtype' => 'school',
        'npsn' => $npsn,
        'province_id' => '32',
        'city_id' => '32.17',
        'contact_person' => $user->name,
        'contact_phone' => '081234567890',
        'contact_email' => 'uji-hapus@sman.sch.id',
        'status' => 'draft',
        'is_active' => true,
    ]);

    CommunityOfficial::create([
        'community_id' => $community->id,
        'user_id' => $user->id,
        'position' => 'manager',
        'status' => 'active',
        'started_at' => today(),
    ]);

    SchoolRegistration::create([
        'community_id' => $community->id,
        'user_id' => $user->id,
        'npsn' => $npsn,
        'contact_email' => 'uji-hapus@sman.sch.id',
        'email_hash' => hash('sha256', 'uji-hapus@sman.sch.id'),
        'status' => 'pending',
        'admin_review_status' => 'pending',
        'evidence_disk' => 'local',
    ]);

    CommunityAthlete::create([
        'community_id' => $community->id,
        'user_id' => $athlete->id,
        'initiated_by' => 'community',
        'status' => 'active',
        'joined_at' => today(),
    ]);

    // Admin deletes the community
    $this->actingAs($admin)
        ->delete(route('admin.communities.destroy', $community))
        ->assertRedirect(route('admin.communities.index'));

    $deleted = Community::withTrashed()->find($community->id);
    expect($deleted->trashed())->toBeTrue()
        ->and($deleted->npsn)->toBeNull()
        ->and($deleted->slug)->toContain('-del-'.$community->id.'-')
        ->and($user->fresh()->hasRole('community_manager'))->toBeFalse()
        ->and($user->fresh()->hasRole('member'))->toBeTrue();

    // Same user is NOT trapped in redirect loop and can open /panel/community/create
    $this->actingAs($user)
        ->get(route('panel.community.create'))
        ->assertOk();

    // Same user can re-register the exact same school & NPSN from scratch
    $this->actingAs($user)
        ->post(route('panel.community.store'), [
            'subtype' => 'school_sma',
            'npsn' => $npsn,
            'name' => 'SMAN UJI HAPUS ULANG',
            'province_id' => '32',
            'city_id' => '32.17',
            'contact_person' => $user->name,
            'contact_phone' => '081234567890',
            'contact_email' => 'uji-hapus-baru@sman.sch.id',
        ])
        ->assertRedirect();

    $recreated = Community::where('npsn', $npsn)->first();
    expect($recreated)->not->toBeNull()
        ->and($recreated->id)->not->toBe($community->id)
        ->and($recreated->is_active)->toBeTrue();
});

test('admin cannot delete a community that still has active registered event teams', function (): void {
    $adminRole = Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web'], ['panel_access' => 'internal']);
    $deletePerm = Permission::firstOrCreate(['name' => 'community.delete', 'guard_name' => 'web']);
    $adminRole->givePermissionTo($deletePerm);

    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole($adminRole);

    $community = Community::create([
        'name' => 'Klub Aktif Turnamen',
        'slug' => 'klub-aktif-turnamen-'.random_int(1000, 9999),
        'subtype' => 'club',
        'status' => 'verified',
        'is_active' => true,
    ]);

    $event = Event::factory()->create();
    $category = EventCategory::factory()->create(['event_id' => $event->id]);

    EventParticipant::withoutEvents(function () use ($event, $category, $community, $admin): void {
        EventParticipant::create([
            'event_id' => $event->id,
            'event_category_id' => $category->id,
            'registrant_type' => 'community',
            'community_id' => $community->id,
            'user_id' => $admin->id,
            'team_name' => 'Tim Aktif',
            'status' => 'confirmed',
            'registered_at' => now(),
        ]);
    });

    $this->actingAs($admin)
        ->delete(route('admin.communities.destroy', $community))
        ->assertRedirect(route('admin.communities.index'))
        ->assertSessionHas('error');

    expect(Community::find($community->id))->not->toBeNull();
});
