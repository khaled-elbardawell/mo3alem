<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\StudentRequest;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Student::class);

        $students = $request->user()->students()->withTrashed()->withCount('classrooms')
            ->orderBy('name')->paginate(30);

        return view('teacher.students.index', compact('students'));
    }

    public function store(StudentRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($request, $data): void {
            $student = $request->user()->students()->create(['name' => $data['name']]);

            if (! empty($data['classroom_id'])) {
                $classroom = $request->user()->classrooms()->findOrFail($data['classroom_id']);
                $classroom->students()->attach($student->id, ['teacher_id' => $request->user()->id]);
            }
        });

        return redirect()->to($request->filled('classroom_id')
            ? route('teacher.classrooms.show', $request->integer('classroom_id'))
            : route('teacher.students.index'))->with('status', 'أُضيف الطالب.');
    }

    public function edit(Student $student): View
    {
        Gate::authorize('update', $student);

        return view('teacher.students.edit', compact('student'));
    }

    public function update(StudentRequest $request, Student $student): RedirectResponse
    {
        $student->update(['name' => $request->validated('name')]);

        return redirect()->route('teacher.students.index')->with('status', 'حُدّث الطالب.');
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
        $student->restore();

        return redirect()->route('teacher.students.index')->with('status', 'استُعيد الطالب.');
    }
}
