<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\AttachStudentRequest;
use App\Models\Classroom;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class ClassroomStudentController extends Controller
{
    public function store(AttachStudentRequest $request, Classroom $classroom): RedirectResponse
    {
        $classroom->students()->syncWithoutDetaching([
            (int) $request->validated('student_id') => ['teacher_id' => $request->user()->id],
        ]);

        return back()->with('status', 'أُضيف الطالب إلى الصف.');
    }

    public function destroy(Classroom $classroom, Student $student): RedirectResponse
    {
        Gate::authorize('update', $classroom);
        Gate::authorize('view', $student);
        $classroom->students()->detach($student->id);

        return back()->with('status', 'أُزيل الطالب من الصف.');
    }
}
