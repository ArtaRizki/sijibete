<div>
    @if ($open)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" data-testid="modal-change-password">
            <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="text-base font-bold text-slate-800">Ganti Password Akun</h3>
                        <p class="text-xs text-slate-500 mt-0.5">{{ auth()->user()?->name }} ({{ auth()->user()?->email }})</p>
                    </div>
                    <button type="button" wire:click="closeModal" class="text-slate-400 hover:text-slate-600 text-sm font-bold cursor-pointer">&times;</button>
                </div>

                @if ($savedSuccess)
                    <div class="mt-4 rounded-xl bg-emerald-50 border border-emerald-200 p-3.5 text-xs text-emerald-800 font-medium" data-testid="flash-change-password-success">
                        Password akun Anda berhasil diperbarui. Gunakan password baru pada login berikutnya.
                    </div>
                    <div class="mt-5 flex justify-end">
                        <button type="button" wire:click="closeModal" class="rounded-xl bg-[#1976D2] hover:bg-[#0D47A1] text-white px-4 py-2 text-sm font-semibold cursor-pointer">Selesai</button>
                    </div>
                @else
                    <form wire:submit="updatePassword" class="mt-4 space-y-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Password Saat Ini *</label>
                            <input type="password" wire:model="current_password" data-testid="input-current-password"
                                   class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm focus:border-[#1976D2] outline-none">
                            @error('current_password') <p class="text-xs text-red-600 mt-1" data-testid="error-current-password">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Password Baru (min. 6 karakter) *</label>
                            <input type="password" wire:model="new_password" data-testid="input-new-password"
                                   class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm focus:border-[#1976D2] outline-none">
                            @error('new_password') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Konfirmasi Password Baru *</label>
                            <input type="password" wire:model="new_password_confirmation" data-testid="input-new-password-confirmation"
                                   class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm focus:border-[#1976D2] outline-none">
                            @error('new_password_confirmation') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div class="pt-3 flex justify-end gap-2">
                            <button type="button" wire:click="closeModal" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 cursor-pointer">Batal</button>
                            <button type="submit" data-testid="btn-submit-change-password" class="rounded-xl bg-[#1976D2] hover:bg-[#0D47A1] text-white px-4 py-2 text-sm font-semibold cursor-pointer">Simpan Password</button>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    @endif
</div>
