# Fase 6: Monitoring Ujian, Aksi Darurat Pengawas, Koreksi Essay & Rekap Nilai

Ikuti aturan di `docs/prompts/00_AGENT_RULES_AND_CONTEXT.md` dan `docs/prompts/00B_TECHNICAL_ADDENDUM.md`.

## Tugas 1: Halaman Monitoring Ujian (Admin Sekolah & Pengawas)
1. Buat halaman **Monitoring Ujian** (`/admin/monitoring` untuk Admin Sekolah dan `/guru/jadwal-ujian/{schedule}/detail` untuk Pengawas):
   - Panggil pengecekan sesi kedaluwarsa (`cbt:close-expired-attempts` service) secara ringan saat halaman dimuat agar status selalu akurat.
   - Gunakan Livewire polling (`wire:poll.10s`) agar daftar peserta terbarui otomatis setiap 10 detik tanpa membebani server localhost.
   - Tampilkan kartu ringkasan: Total Peserta, Sedang Mengerjakan, Selesai, Bermasalah (pelanggaran >= 1 atau terkunci).
   - Tabel peserta menampilkan: Nama, NISN, Kelas, Waktu Mulai, Sisa Waktu, Progres Soal (`X/N`), Pelanggaran (`X/3`), Status (`Sedang Mengerjakan`, `Selesai`, `Paksa Selesai`), dan **Menu Aksi Darurat**:
     1. **Reset Login (Buka Kunci Perangkat):** Mengosongkan `device_fingerprint` & `is_locked = false` agar murid yang HP-nya mati/hang bisa melanjutkan di HP cadangan.
     2. **Buka Blokir / Maafkan Pelanggaran:** Menampilkan daftar `cheat_logs` murid, menandai log terpilih `is_forgiven = true`, mengurangi `violation_count`, dan jika statusnya `force_submitted` namun waktu masih ada, mengembalikan status ke `in_progress`.
     3. **Tambah Waktu / Susulan (`exam_schedule_overrides`):** Modal untuk memberi tambahan menit (`extra_minutes`) dan langsung memperbarui `exam_attempts.expires_at`, atau membuka jadwal susulan khusus murid tertentu.
     4. **Paksa Selesai:** Menutup sesi dan menghitung nilai secara manual.

## Tugas 2: Koreksi Manual Essay & Nilai Murid (Panel Guru / Wali Kelas)
1. **Halaman Koreksi Essay (`/guru/koreksi/{schedule}`):**
   - Menampilkan daftar murid yang memiliki jawaban bertipe `essay` yang belum dikoreksi (`graded_by == null`).
   - Tampilkan teks soal, rubrik penilaian guru (`answer_key_json.rubric`), jawaban murid, dan input skor (`0` s/d `points` maksimal soal).
   - Saat disimpan, otomatis panggil ulang `GradingService` untuk menghitung ulang `exam_attempts.total_score` dan `is_passed`.
2. **Halaman Nilai Murid (`/guru/walikelas/nilai`):**
   - Filter berdasarkan Periode Ujian dan Mata Pelajaran (khusus kelas yang diwali oleh guru tersebut; Admin Sekolah juga memiliki akses lihat semua kelas).
   - Tampilkan tabel: NISN, Nama Murid, Nilai per Mapel, KKM, Status Tuntas/Belum Tuntas, dan tombol **"Ekspor Excel (.xlsx)"** menggunakan `maatwebsite/excel` yang sudah terformat rapi siap pindah ke rapor.

## Tugas 3: Pusat Notifikasi Lonceng
1. Buat komponen Livewire `NotificationBell` di topbar seluruh panel:
   - Menampilkan daftar notifikasi terbaru (penugasan buat soal, peringatan murid terkena batas pelanggaran 3/3).
   - Tombol "Tandai semua dibaca" (`markAsRead`).

## Tugas 4: Verifikasi Akhir & Dokumentasi Menjalankan di Windows
1. Jalankan seluruh suite pengujian: `php artisan test` di `./backend-laravel` dan `flutter analyze` di `./mobile-flutter`.
2. Buat file `README_WINDOWS.md` di root proyek berisi panduan langkah demi langkah menjalankan sistem dari nol di Windows (Laragon/Herd, migrasi & seeder, akun demo tiap role, `npm run build`, `start-dev.ps1`, cek IP dengan `ipconfig`, dan menjalankan Flutter di Emulator atau HP fisik).
