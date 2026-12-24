<?php

namespace Database\Seeders;

use App\Models\Classroom;
use App\Models\Student;
use Illuminate\Database\Seeder;

class StudentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $classroom = Classroom::factory()->create();

        Student::factory()->for($classroom->teacher()->firstOrFail(), 'teacher')->count(10)->create()
            ->each(fn (Student $student) => $classroom->students()->attach($student->id, ['teacher_id' => $classroom->teacher_id]));
    }
}
