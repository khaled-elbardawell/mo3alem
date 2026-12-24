<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('classroom_student', function (Blueprint $table) {
            $table->foreignId('teacher_id');
            $table->foreignId('classroom_id');
            $table->foreignId('student_id');
            $table->timestamps();
            $table->primary(['classroom_id', 'student_id']);
            $table->foreign(['teacher_id', 'classroom_id'])->references(['teacher_id', 'id'])->on('classrooms')->cascadeOnDelete();
            $table->foreign(['teacher_id', 'student_id'])->references(['teacher_id', 'id'])->on('students')->cascadeOnDelete();
            $table->index(['teacher_id', 'student_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('classroom_student');
    }
};
