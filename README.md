# sijibete

**CBT Sekolah (Web & Mobile)** — Sistem Computer Based Test multi-sekolah (berbasis NPSN) dengan backend & panel web **Laravel 13 + Livewire + Tailwind CSS + Sanctum REST API** (`backend-laravel/`) serta aplikasi peserta ujian Android/Mobile **Flutter** (`mobile-flutter/`).

## Struktur Direktori
- `backend-laravel/` — Panel Super Admin, Admin Sekolah, Guru/Wali Kelas/Pengawas, Mesin Ujian Web (5 tipe soal, KaTeX, Menjodohkan SVG, Anti-Contek), Monitoring Real-time + 4 Aksi Darurat, Koreksi Essay, Ekspor Nilai Excel, dan REST API `/api/v1/*` (+ OpenAPI `/docs/api`).
- `mobile-flutter/` — Aplikasi Mobile CBT Murid (Riverpod, GoRouter, Dio, Hive CE Offline Queue, `FLAG_SECURE`, `CustomPainter` Menjodohkan, `flutter_math_fork`, Anti-Contek `WidgetsBindingObserver`).
- `docs/` — Blueprint ERD/Flowchart/DFD, UAT Checklist, dan 6 fase spesifikasi proyek.
- `start-dev.ps1` & `README_WINDOWS.md` — Peluncur dan panduan menjalankan di Windows Localhost/LAN.
