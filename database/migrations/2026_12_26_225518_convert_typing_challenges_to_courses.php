<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('typing_challenges')->orderBy('id')->each(function (object $challenge): void {
            $passages = [['title' => $challenge->passage_title, 'text' => $challenge->passage_text]];
            $hasAttempts = DB::table('typing_attempts')->whereIn('typing_participant_id', DB::table('typing_participants')->where('typing_challenge_id', $challenge->id)->select('id'))->exists();
            if (! $hasAttempts) {
                $course = DB::table('typing_lesson_passages as p')->join('typing_lessons as l', 'l.id', '=', 'p.typing_lesson_id')
                    ->where('l.language', $challenge->language)->where('l.is_active', true)->where('p.is_active', true)
                    ->whereNull('l.deleted_at')->whereNull('p.deleted_at')->orderBy('l.sort_order')->orderBy('l.id')->orderBy('p.sort_order')->orderBy('p.id')
                    ->get(['l.title as lesson_title', 'p.title', 'p.content'])->map(fn (object $passage): array => [
                        'title' => filled($passage->title) ? $passage->lesson_title.' — '.$passage->title : $passage->lesson_title,
                        'text' => $passage->content,
                    ])->all();
                if ($course !== []) {
                    $passages = $course;
                }
            }
            DB::table('typing_challenges')->where('id', $challenge->id)->update([
                'access_mode' => $challenge->mode === 'open' ? 'password' : 'name',
                'passages' => json_encode($passages, JSON_UNESCAPED_UNICODE),
                'status' => $challenge->status === 'closed' ? 'closed' : 'published',
            ]);
            DB::table('typing_participants')->where('typing_challenge_id', $challenge->id)->orderBy('id')->each(function (object $participant) use ($challenge): void {
                DB::table('typing_participants')->where('id', $participant->id)->update([
                    'access_code' => $challenge->mode === 'open' ? Crypt::encryptString(Str::upper(Str::random(6))) : null,
                    'session_hash' => null,
                ]);
            });
        });
        DB::table('typing_attempts')->where('status', 'active')->update(['status' => 'stopped', 'finished_at' => now('UTC')]);
    }

    public function down(): void
    {
        // The retired live-room workflow cannot be reconstructed from course participation.
        throw new RuntimeException('This data conversion requires a forward migration to reverse.');
    }
};
