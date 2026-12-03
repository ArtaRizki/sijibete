<div class="space-y-6">
    <div class="cbt-hero-gradient rounded-2xl p-6 text-white shadow-md flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold">Petugas Pembuat Soal</h1>
            <p class="text-sm text-blue-100 mt-1">Tugaskan guru pembuat soal pada periode aktif beserta Bank Soal Induk dan kirim notifikasi otomatis.</p>
        </div>
        <button type="button" wire:click="toggleForm" data-testid="btn-toggle-officer-form"
                class="rounded-xl bg-white text-[#0D47A1] hover:bg-blue-50 font-semibold text-sm px-4 py-2.5 shadow-sm cursor-pointer shrink-0">
            {{ $showForm ? '+ Tutup Form' : '+ Tugaskan Petugas Soal' }}
        </button>
    </div>

    @if (session()->has('success'))
        <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-700 font-medium" data-testid="flash-success">
            {{ session('success') }}
        </div>
    @endif

    @if ($showForm)
        <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-100" data-testid="officer-form-card">
            <h2 class="text-base font-bold text-slate-800 mb-4">Form Penugasan Petugas Soal</h2>
            <form wire:submit="save" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 items-start">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Periode Ujian *</label>
                    <select wire:model="exam_period_id" data-testid="select-officer-period" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                        <option value="">-- Pilih Periode --</option>
                        @foreach ($periods as $p)
                            <option value="{{ $p->id }}">{{ $p->name }} ({{ $p->computed_status }})</option>
                        @endforeach
                    </select>
                    @error('exam_period_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Guru Pembuat Soal *</label>
                    <select wire:model="teacher_id" data-testid="select-officer-teacher" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                        <option value="">-- Pilih Guru --</option>
                        @foreach ($teachers as $t)
                            <option value="{{ $t->id }}">{{ $t->name }}</option>
                        @endforeach
                    </select>
                    @error('teacher_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Mata Pelajaran *</label>
                    <select wire:model.live="subject_id" data-testid="select-officer-subject" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                        <option value="">-- Pilih Mapel --</option>
                        @foreach ($subjects as $s)
                            <option value="{{ $s->id }}">{{ $s->name }}</option>
                        @endforeach
                    </select>
                    @error('subject_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kelas *</label>
                    <select wire:model="class_id" data-testid="select-officer-class" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                        <option value="">-- Pilih Kelas --</option>
                        @foreach ($classes as $c)
                            <option value="{{ $c->id }}">{{ $c->full_name }}</option>
                        @endforeach
                    </select>
                    @error('class_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Sumber Bank Soal *</label>
                    <div class="flex gap-4 pt-1">
                        <label class="inline-flex items-center gap-2 text-sm cursor-pointer">
                            <input type="radio" wire:model.live="bank_mode" value="new" class="text-[#1976D2]">
                            <span>Buat Bank Soal Baru Otomatis</span>
                        </label>
                        <label class="inline-flex items-center gap-2 text-sm cursor-pointer">
                            <input type="radio" wire:model.live="bank_mode" value="existing" class="text-[#1976D2]">
                            <span>Gunakan Bank Soal Induk</span>
                        </label>
                    </div>
                </div>

                <div class="md:col-span-2">
                    @if ($bank_mode === 'new')
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Judul Bank Soal Baru (Opsional)</label>
                        <input type="text" wire:model="new_bank_title" data-testid="input-officer-bank-title" placeholder="Kosongkan untuk penamaan otomatis"
                               class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                    @else
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Pilih Bank Soal Induk *</label>
                        <select wire:model="question_bank_id" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                            <option value="">-- Pilih Bank Soal --</option>
                            @foreach ($existingBanks as $bank)
                                <option value="{{ $bank->id }}">{{ $bank->title }} (Tingkat {{ $bank->grade_level }})</option>
                            @endforeach
                        </select>
                        @error('question_bank_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    @endif
                </div>

                <div class="md:col-span-2 lg:col-span-4 flex justify-end gap-2 pt-2">
                    <button type="button" wire:click="toggleForm" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 cursor-pointer">Batal</button>
                    <button type="submit" data-testid="btn-save-officer" class="rounded-xl bg-[#1976D2] hover:bg-[#0D47A1] text-white px-5 py-2 text-sm font-semibold cursor-pointer">
                        Simpan &amp; Kirim Notifikasi
                    </button>
                </div>
            </form>
        </div>
    @endif

    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <h2 class="text-base font-bold text-slate-800">Daftar Penugasan Petugas Soal</h2>
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari guru, mapel, atau bank soal..."
                   class="w-full sm:w-72 rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2 text-sm">
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500 font-semibold">
                    <tr>
                        <th class="px-5 py-3.5">Guru</th>
                        <th class="px-5 py-3.5">Periode &amp; Mapel</th>
                        <th class="px-5 py-3.5">Kelas</th>
                        <th class="px-5 py-3.5">Bank Soal</th>
                        <th class="px-5 py-3.5 text-center">Blueprint</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($assignments as $item)
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-5 py-3.5 font-semibold text-slate-800">{{ $item->teacher?->name }}</td>
                            <td class="px-5 py-3.5">
                                <p class="font-semibold text-[#0F295C]">{{ $item->subject?->name }}</p>
                                <p class="text-xs text-slate-500">{{ $item->examPeriod?->name }}</p>
                            </td>
                            <td class="px-5 py-3.5">{{ $item->schoolClass?->full_name }}</td>
                            <td class="px-5 py-3.5 text-xs text-slate-600">{{ $item->questionBank?->title }}</td>
                            <td class="px-5 py-3.5 text-center">
                                <span class="inline-flex rounded-full bg-blue-50 text-[#1976D2] px-2.5 py-0.5 text-xs font-bold">{{ $item->blueprints_count }}</span>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <button type="button" wire:click="confirmDelete({{ $item->id }})" class="rounded-lg bg-red-50 text-red-600 hover:bg-red-100 px-2.5 py-1.5 text-xs font-semibold cursor-pointer">
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-slate-400">Belum ada penugasan petugas soal.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-5 py-3 border-t border-slate-100">{{ $assignments->links() }}</div>
    </div>

    @if ($confirmingDeleteId)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl">
                <h3 class="text-base font-bold text-slate-800">Hapus Penugasan?</h3>
                <p class="text-sm text-slate-600 mt-2">Yakin menghapus penugasan petugas soal ini?</p>
                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" wire:click="cancelDelete" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 cursor-pointer">Batal</button>
                    <button type="button" wire:click="delete" class="rounded-xl bg-red-600 hover:bg-red-700 text-white px-4 py-2 text-sm font-semibold cursor-pointer">Ya, Hapus</button>
                </div>
            </div>
        </div>
    @endif
</div>
