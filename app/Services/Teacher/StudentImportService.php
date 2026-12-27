<?php

namespace App\Services\Teacher;

use App\Models\Classroom;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use RuntimeException;
use ZipArchive;

class StudentImportService
{
    public function import(Classroom $classroom, UploadedFile $file): int
    {
        $path = $file->getRealPath();

        if ($path === false) {
            throw ValidationException::withMessages(['file' => 'تعذرت قراءة الملف.']);
        }

        try {
            $names = strtolower($file->getClientOriginalExtension()) === 'xlsx'
                ? $this->readXlsx($path)
                : $this->readCsv($path);
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (\Throwable) {
            throw ValidationException::withMessages(['file' => 'الملف غير صالح أو تعذرت قراءته.']);
        }

        if ($names === []) {
            throw ValidationException::withMessages(['file' => 'الملف لا يحتوي على أسماء طلاب.']);
        }

        DB::transaction(function () use ($classroom, $names): void {
            $classroom->assertStudentCapacity(count($names), 'file');
            $teacher = $classroom->teacher()->firstOrFail();

            foreach ($names as $name) {
                $student = $teacher->students()->create(['name' => $name]);
                $classroom->students()->attach($student->id, ['teacher_id' => $classroom->teacher_id]);
            }
        });

        return count($names);
    }

    /** @return array<int, string> */
    private function readCsv(string $path): array
    {
        $file = fopen($path, 'rb');

        if ($file === false) {
            throw new RuntimeException('Unable to open CSV.');
        }

        $names = [];
        $row = 0;

        try {
            while (($columns = fgetcsv($file, escape: '')) !== false) {
                $row++;

                if ($row > 61) {
                    throw ValidationException::withMessages(['file' => 'الحد الأقصى 60 طالب في الملف.']);
                }

                $name = $this->normalizeName((string) ($columns[0] ?? ''), $row, $row === 1);

                if ($name !== null) {
                    $names[] = $name;

                    if (count($names) > 60) {
                        throw ValidationException::withMessages(['file' => 'الحد الأقصى 60 طالب في الملف.']);
                    }
                }
            }
        } finally {
            fclose($file);
        }

        return $names;
    }

    /** @return array<int, string> */
    private function readXlsx(string $path): array
    {
        $this->validateArchive($path);
        $reader = new Xlsx;
        $reader->setReadDataOnly(true);
        $sheets = $reader->listWorksheetInfo($path);

        if ($sheets === [] || $sheets[0]['totalRows'] > 61) {
            throw ValidationException::withMessages(['file' => 'الحد الأقصى 60 طالب في الورقة الأولى.']);
        }

        $reader->setLoadSheetsOnly($sheets[0]['worksheetName']);
        $reader->setReadFilter(new class implements IReadFilter
        {
            public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
            {
                return $columnAddress === 'A' && $row <= 61;
            }
        });

        $spreadsheet = $reader->load($path);
        $sheet = $spreadsheet->getSheet(0);
        $names = [];

        try {
            for ($row = 1; $row <= $sheets[0]['totalRows']; $row++) {
                $cell = $sheet->getCell('A'.$row);

                if ($cell->getDataType() === DataType::TYPE_FORMULA) {
                    throw ValidationException::withMessages(['file' => "صيغة غير مسموحة في الصف {$row}."]);
                }

                $name = $this->normalizeName((string) $cell->getValue(), $row, $row === 1);

                if ($name !== null) {
                    $names[] = $name;

                    if (count($names) > 60) {
                        throw ValidationException::withMessages(['file' => 'الحد الأقصى 60 طالب في الملف.']);
                    }
                }
            }
        } finally {
            $spreadsheet->disconnectWorksheets();
        }

        return $names;
    }

    private function validateArchive(string $path): void
    {
        $archive = new ZipArchive;

        if ($archive->open($path) !== true) {
            throw new RuntimeException('Invalid XLSX archive.');
        }

        try {
            $uncompressedSize = 0;

            if ($archive->numFiles > 100) {
                throw ValidationException::withMessages(['file' => 'ملف Excel كبير جدًا.']);
            }

            for ($index = 0; $index < $archive->numFiles; $index++) {
                $uncompressedSize += $archive->statIndex($index)['size'];

                if ($uncompressedSize > 20 * 1024 * 1024) {
                    throw ValidationException::withMessages(['file' => 'ملف Excel كبير جدًا.']);
                }
            }
        } finally {
            $archive->close();
        }
    }

    private function normalizeName(string $value, int $row, bool $firstRow): ?string
    {
        $name = trim(preg_replace('/^\xEF\xBB\xBF/', '', $value));

        if ($name === '') {
            return null;
        }

        if (! mb_check_encoding($name, 'UTF-8') || mb_strlen($name) > 120) {
            throw ValidationException::withMessages(['file' => "اسم غير صالح في الصف {$row}."]);
        }

        if ($firstRow && in_array(mb_strtolower($name), ['name', 'الاسم'], true)) {
            return null;
        }

        return $name;
    }
}
