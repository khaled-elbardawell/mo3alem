<?php

namespace App\Http\Controllers\Teacher\Classrooms;

use App\Http\Controllers\General\Controller;
use App\Models\Classroom;
use App\Services\Teacher\ClassroomRosterService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RosterController extends Controller
{
    public function __invoke(Request $request, Classroom $classroom, ClassroomRosterService $roster): JsonResponse
    {
        return response()->json([
            'data' => [
                'id' => $classroom->id,
                'name' => $classroom->name,
                'students' => $roster->studentsFor($request->user(), $classroom),
            ],
        ]);
    }
}
