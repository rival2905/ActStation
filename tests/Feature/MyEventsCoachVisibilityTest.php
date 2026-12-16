<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Community\Models\Community;
use App\Modules\Community\Models\CommunityAthlete;
use App\Modules\Community\Models\SportsPersonnelRole;
use App\Modules\Event\Models\Event;
use App\Modules\Event\Models\EventCategory;
use App\Modules\Event\Models\RegistrationDraft;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

uses(DatabaseTransactions::class);

test('my-events displays draft tournament and role badge for coach and draft owner without athlete doc requirements', function (): void {
    $memberRole = Role::firstOrCreate(['name' => 'member', 'guard_name' => 'web'], ['panel_access' => 'external']);
    $user = User::factory()->create(['is_active' => true]);
    $user->assignRole($memberRole);

    $community = Community::factory()->create(['subtype' => 'school', 'is_active' => true]);
    $coachRole = SportsPersonnelRole::firstOrCreate(['code' => 'coach'], ['name' => 'Coach', 'is_active' => true, 'sort_order' => 1]);
    $event = Event::factory()->create(['status' => 'published', 'registration_open' => true, 'title' => 'Kejuaraan Basket KBB Uji']);
    $category = EventCategory::factory()->create(['event_id' => $event->id, 'name' => 'Pelajar SMA Putra']);

    $draft = RegistrationDraft::create([
        'id' => (string) Str::uuid(),
        'event_id' => $event->id,
        'community_id' => $community->id,
        'user_id' => $user->id,
        'event_category_id' => $category->id,
        'revision' => 1,
        'payload' => [
            'team_name' => 'SMAN 1 CIPEUNDEUY',
            'members' => [],
            'personnel' => [
                ['user_id' => $user->id, 'role_id' => $coachRole->id],
            ],
        ],
    ]);

    $this->actingAs($user)
        ->get(route('my-events.index'))
        ->assertOk()
        ->assertSee('Kejuaraan Basket KBB Uji')
        ->assertSee('SMAN 1 CIPEUNDEUY')
        ->assertSee('Coach')
        ->assertSee('Lanjutkan Pendaftaran Tim')
        ->assertSee('Foto Lisensi Pelatih (Opsional)')
        ->assertDontSee('Kelengkapan Berkas Atlet Anda');

    Storage::fake('local');
    $licenseImage = UploadedFile::fake()->image('lisensi-coach.png', 300, 300);

    $this->actingAs($user)
        ->post(route('my-events.personnel-license.upload', [$draft->id, $coachRole->id]), [
            'license' => $licenseImage,
        ])
        ->assertRedirect(route('my-events.index'))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success');

    $fresh = $draft->fresh();
    expect($fresh->revision)->toBe(2)
        ->and($fresh->files['personnel_licenses'][$user->id][$coachRole->id]['name'] ?? null)->toBe('lisensi-coach.png')
        ->and(Storage::disk('local')->exists($fresh->files['personnel_licenses'][$user->id][$coachRole->id]['staged_path']))->toBeTrue();
});

test('my-events notifies pending athlete to contact team registrant with whatsapp link until approved', function (): void {
    $memberRole = Role::firstOrCreate(['name' => 'member', 'guard_name' => 'web'], ['panel_access' => 'external']);
    $registrant = User::factory()->create([
        'name' => 'Pak Budi Pembina',
        'phone_number' => '081234567890',
        'is_active' => true,
    ]);
    $athlete = User::factory()->create(['is_active' => true]);
    $athlete->assignRole($memberRole);

    $community = Community::factory()->create(['subtype' => 'school', 'is_active' => true]);
    $membership = CommunityAthlete::create([
        'community_id' => $community->id,
        'user_id' => $athlete->id,
        'status' => 'pending',
        'joined_at' => now(),
    ]);

    $event = Event::factory()->create(['status' => 'published', 'registration_open' => true, 'title' => 'Kejuaraan Pelajar KBB']);
    $category = EventCategory::factory()->create(['event_id' => $event->id, 'name' => 'SMA Putra']);

    RegistrationDraft::create([
        'id' => (string) Str::uuid(),
        'event_id' => $event->id,
        'community_id' => $community->id,
        'user_id' => $registrant->id,
        'event_category_id' => $category->id,
        'revision' => 1,
        'payload' => [
            'team_name' => 'SMAN 1 CIPEUNDEUY',
            'contact_person' => 'Pak Budi Pembina',
            'contact_phone' => '081234567890',
            'members' => [
                ['user_id' => $athlete->id],
            ],
            'personnel' => [],
        ],
    ]);

    $this->actingAs($athlete)
        ->get(route('my-events.index'))
        ->assertOk()
        ->assertSee('Menunggu ACC Masuk Tim')
        ->assertSee('Pak Budi Pembina')
        ->assertSee('081234567890')
        ->assertSee('Setujui Masuk Tim')
        ->assertSee('https://wa.me/6281234567890', false);

    $membership->update(['status' => 'active']);

    $this->actingAs($athlete)
        ->get(route('my-events.index'))
        ->assertOk()
        ->assertDontSee('Menunggu ACC Masuk Tim');
});
