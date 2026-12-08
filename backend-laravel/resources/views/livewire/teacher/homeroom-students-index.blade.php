<div class="space-y-6">
    {{-- Hero Banner --}}
    <div class="cbt-hero-gradient rounded-2xl p-6 text-white shadow-md flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <span class="inline-flex rounded-full bg-white/15 px-3 py-0.5 text-xs font-semibold text-blue-50">
                {{ auth()->user()?->isSchoolAdmin() ? 'Admin Sekolah' : 'Wali Kelas' }}
                @if ($currentClass)
                    &bull; {{ $currentClass->full_name }} ({{ $currentClass->academicYear?->name }} {{ ucfirst($currentClass->academicYear?->semester ?? '') }})
                @endif
            </span>
            <h1 class="text-xl sm:text-2xl font-bold mt-2">
                {{ $currentClass ? 'Data Murid Kelas ' . $currentClass->full_name : 'Data Murid' }}
            </h1>
            <p class="text-sm text-blue-100 mt-1">Tambah, ubah, hapus, atau impor murid massal via Excel (.xlsx) per kelas.</p>
        </div>
        <div class="flex flex-wrap gap-2 shrink-0">
            <button type="button" wire:click="downloadTemplate" data-testid="btn-download-student-template"
                    class="rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-white font-semibold text-sm px-4 py-2.5 transition cursor-pointer">
                Download Template Excel
            </button>
            <button type="button" wire:click="toggleImportForm" data-testid="btn-toggle-import-form"
                    class="rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white font-semibold text-sm px-4 py-2.5 shadow-sm transition cursor-pointer">
                {{ $showImportForm ? 'Tutup Import' : 'Import Excel (.xlsx)' }}
            </button>
            <button type="button" wire:click="toggleForm" data-testid="btn-toggle-student-form"
                    class="rounded-xl bg-white text-[#0D47A1] hover:bg-blue-50 font-semibold text-sm px-4 py-2.5 shadow-sm transition cursor-pointer">
                {{ $showForm ? '+ Tutup Form' : '+ Tambah Murid' }}
            </button>
        </div>
    </div>

    <div class="bg-white rounded-2xl p-4 shadow-sm border border-slate-100 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-3">
            <label class="text-xs font-bold text-slate-700">Pilih Kelas:</label>
            @if ($homeroomClasses->isNotEmpty())
                <select wire:model.live="selectedClassId" class="rounded-xl border border-slate-200 px-3 py-1.5 text-sm font-semibold text-[#0F295C]">
                    @foreach ($homeroomClasses as $cls)
                        <option value="{{ $cls->id }}">Kelas {{ $cls->full_name }} ({{ $cls->enrollments_count }} murid)</option>
                    @endforeach
                </select>
            @else
                <span class="text-xs text-amber-700 font-medium">Belum ada kelas pada tahun ajaran aktif.</span>
            @endif
        </div>
        <div class="flex flex-wrap gap-2">
            <button type="button" wire:click="toggleClassForm"
                    class="rounded-xl bg-blue-50 hover:bg-blue-100 text-[#1976D2] font-semibold text-xs px-3.5 py-2 transition cursor-pointer">
                {{ $showClassForm ? 'Tutup Form Kelas' : '+ Tambah Kelas Baru' }}
            </button>
            <a href="{{ route(auth()->user()?->isSchoolAdmin() ? 'admin.classes' : 'guru.walikelas.classes') }}"
               class="rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-700 font-semibold text-xs px-3.5 py-2 transition">
                Kelola Master Kelas (Edit / Hapus)
            </a>
        </div>
    </div>

    @if ($showClassForm)
        <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-100">
            <h2 class="text-base font-bold text-[#0F295C] mb-4">Tambah Master Kelas Baru</h2>
            <form wire:submit="createClass" class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Tingkat / Angka Kelas *</label>
                    <input type="text" wire:model="new_grade_level" placeholder="Contoh: 1, 2, 3, 4, 5, 6"
                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#1976D2] outline-none">
                    @error('new_grade_level') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Rombel (Opsional)</label>
                    <input type="text" wire:model="new_class_name" placeholder="Contoh: A, B (kosongkan jika tidak ada)"
                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#1976D2] outline-none">
                    @error('new_class_name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="rounded-xl bg-[#1976D2] hover:bg-[#0D47A1] text-white font-semibold text-sm px-5 py-2.5 cursor-pointer">
                        Simpan Kelas
                    </button>
                    <button type="button" wire:click="toggleClassForm" class="rounded-xl border border-slate-200 text-slate-600 font-semibold text-sm px-4 py-2.5 cursor-pointer">
                        Batal
                    </button>
                </div>
            </form>
        </div>
    @endif

    @if (session()->has('success'))
        <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-700 font-medium" data-testid="flash-success">
            {{ session('success') }}
        </div>
    @endif

    @if (session()->has('warning'))
        <div class="rounded-xl bg-amber-50 border border-amber-200 px-4 py-3 text-sm text-amber-800 font-medium" data-testid="flash-warning">
            {{ session('warning') }}
        </div>
    @endif

    {{-- Form Tambah/Edit Murid --}}
    @if ($showForm)
        <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-100" data-testid="student-form-card">
            <h2 class="text-base font-bold text-slate-800 mb-4">{{ $editingId ? 'Edit Data Murid' : 'Tambah Murid Baru' }}</h2>
            <form wire:submit="save" class="grid grid-cols-1 md:grid-cols-3 gap-4 items-start">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nomor Absen *</label>
                    <input type="text" wire:model="nisn" data-testid="input-student-nisn" placeholder="Contoh: 12121299"
                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#1976D2] outline-none">
                    @error('nisn') <p class="text-xs text-red-600 mt-1" data-testid="error-student-nisn">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Lengkap Murid *</label>
                    <input type="text" wire:model="name" data-testid="input-student-name" placeholder="Nama lengkap murid"
                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#1976D2] outline-none">
                    @error('name') <p class="text-xs text-red-600 mt-1" data-testid="error-student-name">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Jenis Kelamin *</label>
                    <select wire:model="gender" data-testid="select-student-gender"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#1976D2] outline-none">
                        <option value="L">Laki-laki (L)</option>
                        <option value="P">Perempuan (P)</option>
                    </select>
                    @error('gender') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="md:col-span-3 flex justify-end gap-2 pt-2">
                    <button type="button" wire:click="resetForm" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 cursor-pointer">Batal</button>
                    <button type="submit" data-testid="btn-save-student" class="rounded-xl bg-[#1976D2] hover:bg-[#0D47A1] text-white px-5 py-2 text-sm font-semibold cursor-pointer">
                        {{ $editingId ? 'Simpan Perubahan' : 'Simpan Murid' }}
                    </button>
                </div>
            </form>
        </div>
    @endif

    {{-- Form Import Excel --}}
    @if ($showImportForm)
        <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-100 space-y-4" data-testid="student-import-card">
            <div>
                <h2 class="text-base font-bold text-slate-800">Import Murid Massal (.xlsx / .csv)</h2>
                <p class="text-xs text-slate-500 mt-1">Gunakan kolom header <code>nomor_absen</code> (atau <code>nisn</code>), <code>nama</code>, dan <code>jenis_kelamin</code> (<code>L</code>/<code>P</code>). Baris dengan Nomor Absen duplikat di sekolah ini akan ditolak otomatis.</p>
            </div>
            <form wire:submit="importExcel" class="flex flex-col sm:flex-row sm:items-end gap-4">
                <div class="flex-1">
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">File Excel (.xlsx / .xls / .csv) *</label>
                    <input type="file" wire:model="importFile" accept=".xlsx,.xls,.csv" data-testid="input-import-file"
                           class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-blue-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-[#1976D2]">
                    @error('importFile') <p class="text-xs text-red-600 mt-1" data-testid="error-import-file">{{ $message }}</p> @enderror
                </div>
                <button type="submit" data-testid="btn-submit-import"
                        wire:loading.attr="disabled" wire:target="importFile,importExcel"
                        class="rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white px-5 py-2.5 text-sm font-semibold cursor-pointer shrink-0">
                    <span wire:loading.remove wire:target="importFile,importExcel">Proses Import</span>
                    <span wire:loading wire:target="importFile">Mengunggah file...</span>
                    <span wire:loading wire:target="importExcel">Memproses...</span>
                </button>
            </form>

            @if (! empty($importErrors))
                <div class="rounded-xl bg-red-50 border border-red-200 p-4 text-xs text-red-700" data-testid="import-row-errors">
                    <p class="font-bold mb-1.5">Daftar Baris yang Ditolak Validasi:</p>
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($importErrors as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    @endif

    {{-- Tabel Murid --}}
    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <h2 class="text-base font-bold text-slate-800">{{ $currentClass ? 'Daftar Murid Kelas ' . $currentClass->full_name : 'Daftar Murid' }}</h2>
            <input type="text" wire:model.live.debounce.300ms="search" data-testid="input-search-student" placeholder="Cari No. Absen atau nama murid..."
                   class="w-full sm:w-72 rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2 text-sm focus:bg-white focus:border-[#1976D2] outline-none">
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500 font-semibold">
                    <tr>
                        <th class="px-5 py-3.5">No. Absen</th>
                        <th class="px-5 py-3.5">Nama Murid</th>
                        <th class="px-5 py-3.5">Jenis Kelamin</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($students as $student)
                        <tr class="hover:bg-slate-50/60" data-testid="student-row-{{ $student->nisn }}">
                            <td class="px-5 py-3.5 font-mono text-xs font-bold text-[#0F295C]">{{ $student->nisn }}</td>
                            <td class="px-5 py-3.5 font-semibold text-slate-800">{{ $student->name }}</td>
                            <td class="px-5 py-3.5 text-slate-600">
                                {{ $student->gender === 'L' ? 'Laki-laki' : ($student->gender === 'P' ? 'Perempuan' : '-') }}
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex rounded-full bg-emerald-100 text-emerald-700 px-2.5 py-0.5 text-xs font-semibold">
                                    {{ $student->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right space-x-1.5 whitespace-nowrap">
                                <button type="button" wire:click="edit({{ $student->id }})" data-testid="btn-edit-student-{{ $student->nisn }}"
                                        class="rounded-lg bg-blue-50 text-[#1976D2] hover:bg-blue-100 px-2.5 py-1.5 text-xs font-semibold cursor-pointer">
                                    Edit
                                </button>
                                <button type="button" wire:click="confirmDelete({{ $student->id }})" data-testid="btn-delete-student-{{ $student->nisn }}"
                                        class="rounded-lg bg-red-50 text-red-600 hover:bg-red-100 px-2.5 py-1.5 text-xs font-semibold cursor-pointer">
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-slate-400">Belum ada murid terdaftar di kelas ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-5 py-3 border-t border-slate-100">{{ $students->links() }}</div>
    </div>

    @if ($confirmingDeleteId)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl">
                <h3 class="text-base font-bold text-slate-800">Hapus Data Murid?</h3>
                <p class="text-sm text-slate-600 mt-2">Yakin menghapus murid <strong>{{ $confirmingDeleteName }}</strong>?</p>
                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" wire:click="cancelDelete" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 cursor-pointer">Batal</button>
                    <button type="button" wire:click="delete" data-testid="btn-confirm-delete-student" class="rounded-xl bg-red-600 hover:bg-red-700 text-white px-4 py-2 text-sm font-semibold cursor-pointer">Ya, Hapus</button>
                </div>
            </div>
        </div>
    @endif
</div>
