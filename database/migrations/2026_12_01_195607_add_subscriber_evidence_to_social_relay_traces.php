<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('social_relay_traces', function (Blueprint $table): void {
            // Optional encrypted observation; ACK removes the mailbox payload, not this private monitor trace.
            $table->text('subscriber_verified_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('social_relay_traces', function (Blueprint $table): void {
            $table->dropColumn('subscriber_verified_at');
        });
    }
};
