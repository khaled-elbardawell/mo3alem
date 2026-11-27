<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('typing_lesson_passages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('typing_lesson_id')->constrained()->cascadeOnDelete();
            $table->string('public_key', 80)->unique();
            $table->string('title', 120)->nullable();
            $table->text('content');
            $table->unsignedInteger('sort_order')->default(0);
            $table->unsignedInteger('content_version')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['typing_lesson_id', 'is_active', 'sort_order'], 'typing_passages_lesson_active_order_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('typing_lesson_passages');
    }
};
