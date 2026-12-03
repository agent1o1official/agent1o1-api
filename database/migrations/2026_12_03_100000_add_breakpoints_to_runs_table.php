<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A manual run started from the editor can stop before chosen steps
     * (`breakpoints`, a list of node keys) or before every step
     * (`step_through`), so the person debugging can look at what each step is
     * about to receive: see `App\Services\Workflows\Engine\Breakpoints`.
     */
    public function up(): void
    {
        Schema::table('runs', function (Blueprint $table) {
            $table->json('breakpoints')->nullable()->after('entry_node_key');
            $table->boolean('step_through')->default(false)->after('breakpoints');
        });
    }

    public function down(): void
    {
        Schema::table('runs', function (Blueprint $table) {
            $table->dropColumn(['breakpoints', 'step_through']);
        });
    }
};
