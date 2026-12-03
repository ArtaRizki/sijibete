# Fase 1: Setup Proyek Windows, Migrasi Database (18 Tabel), Model & Seeder

Ikuti seluruh aturan di `docs/prompts/00_AGENT_RULES_AND_CONTEXT.md` dan `docs/prompts/00B_TECHNICAL_ADDENDUM.md`.

## Tugas 1: Inisialisasi Proyek di Windows
1. Di dalam `./backend-laravel`:
   - Buat proyek Laravel 13 baru (jika belum ada), lalu install: `livewire/livewire`, `laravel/sanctum`, `maatwebsite/excel`, `dedoc/scramble`, dan konfigurasi Tailwind CSS + Vite.
   - Konfigurasi `.env` untuk koneksi MySQL localhost (`DB_DATABASE=cbt_sekolah`, `APP_TIMEZONE=Asia/Jakarta`, `APP_LOCALE=id`).
   - Jalankan `php artisan install:api` untuk mengaktifkan Sanctum dan API routes, serta pastikan `config/cors.php` mengizinkan akses `/api/*`.
2. Di dalam `./mobile-flutter`:
   - Buat proyek Flutter baru (`flutter create --org id.sekolah.cbt .`).
   - Tambahkan dependensi di `pubspec.yaml`: `flutter_riverpod`, `dio`, `go_router`, `hive_ce`, `hive_ce_flutter`, `flutter_math_fork`, `device_info_plus`, `connectivity_plus`, `shared_preferences`.

## Tugas 2: Buat Migrasi Database Lengkap (Urut Sesuai Foreign Key)
Buat file migrasi di `./backend-laravel/database/migrations/` untuk seluruh 18 tabel berikut (gunakan `softDeletes()` pada seluruh tabel utama kecuali `notifications`):

