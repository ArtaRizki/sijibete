# Fase 3: Periode Ujian, Jadwal, Petugas Soal, Bank Soal (5 Tipe) & Token Pengawas

Ikuti aturan di `docs/prompts/00_AGENT_RULES_AND_CONTEXT.md` dan `docs/prompts/00B_TECHNICAL_ADDENDUM.md`.

## Tugas 1: Periode Ujian & Detail Jadwal (Admin Sekolah)
1. **Halaman Jadwal Ujian (`/admin/jadwal-ujian`):**
   - Form **Tambah Periode Ujian**: Nama Periode (mis. `PAS Genap 2026`), Jenis Ujian (`Formatif`, `PTS`, `PAS`, `US`), Tanggal Mulai, Tanggal Selesai.
   - Tabel **Daftar Periode Ujian** menampilkan badge status otomatis (`Pending` / `Aktif` / `Tidak Aktif`), serta tombol `Detail`, `Edit`, `Hapus`.
2. **Halaman Detail Periode (`/admin/jadwal-ujian/{period}`):**
   - CRUD **Jadwal Ujian** di dalam periode tersebut: Pilih Mapel, Kelas, Bank Soal, Guru Pengawas (`proctor_id`), Tanggal Ujian, Jam Mulai, Jam Selesai, Durasi (menit), KKM (`passing_grade`, default dari mapel), Batas Pelanggaran (default 3), opsi Acak Soal (`randomize_questions`), dan opsi Acak Opsi (`randomize_options`).

## Tugas 2: Petugas Soal (Admin Sekolah)
1. **Halaman Petugas Soal (`/admin/petugas-soal`):**
   - Admin Sekolah menugaskan Guru tertentu pada Periode Aktif untuk Mapel & Kelas tertentu, sekaligus memilih **Bank Soal Induk** yang sudah ada atau otomatis membuat Bank Soal baru.
   - Kirim notifikasi database (`App\Notifications\QuestionAssignmentNotification`) ke guru yang ditugaskan agar muncul di ikon lonceng topbar guru.

## Tugas 3: Modul Buat Soal — 5 Tipe Soal (Panel Guru)
1. **Daftar Penugasan (`/guru/buat-soal`):** Hanya menampilkan penugasan milik guru yang login pada periode aktif.
2. **Halaman Jenis Soal / Blueprint (`/guru/buat-soal/{assignment}`):**
   - Tampilkan kartu Detail Penugasan (Mapel & Kelas).
   - Form tambah jenis soal: Dropdown (`Pilihan Ganda`, `Pilihan Ganda Kompleks`, `Benar Salah`, `Menjodohkan`, `Essay`), input Jumlah Soal, Bobot Nilai, dan Mode Skoring (`partial` / `exact`).
   - Validasi keras: Total `weight_score` seluruh blueprint dalam satu penugasan tidak boleh melebihi `100`.
   - Tabel Blueprint menampilkan: Jenis, Jumlah Soal, Soal Dibuat (terhitung otomatis), Nilai (`skor_terpakai/bobot`), dan tombol **"Buat Soal"**.
3. **Editor Butir Soal (`/guru/buat-soal/{assignment}/{blueprint}`) + Kompresi Gambar + Preview:**
   - Gunakan `App\Services\ImageUploadService` (GD bawaan PHP) untuk otomatis meresize gambar (maks lebar `1200px`, kualitas 80% WebP/JPEG) dan menyimpan **path relatif** (`questions/...`).
   - Gunakan Rich Text Editor dengan dukungan **render preview LaTeX** (KaTeX) secara langsung.
   - Sediakan tombol **"Preview Tampilan Murid"** (modal/halaman pratinjau yang merender KaTeX, gambar opsi, dan simulasi garis Menjodohkan).
   - Simpan format JSON sesuai standar baku:
     - **PG & Benar-Salah:** `options_json`: `[{"id":"A","text":"...","image_url":null}, ...]`, `answer_key_json`: `{"correct":"A"}`. (Untuk Benar-Salah otomatis sediakan opsi `Benar` & `Salah`).
     - **PG Kompleks:** `options_json` sama dengan PG (tiap opsi bisa diberi gambar), `answer_key_json`: `{"correct":["A","C"]}` (checkbox multi-pilihan).
     - **Menjodohkan:** Form dinamis Kolom Kiri (`L1`, `L2`, ...) dan Kolom Kanan (`R1`, `R2`, ...) + pemilihan pasangan kunci. `options_json`: `{"left":[...],"right":[...]}`, `answer_key_json`: `{"pairs":{"L1":"R2","L2":"R1"}}`.
     - **Essay:** `options_json`: `null`, `answer_key_json`: `{"rubric":"Pedoman penskoran guru..."}`.
   - Hitung otomatis poin default per butir (`weight_score / target_count`), namun izinkan guru menyesuaikan poin selama total tidak melebihi bobot blueprint.

## Tugas 4: Jadwal Mengawas & Generate Token (Panel Guru)
1. **Halaman Jadwal Ujian Saya (`/guru/jadwal-ujian`):**
   - Menampilkan jadwal yang menugaskan guru tersebut sebagai pengawas (`proctor_id`).
   - Kolom: Periode, Tanggal, Waktu, Durasi, Status, Mapel, Kelas, Token, Keterangan, Aksi (`Detail Ujian` & `Generate Token`).
   - Tombol **Generate Token** menghasilkan 6 karakter alfanumerik kapital acak tanpa karakter ambigu (hindari `0, O, I, 1`), menyimpan `token` dan `token_expires_at`, serta bisa di-refresh sewaktu-waktu oleh pengawas.

## Kriteria Verifikasi
- Jalankan `php artisan storage:link` di PowerShell.
- Buat Feature Test untuk memastikan:
  1. Guru tidak bisa membuat soal di luar penugasannya.
  2. Total bobot blueprint > 100 ditolak validasi.
  3. Kelima tipe soal tersimpan dengan format `options_json` dan `answer_key_json` yang valid, serta `answer_key_json` tersembunyi saat model diserialisasi ke JSON.
  4. Generate Token menghasilkan 6 karakter valid dan hanya bisa dilakukan oleh pengawas jadwal terkait atau Admin Sekolah.
