<div class="space-y-6">
    <div class="cbt-hero-gradient rounded-2xl p-6 text-white shadow-md flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <span class="inline-flex rounded-full bg-white/15 px-3 py-0.5 text-xs font-semibold">
                {{ $typeLabel }} &bull; Mode {{ strtoupper($blueprint->scoring_mode) }}
            </span>
            <h1 class="text-xl sm:text-2xl font-bold mt-2">Editor Butir Soal: {{ $assignment->subject?->name }} ({{ $assignment->schoolClass?->full_name }})</h1>
            <p class="text-sm text-blue-100 mt-1">
                Soal Dibuat: <strong>{{ $questions->count() }} / {{ $blueprint->target_count }}</strong> &bull;
                Skor Terpakai: <strong>{{ number_format($usedPoints, 1) }} / {{ number_format((float) $blueprint->weight_score, 1) }}</strong>
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <button type="button" wire:click="openPreview" data-testid="btn-preview-student"
                    class="rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-900 font-bold text-sm px-4 py-2.5 shadow-sm cursor-pointer">
                Preview Tampilan Murid
            </button>
            <a href="{{ route('guru.questions.blueprints', $assignment->id) }}" class="rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 px-4 py-2.5 text-sm font-semibold text-white">
                &larr; Kembali
            </a>
        </div>
    </div>

    @if (session()->has('success'))
        <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-700 font-medium" data-testid="flash-success">
            {{ session('success') }}
        </div>
    @endif

    {{-- Form Editor Soal --}}
    <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-100 space-y-5">
        <div class="flex items-center justify-between">
            <h2 class="text-base font-bold text-slate-800">{{ $editingQuestionId ? 'Edit Butir Soal' : 'Tambah Butir Soal Baru' }}</h2>
            <span class="text-xs text-slate-500">Mendukung rumus LaTeX: gunakan <code>$...$</code> atau <code>$$...$$</code></span>
        </div>

        <form wire:submit="saveQuestion" class="space-y-5">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
                <div class="lg:col-span-9">
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Teks Soal (HTML / LaTeX) *</label>
                    <textarea wire:model.live.debounce.400ms="question_text" rows="4" data-testid="input-question-text"
                              placeholder="Tulis pertanyaan... Contoh: Hitung nilai dari $\frac{1}{2}mv^2$ jika $m=4$ dan $v=3$."
                              class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#1976D2] outline-none"></textarea>
                    @error('question_text') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror

                    @if (trim($question_text) !== '')
                        <div class="mt-2 rounded-xl bg-slate-50 border border-slate-200 p-3 text-sm" data-testid="live-katex-preview">
                            <p class="text-[11px] font-bold uppercase text-slate-400 mb-1">Live Preview KaTeX</p>
                            <div class="prose prose-sm max-w-none">{!! $question_text !!}</div>
                        </div>
                    @endif
                </div>

                <div class="lg:col-span-3 space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Poin Butir Soal *</label>
                        <input type="number" step="0.01" wire:model="points" data-testid="input-question-points"
                               class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm">
                        @error('points') <p class="text-xs text-red-600 mt-1" data-testid="error-question-points">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Gambar Soal (Auto-Kompres WebP)</label>
                        <input type="file" wire:model="question_image" accept="image/*" data-testid="input-question-image"
                               class="w-full rounded-xl border border-slate-200 px-2.5 py-1.5 text-xs">
                        @error('question_image') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            {{-- Opsi Berdasarkan Tipe Soal --}}
            @if (in_array($blueprint->question_type, ['pg', 'benar_salah', 'pg_kompleks']))
                <div class="space-y-3 pt-2 border-t border-slate-100">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-bold text-[#0F295C]">
                            Opsi Jawaban &amp; Kunci ({{ $blueprint->question_type === 'pg_kompleks' ? 'Centang semua jawaban benar' : 'Pilih satu jawaban benar' }})
                        </h3>
                        @if ($blueprint->question_type !== 'benar_salah')
                            <button type="button" wire:click="addOption" class="rounded-lg bg-blue-50 text-[#1976D2] px-3 py-1 text-xs font-semibold cursor-pointer">+ Tambah Opsi</button>
                        @endif
                    </div>
                    @error('options') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                    @error('correctMultiple') <p class="text-xs text-red-600">{{ $message }}</p> @enderror

                    <div class="space-y-2.5">
                        @foreach ($options as $idx => $opt)
                            <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-center rounded-xl border border-slate-200 p-3 bg-slate-50/50">
                                <div class="md:col-span-2 flex items-center gap-2">
                                    @if ($blueprint->question_type === 'pg_kompleks')
                                        <input type="checkbox" wire:model="correctMultiple" value="{{ $opt['id'] }}" data-testid="key-multi-{{ $opt['id'] }}" class="rounded text-emerald-600">
                                    @else
                                        <input type="radio" wire:model="correctSingle" value="{{ $opt['id'] }}" data-testid="key-single-{{ $opt['id'] }}" class="text-emerald-600">
                                    @endif
                                    <span class="font-bold text-sm text-[#0F295C]">Opsi {{ $opt['id'] }}</span>
                                </div>
                                <div class="md:col-span-6">
                                    <input type="text" wire:model="options.{{ $idx }}.text" data-testid="input-opt-{{ $opt['id'] }}"
                                           placeholder="Teks opsi {{ $opt['id'] }} (mendukung $LaTeX$)"
                                           class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm">
                                </div>
                                <div class="md:col-span-3">
                                    <input type="file" wire:model="optionImages.{{ $idx }}" accept="image/*" class="w-full text-xs">
                                    @if (! empty($opt['image_url']))
                                        <p class="text-[11px] text-emerald-600 truncate mt-0.5">Gambar: {{ $opt['image_url'] }}</p>
                                    @endif
                                </div>
                                <div class="md:col-span-1 text-right">
                                    @if ($blueprint->question_type !== 'benar_salah' && count($options) > 2)
                                        <button type="button" wire:click="removeOption({{ $idx }})" class="text-xs text-red-500 hover:text-red-700 font-semibold cursor-pointer">Hapus</button>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @elseif ($blueprint->question_type === 'menjodohkan')
                <div class="space-y-3 pt-2 border-t border-slate-100">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-bold text-[#0F295C]">Pasangan Kolom Kiri &amp; Kolom Kanan</h3>
                        <button type="button" wire:click="addMatchingRow" class="rounded-lg bg-blue-50 text-[#1976D2] px-3 py-1 text-xs font-semibold cursor-pointer">+ Tambah Pasangan</button>
                    </div>
                    @error('leftItems') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                    @error('rightItems') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                    @error('matchingPairs') <p class="text-xs text-red-600">{{ $message }}</p> @enderror

                    <div class="space-y-2.5">
                        @foreach ($leftItems as $idx => $left)
                            <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-center rounded-xl border border-slate-200 p-3 bg-slate-50/50">
                                <div class="md:col-span-4">
                                    <label class="text-[11px] font-bold text-slate-500">Kiri ({{ $left['id'] }})</label>
                                    <input type="text" wire:model="leftItems.{{ $idx }}.text" data-testid="input-left-{{ $left['id'] }}"
                                           placeholder="Pernyataan kiri" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm mt-0.5">
                                </div>
                                <div class="md:col-span-4">
                                    <label class="text-[11px] font-bold text-slate-500">Kanan ({{ $rightItems[$idx]['id'] ?? '' }})</label>
                                    <input type="text" wire:model="rightItems.{{ $idx }}.text" data-testid="input-right-{{ $rightItems[$idx]['id'] ?? $idx }}"
                                           placeholder="Pilihan kanan" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm mt-0.5">
                                </div>
                                <div class="md:col-span-3">
                                    <label class="text-[11px] font-bold text-emerald-700">Kunci Pasangan {{ $left['id'] }}</label>
                                    <select wire:model="matchingPairs.{{ $left['id'] }}" data-testid="select-pair-{{ $left['id'] }}" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm mt-0.5">
                                        @foreach ($rightItems as $rOpt)
                                            <option value="{{ $rOpt['id'] }}">{{ $rOpt['id'] }}: {{ $rOpt['text'] ?: '...' }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="md:col-span-1 text-right pt-4">
                                    @if (count($leftItems) > 2)
                                        <button type="button" wire:click="removeMatchingRow({{ $idx }})" class="text-xs text-red-500 font-semibold cursor-pointer">Hapus</button>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @elseif ($blueprint->question_type === 'essay')
                <div class="pt-2 border-t border-slate-100">
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Rubrik / Pedoman Penskoran Guru *</label>
                    <textarea wire:model="essayRubric" rows="3" data-testid="input-essay-rubric"
                              placeholder="Tuliskan poin-poin kunci penilaian untuk membantu koreksi manual..."
                              class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm"></textarea>
                    @error('essayRubric') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
            @endif

            <div class="flex justify-end gap-2 pt-2">
                @if ($editingQuestionId)
                    <button type="button" wire:click="resetEditorForm" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 cursor-pointer">Batal Edit</button>
                @endif
                <button type="submit" data-testid="btn-save-question"
                        wire:loading.attr="disabled" wire:target="question_image,optionImages,saveQuestion"
                        class="rounded-xl bg-[#1976D2] hover:bg-[#0D47A1] disabled:opacity-50 text-white px-5 py-2.5 text-sm font-semibold shadow-sm cursor-pointer">
                    <span wire:loading.remove wire:target="question_image,optionImages,saveQuestion">{{ $editingQuestionId ? 'Simpan Perubahan Soal' : 'Simpan Butir Soal' }}</span>
                    <span wire:loading wire:target="question_image,optionImages">Mengunggah gambar...</span>
                    <span wire:loading wire:target="saveQuestion">Menyimpan...</span>
                </button>
            </div>
        </form>
    </div>

    {{-- Daftar Butir Soal --}}
    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
        <div class="p-5 border-b border-slate-100">
            <h2 class="text-base font-bold text-slate-800">Daftar Butir Soal Tersimpan ({{ $questions->count() }})</h2>
        </div>
        <div class="divide-y divide-slate-100">
            @forelse ($questions as $idx => $q)
                <div class="p-5 flex flex-col sm:flex-row sm:items-start justify-between gap-4">
                    <div class="space-y-2 flex-1">
                        <div class="flex items-center gap-2">
                            <span class="inline-flex rounded-full bg-[#0F295C] text-white px-2.5 py-0.5 text-xs font-bold">Soal #{{ $idx + 1 }}</span>
                            <span class="inline-flex rounded-full bg-blue-50 text-[#1976D2] px-2.5 py-0.5 text-xs font-bold">{{ number_format((float) $q->points, 1) }} Poin</span>
                        </div>
                        <div class="text-sm text-slate-800">{!! $q->question_text !!}</div>
                        @if ($q->question_type === 'essay')
                            <p class="text-xs text-emerald-700 bg-emerald-50 rounded-lg px-3 py-1.5">
                                <strong>Rubrik:</strong> {{ $q->answer_key_json['rubric'] ?? '-' }}
                            </p>
                        @endif
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                        <button type="button" wire:click="editQuestion({{ $q->id }})" class="rounded-lg bg-blue-50 text-[#1976D2] px-3 py-1.5 text-xs font-semibold cursor-pointer">Edit</button>
                        <button type="button" wire:click="deleteQuestion({{ $q->id }})" class="rounded-lg bg-red-50 text-red-600 px-3 py-1.5 text-xs font-semibold cursor-pointer">Hapus</button>
                    </div>
                </div>
            @empty
                <div class="p-10 text-center text-sm text-slate-400">Belum ada butir soal untuk blueprint ini.</div>
            @endforelse
        </div>
    </div>

    {{-- Modal Preview Tampilan Murid --}}
    @if ($showPreviewModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 overflow-y-auto" data-testid="modal-student-preview">
            <div class="bg-white rounded-2xl max-w-3xl w-full shadow-2xl overflow-hidden my-8">
                <div class="cbt-hero-gradient text-white px-6 py-4 flex items-center justify-between">
                    <div>
                        <p class="text-xs uppercase tracking-wider text-blue-100 font-semibold">Simulasi Pratinjau Murid</p>
                        <h3 class="text-base font-bold">{{ $typeLabel }} &bull; {{ $points }} Poin</h3>
                    </div>
                    <button type="button" wire:click="closePreview" data-testid="btn-close-preview" class="rounded-lg bg-white/15 hover:bg-white/25 px-3 py-1 text-xs font-semibold cursor-pointer">Tutup</button>
                </div>

                <div class="p-6 space-y-5" x-data="{ previewPairs: {}, activeLeft: null }" x-init="$nextTick(() => window.renderCbtMath && window.renderCbtMath($el))">
                    <div class="text-sm text-slate-800 leading-relaxed border-b border-slate-100 pb-4">
                        {!! $question_text ?: '<em class=\'text-slate-400\'>(Belum ada teks soal yang ditulis)</em>' !!}
                    </div>

                    @if (in_array($blueprint->question_type, ['pg', 'benar_salah']))
                        <div class="space-y-2.5">
                            @foreach ($options as $opt)
                                <label class="flex items-start gap-3 rounded-xl border border-slate-200 p-3 hover:border-[#1976D2] cursor-pointer">
                                    <input type="radio" name="preview_single" class="mt-1 text-[#1976D2]">
                                    <div class="text-sm">
                                        <span class="font-bold text-[#0F295C] mr-1">{{ $opt['id'] }}.</span>
                                        <span>{!! $opt['text'] ?: '...' !!}</span>
                                        @if (! empty($opt['image_url']))
                                            <img src="/storage/{{ $opt['image_url'] }}" alt="Opsi {{ $opt['id'] }}" class="mt-2 max-h-40 rounded-lg border">
                                        @endif
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    @elseif ($blueprint->question_type === 'pg_kompleks')
                        <div class="space-y-2.5">
                            @foreach ($options as $opt)
                                <label class="flex items-start gap-3 rounded-xl border border-slate-200 p-3 hover:border-[#1976D2] cursor-pointer">
                                    <input type="checkbox" class="mt-1 rounded text-[#1976D2]">
                                    <div class="text-sm">
                                        <span class="font-bold text-[#0F295C] mr-1">{{ $opt['id'] }}.</span>
                                        <span>{!! $opt['text'] ?: '...' !!}</span>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    @elseif ($blueprint->question_type === 'menjodohkan')
                        <p class="text-xs text-slate-500">Simulasi interaktif: klik item kolom kiri lalu klik pasangannya di kolom kanan.</p>
                        <div class="grid grid-cols-2 gap-6">
                            <div class="space-y-2.5">
                                @foreach ($leftItems as $l)
                                    <button type="button"
                                            @click="if (previewPairs['{{ $l['id'] }}']) { delete previewPairs['{{ $l['id'] }}']; activeLeft = null; } else { activeLeft = '{{ $l['id'] }}'; }"
                                            :class="activeLeft === '{{ $l['id'] }}' ? 'border-[#1976D2] bg-blue-50' : (previewPairs['{{ $l['id'] }}'] ? 'border-emerald-500 bg-emerald-50' : 'border-slate-200')"
                                            class="w-full text-left rounded-xl border-2 p-3 text-sm font-medium transition cursor-pointer">
                                        <span class="font-bold text-[#0F295C]">{{ $l['id'] }}.</span> {{ $l['text'] ?: '...' }}
                                        <template x-if="previewPairs['{{ $l['id'] }}']">
                                            <span class="ml-2 inline-flex rounded-full bg-emerald-600 text-white px-2 py-0.5 text-[10px]" x-text="'-> ' + previewPairs['{{ $l['id'] }}']"></span>
                                        </template>
                                    </button>
                                @endforeach
                            </div>
                            <div class="space-y-2.5">
                                @foreach ($rightItems as $r)
                                    <button type="button"
                                            @click="if (activeLeft && !Object.values(previewPairs).includes('{{ $r['id'] }}')) { previewPairs[activeLeft] = '{{ $r['id'] }}'; activeLeft = null; }"
                                            :class="Object.values(previewPairs).includes('{{ $r['id'] }}') ? 'border-emerald-500 bg-emerald-50' : 'border-slate-200 hover:border-[#1976D2]'"
                                            class="w-full text-left rounded-xl border-2 p-3 text-sm font-medium transition cursor-pointer">
                                        <span class="font-bold text-[#1976D2]">{{ $r['id'] }}.</span> {{ $r['text'] ?: '...' }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @else
                        <textarea rows="4" placeholder="Area jawaban uraian murid..." class="w-full rounded-xl border border-slate-200 p-3 text-sm"></textarea>
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>
