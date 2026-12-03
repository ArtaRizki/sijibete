# Fase 4: Mesin Ujian Web, Auto-Grading Service, Anti-Contek & REST API Mobile

Ikuti aturan di `docs/prompts/00_AGENT_RULES_AND_CONTEXT.md` dan `docs/prompts/00B_TECHNICAL_ADDENDUM.md`.

## Tugas 1: Grading & Exam Core Services (Shared oleh Web & API)
Buat service terpisah di `app/Services/` agar logika Web dan API Mobile 100% identik:
1. **`ExamSessionService`:**
   - `joinExam(nisn, token, deviceFingerprint)` (WAJIB dibungkus `DB::transaction()` + `lockForUpdate()` untuk cegah race condition):
     - Validasi NISN terdaftar pada kelas jadwal ujian terkait (atau memiliki `exam_schedule_overrides` bertipe `susulan`/`remedial`).
     - Validasi token cocok, belum kedaluwarsa, dan waktu saat ini masuk rentang jadwal (atau rentang `custom_start_at`-`custom_end_at` pada override).
     - Jika sudah ada `exam_attempt` berstatus `in_progress`:
       - Cek **Single-Device Lock**: jika `device_fingerprint` berbeda dan `is_locked == true`, tolak dengan error `"Akun sedang aktif di perangkat lain. Minta pengawas untuk Reset Login."`
       - Jika sama, lanjutkan sesi beserta sisa waktu server (`expires_at - now()`).
     - Jika belum ada: buat `exam_attempt` baru (`attempt_number` sesuai riwayat), tentukan `question_order_json` (acak jika `randomize_questions = true`), hitung `expires_at` (+ `extra_minutes` jika ada override), kunci `device_fingerprint`, dan buat `active_session_token`.
   - **Caching Soal & Acak Opsi Deterministik:**
     - Simpan daftar soal dari `question_bank_id` (tanpa `answer_key_json`) di Laravel Cache selama 30 menit (`Cache::remember("exam_bank_{$bankId}_questions", ...)`).
     - Jika `randomize_options == true`, acak urutan opsi PG/PG Kompleks dan Kolom Kanan Menjodohkan secara deterministik dengan seed `crc32($attempt->id . '-' . $question->id)`.
   - **Dynamic Media URL:** Saat mengirim data soal/opsi ke API, ubah path relatif gambar menjadi URL penuh menggunakan `request()->getSchemeAndHttpHost() . '/storage/' . $path`.
2. **`GradingService`:**
   - Hitung skor otomatis tiap tipe soal:
     - `pg` & `benar_salah`: penuh jika cocok, 0 jika salah.
     - `pg_kompleks`: jika `scoring_mode == partial`, gunakan rumus `max(0, (benar_dipilih - salah_dipilih) / total_kunci_benar) * points`. Jika `exact`, harus 100% sama.
     - `menjodohkan`: jika `scoring_mode == partial`, `(jumlah_pasangan_benar / total_pasangan_kunci) * points`. Jika `exact`, harus semua pasangan benar.
     - `essay`: biarkan `is_correct = null` dan `score_awarded = 0` hingga dikoreksi guru.
   - Update `exam_attempts.total_score` dan `is_passed = (total_score >= exam_schedule.passing_grade)`.
3. **Artisan Command Auto-Submit Sesi Kedaluwarsa:**
   - Buat `php artisan cbt:close-expired-attempts` untuk memproses seluruh `exam_attempts` `in_progress` dengan `expires_at <= now()->subMinute()` menjadi `force_submitted` + hitung nilai otomatis. Daftarkan di `routes/console.php` (`->everyMinute()`).

## Tugas 2: Halaman Ujian Murid (Web)
1. **Masuk Ujian (`/ujian/masuk`):**
   - Form input **NISN** dan **Token Ujian**, lengkap dengan kartu **Panduan Singkat** di sebelah kanan dan tombol "Mulai Ujian" serta tombol "Kembali".
