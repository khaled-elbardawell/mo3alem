<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\General\Controller;
use App\Http\Requests\Teacher\StudentRequest;
use App\Models\Classroom;
use App\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function store(StudentRequest $request, Classroom $classroom): RedirectResponse|JsonResponse
    {
        $student = DB::transaction(function () use ($request, $classroom): Student {
            $classroom->assertStudentCapacity(1, 'name');
            $student = $request->user()->students()->create($request->validated());
            $classroom->students()->attach($student->id, ['teacher_id' => $request->user()->id]);

            return $student;
        });

        if ($request->expectsJson()) {
            return response()->json(['data' => ['id' => $student->id, 'name' => $student->name]], 201);
        }

        return redirect()->route('teacher.classrooms.show', $classroom)->with('status', 'أُضيف الطالب إلى الصف.');
    }

    public function edit(Classroom $classroom, Student $student): View
    {
        Gate::authorize('view', $classroom);
        Gate::authorize('update', $student);
        abort_unless($classroom->students()->whereKey($student->id)->exists(), 404);

        return view('teacher.students.edit', compact('classroom', 'student'));
    }

    public function update(StudentRequest $request, Classroom $classroom, Student $student): RedirectResponse|JsonResponse
    {
        $student->update(['name' => $request->validated('name')]);

        if ($request->expectsJson()) {
            return response()->json(['data' => ['id' => $student->id, 'name' => $student->name]]);
        }

        return redirect()->route('teacher.classrooms.show', $classroom)->with('status', 'حُدّث الطالب.');
    }

    public function destroy(Student $student): RedirectResponse
    {
        Gate::authorize('delete', $student);
        $student->delete();

        return back()->with('status', 'حُذف الطالب حذفًا آمنًا من جميع صفوفه.');
    }

    public function restore(Student $student): RedirectResponse
    {
        Gate::authorize('restore', $student);
        DB::transaction(function () use ($student): void {
            if ($student->trashed()) {
                foreach ($student->classrooms()->withTrashed()->orderBy('classrooms.id')->get() as $classroom) {
                    $classroom->assertStudentCapacity(1, 'student');
                }
                $student->restore();
            }
        });

        return redirect()->route('teacher.classrooms.index')->with('status', 'استُعيد الطالب.');
    }
}
