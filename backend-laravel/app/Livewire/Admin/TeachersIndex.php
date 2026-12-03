<?php

namespace App\Livewire\Admin;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.panel')]
class TeachersIndex extends Component
{
    use WithPagination;

    public bool $showForm = false;
    public ?int $editingId = null;
    public string $search = '';

    public string $name = '';
    public string $phone = '';
    public string $email = '';
    public string $password = '';

    // Modal Reset Password
    public ?int $resetPasswordTeacherId = null;
    public string $resetPasswordTeacherName = '';
    public string $newPassword = '';
    public string $newPasswordConfirmation = '';

    // Modal Konfirmasi Hapus
    public ?int $confirmingDeleteId = null;
    public string $confirmingDeleteName = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function toggleForm(): void
    {
        if ($this->showForm) {
            $this->resetForm();
        } else {
            $this->resetForm();
            $this->showForm = true;
        }
    }

    public function resetForm(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->name = '';
        $this->phone = '';
        $this->email = '';
        $this->password = '';
        $this->showForm = false;
    }

    protected function scopedTeacherQuery()
    {
        return User::query()
            ->where('school_id', auth()->user()->school_id)
            ->where('role', 'teacher');
    }

    public function save(): void
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($this->editingId),
            ],
            'password' => $this->editingId ? ['nullable', 'string', 'min:6'] : ['required', 'string', 'min:6'],
        ];

        $messages = [
            'name.required' => 'Nama guru wajib diisi.',
            'email.required' => 'Email guru wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar di sistem.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 6 karakter.',
        ];

        $this->validate($rules, $messages);

        if ($this->editingId) {
            $teacher = $this->scopedTeacherQuery()->findOrFail($this->editingId);
            $data = [
                'name' => trim($this->name),
                'phone' => trim($this->phone) ?: null,
                'email' => strtolower(trim($this->email)),
            ];
            if ($this->password !== '') {
                $data['password'] = Hash::make($this->password);
            }
            $teacher->update($data);
            session()->flash('success', 'Data guru berhasil diperbarui.');
        } else {
            User::query()->create([
                'school_id' => auth()->user()->school_id,
                'name' => trim($this->name),
                'phone' => trim($this->phone) ?: null,
                'email' => strtolower(trim($this->email)),
                'password' => Hash::make($this->password),
                'role' => 'teacher',
                'is_active' => true,
            ]);
            session()->flash('success', 'Data guru baru berhasil ditambahkan.');
        }

        $this->resetForm();
    }

    public function edit(int $id): void
    {
        $teacher = $this->scopedTeacherQuery()->findOrFail($id);
        $this->resetValidation();
        $this->editingId = $teacher->id;
        $this->name = $teacher->name;
        $this->phone = $teacher->phone ?? '';
        $this->email = $teacher->email;
        $this->password = '';
        $this->showForm = true;
    }

    public function openResetPassword(int $id): void
    {
        $teacher = $this->scopedTeacherQuery()->findOrFail($id);
        $this->resetValidation();
        $this->resetPasswordTeacherId = $teacher->id;
        $this->resetPasswordTeacherName = $teacher->name;
        $this->newPassword = '';
        $this->newPasswordConfirmation = '';
    }

    public function closeResetPassword(): void
    {
        $this->resetPasswordTeacherId = null;
        $this->resetPasswordTeacherName = '';
        $this->newPassword = '';
        $this->newPasswordConfirmation = '';
        $this->resetValidation();
    }

    public function submitResetPassword(): void
    {
        $this->validate([
            'newPassword' => ['required', 'string', 'min:6'],
            'newPasswordConfirmation' => ['required', 'same:newPassword'],
        ], [
            'newPassword.required' => 'Password baru wajib diisi.',
            'newPassword.min' => 'Password baru minimal 6 karakter.',
            'newPasswordConfirmation.required' => 'Konfirmasi password wajib diisi.',
            'newPasswordConfirmation.same' => 'Konfirmasi password tidak cocok.',
        ]);

        $teacher = $this->scopedTeacherQuery()->findOrFail($this->resetPasswordTeacherId);
        $teacher->update([
            'password' => Hash::make($this->newPassword),
        ]);

        $name = $teacher->name;
        $this->closeResetPassword();
        session()->flash('success', "Password guru {$name} berhasil direset.");
    }

    public function confirmDelete(int $id): void
    {
        $teacher = $this->scopedTeacherQuery()->findOrFail($id);
        $this->confirmingDeleteId = $teacher->id;
        $this->confirmingDeleteName = $teacher->name;
    }

    public function cancelDelete(): void
    {
        $this->confirmingDeleteId = null;
        $this->confirmingDeleteName = '';
    }

    public function delete(): void
    {
        if (! $this->confirmingDeleteId) {
            return;
        }

        $teacher = $this->scopedTeacherQuery()->findOrFail($this->confirmingDeleteId);
        $teacher->delete();

        $this->cancelDelete();
        session()->flash('success', 'Data guru berhasil dihapus (Soft Delete).');
    }

    public function render()
    {
        $teachers = $this->scopedTeacherQuery()
            ->when($this->search !== '', function ($q): void {
                $term = '%' . trim($this->search) . '%';
                $q->where(function ($sub) use ($term): void {
                    $sub->where('name', 'like', $term)
                        ->orWhere('email', 'like', $term)
                        ->orWhere('phone', 'like', $term);
                });
            })
            ->orderBy('name')
            ->paginate(10);

        return view('livewire.admin.teachers-index', [
            'teachers' => $teachers,
        ])->layoutData([
            'title' => 'Data Guru',
            'breadcrumb' => 'Data Guru',
        ]);
    }
}
