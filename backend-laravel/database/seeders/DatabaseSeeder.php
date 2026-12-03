<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentClassEnrollment;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Super Admin (Admin CBT)
        User::query()->updateOrCreate(
            ['email' => 'admin@cbt.local'],
            [
                'school_id' => null,
                'name' => 'Super Admin CBT',
                'phone' => '081100000001',
                'password' => Hash::make('password'),
                'role' => 'super_admin',
                'is_active' => true,
            ]
        );

        // 2. Sekolah Demo (NPSN 235432423)
        $school = School::query()->updateOrCreate(
            ['npsn' => '235432423'],
            [
                'name' => 'Sekolah Demo CBT Nusantara',
                'address' => 'Jl. Pendidikan No. 1, Jakarta',
                'is_active' => true,
            ]
        );

        // 3. Tahun Ajaran Aktif (2025/2026 Genap)
        $academicYear = AcademicYear::query()->updateOrCreate(
            [
                'school_id' => $school->id,
                'name' => '2025/2026',
                'semester' => 'genap',
            ],
            [
                'is_active' => true,
            ]
        );

        // 4. Admin Sekolah
        User::query()->updateOrCreate(
            ['email' => 'adminsekolah@cbt.local'],
            [
                'school_id' => $school->id,
                'name' => 'Admin Sekolah Demo',
                'phone' => '081200000002',
                'password' => Hash::make('password'),
                'role' => 'school_admin',
                'is_active' => true,
            ]
        );

        // 5. 2 Guru (termasuk Sari Anggraini)
        $teacherSari = User::query()->updateOrCreate(
            ['email' => 'guru@cbt.local'],
            [
                'school_id' => $school->id,
                'name' => 'Sari Anggraini',
                'phone' => '081300000003',
                'password' => Hash::make('password'),
                'role' => 'teacher',
                'is_active' => true,
            ]
        );

        $teacherBudi = User::query()->updateOrCreate(
            ['email' => 'guru2@cbt.local'],
            [
                'school_id' => $school->id,
                'name' => 'Budi Santoso',
                'phone' => '081300000004',
                'password' => Hash::make('password'),
                'role' => 'teacher',
                'is_active' => true,
            ]
        );

        // 6. 2 Mata Pelajaran (Matematika, IPA)
        Subject::query()->updateOrCreate(
            [
                'school_id' => $school->id,
                'code' => 'MTK',
            ],
            [
                'name' => 'Matematika',
                'default_passing_grade' => 75.00,
            ]
        );

        Subject::query()->updateOrCreate(
            [
                'school_id' => $school->id,
                'code' => 'IPA',
            ],
            [
                'name' => 'IPA',
                'default_passing_grade' => 75.00,
            ]
        );

        // 7. 2 Kelas (II A, VII A)
        $classIIA = SchoolClass::query()->updateOrCreate(
            [
                'school_id' => $school->id,
                'academic_year_id' => $academicYear->id,
                'grade_level' => 'II',
                'name' => 'A',
            ],
            [
                'homeroom_teacher_id' => $teacherBudi->id,
            ]
        );

        $classVIIA = SchoolClass::query()->updateOrCreate(
            [
                'school_id' => $school->id,
                'academic_year_id' => $academicYear->id,
                'grade_level' => 'VII',
                'name' => 'A',
            ],
            [
                'homeroom_teacher_id' => $teacherSari->id,
            ]
        );

        // 8. 5 Murid (termasuk NISN 12121212 nama Angga) + Enrollments
        $studentsData = [
            ['nisn' => '12121212', 'name' => 'Angga', 'gender' => 'L', 'class_id' => $classVIIA->id],
            ['nisn' => '12121213', 'name' => 'Nadia Putri', 'gender' => 'P', 'class_id' => $classVIIA->id],
            ['nisn' => '12121214', 'name' => 'Rizky Pratama', 'gender' => 'L', 'class_id' => $classVIIA->id],
            ['nisn' => '12121215', 'name' => 'Siti Rahmawati', 'gender' => 'P', 'class_id' => $classIIA->id],
            ['nisn' => '12121216', 'name' => 'Dimas Saputra', 'gender' => 'L', 'class_id' => $classIIA->id],
        ];

        foreach ($studentsData as $data) {
            $student = Student::query()->updateOrCreate(
                [
                    'school_id' => $school->id,
                    'nisn' => $data['nisn'],
                ],
                [
                    'name' => $data['name'],
                    'gender' => $data['gender'],
                    'is_active' => true,
                ]
            );

            StudentClassEnrollment::query()->updateOrCreate(
                [
                    'student_id' => $student->id,
                    'academic_year_id' => $academicYear->id,
                ],
                [
                    'class_id' => $data['class_id'],
                ]
            );
        }

        // 9. Simulasi Ujian CBT Demo (10 Soal 5 Tipe, Durasi 10 Menit)
        $this->call(CbtDemoExamSeeder::class);
    }
}
