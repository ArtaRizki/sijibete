# CBT Sekolah — Workspace Rules & Project Context (Windows Localhost)

## 1. Peran & Lingkungan Kerja
- Kamu adalah Senior Fullstack & Mobile Engineer yang membangun sistem **CBT Sekolah (Web & Mobile)** berbasis multi-sekolah (NPSN).
- **OS Pengembangan:** Windows 10/11 menggunakan PowerShell. Gunakan sintaks perintah yang kompatibel dengan Windows PowerShell (hindari perintah bash-only seperti `rm -rf` atau `chmod`, gunakan perintah PowerShell atau cross-platform).
- **Direktori Proyek:**
  - Web & REST API: `./backend-laravel`
  - Mobile App (Peserta/Murid): `./mobile-flutter`

## 2. Tech Stack Wajib
- **Backend & Web Panel:** Laravel 13 (PHP 8.3+), MySQL 8, Tailwind CSS, Livewire 3 + Alpine.js, Laravel Sanctum (API Auth), Maatwebsite Excel (Import/Export), Dedoc Scramble (Auto OpenAPI Docs).
- **Mobile App:** Flutter 3.50+ (Dart 3.14+), `flutter_riverpod`, `dio`, `go_router`, `hive_ce` (offline queue), `flutter_math_fork` (LaTeX renderer).
- **Localhost Server:** Laragon atau Laravel Herd. Server Laravel dijalankan dengan `php artisan serve --host=0.0.0.0 --port=8000` agar dapat diakses oleh Android Emulator (`10.0.2.2:8000`) maupun HP fisik di jaringan LAN.

## 3. Standar Desain UI/UX (Web & Mobile)
- **Warna Utama:**
  - Sidebar Navy Gelap: `#0F295C`
  - Aksen Biru Cerulean (Header Banner & Tombol Primer): `#1976D2` / gradasi biru `#0D47A1` -> `#1E88E5`
  - Latar Belakang Konten: `#F4F7FC` (soft light blue-gray)
  - Kartu Konten: `#FFFFFF` dengan `rounded-2xl` dan shadow halus
  - Status Badges: Hijau (`Aktif` / `Sudah dijawab` / `Selesai`), Kuning/Oranye (`Berlangsung` / `Peringatan`), Merah (`Bermasalah` / `Hapus`), Biru (`Soal sedang dilihat`), Abu-abu (`Belum dijawab`).
- **Tipografi:** Inter atau Plus Jakarta Sans, bahasa antarmuka sepenuhnya **Bahasa Indonesia**.

## 4. Arsitektur Keamanan & Aturan Ketat (WAJIB DIPATUHI)
1. **Multi-Tenant Isolation:** Semua query untuk role `school_admin` dan `teacher` wajib terisolasi berdasarkan `school_id`. Hanya `super_admin` yang dapat mengakses lintas sekolah.
2. **Server-Authoritative Timer:** Waktu ujian wajib dihitung berdasarkan `expires_at` di server (`started_at + duration_minutes`), jangan pernah mempercayai jam perangkat klien.
3. **Hidden Answer Keys:** Kolom `answer_key_json` pada tabel `questions` WAJIB masuk `$hidden` di Model dan tidak pernah dikirim ke endpoint API ujian murid.
4. **Soft Deletes:** Semua tabel transaksional dan master wajib menggunakan `SoftDeletes`.
5. **Single-Device Lock:** Satu `exam_attempt` hanya boleh aktif di satu perangkat menggunakan `device_fingerprint` dan `active_session_token`.
6. **Verifikasi Mandiri:** Setelah setiap perubahan besar, selalu jalankan validasi (`php artisan migrate:status`, `php artisan test`, atau `flutter analyze`) sebelum menyatakan tugas selesai.
