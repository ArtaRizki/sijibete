<?php

namespace App\Imports;

use App\Models\Student;
use App\Models\StudentClassEnrollment;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class StudentsImport implements ToCollection, WithHeadingRow
{
    public int $importedCount = 0;

    /** @var array<int, string> */
    public array $rowErrors = [];

    public function __construct(
        protected int $schoolId,
        protected int $classId,
        protected int $academicYearId,
    ) {}

    public function collection(Collection $rows): void
    {
        $seenNisns = [];

        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2; // Baris 1 adalah header
            $nisn = trim((string) ($row['nomor_absen'] ?? $row['no_absen'] ?? $row['nisn'] ?? ''));
            $name = trim((string) ($row['nama'] ?? $row['name'] ?? ''));
            $genderRaw = strtoupper(trim((string) ($row['jenis_kelamin'] ?? $row['gender'] ?? '')));

            // Abaikan baris kosong penuh
            if ($nisn === '' && $name === '' && $genderRaw === '') {
                continue;
            }

            if ($nisn === '') {
                $this->rowErrors[] = "Baris {$rowNumber}: Nomor Absen wajib diisi.";
                continue;
            }

            if ($name === '') {
                $this->rowErrors[] = "Baris {$rowNumber} (No. Absen {$nisn}): Nama murid wajib diisi.";
                continue;
            }

            $gender = null;
            if ($genderRaw !== '') {
                if (in_array($genderRaw, ['L', 'LAKI-LAKI', 'LAKI', 'M'], true)) {
                    $gender = 'L';
                } elseif (in_array($genderRaw, ['P', 'PEREMPUAN', 'F'], true)) {
                    $gender = 'P';
                } else {
                    $this->rowErrors[] = "Baris {$rowNumber} (No. Absen {$nisn}): Jenis kelamin harus L atau P.";
                    continue;
                }
            }

            if (in_array($nisn, $seenNisns, true)) {
                $this->rowErrors[] = "Baris {$rowNumber}: Nomor Absen {$nisn} duplikat di dalam file Excel.";
                continue;
            }

            $exists = Student::withoutGlobalScopes()
                ->where('school_id', $this->schoolId)
                ->where('nisn', $nisn)
                ->whereHas('enrollments', fn ($q) => $q->where('class_id', $this->classId))
                ->exists();

            if ($exists) {
                $this->rowErrors[] = "Baris {$rowNumber}: Nomor Absen {$nisn} sudah terdaftar di kelas ini.";
                continue;
            }

            DB::transaction(function () use ($nisn, $name, $gender): void {
                $trashedStudent = Student::withoutGlobalScopes()
                    ->onlyTrashed()
                    ->where('school_id', $this->schoolId)
                    ->where('nisn', $nisn)
                    ->whereHas('enrollments', fn ($q) => $q->withTrashed()->where('class_id', $this->classId))
                    ->first();

                if ($trashedStudent) {
                    $trashedStudent->restore();
                    $trashedStudent->update([
                        'name' => $name,
                        'gender' => $gender,
                        'is_active' => true,
                    ]);
                    $student = $trashedStudent;
                } else {
                    $student = Student::withoutGlobalScopes()->create([
                        'school_id' => $this->schoolId,
                        'nisn' => $nisn,
                        'name' => $name,
                        'gender' => $gender,
                        'is_active' => true,
                    ]);
                }

                $trashedEnrollment = StudentClassEnrollment::onlyTrashed()
                    ->where('student_id', $student->id)
                    ->where('academic_year_id', $this->academicYearId)
                    ->first();

                if ($trashedEnrollment) {
                    $trashedEnrollment->restore();
                    $trashedEnrollment->update(['class_id' => $this->classId]);
                } else {
                    StudentClassEnrollment::query()->updateOrCreate(
                        [
                            'student_id' => $student->id,
                            'academic_year_id' => $this->academicYearId,
                        ],
                        [
                            'class_id' => $this->classId,
                        ]
                    );
                }
            });

            $seenNisns[] = $nisn;
            $this->importedCount++;
        }
    }
}
