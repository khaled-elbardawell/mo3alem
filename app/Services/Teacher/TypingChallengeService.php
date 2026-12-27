<?php

namespace App\Services\Teacher;

use App\Models\Classroom;
use App\Models\TypingAttempt;
use App\Models\TypingChallenge;
use App\Models\TypingLesson;
use App\Models\TypingParticipant;
use App\Models\User;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TypingChallengeService
{
    /** @return array<int, array{title:string,text:string}> */
    public function course(string $language): array
    {
        return TypingLesson::active()->where('language', $language)->ordered()->with(['passages' => fn ($query) => $query->active()->ordered()])->get()
            ->flatMap(fn ($lesson) => $lesson->passages->map(fn ($passage) => [
                'title' => filled($passage->title) ? $lesson->title.' — '.$passage->title : $lesson->title,
                'text' => $passage->content,
            ]))->values()->all();
    }

    /** @param array<string,mixed> $data */
    public function create(User $teacher, array $data): TypingChallenge
    {
        return DB::transaction(function () use ($teacher, $data): TypingChallenge {
            $classroom = Classroom::query()->lockForUpdate()->findOrFail($data['classroom_id']);
            Gate::forUser($teacher)->authorize('update', $classroom);
            $students = $classroom->students()->where('students.teacher_id', $teacher->id)->orderBy('id')->get();
            if ($students->isEmpty() || $students->count() > config('teacher.resource_limits.students_per_classroom')) {
                throw ValidationException::withMessages(['classroom_id' => 'يجب أن يحتوي الصف على طالب واحد إلى 60 طالبًا.']);
            }
            $passages = $this->course($data['language']);
            if ($passages === []) {
                throw ValidationException::withMessages(['language' => 'لا توجد فقرات منشورة لهذه اللغة بعد.']);
            }
            $challenge = TypingChallenge::create([
                'teacher_id' => $teacher->id, 'classroom_id' => $classroom->id, 'classroom_name' => $classroom->name,
                'title' => $data['title'], 'public_code' => Str::upper(Str::random(8)),
                'access_mode' => $data['access_mode'], 'language' => $data['language'], 'passages' => $passages,
                'opens_at' => empty($data['opens_at']) ? null : CarbonImmutable::parse($data['opens_at'])->utc(),
                'closes_at' => empty($data['closes_at']) ? null : CarbonImmutable::parse($data['closes_at'])->utc(),
            ]);
            foreach ($students as $student) {
                $challenge->participants()->create(['student_id' => $student->id, 'name_snapshot' => $student->name,
                    'access_code' => $data['access_mode'] === 'password' ? $this->password() : null]);
            }

            return $challenge;
        });
    }

    public function password(): string
    {
        return Str::upper(Str::random(6));
    }

    public function locked(TypingChallenge $challenge, Closure $callback): mixed
    {
        return DB::transaction(fn () => $callback(TypingChallenge::query()->lockForUpdate()->findOrFail($challenge->id)), 3);
    }

    public function synchronize(TypingChallenge $challenge): TypingChallenge
    {
        return $this->locked($challenge, function (TypingChallenge $locked): TypingChallenge {
            if ($locked->status !== 'closed' && $locked->closes_at?->lessThanOrEqualTo(now())) {
                $this->close($locked);
                $locked->refresh();
            }

            return $locked;
        });
    }

    public function close(TypingChallenge $challenge): void
    {
        $this->locked($challenge, function (TypingChallenge $locked): void {
            $locked->update(['status' => 'closed', 'closed_at' => $locked->closed_at ?? now()]);
            TypingAttempt::whereIn('typing_participant_id', $locked->participants()->select('id'))->where('status', 'active')
                ->update(['status' => 'stopped', 'finished_at' => now('UTC')]);
        });
    }

    public function assertOpen(TypingChallenge $challenge): void
    {
        abort_if($challenge->status !== 'published' || $challenge->closes_at?->lessThanOrEqualTo(now()), 409, 'انتهى التحدّي.');
        abort_if($challenge->opens_at?->greaterThan(now()), 409, 'لم يحن موعد بداية التحدّي بعد.');
    }

    public function participant(Request $request, TypingChallenge $challenge): ?TypingParticipant
    {
        $id = $request->session()->get('typing_participants.'.$challenge->id);

        return $id ? $challenge->participants()->whereKey($id)->where('session_hash', hash('sha256', $request->session()->getId()))->first() : null;
    }

    /** @param array<string,mixed> $data */
    public function join(Request $request, TypingChallenge $challenge, array $data): void
    {
        $this->locked($challenge, function (TypingChallenge $locked) use ($request, $data): void {
            $participant = $locked->participants()->findOrFail($data['participant_id']);
            if ($locked->access_mode === 'password' && ! hash_equals((string) $participant->access_code, (string) ($data['password'] ?? ''))) {
                throw ValidationException::withMessages(['password' => 'كلمة المرور غير صحيحة.']);
            }
            $participant->update(['session_hash' => hash('sha256', $request->session()->getId())]);
            $request->session()->put('typing_participants.'.$locked->id, $participant->id);
        });
    }

    public function rotate(TypingChallenge $challenge, TypingParticipant $participant): void
    {
        $this->locked($challenge, function (TypingChallenge $locked) use ($participant): void {
            abort_unless($locked->access_mode === 'password', 404);
            $locked->participants()->findOrFail($participant->id)->update(['access_code' => $this->password(), 'session_hash' => null]);
        });
    }
}
