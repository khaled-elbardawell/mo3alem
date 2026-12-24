<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\ClassroomRequest;
use App\Models\Classroom;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ClassroomController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Classroom::class);

        $classrooms = $request->user()->classrooms()->withTrashed()->withCount('students')
            ->latest()->paginate(20);

        return view('teacher.classrooms.index', compact('classrooms'));
    }

    public function store(ClassroomRequest $request): RedirectResponse
    {
        $classroom = $request->user()->classrooms()->create($request->validated());

        return redirect()->route('teacher.classrooms.show', $classroom)->with('status', 'أُنشئ الصف.');
    }

    public function show(Request $request, Classroom $classroom): View
    {
        Gate::authorize('view', $classroom);

        $students = $classroom->students()->orderBy('name')->paginate(30);
        $studentSearch = $request->string('student_search')->trim()->toString();
        $availableStudents = $request->user()->students()
            ->whereDoesntHave('classrooms', fn ($query) => $query->whereKey($classroom->id))
            ->when($studentSearch !== '', fn ($query) => $query->where('name', 'like', '%'.$studentSearch.'%'))
            ->orderBy('name')->limit(100)->get(['students.id', 'students.name']);

        return view('teacher.classrooms.show', compact('classroom', 'students', 'availableStudents', 'studentSearch'));
    }

    public function edit(Classroom $classroom): View
    {
        Gate::authorize('update', $classroom);

        return view('teacher.classrooms.edit', compact('classroom'));
    }

    public function update(ClassroomRequest $request, Classroom $classroom): RedirectResponse
    {
        $classroom->update($request->validated());

        return redirect()->route('teacher.classrooms.show', $classroom)->with('status', 'حُدّث الصف.');
    }

    public function destroy(Classroom $classroom): RedirectResponse
    {
        Gate::authorize('delete', $classroom);
        $classroom->delete();

        return redirect()->route('teacher.classrooms.index')->with('status', 'حُذف الصف حذفًا آمنًا.');
    }

    public function restore(Classroom $classroom): RedirectResponse
    {
        Gate::authorize('restore', $classroom);
        $classroom->restore();

        return redirect()->route('teacher.classrooms.index')->with('status', 'استُعيد الصف.');
    }
}