1. `schools`: `id`, `npsn` (string, unique), `name`, `address` (nullable), `logo_url` (nullable), `is_active` (boolean, default true).
2. `academic_years`: `id`, `school_id` (FK), `name` (mis. "2026/2027"), `semester` (enum: `ganjil`, `genap`), `is_active` (boolean, default false).
3. `users` (modifikasi bawaan): `id`, `school_id` (FK nullable), `name`, `email` (unique), `phone` (nullable), `password`, `role` (enum: `super_admin`, `school_admin`, `teacher`), `is_active` (boolean, default true), `remember_token`, `softDeletes`.
4. `subjects`: `id`, `school_id` (FK), `code`, `name`, `default_passing_grade` (decimal 5,2 default 75.00).
5. `classes`: `id`, `school_id` (FK), `academic_year_id` (FK), `grade_level` (string, mendukung `I` s/d `XII`), `name` (string nullable, mis. "A", "IPA 1"), `homeroom_teacher_id` (FK -> `users.id`).
6. `students`: `id`, `school_id` (FK), `nisn` (string), `name`, `gender` (enum: `L`, `P`, nullable), `is_active` (boolean, default true). Tambahkan composite unique `(school_id, nisn)`.
7. `student_class_enrollments`: `id`, `student_id` (FK), `class_id` (FK), `academic_year_id` (FK). Tambahkan unique `(student_id, academic_year_id)`.
8. `exam_periods`: `id`, `school_id` (FK), `academic_year_id` (FK), `name`, `exam_type` (enum: `formatif`, `pts`, `pas`, `us`), `start_date` (date), `end_date` (date).
9. `question_banks`: `id`, `school_id` (FK), `subject_id` (FK), `grade_level` (string), `title`, `created_by` (FK -> `users.id`).
10. `question_assignments`: `id`, `exam_period_id` (FK), `teacher_id` (FK -> `users.id`), `subject_id` (FK), `class_id` (FK), `question_bank_id` (FK).
11. `question_blueprints`: `id`, `assignment_id` (FK -> `question_assignments.id`), `question_type` (enum: `pg`, `pg_kompleks`, `benar_salah`, `menjodohkan`, `essay`), `target_count` (unsignedInteger), `weight_score` (decimal 5,2), `scoring_mode` (enum: `exact`, `partial`, default `partial`).
12. `questions`: `id`, `question_bank_id` (FK), `blueprint_id` (FK nullable), `question_type` (enum sama seperti blueprint), `question_text` (longText), `options_json` (json nullable), `answer_key_json` (json nullable), `points` (decimal 6,2), `is_active` (boolean, default true).
13. `exam_schedules`: `id`, `exam_period_id` (FK), `subject_id` (FK), `class_id` (FK), `question_bank_id` (FK), `proctor_id` (FK -> `users.id`), `exam_date` (date), `start_time` (time), `end_time` (time), `duration_minutes` (unsignedInteger), `passing_grade` (decimal 5,2), `token` (char 6 nullable), `token_expires_at` (timestamp nullable), `max_violations` (unsignedTinyInteger default 3), `randomize_questions` (boolean default true), `randomize_options` (boolean default true), `status` (enum: `draft`, `active`, `finished`, default `active`).
14. `exam_schedule_overrides`: `id`, `exam_schedule_id` (FK), `student_id` (FK), `override_type` (enum: `susulan`, `remedial`, `extra_time`), `extra_minutes` (unsignedInteger default 0), `custom_start_at` (timestamp nullable), `custom_end_at` (timestamp nullable), `reason` (string), `approved_by` (FK -> `users.id`).
15. `exam_attempts`: `id`, `exam_schedule_id` (FK), `student_id` (FK), `attempt_number` (unsignedTinyInteger default 1), `question_order_json` (json), `device_fingerprint` (string nullable), `active_session_token` (string nullable), `started_at` (timestamp), `expires_at` (timestamp), `submitted_at` (timestamp nullable), `status` (enum: `in_progress`, `submitted`, `force_submitted`), `violation_count` (unsignedTinyInteger default 0), `is_locked` (boolean default false), `total_score` (decimal 6,2 default 0), `is_passed` (boolean nullable). Tambahkan unique `(exam_schedule_id, student_id, attempt_number)`.
16. `student_answers`: `id`, `exam_attempt_id` (FK), `question_id` (FK), `answer_json` (json nullable), `is_correct` (boolean nullable), `score_awarded` (decimal 6,2 default 0), `graded_by` (FK nullable -> `users.id`), `answered_at` (timestamp nullable), `client_synced_at` (timestamp nullable). Tambahkan unique `(exam_attempt_id, question_id)`.
17. `cheat_logs`: `id`, `exam_attempt_id` (FK), `violation_type` (enum: `tab_switch`, `window_blur`, `app_paused`, `split_screen`), `duration_seconds` (unsignedInteger default 0), `is_forgiven` (boolean default false), `occurred_at` (timestamp).
18. `notifications`: jalankan `php artisan make:notifications-table`.

## Tugas 3: Eloquent Models, Multi-Tenant Trait & Seeder Awal
1. Buat Trait `App\Traits\BelongsToSchool` dengan Global Scope otomatis memfilter `school_id` berdasarkan `auth()->user()->school_id` (kecuali jika user adalah `super_admin`), serta mengisi `school_id` otomatis pada event `creating`.
2. Buat seluruh Eloquent Model lengkap dengan `$fillable`, `$casts` (terutama `array` untuk semua kolom `*_json`), `$hidden = ['answer_key_json']` pada model `Question`, dan relasi lengkap.
3. Tambahkan Accessor `computed_status` pada `ExamPeriod` (`Pending`, `Aktif`, `Tidak Aktif` berdasarkan `start_date` dan `end_date` hari ini).
4. Buat `DatabaseSeeder` berisi data demo:
   - 1 Super Admin (`admin@cbt.local` / `password`)
   - 1 Sekolah demo (NPSN `235432423`), 1 Tahun Ajaran aktif (`2025/2026 Genap`)
   - 1 Admin Sekolah (`adminsekolah@cbt.local` / `password`)
   - 2 Guru termasuk `Sari Anggraini` (`guru@cbt.local` / `password`)
   - 2 Mata Pelajaran (`Matematika`, `IPA`), 2 Kelas (`II A`, `VII A`), dan 5 Murid (termasuk NISN `12121212` nama `Angga`).

## Kriteria Verifikasi
Jalankan di terminal PowerShell:
- `php artisan migrate:fresh --seed` harus sukses tanpa error.
- `flutter pub get` di `./mobile-flutter` harus sukses tanpa error.
