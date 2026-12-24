<?php

use App\Models\Classroom;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

test('teacher imports distinct student records from CSV into one classroom', function () {
    $teacher = User::factory()->create();
    $classroom = Classroom::factory()->for($teacher, 'teacher')->create();
    $file = UploadedFile::fake()->createWithContent('students.csv', "name\nأحمد\nأحمد\nسارة\n");

    $this->actingAs($teacher)->post(route('teacher.classrooms.import', $classroom), ['file' => $file])->assertRedirect();

    expect($teacher->students()->count())->toBe(3)
        ->and($classroom->students()->count())->toBe(3);
});

test('invalid CSV row rejects the entire import', function () {
    $teacher = User::factory()->create();
    $classroom = Classroom::factory()->for($teacher, 'teacher')->create();
    $file = UploadedFile::fake()->createWithContent('students.csv', "name\nصالح\n".str_repeat('ا', 121)."\n");

    $this->actingAs($teacher)->post(route('teacher.classrooms.import', $classroom), ['file' => $file])->assertSessionHasErrors('file');
    expect($teacher->students()->count())->toBe(0);
});

test('empty and unsupported import files are rejected', function () {
    $teacher = User::factory()->create();
    $classroom = Classroom::factory()->for($teacher, 'teacher')->create();

    $this->actingAs($teacher)->post(route('teacher.classrooms.import', $classroom), [
        'file' => UploadedFile::fake()->createWithContent('empty.csv', 'name'),
    ])->assertSessionHasErrors('file');

    $this->actingAs($teacher)->post(route('teacher.classrooms.import', $classroom), [
        'file' => UploadedFile::fake()->createWithContent('students.txt', 'name'),
    ])->assertSessionHasErrors('file');

    expect($teacher->students()->count())->toBe(0);
});

test('CSV imports reject more than 2000 students and other teachers classrooms', function () {
    $teacher = User::factory()->create();
    $other = User::factory()->create();
    $classroom = Classroom::factory()->for($teacher, 'teacher')->create();
    $file = UploadedFile::fake()->createWithContent('students.csv', implode("\n", array_fill(0, 2001, 'طالب')));

    $this->actingAs($teacher)->post(route('teacher.classrooms.import', $classroom), ['file' => $file])->assertSessionHasErrors('file');
    expect($teacher->students()->count())->toBe(0);

    $this->actingAs($other)->post(route('teacher.classrooms.import', $classroom), [
        'file' => UploadedFile::fake()->createWithContent('students.csv', 'اسم'),
    ])->assertForbidden();
});

test('teacher imports the first column of an XLSX sheet', function () {
    $teacher = User::factory()->create();
    $classroom = Classroom::factory()->for($teacher, 'teacher')->create();
    $spreadsheet = new Spreadsheet;
    $spreadsheet->getActiveSheet()->fromArray([['الاسم'], ['ليلى'], ['سلمى']]);
    $path = tempnam(sys_get_temp_dir(), 'students');

    try {
        (new Xlsx($spreadsheet))->save($path);
        $file = UploadedFile::fake()->createWithContent('students.xlsx', file_get_contents($path));
        $this->actingAs($teacher)->post(route('teacher.classrooms.import', $classroom), ['file' => $file])->assertRedirect();
    } finally {
        $spreadsheet->disconnectWorksheets();
        unlink($path);
    }

    expect($classroom->students()->pluck('name')->all())->toBe(['ليلى', 'سلمى']);
});

test('XLSX formulas are rejected without saving students', function () {
    $teacher = User::factory()->create();
    $classroom = Classroom::factory()->for($teacher, 'teacher')->create();
    $spreadsheet = new Spreadsheet;
    $spreadsheet->getActiveSheet()->setCellValue('A1', 'name');
    $spreadsheet->getActiveSheet()->setCellValue('A2', '=1+1');
    $path = tempnam(sys_get_temp_dir(), 'students');

    try {
        (new Xlsx($spreadsheet))->save($path);
        $file = UploadedFile::fake()->createWithContent('students.xlsx', file_get_contents($path));
        $this->actingAs($teacher)->post(route('teacher.classrooms.import', $classroom), ['file' => $file])->assertSessionHasErrors('file');
    } finally {
        $spreadsheet->disconnectWorksheets();
        unlink($path);
    }

    expect($teacher->students()->count())->toBe(0);
});
