<?php

namespace App\Livewire\SuperAdmin;

use App\Models\School;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.panel')]
class SchoolsIndex extends Component
{
    use WithPagination;

    public bool $showForm = false;
    public ?int $editingId = null;
    public string $search = '';

    public string $npsn = '';
    public string $name = '';
    public string $address = '';
    public bool $is_active = true;

    // Akun Admin Sekolah default (saat tambah sekolah baru)
    public string $admin_name = '';
    public string $admin_email = '';
    public string $admin_password = '';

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
        $this->npsn = '';
        $this->name = '';
        $this->address = '';
        $this->is_active = true;
        $this->admin_name = '';
        $this->admin_email = '';
        $this->admin_password = '';
        $this->showForm = false;
    }

    public function save(): void
    {
        $rules = [
            'npsn' => [
                'required',
                'string',
                'max:30',
                Rule::unique('schools', 'npsn')->ignore($this->editingId),
            ],
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'is_active' => ['boolean'],
        ];

        $messages = [
            'npsn.required' => 'NPSN wajib diisi.',
            'npsn.unique' => 'NPSN sudah terdaftar di sistem.',
            'name.required' => 'Nama sekolah wajib diisi.',
            'admin_name.required' => 'Nama Admin Sekolah wajib diisi.',
            'admin_email.required' => 'Email Admin Sekolah wajib diisi.',
            'admin_email.email' => 'Format email Admin Sekolah tidak valid.',
            'admin_email.unique' => 'Email Admin Sekolah sudah digunakan.',
            'admin_password.required' => 'Password Admin Sekolah wajib diisi.',
            'admin_password.min' => 'Password Admin Sekolah minimal 6 karakter.',
        ];

        if (! $this->editingId) {
            $rules['admin_name'] = ['required', 'string', 'max:255'];
            $rules['admin_email'] = ['required', 'email', 'max:255', Rule::unique('users', 'email')];
            $rules['admin_password'] = ['required', 'string', 'min:6'];
        }

        $this->validate($rules, $messages);

        DB::transaction(function (): void {
            if ($this->editingId) {
                $school = School::query()->findOrFail($this->editingId);
                $school->update([
                    'npsn' => trim($this->npsn),
                    'name' => trim($this->name),
                    'address' => trim($this->address) ?: null,
                    'is_active' => $this->is_active,
                ]);
                session()->flash('success', 'Data sekolah berhasil diperbarui.');
            } else {
                $school = School::query()->create([
                    'npsn' => trim($this->npsn),
                    'name' => trim($this->name),
                    'address' => trim($this->address) ?: null,
                    'is_active' => $this->is_active,
                ]);

                User::query()->create([
                    'school_id' => $school->id,
                    'name' => trim($this->admin_name),
                    'email' => strtolower(trim($this->admin_email)),
                    'password' => Hash::make($this->admin_password),
                    'role' => 'school_admin',
                    'is_active' => true,
                ]);

                session()->flash('success', 'Sekolah baru dan akun Admin Sekolah default berhasil ditambahkan.');
            }
        });

        $this->resetForm();
    }

    public function edit(int $id): void
    {
        $school = School::query()->findOrFail($id);

        $this->resetValidation();
        $this->editingId = $school->id;
        $this->npsn = $school->npsn;
        $this->name = $school->name;
        $this->address = $school->address ?? '';
        $this->is_active = (bool) $school->is_active;
        $this->showForm = true;
    }

    public function toggleActive(int $id): void
    {
        $school = School::query()->findOrFail($id);
        $school->update(['is_active' => ! $school->is_active]);

        session()->flash(
            'success',
            $school->is_active
                ? "Sekolah {$school->name} berhasil diaktifkan."
                : "Sekolah {$school->name} berhasil dinonaktifkan."
        );
    }

    public function confirmDelete(int $id): void
    {
        $school = School::query()->findOrFail($id);
        $this->confirmingDeleteId = $school->id;
        $this->confirmingDeleteName = $school->name;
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

        $school = School::query()->findOrFail($this->confirmingDeleteId);
        $school->delete();

        $this->cancelDelete();
        session()->flash('success', 'Data sekolah berhasil dihapus (Soft Delete).');
    }

    public function render()
    {
        $schools = School::query()
            ->withCount([
                'users as admin_count' => fn ($q) => $q->where('role', 'school_admin'),
                'users as teacher_count' => fn ($q) => $q->where('role', 'teacher'),
                'students as student_count',
            ])
            ->when($this->search !== '', function ($query): void {
                $term = '%' . trim($this->search) . '%';
                $query->where(function ($sub) use ($term): void {
                    $sub->where('npsn', 'like', $term)
                        ->orWhere('name', 'like', $term)
                        ->orWhere('address', 'like', $term);
                });
            })
            ->latest()
            ->paginate(10);

        return view('livewire.super-admin.schools-index', [
            'schools' => $schools,
        ])->layoutData([
            'title' => 'Data Sekolah',
            'breadcrumb' => 'Data Sekolah',
        ]);
    }
}
