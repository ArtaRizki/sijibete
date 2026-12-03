<div class="space-y-6">
    <div class="cbt-hero-gradient rounded-2xl p-6 text-white shadow-md flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold">Periode &amp; Jadwal Ujian</h1>
            <p class="text-sm text-blue-100 mt-1">Buat periode ujian (Formatif, PTS, PAS, US) lalu atur jadwal per mapel dan kelas di halaman Detail.</p>
        </div>
        <button type="button" wire:click="toggleForm" data-testid="btn-toggle-period-form"
                class="rounded-xl bg-white text-[#0D47A1] hover:bg-blue-50 font-semibold text-sm px-4 py-2.5 shadow-sm transition cursor-pointer shrink-0">
            {{ $showForm ? '+ Tutup Form' : '+ Tambah Periode Ujian' }}
        </button>
    </div>

    @if (session()->has('success'))
        <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-700 font-medium" data-testid="flash-success">
            {{ session('success') }}
        </div>
    @endif

    @if ($showForm)
        <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-100" data-testid="period-form-card">
            <h2 class="text-base font-bold text-slate-800 mb-4">{{ $editingId ? 'Edit Periode Ujian' : 'Tambah Periode Ujian' }}</h2>
            <form wire:submit="save" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4 items-start">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Tahun Ajaran *</label>
                    <select wire:model="academic_year_id" data-testid="select-period-ay" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm">
                        <option value="">-- Pilih TA --</option>
                        @foreach ($academicYears as $ay)
                            <option value="{{ $ay->id }}">{{ $ay->name }} ({{ ucfirst($ay->semester) }})</option>
                        @endforeach
                    </select>
                    @error('academic_year_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Periode *</label>
                    <input type="text" wire:model="name" data-testid="input-period-name" placeholder="Contoh: PAS Genap 2026"
                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm">
                    @error('name') <p class="text-xs text-red-600 mt-1" data-testid="error-period-name">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Jenis Ujian *</label>
                    <select wire:model="exam_type" data-testid="select-period-type" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm">
                        <option value="formatif">Formatif</option>
                        <option value="pts">PTS</option>
                        <option value="pas">PAS</option>
                        <option value="us">US</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Tanggal Mulai *</label>
                    <input type="date" wire:model="start_date" data-testid="input-period-start" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm">
                    @error('start_date') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Tanggal Selesai *</label>
                    <input type="date" wire:model="end_date" data-testid="input-period-end" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm">
                    @error('end_date') <p class="text-xs text-red-600 mt-1" data-testid="error-period-end">{{ $message }}</p> @enderror
                </div>

                <div class="md:col-span-2 lg:col-span-5 flex justify-end gap-2 pt-2">
                    <button type="button" wire:click="resetForm" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 cursor-pointer">Batal</button>
                    <button type="submit" data-testid="btn-save-period" class="rounded-xl bg-[#1976D2] hover:bg-[#0D47A1] text-white px-5 py-2 text-sm font-semibold cursor-pointer">
                        {{ $editingId ? 'Simpan Perubahan' : 'Simpan Periode' }}
                    </button>
                </div>
            </form>
        </div>
    @endif

    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <h2 class="text-base font-bold text-slate-800">Daftar Periode Ujian</h2>
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari nama atau jenis periode..."
                   class="w-full sm:w-72 rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2 text-sm">
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500 font-semibold">
                    <tr>
                        <th class="px-5 py-3.5">Periode Ujian</th>
                        <th class="px-5 py-3.5">Jenis</th>
                        <th class="px-5 py-3.5">Rentang Tanggal</th>
                        <th class="px-5 py-3.5 text-center">Jadwal</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($periods as $period)
                        @php
                            $badgeClass = match ($period->computed_status) {
                                'Aktif' => 'bg-emerald-100 text-emerald-700',
                                'Pending' => 'bg-amber-100 text-amber-700',
                                default => 'bg-slate-200 text-slate-600',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/60" data-testid="period-row-{{ $period->id }}">
                            <td class="px-5 py-3.5">
                                <p class="font-bold text-slate-800">{{ $period->name }}</p>
                                <p class="text-xs text-slate-500">TA {{ $period->academicYear?->name }} ({{ ucfirst($period->academicYear?->semester ?? '-') }})</p>
                            </td>
                            <td class="px-5 py-3.5 uppercase text-xs font-bold text-[#0F295C]">{{ $period->exam_type }}</td>
                            <td class="px-5 py-3.5 text-xs text-slate-600">
                                {{ $period->start_date->format('d M Y') }} &ndash; {{ $period->end_date->format('d M Y') }}
                            </td>
                            <td class="px-5 py-3.5 text-center">
                                <span class="inline-flex rounded-full bg-blue-50 text-[#1976D2] px-2.5 py-0.5 text-xs font-bold">{{ $period->exam_schedules_count }}</span>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $badgeClass }}">
                                    {{ $period->computed_status }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right space-x-1.5 whitespace-nowrap">
                                <a href="{{ route('admin.exam-schedules.detail', $period->id) }}" data-testid="btn-detail-period-{{ $period->id }}"
                                   class="inline-flex rounded-lg bg-[#1976D2] text-white hover:bg-[#0D47A1] px-2.5 py-1.5 text-xs font-semibold">
                                    Detail
                                </a>
                                <button type="button" wire:click="edit({{ $period->id }})" class="rounded-lg bg-blue-50 text-[#1976D2] hover:bg-blue-100 px-2.5 py-1.5 text-xs font-semibold cursor-pointer">
                                    Edit
                                </button>
                                <button type="button" wire:click="confirmDelete({{ $period->id }})" class="rounded-lg bg-red-50 text-red-600 hover:bg-red-100 px-2.5 py-1.5 text-xs font-semibold cursor-pointer">
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-slate-400">Belum ada periode ujian.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-5 py-3 border-t border-slate-100">{{ $periods->links() }}</div>
    </div>

    @if ($confirmingDeleteId)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl">
                <h3 class="text-base font-bold text-slate-800">Hapus Periode Ujian?</h3>
                <p class="text-sm text-slate-600 mt-2">Yakin menghapus <strong>{{ $confirmingDeleteName }}</strong>?</p>
                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" wire:click="cancelDelete" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 cursor-pointer">Batal</button>
                    <button type="button" wire:click="delete" class="rounded-xl bg-red-600 hover:bg-red-700 text-white px-4 py-2 text-sm font-semibold cursor-pointer">Ya, Hapus</button>
                </div>
            </div>
        </div>
    @endif
</div>
