<div class="space-y-6">
    <div class="cbt-hero-gradient rounded-2xl p-6 text-white shadow-md">
        <h1 class="text-xl sm:text-2xl font-bold">Jadwal Ujian Saya (Pengawas)</h1>
        <p class="text-sm text-blue-100 mt-1">Kelola token ujian 6 karakter, pantau pengerjaan peserta secara real-time, dan koreksi jawaban essay.</p>
    </div>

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
                                <span class="inline-flex rounded-full {{ $schedule->status === 'active' ? 'bg-emerald-100 text-emerald-700' : ($schedule->status === 'finished' ? 'bg-slate-200 text-slate-600' : 'bg-amber-100 text-amber-700') }} px-2.5 py-0.5 text-xs font-semibold capitalize">
                                    {{ $schedule->status }}
                                </span>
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
</div>
