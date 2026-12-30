<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wedding_settings', function (Blueprint $t) {
            $t->id();
            $t->boolean('creation')->default(true);
            $t->boolean('publishing')->default(true);
            $t->boolean('registration')->default(true);
            $t->boolean('reminders')->default(false);
            $t->unsignedSmallInteger('team_limit')->default(30);
            $t->timestamps();
        });
        DB::table('wedding_settings')->insert(['id' => 1]);
        Schema::create('wedding_tickets', function (Blueprint $t) {
            $t->id();
            $t->foreignUuid('wedding_id')->constrained()->cascadeOnDelete();
            $t->text('message');
            $t->text('reply')->nullable();
            $t->timestamps();
        });
        Schema::create('wedding_reminders', function (Blueprint $t) {
            $t->id();
            $t->foreignUuid('wedding_id')->constrained()->cascadeOnDelete();
            $t->date('day');
            $t->unique(['wedding_id', 'day']);
            $t->string('status')->default('processing');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['wedding_reminders', 'wedding_tickets', 'wedding_settings'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
