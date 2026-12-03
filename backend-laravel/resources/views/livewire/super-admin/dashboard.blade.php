<div class="space-y-6">
    {{-- Hero Banner Biru --}}
    <div class="cbt-hero-gradient rounded-2xl p-6 sm:p-8 text-white shadow-lg shadow-blue-900/15">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
            <div>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-xs font-semibold text-blue-50">
                    <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                    Pusat Kendali Multi-Sekolah ({{ $totalSchools }} Sekolah Aktif)
                </span>
                <h1 class="text-2xl sm:text-3xl font-bold mt-3">Dashboard Super Admin CBT</h1>
                <p class="text-sm text-blue-100 mt-1 max-w-xl">
                    Pantau performa pelaksanaan ujian, bank soal, dan rekap hasil secara menyeluruh di seluruh sekolah terdaftar.
                </p>
                <div class="flex flex-wrap gap-3 mt-5">
                    <a href="{{ route('super-admin.questions') }}"
                       data-testid="btn-kelola-soal"
                       class="inline-flex items-center gap-2 rounded-xl bg-white text-[#0D47A1] hover:bg-blue-50 font-semibold text-sm px-4 py-2.5 shadow-sm transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                        Kelola Soal
                    </a>
                    <a href="{{ route('super-admin.reports') }}"
                       data-testid="btn-laporan-ujian"
                       class="inline-flex items-center gap-2 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-white font-semibold text-sm px-4 py-2.5 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        Laporan Ujian
                    </a>
                </div>
            </div>

            {{-- Ringkasan Cepat di Hero --}}
            <div class="grid grid-cols-3 gap-3 shrink-0">
                <div class="rounded-2xl bg-white/15 backdrop-blur-sm border border-white/20 p-4 text-center min-w-28">
                    <p class="text-[11px] text-blue-100 font-medium">Ruang Ujian Aktif</p>
                    <p class="text-2xl font-bold mt-1">{{ $activeExamRooms }}</p>
                </div>
                <div class="rounded-2xl bg-white/15 backdrop-blur-sm border border-white/20 p-4 text-center min-w-28">
                    <p class="text-[11px] text-blue-100 font-medium">Sesi Bulan Ini</p>
                    <p class="text-2xl font-bold mt-1">{{ $monthlySessions }}</p>
                </div>
                <div class="rounded-2xl bg-white/15 backdrop-blur-sm border border-white/20 p-4 text-center min-w-28">
                    <p class="text-[11px] text-blue-100 font-medium">Kelulusan Sementara</p>
                    <p class="text-2xl font-bold mt-1">{{ $passPercentage }}%</p>
                </div>
            </div>
        </div>
    </div>

    {{-- 4 Kartu Statistik --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-100 flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold text-slate-500">Peserta Terdaftar</p>
                <p class="text-2xl font-bold text-slate-800 mt-1">{{ number_format($totalStudents) }}</p>
                <p class="text-[11px] text-emerald-600 font-medium mt-1">Murid aktif lintas sekolah</p>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-blue-50 text-[#1976D2] flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197"/></svg>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-100 flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold text-slate-500">Bank Soal Aktif</p>
                <p class="text-2xl font-bold text-slate-800 mt-1">{{ number_format($activeQuestionBanks) }}</p>
                <p class="text-[11px] text-slate-500 font-medium mt-1">Tersedia lintas sekolah</p>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-100 flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold text-slate-500">Kehadiran Ujian</p>
                <p class="text-2xl font-bold text-slate-800 mt-1">{{ $attendanceRate }}%</p>
                <p class="text-[11px] text-emerald-600 font-medium mt-1">{{ $completedAttempts + $inProgressAttempts }} sesi terekam</p>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-100 flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold text-slate-500">Sesi Bermasalah</p>
                <p class="text-2xl font-bold text-red-600 mt-1">{{ number_format($problematicSessions) }}</p>
                <p class="text-[11px] text-red-500 font-medium mt-1">Pelanggaran / terkunci / paksa</p>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-red-50 text-red-600 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            </div>
        </div>
    </div>

    {{-- Grafik Progres per Tingkat & Donut Status Ujian --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-7 bg-white rounded-2xl p-6 shadow-sm border border-slate-100">
            <div class="flex items-center justify-between mb-5">
                <div>
                    <h2 class="text-base font-bold text-slate-800">Progres Ujian per Tingkat</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Persentase penyelesaian ujian aktual berdasarkan tingkat kelas.</p>
                </div>
                <span class="rounded-full bg-blue-50 text-[#1976D2] px-3 py-1 text-xs font-semibold">Live Database</span>
            </div>

            <div class="space-y-4">
                @foreach ($gradeProgress as $item)
                    <div>
                        <div class="flex items-center justify-between text-xs mb-1.5">
                            <span class="font-bold text-slate-700">Tingkat {{ $item['grade'] }}</span>
                            <span class="text-slate-500">{{ $item['completed'] }} selesai / {{ $item['students'] }} peserta ({{ $item['percent'] }}%)</span>
                        </div>
                        <div class="w-full h-3 rounded-full bg-slate-100 overflow-hidden">
                            <div class="h-full rounded-full bg-gradient-to-r from-[#0D47A1] to-[#1E88E5] transition-all duration-500" style="width: {{ max(4, $item['percent']) }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="lg:col-span-5 bg-white rounded-2xl p-6 shadow-sm border border-slate-100 flex flex-col justify-between">
            <div>
                <h2 class="text-base font-bold text-slate-800">Status Ujian</h2>
                <p class="text-xs text-slate-500 mt-0.5">Perbandingan sesi selesai vs sedang berlangsung.</p>
            </div>

            <div class="relative h-56 my-4 flex items-center justify-center" wire:ignore>
                <canvas id="superAdminExamStatusChart"></canvas>
            </div>

            <div class="grid grid-cols-2 gap-3 pt-2 border-t border-slate-100 text-xs">
                <div class="flex items-center justify-between rounded-xl bg-emerald-50 px-3 py-2">
                    <span class="font-semibold text-emerald-800">Selesai</span>
                    <span class="font-bold text-emerald-700">{{ $completedAttempts }}</span>
                </div>
                <div class="flex items-center justify-between rounded-xl bg-amber-50 px-3 py-2">
                    <span class="font-semibold text-amber-800">Berlangsung</span>
                    <span class="font-bold text-amber-700">{{ $inProgressAttempts }}</span>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const canvas = document.getElementById('superAdminExamStatusChart');
        if (!canvas || typeof window.Chart === 'undefined') return;

        const completed = {{ (int) $completedAttempts }};
        const inProgress = {{ (int) $inProgressAttempts }};
        const hasData = (completed + inProgress) > 0;

        new window.Chart(canvas, {
            type: 'doughnut',
            data: {
                labels: hasData ? ['Selesai', 'Sedang Berlangsung'] : ['Belum Ada Sesi'],
                datasets: [{
                    data: hasData ? [completed, inProgress] : [1],
                    backgroundColor: hasData ? ['#10B981', '#F59E0B'] : ['#E2E8F0'],
                    borderWidth: 0,
                    hoverOffset: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '68%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { usePointStyle: true, padding: 16 }
                    }
                }
            }
        });
    });
</script>
@endpush
