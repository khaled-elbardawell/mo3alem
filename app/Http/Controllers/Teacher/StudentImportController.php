<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\StudentImportRequest;
use App\Models\Classroom;
use App\Services\StudentImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class StudentImportController extends Controller
{
    public function __invoke(StudentImportRequest $request, Classroom $classroom, StudentImportService $imports): RedirectResponse|JsonResponse
    {
        $count = $imports->import($classroom, $request->file('file'));

        if ($request->expectsJson()) {
            return response()->json(['message' => "أُضيف {$count} طالب إلى الصف.", 'count' => $count]);
        }

        return back()->with('status', "أُضيف {$count} طالب إلى الصف.");
    }
}
