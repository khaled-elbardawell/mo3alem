<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\General\Controller;
use App\Http\Requests\Teacher\AttachStudentRequest;
use App\Models\Classroom;
use App\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ClassroomStudentController extends Controller
{
    public function store(AttachStudentRequest $request, Classroom $classroom): RedirectResponse
    {
        DB::transaction(function () use ($request, $classroom): void {
            $classroom->assertStudentCapacity(0, 'student_id');
            $studentId = (int) $request->validated('student_id');
            if (! $classroom->students()->whereKey($studentId)->exists()) {
                $classroom->assertStudentCapacity(1, 'student_id');
                $classroom->students()->syncWithoutDetaching([$studentId => ['teacher_id' => $request->user()->id]]);
            }
        });

        return back()->with('status', 'أُضيف الطالب إلى الصف.');
    }

    public function destroy(Request $request, Classroom $classroom, Student $student): RedirectResponse|JsonResponse
    {
        Gate::authorize('update', $classroom);
        Gate::authorize('view', $student);
        $classroom->students()->detach($student->id);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'أُزيل الطالب من الصف.']);
        }

        return back()->with('status', 'أُزيل الطالب من الصف.');
    }
}
