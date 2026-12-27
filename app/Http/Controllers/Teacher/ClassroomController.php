<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\General\Controller;
use App\Http\Requests\Teacher\ClassroomRequest;
use App\Models\Classroom;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ClassroomController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        Gate::authorize('viewAny', Classroom::class);
        $request->validate(['search' => ['nullable', 'string', 'max:120']]);

        $search = $request->string('search')->trim()->toString();
        $classrooms = $request->user()->classrooms()->withCount('students')
            ->when(! $request->expectsJson(), fn ($query) => $query->withTrashed())
            ->when($search !== '', fn ($query) => $query->where('name', 'like', '%'.$search.'%'))
            ->latest()->paginate(20)->withQueryString();

        if ($request->expectsJson()) {
            return response()->json([
                'data' => $classrooms->through(fn (Classroom $classroom): array => [
                    'id' => $classroom->id,
                    'name' => $classroom->name,
                    'students_count' => $classroom->students_count,
                    'deleted' => $classroom->trashed(),
                ])->items(),
                'next_page_url' => $classrooms->nextPageUrl(),
            ]);
        }

        return view('teacher.classrooms.index', compact('classrooms', 'search'));
    }

    public function store(ClassroomRequest $request): RedirectResponse|JsonResponse
    {
        $classroom = $request->user()->classrooms()->create($request->validated());

        if ($request->expectsJson()) {
            return response()->json(['data' => ['id' => $classroom->id, 'name' => $classroom->name, 'students_count' => 0]], 201);
        }

        return redirect()->route('teacher.classrooms.show', $classroom)->with('status', 'أُنشئ الصف.');
    }

    public function show(Request $request, Classroom $classroom): View
    {
        Gate::authorize('view', $classroom);

        $request->validate(['search' => ['nullable', 'string', 'max:120']]);
        $search = $request->string('search')->trim()->toString();
        $classroom->loadCount('students');
        $students = $classroom->students()
            ->when($search !== '', fn ($query) => $query->where('name', 'like', '%'.$search.'%'))
            ->orderBy('name')->orderBy('students.id')->paginate(30)->withQueryString();

        return view('teacher.classrooms.show', compact('classroom', 'search', 'students'));
    }

    public function update(ClassroomRequest $request, Classroom $classroom): RedirectResponse|JsonResponse
    {
        $classroom->update($request->validated());

        if ($request->expectsJson()) {
            return response()->json(['data' => ['id' => $classroom->id, 'name' => $classroom->name]]);
        }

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
