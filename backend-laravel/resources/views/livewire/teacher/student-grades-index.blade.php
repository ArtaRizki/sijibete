<div class="space-y-6">
    <div class="cbt-hero-gradient rounded-2xl p-6 text-white shadow-md flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold">Rekap Nilai Murid</h1>
            <p class="text-sm text-blue-100 mt-1">Lihat rekap nilai, ketuntasan KKM, dan ekspor file Excel (.xlsx) siap pindah ke rapor.</p>
        </div>
        <button type="button" wire:click="exportExcel" data-testid="btn-export-grades-excel"
                class="rounded-xl bg-white text-[#0D47A1] hover:bg-blue-50 font-semibold text-sm px-4 py-2.5 shadow-sm transition cursor-pointer shrink-0">
            Ekspor Excel (.xlsx)
        </button>
    </div>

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
                <option value="">Semua Kelas Binaan</option>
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
                        <th class="px-5 py-3.5">NISN</th>
                        <th class="px-5 py-3.5">Nama Murid</th>
                        <th class="px-5 py-3.5">Kelas</th>
                        <th class="px-5 py-3.5">Mata Pelajaran</th>
                        <th class="px-5 py-3.5 text-right">Nilai</th>
                        <th class="px-5 py-3.5 text-right">KKM</th>
                        <th class="px-5 py-3.5 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($rows as $row)
                        <tr class="hover:bg-slate-50/60" data-testid="grade-row-{{ $row['nisn'] }}">
                            <td class="px-5 py-3.5 font-mono text-xs font-bold text-[#0F295C]">{{ $row['nisn'] }}</td>
                            <td class="px-5 py-3.5 font-semibold text-slate-800">{{ $row['student_name'] }}</td>
                            <td class="px-5 py-3.5 text-slate-600">{{ $row['class_name'] }}</td>
                            <td class="px-5 py-3.5 text-slate-700">{{ $row['subject_name'] }}</td>
                            <td class="px-5 py-3.5 text-right font-bold text-slate-800">{{ $row['score_display'] }}</td>
                            <td class="px-5 py-3.5 text-right text-slate-500">{{ $row['kkm_display'] }}</td>
                            <td class="px-5 py-3.5 text-center">
                                @if ($row['is_passed'] === true)
                                    <span class="inline-flex rounded-full bg-emerald-100 text-emerald-700 px-2.5 py-0.5 text-xs font-semibold">Tuntas</span>
                                @elseif ($row['is_passed'] === false)
                                    <span class="inline-flex rounded-full bg-red-100 text-red-700 px-2.5 py-0.5 text-xs font-semibold">Belum Tuntas</span>
                                @else
                                    <span class="inline-flex rounded-full bg-slate-100 text-slate-600 px-2.5 py-0.5 text-xs font-semibold">{{ $row['status_label'] }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-slate-400">Belum ada data nilai murid.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
