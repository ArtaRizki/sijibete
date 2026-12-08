<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk Ujian (Murid) — CBT Sekolah</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F4F7FC] flex items-center justify-center p-4 sm:p-6">
    <div class="w-full max-w-5xl grid grid-cols-1 lg:grid-cols-12 gap-6">
        {{-- Kartu Kiri: Form Nomor Absen & Token --}}
        <div class="lg:col-span-7 bg-white rounded-3xl shadow-xl shadow-slate-900/10 border border-slate-100 overflow-hidden">
            <div class="cbt-hero-gradient text-white p-7">
                <div class="flex items-center justify-between">
                    <span class="inline-flex rounded-full bg-white/15 px-3 py-1 text-xs font-semibold">Portal Peserta CBT</span>
                    <a href="{{ route('login') }}" class="text-xs font-semibold text-blue-100 hover:text-white transition">&larr; Kembali ke Login</a>
                </div>
                <h1 class="text-2xl sm:text-3xl font-bold mt-4">Masuk Ujian Murid</h1>
                <p class="text-sm text-blue-100 mt-1">Masukkan Nomor Absen dan Token Ujian 6 karakter yang dibagikan oleh Guru Pengawas.</p>
            </div>

            <div class="p-7">
                @if ($errors->any())
                    <div class="mb-5 rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-700" role="alert" data-testid="exam-entry-error">
                        <ul class="list-disc list-inside space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('student.exam.join') }}" id="exam-entry-form" class="space-y-5">
                    @csrf
                    <input type="hidden" name="device_fingerprint" id="device_fingerprint">

                    <div>
                        <label for="nisn" class="block text-sm font-semibold text-slate-700 mb-1.5">Nomor Absen Peserta *</label>
                        <input
                            id="nisn"
                            name="nisn"
                            type="text"
                            value="{{ old('nisn') }}"
                            required
                            autofocus
                            placeholder="Contoh: 01 atau 12"
                            data-testid="input-exam-nisn"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-3 text-sm font-mono text-slate-800 focus:bg-white focus:border-[#1976D2] focus:ring-2 focus:ring-[#1976D2]/20 outline-none"
                        >
                    </div>

                    <div>
                        <label for="token" class="block text-sm font-semibold text-slate-700 mb-1.5">Token Ujian (6 Karakter) *</label>
                        <input
                            id="token"
                            name="token"
                            type="text"
                            maxlength="6"
                            value="{{ old('token') }}"
                            required
                            placeholder="Contoh: A7K9M2"
                            data-testid="input-exam-token"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-3 text-base font-mono font-bold tracking-[0.35em] uppercase text-[#0F295C] focus:bg-white focus:border-[#1976D2] focus:ring-2 focus:ring-[#1976D2]/20 outline-none"
                        >
                    </div>

                    <div class="flex flex-col sm:flex-row gap-3 pt-2">
                        <button
                            type="submit"
                            id="btn-start-exam"
                            data-testid="btn-start-exam"
                            class="flex-1 rounded-xl bg-[#1976D2] hover:bg-[#0D47A1] disabled:opacity-60 text-white font-semibold py-3 px-5 text-sm shadow-md shadow-blue-600/20 transition cursor-pointer"
                        >
                            Mulai Ujian
                        </button>
                        <a href="{{ route('login') }}"
                           class="inline-flex items-center justify-center rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-600 font-semibold py-3 px-5 text-sm transition">
                            Kembali
                        </a>
                    </div>
                </form>
            </div>
        </div>

        {{-- Kartu Kanan: Panduan Singkat --}}
        <div class="lg:col-span-5 bg-white rounded-3xl shadow-lg shadow-slate-900/5 border border-slate-100 p-7 flex flex-col justify-between">
            <div>
                <div class="flex items-center gap-3 mb-5">
                    <div class="w-10 h-10 rounded-xl bg-[#0F295C] text-white flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-base font-bold text-[#0F295C]">Panduan Singkat Ujian</h2>
                        <p class="text-xs text-slate-500">Harap dibaca sebelum memulai ujian</p>
                    </div>
                </div>

                <ul class="space-y-3.5 text-sm text-slate-600">
                    <li class="flex items-start gap-3">
                        <span class="w-6 h-6 rounded-full bg-blue-50 text-[#1976D2] font-bold text-xs flex items-center justify-center shrink-0 mt-0.5">1</span>
                        <span><strong>Timer Terkendali Server:</strong> Sisa waktu mengikuti server sekolah secara otomatis dan terus berjalan setelah Anda menekan <em>Mulai Ujian</em>.</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="w-6 h-6 rounded-full bg-blue-50 text-[#1976D2] font-bold text-xs flex items-center justify-center shrink-0 mt-0.5">2</span>
                        <span><strong>Simpan Otomatis (Autosave):</strong> Setiap jawaban langsung tersimpan ke server saat Anda memilih opsi atau berpindah soal.</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="w-6 h-6 rounded-full bg-amber-50 text-amber-700 font-bold text-xs flex items-center justify-center shrink-0 mt-0.5">3</span>
                        <span><strong>Single-Device Lock:</strong> Satu Nomor Absen hanya boleh aktif di 1 perangkat. Jika perangkat bermasalah, minta Pengawas melakukan <em>Reset Login</em>.</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="w-6 h-6 rounded-full bg-red-50 text-red-600 font-bold text-xs flex items-center justify-center shrink-0 mt-0.5">4</span>
                        <span><strong>Anti-Contek (Maks. 3 Pelanggaran):</strong> Berpindah tab atau meninggalkan layar ujian lebih dari 2 detik dicatat sebagai pelanggaran. Pelanggaran ke-3 otomatis mengumpulkan ujian.</span>
                    </li>
                </ul>
            </div>

            <div class="mt-6 rounded-2xl bg-[#F4F7FC] border border-slate-200/70 p-4 text-xs text-slate-500">
                ID Perangkat: <code id="device-id-preview" class="font-mono font-semibold text-[#0F295C]">memuat...</code>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const storageKey = 'cbt_device_fingerprint_v1';
            let fp = localStorage.getItem(storageKey);
            if (!fp) {
                fp = 'web-' + (crypto.randomUUID ? crypto.randomUUID() : (Date.now().toString(36) + '-' + Math.random().toString(36).slice(2, 10)));
                localStorage.setItem(storageKey, fp);
            }
            document.getElementById('device_fingerprint').value = fp;
            document.getElementById('device-id-preview').textContent = fp.slice(0, 18) + '...';

            const tokenInput = document.getElementById('token');
            tokenInput?.addEventListener('input', () => {
                tokenInput.value = tokenInput.value.toUpperCase().replace(/[^A-Z0-9]/g, '');
            });

            const form = document.getElementById('exam-entry-form');
            const submitBtn = document.getElementById('btn-start-exam');
            form?.addEventListener('submit', () => {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Memproses Sesi Ujian...';
            });
        })();
    </script>
</body>
</html>
