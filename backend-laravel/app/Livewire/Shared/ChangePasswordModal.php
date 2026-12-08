<?php

namespace App\Livewire\Shared;

use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\On;
use Livewire\Component;

class ChangePasswordModal extends Component
{
    public bool $open = false;
    public string $current_password = '';
    public string $new_password = '';
    public string $new_password_confirmation = '';
    public bool $savedSuccess = false;

    #[On('open-change-password')]
    public function openModal(): void
    {
        $this->resetValidation();
        $this->current_password = '';
        $this->new_password = '';
        $this->new_password_confirmation = '';
        $this->savedSuccess = false;
        $this->open = true;
    }

    public function closeModal(): void
    {
        $this->resetValidation();
        $this->current_password = '';
        $this->new_password = '';
        $this->new_password_confirmation = '';
        $this->savedSuccess = false;
        $this->open = false;
    }

    public function updatePassword(): void
    {
        $user = auth()->user();
        if (! $user) {
            return;
        }

        $this->validate([
            'current_password' => ['required', 'string'],
            'new_password' => ['required', 'string', 'min:6'],
            'new_password_confirmation' => ['required', 'same:new_password'],
        ], [
            'current_password.required' => 'Password saat ini wajib diisi.',
            'new_password.required' => 'Password baru wajib diisi.',
            'new_password.min' => 'Password baru minimal 6 karakter.',
            'new_password_confirmation.required' => 'Konfirmasi password baru wajib diisi.',
            'new_password_confirmation.same' => 'Konfirmasi password baru tidak cocok.',
        ]);

        if (! Hash::check($this->current_password, $user->password)) {
            $this->addError('current_password', 'Password saat ini tidak sesuai.');

            return;
        }

        $user->update([
            'password' => Hash::make($this->new_password),
        ]);

        $this->resetValidation();
        $this->current_password = '';
        $this->new_password = '';
        $this->new_password_confirmation = '';
        $this->savedSuccess = true;
    }

    public function render()
    {
        return view('livewire.shared.change-password-modal');
    }
}
