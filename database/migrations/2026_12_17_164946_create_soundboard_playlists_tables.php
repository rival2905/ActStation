<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('soundboard_playlists', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('sport_category_id')
                ->nullable()
                ->constrained('sport_categories')
                ->nullOnDelete();
            $table->string('name', 120);
            $table->string('description', 300)->nullable();
            $table->string('accent_color', 20)->default('primary');
            $table->unsignedBigInteger('total_play_seconds')->default(0);
            $table->unsignedInteger('play_count')->default(0);
            $table->timestamp('last_played_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'sport_category_id'], 'sb_pl_user_sport');
        });

        Schema::create('soundboard_playlist_tracks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('soundboard_playlist_id')
                ->constrained('soundboard_playlists')
                ->cascadeOnDelete();
            $table->foreignId('soundboard_track_id')
                ->constrained('soundboard_tracks')
                ->cascadeOnDelete();
            $table->string('custom_label', 150)->nullable();
            $table->string('custom_hotkey', 10)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['soundboard_playlist_id', 'soundboard_track_id'], 'sb_pl_track_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('soundboard_playlist_tracks');
        Schema::dropIfExists('soundboard_playlists');
    }
};
