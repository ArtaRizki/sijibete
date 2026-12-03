# Fase 2: Autentikasi Web, Layout Multi-Role & Modul Master Data

Ikuti aturan di `docs/prompts/00_AGENT_RULES_AND_CONTEXT.md` dan `docs/prompts/00B_TECHNICAL_ADDENDUM.md`, serta gunakan skema database dari Fase 1.

## Tugas 1: Halaman Login & Middleware Role
1. Buat halaman **Login** (`/login`) dengan desain kartu 2 kolom (split card) di atas latar biru muda lembut:
   - **Panel Kiri (Gradasi Biru):** Logo CBT Sekolah, judul "Selamat Datang di Sistem CBT Sekolah", deskripsi singkat, dan ilustrasi vektor ringan.
   - **Panel Kanan (Putih):** Form Email & Password (dengan tombol show/hide password), tautan "Lupa Password?" (menampilkan modal informasi hubungi Admin Sekolah untuk reset manual di mode localhost), tombol primer "Masuk ke Sistem", pembatas dekoratif, dan tombol sekunder **"Masuk Ujian (Murid)"** yang mengarah ke `/ujian/masuk`.
2. Buat Middleware `EnsureRole` untuk memisahkan prefix rute:
   - `/super-admin/*` (`super_admin`)
   - `/admin/*` (`school_admin`)
   - `/guru/*` (`teacher`)
3. Buat Layout Sidebar reusable (`layouts/panel.blade.php`) sesuai warna `#0F295C` dengan komponen Topbar (breadcrumb, ikon notifikasi lonceng + badge jumlah belum dibaca, avatar profil) dan blok profil + tombol "Keluar" di bagian bawah sidebar.

## Tugas 2: Panel Super Admin (Admin CBT)
Menu Sidebar: `Dashboard`, `Data Sekolah`.
1. **Dashboard Super Admin (`/super-admin/dashboard`):**
   - Hero banner biru dengan ringkasan cepat: Ruang Ujian Aktif, Sesi Bulan Ini, Persentase Kelulusan Sementara, serta tombol cepat **"Kelola Soal"** dan **"Laporan Ujian"**.
   - 4 Kartu Statistik: Peserta Terdaftar, Bank Soal Aktif, Kehadiran Ujian, Sesi Bermasalah.
   - Grafik Batang Horizontal: **Progres Ujian per Tingkat** (VII, VIII, IX, XII, dll).
   - Grafik Donut (Chart.js): **Status Ujian** (Selesai vs Sedang Berlangsung).
2. **CRUD Data Sekolah (`/super-admin/schools`):** Tambah/Edit/Nonaktifkan sekolah (NPSN, Nama, Alamat) sekaligus pembuatan akun Admin Sekolah default untuk sekolah tersebut.
3. **Pantauan Lintas Sekolah:**
   - `/super-admin/soal` (tujuan tombol **Kelola Soal**): daftar bank soal lintas sekolah (read-only + filter sekolah & mapel).
   - `/super-admin/laporan` (tujuan tombol **Laporan Ujian**): rekap hasil ujian lintas sekolah + filter sekolah/periode + ekspor Excel.

## Tugas 3: Panel Admin Sekolah — Modul Master Data
Menu Sidebar: `Dashboard`, `Tahun Ajaran`, `Mata Pelajaran`, `Data Guru`, `Data Kelas`, `Jadwal Ujian`, `Monitoring Ujian`, `Petugas Soal`.
Gunakan pola UI yang konsisten: Hero Banner dengan tombol toggle "+ Tambah / + Tutup Form", Kartu Form collapsible di atas, dan Kartu Daftar Tabel dengan kolom pencarian (*live search* Livewire) di bawah.

Implementasikan modul berikut menggunakan Livewire 3:
1. **Dashboard Admin Sekolah:** Ringkasan jumlah guru, kelas, murid aktif, jadwal aktif hari ini, dan sesi bermasalah khusus sekolahnya.
2. **Tahun Ajaran:** CRUD + tombol "Aktifkan" (otomatis menonaktifkan tahun ajaran lain di sekolah yang sama).
3. **Mata Pelajaran:** CRUD Kode, Nama Mapel, dan KKM Default (`default_passing_grade`).
4. **Data Guru:** CRUD Nama Guru, Nomor Telepon, Email unik, Password (min 6 karakter), plus tombol aksi **"Reset Password"** (memungkinkan Admin Sekolah mengganti password guru secara manual tanpa SMTP).
5. **Data Kelas:** CRUD Tingkat Kelas (dropdown lengkap `I` s/d `XII`), Nama Kelas (opsional, contoh `VII-A` / `II-A`), dan dropdown Wali Kelas (dari Data Guru). Sertakan boks "Tips" penamaan konsisten di bawah tabel.

## Tugas 4: Modul Wali Kelas (Data Murid di Panel Guru)
Menu Sidebar Panel Guru: `Dashboard`, `Jadwal Ujian`, `Buat Soal`, dan grup `WALIKELAS` (`Data Murid`, `Nilai Murid` — tampil jika guru tersebut tercatat sebagai `homeroom_teacher_id` pada tahun ajaran aktif).
1. **Data Murid (`/guru/walikelas/murid`):**
   - CRUD murid (NISN, Nama, Jenis Kelamin) yang otomatis mendaftarkan murid ke `student_class_enrollments` untuk kelas yang diwalinya.
   - Fitur **Download Template Excel** & **Import Murid Massal (.xlsx)** menggunakan `maatwebsite/excel` dengan validasi duplikat NISN per sekolah.

## Kriteria Verifikasi
- Buat Feature Test (`tests/Feature/MasterDataAccessTest.php`) yang memverifikasi:
  1. Redirect login sesuai 3 role web.
  2. Isolasi data: Admin Sekolah A tidak bisa melihat atau menghapus Data Guru/Kelas milik Sekolah B.
  3. Import Excel murid berhasil menyimpan ke `students` dan `student_class_enrollments`.
- Jalankan `php artisan test` hingga seluruh tes lulus.
