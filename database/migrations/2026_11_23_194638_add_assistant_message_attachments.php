<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Files a member sends to their assistant with a message. They are stored as
 * artifacts, like an agent chat's, and tied to the message they came with.
 * A message sent while a reply is still running is queued, so the queue row
 * remembers the files until it becomes a real message.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('artifacts', function (Blueprint $table) {
            $table->foreignUuid('assistant_message_id')->nullable()->after('assistant_session_id')->constrained('assistant_messages')->nullOnDelete();
        });

        Schema::table('assistant_queued_inputs', function (Blueprint $table) {
            $table->json('attachment_ids')->nullable()->after('content');
        });
    }

    public function down(): void
    {
        Schema::table('assistant_queued_inputs', function (Blueprint $table) {
            $table->dropColumn('attachment_ids');
        });

        Schema::table('artifacts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('assistant_message_id');
        });
    }
};
