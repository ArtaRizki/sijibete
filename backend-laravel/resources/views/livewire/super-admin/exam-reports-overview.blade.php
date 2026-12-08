<div class="space-y-6">
    <div class="cbt-hero-gradient rounded-2xl p-6 text-white shadow-md flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold">Laporan Hasil Ujian Lintas Sekolah</h1>
            <p class="text-sm text-blue-100 mt-1">Rekap nilai, ketuntasan KKM, dan ekspor Excel lintas sekolah dan periode ujian.</p>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" wire:click="exportExcel" data-testid="btn-export-cross-school"
                    class="rounded-xl bg-white text-[#0D47A1] hover:bg-blue-50 px-4 py-2.5 text-sm font-semibold shadow-sm transition cursor-pointer">
                Ekspor Excel (.xlsx)
            </button>
            <a href="{{ route('super-admin.dashboard') }}" class="rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 px-4 py-2.5 text-sm font-semibold text-white transition">
                Kembali
            </a>
        </div>
    </div>

    <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-100 grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Filter Sekolah</label>
            <select wire:model.live="schoolFilter" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                <option value="">Semua Sekolah</option>
                @foreach ($schools as $school)
                    <option value="{{ $school->id }}">{{ $school->name }} ({{ $school->npsn }})</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Filter Periode Ujian</label>
            <select wire:model.live="periodFilter" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                <option value="">Semua Periode</option>
                @foreach ($periods as $period)
                    <option value="{{ $period->id }}">{{ $period->name }} ({{ strtoupper($period->exam_type) }})</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500 font-semibold">
                    <tr>
                        <th class="px-5 py-3.5">Sekolah</th>
                        <th class="px-5 py-3.5">Periode &amp; Mapel</th>
                        <th class="px-5 py-3.5">Murid</th>
                        <th class="px-5 py-3.5">Status Sesi</th>
                        <th class="px-5 py-3.5 text-right">Nilai / KKM</th>
                        <th class="px-5 py-3.5 text-center">Ketuntasan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($attempts as $attempt)
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-5 py-3.5 font-semibold text-slate-700">{{ $attempt->student?->school?->name ?? '-' }}</td>
                            <td class="px-5 py-3.5">
                                <p class="font-semibold text-slate-800">{{ $attempt->examSchedule?->subject?->name ?? '-' }}</p>
                                <p class="text-xs text-slate-500">{{ $attempt->examSchedule?->examPeriod?->name ?? '-' }} &bull; {{ $attempt->examSchedule?->schoolClass?->full_name ?? '-' }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="font-semibold text-slate-800">{{ $attempt->student?->name ?? '-' }}</p>
                                <p class="text-xs text-slate-500">No. Absen: {{ $attempt->student?->nisn ?? '-' }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-xs font-semibold">{{ $attempt->status }}</td>
                            <td class="px-5 py-3.5 text-right font-bold text-slate-800">
                                {{ number_format((float) $attempt->total_score, 2) }} / {{ number_format((float) ($attempt->examSchedule?->passing_grade ?? 0), 2) }}
                            </td>
                            <td class="px-5 py-3.5 text-center">
                                @if (is_null($attempt->is_passed))
                                    <span class="inline-flex rounded-full bg-slate-100 text-slate-600 px-2.5 py-0.5 text-xs font-semibold">Menunggu</span>
                                @elseif ($attempt->is_passed)
                                    <span class="inline-flex rounded-full bg-emerald-100 text-emerald-700 px-2.5 py-0.5 text-xs font-semibold">Tuntas</span>
                                @else
                                    <span class="inline-flex rounded-full bg-red-100 text-red-700 px-2.5 py-0.5 text-xs font-semibold">Belum Tuntas</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-slate-400">Belum ada data hasil ujian yang tercatat.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-5 py-3 border-t border-slate-100">
            {{ $attempts->links() }}
        </div>
    </div>
</div>
