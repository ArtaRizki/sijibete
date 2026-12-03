# Blueprint Sistem CBT Sekolah (Web & Mobile)

Dokumen ini merangkum arsitektur fungsional, Use Case, Flowchart, DFD Level 0 & 1, Diagram ERD Final (18 Tabel), serta standar format JSON & rumus skoring untuk 5 tipe soal.

---

## 1. Pemetaan Aktor & Ruang Lingkup Versi 1 (MVP) vs Versi 2

| Aktor | Platform | Modul & Tanggung Jawab Utama |
| :--- | :--- | :--- |
| **Super Admin (Admin CBT)** | Web | Mengelola Data Sekolah (multi-tenant NPSN), Dashboard global (ruang aktif, sesi bulanan, progres per tingkat, status ujian, sesi bermasalah), pantauan Bank Soal & Laporan Ujian lintas sekolah. |
| **Admin Sekolah** | Web | Mengelola Tahun Ajaran, Mata Pelajaran (+ KKM default), Data Guru (+ reset password manual), Data Kelas (tingkat I-XII + Wali Kelas), Periode & Jadwal Ujian, Petugas Soal, dan Monitoring Ujian. |
| **Guru (Pengawas, Pembuat Soal, Wali Kelas)** | Web | **Pengawas:** Jadwal mengawas, Generate Token 6 digit, aksi darurat Monitoring. **Pembuat Soal:** 5 tipe soal (PG, PG Kompleks, Benar-Salah, Menjodohkan, Essay) + LaTeX + preview + koreksi essay. **Wali Kelas:** Data Murid (+ Import Excel) & Rekap/Ekspor Nilai Murid. |
| **Murid (Peserta)** | Web & Mobile (Flutter) | Masuk ujian via NISN + Token, countdown server, 5 tipe soal (termasuk Menjodohkan interaktif), autosave + offline queue (Flutter), Single-Device Lock, dan Anti-Contek (batas 3 pelanggaran -> auto-submit). |

### Prioritas Fitur
- **Masuk Versi 1 (MVP Localhost):** Multi-sekolah (NPSN), Tahun Ajaran & histori rombel, KKM (`passing_grade`), SoftDeletes, Bank Soal Induk reusable, Single-Device Lock + Reset Login, Anti-Contek + grace period 2-3 detik + Buka Blokir Pengawas, Offline Queue Flutter, Cache soal Laravel, 5 tipe soal + LaTeX + gambar opsi terkompresi, skoring parsial, Ujian Susulan / Tambah Waktu individu, Reset Password manual, Notifikasi lonceng database, Auto-submit sesi kedaluwarsa, Ekspor Nilai Excel.
- **Ditunda ke Versi 2:** WebSocket penuh (Laravel Reverb), Import soal massal dari Word/Excel, Analisis Butir Soal, Soal Audio (Listening), dan email SMTP untuk Lupa Password.

---

## 2. Use Case Diagram (Struktur Aktor)
- **Super Admin:** Login -> Kelola Data Sekolah -> Lihat Dashboard Global, Bank Soal Lintas Sekolah & Laporan Ujian.
- **Admin Sekolah:** Login -> Kelola Tahun Ajaran, Mapel, Guru (+ Reset Password), Kelas -> Buat Periode & Jadwal Ujian -> Tugaskan Petugas Soal -> Monitoring Ujian (Reset Login, Buka Blokir, Tambah Waktu/Susulan, Paksa Selesai).
- **Guru:** Login -> Buat & Preview Bank Soal (`<<include>>` Cek Penugasan Aktif) -> Kelola Jadwal Mengawas (`<<extend>>` Generate/Refresh Token) -> Koreksi Essay -> *(Jika Wali Kelas)* Kelola Data Murid (+ Import Excel) & Ekspor Nilai Murid.
- **Murid:** Masuk Ujian dengan NISN & Token (`<<include>>` Validasi Jadwal Aktif, Token & Single-Device Lock) -> Kerjakan Soal & Autosave / Offline Queue -> Deteksi Anti-Contek (`<<extend>>` Auto-Submit jika pelanggaran = 3) -> Kumpulkan Jawaban.

---

## 3. Flowchart Alur Kritis Ujian & Anti-Contek

```mermaid
flowchart TD
    A([Mulai]) --> B[Murid Input NISN & Token]
    B --> C{NISN, Token & Jadwal Valid?}
    C -- Tidak --> D[Tampilkan Pesan Error] --> B
    C -- Ya --> E{Sudah Ada Sesi Berjalan?}
    E -- Tidak --> F[Buat exam_attempt, Kunci Device & Catat expires_at Server]
    E -- Ya --> E2{Device Fingerprint Cocok / Tidak Terkunci?}
    E2 -- Tidak --> D2[Tolak: Minta Pengawas Reset Login] --> B
    E2 -- Ya --> G[Muat Ulang Sisa Waktu & Jawaban Tersimpan]
    F --> H[Tampilkan Halaman Soal + Aktifkan Listener Anti-Contek]
    G --> H
    H --> I{Keluar Window / Pindah App > Grace Period?}
    I -- Ya --> J[Tambah violation_count + Simpan Cheat Log]
    J --> K{Pelanggaran >= 3?}
    K -- Tidak --> L[Tampilkan Modal Peringatan X/3] --> H
    K -- Ya --> P[Auto-Submit & Kunci Sesi]
    I -- Tidak --> M[Murid Menjawab Soal / Autosave + Offline Queue]
    M --> N{Waktu Habis atau Klik Kumpulkan?}
    N -- Tidak --> H
    N -- Ya --> P
    P --> Q[Hitung Skor Otomatis PG/PGK/BS/Menjodohkan]
    Q --> R([Selesai - Status Submitted])
```