2. **Halaman Pengerjaan Ujian (`/ujian/kerjakan/{attempt}`):**
   - **Header Biru Sticky:** Mapel, Kelas, Nama, NISN, Token, Progress Bar persentase soal terjawab, dan **Sisa Waktu** (countdown sinkron dengan `expires_at` server).
   - **Area Kiri (Kartu Soal):** Nomor soal (`SOAL X / N`), Poin, teks soal (render KaTeX + gambar), area jawaban sesuai 5 tipe:
     - Untuk **Menjodohkan**: buat UI interaktif **Kolom Kiri vs Kolom Kanan** dengan garis lengkung SVG warna-warni (klik titik kiri lalu klik titik kanan untuk menghubungkan; klik titik kiri yang sudah terhubung untuk menghapus pasangan; satu jawaban kanan hanya bisa dipakai sekali).
     - Status badge ("Sudah dijawab" / "Belum dijawab"), tombol `Soal Sebelumnya` & `Soal Selanjutnya`.
   - **Area Kanan:** Grid **Nomor Soal** (Biru = sedang dilihat, Hijau = sudah dijawab, Abu-abu = belum dijawab) dan tombol **"Kumpulkan Jawaban"** (dengan modal konfirmasi).
   - **Autosave:** Setiap kali murid memilih jawaban atau berpindah soal, simpan otomatis ke server via Livewire/AJAX.
   - **Anti-Contek Web (Alpine.js):**
     - Deteksi `document.visibilitychange` dan `window.blur` dengan **grace period 2 detik** untuk menghindari false positive klik tidak sengaja.
     - Kirim pelanggaran ke server (`cheat_logs` + increment `violation_count`).
     - Tampilkan modal **"Peringatan Anti-Contek"** (menampilkan `Pelanggaran: X / 3. Jika mengulang, ujian akan otomatis dikumpulkan.` dan tombol `Kembali ke Ujian`).
     - Jika mencapai `max_violations` (3/3), langsung jalankan `force_submitted`, arahkan ke halaman Selesai, dan kirim notifikasi database ke pengawas jadwal.

## Tugas 3: REST API untuk Flutter (`/api/v1/...`)
Gunakan Laravel Sanctum (token khusus sesi ujian) dan pastikan dokumentasi otomatis Dedoc Scramble tersedia di `/docs/api`:
1. `GET /api/v1/ping` — cek koneksi IP localhost dari HP Flutter.
2. `POST /api/v1/exam/join` — body: `{nisn, token, device_fingerprint}`. Return: `access_token`, detail `attempt` (`expires_at`, `server_now`, `violation_count`, `max_violations`), detail jadwal/murid.
3. `GET /api/v1/exam/{attempt}/questions` — return daftar soal terurut sesuai `question_order_json` (TANPA `answer_key_json`, dengan URL gambar dinamis & opsi teracak deterministik) + jawaban tersimpan sebelumnya.
4. `POST /api/v1/exam/{attempt}/answers` — mendukung simpan satuan maupun **batch sync** (`answers: [{question_id, answer_json, client_timestamp}]`) untuk sinkronisasi *offline queue* Flutter.
5. `POST /api/v1/exam/{attempt}/violations` — body: `{violation_type, duration_seconds}`. Return: `{violation_count, max_violations, is_force_submitted}`.
6. `POST /api/v1/exam/{attempt}/submit` — menyelesaikan ujian (dalam `DB::transaction()`) dan mengembalikan ringkasan status (tanpa membocorkan kunci jawaban).

## Kriteria Verifikasi
- Buat Feature Test untuk semua endpoint API `/api/v1/exam/*` termasuk skenario:
  1. Single-Device Lock menolak perangkat kedua.
  2. Skoring parsial PG Kompleks & Menjodohkan akurat.
  3. Pelanggaran ke-3 memicu `force_submitted`.
  4. Response `/questions` dijamin tidak mengandung field `answer_key_json` dan URL gambar mengikuti host request.
  5. Command `cbt:close-expired-attempts` menutup sesi kedaluwarsa.
- Jalankan `php artisan test` hingga seluruh tes hijau.
