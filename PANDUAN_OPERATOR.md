# Panduan Singkat Operator Sekolah (Klik 2x — Tanpa Coding)

Panduan ini disusun untuk admin sekolah, guru, atau petugas ruang ujian agar cukup **klik 2x file `.bat`** di folder aplikasi tanpa perlu mengetik perintah teknis.

---

## 1. Daftar Tombol / File Bantu di Folder Utama

| File | Kapan Dipakai? | Fungsi |
| :--- | :--- | :--- |
| **`SETUP_WINDOWS11.bat`** | **Hanya 1 kali** di laptop/PC baru | Memasang otomatis PHP 8.3, Node.js, database, firewall Wi-Fi, dan menyiapkan aplikasi dari nol. |
| **`BUAT_SHORTCUT_DESKTOP.bat`** | Sekali saja jika ikon belum ada di Desktop | Membuat 4 ikon pintasan langsung di Desktop Windows (*Jalankan, Matikan, Cek IP, Backup*). |
| **`START_CBT.bat`** | Setiap kali mau memulai ujian / kelola soal | Menyalakan database, server web/API, scheduler pengumpul otomatis, lalu membuka browser ke halaman Login. |
| **`CEK_IP_CBT.bat`** | Saat murid mau masuk lewat HP / laptop lain | Menampilkan link alamat IP Wi-Fi laptop ini (misal `http://192.168.1.15:8000/ujian/masuk`) dan mengecek port `8000`. |
| **`STOP_CBT.bat`** | Selesai jam ujian / sebelum mematikan laptop | Mematikan seluruh server CBT dengan aman tanpa menghapus data. |
| **`BACKUP_DATA.bat`** | Setiap selesai input soal atau selesai ujian | Menyalin seluruh database (soal, murid, nilai), gambar soal, dan `.env` ke folder `backups\backup-YYYYMMDD-HHmmss\`. |
| **`UPDATE_CBT.bat`** | Jika ada rilis perbaikan baru dari pengembang | Mengunduh paket ZIP terbaru langsung dari GitHub (**tidak perlu aplikasi Git**), lalu memperbarui aplikasi dan database secara aman **tanpa menghapus data, `.env`, maupun gambar soal**. |

---

## 2. Alur Pemakaian Harian Saat Ujian
1. Pastikan laptop terhubung ke Wi-Fi/hotspot sekolah yang sama dengan perangkat murid.
2. Klik 2x **`START_CBT.bat`** (atau ikon Desktop **Jalankan CBT Sekolah**).
3. Login ke panel Guru / Admin Sekolah yang terbuka di browser, lalu aktifkan jadwal dan catat **Token 6 karakter**.
4. Jika ada murid yang pakai HP Android atau laptop lain, klik 2x **`CEK_IP_CBT.bat`** lalu bagikan alamat IP yang muncul ke murid.
5. Setelah seluruh murid selesai dan nilai terekap, klik 2x **`BACKUP_DATA.bat`** untuk cadangan (salin folder `backups\...` ke flashdisk bila perlu), lalu klik 2x **`STOP_CBT.bat`**.

---

## 3. Tips Cepat Jika Terkendala
- **HP Murid tidak bisa membuka halaman ujian:**
  - Pastikan HP dan laptop server berada di **Wi-Fi / hotspot yang sama**.
  - Klik 2x `CEK_IP_CBT.bat` dan pastikan tertulis `[STATUS SERVER] AKTIF (0.0.0.0:8000)`.
  - Jika masih terblokir Windows Firewall, pastikan profil Wi-Fi di Windows disetel ke **Private network**, atau jalankan ulang `SETUP_WINDOWS11.bat`.
- **Aplikasi terasa macet setelah update atau ganti jaringan:**
  - Klik 2x `STOP_CBT.bat`, tunggu sampai selesai, lalu klik 2x `START_CBT.bat`.
