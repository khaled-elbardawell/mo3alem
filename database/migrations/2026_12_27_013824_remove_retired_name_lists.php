<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** SQLite must disable foreign keys while rebuilding the competitions table. */
    public $withinTransaction = false;

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasColumn('competitions', 'saved_wheel_id')) {
            Schema::table('competitions', function (Blueprint $table): void {
                $table->dropConstrainedForeignId('saved_wheel_id');
            });
        }

        if (Schema::hasColumn('competitions', 'sync_source_list')) {
            Schema::table('competitions', function (Blueprint $table): void {
                $table->dropColumn('sync_source_list');
            });
        }

        Schema::dropIfExists('saved_wheel_results');
        Schema::dropIfExists('saved_wheel_names');
        Schema::dropIfExists('saved_wheels');

        foreach (['saved_wheels', 'names_saved'] as $column) {
            if (Schema::hasColumn('daily_metrics', $column)) {
                Schema::table('daily_metrics', function (Blueprint $table) use ($column): void {
                    $table->dropColumn($column);
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        throw new LogicException('Name lists were permanently retired. Restore a backup or use a forward migration.');
    }
};
