<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * When the "your subscription is ending" reminder went out for a
 * subscription cancelled to end at the close of its period, so
 * `billing:notify-subscription-ending` never sends it twice.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->timestamp('ending_notified_at')->nullable()->after('trial_ending_notified_at');
        });
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropColumn('ending_notified_at');
        });
    }
};
