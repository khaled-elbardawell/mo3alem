<?php

namespace App\Services\Teacher;

use App\Models\Classroom;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class ClassroomRosterService
{
    /** @return list<array{id:int,name:string}> */
    public function studentsFor(User $teacher, Classroom $classroom): array
    {
        Gate::forUser($teacher)->authorize('view', $classroom);

        return $classroom->students()
            ->orderBy('students.name')
            ->orderBy('students.id')
            ->get(['students.id', 'students.name'])
            ->map(fn ($student): array => ['id' => $student->id, 'name' => $student->name])
            ->all();
    }

    /** @return list<string> */
    public function namesFor(User $teacher, Classroom $classroom): array
    {
        return array_column($this->studentsFor($teacher, $classroom), 'name');
    }
}
