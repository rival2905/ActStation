<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('soundboard_categories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sport_category_id')
                ->nullable()
                ->constrained('sport_categories')
                ->nullOnDelete();
            $table->string('name', 120);
            $table->string('slug', 140)->unique();
            $table->string('description', 500)->nullable();
            $table->string('accent_color', 20)->default('primary');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['sport_category_id', 'is_active', 'sort_order'], 'sb_cat_sport_active_order');
        });

        Schema::create('soundboard_tracks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('soundboard_category_id')
                ->constrained('soundboard_categories')
                ->cascadeOnDelete();
            $table->string('title', 150);
            $table->string('hotkey', 10)->nullable();
            $table->string('audio_path', 255);
            $table->unsignedSmallInteger('duration_seconds')->nullable();
            $table->unsignedInteger('file_size_bytes')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['soundboard_category_id', 'is_active', 'sort_order'], 'sb_track_cat_active_order');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('soundboard_tracks');
        Schema::dropIfExists('soundboard_categories');
    }
};
