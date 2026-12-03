<div class="space-y-6">
    <div class="cbt-hero-gradient rounded-2xl p-6 text-white shadow-md flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold">Data Guru</h1>
            <p class="text-sm text-blue-100 mt-1">Kelola akun guru pengajar, wali kelas, pengawas ujian, dan reset password manual.</p>
        </div>
        <button type="button" wire:click="toggleForm" data-testid="btn-toggle-teacher-form"
                class="rounded-xl bg-white text-[#0D47A1] hover:bg-blue-50 font-semibold text-sm px-4 py-2.5 shadow-sm transition cursor-pointer shrink-0">
            {{ $showForm ? '+ Tutup Form' : '+ Tambah Guru' }}
        </button>
    </div>

    @if (session()->has('success'))
        <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-700 font-medium" data-testid="flash-success">
            {{ session('success') }}
        </div>
    @endif

    @if ($showForm)
        <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-100" data-testid="teacher-form-card">
            <h2 class="text-base font-bold text-slate-800 mb-4">{{ $editingId ? 'Edit Data Guru' : 'Tambah Data Guru Baru' }}</h2>
            <form wire:submit="save" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Lengkap Guru *</label>
                    <input type="text" wire:model="name" data-testid="input-teacher-name" placeholder="Contoh: Drs. Ahmad Fauzi"
                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#1976D2] outline-none">
                    @error('name') <p class="text-xs text-red-600 mt-1" data-testid="error-teacher-name">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nomor Telepon</label>
                    <input type="text" wire:model="phone" data-testid="input-teacher-phone" placeholder="08xxxxxxxxxx"
                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#1976D2] outline-none">
                    @error('phone') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Email Unik *</label>
                    <input type="email" wire:model="email" data-testid="input-teacher-email" placeholder="guru.baru@cbt.local"
                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#1976D2] outline-none">
                    @error('email') <p class="text-xs text-red-600 mt-1" data-testid="error-teacher-email">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Password {{ $editingId ? '(Kosongkan jika tidak diubah)' : '(Min. 6 karakter) *' }}
                    </label>
                    <input type="password" wire:model="password" data-testid="input-teacher-password" placeholder="Minimal 6 karakter"
                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#1976D2] outline-none">
                    @error('password') <p class="text-xs text-red-600 mt-1" data-testid="error-teacher-password">{{ $message }}</p> @enderror
                </div>

                <div class="md:col-span-2 flex justify-end gap-2 pt-2">
                    <button type="button" wire:click="resetForm" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 cursor-pointer">Batal</button>
                    <button type="submit" data-testid="btn-save-teacher" class="rounded-xl bg-[#1976D2] hover:bg-[#0D47A1] text-white px-5 py-2 text-sm font-semibold cursor-pointer">
                        {{ $editingId ? 'Simpan Perubahan' : 'Simpan Guru' }}
                    </button>
                </div>
            </form>
        </div>
    @endif

    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <h2 class="text-base font-bold text-slate-800">Daftar Guru Sekolah</h2>
            <input type="text" wire:model.live.debounce.300ms="search" data-testid="input-search-teacher" placeholder="Cari nama, email, atau telepon..."
                   class="w-full sm:w-72 rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2 text-sm focus:bg-white focus:border-[#1976D2] outline-none">
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500 font-semibold">
                    <tr>
                        <th class="px-5 py-3.5">Nama Guru</th>
                        <th class="px-5 py-3.5">Email</th>
                        <th class="px-5 py-3.5">Telepon</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($teachers as $teacher)
                        <tr class="hover:bg-slate-50/60" data-testid="teacher-row-{{ $teacher->id }}">
                            <td class="px-5 py-3.5 font-semibold text-slate-800">{{ $teacher->name }}</td>
                            <td class="px-5 py-3.5 text-slate-600">{{ $teacher->email }}</td>
                            <td class="px-5 py-3.5 text-slate-600">{{ $teacher->phone ?: '-' }}</td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex rounded-full {{ $teacher->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }} px-2.5 py-0.5 text-xs font-semibold">
                                    {{ $teacher->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right space-x-1.5 whitespace-nowrap">
                                <button type="button" wire:click="openResetPassword({{ $teacher->id }})" data-testid="btn-reset-pwd-{{ $teacher->id }}"
                                        class="rounded-lg bg-amber-50 text-amber-700 hover:bg-amber-100 px-2.5 py-1.5 text-xs font-semibold cursor-pointer">
                                    Reset Password
                                </button>
                                <button type="button" wire:click="edit({{ $teacher->id }})" data-testid="btn-edit-teacher-{{ $teacher->id }}"
                                        class="rounded-lg bg-blue-50 text-[#1976D2] hover:bg-blue-100 px-2.5 py-1.5 text-xs font-semibold cursor-pointer">
                                    Edit
                                </button>
                                <button type="button" wire:click="confirmDelete({{ $teacher->id }})" data-testid="btn-delete-teacher-{{ $teacher->id }}"
                                        class="rounded-lg bg-red-50 text-red-600 hover:bg-red-100 px-2.5 py-1.5 text-xs font-semibold cursor-pointer">
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-slate-400">Belum ada data guru.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-5 py-3 border-t border-slate-100">{{ $teachers->links() }}</div>
    </div>

    {{-- Modal Reset Password --}}
    @if ($resetPasswordTeacherId)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" data-testid="modal-reset-password">
            <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl">
                <h3 class="text-base font-bold text-slate-800">Reset Password Guru</h3>
                <p class="text-xs text-slate-500 mt-1">Atur password baru untuk <strong>{{ $resetPasswordTeacherName }}</strong>.</p>
                <form wire:submit="submitResetPassword" class="mt-4 space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Password Baru (min. 6 karakter) *</label>
                        <input type="password" wire:model="newPassword" data-testid="input-reset-new-password"
                               class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm focus:border-[#1976D2] outline-none">
                        @error('newPassword') <p class="text-xs text-red-600 mt-1" data-testid="error-reset-new-password">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Konfirmasi Password Baru *</label>
                        <input type="password" wire:model="newPasswordConfirmation" data-testid="input-reset-confirm-password"
                               class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm focus:border-[#1976D2] outline-none">
                        @error('newPasswordConfirmation') <p class="text-xs text-red-600 mt-1" data-testid="error-reset-confirm-password">{{ $message }}</p> @enderror
                    </div>
                    <div class="pt-3 flex justify-end gap-2">
                        <button type="button" wire:click="closeResetPassword" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 cursor-pointer">Batal</button>
                        <button type="submit" data-testid="btn-submit-reset-password" class="rounded-xl bg-[#1976D2] hover:bg-[#0D47A1] text-white px-4 py-2 text-sm font-semibold cursor-pointer">Simpan Password Baru</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal Konfirmasi Hapus --}}
    @if ($confirmingDeleteId)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl">
                <h3 class="text-base font-bold text-slate-800">Hapus Data Guru?</h3>
                <p class="text-sm text-slate-600 mt-2">Yakin menghapus akun guru <strong>{{ $confirmingDeleteName }}</strong>?</p>
                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" wire:click="cancelDelete" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 cursor-pointer">Batal</button>
                    <button type="button" wire:click="delete" data-testid="btn-confirm-delete-teacher" class="rounded-xl bg-red-600 hover:bg-red-700 text-white px-4 py-2 text-sm font-semibold cursor-pointer">Ya, Hapus</button>
                </div>
            </div>
        </div>
    @endif
</div>
