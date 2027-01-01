<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $columnsByTable = [
            'faqs' => ['question', 'answer'],
            'site_settings' => ['privacy_policy'],
            'seo_settings' => ['site_name', 'title', 'description', 'keywords', 'og_title', 'og_description', 'og_image_alt'],
        ];

        foreach ($columnsByTable as $table => $columns) {
            $selectedColumns = ['id', ...$columns];

            if ($table === 'seo_settings') {
                $selectedColumns[] = 'page_key';
            }

            DB::table($table)->select($selectedColumns)->orderBy('id')
                ->chunkById(100, function (Collection $records) use ($table, $columns): void {
                    foreach ($records as $record) {
                        $updates = [];

                        foreach ($columns as $column) {
                            if (! is_string($record->{$column})) {
                                continue;
                            }

                            $value = str_replace("\u{0651}", '', $record->{$column});

                            if ($table === 'faqs') {
                                $value = str_replace('منصاتنا التعليمية', 'منصات تعليمية', $value);
                            }

                            if ($value !== $record->{$column}) {
                                $updates[$column] = $value;
                            }
                        }

                        if ($updates !== []) {
                            DB::table($table)->where('id', $record->id)->update($updates);

                            if ($table === 'seo_settings') {
                                Cache::forget('seo:page:'.$record->page_key);
                            }
                        }
                    }
                });
        }
    }

    /**
     * Original diacritic positions cannot be reconstructed; restore copy with a forward migration.
     */
    public function down(): void {}
};
