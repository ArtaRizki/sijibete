# Checklist Pengujian Manual (UAT) — CBT Sekolah (Web & Mobile)

- **Tanggal Uji:** `____ / ____ / 2026`
- **Penguji:** `________________________`
- **Lingkungan Uji:** Windows Localhost (Laragon/Herd) + Browser Desktop + Android Emulator / HP Fisik
- **Versi Stack:** Laravel 13 + Flutter 3.50

---

## 0. Persiapan Lingkungan & Jaringan Localhost
Pastikan prasyarat teknis berjalan sebelum menguji fitur aplikasi.

- [ ] Jalankan `.\start-dev.ps1` -> Laravel (`:8000`), Vite, dan Scheduler aktif tanpa error.
- [ ] Buka `http://127.0.0.1:8000` di browser laptop -> Halaman Login CBT Sekolah tampil rapi (2 kolom, tanpa CSS rusak).
- [ ] Buka `http://127.0.0.1:8000/docs/api` -> Dokumentasi OpenAPI Scramble tampil dan memuat seluruh endpoint `/api/v1/exam/*`.
- [ ] Buka aplikasi Flutter di HP Android fisik (satu Wi-Fi dengan laptop) -> Masuk ikon Pengaturan Server -> Masukkan `http://<IP_LAPTOP>:8000` -> Klik **Tes Koneksi** -> Status berhasil (*Ping OK*).

---

## 1. Autentikasi, Isolasi Multi-Tenant & Panel Super Admin

| Kode | Skenario Pengujian | Hasil yang Diharapkan | Status |
| :--- | :--- | :--- | :---: |
| **AUTH-01** | Login dengan email & password **Super Admin** | Diarahkan ke `/super-admin/dashboard`. Menu sidebar hanya menampilkan `Dashboard` & `Data Sekolah`. | [ ] |
| **AUTH-02** | Login dengan email & password **Admin Sekolah** | Diarahkan ke `/admin/dashboard`. Akses paksa ke URL `/super-admin/schools` ditolak (`403 Forbidden`). | [ ] |
| **AUTH-03** | Login dengan email & password **Guru** | Diarahkan ke `/guru/dashboard`. Akses paksa ke `/admin/data-guru` ditolak (`403 Forbidden`). | [ ] |
| **AUTH-04** | Klik tautan **Lupa Password?** di halaman login | Muncul modal informasi untuk menghubungi Admin Sekolah (tidak crash mencoba kirim email SMTP). | [ ] |
| **MT-01** | Buat **Sekolah B** baru di Super Admin + akun Admin Sekolah B, lalu login sebagai Admin Sekolah B | Data Guru, Kelas, Mapel, dan Murid milik Sekolah A **tidak terlihat sama sekali** di Sekolah B. | [ ] |
| **SA-01** | Klik tombol cepat **Kelola Soal** & **Laporan Ujian** di Dashboard Super Admin | Kedua tombol membuka halaman rekap lintas sekolah (*read-only* dengan filter sekolah) tanpa error 404. | [ ] |
| **SA-02** | Cek metrik Dashboard Super Admin (Progres per Tingkat & Donut Status Ujian) | Angka dan grafik berubah sesuai data aktual dari database (bukan angka statis/dummy). | [ ] |

---

## 2. Panel Admin Sekolah (Master Data, Periode & Penugasan)

