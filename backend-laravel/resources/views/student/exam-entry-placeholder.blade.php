<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk Ujian (Murid) — CBT Sekolah</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F4F7FC] flex items-center justify-center p-4">
    <div class="w-full max-w-2xl bg-white rounded-2xl shadow-lg border border-slate-100 overflow-hidden">
        <div class="cbt-hero-gradient text-white p-6">
            <p class="text-xs uppercase tracking-widest text-blue-100 font-semibold">Portal Peserta Ujian</p>
            <h1 class="text-2xl font-bold mt-1">Masuk Ujian CBT Sekolah</h1>
            <p class="text-sm text-blue-100 mt-1">Masukkan Nomor Absen dan Token Ujian 6 karakter dari Pengawas.</p>
        </div>
        <div class="p-6 space-y-4">
            <div class="rounded-xl bg-amber-50 border border-amber-200 p-4 text-sm text-amber-800">
                Halaman pengerjaan ujian peserta akan diaktifkan penuh pada <strong>Fase 4 (Mesin Ujian Web &amp; API Mobile)</strong>.
            </div>
            <div class="flex justify-end">
                <a href="{{ route('login') }}" class="rounded-xl bg-[#1976D2] hover:bg-[#0D47A1] text-white text-sm font-semibold px-4 py-2.5 transition">
                    Kembali ke Halaman Login
                </a>
            </div>
        </div>
    </div>
</body>
</html>
