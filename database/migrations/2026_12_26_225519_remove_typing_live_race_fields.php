<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('typing_join_requests');
        Schema::table('typing_challenges', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('typing_lesson_passage_id');
            $table->dropColumn(['mode', 'passage_title', 'passage_text', 'duration_seconds', 'attempts_limit', 'starts_at']);
            $table->dropIndex(['passage_hash']);
            $table->dropColumn('passage_hash');
        });
        Schema::table('typing_participants', function (Blueprint $table): void {
            $table->dropUnique(['typing_challenge_id', 'code_hash']);
            $table->dropColumn(['code_hash', 'client_id', 'approved', 'ready_at', 'last_seen_at']);
        });
        Schema::table('typing_attempts', function (Blueprint $table): void {
            $table->index(['typing_participant_id', 'passage_index', 'status']);
            $table->dropUnique(['typing_participant_id', 'number']);
            $table->dropUnique(['typing_participant_id', 'request_key']);
            $table->dropIndex(['status', 'expires_at']);
            $table->dropColumn(['number', 'request_key', 'client_id', 'sequence', 'expires_at']);
            $table->unsignedBigInteger('elapsed_ms')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Removed approval data is intentionally discarded; use a forward migration.
        throw new RuntimeException('The retired live-race schema requires a forward migration.');
    }
};