| Kode | Skenario Pengujian | Hasil yang Diharapkan | Status |
| :--- | :--- | :--- | :---: |
| **ADM-01** | Tambah Tahun Ajaran baru lalu klik **Aktifkan** | Tahun ajaran baru menjadi aktif; tahun ajaran sebelumnya otomatis nonaktif. | [ ] |
| **ADM-02** | Tambah Mata Pelajaran (mis. IPA, KKM `75`) & cari lewat kolom *search* | Data tersimpan, tampil di tabel, dan *live search* memfilter hasil secara instan. | [ ] |
| **ADM-03** | Tambah Data Guru baru, lalu klik tombol **Reset Password** pada guru tersebut | Password berubah; guru berhasil login memakai password baru dan gagal memakai password lama. | [ ] |
| **ADM-04** | Tambah Data Kelas (cek dropdown tingkat `I` s/d `XII`, pilih Wali Kelas) | Kelas tersimpan; guru yang dipilih otomatis mendapatkan grup menu **WALIKELAS** (`Data Murid` & `Nilai Murid`) saat login. | [ ] |
| **ADM-05** | Buat Periode Ujian dengan rentang tanggal mencakup hari ini | Badge status periode otomatis tampil **Aktif**. Jika tanggal di masa depan -> **Pending**; lewat -> **Tidak Aktif**. | [ ] |
| **ADM-06** | Masuk **Detail Periode** -> Tambah Jadwal Ujian (set Pengawas, Durasi, KKM, Acak Soal, Acak Opsi) | Jadwal tersimpan dan langsung muncul di halaman **Jadwal Ujian Saya** milik Guru Pengawas tersebut. | [ ] |
| **ADM-07** | Tambah **Petugas Soal** untuk Guru A pada Mapel & Kelas tertentu | Penugasan tersimpan dan ikon **lonceng notifikasi** pada panel Guru A menampilkan tanda merah (+1 notifikasi). | [ ] |
| **ADM-08** | Hapus salah satu data guru/kelas, lalu cek tabel database | Data hilang dari UI tetapi tetap ada di database dengan kolom `deleted_at` terisi (*Soft Delete*). | [ ] |

---

## 3. Panel Guru (Wali Kelas, Pembuat Soal & Pengawas)

| Kode | Skenario Pengujian | Hasil yang Diharapkan | Status |
| :--- | :--- | :--- | :---: |
| **WK-01** | Login sebagai Wali Kelas -> Buka **Data Murid** -> Download Template Excel -> Isi 5 murid (1 NISN duplikat) -> Import | 4 murid valid berhasil masuk ke `students` & `student_class_enrollments`; baris NISN duplikat ditolak dengan pesan validasi jelas. | [ ] |
| **SOAL-01** | Buka **Buat Soal** -> Tambah Blueprint dengan total bobot melebihi `100` | Sistem menolak penyimpanan dengan pesan peringatan batas bobot maksimal 100. | [ ] |
| **SOAL-02** | Buat minimal 1 soal untuk masing-masing **5 tipe soal** (PG, PG Kompleks, Benar-Salah, Menjodohkan 4 pasang, Essay) | Semua soal tersimpan. Masukkan rumus LaTeX (mis. `$\frac{1}{2}mv^2$`) di salah satu soal dan unggah foto besar (>3 MB) di opsi jawaban. | [ ] |
| **SOAL-03** | Cek folder `storage/app/public/questions/` setelah unggah foto >3 MB | File gambar otomatis terkompresi/diperkecil (lebar maks `1200px`, ukuran jauh di bawah 1 MB). | [ ] |
| **SOAL-04** | Klik tombol **Preview Tampilan Murid** pada soal yang baru dibuat | Rumus LaTeX ter-render sempurna, gambar tampil jelas, dan simulasi garis Menjodohkan berfungsi. | [ ] |
| **PGW-01** | Buka **Jadwal Ujian Saya** -> Klik **Generate Token** | Muncul token 6 karakter kapital tanpa huruf/angka ambigu (`0/O/I/1`) dan tersimpan ke database. | [ ] |

---

## 4. Mesin Ujian Murid (Uji Silang Web Browser & Mobile Flutter)
Lakukan pengujian ini menggunakan minimal **2 akun murid berbeda**: Murid A di **Browser Web** dan Murid B di **HP Android (Flutter)**.

