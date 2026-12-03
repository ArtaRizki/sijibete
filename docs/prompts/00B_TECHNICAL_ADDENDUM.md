# Technical Addendum — Aturan Tambahan Wajib (Berlaku di Semua Fase)

Terapkan aturan tambahan berikut bersamaan dengan `00_AGENT_RULES_AND_CONTEXT.md`:

1. **Dynamic Media URL untuk Localhost/LAN:**
   - Simpan seluruh path gambar soal dan opsi sebagai path relatif di database (contoh: `questions/soal_123.webp`).
   - Pada API Resource (`/api/v1/*`), selalu bangun URL penuh secara dinamis menggunakan `request()->getSchemeAndHttpHost() . '/storage/' . $path` agar gambar tetap tampil di `localhost`, Android Emulator (`10.0.2.2`), maupun HP fisik di jaringan LAN (`192.168.x.x`).

2. **Kompresi Gambar Otomatis:**
   - Buat helper `App\Services\ImageUploadService` (menggunakan GD bawaan PHP) yang otomatis meresize gambar soal/opsi maksimal lebar `1200px` dan mengompres ke kualitas 80% (WebP/JPEG) sebelum disimpan ke `storage/app/public/questions/`.

3. **Acak Opsi Deterministik & Proteksi Race Condition:**
   - Tambahkan kolom `randomize_options` (boolean, default `true`) pada tabel `exam_schedules` dan kolom `attempt_number` (unsignedTinyInteger, default `1`) dengan unique index `(exam_schedule_id, student_id, attempt_number)` pada `exam_attempts`.
   - Jika `randomize_options == true`, acak urutan opsi PG/PG Kompleks dan Kolom Kanan Menjodohkan secara deterministik menggunakan seed `crc32($attempt->id . '-' . $question->id)` agar urutan konsisten saat reload tetapi berbeda antar murid.
   - Bungkus proses `joinExam` dan `submitExam` dalam `DB::transaction()` + `lockForUpdate()` untuk mencegah data ganda akibat klik berulang.

4. **Auto-Submit Sesi Kedaluwarsa:**
   - Buat Artisan Command `php artisan cbt:close-expired-attempts` yang mencari seluruh `exam_attempts` berstatus `in_progress` dengan `expires_at <= now()->subMinute()`, lalu otomatis menjalankan `GradingService` dan mengubah statusnya menjadi `force_submitted`.
   - Daftarkan command tersebut di Laravel Scheduler (`routes/console.php`) agar berjalan setiap menit (`->everyMinute()`), dan panggil juga saat halaman Monitoring dibuka.

5. **Kelengkapan UI & Routing:**
   - Pada Panel Guru (`Buat Soal`), wajib sediakan tombol **"Preview Tampilan Murid"** (modal/halaman pratinjau dengan render KaTeX dan simulasi Menjodohkan).
   - Pada Panel Super Admin, hubungkan tombol **"Kelola Soal"** ke halaman daftar bank soal lintas sekolah (read-only + filter sekolah) dan **"Laporan Ujian"** ke halaman rekap hasil ujian lintas sekolah (ekspor Excel).
   - Dropdown **Tingkat Kelas** harus menyediakan pilihan lengkap `I` s/d `XII`.
   - Pastikan `config/cors.php` mengizinkan akses ke path `api/*` dan `sanctum/csrf-cookie` dengan `allowed_origins => ['*']` untuk kebutuhan pengembangan localhost.
