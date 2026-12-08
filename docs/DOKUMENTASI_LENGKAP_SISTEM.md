# Dokumentasi Lengkap Sistem — CBT Sekolah (Web & Mobile)

Dokumen ini merangkum keseluruhan arsitektur, struktur database & relasi, alur kerja (flow), fitur per role, REST API, aplikasi mobile, rumus penilaian, serta kesiapan deployment untuk proyek **CBT Sekolah Multi-Tenant berbasis NPSN**.

> Seluruh tabel, kolom, relasi, route, dan alur pada dokumen ini diverifikasi langsung terhadap implementasi aktual di `backend-laravel/` dan `mobile-flutter/`.

---

## 1. Ringkasan Proyek & Arsitektur Sistem

**CBT Sekolah** adalah sistem Computer Based Test multi-sekolah dalam satu instalasi (isolasi tenant berdasarkan `school_id` / `NPSN`), terdiri dari:
1. **Web Panel Manajemen (Laravel 13 + Livewire 4):** Panel untuk Super Admin, Admin Sekolah, Wali Kelas, Guru Pembuat Soal, dan Guru Pengawas.
2. **Web Mesin Ujian Murid (Blade + Alpine/JS + KaTeX Offline):** Antarmuka ujian ringan untuk browser desktop/laptop/HP.
3. **Aplikasi Mobile Murid (Flutter Android / Web):** Aplikasi ujian native dengan proteksi screenshot (`FLAG_SECURE`), antrean jawaban offline (`Hive CE`), dan sinkronisasi otomatis via REST API v1 (`Laravel Sanctum`).

```mermaid
flowchart LR
    subgraph Clients["Klien Pengguna"]
        WPanel["Browser Admin & Guru\n(Livewire 4 + Tailwind v4)"]
        WExam["Browser Ujian Murid\n(KaTeX + SVG Menjodohkan)"]
        MApp["Aplikasi Mobile Murid\n(Flutter + Dio + Hive CE)"]
    end

    subgraph Backend["Backend Core (Laravel 13 / PHP 8.3+)"]
        WebRoutes["Web Routes & Livewire\n(Session Auth + RBAC)"]
        ApiRoutes["REST API /api/v1/*\n(Sanctum Bearer Token)"]
        Services["Domain Services\n(ExamSession, Grading,\nExamToken, ImageUpload)"]
        Scheduler["Artisan Scheduler\n(cbt:close-expired-attempts\nsetiap menit)"]
    end

    subgraph Storage["Penyimpanan Data"]
        DB[("MySQL / MariaDB\n(cbt_sekolah)")]
        Cache["Laravel Cache\n(Bank Soal 30 Menit)"]
        Media["Local Storage\n(storage/app/public/questions\n+ Route Fallback /storage)"]
    end

    WPanel --> WebRoutes
    WExam --> WebRoutes
    MApp --> ApiRoutes
    WebRoutes --> Services
    ApiRoutes --> Services
    Scheduler --> Services
    Services --> DB
    Services --> Cache
    Services --> Media
```

### Tech Stack Terpasang

| Lapisan | Teknologi & Versi | Peran Utama |
| --- | --- | --- |
| **Backend** | Laravel `13.45.0` (PHP `8.3+`) | Core MVC, Multi-Tenant Scope, Scheduler, REST API |
| **Web UI Interaktif** | Livewire `4.4.10`, Tailwind CSS `v4`, Vite `8` | Panel CRUD reaktif, Monitoring `wire:poll.10s`, Notifikasi `wire:poll.15s` |
| **Auth API** | Laravel Sanctum `4.5.0` | Token otentikasi sesi ujian murid & rotasi token pada Reset Login |
| **Excel Import/Export** | Maatwebsite Excel `4.0.7` | Import massal data murid, export rekap nilai & laporan lintas sekolah `.xlsx` |
| **Dokumentasi API** | Dedoc Scramble `0.13.55` | Generator OpenAPI otomatis di `/docs/api` |
| **Visual & Rumus Web** | KaTeX `0.19.1` (offline bundle), Chart.js `4.6.2` | Render rumus matematika offline, WYSIWYG + Pembuat Rumus Visual, grafik dashboard |
| **Mobile App** | Flutter (Dart), `dio`, `go_router`, `hive_ce`, `connectivity_plus`, `flutter_math_fork` | Klien ujian Android dengan `FLAG_SECURE`, offline queue, & Bezier Menjodohkan |
| **Database** | MySQL / MariaDB (`utf8mb4`) | 17 tabel domain + `notifications` + `personal_access_tokens` + tabel sistem Laravel |

