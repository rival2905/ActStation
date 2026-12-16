<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(DatabaseTransactions::class);

test('admin social relay monitor renders table and supports ajax search, filter, sort, and pagination', function (): void {
    $role = Role::firstOrCreate(['name' => 'relay-monitor-test', 'guard_name' => 'web', 'panel_access' => 'internal']);
    $role->givePermissionTo(Permission::firstOrCreate(['name' => 'setting.email', 'guard_name' => 'web']));

    $operator = User::factory()->create(['is_active' => true]);
    $operator->assignRole($role);

    $now = now()->utc();

    DB::table('social_relay_traces')->insert([
        [
            'account_ref' => 'actstationcontinent',
            'platform' => 'instagram',
            'comment_id' => 'relay-tbl-ig-1',
            'username' => 'budi_ig',
            'comment_text' => Crypt::encryptString('Halo dari Instagram'),
            'commented_at' => $now->copy()->subMinutes(20),
            'status' => 'terjadwal',
            'received_at' => $now->copy()->subMinutes(15),
            'lane' => 'reply_only',
            'reply_text' => Crypt::encryptString('Balasan IG'),
            'scheduled_for' => $now->copy()->addMinutes(10),
            'subscriber_verified_at' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ],
        [
            'account_ref' => 'actstationyoutube',
            'platform' => 'youtube',
            'comment_id' => 'relay-tbl-yt-1',
            'username' => 'citra_yt',
            'comment_text' => Crypt::encryptString('Halo dari YouTube'),
            'commented_at' => $now->copy()->subMinutes(5),
            'status' => 'terkirim',
            'received_at' => $now->copy()->subMinutes(2),
            'lane' => 'reply_only',
            'reply_text' => Crypt::encryptString('Balasan YT'),
            'scheduled_for' => null,
            'subscriber_verified_at' => Crypt::encryptString($now->copy()->subMinutes(3)->format('Y-m-d\TH:i:s\Z')),
            'created_at' => $now,
            'updated_at' => $now,
        ],
    ]);

    // Initial HTML view must render and must not leak subscriber_verified_at or mismatched subscriber label
    $this->actingAs($operator)
        ->get(route('admin.social-relay.index', ['search' => 'relay-tbl-yt-1']))
        ->assertOk()
        ->assertSee('Monitoring Balas Komentar')
        ->assertSee('Halo dari YouTube')
        ->assertSee('Subscriber terverifikasi')
        ->assertDontSee('Status subscriber belum diketahui')
        ->assertDontSee('subscriber_verified_at');

    // AJAX JSON search
    $this->actingAs($operator)
        ->getJson(route('admin.social-relay.index', ['search' => '@budi_ig']))
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.comment_id', 'relay-tbl-ig-1')
        ->assertJsonPath('data.0.platform_label', 'Instagram')
        ->assertJsonPath('data.0.status_label', 'Terjadwal kirim')
        ->assertJsonPath('data.0.lane_label', 'ke: balasan publik');

    // AJAX JSON sort by platform asc & filter
    $this->actingAs($operator)
        ->getJson(route('admin.social-relay.index', [
            'search' => 'relay-tbl-yt-1',
            'platform' => 'youtube',
            'status' => 'terkirim',
            'sort' => 'platform',
            'direction' => 'asc',
        ]))
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.comment_id', 'relay-tbl-yt-1')
        ->assertJsonPath('data.0.subscriber_label', 'Subscriber terverifikasi');
});
