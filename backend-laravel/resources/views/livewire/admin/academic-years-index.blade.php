<div class="space-y-6">
    <div class="cbt-hero-gradient rounded-2xl p-6 text-white shadow-md flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold">Tahun Ajaran</h1>
            <p class="text-sm text-blue-100 mt-1">Kelola tahun ajaran dan tentukan satu semester aktif untuk sekolah Anda.</p>
        </div>
        <button type="button" wire:click="toggleForm" data-testid="btn-toggle-ay-form"
                class="rounded-xl bg-white text-[#0D47A1] hover:bg-blue-50 font-semibold text-sm px-4 py-2.5 shadow-sm transition cursor-pointer shrink-0">
            {{ $showForm ? '+ Tutup Form' : '+ Tambah Tahun Ajaran' }}
        </button>
    </div>

    @if (session()->has('success'))
        <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-700 font-medium" data-testid="flash-success">
            {{ session('success') }}
        </div>
    @endif

    @if ($showForm)
        <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-100" data-testid="ay-form-card">
            <h2 class="text-base font-bold text-slate-800 mb-4">{{ $editingId ? 'Edit Tahun Ajaran' : 'Tambah Tahun Ajaran Baru' }}</h2>
            <form wire:submit="save" class="grid grid-cols-1 md:grid-cols-3 gap-4 items-start">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Tahun Ajaran *</label>
                    <input type="text" wire:model="name" data-testid="input-ay-name" placeholder="Contoh: 2026/2027"
                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#1976D2] outline-none">
                    @error('name') <p class="text-xs text-red-600 mt-1" data-testid="error-ay-name">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Semester *</label>
                    <select wire:model="semester" data-testid="select-ay-semester"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#1976D2] outline-none">
                        <option value="ganjil">Ganjil</option>
                        <option value="genap">Genap</option>
                    </select>
                    @error('semester') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="pt-7">
                    <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                        <input type="checkbox" wire:model="is_active" data-testid="checkbox-ay-active" class="rounded border-slate-300 text-[#1976D2]">
                        <span>Langsung jadikan Tahun Ajaran Aktif</span>
                    </label>
                </div>

                <div class="md:col-span-3 flex justify-end gap-2 pt-2">
                    <button type="button" wire:click="resetForm" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 cursor-pointer">Batal</button>
                    <button type="submit" data-testid="btn-save-ay" class="rounded-xl bg-[#1976D2] hover:bg-[#0D47A1] text-white px-5 py-2 text-sm font-semibold cursor-pointer">
                        {{ $editingId ? 'Simpan Perubahan' : 'Simpan Tahun Ajaran' }}
                    </button>
                </div>
            </form>
        </div>
    @endif

    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <h2 class="text-base font-bold text-slate-800">Daftar Tahun Ajaran</h2>
            <input type="text" wire:model.live.debounce.300ms="search" data-testid="input-search-ay" placeholder="Cari tahun ajaran / semester..."
                   class="w-full sm:w-72 rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2 text-sm focus:bg-white focus:border-[#1976D2] outline-none">
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500 font-semibold">
                    <tr>
                        <th class="px-5 py-3.5">Tahun Ajaran</th>
                        <th class="px-5 py-3.5">Semester</th>
                        <th class="px-5 py-3.5">Jumlah Kelas</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($academicYears as $year)
                        <tr class="hover:bg-slate-50/60" data-testid="ay-row-{{ $year->id }}">
                            <td class="px-5 py-3.5 font-bold text-slate-800">{{ $year->name }}</td>
                            <td class="px-5 py-3.5 capitalize">{{ $year->semester }}</td>
                            <td class="px-5 py-3.5">{{ $year->classes_count }} kelas</td>
                            <td class="px-5 py-3.5">
                                @if ($year->is_active)
                                    <span class="inline-flex rounded-full bg-emerald-100 text-emerald-700 px-2.5 py-0.5 text-xs font-semibold">Aktif</span>
                                @else
                                    <span class="inline-flex rounded-full bg-slate-200 text-slate-600 px-2.5 py-0.5 text-xs font-semibold">Nonaktif</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right space-x-1.5 whitespace-nowrap">
                                @if (! $year->is_active)
                                    <button type="button" wire:click="activate({{ $year->id }})" data-testid="btn-activate-ay-{{ $year->id }}"
                                            class="rounded-lg bg-emerald-50 text-emerald-700 hover:bg-emerald-100 px-2.5 py-1.5 text-xs font-semibold cursor-pointer">
                                        Aktifkan
                                    </button>
                                @endif
                                <button type="button" wire:click="edit({{ $year->id }})" data-testid="btn-edit-ay-{{ $year->id }}"
                                        class="rounded-lg bg-blue-50 text-[#1976D2] hover:bg-blue-100 px-2.5 py-1.5 text-xs font-semibold cursor-pointer">
                                    Edit
                                </button>
                                <button type="button" wire:click="confirmDelete({{ $year->id }})" data-testid="btn-delete-ay-{{ $year->id }}"
                                        class="rounded-lg bg-red-50 text-red-600 hover:bg-red-100 px-2.5 py-1.5 text-xs font-semibold cursor-pointer">
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-slate-400">Belum ada data tahun ajaran.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-5 py-3 border-t border-slate-100">{{ $academicYears->links() }}</div>
    </div>

    @if ($confirmingDeleteId)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl">
                <h3 class="text-base font-bold text-slate-800">Hapus Tahun Ajaran?</h3>
                <p class="text-sm text-slate-600 mt-2">Yakin menghapus <strong>{{ $confirmingDeleteName }}</strong>?</p>
                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" wire:click="cancelDelete" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 cursor-pointer">Batal</button>
                    <button type="button" wire:click="delete" data-testid="btn-confirm-delete-ay" class="rounded-xl bg-red-600 hover:bg-red-700 text-white px-4 py-2 text-sm font-semibold cursor-pointer">Ya, Hapus</button>
                </div>
            </div>
        </div>
    @endif
</div>
