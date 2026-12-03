<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ujian Selesai — CBT Sekolah</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F4F7FC] flex items-center justify-center p-4">
    <div class="w-full max-w-xl bg-white rounded-3xl shadow-xl border border-slate-100 overflow-hidden" data-testid="exam-finished-card">
        <div class="{{ $attempt->status === 'force_submitted' ? 'bg-gradient-to-r from-red-700 to-rose-600' : 'cbt-hero-gradient' }} text-white p-8 text-center">
            <div class="w-16 h-16 rounded-2xl bg-white/20 mx-auto flex items-center justify-center mb-4">
                <svg class="w-9 h-9 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <h1 class="text-2xl font-bold">
                {{ $attempt->status === 'force_submitted' ? 'Ujian Dikumpulkan Otomatis' : 'Ujian Berhasil Dikumpulkan' }}
            </h1>
            <p class="text-sm text-white/90 mt-1">
                {{ $attempt->status === 'force_submitted'
                    ? 'Sesi ujian Anda ditutup otomatis oleh sistem (batas pelanggaran / waktu habis).'
                    : 'Terima kasih telah mengerjakan ujian dengan jujur dan tertib.' }}
            </p>
        </div>

        <div class="p-7 space-y-4">
            <div class="rounded-2xl bg-[#F4F7FC] border border-slate-200/70 p-4 space-y-2 text-sm">
                <div class="flex justify-between">
                    <span class="text-slate-500">Nama Peserta</span>
                    <span class="font-bold text-slate-800">{{ $attempt->student?->name }} ({{ $attempt->student?->nisn }})</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Mata Pelajaran</span>
                    <span class="font-bold text-[#0F295C]">{{ $attempt->examSchedule?->subject?->name }} — {{ $attempt->examSchedule?->schoolClass?->full_name }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Soal Terjawab</span>
                    <span class="font-bold text-emerald-700" data-testid="finished-answered-summary">{{ $answeredCount }} / {{ $totalQuestions }} soal</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Status Sesi</span>
                    <span class="inline-flex rounded-full {{ $attempt->status === 'force_submitted' ? 'bg-red-100 text-red-700' : 'bg-emerald-100 text-emerald-700' }} px-2.5 py-0.5 text-xs font-bold" data-testid="finished-status">
                        {{ $attempt->status === 'force_submitted' ? 'Paksa Selesai' : 'Selesai' }}
                    </span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Waktu Kumpul</span>
                    <span class="font-semibold text-slate-700">{{ $attempt->submitted_at?->format('d M Y, H:i:s') }} WIB</span>
                </div>
            </div>

            <div class="flex justify-center pt-2">
                <a href="{{ route('student.exam.entry') }}" class="rounded-xl bg-[#1976D2] hover:bg-[#0D47A1] text-white font-semibold text-sm px-6 py-2.5 shadow-sm transition">
                    Kembali ke Portal Ujian
                </a>
            </div>
        </div>
    </div>
</body>
</html>
