<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('agent_office_principals', function (Blueprint $table): void {
            $table->json('continent_audience_accounts')->nullable();
        });
        Schema::create('continent_audiences', function (Blueprint $table) {
            $table->string('account_ref', 64)->primary();
            $table->unsignedBigInteger('count')->nullable();
            $table->char('observed_at', 20)->nullable();
            $table->unsignedBigInteger('target')->nullable();
            $table->string('mode', 8)->default('off');
            $table->boolean('manual_unlocked')->default(false);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('continent_audiences');
        Schema::table('agent_office_principals', function (Blueprint $table): void {
            $table->dropColumn('continent_audience_accounts');
        });
    }
};
