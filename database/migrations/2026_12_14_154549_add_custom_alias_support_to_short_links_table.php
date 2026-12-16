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
        Schema::table('short_links', function (Blueprint $table) {
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        // Never reactivate revoked short links when rolling back.
        DB::table('short_links')->whereNotNull('deleted_at')->delete();

        Schema::table('short_links', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
    }
};
