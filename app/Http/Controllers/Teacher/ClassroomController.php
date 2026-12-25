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
        $request->validate(['search' => ['nullable', 'string', 'max:120']]);

        $search = $request->string('search')->trim()->toString();
        $classrooms = $request->user()->classrooms()->withTrashed()->withCount('students')
            ->when($search !== '', fn ($query) => $query->where('name', 'like', '%'.$search.'%'))
            ->latest()->paginate(20)->withQueryString();

        return view('teacher.classrooms.index', compact('classrooms', 'search'));
    }

    public function store(ClassroomRequest $request): RedirectResponse
    {
        $classroom = $request->user()->classrooms()->create($request->validated());

        return redirect()->route('teacher.classrooms.show', $classroom)->with('status', 'أُنشئ الصف.');
    }

    public function show(Classroom $classroom): View
    {
        Gate::authorize('view', $classroom);

        $students = $classroom->students()->orderBy('name')->paginate(30);

        return view('teacher.classrooms.show', compact('classroom', 'students'));
    }

    public function update(ClassroomRequest $request, Classroom $classroom): RedirectResponse
    {
        $classroom->update($request->validated());

        return back()->with('status', 'حُدّث الصف.');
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
