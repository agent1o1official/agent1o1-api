<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A public link to one run's result: "here's what my workflow did",
     * opened by anyone with the link, no sign-in. One per run: sharing again
     * after revoking gives the same row a new token, so an old link never
     * comes back to life.
     */
    public function up(): void
    {
        Schema::create('run_shares', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('run_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('token', 64)->unique();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            // What the link shows. The result by default; the input only when
            // asked, since it is more often private.
            $table->boolean('show_input')->default(false);
            $table->boolean('show_output')->default(true);
            $table->boolean('show_steps')->default(true);
            $table->boolean('show_branding')->default(true);
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            // Who took the link down when it wasn't the workspace: a super
            // admin acting on a report, with their reason.
            $table->string('revoked_reason', 500)->nullable();
            $table->unsignedInteger('view_count')->default(0);
            $table->timestamp('last_viewed_at')->nullable();
            $table->timestamps();

            $table->index(['workspace_id', 'revoked_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('run_shares');
    }
};
