<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('continent_recaps', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->char('observed_at', 20)->nullable();
            $table->unsignedBigInteger('total')->nullable();
            $table->json('by_platform')->nullable();
        });
        DB::table('continent_recaps')->insert(['id' => 1]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('continent_recaps');
    }
};
