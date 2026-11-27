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
        Schema::create('typing_lessons', function (Blueprint $table) {
            $table->id();
            $table->string('public_key', 80)->unique();
            $table->string('language', 2);
            $table->string('title', 120);
            $table->string('subtitle', 180);
            $table->string('level', 40);
            $table->unsignedSmallInteger('goal_wpm');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['language', 'is_active', 'sort_order']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('typing_lessons');
    }
};
