# Fase 5: Aplikasi Mobile CBT Murid (Flutter 3.50 — Windows Localhost)

Ikuti aturan di `docs/prompts/00_AGENT_RULES_AND_CONTEXT.md` dan `docs/prompts/00B_TECHNICAL_ADDENDUM.md`, serta konsumsi endpoint REST API dari Fase 4.

## Tugas 1: Arsitektur Folder & Networking (`./mobile-flutter`)
Gunakan struktur feature-first yang bersih dengan `flutter_riverpod` dan `go_router`:
```text
lib/
├── core/
│   ├── config/server_config.dart       # Simpan & ubah baseUrl localhost (default http://10.0.2.2:8000/api/v1)
│   ├── network/dio_client.dart         # Interceptor Bearer Token + timeout + error mapper
│   ├── storage/offline_queue_box.dart  # Hive CE queue untuk jawaban saat Wi-Fi putus
│   └── theme/app_theme.dart            # Warna Navy #0F295C & Biru #1976D2
├── features/
│   ├── server_setup/                   # Layar pengaturan IP Server Localhost + tombol Tes Koneksi (/ping)
│   ├── auth_exam/                      # Layar Login NISN + Token + Konfirmasi Aturan Ujian
│   └── exam_runner/                    # Layar Ujian, 5 Widget Soal, BottomSheet Grid Nomor, Modal Anti-Contek
└── main.dart
```

## Tugas 2: Konfigurasi Native Android (Anti-Contek & HTTP Localhost)
1. Di `android/app/src/main/AndroidManifest.xml`:
   - Tambahkan `android:usesCleartextTraffic="true"` pada tag `<application>` agar Flutter bisa mengakses `http://10.0.2.2:8000` atau `http://192.168.x.x:8000` di localhost Windows tanpa error SSL.
   - Pastikan izin `INTERNET` dan `ACCESS_NETWORK_STATE` ada.
2. Di `android/app/src/main/kotlin/.../MainActivity.kt`:
   - Aktifkan `window.addFlags(WindowManager.LayoutParams.FLAG_SECURE)` untuk memblokir *screenshot* dan *screen recording* di Android.

## Tugas 3: Fitur & Layar Utama Flutter
1. **Layar Pengaturan Server (akses via ikon gear di pojok kanan layar login):**
   - Input IP/URL Server Laravel (mis. `http://192.168.1.10:8000`) + preset cepat `Android Emulator (10.0.2.2:8000)`.
   - Tombol **"Tes Koneksi"** memanggil `GET /api/v1/ping` dan menyimpan URL ke `SharedPreferences`.
2. **Layar Masuk Ujian (Murid):**
   - Desain bersih menyerupai versi web: Header biru CBT Sekolah, input NISN & Token, kartu Panduan Singkat, tombol "Mulai Ujian".
   - Ambil `device_fingerprint` unik dari `device_info_plus` (ID perangkat Android) lalu panggil `POST /exam/join`.
3. **Layar Pengerjaan Ujian (`ExamRunnerScreen`):**
   - Bungkus dengan `PopScope(canPop: false)` agar tombol Back Android tidak bisa menutup ujian.
   - **Header Sticky:** Indikator status jaringan (`Online` hijau / `Offline - Disimpan Lokal` kuning), Countdown Timer (dihitung dari selisih `expires_at` dan `server_now` agar kebal manipulasi jam HP), dan Progress Bar.
   - **5 Widget Soal Khusus:**
     - `PgQuestionWidget` & `BenarSalahWidget`: Render teks + rumus LaTeX menggunakan `flutter_math_fork` + gambar opsi.
     - `PgKompleksWidget`: Multi-select checkbox.
     - `MenjodohkanWidget`: Gunakan **`CustomPainter`** dengan interaksi **Tap-to-Connect** (tap item Kolom Kiri -> tap item Kolom Kanan -> gambar garis kurva Bezier warna-warni; tap item kiri yang sudah terhubung untuk menghapus garis; satu item kanan hanya boleh dipakai sekali).
     - `EssayWidget`: TextField multi-baris dengan debounce autosave 1.5 detik.
   - **Navigasi Soal:** Bottom bar `Sebelumnya`, tombol Grid Nomor Soal (membuka `ModalBottomSheet` dengan kode warna Biru/Hijau/Abu-abu), dan `Selanjutnya` / `Kumpulkan Jawaban`.
4. **Offline Queue & Auto-Sync (`Hive CE` + `connectivity_plus`):**
   - Setiap jawaban yang dipilih langsung disimpan ke Hive lokal terlebih dahulu, lalu dicoba kirim ke `POST /exam/{attempt}/answers`.
   - Jika gagal (Wi-Fi sekolah putus), simpan di antrean lokal. Begitu `connectivity_plus` mendeteksi jaringan pulih (atau sebelum menekan "Kumpulkan Jawaban"), otomatis kirim seluruh antrean secara *batch*.
5. **Anti-Contek Lifecycle Observer:**
   - Implementasikan `WidgetsBindingObserver`.
   - Saat menerima `AppLifecycleState.paused` atau `inactive`, mulai timer **grace period 2.5 detik**. Jika aplikasi belum kembali ke `resumed` setelah 2.5 detik, catat sebagai pelanggaran (`POST /exam/{attempt}/violations`) saat kembali ke layar, lalu tampilkan Dialog **"Peringatan Anti-Contek (X / 3)"**.
   - Jika respons server menyatakan `is_force_submitted == true`, kunci seluruh interaksi dan langsung arahkan ke `ExamFinishedScreen`.

## Kriteria Verifikasi
Jalankan di PowerShell dalam `./mobile-flutter`:
- `flutter analyze` harus lulus tanpa error.
- `flutter test` (buat minimal 1 unit test untuk parsing 5 tipe soal & antrean offline Hive).
