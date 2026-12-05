<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Counts saves of a workflow's draft graph, so the editor can send the
 * version it last loaded and a save made from a stale copy (another tab,
 * a colleague, the builder) is refused instead of silently overwriting.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('workflows', function (Blueprint $table) {
            $table->unsignedInteger('graph_version')->default(0)->after('has_unpublished_changes');
        });
    }

    public function down(): void
    {
        Schema::table('workflows', function (Blueprint $table) {
            $table->dropColumn('graph_version');
        });
    }
};
