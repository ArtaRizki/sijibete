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
    $maxPtsFmt = \App\Services\GradingService::formatScore((float) $q->points);
    $earnedPtsFmt = \App\Services\GradingService::formatScore((float) ($ans?->score_awarded ?? 0));
@endphp

<div class="rounded-xl border border-slate-200 p-4 space-y-3 bg-white" data-testid="detail-question-{{ $q->id }}">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-2">
            <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-[#0F295C] text-white text-xs font-bold">{{ $item['number'] }}</span>
            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">{{ $qTypeLabel }}</span>
            <span class="text-xs text-slate-500">Skor: <strong class="text-slate-700">{{ $earnedPtsFmt }} / {{ $maxPtsFmt }}</strong></span>
        </div>
        <div class="flex items-center gap-2">
            @if ($ans && $ans->is_correct === true)
                <span class="rounded-full bg-emerald-100 text-emerald-700 px-2.5 py-0.5 text-xs font-semibold" data-testid="status-badge-{{ $q->id }}">Benar ({{ $earnedPtsFmt }}/{{ $maxPtsFmt }})</span>
            @elseif ($ans && $ans->is_correct === false)
                <span class="rounded-full bg-red-100 text-red-700 px-2.5 py-0.5 text-xs font-semibold" data-testid="status-badge-{{ $q->id }}">Salah ({{ $earnedPtsFmt }}/{{ $maxPtsFmt }})</span>
            @elseif ($q->question_type === 'essay')
                <span class="rounded-full bg-amber-100 text-amber-800 px-2.5 py-0.5 text-xs font-semibold" data-testid="status-badge-{{ $q->id }}">Belum Dikoreksi</span>
            @elseif (! $isAnswered)
                <span class="rounded-full bg-slate-100 text-slate-600 px-2.5 py-0.5 text-xs font-semibold" data-testid="status-badge-{{ $q->id }}">Tidak Dijawab</span>
            @endif
        </div>
    </div>

    <div class="prose prose-sm max-w-none text-slate-800 cbt-rich-content">
        {!! $q->question_text !!}
    </div>

    <div class="rounded-lg bg-slate-50 border border-slate-200 px-3.5 py-2.5 text-xs space-y-1">
        <span class="font-semibold text-slate-600">Jawaban Murid:</span>
        @if (! $isAnswered)
            <span class="italic text-slate-400">Kosong / Tidak dijawab</span>
        @elseif ($q->question_type === 'essay')
            <p class="mt-1 whitespace-pre-line text-slate-800 text-sm leading-relaxed" data-testid="essay-answer-text-{{ $q->id }}">{{ $ans->answer_json['text'] ?? '-' }}</p>
        @elseif (isset($ans->answer_json['selected']))
            @php
                $optsMap = collect($q->options_json ?? [])->keyBy('id');
                $selectedList = is_array($ans->answer_json['selected']) ? $ans->answer_json['selected'] : [$ans->answer_json['selected']];
            @endphp
            <div class="text-slate-800 space-y-0.5 mt-1">
                @foreach ($selectedList as $selId)
                    @php $opt = $optsMap->get($selId); @endphp
                    <div>
                        <span class="font-mono font-bold text-[#0F295C]">{{ $selId }}</span>
                        @if (! empty($opt['text']))
                            <span>— {{ $opt['text'] }}</span>
                        @endif
                    </div>
                @endforeach
            </div>
        @elseif ($q->question_type === 'menjodohkan' && isset($ans->answer_json['pairs']))
            @php
                $leftMap = collect($q->options_json['left'] ?? [])->keyBy('id');
                $rightMap = collect($q->options_json['right'] ?? [])->keyBy('id');
            @endphp
            <div class="text-slate-800 space-y-0.5 mt-1">
                @foreach ((array) $ans->answer_json['pairs'] as $lId => $rId)
                    <div>
                        <span class="font-semibold">{{ $leftMap->get($lId)['text'] ?? $lId }}</span>
                        <span class="text-slate-400">&rarr;</span>
                        <span>{{ $rightMap->get($rId)['text'] ?? $rId }}</span>
                    </div>
                @endforeach
            </div>
        @else
            <span class="font-mono text-slate-800">{{ json_encode($ans->answer_json, JSON_UNESCAPED_UNICODE) }}</span>
        @endif
    </div>

    @if ($q->question_type === 'essay')
        @if (! empty($q->answer_key_json['exact_answer']))
            <div class="rounded-lg bg-blue-50/80 border border-blue-200/80 px-3.5 py-2 text-xs">
                <span class="font-bold text-[#0F295C]">Kunci Jawaban Otomatis (Case-Insensitive):</span>
                <span class="text-slate-800 font-semibold">{{ $q->answer_key_json['exact_answer'] }}</span>
            </div>
        @endif

        @if (! empty($q->answer_key_json['rubric']))
            <div class="rounded-lg bg-emerald-50/70 border border-emerald-200/80 px-3.5 py-2 text-xs">
                <span class="font-bold text-emerald-800">Pedoman / Kunci Essay:</span>
                <span class="text-emerald-900">{{ $q->answer_key_json['rubric'] }}</span>
            </div>
        @endif

        <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-100">
            <div class="text-xs text-slate-500">
                @if ($ans && $ans->graded_by)
                    Dikoreksi oleh <span class="font-semibold text-slate-700">{{ $ans->grader?->name ?? 'Guru' }}</span>
                @elseif ($ans && $ans->is_correct !== null)
                    Dinilai otomatis (Kunci Jawaban) &bull; dapat diubah manual
                @else
                    Belum dikoreksi (maks. {{ $maxPtsFmt }} poin)
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($ans?->is_correct === true)
                    <button type="button"
                            wire:click="setEssayCorrectness({{ $q->id }}, false)"
                            data-testid="btn-essay-mark-wrong-{{ $q->id }}"
                            class="rounded-lg bg-red-600 hover:bg-red-700 text-white px-3 py-1.5 text-xs font-semibold cursor-pointer transition">
                        Ubah jadi Salah (0)
                    </button>
                @elseif ($ans?->is_correct === false)
                    <button type="button"
                            wire:click="setEssayCorrectness({{ $q->id }}, true)"
                            data-testid="btn-essay-mark-correct-{{ $q->id }}"
                            class="rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white px-3 py-1.5 text-xs font-semibold cursor-pointer transition">
                        Ubah jadi Benar (+{{ $maxPtsFmt }})
                    </button>
                @else
                    <button type="button"
                            wire:click="setEssayCorrectness({{ $q->id }}, true)"
                            data-testid="btn-essay-mark-correct-{{ $q->id }}"
                            class="rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white px-3 py-1.5 text-xs font-semibold cursor-pointer transition">
                        Tandai Benar (+{{ $maxPtsFmt }})
                    </button>
                    <button type="button"
                            wire:click="setEssayCorrectness({{ $q->id }}, false)"
                            data-testid="btn-essay-mark-wrong-{{ $q->id }}"
                            class="rounded-lg bg-red-600 hover:bg-red-700 text-white px-3 py-1.5 text-xs font-semibold cursor-pointer transition">
                        Tandai Salah (0)
                    </button>
                @endif

                <span class="h-4 w-px bg-slate-200 hidden sm:inline-block"></span>

                <input type="number" step="0.5" min="0" max="{{ $q->points }}"
                       wire:model="essayScores.{{ $q->id }}"
                       placeholder="0 - {{ $maxPtsFmt }}"
                       data-testid="input-essay-score-{{ $q->id }}"
                       class="w-24 rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-semibold text-slate-800">
                <button type="button" wire:click="saveEssayScore({{ $q->id }})"
                        data-testid="btn-save-essay-score-{{ $q->id }}"
                        class="rounded-lg bg-[#1976D2] hover:bg-[#0D47A1] text-white px-3 py-1.5 text-xs font-semibold cursor-pointer transition">
                    Simpan Skor
                </button>
            </div>

            @error("essayScores.{$q->id}")
                <p class="w-full text-xs text-red-600 text-right">{{ $message }}</p>
            @enderror
        </div>
    @elseif (! empty($q->answer_key_json['correct']))
        <div class="text-[11px] text-slate-500">
            Kunci Jawaban: <span class="font-mono font-semibold text-slate-700">{{ is_array($q->answer_key_json['correct']) ? implode(', ', $q->answer_key_json['correct']) : $q->answer_key_json['correct'] }}</span>
        </div>
    @endif
</div>
