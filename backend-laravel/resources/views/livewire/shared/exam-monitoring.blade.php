<div class="space-y-6" wire:poll.10s>
    <div class="cbt-hero-gradient rounded-2xl p-6 text-white shadow-md flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-0.5 text-xs font-semibold">
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                Live Monitoring (Auto-refresh 10 detik)
            </span>
            <h1 class="text-xl sm:text-2xl font-bold mt-2">
                Monitoring Ujian{{ $selectedSchedule ? ': ' . $selectedSchedule->subject?->name . ' (' . $selectedSchedule->schoolClass?->full_name . ')' : '' }}
            </h1>
            <p class="text-sm text-blue-100 mt-1 flex flex-wrap items-center gap-2">
                <span>Pantau progres pengerjaan, pelanggaran anti-contek, dan lakukan aksi darurat pengawas.</span>
                @if ($selectedSchedule)
                    @if ($selectedSchedule->token && ! $selectedSchedule->isTokenExpired())
                        <span class="inline-flex items-center gap-1.5 rounded-lg bg-white/15 px-2.5 py-0.5 text-xs text-white">
                            Token: <strong class="font-mono tracking-widest">{{ $selectedSchedule->token }}</strong>
                            @if ($selectedSchedule->token_expires_at)
                                <span class="text-blue-100">(s/d {{ $selectedSchedule->token_expires_at->format('d/m H:i') }})</span>
                            @endif
                        </span>
                    @elseif ($selectedSchedule->token)
                        <span class="inline-flex items-center gap-1.5 rounded-lg bg-red-500/90 px-2.5 py-0.5 text-xs font-bold text-white">
                            Token {{ $selectedSchedule->token }} Kadaluarsa
                        </span>
                    @else
                        <span class="inline-flex items-center rounded-lg bg-amber-500/80 px-2.5 py-0.5 text-xs font-semibold text-white">
                            Token Belum Dibuat
                        </span>
                    @endif
                    <button type="button" wire:click="refreshToken" data-testid="btn-monitoring-refresh-token"
                            class="inline-flex items-center rounded-lg bg-emerald-500 hover:bg-emerald-400 text-white px-2.5 py-0.5 text-xs font-bold shadow-sm cursor-pointer">
                        {{ $selectedSchedule->isTokenExpired() ? 'Generate Token Baru' : 'Refresh Token' }}
                    </button>
                @endif
            </p>
        </div>

        @if (! $lockedToSchedule && $schedules->isNotEmpty())
            <div class="min-w-64">
                <label class="block text-[11px] text-blue-100 font-semibold mb-1">Pilih Jadwal Ujian</label>
                <select wire:model.live="scheduleId" data-testid="select-monitoring-schedule"
                        class="w-full rounded-xl bg-white text-slate-800 px-3 py-2 text-sm font-semibold">
                    @foreach ($schedules as $sched)
                        <option value="{{ $sched->id }}">
                            {{ $sched->subject?->name }} - {{ $sched->schoolClass?->full_name }} ({{ $sched->exam_date->format('d/m/Y') }})
                        </option>
                    @endforeach
                </select>
            </div>
        @elseif ($selectedSchedule)
            <a href="{{ route('guru.koreksi', $selectedSchedule->id) }}"
               class="rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-900 font-bold text-sm px-4 py-2.5 shadow-sm shrink-0">
                Koreksi Essay
            </a>
        @endif
    </div>

    @if (session()->has('success'))
        <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-700 font-medium" data-testid="flash-success">
            {{ session('success') }}
        </div>
    @endif

    {{-- 4 Kartu Ringkasan --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-100">
            <p class="text-xs font-semibold text-slate-500">Total Peserta</p>
            <p class="text-2xl font-bold text-[#0F295C] mt-1">{{ $totalExpected }}</p>
        </div>
        <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-100">
            <p class="text-xs font-semibold text-slate-500">Sedang Mengerjakan</p>
            <p class="text-2xl font-bold text-[#1976D2] mt-1" data-testid="stat-in-progress">{{ $inProgressCount }}</p>
        </div>
        <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-100">
            <p class="text-xs font-semibold text-slate-500">Selesai</p>
            <p class="text-2xl font-bold text-emerald-600 mt-1" data-testid="stat-submitted">{{ $submittedCount }}</p>
        </div>
        <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-100">
            <p class="text-xs font-semibold text-slate-500">Bermasalah</p>
            <p class="text-2xl font-bold text-red-600 mt-1" data-testid="stat-problematic">{{ $problematicCount }}</p>
        </div>
    </div>

    {{-- Tabel Peserta --}}
    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <h2 class="text-base font-bold text-slate-800">Daftar Peserta Sesi Ujian</h2>
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari nama atau No. Absen peserta..."
                   class="w-full sm:w-72 rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2 text-sm">
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500 font-semibold">
                    <tr>
                        <th class="px-4 py-3.5">Peserta</th>
                        <th class="px-4 py-3.5">Mulai / Sisa Waktu</th>
                        <th class="px-4 py-3.5 text-center">Progres</th>
                        <th class="px-4 py-3.5 text-center">Pelanggaran</th>
                        <th class="px-4 py-3.5 text-center">Status &amp; Nilai</th>
                        <th class="px-4 py-3.5 text-right">Aksi Darurat Pengawas</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($attempts as $attempt)
                        @php
                            $totalQ = count((array) $attempt->question_order_json);
                            $answeredQ = $attempt->answers->filter(fn ($a) => $a->isEffectivelyAnswered())->count();
                            $remainingMins = $attempt->status === 'in_progress'
                                ? max(0, (int) now()->diffInMinutes($attempt->expires_at, false))
                                : 0;
                            $maxV = $selectedSchedule?->max_violations ?? 3;
                        @endphp
                        <tr class="hover:bg-slate-50/60" data-testid="monitoring-row-{{ $attempt->student?->nisn }}">
                            <td class="px-4 py-3.5">
                                <p class="font-bold text-slate-800">{{ $attempt->student?->name }}</p>
                                <p class="text-xs text-slate-500">No. Absen: {{ $attempt->student?->nisn }} &bull; {{ $attempt->examSchedule?->schoolClass?->full_name }}</p>
                            </td>
                            <td class="px-4 py-3.5 text-xs">
                                <p class="font-semibold text-slate-700">{{ $attempt->started_at?->format('H:i:s') }}</p>
                                <p class="text-slate-500">
                                    @if ($attempt->status === 'in_progress')
                                        Sisa ~{{ $remainingMins }} mnt (s/d {{ $attempt->expires_at?->format('H:i') }})
                                    @else
                                        Kumpul {{ $attempt->submitted_at?->format('H:i:s') }}
                                    @endif
                                </p>
                            </td>
                            <td class="px-4 py-3.5 text-center font-bold text-xs text-[#0F295C]">
                                {{ $answeredQ }} / {{ $totalQ }}
                            </td>
                            <td class="px-4 py-3.5 text-center">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-bold {{ $attempt->violation_count > 0 ? 'bg-red-100 text-red-700' : 'bg-slate-100 text-slate-600' }}"
                                      data-testid="mon-violations-{{ $attempt->student?->nisn }}">
                                    {{ $attempt->violation_count }} / {{ $maxV }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 text-center">
                                @if ($attempt->status === 'in_progress')
                                    <span class="inline-flex rounded-full bg-amber-100 text-amber-800 px-2.5 py-0.5 text-xs font-semibold">Sedang Mengerjakan</span>
                                @elseif ($attempt->status === 'submitted')
                                    <span class="inline-flex rounded-full bg-emerald-100 text-emerald-700 px-2.5 py-0.5 text-xs font-semibold">Selesai ({{ number_format((float) $attempt->total_score, 1) }})</span>
                                @else
                                    <span class="inline-flex rounded-full bg-red-100 text-red-700 px-2.5 py-0.5 text-xs font-semibold">Paksa Selesai ({{ number_format((float) $attempt->total_score, 1) }})</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-right space-x-1 whitespace-nowrap">
                                <button type="button" wire:click="resetLogin({{ $attempt->id }})" data-testid="btn-reset-login-{{ $attempt->student?->nisn }}"
                                        class="rounded-lg bg-blue-50 text-[#1976D2] hover:bg-blue-100 px-2.5 py-1.5 text-xs font-semibold cursor-pointer">
                                    Reset Login
                                </button>
                                <button type="button" wire:click="openCheatModal({{ $attempt->id }})" data-testid="btn-buka-blokir-{{ $attempt->student?->nisn }}"
                                        class="rounded-lg bg-amber-50 text-amber-700 hover:bg-amber-100 px-2.5 py-1.5 text-xs font-semibold cursor-pointer">
                                    Buka Blokir
                                </button>
                                <button type="button" wire:click="openOverrideModal({{ $attempt->id }})" data-testid="btn-tambah-waktu-{{ $attempt->student?->nisn }}"
                                        class="rounded-lg bg-indigo-50 text-indigo-700 hover:bg-indigo-100 px-2.5 py-1.5 text-xs font-semibold cursor-pointer">
                                    + Waktu
                                </button>
                                @if ($attempt->status === 'in_progress')
                                    <button type="button" wire:click="forceSubmit({{ $attempt->id }})" data-testid="btn-paksa-selesai-{{ $attempt->student?->nisn }}"
                                            class="rounded-lg bg-red-50 text-red-600 hover:bg-red-100 px-2.5 py-1.5 text-xs font-semibold cursor-pointer">
                                        Paksa Selesai
                                    </button>
                                @else
                                    <button type="button" wire:click="openDetailModal({{ $attempt->id }})" data-testid="btn-detail-jawaban-{{ $attempt->student?->nisn }}"
                                            class="rounded-lg bg-emerald-50 text-emerald-700 hover:bg-emerald-100 px-2.5 py-1.5 text-xs font-semibold cursor-pointer">
                                        Detail Jawaban
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-slate-400">Belum ada peserta yang memulai ujian pada jadwal ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Murid Belum Masuk (untuk Susulan) --}}
    @if ($selectedSchedule && $enrolledStudents->isNotEmpty())
        @php
            $startedIds = $attempts->pluck('student_id')->toArray();
            $notStarted = $enrolledStudents->filter(fn ($s) => ! in_array($s->id, $startedIds, true));
        @endphp
        @if ($notStarted->isNotEmpty())
            <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-100">
                <h3 class="text-sm font-bold text-slate-800 mb-3">Murid Belum Masuk Ujian ({{ $notStarted->count() }}) — Beri Jadwal Susulan</h3>
                <div class="flex flex-wrap gap-2">
                    @foreach ($notStarted as $student)
                        <div class="inline-flex items-center gap-2 rounded-xl bg-slate-50 border border-slate-200 px-3 py-1.5 text-xs">
                            <span class="font-semibold text-slate-700">{{ $student->name }} ({{ $student->nisn }})</span>
                            <button type="button" wire:click="openOverrideModal(null, {{ $student->id }})"
                                    class="text-[#1976D2] font-bold hover:underline cursor-pointer">
                                + Susulan
                            </button>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    @endif

    {{-- Modal Maafkan / Buka Blokir --}}
    @if ($cheatModalAttempt)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" data-testid="modal-cheat-logs">
            <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-bold text-slate-800">Log Pelanggaran: {{ $cheatModalAttempt->student?->name }}</h3>
                        <p class="text-xs text-slate-500">Total pelanggaran aktif: <strong>{{ $cheatModalAttempt->violation_count }}</strong></p>
                    </div>
                    <button type="button" wire:click="closeCheatModal" class="text-xs font-semibold text-slate-500 cursor-pointer">Tutup</button>
                </div>

                <div class="divide-y divide-slate-100 max-h-72 overflow-y-auto border border-slate-100 rounded-xl">
                    @forelse ($cheatModalAttempt->cheatLogs as $log)
                        <div class="p-3 flex items-center justify-between text-xs">
                            <div>
                                <p class="font-bold text-slate-800 uppercase">{{ str_replace('_', ' ', $log->violation_type) }}</p>
                                <p class="text-slate-500">{{ $log->occurred_at?->format('H:i:s') }} &bull; Durasi {{ $log->duration_seconds }} detik</p>
                            </div>
                            @if ($log->is_forgiven)
                                <span class="rounded-full bg-emerald-100 text-emerald-700 px-2.5 py-0.5 font-semibold">Dimaafkan</span>
                            @else
                                <button type="button" wire:click="forgiveCheatLog({{ $log->id }})" data-testid="btn-forgive-log-{{ $log->id }}"
                                        class="rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white px-3 py-1 font-semibold cursor-pointer">
                                    Maafkan &amp; Buka Blokir
                                </button>
                            @endif
                        </div>
                    @empty
                        <div class="p-6 text-center text-xs text-slate-400">Tidak ada catatan pelanggaran untuk peserta ini.</div>
                    @endforelse
                </div>
            </div>
        </div>
    @endif

    {{-- Modal Tambah Waktu / Susulan --}}
    @if ($overrideModalScheduleId && $overrideStudentId)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" data-testid="modal-override">
            <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4">
                <h3 class="text-base font-bold text-slate-800">Tambah Waktu / Susulan: {{ $overrideStudentName }}</h3>
                <form wire:submit="saveOverride" class="space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tipe Override</label>
                        <select wire:model.live="override_type" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                            <option value="extra_time">Tambah Waktu (Extra Time)</option>
                            <option value="susulan">Ujian Susulan</option>
                            <option value="remedial">Ujian Remedial</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tambahan Menit</label>
                        <input type="number" wire:model="extra_minutes" data-testid="input-override-minutes" min="0" max="180" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    </div>
                    @if (in_array($override_type, ['susulan', 'remedial']))
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Mulai Khusus</label>
                                <input type="datetime-local" wire:model="custom_start_at" class="w-full rounded-xl border border-slate-200 px-2.5 py-2 text-xs">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Selesai Khusus</label>
                                <input type="datetime-local" wire:model="custom_end_at" class="w-full rounded-xl border border-slate-200 px-2.5 py-2 text-xs">
                            </div>
                        </div>
                    @endif
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Alasan *</label>
                        <input type="text" wire:model="reason" data-testid="input-override-reason" placeholder="Contoh: Kendala jaringan / sakit" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                        @error('reason') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div class="pt-2 flex justify-end gap-2">
                        <button type="button" wire:click="closeOverrideModal" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 cursor-pointer">Batal</button>
                        <button type="submit" data-testid="btn-save-override" class="rounded-xl bg-[#1976D2] hover:bg-[#0D47A1] text-white px-4 py-2 text-sm font-semibold cursor-pointer">Simpan Override</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal Detail Jawaban Peserta & Koreksi Uraian --}}
    @if ($detailModalAttempt)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 overflow-y-auto">
            <div class="w-full max-w-4xl max-h-[85vh] flex flex-col rounded-2xl bg-white shadow-xl my-auto">
                <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                    <div>
                        <h3 class="text-base font-bold text-[#0F295C]">
                            Detail Jawaban: {{ $detailModalAttempt->student?->name }}
                            <span class="font-normal text-slate-500">(No. Absen: {{ $detailModalAttempt->student?->nisn }})</span>
                        </h3>
                        @php
                            $earnedDetailScore = $detailItems->sum(fn ($item) => (float) ($item['answer']?->score_awarded ?? 0));
                            $maxDetailScore = $detailItems->sum(fn ($item) => (float) ($item['question']?->points ?? 0));
                        @endphp
                        <p class="text-xs text-slate-500 mt-0.5">
                            {{ $detailModalAttempt->examSchedule?->subject?->name }} &bull;
                            {{ $detailModalAttempt->examSchedule?->schoolClass?->full_name }} &bull;
                            Skor: <span class="font-semibold text-slate-700">{{ rtrim(rtrim(number_format($earnedDetailScore, 2), '0'), '.') ?: '0' }} / {{ rtrim(rtrim(number_format($maxDetailScore, 2), '0'), '.') ?: '0' }}</span> &bull;
                            Nilai Total: <span class="font-bold text-[#0F295C]">{{ number_format((float) $detailModalAttempt->total_score, 2) }}</span>
                        </p>
                    </div>
                    <button type="button" wire:click="closeDetailModal" class="text-slate-400 hover:text-slate-600 cursor-pointer">&times;</button>
                </div>

                <div class="flex-1 min-h-0 overflow-y-auto p-6 space-y-4">
                    @forelse ($detailItems as $item)
                        @php
                            $q = $item['question'];
                            $ans = $item['answer'];
                            $isAnswered = $ans && $ans->isEffectivelyAnswered();
                            $qTypeLabel = match($q->question_type) {
                                'pg' => 'Pilihan Ganda',
                                'pg_kompleks' => 'PG Kompleks',
                                'benar_salah' => 'Benar / Salah',
                                'menjodohkan' => 'Menjodohkan',
                                'essay' => 'Uraian / Essay',
                                default => strtoupper($q->question_type),
                            };
                        @endphp
                        <div class="rounded-xl border border-slate-200 p-4 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-[#0F295C] text-white text-xs font-bold">{{ $item['number'] }}</span>
                                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">{{ $qTypeLabel }}</span>
                                    <span class="text-xs text-slate-500">Bobot: {{ number_format((float) $q->points, 1) }}</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    @if (! $isAnswered)
                                        <span class="rounded-full bg-slate-100 text-slate-600 px-2.5 py-0.5 text-xs font-semibold">Tidak Dijawab</span>
                                    @elseif ($ans->is_correct === true)
                                        <span class="rounded-full bg-emerald-100 text-emerald-700 px-2.5 py-0.5 text-xs font-semibold">Benar ({{ number_format((float) $ans->score_awarded, 1) }})</span>
                                    @elseif ($ans->is_correct === false)
                                        <span class="rounded-full bg-red-100 text-red-700 px-2.5 py-0.5 text-xs font-semibold">Salah ({{ number_format((float) $ans->score_awarded, 1) }})</span>
                                    @else
                                        <span class="rounded-full bg-amber-100 text-amber-800 px-2.5 py-0.5 text-xs font-semibold">Belum Dikoreksi</span>
                                    @endif
                                </div>
                            </div>

                            <div class="prose prose-sm max-w-none text-slate-800">
                                {!! $q->content_html !!}
                            </div>

                            <div class="rounded-lg bg-slate-50 border border-slate-200 px-3.5 py-2.5 text-xs">
                                <span class="font-semibold text-slate-600">Jawaban Peserta:</span>
                                @if (! $isAnswered)
                                    <span class="italic text-slate-400">Kosong</span>
                                @elseif ($q->question_type === 'essay')
                                    <p class="mt-1 whitespace-pre-line text-slate-800">{{ $ans->answer_json['text'] ?? '-' }}</p>
                                @elseif (isset($ans->answer_json['selected']))
                                    <span class="font-mono font-semibold text-slate-800">
                                        {{ is_array($ans->answer_json['selected']) ? implode(', ', $ans->answer_json['selected']) : $ans->answer_json['selected'] }}
                                    </span>
                                @else
                                    <span class="font-mono text-slate-800">{{ json_encode($ans->answer_json, JSON_UNESCAPED_UNICODE) }}</span>
                                @endif
                            </div>

                            @if ($q->question_type === 'essay' && $ans)
                                <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-100">
                                    <div class="text-xs text-slate-500">
                                        @if ($ans->graded_by)
                                            Dikoreksi oleh <span class="font-semibold text-slate-700">{{ $ans->grader?->name ?? 'Guru' }}</span>
                                        @else
                                            Koreksi manual guru (0 s/d {{ number_format((float) $q->points, 1) }})
                                        @endif
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <input type="number" step="0.5" min="0" max="{{ $q->points }}"
                                               wire:model="essayScores.{{ $ans->id }}"
                                               placeholder="0 - {{ $q->points }}"
                                               class="w-28 rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-semibold text-slate-800">
                                        <button type="button" wire:click="saveEssayScore({{ $ans->id }})"
                                                class="rounded-lg bg-[#1976D2] hover:bg-[#0D47A1] text-white px-3 py-1.5 text-xs font-semibold cursor-pointer">
                                            Simpan Nilai
                                        </button>
                                    </div>
                                    @error("essayScores.{$ans->id}")
                                        <p class="w-full text-xs text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>
                            @endif
                        </div>
                    @empty
                        <p class="text-sm text-slate-400 text-center py-6">Data soal tidak ditemukan.</p>
                    @endforelse
                </div>

                <div class="border-t border-slate-100 px-6 py-3 flex justify-end">
                    <button type="button" wire:click="closeDetailModal" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 cursor-pointer">Tutup</button>
                </div>
            </div>
        </div>
    @endif
</div>