| Kode | Skenario Pengujian | Hasil yang Diharapkan | Status |
| :--- | :--- | :--- | :---: |
| **EXM-01** | Masuk ujian dengan NISN salah atau Token salah | Ditolak dengan pesan error yang jelas; tidak membuat baris baru di `exam_attempts`. | [ ] |
| **EXM-02** | Masuk ujian dengan NISN & Token valid pada kedua perangkat | Masuk ke halaman soal. Cek urutan soal & urutan opsi PG/Kolom Kanan Menjodohkan antara Murid A dan Murid B -> **Berbeda (teracak)**. | [ ] |
| **EXM-03** | Muat ulang (*refresh*) browser / tutup-buka ulang Flutter | Urutan nomor soal, urutan opsi, sisa waktu, dan jawaban yang sudah dipilih **tidak berubah**. | [ ] |
| **EXM-04** | Cek tampilan gambar soal & opsi di **HP Android Fisik** | Gambar tampil sempurna (URL otomatis mengarah ke `http://<IP_LAPTOP>:8000/storage/...`, bukan `localhost`). | [ ] |
| **EXM-05** | Cek render rumus LaTeX di Web dan Flutter | Pecahan/pangkat/simbol matematika tampil rapi di kedua platform. | [ ] |
| **EXM-06** | Uji interaksi soal **Menjodohkan** di Web (SVG) dan Flutter (`CustomPainter`) | Tap/klik item kiri lalu kanan menggambar garis warna; 1 item kanan tidak bisa dipakai dua kali; tap item kiri yang terhubung menghapus garis. | [ ] |
| **EXM-07** | Jawab sebagian soal lalu cek Grid Nomor Soal & Progress Bar | Soal aktif = **Biru**, sudah dijawab = **Hijau**, belum dijawab = **Abu-abu**; persentase progress bar bertambah sesuai jumlah terjawab. | [ ] |
| **EXM-08** | Coba mundurkan jam sistem di pengaturan HP/Laptop 30 menit ke belakang | **Sisa Waktu (Timer)** tetap berjalan mengikuti `expires_at` server dan tidak bertambah 30 menit. | [ ] |

---

## 5. Skenario Darurat Lapangan (*Edge Cases* & Anti-Contek)
Bagian ini paling krusial untuk memastikan sistem aman saat hari ujian.

| Kode | Skenario Pengujian | Hasil yang Diharapkan | Status |
| :--- | :--- | :--- | :---: |
| **EMG-01** | **Single-Device Lock:** Saat Murid B sedang mengerjakan di HP 1, coba login dengan NISN Murid B di HP 2 / Browser | Akses di perangkat kedua **ditolak** dengan pesan akun sedang aktif di perangkat lain. | [ ] |
| **EMG-02** | **Reset Login:** Pengawas/Admin klik **Reset Login** untuk Murid B di halaman Monitoring, lalu Murid B login ulang di perangkat cadangan | Murid B berhasil masuk di perangkat cadangan dan melanjutkan dengan seluruh jawaban sebelumnya tetap utuh. | [ ] |
| **EMG-03** | **Anti-Contek Grace Period (Flutter):** Tarik panel notifikasi Android sebentar (< 1 detik) lalu segera tutup | **Tidak** terhitung pelanggaran (bebas *false positive*). | [ ] |
| **EMG-04** | **Anti-Contek Pelanggaran 1 & 2:** Pindah tab browser (Web) atau pindah ke WhatsApp/Home selama > 3 detik (Flutter) lalu kembali | Muncul modal **Peringatan Anti-Contek (1/3)** lalu **(2/3)**; tercatat di tabel `cheat_logs` dan muncul di Monitoring. | [ ] |
| **EMG-05** | **Anti-Contek Pelanggaran 3/3:** Ulangi pelanggaran ke-3 | Ujian langsung **Auto-Submit (`force_submitted`)**, layar terkunci ke halaman Selesai, dan notifikasi lonceng pengawas bertambah. | [ ] |
| **EMG-06** | **Buka Blokir Pengawas:** Di Monitoring, pengawas klik **Maafkan / Buka Blokir** pada 1 log pelanggaran Murid B | `violation_count` berkurang jadi `2/3`, status kembali `in_progress`, dan Murid B bisa melanjutkan ujian. | [ ] |
| **EMG-07** | **Blokir Screenshot & Tombol Back (Android):** Tekan tombol Screenshot dan tombol Back HP saat mengerjakan ujian di Flutter | Screenshot ditolak sistem Android (`FLAG_SECURE`) dan tombol Back tidak mengeluarkan murid dari halaman soal. | [ ] |
| **EMG-08** | **Wi-Fi Putus (*Offline Queue* Flutter):** Matikan Wi-Fi HP di tengah ujian -> Jawab 2 soal -> Nyalakan Wi-Fi kembali | Header menampilkan status *Offline - Disimpan Lokal*; begitu Wi-Fi aktif, kedua jawaban otomatis tersinkron ke server tanpa hilang. | [ ] |
| **EMG-09** | **Tambah Waktu & Susulan:** Pengawas memberi `extra_minutes = 15` di Monitoring / membuat override `susulan` untuk murid yang absen | `expires_at` murid langsung bertambah 15 menit; murid susulan bisa login dengan token di jam khusus susulan tanpa membuka ulang ujian bagi kelas lain. | [ ] |
| **EMG-10** | **Sesi Terlantar (*Auto-Submit Expired*):** Biarkan 1 murid menutup browser/HP tanpa klik Kumpulkan hingga melewati `expires_at + 1 menit` | Scheduler (`cbt:close-expired-attempts`) otomatis mengubah status menjadi `force_submitted` dan menghitung nilainya. | [ ] |

