<div class="space-y-6">
    <div class="cbt-hero-gradient rounded-2xl p-6 text-white shadow-md flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold">Rekap Nilai Murid</h1>
            <p class="text-sm text-blue-100 mt-1">Lihat skor didapat, perhitungan (Skor Didapat / Total Skor Sempurna &times; 100), detail jawaban, serta koreksi essay.</p>
        </div>
        <button type="button" wire:click="exportExcel" data-testid="btn-export-grades-excel"
                class="rounded-xl bg-white text-[#0D47A1] hover:bg-blue-50 font-semibold text-sm px-4 py-2.5 shadow-sm transition cursor-pointer shrink-0">
            Ekspor Excel (.xlsx)
        </button>
    </div>

    @if (session()->has('success'))
        <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-700 font-medium" data-testid="flash-success">
            {{ session('success') }}
        </div>
    @endif

    {{-- Filter --}}
    <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-100 grid grid-cols-1 md:grid-cols-3 gap-4">
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Periode Ujian</label>
            <select wire:model.live="periodFilter" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                <option value="">Semua Periode</option>
                @foreach ($periods as $p)
                    <option value="{{ $p->id }}">{{ $p->name }} ({{ strtoupper($p->exam_type) }})</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Mata Pelajaran</label>
            <select wire:model.live="subjectFilter" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                <option value="">Semua Mata Pelajaran</option>
                @foreach ($subjects as $s)
                    <option value="{{ $s->id }}">{{ $s->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Kelas</label>
            <select wire:model.live="classFilter" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                <option value="">Semua Kelas</option>
                @foreach ($accessibleClasses as $c)
                    <option value="{{ $c->id }}">{{ $c->full_name }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500 font-semibold">
                    <tr>
                        <th class="px-5 py-3.5">No. Absen</th>
                        <th class="px-5 py-3.5">Nama Murid</th>
                        <th class="px-5 py-3.5">Kelas</th>
                        <th class="px-5 py-3.5">Mata Pelajaran</th>
                        <th class="px-5 py-3.5 text-right">Skor (Didapat / Sempurna)</th>
                        <th class="px-5 py-3.5 text-right">Nilai Akhir</th>
                        <th class="px-5 py-3.5 text-right">KKM</th>
                        <th class="px-5 py-3.5 text-center">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($rows as $row)
                        <tr class="hover:bg-slate-50/60" data-testid="grade-row-{{ $row['nisn'] }}">
                            <td class="px-5 py-3.5 font-mono text-xs font-bold text-[#0F295C]">{{ $row['nisn'] }}</td>
                            <td class="px-5 py-3.5 font-semibold text-slate-800">{{ $row['student_name'] }}</td>
                            <td class="px-5 py-3.5 text-slate-600">{{ $row['class_name'] }}</td>
                            <td class="px-5 py-3.5 text-slate-700">{{ $row['subject_name'] }}</td>
                            <td class="px-5 py-3.5 text-right">
                                @if ($row['attempt_id'])
                                    <div class="font-bold text-slate-800" data-testid="grade-fraction-{{ $row['attempt_id'] }}">{{ $row['score_fraction_display'] }}</div>
                                    <div class="text-[11px] text-slate-500 font-mono" data-testid="grade-formula-{{ $row['attempt_id'] }}">{{ $row['formula_display'] }}</div>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right font-bold text-[#0F295C]">{{ $row['score_display'] }}</td>
                            <td class="px-5 py-3.5 text-right text-slate-500">{{ $row['kkm_display'] }}</td>
                            <td class="px-5 py-3.5 text-center">
                                <div class="inline-flex flex-col items-center gap-1">
                                    @if ($row['is_passed'] === true)
                                        <span class="inline-flex rounded-full bg-emerald-100 text-emerald-700 px-2.5 py-0.5 text-xs font-semibold">Tuntas</span>
                                    @elseif ($row['is_passed'] === false)
                                        <span class="inline-flex rounded-full bg-red-100 text-red-700 px-2.5 py-0.5 text-xs font-semibold">Belum Tuntas</span>
                                    @else
                                        <span class="inline-flex rounded-full bg-slate-100 text-slate-600 px-2.5 py-0.5 text-xs font-semibold">{{ $row['status_label'] }}</span>
                                    @endif

                                    @if ($row['essay_ungraded'] > 0)
                                        <span class="inline-flex rounded-full bg-amber-100 text-amber-800 px-2 py-0.5 text-[10px] font-semibold">
                                            {{ $row['essay_ungraded'] }} essay belum dikoreksi
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                @if ($row['attempt_id'])
                                    <button type="button"
                                            wire:click="openDetailModal({{ $row['attempt_id'] }})"
                                            data-testid="btn-detail-grade-{{ $row['attempt_id'] }}"
                                            class="rounded-lg bg-blue-50 hover:bg-blue-100 text-[#1976D2] px-3 py-1.5 text-xs font-semibold cursor-pointer transition">
                                        Detail Jawaban
                                    </button>
                                @else
                                    <span class="text-xs text-slate-400">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-5 py-10 text-center text-slate-400">Belum ada data nilai murid.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal Detail Jawaban & Koreksi Essay --}}
    @if ($detailModalAttempt && $detailScoreSummary)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 overflow-y-auto" data-testid="grade-detail-modal">
            <div class="w-full max-w-4xl max-h-[88vh] flex flex-col rounded-2xl bg-white shadow-2xl my-auto overflow-hidden">
                <div class="cbt-hero-gradient text-white px-6 py-4 flex items-start justify-between gap-4">
                    <div>
                        <h3 class="text-base sm:text-lg font-bold">
                            Detail Jawaban: {{ $detailModalAttempt->student?->name }}
                            <span class="font-normal text-blue-100">(No. Absen: {{ $detailModalAttempt->student?->nisn }})</span>
                        </h3>
                        <p class="text-xs text-blue-100 mt-0.5">
                            {{ $detailModalAttempt->examSchedule?->subject?->name }} &bull;
                            Kelas {{ $detailModalAttempt->examSchedule?->schoolClass?->full_name }} &bull;
                            {{ $detailModalAttempt->examSchedule?->examPeriod?->name }}
                        </p>
                    </div>
                    <button type="button" wire:click="closeDetailModal" class="rounded-lg bg-white/15 hover:bg-white/25 px-3 py-1 text-xs font-semibold cursor-pointer">Tutup</button>
                </div>

                {{-- Ringkasan Skor & Rumus --}}
                <div class="bg-slate-50 border-b border-slate-200 px-6 py-3.5 grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                    <div class="rounded-xl bg-white border border-slate-200 px-4 py-2.5">
                        <p class="text-slate-500 font-semibold">Skor yang Didapat</p>
                        <p class="text-lg font-bold text-[#0F295C]" data-testid="modal-earned-score">{{ $detailScoreSummary['earned_display'] }}</p>
                    </div>
                    <div class="rounded-xl bg-white border border-slate-200 px-4 py-2.5">
                        <p class="text-slate-500 font-semibold">Total Skor Sempurna</p>
                        <p class="text-lg font-bold text-slate-700" data-testid="modal-max-score">{{ $detailScoreSummary['max_display'] }}</p>
                    </div>
                    <div class="rounded-xl bg-blue-50/70 border border-blue-200 px-4 py-2.5">
                        <p class="text-[#1976D2] font-semibold">Nilai = Skor / Total Sempurna &times; 100</p>
                        <p class="text-base font-bold text-[#0F295C]" data-testid="modal-formula-result">
                            {{ $detailScoreSummary['formula_display'] }} = {{ number_format($detailScoreSummary['final_score'], 2) }}
                        </p>
                    </div>
                </div>

                @if (session()->has('success'))
                    <div class="mx-6 mt-4 rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-2.5 text-xs text-emerald-700 font-semibold">
                        {{ session('success') }}
                    </div>
                @endif

                <div class="flex-1 min-h-0 overflow-y-auto p-6 space-y-4">
                    @forelse ($detailItems as $item)
                        @include('livewire.shared.partials.attempt-detail-item', ['item' => $item])
                    @empty
                        <p class="text-sm text-slate-400 text-center py-6">Data butir soal ujian tidak ditemukan.</p>
                    @endforelse
                </div>

                <div class="border-t border-slate-100 px-6 py-3 flex justify-end bg-slate-50">
                    <button type="button" wire:click="closeDetailModal" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-600 cursor-pointer">Tutup</button>
                </div>
            </div>
        </div>
    @endif
</div>
