<div class="space-y-6">
    <div class="cbt-hero-gradient rounded-2xl p-6 text-white shadow-md flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold">Jadwal Ujian Saya (Pengawas)</h1>
            <p class="text-sm text-blue-100 mt-1">Tambah jadwal multi-mapel per hari beserta jamnya, kelola token 6 karakter, dan pantau peserta secara real-time.</p>
        </div>
        <button type="button" wire:click="toggleForm"
                class="shrink-0 rounded-xl bg-white text-[#0F295C] hover:bg-blue-50 font-bold text-sm px-4 py-2.5 shadow-sm transition cursor-pointer">
            {{ $showForm ? 'Tutup Form' : '+ Tambah Jadwal Mapel' }}
        </button>
    </div>

    @if ($showForm)
        <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-100">
            <h2 class="text-base font-bold text-[#0F295C] mb-4">{{ $editingId ? 'Edit Jadwal & Jam Ujian' : 'Tambah Jadwal Ujian Mapel Baru' }}</h2>
            <form wire:submit="saveSchedule" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Periode / Jenis Ujian *</label>
                        <select wire:model="exam_period_id" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                            <option value="">-- Pilih Periode --</option>
                            @foreach ($periods as $p)
                                <option value="{{ $p->id }}">{{ $p->name }}</option>
                            @endforeach
                        </select>
                        @error('exam_period_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Mata Pelajaran *</label>
                        <select wire:model.live="subject_id" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                            <option value="">-- Pilih Mapel --</option>
                            @foreach ($subjects as $sub)
                                <option value="{{ $sub->id }}">{{ $sub->name }}</option>
                            @endforeach
                        </select>
                        @error('subject_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kelas *</label>
                        <select wire:model="class_id" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                            <option value="">-- Pilih Kelas --</option>
                            @foreach ($classes as $cls)
                                <option value="{{ $cls->id }}">Kelas {{ $cls->full_name }} ({{ $cls->enrollments_count }} murid)</option>
                            @endforeach
                        </select>
                        @error('class_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Paket / Bank Soal *</label>
                        <select wire:model="question_bank_id" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                            <option value="">-- Pilih Bank Soal --</option>
                            @foreach ($questionBanks as $qb)
                                <option value="{{ $qb->id }}">{{ $qb->title }} ({{ $qb->questions_count }} soal)</option>
                            @endforeach
                        </select>
                        @error('question_bank_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-6 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Ujian *</label>
                        <input type="date" wire:model="exam_date" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                        @error('exam_date') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Jam Mulai *</label>
                        <input type="time" wire:model="start_time" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                        @error('start_time') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Jam Selesai *</label>
                        <input type="time" wire:model="end_time" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                        @error('end_time') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Durasi (Menit) *</label>
                        <input type="number" min="1" max="300" wire:model="duration_minutes" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                        @error('duration_minutes') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">KKM *</label>
                        <input type="number" step="0.5" min="0" max="100" wire:model="passing_grade" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                        @error('passing_grade') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Status *</label>
                        <select wire:model="status" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                            <option value="active">Active</option>
                            <option value="draft">Draft</option>
                            <option value="finished">Finished</option>
                        </select>
                        @error('status') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" wire:click="resetForm" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 cursor-pointer">Batal</button>
                    <button type="submit" class="rounded-xl bg-[#1976D2] hover:bg-[#0D47A1] text-white px-5 py-2 text-sm font-semibold cursor-pointer">
                        {{ $editingId ? 'Simpan Perubahan' : 'Simpan Jadwal' }}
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

    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500 font-semibold">
                    <tr>
                        <th class="px-4 py-3.5">Periode</th>
                        <th class="px-4 py-3.5">Tanggal &amp; Waktu</th>
                        <th class="px-4 py-3.5">Durasi</th>
                        <th class="px-4 py-3.5">Status</th>
                        <th class="px-4 py-3.5">Mapel &amp; Kelas</th>
                        <th class="px-4 py-3.5">Token</th>
                        <th class="px-4 py-3.5">Keterangan</th>
                        <th class="px-4 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($schedules as $schedule)
                        <tr class="hover:bg-slate-50/60" data-testid="proctor-schedule-row-{{ $schedule->id }}">
                            <td class="px-4 py-3.5 text-xs font-semibold text-slate-700">{{ $schedule->examPeriod?->name }}</td>
                            <td class="px-4 py-3.5 text-xs">
                                <p class="font-bold text-slate-800">{{ $schedule->exam_date->format('d M Y') }}</p>
                                <p class="text-slate-500">{{ substr($schedule->start_time, 0, 5) }} - {{ substr($schedule->end_time, 0, 5) }}</p>
                            </td>
                            <td class="px-4 py-3.5 text-xs font-semibold">{{ $schedule->duration_minutes }} mnt</td>
                            <td class="px-4 py-3.5">
                                @php
                                    $winStart = \Carbon\Carbon::parse($schedule->exam_date->toDateString() . ' ' . $schedule->start_time);
                                    $winEnd = \Carbon\Carbon::parse($schedule->exam_date->toDateString() . ' ' . $schedule->end_time);
                                    $isWindowClosed = now()->gt($winEnd);
                                    $isWindowNotStarted = now()->lt($winStart);
                                @endphp
                                <div class="flex flex-col items-start gap-1">
                                    <span class="inline-flex rounded-full {{ $schedule->status === 'active' ? 'bg-emerald-100 text-emerald-700' : ($schedule->status === 'finished' ? 'bg-slate-200 text-slate-600' : 'bg-amber-100 text-amber-700') }} px-2.5 py-0.5 text-xs font-semibold capitalize">
                                        {{ $schedule->status }}
                                    </span>
                                    @if ($schedule->status === 'active' && $isWindowClosed)
                                        <span class="inline-flex rounded-full bg-red-50 text-red-700 border border-red-200 px-2 py-0.5 text-[10px] font-bold">
                                            Jam Berakhir (Butuh Akses Khusus)
                                        </span>
                                    @elseif ($schedule->status === 'active' && $isWindowNotStarted)
                                        <span class="inline-flex rounded-full bg-amber-50 text-amber-700 border border-amber-200 px-2 py-0.5 text-[10px] font-bold">
                                            Menunggu Jam Mulai
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3.5">
                                <p class="font-bold text-[#0F295C]">{{ $schedule->subject?->name }}</p>
                                <p class="text-xs text-slate-500">Kelas {{ $schedule->schoolClass?->full_name }}</p>
                            </td>
                            <td class="px-4 py-3.5">
                                @if ($schedule->token)
                                    @php $tokenExpired = $schedule->isTokenExpired(); @endphp
                                    <div class="flex flex-col items-start gap-1">
                                        <span class="inline-flex rounded-lg {{ $tokenExpired ? 'bg-red-100 text-red-700 line-through' : 'bg-[#0F295C] text-white' }} font-mono text-sm font-bold tracking-widest px-3 py-1" data-testid="proctor-token-{{ $schedule->id }}">
                                            {{ $schedule->token }}
                                        </span>
                                        @if ($tokenExpired)
                                            <span class="inline-flex items-center gap-1 rounded-full bg-red-50 border border-red-200 text-red-700 px-2 py-0.5 text-[10px] font-bold">
                                                Kadaluarsa{{ $schedule->token_expires_at ? ' (' . $schedule->token_expires_at->format('d/m H:i') . ')' : '' }}
                                            </span>
                                        @elseif ($schedule->token_expires_at)
                                            <span class="text-[11px] font-medium text-emerald-700">
                                                Aktif s/d {{ $schedule->token_expires_at->format('d/m H:i') }}
                                            </span>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-xs text-slate-400">Belum ada</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-xs text-slate-500">
                                {{ $schedule->attempts_count }} peserta masuk
                            </td>
                            <td class="px-4 py-3.5 text-right space-x-1 whitespace-nowrap">
                                <button type="button" wire:click="editSchedule({{ $schedule->id }})"
                                        class="rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200 px-2.5 py-1.5 text-xs font-semibold cursor-pointer">
                                    Edit Jam
                                </button>
                                <button type="button" wire:click="generateToken({{ $schedule->id }})" data-testid="btn-generate-token-{{ $schedule->id }}"
                                        class="rounded-lg {{ ($schedule->token && $schedule->isTokenExpired()) ? 'bg-amber-500 hover:bg-amber-600' : 'bg-emerald-600 hover:bg-emerald-700' }} text-white px-2.5 py-1.5 text-xs font-semibold cursor-pointer">
                                    {{ ($schedule->token && $schedule->isTokenExpired()) ? 'Generate Ulang' : 'Generate Token' }}
                                </button>
                                <a href="{{ route('guru.exam-schedules.detail', $schedule->id) }}" data-testid="btn-detail-ujian-{{ $schedule->id }}"
                                   class="inline-flex rounded-lg bg-[#1976D2] hover:bg-[#0D47A1] text-white px-2.5 py-1.5 text-xs font-semibold">
                                    Detail Ujian
                                </a>
                                <a href="{{ route('guru.essay-grading', $schedule->id) }}" data-testid="btn-koreksi-essay-{{ $schedule->id }}"
                                   class="inline-flex rounded-lg bg-amber-100 text-amber-800 hover:bg-amber-200 px-2.5 py-1.5 text-xs font-semibold">
                                    Koreksi Essay
                                </a>
                                <button type="button" wire:click="confirmDelete({{ $schedule->id }})" data-testid="btn-delete-schedule-{{ $schedule->id }}"
                                        class="rounded-lg bg-red-50 text-red-600 hover:bg-red-100 px-2.5 py-1.5 text-xs font-semibold cursor-pointer">
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-10 text-center text-slate-400">Belum ada jadwal mengawas yang ditugaskan kepada Anda.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($confirmingDeleteId)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" data-testid="modal-delete-proctor-schedule">
            <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl">
                <h3 class="text-base font-bold text-slate-800">Hapus Jadwal Ujian?</h3>
                <p class="text-sm text-slate-600 mt-2">Yakin menghapus jadwal <strong>{{ $confirmingDeleteName }}</strong>?</p>
                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" wire:click="cancelDelete" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 cursor-pointer">Batal</button>
                    <button type="button" wire:click="deleteSchedule" data-testid="btn-confirm-delete-schedule" class="rounded-xl bg-red-600 hover:bg-red-700 text-white px-4 py-2 text-sm font-semibold cursor-pointer">Ya, Hapus</button>
                </div>
            </div>
        </div>
    @endif
</div>
