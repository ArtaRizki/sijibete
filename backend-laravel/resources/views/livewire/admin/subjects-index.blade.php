<div class="space-y-6">
    <div class="cbt-hero-gradient rounded-2xl p-6 text-white shadow-md flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold">Mata Pelajaran</h1>
            <p class="text-sm text-blue-100 mt-1">Kelola daftar mata pelajaran beserta KKM default untuk penjadwalan ujian.</p>
        </div>
        <button type="button" wire:click="toggleForm" data-testid="btn-toggle-subject-form"
                class="rounded-xl bg-white text-[#0D47A1] hover:bg-blue-50 font-semibold text-sm px-4 py-2.5 shadow-sm transition cursor-pointer shrink-0">
            {{ $showForm ? '+ Tutup Form' : '+ Tambah Mata Pelajaran' }}
        </button>
    </div>

    @if (session()->has('success'))
        <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-700 font-medium" data-testid="flash-success">
            {{ session('success') }}
        </div>
    @endif

    @if ($showForm)
        <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-100" data-testid="subject-form-card">
            <h2 class="text-base font-bold text-slate-800 mb-4">{{ $editingId ? 'Edit Mata Pelajaran' : 'Tambah Mata Pelajaran' }}</h2>
            <form wire:submit="save" class="grid grid-cols-1 md:grid-cols-3 gap-4 items-start">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Kode Mapel *</label>
                    <input type="text" wire:model="code" data-testid="input-subject-code" placeholder="Contoh: BIN"
                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm uppercase focus:border-[#1976D2] outline-none">
                    @error('code') <p class="text-xs text-red-600 mt-1" data-testid="error-subject-code">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Mata Pelajaran *</label>
                    <input type="text" wire:model="name" data-testid="input-subject-name" placeholder="Contoh: Bahasa Indonesia"
                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#1976D2] outline-none">
                    @error('name') <p class="text-xs text-red-600 mt-1" data-testid="error-subject-name">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">KKM Default (0-100) *</label>
                    <input type="number" step="0.01" wire:model="default_passing_grade" data-testid="input-subject-kkm"
                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#1976D2] outline-none">
                    @error('default_passing_grade') <p class="text-xs text-red-600 mt-1" data-testid="error-subject-kkm">{{ $message }}</p> @enderror
                </div>

                <div class="md:col-span-3 flex justify-end gap-2 pt-2">
                    <button type="button" wire:click="resetForm" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 cursor-pointer">Batal</button>
                    <button type="submit" data-testid="btn-save-subject" class="rounded-xl bg-[#1976D2] hover:bg-[#0D47A1] text-white px-5 py-2 text-sm font-semibold cursor-pointer">
                        {{ $editingId ? 'Simpan Perubahan' : 'Simpan Mapel' }}
                    </button>
                </div>
            </form>
        </div>
    @endif

    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <h2 class="text-base font-bold text-slate-800">Daftar Mata Pelajaran</h2>
            <input type="text" wire:model.live.debounce.300ms="search" data-testid="input-search-subject" placeholder="Cari kode atau nama mapel..."
                   class="w-full sm:w-72 rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2 text-sm focus:bg-white focus:border-[#1976D2] outline-none">
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500 font-semibold">
                    <tr>
                        <th class="px-5 py-3.5">Kode</th>
                        <th class="px-5 py-3.5">Nama Mata Pelajaran</th>
                        <th class="px-5 py-3.5">KKM Default</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($subjects as $subject)
                        <tr class="hover:bg-slate-50/60" data-testid="subject-row-{{ $subject->code }}">
                            <td class="px-5 py-3.5 font-mono text-xs font-bold text-[#0F295C]">{{ $subject->code }}</td>
                            <td class="px-5 py-3.5 font-semibold text-slate-800">{{ $subject->name }}</td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex rounded-full bg-blue-50 text-[#1976D2] px-2.5 py-0.5 text-xs font-bold">
                                    {{ number_format((float) $subject->default_passing_grade, 2) }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right space-x-1.5 whitespace-nowrap">
                                <button type="button" wire:click="edit({{ $subject->id }})" data-testid="btn-edit-subject-{{ $subject->code }}"
                                        class="rounded-lg bg-blue-50 text-[#1976D2] hover:bg-blue-100 px-2.5 py-1.5 text-xs font-semibold cursor-pointer">
                                    Edit
                                </button>
                                <button type="button" wire:click="confirmDelete({{ $subject->id }})" data-testid="btn-delete-subject-{{ $subject->code }}"
                                        class="rounded-lg bg-red-50 text-red-600 hover:bg-red-100 px-2.5 py-1.5 text-xs font-semibold cursor-pointer">
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-10 text-center text-slate-400">Belum ada data mata pelajaran.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-5 py-3 border-t border-slate-100">{{ $subjects->links() }}</div>
    </div>

    @if ($confirmingDeleteId)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl">
                <h3 class="text-base font-bold text-slate-800">Hapus Mata Pelajaran?</h3>
                <p class="text-sm text-slate-600 mt-2">Yakin menghapus <strong>{{ $confirmingDeleteName }}</strong>?</p>
                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" wire:click="cancelDelete" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 cursor-pointer">Batal</button>
                    <button type="button" wire:click="delete" data-testid="btn-confirm-delete-subject" class="rounded-xl bg-red-600 hover:bg-red-700 text-white px-4 py-2 text-sm font-semibold cursor-pointer">Ya, Hapus</button>
                </div>
            </div>
        </div>
    @endif
</div>