### Prinsip Keamanan & Integritas Inti
- **Isolasi Multi-Tenant (`BelongsToSchool`):** Trait `app/Traits/BelongsToSchool.php` menerapkan Global Scope otomatis berdasarkan `auth()->user()->school_id` untuk `school_admin` dan `teacher`, sementara `super_admin` dapat melihat lintas sekolah secara read-only pada bank soal & laporan.
- **SoftDeletes Penuh:** Seluruh 17 tabel domain menggunakan `deleted_at` agar riwayat nilai, arsip soal, dan audit tidak hilang permanen.
- **Kunci Jawaban Tersembunyi:** Model `app/Models/Question.php` menyertakan `$hidden = ['answer_key_json']` sehingga kunci jawaban tidak pernah bocor ke JSON response klien.
- **Server-Authoritative Timer:** `expires_at` dihitung mutlak di server (`min(started_at + duration, end_time + extra_minutes)`). Waktu perangkat murid tidak dapat memanipulasi batas ujian.
- **Single-Device Lock & Rotasi Token:** Masuk dari perangkat kedua saat sesi `in_progress` otomatis ditolak (`409` / blokir web), kecuali Pengawas menekan **Reset Login** (yang merotasi `active_session_token` & mencabut token Sanctum perangkat lama).

---

## 2. Arsitektur Database & Relasi (ERD)

