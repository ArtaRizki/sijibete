<div class="space-y-6">
    <div class="cbt-hero-gradient rounded-2xl p-6 text-white shadow-md flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <span class="inline-flex rounded-full bg-white/15 px-3 py-0.5 text-xs font-semibold uppercase">{{ $period->exam_type }} &bull; {{ $period->computed_status }}</span>
            <h1 class="text-xl sm:text-2xl font-bold mt-2">Jadwal Ujian: {{ $period->name }}</h1>
            <p class="text-sm text-blue-100 mt-1">{{ $period->start_date->format('d M Y') }} &ndash; {{ $period->end_date->format('d M Y') }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.exam-schedules') }}" class="rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 px-4 py-2.5 text-sm font-semibold text-white">
                &larr; Kembali
            </a>
            <button type="button" wire:click="toggleForm" data-testid="btn-toggle-schedule-form"
                    class="rounded-xl bg-white text-[#0D47A1] hover:bg-blue-50 font-semibold text-sm px-4 py-2.5 shadow-sm cursor-pointer">
                {{ $showForm ? '+ Tutup Form' : '+ Tambah Jadwal Ujian' }}
            </button>
        </div>
    </div>

    @if (session()->has('success'))
        <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-700 font-medium" data-testid="flash-success">
            {{ session('success') }}
        </div>
    @endif

    @if ($showForm)
        <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-100" data-testid="schedule-form-card">
            <h2 class="text-base font-bold text-slate-800 mb-4">{{ $editingId ? 'Edit Jadwal Ujian' : 'Tambah Jadwal Ujian' }}</h2>
            <form wire:submit="save" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 items-start">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Mata Pelajaran *</label>
                    <select wire:model.live="subject_id" data-testid="select-sched-subject" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                        <option value="">-- Pilih Mapel --</option>
                        @foreach ($subjects as $s)
                            <option value="{{ $s->id }}">{{ $s->name }} (KKM {{ $s->default_passing_grade }})</option>
                        @endforeach
                    </select>
                    @error('subject_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kelas *</label>
                    <select wire:model="class_id" data-testid="select-sched-class" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                        <option value="">-- Pilih Kelas --</option>
                        @foreach ($classes as $c)
                            <option value="{{ $c->id }}">{{ $c->full_name }}</option>
                        @endforeach
                    </select>
                    @error('class_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Bank Soal *</label>
                    <select wire:model="question_bank_id" data-testid="select-sched-bank" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                        <option value="">-- Pilih Bank Soal --</option>
                        @foreach ($questionBanks as $b)
                            <option value="{{ $b->id }}">{{ $b->title }} ({{ $b->questions_count }} soal)</option>
                        @endforeach
                    </select>
                    @error('question_bank_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Guru Pengawas *</label>
                    <select wire:model="proctor_id" data-testid="select-sched-proctor" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                        <option value="">-- Pilih Pengawas --</option>
                        @foreach ($teachers as $t)
                            <option value="{{ $t->id }}">{{ $t->name }}</option>
                        @endforeach
                    </select>
                    @error('proctor_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Ujian (Tgl/Bln/Thn) *</label>
                    <x-date-id-input wire-model="exam_date" data-testid="input-sched-date" placeholder="10/12/2026" />
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Jam Mulai (24 Jam) *</label>
                    <x-time-24-input wire-model="start_time" data-testid="input-sched-start" placeholder="07:30" />
                    @error('start_time') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Jam Selesai (24 Jam) *</label>
                    <x-time-24-input wire-model="end_time" data-testid="input-sched-end" placeholder="17:00" />
                    @error('end_time') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Durasi (Menit) *</label>
                    <input type="number" wire:model="duration_minutes" data-testid="input-sched-duration" min="1" max="300" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">KKM *</label>
                    <input type="number" step="0.01" wire:model="passing_grade" data-testid="input-sched-kkm" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Batas Pelanggaran *</label>
                    <input type="number" wire:model="max_violations" min="1" max="10" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Status Jadwal *</label>
                    <select wire:model="status" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                        <option value="active">Aktif</option>
                        <option value="draft">Draft</option>
                        <option value="finished">Selesai</option>
                    </select>
                </div>

                <div class="space-y-2 pt-2">
                    <label class="flex items-center gap-2 text-xs font-medium text-slate-700 cursor-pointer">
                        <input type="checkbox" wire:model="randomize_questions" class="rounded border-slate-300 text-[#1976D2]">
                        <span>Acak Urutan Soal</span>
                    </label>
                    <label class="flex items-center gap-2 text-xs font-medium text-slate-700 cursor-pointer">
                        <input type="checkbox" wire:model="randomize_options" class="rounded border-slate-300 text-[#1976D2]">
                        <span>Acak Opsi &amp; Menjodohkan</span>
                    </label>
                </div>

                <div class="md:col-span-2 lg:col-span-4 flex justify-end gap-2 pt-2">
                    <button type="button" wire:click="resetForm" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 cursor-pointer">Batal</button>
                    <button type="submit" data-testid="btn-save-schedule" class="rounded-xl bg-[#1976D2] hover:bg-[#0D47A1] text-white px-5 py-2 text-sm font-semibold cursor-pointer">
                        {{ $editingId ? 'Simpan Perubahan' : 'Simpan Jadwal' }}
                    </button>
                </div>
            </form>
        </div>
    @endif

    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <h2 class="text-base font-bold text-slate-800">Daftar Jadwal Ujian</h2>
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari mapel, kelas, atau pengawas..."
                   class="w-full sm:w-72 rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2 text-sm">
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500 font-semibold">
                    <tr>
                        <th class="px-5 py-3.5">Mapel &amp; Kelas</th>
                        <th class="px-5 py-3.5">Waktu &amp; Durasi</th>
                        <th class="px-5 py-3.5">Pengawas</th>
                        <th class="px-5 py-3.5">Token</th>
                        <th class="px-5 py-3.5">Pengaturan</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($schedules as $schedule)
                        <tr class="hover:bg-slate-50/60" data-testid="schedule-row-{{ $schedule->id }}">
                            <td class="px-5 py-3.5">
                                <p class="font-bold text-slate-800">{{ $schedule->subject?->name }} — {{ $schedule->schoolClass?->full_name }}</p>
                                <p class="text-xs text-slate-500">{{ $schedule->questionBank?->title }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-xs">
                                <p class="font-semibold text-slate-700">{{ $schedule->exam_date->format('d/m/Y') }}</p>
                                <p class="text-slate-500">{{ substr($schedule->start_time, 0, 5) }} - {{ substr($schedule->end_time, 0, 5) }} WIB ({{ $schedule->duration_minutes }} mnt)</p>
                            </td>
                            <td class="px-5 py-3.5 text-xs font-medium text-slate-700">{{ $schedule->proctor?->name }}</td>
                            <td class="px-5 py-3.5">
                                @if ($schedule->token)
                                    @php $tokenExpired = $schedule->isTokenExpired(); @endphp
                                    <div class="flex flex-col items-start gap-1">
                                        <span class="inline-flex rounded-lg {{ $tokenExpired ? 'bg-red-100 text-red-700 line-through' : 'bg-[#0F295C] text-white' }} font-mono text-xs font-bold tracking-widest px-2.5 py-1" data-testid="schedule-token-{{ $schedule->id }}">
                                            {{ $schedule->token }}
                                        </span>
                                        @if ($tokenExpired)
                                            <span class="inline-flex rounded-full bg-red-50 border border-red-200 text-red-700 px-2 py-0.5 text-[10px] font-bold">
                                                Kadaluarsa
                                            </span>
                                        @elseif ($schedule->token_expires_at)
                                            <span class="text-[10px] font-medium text-emerald-700">
                                                s/d {{ $schedule->token_expires_at->format('d/m H:i') }}
                                            </span>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-xs text-slate-400">Belum digenerate</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-[11px] text-slate-600">
                                KKM {{ number_format((float) $schedule->passing_grade, 0) }} &bull;
                                {{ $schedule->randomize_questions ? 'Acak Soal' : 'Urut' }} &bull;
                                {{ $schedule->randomize_options ? 'Acak Opsi' : 'Opsi Tetap' }}
                            </td>
                            <td class="px-5 py-3.5 text-right space-x-1 whitespace-nowrap">
                                <button type="button" wire:click="generateToken({{ $schedule->id }})" class="rounded-lg bg-emerald-50 text-emerald-700 hover:bg-emerald-100 px-2.5 py-1.5 text-xs font-semibold cursor-pointer">
                                    Token
                                </button>
                                <button type="button" wire:click="edit({{ $schedule->id }})" class="rounded-lg bg-blue-50 text-[#1976D2] hover:bg-blue-100 px-2.5 py-1.5 text-xs font-semibold cursor-pointer">
                                    Edit
                                </button>
                                <button type="button" wire:click="confirmDelete({{ $schedule->id }})" class="rounded-lg bg-red-50 text-red-600 hover:bg-red-100 px-2.5 py-1.5 text-xs font-semibold cursor-pointer">
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-slate-400">Belum ada jadwal ujian pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-5 py-3 border-t border-slate-100">{{ $schedules->links() }}</div>
    </div>

    @if ($confirmingDeleteId)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl">
                <h3 class="text-base font-bold text-slate-800">Hapus Jadwal Ujian?</h3>
                <p class="text-sm text-slate-600 mt-2">Yakin menghapus jadwal <strong>{{ $confirmingDeleteName }}</strong>?</p>
                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" wire:click="cancelDelete" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 cursor-pointer">Batal</button>
                    <button type="button" wire:click="delete" class="rounded-xl bg-red-600 hover:bg-red-700 text-white px-4 py-2 text-sm font-semibold cursor-pointer">Ya, Hapus</button>
                </div>
            </div>
        </div>
    @endif
</div>
