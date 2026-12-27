<?php

namespace App\Services\Site;

use App\Models\TypingAttempt;
use App\Models\TypingChallenge;
use App\Models\TypingParticipant;
use App\Services\Teacher\TypingChallengeService;
use Illuminate\Http\Request;

class TypingResultService
{
    public function __construct(private TypingChallengeService $challenges) {}

    public function start(Request $request, TypingChallenge $challenge): void
    {
        $this->challenges->locked($challenge, function (TypingChallenge $locked) use ($request): void {
            $this->challenges->assertOpen($locked);
            $participant = $this->challenges->participant($request, $locked);
            abort_unless($participant, 403, 'اختر اسمك للدخول.');
            $completed = $participant->attempts()->where('status', 'completed')->pluck('passage_index')->all();
            foreach ($locked->passages as $index => $passage) {
                if (! in_array($index, $completed, true)) {
                    $participant->attempts()->firstOrCreate(['passage_index' => $index, 'status' => 'active'], ['starts_at' => now()]);

                    return;
                }
            }
        });
    }

    public function complete(Request $request, TypingChallenge $challenge, TypingAttempt $attempt, string $characters): void
    {
        $this->challenges->locked($challenge, function (TypingChallenge $locked) use ($request, $attempt, $characters): void {
            $participant = $this->challenges->participant($request, $locked);
            abort_unless($participant, 403);
            $attempt = $participant->attempts()->findOrFail($attempt->id);
            if ($attempt->status === 'completed') {
                return;
            }
            $this->challenges->assertOpen($locked);
            abort_unless($attempt->status === 'active', 409, 'هذه الفقرة غير متاحة للحفظ.');
            $text = mb_str_split($locked->passages[$attempt->passage_index]['text']);
            $position = 0;
            $keystrokes = 0;
            foreach (mb_str_split($characters) as $character) {
                if ($position === count($text)) {
                    break;
                }
                $keystrokes++;
                if ($character === $text[$position]) {
                    $position++;
                }
            }
            abort_unless($position === count($text), 422, 'أكمل الفقرة قبل حفظ النتيجة.');
            $attempt->update(['status' => 'completed', 'position' => $position, 'keystrokes' => $keystrokes,
                'finished_at' => now(), 'elapsed_ms' => max(1, (int) round($attempt->starts_at->diffInMilliseconds(now())))]);
        });
    }

    /** @return array<string,mixed> */
    public function attemptPayload(TypingAttempt $attempt): array
    {
        return ['id' => $attempt->id, 'passage_index' => $attempt->passage_index, 'status' => $attempt->status,
            'position' => $attempt->position, 'keystrokes' => $attempt->keystrokes,
            'errors' => $attempt->keystrokes - $attempt->position,
            'accuracy' => $attempt->keystrokes ? round(100 * $attempt->position / $attempt->keystrokes, 2) : 100,
            'elapsed_ms' => $attempt->elapsed_ms, 'starts_at' => $attempt->starts_at->toISOString()];
    }

    /** @return array<int,array<string,mixed>> */
    public function standings(TypingChallenge $challenge): array
    {
        $total = count($challenge->passages);
        $rows = $challenge->participants()->with('attempts')->get()->map(function (TypingParticipant $participant) use ($total): array {
            $completed = $participant->attempts->where('status', 'completed')->sortBy('id')->unique('passage_index');
            $elapsed = (int) $completed->sum('elapsed_ms');
            $keys = (int) $completed->sum('keystrokes');
            $position = (int) $completed->sum('position');

            return ['id' => $participant->id, 'student_id' => $participant->student_id, 'name' => $participant->name_snapshot,
                'completed' => $completed->count(), 'total' => $total, 'progress' => $total ? round(100 * $completed->count() / $total) : 0,
                'completed_indices' => $completed->pluck('passage_index')->sort()->values()->all(),
                'elapsed_ms' => $elapsed, 'accuracy' => $keys ? round(100 * $position / $keys, 2) : null,
                'wpm' => $elapsed ? (int) round(($position / 5) / ($elapsed / 60000)) : 0,
                'finished' => $completed->count() === $total, 'rank' => null];
        })->all();
        usort($rows, fn ($a, $b) => ($b['finished'] <=> $a['finished']) ?: ($b['completed'] <=> $a['completed']) ?: ($a['elapsed_ms'] <=> $b['elapsed_ms']) ?: ($b['accuracy'] <=> $a['accuracy']) ?: ($a['id'] <=> $b['id']));
        $previous = null;
        $rank = null;
        foreach ($rows as $index => &$row) {
            if ($row['finished']) {
                $score = [$row['elapsed_ms'], $row['accuracy']];
                if ($score !== $previous) {
                    $rank = $index + 1;
                }
                $row['rank'] = $rank;
                $previous = $score;
            }
        }
        unset($row);

        return $rows;
    }

    /** @return array<string,mixed> */
    public function studentState(Request $request, TypingChallenge $challenge): array
    {
        $participant = $this->challenges->participant($request, $challenge);
        $payload = ['server_now' => now()->toISOString(), 'status' => $challenge->status, 'opens_at' => $challenge->opens_at?->toISOString(),
            'closes_at' => $challenge->closes_at?->toISOString(), 'total' => count($challenge->passages), 'participant' => null, 'attempt' => null];
        if (! $participant) {
            return $payload;
        }
        $summary = collect($this->standings($challenge))->firstWhere('id', $participant->id);
        $payload['participant'] = $summary;
        $attempt = $participant->attempts()->where('status', 'active')->oldest('id')->first();
        if ($attempt) {
            $payload['attempt'] = [...$this->attemptPayload($attempt),
                'passage' => $challenge->passages[$attempt->passage_index],
                'complete_url' => route('typing.play.complete', [$challenge->public_code, $attempt])];
        }

        return $payload;
    }
}