---

## 6. Penilaian, Koreksi Essay & Rekap Nilai

| Kode | Skenario Pengujian | Hasil yang Diharapkan | Status |
| :--- | :--- | :--- | :---: |
| **GRD-01** | Verifikasi perhitungan **Skoring Parsial** PG Kompleks (kunci `A, C`; murid pilih `A, B, C`) | Skor dihitung sesuai rumus: `max(0, (2 - 1) / 2) * Poin = 50% * Poin`. | [ ] |
| **GRD-02** | Verifikasi perhitungan **Skoring Parsial** Menjodohkan (4 pasangan; murid benar 3 pasangan) | Skor tepat `75%` dari poin soal tersebut. | [ ] |
| **GRD-03** | Guru membuka halaman **Koreksi Essay**, melihat rubrik, lalu memberi skor pada jawaban essay murid | `graded_by` terisi; `exam_attempts.total_score` dan status `is_passed` (Tuntas/Belum Tuntas terhadap KKM) langsung terbarui otomatis. | [ ] |
| **GRD-04** | Wali Kelas membuka **Nilai Murid** -> Klik **Ekspor Excel (.xlsx)** | File `.xlsx` terunduh rapi berisi NISN, Nama Murid, Nilai per Mapel, KKM, dan Status Ketuntasan (bisa dibuka normal di Microsoft Excel). | [ ] |

---

## 7. Audit Keamanan & Performa Cepat

- [ ] **Cek Kebocoran Kunci Jawaban:** Buka DevTools (*Network Tab*) di browser saat halaman ujian dimuat, atau cek respons `GET /api/v1/exam/{attempt}/questions` di Postman -> Pastikan field `answer_key_json` dan `is_correct` **tidak muncul sama sekali**.
- [ ] **Cek Race Condition:** Klik tombol **Mulai Ujian** atau **Kumpulkan Jawaban** 3-5 kali dengan sangat cepat -> Pastikan hanya tercipta 1 record `exam_attempt` (tidak ada duplikat di database).
- [ ] **Cek Uji Serentak (Jika >15 HP):** Pindahkan layanan backend dari `php artisan serve` ke Nginx/Apache Laragon, lalu coba masuk serentak minimal 5-10 perangkat/tab bersamaan -> Waktu muat soal tetap di bawah 2 detik (memanfaatkan Laravel Cache).

---

## Ringkasan Keputusan UAT
- **Total Skenario Lulus:** `____ / 39`
- **Daftar Temuan Bug / Revisi (Jika Ada):**
  1. `__________________________________________________________`
  2. `__________________________________________________________`
- **Status Akhir:** `[ ] Siap Uji Coba Sekolah (LAN)` | `[ ] Perlu Perbaikan di Antigravity`
