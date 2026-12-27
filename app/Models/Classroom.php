<?php

namespace App\Models;

use Database\Factories\ClassroomFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\ValidationException;

#[Fillable(['teacher_id', 'name'])]
class Classroom extends Model
{
    /** @use HasFactory<ClassroomFactory> */
    use HasFactory, SoftDeletes;

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class)->withPivot('teacher_id')->withTimestamps();
    }

    /** Must be called inside the transaction that adds or restores students. */
    public function assertStudentCapacity(int $additional, string $field): void
    {
        static::withTrashed()->whereKey($this->id)->lockForUpdate()->firstOrFail();
        if ($this->students()->count() + $additional > config('teacher.resource_limits.students_per_classroom')) {
            throw ValidationException::withMessages([$field => 'الحد الأقصى للصف 60 طالبًا.']);
        }
    }
}
