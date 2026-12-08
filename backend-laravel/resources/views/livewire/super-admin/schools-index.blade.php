<div class="space-y-6">
    {{-- Hero Banner --}}
    <div class="cbt-hero-gradient rounded-2xl p-6 text-white shadow-md flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold">Data Sekolah (Multi-Tenant NPSN)</h1>
            <p class="text-sm text-blue-100 mt-1">Kelola daftar sekolah terdaftar beserta akun Admin Sekolah default.</p>
        </div>
        <button
            type="button"
            wire:click="toggleForm"
            data-testid="btn-toggle-school-form"
            class="inline-flex items-center justify-center gap-2 rounded-xl bg-white text-[#0D47A1] hover:bg-blue-50 font-semibold text-sm px-4 py-2.5 shadow-sm transition cursor-pointer shrink-0"
        >
            {{ $showForm ? '+ Tutup Form' : '+ Tambah Sekolah' }}
        </button>
    </div>

    @if (session()->has('success'))
        <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-700 font-medium" role="alert" data-testid="flash-success">
            {{ session('success') }}
        </div>
    @endif

    {{-- Form Collapsible --}}
    @if ($showForm)
        <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-100" data-testid="school-form-card">
            <h2 class="text-base font-bold text-slate-800 mb-4">
                {{ $editingId ? 'Edit Data Sekolah' : 'Tambah Sekolah & Akun Admin Sekolah Default' }}
            </h2>

            <form wire:submit="save" class="space-y-5">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">NPSN *</label>
                        <input type="text" wire:model="npsn" data-testid="input-school-npsn" placeholder="Contoh: 20261234"
                               class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#1976D2] focus:ring-2 focus:ring-[#1976D2]/20 outline-none">
                        @error('npsn') <p class="text-xs text-red-600 mt-1" data-testid="error-npsn">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Sekolah *</label>
                        <input type="text" wire:model="name" data-testid="input-school-name" placeholder="Contoh: SMPN 1 Harapan Bangsa"
                               class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#1976D2] focus:ring-2 focus:ring-[#1976D2]/20 outline-none">
                        @error('name') <p class="text-xs text-red-600 mt-1" data-testid="error-name">{{ $message }}</p> @enderror
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Alamat</label>
                        <textarea wire:model="address" rows="2" data-testid="input-school-address" placeholder="Alamat lengkap sekolah"
                                  class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#1976D2] focus:ring-2 focus:ring-[#1976D2]/20 outline-none"></textarea>
                        @error('address') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                @if (! $editingId)
                    <div class="pt-4 border-t border-slate-100">
                        <h3 class="text-sm font-bold text-[#0F295C] mb-3">Akun Admin Sekolah Default</h3>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Admin *</label>
                                <input type="text" wire:model="admin_name" data-testid="input-admin-name" placeholder="Admin SMPN 1"
                                       class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#1976D2] focus:ring-2 focus:ring-[#1976D2]/20 outline-none">
                                @error('admin_name') <p class="text-xs text-red-600 mt-1" data-testid="error-admin-name">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Email Admin *</label>
                                <input type="email" wire:model="admin_email" data-testid="input-admin-email" placeholder="admin.smp1@cbt.local"
                                       class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#1976D2] focus:ring-2 focus:ring-[#1976D2]/20 outline-none">
                                @error('admin_email') <p class="text-xs text-red-600 mt-1" data-testid="error-admin-email">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Password Admin (min. 6 karakter) *</label>
                                <input type="password" wire:model="admin_password" data-testid="input-admin-password" placeholder="Minimal 6 karakter"
                                       class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#1976D2] focus:ring-2 focus:ring-[#1976D2]/20 outline-none">
                                @error('admin_password') <p class="text-xs text-red-600 mt-1" data-testid="error-admin-password">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </div>
                @endif

                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button" wire:click="resetForm"
                            class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" data-testid="btn-save-school"
                            class="rounded-xl bg-[#1976D2] hover:bg-[#0D47A1] text-white px-5 py-2 text-sm font-semibold shadow-sm transition cursor-pointer">
                        {{ $editingId ? 'Simpan Perubahan' : 'Simpan Sekolah' }}
                    </button>
                </div>
            </form>
        </div>
    @endif

    {{-- Kartu Daftar Tabel --}}
    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <h2 class="text-base font-bold text-slate-800">Daftar Sekolah Terdaftar</h2>
            <input
                type="text"
                wire:model.live.debounce.300ms="search"
                data-testid="input-search-school"
                placeholder="Cari NPSN, nama, atau alamat..."
                class="w-full sm:w-72 rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2 text-sm focus:bg-white focus:border-[#1976D2] outline-none"
            >
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500 font-semibold">
                    <tr>
                        <th class="px-5 py-3.5">NPSN</th>
                        <th class="px-5 py-3.5">Nama Sekolah</th>
                        <th class="px-5 py-3.5">Ringkasan Akun</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($schools as $school)
                        <tr class="hover:bg-slate-50/60" data-testid="school-row-{{ $school->npsn }}">
                            <td class="px-5 py-3.5 font-mono text-xs font-bold text-[#0F295C]">{{ $school->npsn }}</td>
                            <td class="px-5 py-3.5">
                                <p class="font-semibold text-slate-800">{{ $school->name }}</p>
                                <p class="text-xs text-slate-500">{{ $school->address ?: '-' }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-xs text-slate-600">
                                Admin: <strong>{{ $school->admin_count }}</strong> &bull;
                                Guru: <strong>{{ $school->teacher_count }}</strong> &bull;
                                Murid: <strong>{{ $school->student_count }}</strong>
                            </td>
                            <td class="px-5 py-3.5">
                                @if ($school->is_active)
                                    <span class="inline-flex rounded-full bg-emerald-100 text-emerald-700 px-2.5 py-0.5 text-xs font-semibold">Aktif</span>
                                @else
                                    <span class="inline-flex rounded-full bg-slate-200 text-slate-600 px-2.5 py-0.5 text-xs font-semibold">Nonaktif</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right space-x-1.5 whitespace-nowrap">
                                <button type="button" wire:click="edit({{ $school->id }})" data-testid="btn-edit-school-{{ $school->npsn }}"
                                        class="rounded-lg bg-blue-50 text-[#1976D2] hover:bg-blue-100 px-2.5 py-1.5 text-xs font-semibold cursor-pointer">
                                    Edit
                                </button>
                                <button type="button" wire:click="openResetPassword({{ $school->id }})" data-testid="btn-reset-admin-password-{{ $school->npsn }}"
                                        class="rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200 px-2.5 py-1.5 text-xs font-semibold cursor-pointer">
                                    Reset Password
                                </button>
                                <button type="button" wire:click="toggleActive({{ $school->id }})" data-testid="btn-toggle-active-school-{{ $school->npsn }}"
                                        class="rounded-lg {{ $school->is_active ? 'bg-amber-50 text-amber-700 hover:bg-amber-100' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }} px-2.5 py-1.5 text-xs font-semibold cursor-pointer">
                                    {{ $school->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                                <button type="button" wire:click="confirmDelete({{ $school->id }})" data-testid="btn-delete-school-{{ $school->npsn }}"
                                        class="rounded-lg bg-red-50 text-red-600 hover:bg-red-100 px-2.5 py-1.5 text-xs font-semibold cursor-pointer">
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-slate-400">Belum ada data sekolah yang sesuai.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-5 py-3 border-t border-slate-100">
            {{ $schools->links() }}
        </div>
    </div>

    {{-- Modal Reset Password Admin Sekolah --}}
    @if ($resetPasswordSchoolId)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" data-testid="modal-reset-admin-password">
            <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl">
                <h3 class="text-base font-bold text-slate-800">Reset Password Admin Sekolah</h3>
                <p class="text-xs text-slate-500 mt-1">Sekolah: <strong>{{ $resetPasswordSchoolName }}</strong></p>

                @if (empty($schoolAdminOptions))
                    <div class="mt-4 rounded-xl bg-amber-50 border border-amber-200 p-3 text-xs text-amber-800">
                        Belum ada akun Admin Sekolah aktif pada sekolah ini.
                    </div>
                    <div class="mt-5 flex justify-end">
                        <button type="button" wire:click="closeResetPassword" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 cursor-pointer">Tutup</button>
                    </div>
                @else
                    <form wire:submit="submitResetPassword" class="mt-4 space-y-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Akun Admin Sekolah *</label>
                            <select wire:model="selectedAdminUserId" data-testid="select-reset-admin-user"
                                    class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                                @foreach ($schoolAdminOptions as $adm)
                                    <option value="{{ $adm['id'] }}">{{ $adm['name'] }} ({{ $adm['email'] }})</option>
                                @endforeach
                            </select>
                            @error('selectedAdminUserId') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Password Baru (min. 6 karakter) *</label>
                            <input type="password" wire:model="newAdminPassword" data-testid="input-reset-admin-password"
                                   class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                            @error('newAdminPassword') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Konfirmasi Password Baru *</label>
                            <input type="password" wire:model="newAdminPasswordConfirmation" data-testid="input-reset-admin-confirm-password"
                                   class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                            @error('newAdminPasswordConfirmation') <p class="text-xs text-red-600 mt-1" data-testid="error-reset-admin-confirm-password">{{ $message }}</p> @enderror
                        </div>
                        <div class="pt-3 flex justify-end gap-2">
                            <button type="button" wire:click="closeResetPassword" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 cursor-pointer">Batal</button>
                            <button type="submit" data-testid="btn-submit-reset-admin-password" class="rounded-xl bg-[#1976D2] hover:bg-[#0D47A1] text-white px-4 py-2 text-sm font-semibold cursor-pointer">Simpan Password Baru</button>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    @endif

    {{-- Modal Konfirmasi Hapus --}}
    @if ($confirmingDeleteId)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl">
                <h3 class="text-base font-bold text-slate-800">Konfirmasi Hapus Sekolah</h3>
                <p class="text-sm text-slate-600 mt-2">
                    Apakah Anda yakin ingin menghapus sekolah <strong>{{ $confirmingDeleteName }}</strong>? Data akan diarsipkan secara aman (<em>Soft Delete</em>).
                </p>
                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" wire:click="cancelDelete" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 cursor-pointer">Batal</button>
                    <button type="button" wire:click="delete" data-testid="btn-confirm-delete-school" class="rounded-xl bg-red-600 hover:bg-red-700 text-white px-4 py-2 text-sm font-semibold cursor-pointer">Ya, Hapus</button>
                </div>
            </div>
        </div>
    @endif
</div>
