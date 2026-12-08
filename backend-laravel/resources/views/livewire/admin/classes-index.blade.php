<div class="space-y-6">
    <div class="cbt-hero-gradient rounded-2xl p-6 text-white shadow-md flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold">Master Data Kelas</h1>
            <p class="text-sm text-blue-100 mt-1">Tambah, ubah, dan hapus kelas (tingkat 1&ndash;6 atau I&ndash;XII) beserta penetapan Wali Kelas.</p>
        </div>
        <button type="button" wire:click="toggleForm" data-testid="btn-toggle-class-form"
                class="rounded-xl bg-white text-[#0D47A1] hover:bg-blue-50 font-semibold text-sm px-4 py-2.5 shadow-sm transition cursor-pointer shrink-0">
            {{ $showForm ? '+ Tutup Form' : '+ Tambah Kelas' }}
        </button>
    </div>

    @if (session()->has('success'))
        <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-700 font-medium" data-testid="flash-success">
            {{ session('success') }}
        </div>
    @endif

    @if ($showForm)
        <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-100" data-testid="class-form-card">
            <h2 class="text-base font-bold text-slate-800 mb-4">{{ $editingId ? 'Edit Data Kelas' : 'Tambah Data Kelas Baru' }}</h2>
            <form wire:submit="save" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 items-start">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Tahun Ajaran *</label>
                    <select wire:model="academic_year_id" data-testid="select-class-ay"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#1976D2] outline-none">
                        <option value="">-- Pilih Tahun Ajaran --</option>
                        @foreach ($academicYears as $ay)
                            <option value="{{ $ay->id }}">{{ $ay->name }} ({{ ucfirst($ay->semester) }}){{ $ay->is_active ? ' - Aktif' : '' }}</option>
                        @endforeach
                    </select>
                    @error('academic_year_id') <p class="text-xs text-red-600 mt-1" data-testid="error-class-ay">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Tingkat Kelas *</label>
                    <select wire:model="grade_level" data-testid="select-class-grade"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#1976D2] outline-none">
                        <option value="">-- Pilih Tingkat --</option>
                        @foreach ($gradeLevels as $level)
                            <option value="{{ $level }}">Kelas {{ $level }}</option>
                        @endforeach
                    </select>
                    @error('grade_level') <p class="text-xs text-red-600 mt-1" data-testid="error-class-grade">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Kelas (Opsional)</label>
                    <input type="text" wire:model="name" data-testid="input-class-name" placeholder="Contoh: A, B, IPA 1"
                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#1976D2] outline-none">
                    @error('name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Wali Kelas (Opsional)</label>
                    <select wire:model="homeroom_teacher_id" data-testid="select-class-homeroom"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#1976D2] outline-none">
                        <option value="">-- Tanpa Wali Kelas --</option>
                        @foreach ($teachers as $teacher)
                            <option value="{{ $teacher->id }}">{{ $teacher->name }}</option>
                        @endforeach
                    </select>
                    @error('homeroom_teacher_id') <p class="text-xs text-red-600 mt-1" data-testid="error-class-homeroom">{{ $message }}</p> @enderror
                </div>

                <div class="md:col-span-2 lg:col-span-4 flex justify-end gap-2 pt-2">
                    <button type="button" wire:click="resetForm" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 cursor-pointer">Batal</button>
                    <button type="submit" data-testid="btn-save-class" class="rounded-xl bg-[#1976D2] hover:bg-[#0D47A1] text-white px-5 py-2 text-sm font-semibold cursor-pointer">
                        {{ $editingId ? 'Simpan Perubahan' : 'Simpan Kelas' }}
                    </button>
                </div>
            </form>
        </div>
    @endif

    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <h2 class="text-base font-bold text-slate-800">Daftar Kelas</h2>
            <input type="text" wire:model.live.debounce.300ms="search" data-testid="input-search-class" placeholder="Cari tingkat, nama kelas, atau wali kelas..."
                   class="w-full sm:w-72 rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2 text-sm focus:bg-white focus:border-[#1976D2] outline-none">
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500 font-semibold">
                    <tr>
                        <th class="px-5 py-3.5">Kelas</th>
                        <th class="px-5 py-3.5">Tahun Ajaran</th>
                        <th class="px-5 py-3.5">Wali Kelas</th>
                        <th class="px-5 py-3.5 text-center">Jumlah Murid</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($classes as $class)
                        <tr class="hover:bg-slate-50/60" data-testid="class-row-{{ $class->id }}">
                            <td class="px-5 py-3.5 font-bold text-[#0F295C]">{{ $class->full_name }}</td>
                            <td class="px-5 py-3.5 text-slate-600">
                                {{ $class->academicYear?->name ?? '-' }} ({{ ucfirst($class->academicYear?->semester ?? '-') }})
                            </td>
                            <td class="px-5 py-3.5 font-medium text-slate-700">{{ $class->homeroomTeacher?->name ?? '-' }}</td>
                            <td class="px-5 py-3.5 text-center">
                                <span class="inline-flex rounded-full bg-blue-50 text-[#1976D2] px-2.5 py-0.5 text-xs font-bold">
                                    {{ $class->enrollments_count }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right space-x-1.5 whitespace-nowrap">
                                <button type="button" wire:click="edit({{ $class->id }})" data-testid="btn-edit-class-{{ $class->id }}"
                                        class="rounded-lg bg-blue-50 text-[#1976D2] hover:bg-blue-100 px-2.5 py-1.5 text-xs font-semibold cursor-pointer">
                                    Edit
                                </button>
                                <button type="button" wire:click="confirmDelete({{ $class->id }})" data-testid="btn-delete-class-{{ $class->id }}"
                                        class="rounded-lg bg-red-50 text-red-600 hover:bg-red-100 px-2.5 py-1.5 text-xs font-semibold cursor-pointer">
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-slate-400">Belum ada data kelas.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-5 py-3 border-t border-slate-100">{{ $classes->links() }}</div>
    </div>

    {{-- Boks Tips Penamaan Konsisten --}}
    <div class="rounded-2xl bg-blue-50/80 border border-blue-200/80 p-5 flex items-start gap-3">
        <div class="w-9 h-9 rounded-xl bg-[#1976D2] text-white flex items-center justify-center shrink-0">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
        </div>
        <div class="text-xs text-slate-700 leading-relaxed">
            <p class="font-bold text-[#0F295C] text-sm mb-1">Tips Penamaan Kelas yang Konsisten</p>
            <p>
                Pilih <strong>Tingkat Kelas</strong> menggunakan angka Romawi standar (<code>I</code> s/d <code>XII</code>) dan isi <strong>Nama Kelas</strong> singkat seperti <code>A</code>, <code>B</code>, atau <code>IPA 1</code> sehingga sistem otomatis menampilkan label konsisten (mis. <strong>VII A</strong>, <strong>XII IPA 1</strong>). Guru yang ditetapkan sebagai Wali Kelas pada Tahun Ajaran Aktif otomatis mendapatkan menu <strong>WALIKELAS (Data Murid &amp; Nilai Murid)</strong>.
            </p>
        </div>
    </div>

    @if ($confirmingDeleteId)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl">
                <h3 class="text-base font-bold text-slate-800">Hapus Data Kelas?</h3>
                <p class="text-sm text-slate-600 mt-2">Yakin menghapus kelas <strong>{{ $confirmingDeleteName }}</strong>?</p>
                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" wire:click="cancelDelete" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 cursor-pointer">Batal</button>
                    <button type="button" wire:click="delete" data-testid="btn-confirm-delete-class" class="rounded-xl bg-red-600 hover:bg-red-700 text-white px-4 py-2 text-sm font-semibold cursor-pointer">Ya, Hapus</button>
                </div>
            </div>
        </div>
    @endif
</div>
