<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('typing_challenges', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('classroom_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('typing_lesson_passage_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 120);
            $table->string('classroom_name', 120);
            $table->string('public_code', 8)->unique();
            $table->string('mode', 12);
            $table->string('status', 12)->default('draft');
            $table->string('language', 2);
            $table->string('passage_title', 120);
            $table->text('passage_text');
            $table->char('passage_hash', 64)->index();
            $table->unsignedSmallInteger('duration_seconds');
            $table->unsignedSmallInteger('attempts_limit')->nullable();
            $table->dateTime('opens_at', 3);
            $table->dateTime('closes_at', 3);
            $table->dateTime('starts_at', 3)->nullable();
            $table->dateTime('closed_at', 3)->nullable();
            $table->timestamps(3);
            $table->index(['teacher_id', 'status', 'created_at']);
            $table->index(['status', 'closes_at']);
        });

        Schema::create('typing_participants', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('typing_challenge_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name_snapshot', 120);
            $table->text('access_code')->nullable();
            $table->char('code_hash', 64)->nullable();
            $table->char('session_hash', 64)->nullable();
            $table->uuid('client_id')->nullable();
            $table->boolean('approved')->default(false);
            $table->dateTime('ready_at', 3)->nullable();
            $table->dateTime('last_seen_at', 3)->nullable();
            $table->timestamps(3);
            $table->unique(['typing_challenge_id', 'student_id']);
            $table->unique(['typing_challenge_id', 'code_hash']);
            $table->index(['typing_challenge_id', 'session_hash']);
        });

        Schema::create('typing_join_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('typing_participant_id')->constrained()->cascadeOnDelete();
            $table->char('session_hash', 64);
            $table->string('match_code', 6);
            $table->string('status', 12)->default('pending');
            $table->timestamps(3);
            $table->unique(['typing_participant_id', 'session_hash'], 'typing_join_device_unique');
        });

        Schema::create('typing_attempts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('typing_participant_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('number');
            $table->uuid('request_key');
            $table->uuid('client_id');
            $table->string('status', 12)->default('active');
            $table->unsignedInteger('position')->default(0);
            $table->unsignedInteger('keystrokes')->default(0);
            $table->unsignedInteger('sequence')->default(0);
            $table->unsignedInteger('elapsed_ms')->nullable();
            $table->dateTime('starts_at', 3);
            $table->dateTime('expires_at', 3);
            $table->dateTime('finished_at', 3)->nullable();
            $table->timestamps(3);
            $table->unique(['typing_participant_id', 'number']);
            $table->unique(['typing_participant_id', 'request_key']);
            $table->index(['status', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('typing_attempts');
        Schema::dropIfExists('typing_join_requests');
        Schema::dropIfExists('typing_participants');
        Schema::dropIfExists('typing_challenges');
    }
};
