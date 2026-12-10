<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ties the packages' tables to tables only this app has. A package knows
 * `users` and `workspaces`; folders, plans, super admins, connector
 * credentials and triggers are the app's, so their keys are added here.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('model_catalog', function (Blueprint $table) {
            $table->foreign('min_plan_id')->references('id')->on('plans')->nullOnDelete();
        });

        Schema::table('ai_provider_settings', function (Blueprint $table) {
            $table->foreign('updated_by')->references('id')->on('super_admins')->nullOnDelete();
        });

        Schema::table('workflows', function (Blueprint $table) {
            $table->foreign('folder_id')->references('id')->on('folders')->nullOnDelete();
        });

        Schema::table('agents', function (Blueprint $table) {
            $table->foreign('folder_id')->references('id')->on('folders')->nullOnDelete();
        });

        Schema::table('skill_sources', function (Blueprint $table) {
            $table->foreign('connector_credential_id')->references('id')->on('connector_credentials')->nullOnDelete();
        });

        Schema::table('knowledge_sources', function (Blueprint $table) {
            $table->foreign('connector_credential_id')->references('id')->on('connector_credentials')->nullOnDelete();
        });

        // The trigger that started a session, when one did.
        Schema::table('agent_sessions', function (Blueprint $table) {
            $table->foreignUuid('trigger_id')->nullable()->after('origin')->constrained()->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('agent_sessions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('trigger_id');
        });

        Schema::table('knowledge_sources', function (Blueprint $table) {
            $table->dropForeign(['connector_credential_id']);
        });

        Schema::table('skill_sources', function (Blueprint $table) {
            $table->dropForeign(['connector_credential_id']);
        });

        Schema::table('agents', function (Blueprint $table) {
            $table->dropForeign(['folder_id']);
        });

        Schema::table('workflows', function (Blueprint $table) {
            $table->dropForeign(['folder_id']);
        });

        Schema::table('ai_provider_settings', function (Blueprint $table) {
            $table->dropForeign(['updated_by']);
        });

        Schema::table('model_catalog', function (Blueprint $table) {
            $table->dropForeign(['min_plan_id']);
        });
    }
};