---

## 4. DFD (Data Flow Diagram) Level 0 & Level 1
- **DFD Level 0 (Diagram Konteks):** Proses sentral **"Sistem CBT Sekolah"** berinteraksi dengan 4 entitas eksternal (Super Admin, Admin Sekolah, Guru, Murid).
- **DFD Level 1 (Dekomposisi 5 Proses Utama):**
  1. **P1. Manajemen Multi-Sekolah & Master Data** -> `D1: Master (Schools, Academic Years, Users, Subjects, Classes, Students, Enrollments)`
  2. **P2. Penjadwalan, Penugasan & Override** -> membaca `D1`, menyimpan ke `D2: Periods, Schedules, Assignments, Overrides`
  3. **P3. Manajemen Bank Soal** -> memvalidasi `D2`, menyimpan ke `D3: Question Banks, Blueprints, Questions`
  4. **P4. Eksekusi Ujian & Anti-Contek** -> membaca `D2` & `D3` (via Cache), menyimpan ke `D4: Exam Attempts, Student Answers, Cheat Logs`
  5. **P5. Penilaian, Koreksi Essay & Rekapitulasi** -> membaca `D3` & `D4`, menyimpan nilai akhir & ketuntasan ke `D5: Grades, Reports & Notifications`

---

## 5. Diagram ERD Final (18 Tabel)

```mermaid
erDiagram
    schools ||--o{ academic_years : has
    schools ||--o{ users : has
    schools ||--o{ subjects : has
    schools ||--o{ students : has
    academic_years ||--o{ classes : contains
    academic_years ||--o{ exam_periods : contains

    users ||--o{ classes : "wali_kelas (homeroom)"
    classes ||--o{ student_class_enrollments : has
    students ||--o{ student_class_enrollments : enrolled_in

    schools ||--o{ question_banks : owns
    subjects ||--o{ question_banks : categorizes
    question_banks ||--o{ questions : contains

    exam_periods ||--o{ question_assignments : assigns
    users ||--o{ question_assignments : "guru_pembuat_soal"
    question_banks ||--o{ question_assignments : uses
    question_assignments ||--o{ question_blueprints : defines
    question_blueprints ||--o{ questions : maps_to

    exam_periods ||--o{ exam_schedules : schedules
    classes ||--o{ exam_schedules : takes
    subjects ||--o{ exam_schedules : tests
    users ||--o{ exam_schedules : "pengawas (proctor)"
    question_banks ||--o{ exam_schedules : pulls_from

    exam_schedules ||--o{ exam_schedule_overrides : allows_exception
    students ||--o{ exam_schedule_overrides : receives

    exam_schedules ||--o{ exam_attempts : records
    students ||--o{ exam_attempts : attempts
    exam_attempts ||--o{ student_answers : contains
    questions ||--o{ student_answers : answered_by
    exam_attempts ||--o{ cheat_logs : tracks
```

---

## 6. Standar Format JSON & Aturan Skoring 5 Tipe Soal

### A. Pilihan Ganda (`pg`) & Benar-Salah (`benar_salah`)
- `options_json`:
```json
[
  { "id": "A", "text": "<p>Hukum Newton I: $\sum F = 0$</p>", "image_url": null },
  { "id": "B", "text": "<p>Hukum Newton II</p>", "image_url": "questions/opt_b.webp" }
]
```
- `answer_key_json`: `{ "correct": "A" }`
- `answer_json` (Murid): `{ "selected": "A" }`
- **Skoring:** 100% poin jika cocok, 0 jika salah.

### B. Pilihan Ganda Kompleks (`pg_kompleks`)
- `options_json`: Sama seperti PG (mendukung multi-pilihan & gambar per opsi).
- `answer_key_json`: `{ "correct": ["A", "C", "D"] }`
- `answer_json` (Murid): `{ "selected": ["A", "C"] }`
- **Skoring (`partial`):** `max(0, (Benar_Dipilih - Salah_Dipilih) / Total_Kunci_Benar) * Poin_Soal`

### C. Menjodohkan (`menjodohkan`)
- `options_json`:
```json
{
  "left": [
    { "id": "L1", "text": "Satuan Gaya", "image_url": null },
    { "id": "L2", "text": "Satuan Energi", "image_url": null }
  ],
  "right": [
    { "id": "R1", "text": "Joule", "image_url": null },
    { "id": "R2", "text": "Newton", "image_url": null }
  ]
}
```
- `answer_key_json`: `{ "pairs": { "L1": "R2", "L2": "R1" } }`
- `answer_json` (Murid): `{ "pairs": { "L1": "R2", "L2": "R1" } }`
- **Skoring (`partial`):** `(Jumlah_Pasangan_Benar / Total_Pasangan_Kunci) * Poin_Soal`

### D. Essay (`essay`)
- `options_json`: `null`
- `answer_key_json`: `{ "rubric": "Menjelaskan definisi beserta rumus dan contoh penerapannya." }`
- `answer_json` (Murid): `{ "text": "Jawaban panjang murid..." }`
- **Skoring:** Awal `0` (`is_correct = null`), lalu dinilai manual oleh guru antara `0` s/d `points`.
