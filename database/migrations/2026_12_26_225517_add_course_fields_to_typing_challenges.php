<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('typing_challenges', function (Blueprint $table): void {
            $table->string('access_mode', 12)->default('name');
            $table->json('passages')->nullable();
            $table->dateTime('opens_at', 3)->nullable()->change();
            $table->dateTime('closes_at', 3)->nullable()->change();
        });
        Schema::table('typing_attempts', fn (Blueprint $table) => $table->unsignedInteger('passage_index')->default(0));
    }

    public function down(): void
    {
        Schema::table('typing_attempts', fn (Blueprint $table) => $table->dropColumn('passage_index'));
        Schema::table('typing_challenges', fn (Blueprint $table) => $table->dropColumn(['access_mode', 'passages']));
    }
};
