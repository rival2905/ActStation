<?php

declare(strict_types=1);

use App\Contracts\EmailDelivery;
use App\Models\User;
use App\Modules\Community\Models\Community;
use App\Modules\Community\Models\SchoolRegistration;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;

uses(DatabaseTransactions::class);

beforeEach(function (): void {
    Http::preventStrayRequests();
    $this->spy(EmailDelivery::class);
    $this->memberRole = Role::firstOrCreate(['name' => 'member', 'guard_name' => 'web'], ['panel_access' => 'external']);
});

test('pending school owner can update official email inline and sees persistent unverified warning until verified', function (): void {
    $owner = User::factory()->create(['is_active' => true]);
    $owner->assignRole($this->memberRole);
    $stranger = User::factory()->create(['is_active' => true]);
    $stranger->assignRole($this->memberRole);

    $npsn = (string) random_int(70000000, 79999999);
    $school = Community::factory()->create([
        'subtype' => 'school',
        'npsn' => $npsn,
        'contact_email' => 'lama@sekolah.sch.id',
        'is_active' => true,
        'status' => 'draft',
    ]);

    $registration = SchoolRegistration::create([
        'user_id' => $owner->id,
        'community_id' => $school->id,
        'npsn' => $npsn,
        'contact_email' => 'lama@sekolah.sch.id',
        'email_hash' => hash('sha256', 'lama@sekolah.sch.id'),
        'email_token_hash' => hash('sha256', 'initial-token'),
        'expires_at' => now()->addHour(),
        'status' => 'pending',
        'admin_review_status' => 'pending',
    ]);

    $showUrl = route('panel.school-registrations.show', $registration->id);

    // Show page displays unverified warning + inline Ubah Email + soft-gate CTA
    $this->actingAs($owner)
        ->get($showUrl)
        ->assertOk()
        ->assertSee('Email resmi sekolah belum diverifikasi')
        ->assertSee('Ubah Email')
        ->assertSee('Lanjut Siapkan Tim &amp; Turnamen', false);

    // Other panel pages also display persistent unverified warning
    $this->actingAs($owner)
        ->get(route('panel.community-events.index'))
        ->assertOk()
        ->assertSee('Email resmi sekolah belum diverifikasi')
        ->assertSee('Verifikasi / Ubah Email');

    // Stranger cannot update email
    $this->actingAs($stranger)
        ->put(route('panel.school-registrations.update-email', $registration->id), [
            'contact_email' => 'hacker@example.test',
        ])
        ->assertNotFound();

    // Same email rejected
    $this->actingAs($owner)
        ->from($showUrl)
        ->put(route('panel.school-registrations.update-email', $registration->id), [
            'contact_email' => 'lama@sekolah.sch.id',
        ])
        ->assertSessionHasErrors('contact_email');

    // Valid email update updates both SchoolRegistration and Community
    $this->actingAs($owner)
        ->from($showUrl)
        ->put(route('panel.school-registrations.update-email', $registration->id), [
            'contact_email' => 'baru@sekolah.sch.id',
        ])
        ->assertRedirect($showUrl)
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success');

    expect($registration->fresh()->contact_email)->toBe('baru@sekolah.sch.id')
        ->and($school->fresh()->contact_email)->toBe('baru@sekolah.sch.id')
        ->and($registration->fresh()->email_verified_at)->toBeNull();

    // Once verified, warning disappears
    $registration->update(['email_verified_at' => now()]);
    $this->actingAs($owner)
        ->get($showUrl)
        ->assertOk()
        ->assertDontSee('Email resmi sekolah belum diverifikasi');
});
