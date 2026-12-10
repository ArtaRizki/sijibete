<div class="space-y-6">
    <div class="cbt-hero-gradient rounded-2xl p-6 text-white shadow-md flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <span class="inline-flex rounded-full bg-white/15 px-3 py-0.5 text-xs font-semibold">
                {{ $schedule->examPeriod?->name }} &bull; Kelas {{ $schedule->schoolClass?->full_name }}
            </span>
            <h1 class="text-xl sm:text-2xl font-bold mt-2">Koreksi Manual Essay: {{ $schedule->subject?->name }}</h1>
            <p class="text-sm text-blue-100 mt-1">Beri skor uraian berdasarkan rubrik penilaian. Nilai akhir &amp; ketuntasan KKM murid langsung diperbarui otomatis.</p>
        </div>
        <a href="{{ route('guru.exam-schedules') }}" class="rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 px-4 py-2.5 text-sm font-semibold text-white shrink-0">
            &larr; Kembali
        </a>
    </div>

    @if (session()->has('success'))
        <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-700 font-medium" data-testid="flash-success">
            {{ session('success') }}
        </div>
    @endif

    <div class="space-y-4">
        @forelse ($essayAnswers as $answer)
            <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-100 space-y-4" data-testid="essay-card-{{ $answer->id }}">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                    <div>
                        <p class="font-bold text-slate-800">{{ $answer->examAttempt?->student?->name }} <span class="font-normal text-slate-500">(No. Absen: {{ $answer->examAttempt?->student?->nisn }})</span></p>
                        <p class="text-xs text-slate-500">Total Nilai Sesi Saat Ini: <strong>{{ number_format((float) ($answer->examAttempt?->total_score ?? 0), 2) }}</strong> (KKM {{ number_format((float) $schedule->passing_grade, 0) }})</p>
                    </div>
                    <span class="inline-flex rounded-full px-3 py-1 text-xs font-bold {{ $answer->graded_by ? 'bg-emerald-100 text-emerald-700' : ($answer->is_correct !== null ? 'bg-blue-100 text-blue-800' : 'bg-amber-100 text-amber-800') }}">
                        {{ $answer->graded_by ? 'Sudah Dikoreksi Guru' : ($answer->is_correct !== null ? 'Dinilai Otomatis' : 'Belum Dikoreksi') }}
                    </span>
                </div>

                <div class="space-y-3 text-sm">
                    <div class="rounded-xl bg-slate-50 p-3.5 border border-slate-200/70">
                        <p class="text-[11px] font-bold uppercase text-slate-400 mb-1">Pertanyaan Essay (Maks. {{ number_format((float) $answer->question?->points, 1) }} Poin)</p>
                        <div class="text-slate-800 cbt-rich-content">{!! $answer->question?->question_text !!}</div>
                    </div>

                    @if (! empty($answer->question?->answer_key_json['exact_answer']))
                        <div class="rounded-xl bg-blue-50/80 p-3.5 border border-blue-200/70">
                            <p class="text-[11px] font-bold uppercase text-[#0F295C] mb-1">Kunci Jawaban Otomatis (Tidak Peka Huruf Besar/Kecil)</p>
                            <p class="text-slate-800 font-semibold">{{ $answer->question->answer_key_json['exact_answer'] }}</p>
                        </div>
                    @endif

                    @if (! empty($answer->question?->answer_key_json['rubric']))
                        <div class="rounded-xl bg-emerald-50/70 p-3.5 border border-emerald-200/70">
                            <p class="text-[11px] font-bold uppercase text-emerald-700 mb-1">Rubrik / Pedoman Penskoran Guru</p>
                            <p class="text-emerald-900">{{ $answer->question?->answer_key_json['rubric'] ?? '-' }}</p>
                        </div>
                    @endif

                    <div class="rounded-xl bg-blue-50/50 p-3.5 border border-blue-200/70">
                        <p class="text-[11px] font-bold uppercase text-[#1976D2] mb-1">Jawaban Murid</p>
                        <p class="text-slate-800 whitespace-pre-line">{{ $answer->answer_json['text'] ?? '(Murid tidak mengisi jawaban)' }}</p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-end gap-2.5 pt-2">
                    @if ($answer->is_correct === true)
                        <button type="button" wire:click="setCorrectness({{ $answer->id }}, false)"
                                class="rounded-xl bg-red-600 hover:bg-red-700 text-white px-3.5 py-2 text-xs font-semibold cursor-pointer">
                            Ubah jadi Salah (0)
                        </button>
                    @elseif ($answer->is_correct === false)
                        <button type="button" wire:click="setCorrectness({{ $answer->id }}, true)"
                                class="rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white px-3.5 py-2 text-xs font-semibold cursor-pointer">
                            Ubah jadi Benar (+{{ number_format((float) $answer->question?->points, 1) }})
                        </button>
                    @else
                        <button type="button" wire:click="setCorrectness({{ $answer->id }}, true)"
                                class="rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white px-3.5 py-2 text-xs font-semibold cursor-pointer">
                            Tandai Benar (+{{ number_format((float) $answer->question?->points, 1) }})
                        </button>
                        <button type="button" wire:click="setCorrectness({{ $answer->id }}, false)"
                                class="rounded-xl bg-red-600 hover:bg-red-700 text-white px-3.5 py-2 text-xs font-semibold cursor-pointer">
                            Tandai Salah (0)
                        </button>
                    @endif

                    <div class="flex items-center gap-2">
                        <label class="text-xs font-bold text-slate-700">Skor (0 s/d {{ number_format((float) $answer->question?->points, 1) }}):</label>
                        <input type="number" step="0.5" min="0" max="{{ $answer->question?->points }}"
                               wire:model="scores.{{ $answer->id }}"
                               data-testid="input-essay-score-{{ $answer->id }}"
                               class="w-28 rounded-xl border border-slate-200 px-3 py-2 text-sm font-bold text-slate-800">
                    </div>
                    <button type="button" wire:click="saveScore({{ $answer->id }})" data-testid="btn-save-essay-score-{{ $answer->id }}"
                            class="rounded-xl bg-[#1976D2] hover:bg-[#0D47A1] text-white px-4 py-2 text-sm font-semibold cursor-pointer">
                        Simpan Skor
                    </button>
                </div>
                @error("scores.{$answer->id}")
                    <p class="text-xs text-red-600 text-right">{{ $message }}</p>
                @enderror
            </div>
        @empty
            <div class="bg-white rounded-2xl p-10 text-center text-slate-400 border border-slate-100">
                Belum ada jawaban essay yang perlu dikoreksi pada jadwal ujian ini.
            </div>
        @endforelse
    </div>
</div>