Database `cbt_sekolah` terdiri dari **17 tabel domain utama**, **2 tabel fitur inti Laravel** (`notifications`, `personal_access_tokens`), serta tabel infrastruktur standar Laravel (`sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `password_reset_tokens`, `migrations`).

### Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    schools ||--o{ users : "memiliki"
    schools ||--o{ academic_years : "memiliki"
    schools ||--o{ subjects : "memiliki"
    schools ||--o{ classes : "memiliki"
    schools ||--o{ students : "memiliki"
    schools ||--o{ exam_periods : "memiliki"
    schools ||--o{ question_banks : "memiliki"

    academic_years ||--o{ classes : "berlaku_pada"
    academic_years ||--o{ student_class_enrollments : "mencatat"
    academic_years ||--o{ exam_periods : "menaungi"

    users ||--o{ classes : "wali_kelas"
    users ||--o{ question_banks : "membuat"
    users ||--o{ question_assignments : "ditugaskan_guru"
    users ||--o{ exam_schedules : "mengawas_proctor"
    users ||--o{ exam_schedule_overrides : "menyetujui"
    users ||--o{ student_answers : "mengoreksi_essay"

    classes ||--o{ student_class_enrollments : "berisi"
    classes ||--o{ question_assignments : "target_kelas"
    classes ||--o{ exam_schedules : "diikuti_kelas"

    students ||--o{ student_class_enrollments : "terdaftar"
    students ||--o{ exam_attempts : "mengerjakan"
    students ||--o{ exam_schedule_overrides : "mendapat_izin"

    subjects ||--o{ question_banks : "mata_pelajaran"
    subjects ||--o{ question_assignments : "mata_pelajaran"
    subjects ||--o{ exam_schedules : "mata_pelajaran"

    exam_periods ||--o{ question_assignments : "periode"
    exam_periods ||--o{ exam_schedules : "berisi_jadwal"

    question_banks ||--o{ question_assignments : "digunakan"
    question_banks ||--o{ questions : "menyimpan"
    question_banks ||--o{ exam_schedules : "paket_soal"

    question_assignments ||--o{ question_blueprints : "memiliki_kisi"
    question_blueprints ||--o{ questions : "mengelompokkan"

    exam_schedules ||--o{ exam_schedule_overrides : "pengecualian"
    exam_schedules ||--o{ exam_attempts : "sesi_pengerjaan"

    exam_attempts ||--o{ student_answers : "berisi_jawaban"
    exam_attempts ||--o{ cheat_logs : "mencatat_pelanggaran"
    questions ||--o{ student_answers : "dijawab_pada"

    schools {
        bigint id PK
        varchar npsn UK
        varchar name
        text address
        varchar logo_url
        tinyint is_active
    }

    users {
        bigint id PK
        bigint school_id FK
        varchar name
        varchar email UK
        varchar phone
        enum role
        tinyint is_active
    }

    academic_years {
        bigint id PK
        bigint school_id FK
        varchar name
        enum semester
        tinyint is_active
    }

    subjects {
        bigint id PK
        bigint school_id FK
        varchar code
        varchar name
        decimal default_passing_grade
    }

    classes {
        bigint id PK
        bigint school_id FK
        bigint academic_year_id FK
        varchar grade_level
        varchar name
        bigint homeroom_teacher_id FK
    }

    students {
        bigint id PK
        bigint school_id FK
        varchar nisn
        varchar name
        enum gender
        tinyint is_active
    }

    student_class_enrollments {
        bigint id PK
        bigint student_id FK
        bigint class_id FK
        bigint academic_year_id FK
    }

    exam_periods {
        bigint id PK
        bigint school_id FK
        bigint academic_year_id FK
        varchar name
        enum exam_type
        date start_date
        date end_date
    }

    question_banks {
        bigint id PK
        bigint school_id FK
        bigint subject_id FK
        varchar grade_level
        varchar title
        text description
        text instructions
        bigint created_by FK
    }

    question_assignments {
        bigint id PK
        bigint exam_period_id FK
        bigint teacher_id FK
        bigint subject_id FK
        bigint class_id FK
        bigint question_bank_id FK
    }

    question_blueprints {
        bigint id PK
        bigint assignment_id FK
        enum question_type
        int target_count
        decimal weight_score
        enum scoring_mode
    }

    questions {
        bigint id PK
        bigint question_bank_id FK
        bigint blueprint_id FK
        enum question_type
        longtext question_text
        longtext options_json
        longtext answer_key_json
        decimal points
        tinyint is_active
    }

    exam_schedules {
        bigint id PK
        bigint exam_period_id FK
        bigint subject_id FK
        bigint class_id FK
        bigint question_bank_id FK
        bigint proctor_id FK
        date exam_date
        time start_time
        time end_time
        int duration_minutes
        decimal passing_grade
        char token
        timestamp token_expires_at
        tinyint max_violations
        tinyint randomize_questions
        tinyint randomize_options
        enum status
    }

    exam_schedule_overrides {
        bigint id PK
        bigint exam_schedule_id FK
        bigint student_id FK
        enum override_type
        int extra_minutes
        timestamp custom_start_at
        timestamp custom_end_at
        varchar reason
        bigint approved_by FK
    }

    exam_attempts {
        bigint id PK
        bigint exam_schedule_id FK
        bigint student_id FK
        tinyint attempt_number
        longtext question_order_json
        varchar device_fingerprint
        varchar active_session_token
        timestamp started_at
        timestamp expires_at
        timestamp submitted_at
        enum status
        tinyint violation_count
        tinyint is_locked
        decimal total_score
        tinyint is_passed
    }

    student_answers {
        bigint id PK
        bigint exam_attempt_id FK
        bigint question_id FK
        longtext answer_json
        tinyint is_correct
        decimal score_awarded
        bigint graded_by FK
        timestamp answered_at
        timestamp client_synced_at
    }

    cheat_logs {
        bigint id PK
        bigint exam_attempt_id FK
        enum violation_type
        int duration_seconds
        tinyint is_forgiven
        timestamp occurred_at
    }
```

---

### Kamus Data Detail (17 Tabel Domain + 2 Tabel Pendukung Inti)

> Seluruh 17 tabel domain memiliki kolom `created_at`, `updated_at`, dan `deleted_at` (SoftDeletes).

#### Grup A — Multi-Tenant & Master Data

| Tabel | Kolom Penting & Tipe | Relasi (FK) & Constraint | Fungsi |
| --- | --- | --- | --- |
| `schools` | `id`, `npsn` (UNIQUE), `name`, `address`, `logo_url`, `is_active` | Root tenant | Identitas setiap sekolah peserta CBT |
| `users` | `id`, `school_id` (nullable untuk Super Admin), `name`, `email` (UNIQUE), `phone`, `password`, `role` (`super_admin`, `school_admin`, `teacher`), `is_active` | `school_id -> schools.id` | Akun login panel web |
| `academic_years` | `id`, `school_id`, `name`, `semester` (`ganjil`, `genap`), `is_active` | `school_id -> schools.id` | Tahun ajaran per sekolah (hanya 1 aktif per sekolah) |
| `subjects` | `id`, `school_id`, `code`, `name`, `default_passing_grade` (default `75.00`) | `school_id -> schools.id` | Master mata pelajaran & KKM default |
| `classes` | `id`, `school_id`, `academic_year_id`, `grade_level` (`I`–`XII`), `name` (nullable), `homeroom_teacher_id` (nullable) | `school_id -> schools.id`, `academic_year_id -> academic_years.id`, `homeroom_teacher_id -> users.id` | Master rombel kelas & penunjukan wali kelas |
| `students` | `id`, `school_id`, `nisn`, `name`, `gender` (`L`/`P`), `is_active` | `school_id -> schools.id`, UNIQUE `(school_id, nisn)` | Biodata murid (di UI tampil sebagai **Nomor Absen / No. Absen**, kolom `nisn` tetap untuk kompatibilitas DB) |
| `student_class_enrollments` | `id`, `student_id`, `class_id`, `academic_year_id` | `student_id -> students.id`, `class_id -> classes.id`, `academic_year_id -> academic_years.id`, UNIQUE `(student_id, academic_year_id)` | Riwayat penempatan kelas murid per tahun ajaran |

#### Grup B — Periode, Penugasan & Bank Soal

| Tabel | Kolom Penting & Tipe | Relasi (FK) & Constraint | Fungsi |
| --- | --- | --- | --- |
| `exam_periods` | `id`, `school_id`, `academic_year_id`, `name`, `exam_type` (`formatif`, `pts`, `pas`, `us`), `start_date`, `end_date` | `school_id -> schools.id`, `academic_year_id -> academic_years.id` | Wadah periode ujian (`computed_status`: Akan Datang / Berlangsung / Selesai) |
| `question_banks` | `id`, `school_id`, `subject_id`, `grade_level`, `title`, `description`, `instructions`, `created_by` | `school_id -> schools.id`, `subject_id -> subjects.id`, `created_by -> users.id` | Kumpulan paket soal per mapel & jenjang beserta deskripsi dan instruksi ujian |
| `question_assignments` | `id`, `exam_period_id`, `teacher_id`, `subject_id`, `class_id`, `question_bank_id` | `exam_period_id -> exam_periods.id`, `teacher_id -> users.id`, `subject_id -> subjects.id`, `class_id -> classes.id`, `question_bank_id -> question_banks.id` | Penugasan guru pembuat soal (memicu notifikasi lonceng ke guru) |
| `question_blueprints` | `id`, `assignment_id`, `question_type` (`pg`, `pg_kompleks`, `benar_salah`, `menjodohkan`, `essay`), `target_count`, `weight_score`, `scoring_mode` (`exact`, `partial`) | `assignment_id -> question_assignments.id` | Kisi-kisi jumlah soal, bobot (hard cap total <= 100), dan cara penilaian (UI Guru difokuskan ke `pg`, `pg_kompleks`, `essay`) |
| `questions` | `id`, `question_bank_id`, `blueprint_id`, `question_type`, `question_text` (HTML + rumus), `options_json`, `answer_key_json` (hidden), `points`, `is_active` | `question_bank_id -> question_banks.id`, `blueprint_id -> question_blueprints.id` | Butir soal individual beserta opsi, kunci, dan bobot poin |

#### Grup C — Pelaksanaan Ujian, Penilaian & Anti-Cheat

| Tabel | Kolom Penting & Tipe | Relasi (FK) & Constraint | Fungsi |
| --- | --- | --- | --- |
| `exam_schedules` | `id`, `exam_period_id`, `subject_id`, `class_id`, `question_bank_id`, `proctor_id`, `exam_date`, `start_time`, `end_time`, `duration_minutes`, `passing_grade`, `token` (`char(6)`), `token_expires_at`, `max_violations` (default `3`), `randomize_questions`, `randomize_options`, `status` (`draft`, `active`, `finished`) | `exam_period_id -> exam_periods.id`, `subject_id -> subjects.id`, `class_id -> classes.id`, `question_bank_id -> question_banks.id`, `proctor_id -> users.id` | Jadwal pelaksanaan ujian, pengawas, token 6 digit, dan aturan pengacakan |
| `exam_schedule_overrides` | `id`, `exam_schedule_id`, `student_id`, `override_type` (`susulan`, `remedial`, `extra_time`), `extra_minutes`, `custom_start_at`, `custom_end_at`, `reason`, `approved_by` | `exam_schedule_id -> exam_schedules.id`, `student_id -> students.id`, `approved_by -> users.id` | Izin susulan, remedial, atau perpanjangan waktu individual |
| `exam_attempts` | `id`, `exam_schedule_id`, `student_id`, `attempt_number`, `question_order_json`, `device_fingerprint`, `active_session_token`, `started_at`, `expires_at`, `submitted_at`, `status` (`in_progress`, `submitted`, `force_submitted`), `violation_count`, `is_locked`, `total_score`, `is_passed` | `exam_schedule_id -> exam_schedules.id`, `student_id -> students.id`, UNIQUE `(exam_schedule_id, student_id, attempt_number)` | Catatan sesi pengerjaan ujian, urutan soal acak, kunci perangkat, & skor akhir |
| `student_answers` | `id`, `exam_attempt_id`, `question_id`, `answer_json`, `is_correct`, `score_awarded`, `graded_by`, `answered_at`, `client_synced_at` | `exam_attempt_id -> exam_attempts.id`, `question_id -> questions.id`, `graded_by -> users.id`, UNIQUE `(exam_attempt_id, question_id)` | Jawaban per butir soal & hasil penilaian otomatis/manual |
| `cheat_logs` | `id`, `exam_attempt_id`, `violation_type` (`tab_switch`, `window_blur`, `app_paused`, `split_screen`), `duration_seconds`, `is_forgiven`, `occurred_at` | `exam_attempt_id -> exam_attempts.id` | Audit pelanggaran anti-cheat & status pemaafan pengawas |

#### Grup D — Notifikasi & Token API

| Tabel | Kolom Penting | Fungsi |
| --- | --- | --- |
| `notifications` | `id` (UUID), `type`, `notifiable_type`, `notifiable_id`, `data`, `read_at` | Notifikasi lonceng in-app (`QuestionAssignmentNotification` & `ExamViolationForceSubmittedNotification`) |
| `personal_access_tokens` | `id`, `tokenable_type`, `tokenable_id`, `name`, `token` (UNIQUE), `abilities`, `last_used_at`, `expires_at` | Sanctum Bearer Token untuk sesi Flutter Mobile (dicabut otomatis saat Reset Login) |

---

### Struktur JSON untuk 5 Tipe Soal

| Tipe Soal | `options_json` (Terkirim ke Murid) | `answer_key_json` (Hidden di Server) | `answer_json` (Jawaban Murid) |
| --- | --- | --- | --- |
| `pg` & `benar_salah` | `[{"id":"A","text":"...","image_url":null}, ...]` | `{"correct":"A"}` | `{"selected":"A"}` |
| `pg_kompleks` | `[{"id":"A","text":"...","image_url":null}, ...]` | `{"correct":["A","C"]}` | `{"selected":["A","C"]}` |
| `menjodohkan` | `{"left":[{"id":"L1","text":"..."}], "right":[{"id":"R1","text":"..."}]}` | `{"pairs":{"L1":"R2","L2":"R1"}}` | `{"pairs":{"L1":"R2","L2":"R1"}}` |
| `essay` | `null` | `{"rubric":"Pedoman penskoran guru..."}` | `{"text":"Jawaban uraian murid..."}` |

---

## 3. Alur Sistem (End-to-End Flows)

### Flow 1 — Siklus Lengkap Multi-Role

```mermaid
flowchart TD
    SA["1. Super Admin\nBuat Sekolah (NPSN) + Admin Sekolah"] --> AS1["2. Admin Sekolah\nSetup Tahun Ajaran Aktif,\nMapel, Data Guru & Kelas (+ Wali Kelas)"]
    AS1 --> WK["3. Wali Kelas\nInput Manual / Import Excel (.xlsx)\nData Murid per Kelas"]
    AS1 --> AS2["4. Admin / Guru Buat Paket Soal\nPilih Jenis Ujian (PSAS/PSAT/STS),\nMapel, Kelas, Deskripsi & Instruksi"]
    AS2 -- "Notifikasi Lonceng" --> G1["5. Guru Pembuat Soal\nSusun Blueprint (PG, PG Kompleks, Essay)\n& Input WYSIWYG atau Import Instan (.docx)"]
    G1 --> AS3["6. Admin / Guru Pengawas\nAtur Jadwal Multi-Mapel per Hari\n(Jam Mulai-Selesai, KKM, Token Unik)"]
    AS3 --> G2["7. Guru Pengawas\nBuka Jadwal Mengawas &\nGenerate Token 6 Karakter"]
    WK --> M["8. Murid (Web / Flutter Mobile)\nMasuk Ujian (No. Absen + Token + Cek Jam)\nKerjakan Soal (Timer Server + Anti-Cheat)"]
    G2 -- "Bagikan Token" --> M
    M -- "Realtime Polling 10s" --> MON["9. Monitoring Ujian (Pengawas / Admin)\nLihat Detail Jawaban, Koreksi Essay Inline,\n& 4 Aksi Darurat"]
    M -- "Submit / Waktu Habis" --> GR["10. Nilai Skala 100\n(Skor Didapat / Skor Maksimum x 100)\n+ Koreksi Manual Essay"]
    GR --> EXP["11. Rekap Nilai Murid & Export Excel (.xlsx)\n(Wali Kelas, Admin Sekolah, Super Admin)"]
```

### Flow 2 — Sequence Diagram Mesin Ujian, Single-Device Lock & Anti-Cheat

```mermaid
sequenceDiagram
    actor Murid as Murid (Web / Flutter)
    participant API as Controller / ExamApiController
    participant SVC as ExamSessionService
    participant DB as MySQL (Transaction + Lock)
    participant Cache as Laravel Cache
    actor Pengawas as Pengawas (Monitoring)

    Murid->>API: Join Ujian (NPSN, NISN, Token, device_fingerprint)
    API->>SVC: joinOrResumeAttempt()
    SVC->>DB: Validasi Sekolah, Murid, Enrollment Kelas, Jadwal/Override & Token
    SVC->>DB: lockForUpdate() cek attempt aktif
    alt Sesi aktif di perangkat berbeda (is_locked = true)
        SVC-->>Murid: Ditolak (Single-Device Lock: minta Reset Login ke Pengawas)
    else Baru atau lanjut di perangkat sama / setelah Reset Login
        SVC->>Cache: Ambil paket soal (Cache 30 menit)
        SVC->>DB: Simpan/update ExamAttempt (question_order_json, expires_at, rotasi token)
        SVC-->>Murid: Kembalikan daftar soal (opsi teracak deterministik crc32, tanpa answer_key_json)
    end

    loop Selama Ujian Berlangsung
        Murid->>API: Autosave jawaban (single / batch offline sync)
        API->>DB: Upsert student_answers (cek expires_at & status = in_progress)
    end

    opt Meninggalkan Tab / Aplikasi > 2–2.5 detik
        Murid->>API: Kirim laporan pelanggaran (violation_type, duration_seconds)
        API->>DB: Catat cheat_logs & naikkan violation_count
        alt violation_count >= max_violations (3/3)
            SVC->>DB: Force Submit + GradingService::recalculateAttempt()
            SVC-->>Pengawas: Kirim ExamViolationForceSubmittedNotification
            SVC-->>Murid: Redirect ke halaman Selesai (force_submitted)
        else Masih di bawah batas
            SVC-->>Murid: Tampilkan peringatan (X / 3)
        end
    end

    Murid->>API: Submit Ujian (atau waktu habis via Scheduler / Auto-Close)
    API->>DB: Hitung nilai via GradingService & tutup sesi (submitted)
    API-->>Murid: Tampilkan konfirmasi selesai
```

### Flow 3 — 4 Aksi Darurat Monitoring Ujian

```mermaid
flowchart LR
    MON["Halaman Monitoring\n(wire:poll.10s +\nAuto-Close Expired)"] --> A1["1. Reset Login\nHapus kunci perangkat,\nrotasi active_session_token,\ncabut Sanctum token lama"]
    MON --> A2["2. Buka Blokir / Maafkan\nTandai cheat_logs is_forgiven=1,\nreset violation_count & is_passed=null,\nkembalikan status in_progress"]
    MON --> A3["3. Tambah Waktu / Susulan\nSimpan exam_schedule_overrides\n(extra_time / susulan / remedial)\n& perpanjang expires_at"]
    MON --> A4["4. Paksa Selesai\nUbah status force_submitted,\nhitung nilai akhir segera"]
```

---

## 4. Matriks Hak Akses (RBAC) & Daftar Route Web

Seluruh panel dilindungi middleware `auth` + `role:{super_admin|school_admin|teacher}` serta pembatasan kepemilikan data per sekolah & guru.

| Role | Prefix Route | Daftar Menu & Endpoint Utama |
| --- | --- | --- |
| **Publik / Auth** | `/` | `/login` (Split-card login + tombol masuk murid), `/logout`, `/storage/{path}` (fallback penyajian gambar tanpa `symlink`) |
| **Murid (Web)** | `/ujian/*` | `/ujian/masuk` (No. Absen + Token + penegakan jam ujian), `/ujian/kerjakan/{attempt}`, `POST .../save-answer`, `POST .../violation`, `POST .../submit`, `/ujian/selesai/{attempt}` |
| **Super Admin** | `/super-admin/*` | `/dashboard` (metrik global + Chart.js donut), `/schools` (CRUD Sekolah + akun Admin Sekolah + Reset Password Admin), `/soal` (Bank Soal lintas sekolah read-only), `/laporan` (Laporan Nilai lintas sekolah + Export `.xlsx`) |
| **Admin Sekolah** | `/admin/*` | `/dashboard`, `/tahun-ajaran` (CRUD + aktivasi tunggal), `/mata-pelajaran`, `/data-guru` (+ Reset Password manual), `/data-kelas` (`1`–`6` / `I`–`XII` + Wali Kelas opsional), `/data-murid` (CRUD Murid per kelas + Import Excel `.xlsx` + Tambah Kelas), `/jadwal-ujian` & `/jadwal-ujian/{period}`, `/petugas-soal`, `/monitoring`, `/nilai-murid` (+ Export `.xlsx`) |
| **Guru** | `/guru/*` | `/dashboard`, `/jadwal-ujian` (Multi-Mapel per hari, Edit Jam, Hapus, Generate Token unik), `/jadwal-ujian/{schedule}/detail` (Monitoring, Detail Jawaban, Koreksi Essay inline, & 4 Aksi Darurat), `/koreksi/{schedule}` (Koreksi Essay manual), `/buat-soal` (+ Buat, Edit, Hapus Paket Soal), `/buat-soal/{assignment}` (Blueprint), `/buat-soal/{assignment}/{blueprint}` (Editor WYSIWYG + Rumus Visual + **Import Instan `.docx`** + Preview Murid) |
| **Guru / Wali Kelas** | `/guru/walikelas/*` | `/walikelas/kelas` (Master Kelas CRUD penuh `1`–`6` / `I`–`XII`), `/walikelas/murid` (Semua kelas sekolah, + Tambah Kelas Baru, CRUD Murid `No. Absen`, Download Template `.xlsx` & Import Excel `nomor_absen`/`no_absen`/`nisn`), `/walikelas/nilai` (Rekap Nilai semua kelas + Export `.xlsx`) |

---

## 5. REST API v1 & Arsitektur Mobile Flutter

### Endpoint REST API (`routes/api.php`)
Dokumentasi interaktif OpenAPI tersedia di `/docs/api` (Dedoc Scramble).

| Method & Endpoint | Auth | Fungsi Utama |
| --- | --- | --- |
| `GET /api/v1/ping` | Publik | Cek konektivitas server dari layar Setup URL Flutter |
| `POST /api/v1/exam/join` | Publik | Validasi `npsn`, `nisn`, `token`, `device_fingerprint` -> mengembalikan Sanctum Bearer token + metadata sesi & `remaining_seconds` |
| `GET /api/v1/exam/{attempt}/questions` | `auth:sanctum` | Ambil daftar soal teracak (opsi teracak deterministik, URL gambar dinamis mengikuti host, tanpa kunci jawaban) + jawaban tersimpan |
| `POST /api/v1/exam/{attempt}/answers` | `auth:sanctum` | Simpan 1 jawaban atau batch array jawaban hasil antrean offline (`client_synced_at`) |
| `POST /api/v1/exam/{attempt}/violations` | `auth:sanctum` | Catat pelanggaran (`app_paused` / `split_screen`); otomatis force-submit & notif pengawas jika mencapai `max_violations` |
| `POST /api/v1/exam/{attempt}/submit` | `auth:sanctum` | Akhiri ujian, hitung nilai otomatis via `GradingService`, dan kunci sesi |

### Struktur & Fitur Aplikasi Flutter (`mobile-flutter/lib/`)

| Modul | File | Fungsi |
| --- | --- | --- |
| **Konfigurasi Server** | `core/config/server_config.dart`, `features/server_setup/server_setup_screen.dart` | Simpan URL server dinamis (LAN / IP / Domain) & uji koneksi `/api/v1/ping` |
| **Networking & Offline Queue** | `core/network/dio_client.dart`, `core/storage/offline_queue_box.dart` | Interceptor Bearer token + penyimpanan lokal `Hive CE` saat sinyal putus, otomatis sinkron via `connectivity_plus` saat online kembali |
| **Keamanan Android** | `android/.../MainActivity.kt`, `AndroidManifest.xml`, `exam_runner_screen.dart` | `FLAG_SECURE` (blokir screenshot/screen recording), `PopScope(canPop: false)` (blokir tombol Back), `WidgetsBindingObserver` (grace period `2.5 detik` anti-cheat) |
| **Mesin Soal & Rumus** | `features/exam_runner/widgets/question_widgets.dart`, `math_rich_text.dart` | 5 widget tipe soal (termasuk garis kurva Bezier `CustomPainter` untuk Menjodohkan & debounce 1.5s Essay) + render rumus `flutter_math_fork` |

---

## 6. Mesin Penilaian & Editor Soal Ramah Guru

### Rumus Penilaian (`GradingService.php`)

| Jenis Soal | Cara Penilaian | Rumus Skor |
| --- | --- | --- |
| **Pilihan Ganda** & **Benar Salah** | Otomatis (Benar / Salah) | Benar = `points`, Salah = `0` |
| **PG Kompleks** (`exact`) | Harus Benar Semua | Pilihan sama persis dengan kunci = `points`, selain itu = `0` |
| **PG Kompleks** (`partial`) | Nilai Sebagian (Parsial) | `max(0, (benar - salah) / jumlah_kunci) * points` |
| **Menjodohkan** (`exact`) | Harus Benar Semua | Semua pasangan benar = `points`, selain itu = `0` |
| **Menjodohkan** (`partial`) | Nilai Sebagian (Parsial) | `(pasangan_benar / total_pasangan) * points` |
| **Essay** | Koreksi Manual Guru | Awal `0` (`is_correct = null`), diperbarui guru di menu Koreksi Essay (`0` s/d `points`) |

- **Total Skor & Kelulusan (Skala 100):** `total_score = round((sum(score_awarded) / sum(points pada sesi)) * 100, 2)`, `is_passed = (total_score >= exam_schedules.passing_grade)`. Soal uraian bernilai `true` (`Benar`) jika skor manual >= 50% bobot butir soal.

### Editor Butir Soal & Import Instan `.docx`
- **Toolbar WYSIWYG:** Tebal (`B`), Miring (`I`), Garis Bawah (`U`), Pangkat (`x²`), Indeks (`H₂`), Daftar Poin/Nomor, Salin-Tempel bersih dari Microsoft Word, dan Popover **Simbol Cepat** (`×`, `÷`, `±`, `≤`, `≥`, `≠`, `°`, `π`, `√`, `½`, `α`, `β`, `θ`, `Δ`, `→`, `⇌`).
- **Pembuat Rumus Visual (`∑ Sisipkan Rumus`):** Tab *Isi Kotak (Mudah)* untuk Pecahan, Pangkat, Akar, & Logaritma + Tab *16 Contoh Rumus Siap Pakai*. Di dalam kotak soal tampil sebagai blok rumus visual yang bisa diklik untuk diedit ulang, sambil tetap tersimpan dalam format standar yang kompatibel dengan Web & Flutter.
- **Import Instan Dokumen Word (`.docx`) (`DocxQuestionImporterService.php`):** Membaca nomor soal (ketik manual maupun `word/numbering.xml` Word), opsi `A.`–`F.`, `Kunci:` & `Rubrik:`, mengekstrak gambar tertanam (`word/media/*`) otomatis untuk soal maupun opsi, menyediakan download template `.docx`, dan pratinjau editable inline sebelum disimpan.
- **Auto-Kompres Gambar (`ImageUploadService.php`):** Gambar soal/opsi (upload langsung maupun dari `.docx`) otomatis di-resize maksimal lebar `1200px` dan dikompres kualitas `80%` (WebP/JPEG) ke `storage/app/public/questions/` dengan pratinjau thumbnail langsung.

---

## 7. Struktur Proyek, Verifikasi & Deployment

```text
cbt-sekolah-antigravity-pack/
├── backend-laravel/              # Aplikasi Laravel 13 + Livewire 4 + REST API v1
│   ├── app/
│   │   ├── Console/Commands/     # CloseExpiredExamAttempts (cbt:close-expired-attempts)
│   │   ├── Exports/              # Excel Export (Template Murid, Nilai, Laporan Lintas Sekolah)
│   │   ├── Http/Controllers/     # LoginController, StudentExamController, Api/V1/ExamApiController
│   │   ├── Imports/              # StudentsImport (validasi duplikat + restore soft-deleted)
│   │   ├── Livewire/             # Panel SuperAdmin, Admin, Teacher, Shared (Monitoring, NotificationBell)
│   │   ├── Models/               # 17 Model Eloquent domain
│   │   ├── Notifications/        # Penugasan Soal & Peringatan Force-Submit
│   │   ├── Services/             # ExamSessionService, GradingService, ExamTokenService, ImageUploadService, DocxQuestionImporterService
│   │   └── Traits/               # BelongsToSchool (Multi-Tenant Global Scope)
│   ├── database/migrations/      # 17 migrasi domain + add description/instructions + notifications + Sanctum
│   ├── database/seeders/         # DatabaseSeeder + CbtDemoExamSeeder (10 soal 5 tipe, Token CBT26X)
│   └── tests/Feature/            # 28 automated tests (225 assertions)
├── mobile-flutter/               # Aplikasi Mobile Flutter (Android & Web target)
├── docs/                         # Blueprint, UAT Checklist, Panduan InfinityFree & Dokumentasi ini
├── deploy-infinityfree/          # (Ignored di Git) Paket siap upload Web-only + dump SQL
├── SETUP_WINDOWS11.bat           # Installer otomatis Windows 11 kosongan
├── START_CBT.bat                 # Launcher harian localhost/LAN
├── CEK_IP_CBT.bat                # Cek alamat IP akses HP/perangkat lain
└── start-dev.ps1                 # Skrip peluncur lokal Windows (MariaDB/SQLite + Laravel + Scheduler)
```

### Status Pengujian Terverifikasi
- **Backend Automated Tests (`php artisan test`):** **28 passed, 225 assertions, 0 failed** (Multi-tenant isolation, Master data CRUD termasuk Data Murid Admin, Master Kelas Guru, Paket/Jadwal Guru, Reset Password Admin & Ganti Password Akun, Storage fallback, Import `.docx` + gambar + numbering Word, Multi-jadwal mapel & rentang jam, Grading skala 100, Exam session, Single-Device Lock, Anti-Cheat 3/3, Monitoring detail jawaban & koreksi essay).
- **Flutter Quality & Tests:** `flutter analyze --no-pub` (**0 issues**), `flutter test --no-pub` (**4/4 passed**).
- **End-to-End Recording:** **14/14 skenario PASS** terekam dalam video MP4 (`test-recordings/01_*.mp4` s/d `14_*.mp4`).

### Pilihan Deployment
1. **Lokal Windows / LAN Sekolah:** Jalankan `start-dev.ps1` — akses via `http://127.0.0.1:8000` atau IP LAN komputer server (Web & Flutter Mobile aktif penuh).
2. **Produksi Penuh (Web + Flutter Mobile + Cron):** VPS Ubuntu (seperti SumoPod / Oracle Cloud Free Tier) dengan Nginx + PHP 8.3 + MariaDB + HTTPS (Certbot) + Cron `* * * * * php artisan schedule:run`.
3. **Demo Web-Only Gratis (Tanpa Flutter):** Paket siap upload sudah tersedia di `deploy-infinityfree/` mengikuti panduan `docs/DEPLOY_INFINITYFREE.md`.
