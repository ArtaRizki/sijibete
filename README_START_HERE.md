# CBT Sekolah (Web & Mobile) — Paket Blueprint & Prompt Google Antigravity

Paket ini berisi seluruh dokumen perancangan sistem (Use Case, Flowchart, DFD, ERD Final, Standar JSON & Skoring 5 Tipe Soal), 8 file prompt berurutan untuk **Google Antigravity**, skrip peluncur otomatis Windows (`start-dev.ps1`), serta daftar periksa pengujian manual (`UAT_CHECKLIST.md`).

## Struktur Paket
```text
cbt-sekolah/
├── README_START_HERE.md
├── start-dev.ps1
└── docs/
    ├── BLUEPRINT_ERD_FLOWCHART_DFD.md
    ├── UAT_CHECKLIST.md
    └── prompts/
        ├── 00_AGENT_RULES_AND_CONTEXT.md
        ├── 00B_TECHNICAL_ADDENDUM.md
        ├── 01_SETUP_WINDOWS_AND_DATABASE.md
        ├── 02_WEB_AUTH_AND_MASTER_DATA.md
        ├── 03_SCHEDULES_AND_QUESTION_BANK.md
        ├── 04_EXAM_ENGINE_WEB_AND_API.md
        ├── 05_FLUTTER_MOBILE_CBT.md
        └── 06_MONITORING_GRADING_AND_QA.md
```

## Cara Pakai di Windows + Google Antigravity
1. Ekstrak file ZIP ini ke folder kerja Anda, misalnya `D:\Projects\cbt-sekolah\`.
2. Pastikan **Laragon / Laravel Herd** (PHP 8.3+ & MySQL 8), **Node.js**, **Composer**, dan **Flutter 3.50+** sudah terpasang di Windows.
3. Buka folder `D:\Projects\cbt-sekolah` di **Google Antigravity**.
4. Jalankan prompt secara bertahap **satu fase per sesi chat/task** agar konteks agen tetap bersih:
   - **Fase 1:**
     > Baca `docs/prompts/00_AGENT_RULES_AND_CONTEXT.md` dan `docs/prompts/00B_TECHNICAL_ADDENDUM.md` sebagai aturan permanen proyek ini, lalu kerjakan seluruh tugas di `docs/prompts/01_SETUP_WINDOWS_AND_DATABASE.md` hingga semua kriteria verifikasi lulus.
   - **Fase 2:**
     > Ikuti aturan di `docs/prompts/00_AGENT_RULES_AND_CONTEXT.md` dan `docs/prompts/00B_TECHNICAL_ADDENDUM.md`, lalu kerjakan `docs/prompts/02_WEB_AUTH_AND_MASTER_DATA.md`.
   - Ulangi pola yang sama untuk `03`, `04`, `05`, hingga `06`.
5. Setelah semua fase selesai, jalankan `start-dev.ps1` untuk menyalakan Laravel LAN Server, Vite, dan Scheduler sekaligus.
   - Jika PowerShell menolak skrip karena Execution Policy, jalankan sekali:
     ```powershell
     Set-ExecutionPolicy -Scope CurrentUser RemoteSigned
     ```
   - Jika HP Android fisik di satu Wi-Fi belum bisa ping port 8000, jalankan PowerShell sebagai Administrator:
     ```powershell
     New-NetFirewallRule -DisplayName "Laravel CBT Localhost 8000" -Direction Inbound -Protocol TCP -LocalPort 8000 -Action Allow
     ```
6. Lakukan pengujian menyeluruh menggunakan `docs/UAT_CHECKLIST.md`.
