<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('weddings', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignId('owner_id')->constrained('users');
            $t->string('name');
            $t->date('date')->nullable();
            $t->string('status')->default('draft');
            $t->json('details');
            $t->string('slug')->unique();
            $t->boolean('published')->default(false);
            $t->string('suspension')->nullable();
            $t->timestamp('archived_at')->nullable();
            $t->unsignedInteger('revision')->default(1);
            $t->timestamps();
        });
        Schema::create('wedding_members', function (Blueprint $t) {
            $t->id();
            $t->foreignUuid('wedding_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained('users');
            $t->string('role');
            $t->string('scope')->nullable();
            $t->timestamp('accepted_at')->nullable();
            $t->unique(['wedding_id', 'user_id']);
            $t->timestamps();
        });
        Schema::create('wedding_templates', function (Blueprint $t) {
            $t->id();
            $t->string('kind')->index();
            $t->string('name');
            $t->boolean('active')->default(true);
            $t->boolean('is_default')->default(false);
            $t->unsignedInteger('version')->default(1);
            $t->json('data');
            $t->unsignedBigInteger('clicks')->default(0);
            $t->timestamps();
        });
        Schema::create('wedding_items', function (Blueprint $t) {
            $t->id();
            $t->foreignUuid('wedding_id')->constrained()->cascadeOnDelete();
            $t->string('kind');
            $t->index(['wedding_id', 'kind']);
            $t->foreignId('creator_id')->constrained('users');
            $t->foreignId('template_id')->nullable()->constrained('wedding_templates');
            $t->string('name');
            $t->json('data');
            $t->string('pass', 64)->nullable()->unique();
            $t->string('attachment')->nullable();
            $t->softDeletes();
            $t->timestamps();
        });
        Schema::create('wedding_partners', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users');
            $t->string('kind');
            $t->unique(['user_id', 'kind']);
            $t->string('name');
            $t->json('data');
            $t->string('status')->default('pending');
            $t->string('reason')->nullable();
            $t->timestamps();
        });
        Schema::create('wedding_inquiries', function (Blueprint $t) {
            $t->id();
            $t->foreignId('partner_id')->constrained('wedding_partners');
            $t->foreignUuid('wedding_id')->constrained()->cascadeOnDelete();
            $t->date('date');
            $t->text('message');
            $t->text('offer')->nullable();
            $t->unsignedBigInteger('price')->nullable();
            $t->string('status')->default('requested');
            $t->timestamps();
        });
        Schema::create('wedding_logs', function (Blueprint $t) {
            $t->id();
            $t->uuid('wedding_id')->nullable()->index();
            $t->unsignedBigInteger('actor_id')->nullable();
            $t->string('action');
            $t->string('reason')->nullable();
            $t->timestamp('created_at');
        });
        $add = function (string $kind, string $name, array $data, bool $default = false) {
            return DB::table('wedding_templates')->insertGetId(['kind' => $kind, 'name' => $name, 'data' => json_encode($data, JSON_THROW_ON_ERROR), 'active' => true, 'is_default' => $default, 'created_at' => now(), 'updated_at' => now()]);
        };
        $products = [];
        foreach ([
            'Perlengkapan ibadah' => ['Mukena' => 194000, 'Sajadah couple' => 233000, 'Tasbih digital' => 99800],
            'Perawatan tubuh' => ['Parfum' => 150000, 'Body lotion' => 95000],
            'Peralatan mandi' => ['Handuk' => 80000, 'Sampo' => 50000],
            'Busana' => ['Batik' => 250000, 'Sepatu' => 300000],
            'Aksesori' => ['Dompet' => 150000, 'Tas' => 350000],
            'Dekorasi' => ['Kotak seserahan' => 65000],
        ] as $category => $list) {
            $add('category', $category, []);
            foreach ($list as $name => $price) {
                $products[] = $add('product', $name, ['category' => $category, 'price' => $price, 'qty' => 1]);
            }
        }
        $add('package', 'Pilihan awal', ['products' => $products], true);
        $add('package', 'Ringkas', ['products' => array_slice($products, 3, 5)]);
        foreach (['Tentukan anggaran' => -180, 'Pilih lokasi acara' => -150, 'Bandingkan penawaran vendor' => -120, 'Lengkapi administrasi' => -90, 'Susun daftar tamu' => -60, 'Bagikan undangan' => -30, 'Konfirmasi jumlah tamu' => -14, 'Rapat teknis' => -7, 'Periksa perlengkapan' => -1, 'Evaluasi dan pelunasan' => 7] as $name => $offset) {
            $add('task', $name, ['offset' => $offset]);
        }
        foreach (['Identitas pasangan', 'Berkas pencatatan pernikahan', 'Kontrak lokasi'] as $name) {
            $add('document', $name, []);
        }
        foreach (['Pembukaan' => '09:00', 'Prosesi utama' => '09:15', 'Foto keluarga' => '10:00'] as $name => $time) {
            $add('run', $name, ['time' => $time, 'minutes' => 15]);
        }
        foreach (['Konsumsi' => 40, 'Lokasi dan dekorasi' => 25, 'Busana dan rias' => 10, 'Dokumentasi' => 10, 'Cadangan' => 10, 'Lainnya' => 5] as $name => $percent) {
            $add('budget', $name, ['percent' => $percent]);
        }
        $add('theme', 'Kebun senja', ['color' => '#285b50']);
        $add('theme', 'Mawar', ['color' => '#893e54']);
        $add('theme', 'Midnight', ['color' => '#233454']);
        $permission = Permission::findOrCreate('wedding.manage', 'web');
        Role::where('guard_name', 'web')->whereIn('name', ['admin', 'superadmin'])->get()->each(fn ($role) => $role->givePermissionTo($permission));
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        foreach (['wedding_logs', 'wedding_inquiries', 'wedding_partners', 'wedding_items', 'wedding_templates', 'wedding_members', 'weddings'] as $table) {
            Schema::dropIfExists($table);
        }
        Permission::where(['name' => 'wedding.manage', 'guard_name' => 'web'])->first()?->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
