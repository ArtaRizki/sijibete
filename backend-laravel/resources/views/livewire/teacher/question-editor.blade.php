<div class="space-y-6">
    <div class="cbt-hero-gradient rounded-2xl p-6 text-white shadow-md flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <span class="inline-flex rounded-full bg-white/15 px-3 py-0.5 text-xs font-semibold">
                {{ $typeLabel }} &bull; {{ $scoringLabel }}
            </span>
            <h1 class="text-xl sm:text-2xl font-bold mt-2">Editor Butir Soal: {{ $assignment->subject?->name }} ({{ $assignment->schoolClass?->full_name }})</h1>
            <p class="text-sm text-blue-100 mt-1">
                Soal Dibuat: <strong>{{ $questions->count() }} / {{ $blueprint->target_count }}</strong> &bull;
                Skor Terpakai: <strong>{{ number_format($usedPoints, 1) }} / {{ number_format((float) $blueprint->weight_score, 1) }}</strong>
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <button type="button" wire:click="toggleDocxImport" data-testid="btn-toggle-docx-import"
                    class="rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white font-bold text-sm px-4 py-2.5 shadow-sm cursor-pointer">
                {{ $showDocxImport ? 'Tutup Import Word' : 'Import Instan (.docx)' }}
            </button>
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

    @if ($showDocxImport)
        <div class="bg-white rounded-2xl p-6 shadow-sm border border-emerald-200 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-[#0F295C]">Import Soal Instan dari Dokumen Word (.docx)</h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Format otomatis membaca nomor soal (<code>1.</code>, <code>2.</code>), opsi (<code>A.</code>–<code>D.</code>), kunci jawaban (<code>Kunci: A</code> / <code>Kunci: A, C</code>), rubrik uraian (<code>Rubrik: ...</code>), dan gambar di dalam dokumen.
                    </p>
                </div>
                <button type="button" wire:click="downloadSampleDocx"
                        class="shrink-0 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs px-3.5 py-2 cursor-pointer">
                    Download Contoh Format (.docx)
                </button>
            </div>

            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                <input type="file" wire:model="docxFile" accept=".docx,application/vnd.openxmlformats-officedocument.wordprocessingml.document"
                       class="flex-1 rounded-xl border border-slate-200 px-3 py-2 text-xs">
                <button type="button" wire:click="previewDocx" wire:loading.attr="disabled" wire:target="docxFile,previewDocx"
                        class="rounded-xl bg-[#1976D2] hover:bg-[#0D47A1] text-white font-semibold text-xs px-4 py-2.5 cursor-pointer">
                    <span wire:loading.remove wire:target="docxFile,previewDocx">Konversi &amp; Pratinjau Soal</span>
                    <span wire:loading wire:target="docxFile,previewDocx">Memproses .docx...</span>
                </button>
            </div>
            @error('docxFile') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
            @error('docxImport')
                <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-red-50 border border-red-200 px-3.5 py-2.5 text-xs text-red-700 font-semibold">
                    <span>{{ $message }}</span>
                    <button type="button" wire:click="autoFitDocxPoints" class="rounded-lg bg-[#1976D2] hover:bg-[#0D47A1] text-white px-3 py-1 font-semibold cursor-pointer">
                        Sesuaikan Poin Otomatis ke Sisa Bobot
                    </button>
                </div>
            @enderror

            @if (! empty($parsedDocxQuestions))
                <div class="border-t border-slate-100 pt-4 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-xs font-bold text-slate-700">
                            Terdeteksi {{ count($parsedDocxQuestions) }} butir soal siap simpan:
                        </p>
                        <button type="button" wire:click="importParsedDocxQuestions"
                                class="rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs px-4 py-2 cursor-pointer">
                            Simpan Semua ({{ count($parsedDocxQuestions) }} Soal) ke Bank Soal
                        </button>
                    </div>

                    <div class="max-h-96 overflow-y-auto space-y-3 pr-1">
                        @foreach ($parsedDocxQuestions as $qIdx => $pq)
                            <div class="rounded-xl border border-slate-200 p-4 space-y-2 bg-slate-50/50">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2">
                                        <span class="inline-flex rounded-full bg-[#0F295C] text-white px-2.5 py-0.5 text-xs font-bold">Soal #{{ $qIdx + 1 }}</span>
                                        <label class="text-xs text-slate-600 flex items-center gap-1">
                                            Poin:
                                            <input type="number" step="0.5" min="0.1" wire:model="parsedDocxQuestions.{{ $qIdx }}.points"
                                                   class="w-16 rounded-lg border border-slate-200 bg-white px-2 py-0.5 text-xs font-semibold">
                                        </label>
                                    </div>
                                    <button type="button" wire:click="removeParsedDocxQuestion({{ $qIdx }})"
                                            class="text-xs text-red-600 hover:underline font-semibold cursor-pointer">
                                        Hapus
                                    </button>
                                </div>

                                <div class="space-y-2">
                                    <textarea rows="2" wire:model="parsedDocxQuestions.{{ $qIdx }}.question_text"
                                              class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800"></textarea>
                                    @if (! empty($pq['question_images']))
                                        <div class="flex flex-wrap gap-2">
                                            @foreach ($pq['question_images'] as $imgPath)
                                                <img src="/storage/{{ $imgPath }}" alt="Gambar Soal" class="max-h-36 rounded-lg border bg-white">
                                            @endforeach
                                        </div>
                                    @endif
                                </div>

                                @if (in_array($blueprint->question_type, ['pg', 'pg_kompleks']) && ! empty($pq['options']))
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 pt-1">
                                        @foreach ($pq['options'] as $oIdx => $opt)
                                            <div class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs flex items-center gap-2">
                                                @if ($blueprint->question_type === 'pg')
                                                    <input type="radio" wire:model="parsedDocxQuestions.{{ $qIdx }}.correct_single" value="{{ $opt['id'] }}">
                                                @else
                                                    <input type="checkbox" wire:model="parsedDocxQuestions.{{ $qIdx }}.correct_multiple" value="{{ $opt['id'] }}">
                                                @endif
                                                <span class="font-bold text-[#0F295C]">{{ $opt['id'] }}.</span>
                                                <input type="text" wire:model="parsedDocxQuestions.{{ $qIdx }}.options.{{ $oIdx }}.text"
                                                       class="flex-1 min-w-0 rounded border border-slate-200 px-2 py-1 text-xs">
                                                @if (! empty($opt['image_url']))
                                                    <img src="/storage/{{ $opt['image_url'] }}" alt="Opsi {{ $opt['id'] }}" class="h-10 rounded border">
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                @elseif ($blueprint->question_type === 'essay')
                                    <div class="pt-1">
                                        <input type="text" wire:model="parsedDocxQuestions.{{ $qIdx }}.essay_rubric" placeholder="Rubrik penilaian..."
                                               class="w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs">
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    @endif

    {{-- Form Editor Soal --}}
    <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-100 space-y-5" x-data="window.cbtQuestionEditor($wire)">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <h2 class="text-base font-bold text-slate-800">{{ $editingQuestionId ? 'Edit Butir Soal' : 'Tambah Butir Soal Baru' }}</h2>
            <span class="text-xs text-slate-500">Gunakan tombol format di atas kotak untuk menebalkan teks, simbol, atau rumus matematika.</span>
        </div>

        <form wire:submit="saveQuestion" @submit.capture="syncToWire()" class="space-y-5">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
                <div class="lg:col-span-9">
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Pertanyaan / Teks Soal *</label>

                    {{-- WYSIWYG Editor + Toolbar Ramah Guru --}}
                    <div wire:ignore class="rounded-xl border border-slate-200 bg-white focus-within:border-[#1976D2] focus-within:ring-2 focus-within:ring-blue-100 transition overflow-visible">
                        {{-- Toolbar --}}
                        <div class="flex flex-wrap items-center gap-1 px-2.5 py-2 border-b border-slate-200 bg-slate-50/90 rounded-t-xl">
                            {{-- Format Teks --}}
                            <div class="flex items-center gap-0.5">
                                <button type="button" @mousedown.prevent="exec('bold')" title="Tebal (Ctrl+B)"
                                        :class="activeFormats.bold ? 'bg-[#1976D2] text-white' : 'text-slate-700 hover:bg-slate-200/70'"
                                        class="w-8 h-8 rounded-lg text-xs font-extrabold transition cursor-pointer">B</button>
                                <button type="button" @mousedown.prevent="exec('italic')" title="Miring (Ctrl+I)"
                                        :class="activeFormats.italic ? 'bg-[#1976D2] text-white' : 'text-slate-700 hover:bg-slate-200/70'"
                                        class="w-8 h-8 rounded-lg text-xs italic font-serif font-bold transition cursor-pointer">I</button>
                                <button type="button" @mousedown.prevent="exec('underline')" title="Garis Bawah (Ctrl+U)"
                                        :class="activeFormats.underline ? 'bg-[#1976D2] text-white' : 'text-slate-700 hover:bg-slate-200/70'"
                                        class="w-8 h-8 rounded-lg text-xs underline font-semibold transition cursor-pointer">U</button>
                            </div>

                            <span class="h-5 w-px bg-slate-200 mx-1"></span>

                            {{-- Pangkat & Indeks --}}
                            <div class="flex items-center gap-0.5">
                                <button type="button" @mousedown.prevent="exec('superscript')" title="Pangkat Atas (contoh: cm², m³)"
                                        :class="activeFormats.superscript ? 'bg-[#1976D2] text-white' : 'text-slate-700 hover:bg-slate-200/70'"
                                        class="px-2 h-8 rounded-lg text-xs font-semibold transition cursor-pointer">x<sup>2</sup></button>
                                <button type="button" @mousedown.prevent="exec('subscript')" title="Indeks Bawah (contoh: H₂O, CO₂)"
                                        :class="activeFormats.subscript ? 'bg-[#1976D2] text-white' : 'text-slate-700 hover:bg-slate-200/70'"
                                        class="px-2 h-8 rounded-lg text-xs font-semibold transition cursor-pointer">H<sub>2</sub></button>
                            </div>

                            <span class="h-5 w-px bg-slate-200 mx-1"></span>

                            {{-- Daftar --}}
                            <div class="flex items-center gap-0.5">
                                <button type="button" @mousedown.prevent="exec('insertUnorderedList')" title="Daftar Poin"
                                        :class="activeFormats.ul ? 'bg-[#1976D2] text-white' : 'text-slate-700 hover:bg-slate-200/70'"
                                        class="px-2.5 h-8 rounded-lg text-xs font-semibold transition cursor-pointer">&bull; Daftar</button>
                                <button type="button" @mousedown.prevent="exec('insertOrderedList')" title="Daftar Bernomor"
                                        :class="activeFormats.ol ? 'bg-[#1976D2] text-white' : 'text-slate-700 hover:bg-slate-200/70'"
                                        class="px-2.5 h-8 rounded-lg text-xs font-semibold transition cursor-pointer">1. Nomor</button>
                            </div>

                            <span class="h-5 w-px bg-slate-200 mx-1"></span>

                            {{-- Simbol Cepat Popover --}}
                            <div class="relative" @click.outside="showSymbols = false">
                                <button type="button" @mousedown.prevent="saveSelection(); showSymbols = !showSymbols"
                                        :class="showSymbols ? 'bg-slate-200 text-slate-900' : 'text-slate-700 hover:bg-slate-200/70'"
                                        class="inline-flex items-center gap-1 px-2.5 h-8 rounded-lg text-xs font-semibold transition cursor-pointer">
                                    <span>&Omega;</span>
                                    <span>Simbol</span>
                                </button>

                                <div x-show="showSymbols" x-cloak
                                     class="absolute left-0 top-10 z-30 w-72 sm:w-80 rounded-xl bg-white border border-slate-200 shadow-xl p-3 space-y-2.5">
                                    <template x-for="group in symbolGroups" :key="group.label">
                                        <div>
                                            <p class="text-[11px] font-bold text-slate-400 uppercase mb-1" x-text="group.label"></p>
                                            <div class="flex flex-wrap gap-1">
                                                <template x-for="sym in group.items" :key="sym">
                                                    <button type="button" @mousedown.prevent="insertSymbol(sym)"
                                                            class="w-8 h-8 rounded-lg border border-slate-200 bg-slate-50 hover:bg-blue-50 hover:border-[#1976D2] hover:text-[#0F295C] text-sm font-semibold transition cursor-pointer"
                                                            x-text="sym"></button>
                                                </template>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>

                            {{-- Tombol Sisipkan Rumus Visual --}}
                            <button type="button" @mousedown.prevent="openMathModalForQuestion()" data-testid="btn-insert-math"
                                    class="ml-auto inline-flex items-center gap-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 border border-blue-200 text-[#0F295C] px-3 h-8 text-xs font-bold transition cursor-pointer">
                                <span class="text-sm leading-none">&sum;</span>
                                <span>Sisipkan Rumus</span>
                            </button>
                        </div>

                        {{-- Sinkronisasi Livewire (deferred, tanpa lag saat mengetik) --}}
                        <textarea x-ref="wireInput" wire:model="question_text" class="hidden" aria-hidden="true" tabindex="-1"></textarea>

                        {{-- Area Ketik Visual (WYSIWYG) --}}
                        <div x-ref="editor"
                             contenteditable="true"
                             data-testid="input-question-text"
                             data-placeholder="Tulis pertanyaan soal di sini... Bisa langsung tempel dari Word, atau klik tombol 'Sisipkan Rumus' di atas untuk pecahan, akar, dan pangkat."
                             @input="syncToWire(); updateActiveFormats()"
                             @blur="saveSelection(); syncToWire()"
                             @keyup="saveSelection(); updateActiveFormats()"
                             @mouseup="saveSelection(); updateActiveFormats()"
                             @click="handleEditorClick($event)"
                             @paste="handlePaste($event)"
                             class="cbt-wysiwyg-editor cbt-rich-content px-3.5 py-3 text-sm text-slate-800 rounded-b-xl"></div>
                    </div>

                    <p class="text-[11px] text-slate-400 mt-1.5">
                        Tips: Anda bisa menyalin teks langsung dari Microsoft Word. Klik blok rumus berwarna biru di dalam kotak kapan saja untuk mengubah angkanya.
                    </p>
                    @error('question_text') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="lg:col-span-3 space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Poin Butir Soal *</label>
                        <input type="number" step="0.01" wire:model="points" data-testid="input-question-points"
                               class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm">
                        @error('points') <p class="text-xs text-red-600 mt-1" data-testid="error-question-points">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Gambar Soal (Opsional)</label>
                        <input type="file" wire:model="question_image" accept="image/*" data-testid="input-question-image"
                               class="w-full rounded-xl border border-slate-200 px-2.5 py-1.5 text-xs">
                        <p class="text-[11px] text-slate-400 mt-1">Ukuran otomatis diperkecil agar cepat dibuka saat ujian.</p>
                        @error('question_image') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        @if ($question_image)
                            <div class="mt-2 space-y-1.5">
                                <img src="{{ $question_image->temporaryUrl() }}" alt="Preview Gambar Soal" class="max-h-36 rounded-xl border border-slate-200 object-contain">
                                <button type="button" wire:click="clearQuestionImage" class="text-xs font-semibold text-red-600 hover:text-red-700 cursor-pointer">Hapus Gambar</button>
                            </div>
                        @elseif ($existing_question_image)
                            <div class="mt-2 space-y-1.5">
                                <img src="/storage/{{ $existing_question_image }}" alt="Gambar Soal Tersimpan" class="max-h-36 rounded-xl border border-slate-200 object-contain">
                                <button type="button" wire:click="clearQuestionImage" class="text-xs font-semibold text-red-600 hover:text-red-700 cursor-pointer">Hapus Gambar</button>
                            </div>
                        @endif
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
                                <div class="md:col-span-6 space-y-1">
                                    <div class="flex items-center gap-1.5">
                                        <input type="text" wire:model="options.{{ $idx }}.text" data-testid="input-opt-{{ $opt['id'] }}"
                                               placeholder="Tulis teks pilihan {{ $opt['id'] }}..."
                                               class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm">
                                        <button type="button"
                                                @click="openMathModalForField('options.{{ $idx }}.text')"
                                                title="Sisipkan Rumus ke Opsi {{ $opt['id'] }}"
                                                class="shrink-0 rounded-xl border border-blue-200 bg-blue-50 hover:bg-blue-100 text-[#0F295C] px-2.5 py-2 text-xs font-bold cursor-pointer">
                                            &sum;
                                        </button>
                                    </div>
                                    @if (str_contains((string) ($opt['text'] ?? ''), '$'))
                                        <div class="text-xs text-slate-700 bg-white border border-blue-100 rounded-lg px-2.5 py-1">
                                            <span class="text-[10px] font-bold text-slate-400 mr-1">Tampilan:</span>
                                            <span>{!! e($opt['text']) !!}</span>
                                        </div>
                                    @endif
                                </div>
                                <div class="md:col-span-3">
                                    <input type="file" wire:model="optionImages.{{ $idx }}" accept="image/*" class="w-full text-xs">
                                    @if (! empty($opt['image_url']) || isset($optionImages[$idx]))
                                        <div class="flex items-center justify-between gap-2 mt-1">
                                            <span class="text-[11px] text-emerald-600 truncate">Gambar terlampir</span>
                                            <button type="button" wire:click="removeOptionImage({{ $idx }})" class="text-[11px] font-semibold text-red-500 hover:text-red-700 cursor-pointer shrink-0">Hapus Gambar</button>
                                        </div>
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
                            <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-start rounded-xl border border-slate-200 p-3 bg-slate-50/50">
                                <div class="md:col-span-4 space-y-1">
                                    <label class="text-[11px] font-bold text-slate-500">Kiri ({{ $left['id'] }})</label>
                                    <div class="flex items-center gap-1">
                                        <input type="text" wire:model="leftItems.{{ $idx }}.text" data-testid="input-left-{{ $left['id'] }}"
                                               placeholder="Pernyataan kiri" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm">
                                        <button type="button" @click="openMathModalForField('leftItems.{{ $idx }}.text')" title="Sisipkan Rumus"
                                                class="shrink-0 rounded-xl border border-blue-200 bg-blue-50 hover:bg-blue-100 text-[#0F295C] px-2.5 py-2 text-xs font-bold cursor-pointer">&sum;</button>
                                    </div>
                                    @if (str_contains((string) ($left['text'] ?? ''), '$'))
                                        <div class="text-xs text-slate-700 bg-white border border-blue-100 rounded-lg px-2 py-1">{!! e($left['text']) !!}</div>
                                    @endif
                                </div>
                                <div class="md:col-span-4 space-y-1">
                                    <label class="text-[11px] font-bold text-slate-500">Kanan ({{ $rightItems[$idx]['id'] ?? '' }})</label>
                                    <div class="flex items-center gap-1">
                                        <input type="text" wire:model="rightItems.{{ $idx }}.text" data-testid="input-right-{{ $rightItems[$idx]['id'] ?? $idx }}"
                                               placeholder="Pilihan kanan" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm">
                                        <button type="button" @click="openMathModalForField('rightItems.{{ $idx }}.text')" title="Sisipkan Rumus"
                                                class="shrink-0 rounded-xl border border-blue-200 bg-blue-50 hover:bg-blue-100 text-[#0F295C] px-2.5 py-2 text-xs font-bold cursor-pointer">&sum;</button>
                                    </div>
                                    @if (str_contains((string) ($rightItems[$idx]['text'] ?? ''), '$'))
                                        <div class="text-xs text-slate-700 bg-white border border-blue-100 rounded-lg px-2 py-1">{!! e($rightItems[$idx]['text']) !!}</div>
                                    @endif
                                </div>
                                <div class="md:col-span-3">
                                    <label class="text-[11px] font-bold text-emerald-700">Kunci Pasangan {{ $left['id'] }}</label>
                                    <select wire:model="matchingPairs.{{ $left['id'] }}" data-testid="select-pair-{{ $left['id'] }}" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm mt-1">
                                        @foreach ($rightItems as $rOpt)
                                            <option value="{{ $rOpt['id'] }}">{{ $rOpt['id'] }}: {{ $rOpt['text'] ?: '...' }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="md:col-span-1 text-right pt-6">
                                    @if (count($leftItems) > 2)
                                        <button type="button" wire:click="removeMatchingRow({{ $idx }})" class="text-xs text-red-500 font-semibold cursor-pointer">Hapus</button>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @elseif ($blueprint->question_type === 'essay')
                <div class="pt-2 border-t border-slate-100 space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Jawaban Benar (Auto-Koreksi, Tidak Peka Huruf Besar/Kecil)
                        </label>
                        <input type="text" wire:model="essayExactAnswer" data-testid="input-essay-exact-answer"
                               placeholder="Contoh: arta (kosongkan jika hanya koreksi manual guru)"
                               class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm">
                        <p class="text-[11px] text-slate-500 mt-1">
                            Jika diisi, jawaban murid otomatis dinilai <strong>Benar / Salah</strong> tanpa membedakan huruf besar/kecil (misal <code>Arta</code> = <code>arta</code>). Guru tetap bisa melihat detail jawaban &amp; mengubah status Benar/Salah di menu <em>Nilai Murid</em> atau <em>Monitoring</em>.
                        </p>
                        @error('essayExactAnswer') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Rubrik / Pedoman Penskoran Guru <span class="font-normal text-slate-400">(Opsional jika Jawaban Benar di atas sudah diisi)</span>
                        </label>
                        <textarea wire:model="essayRubric" rows="3" data-testid="input-essay-rubric"
                                  placeholder="Tuliskan poin-poin kunci penilaian untuk membantu koreksi manual..."
                                  class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm"></textarea>
                        @error('essayRubric') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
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

        {{-- Modal Pembuat Rumus Matematika Visual (Tanpa Hafal Kode) --}}
        <div x-show="showMathModal" x-cloak
             @keydown.escape.window="showMathModal && closeMathModal()"
             class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 overflow-y-auto"
             data-testid="modal-math-builder">
            <div class="bg-white rounded-2xl max-w-2xl w-full shadow-2xl overflow-hidden my-6" @click.stop>
                <div class="cbt-hero-gradient text-white px-6 py-4 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-bold">Sisipkan Rumus Matematika</h3>
                        <p class="text-xs text-blue-100 mt-0.5">Isi kotak pembentuk rumus atau pilih contoh siap pakai — tidak perlu hafal kode rumus.</p>
                    </div>
                    <button type="button" @click="closeMathModal()" class="rounded-lg bg-white/15 hover:bg-white/25 px-3 py-1 text-xs font-semibold cursor-pointer">Tutup</button>
                </div>

                <div class="p-5 space-y-4 max-h-[78vh] overflow-y-auto">
                    {{-- Pratinjau Hasil Rumus --}}
                    <div class="rounded-xl bg-slate-50 border border-slate-200 p-4">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Tampilan Rumus untuk Murid</span>
                            <button type="button" x-show="mathLatex.trim() !== ''" @click="mathLatex = ''"
                                    class="text-xs font-semibold text-red-500 hover:text-red-700 cursor-pointer">Kosongkan</button>
                        </div>
                        <div class="min-h-[56px] flex items-center justify-center text-lg text-[#0F295C] overflow-x-auto py-1 no-katex"
                             x-html="renderedMathPreview"></div>
                    </div>

                    {{-- Tab Mode --}}
                    <div class="flex gap-2 border-b border-slate-200 pb-2">
                        <button type="button" @click="mathTab = 'builder'"
                                :class="mathTab === 'builder' ? 'bg-[#0F295C] text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                                class="rounded-lg px-3.5 py-1.5 text-xs font-bold transition cursor-pointer">
                            Isi Kotak (Mudah)
                        </button>
                        <button type="button" @click="mathTab = 'presets'"
                                :class="mathTab === 'presets' ? 'bg-[#0F295C] text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                                class="rounded-lg px-3.5 py-1.5 text-xs font-bold transition cursor-pointer">
                            Contoh Rumus Siap Pakai
                        </button>
                    </div>

                    {{-- Tab 1: Pembentuk Rumus Visual (Isi Kotak) --}}
                    <div x-show="mathTab === 'builder'" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        {{-- Pecahan --}}
                        <div class="rounded-xl border border-slate-200 p-3.5 bg-slate-50/50 space-y-2.5">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-[#0F295C]">Pecahan</span>
                                <button type="button" @click="applyFractionBuilder()" data-testid="btn-add-fraction"
                                        class="rounded-lg bg-[#1976D2] hover:bg-[#0D47A1] text-white px-2.5 py-1 text-[11px] font-bold cursor-pointer">+ Tambahkan</button>
                            </div>
                            <div class="flex flex-col items-center gap-1.5">
                                <input type="text" x-model="fracNum" placeholder="Pembilang (atas)" data-testid="input-frac-num"
                                       class="w-36 text-center rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs">
                                <div class="w-36 h-0.5 bg-slate-500"></div>
                                <input type="text" x-model="fracDen" placeholder="Penyebut (bawah)" data-testid="input-frac-den"
                                       class="w-36 text-center rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs">
                            </div>
                        </div>

                        {{-- Pangkat --}}
                        <div class="rounded-xl border border-slate-200 p-3.5 bg-slate-50/50 space-y-2.5">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-[#0F295C]">Pangkat</span>
                                <button type="button" @click="applyPowerBuilder()"
                                        class="rounded-lg bg-[#1976D2] hover:bg-[#0D47A1] text-white px-2.5 py-1 text-[11px] font-bold cursor-pointer">+ Tambahkan</button>
                            </div>
                            <div class="flex items-center justify-center gap-2 pt-2">
                                <input type="text" x-model="powBase" placeholder="Bilangan"
                                       class="w-24 text-center rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-sm">
                                <input type="text" x-model="powExp" placeholder="Pangkat"
                                       class="w-16 -mt-5 text-center rounded-lg border border-blue-200 bg-white px-2 py-1 text-xs">
                            </div>
                        </div>

                        {{-- Akar --}}
                        <div class="rounded-xl border border-slate-200 p-3.5 bg-slate-50/50 space-y-2.5">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-[#0F295C]">Akar</span>
                                <button type="button" @click="applyRootBuilder()"
                                        class="rounded-lg bg-[#1976D2] hover:bg-[#0D47A1] text-white px-2.5 py-1 text-[11px] font-bold cursor-pointer">+ Tambahkan</button>
                            </div>
                            <div class="flex items-center justify-center gap-1.5 pt-1">
                                <input type="text" x-model="rootDeg" placeholder="3 (ops)" title="Kosongkan untuk akar kuadrat"
                                       class="w-14 -mt-4 text-center rounded-lg border border-slate-200 bg-white px-1.5 py-1 text-[11px]">
                                <span class="text-xl font-bold text-slate-600">&radic;</span>
                                <input type="text" x-model="rootVal" placeholder="Isi akar"
                                       class="w-28 text-center rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-sm">
                            </div>
                        </div>

                        {{-- Logaritma --}}
                        <div class="rounded-xl border border-slate-200 p-3.5 bg-slate-50/50 space-y-2.5">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-[#0F295C]">Logaritma</span>
                                <button type="button" @click="applyLogBuilder()"
                                        class="rounded-lg bg-[#1976D2] hover:bg-[#0D47A1] text-white px-2.5 py-1 text-[11px] font-bold cursor-pointer">+ Tambahkan</button>
                            </div>
                            <div class="flex items-center justify-center gap-1.5 pt-1">
                                <span class="text-sm font-bold text-slate-700">log</span>
                                <input type="text" x-model="logBase" placeholder="Basis"
                                       class="w-14 mt-3 text-center rounded-lg border border-slate-200 bg-white px-1.5 py-1 text-[11px]">
                                <input type="text" x-model="logVal" placeholder="Nilai"
                                       class="w-24 text-center rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-sm">
                            </div>
                        </div>
                    </div>

                    {{-- Tab 2: Contoh Rumus Siap Pakai --}}
                    <div x-show="mathTab === 'presets'" class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                        <template x-for="preset in mathPresets" :key="preset.label">
                            <button type="button" @click="selectPreset(preset.latex)"
                                    class="rounded-xl border border-slate-200 hover:border-[#1976D2] hover:bg-blue-50/60 p-3 text-center transition cursor-pointer flex flex-col items-center justify-center gap-1.5">
                                <span class="text-[11px] font-semibold text-slate-500" x-text="preset.label"></span>
                                <span class="text-sm text-[#0F295C] no-katex" x-html="window.renderCbtLatexString(preset.latex, false)"></span>
                            </button>
                        </template>
                    </div>

                    {{-- Penyesuaian Angka / Operator --}}
                    <div class="pt-2 border-t border-slate-100 space-y-2">
                        <div class="flex flex-wrap items-center gap-1">
                            <span class="text-[11px] font-semibold text-slate-500 mr-1">Tambah Cepat:</span>
                            <template x-for="tok in quickMathTokens" :key="tok.label">
                                <button type="button" @click="appendMathSnippet(tok.snippet)"
                                        class="rounded-lg border border-slate-200 bg-slate-50 hover:bg-blue-50 hover:border-[#1976D2] px-2 py-1 text-[11px] font-semibold text-slate-700 cursor-pointer"
                                        x-text="tok.label"></button>
                            </template>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-500 mb-1">Ubah angka atau huruf rumus (opsional)</label>
                            <input type="text" x-model="mathLatex" data-testid="input-math-formula"
                                   placeholder="Hasil rumus akan muncul otomatis di sini..."
                                   class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs font-mono text-slate-700 focus:border-[#1976D2] outline-none">
                        </div>
                    </div>
                </div>

                <div class="px-5 py-3.5 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2">
                    <button type="button" @click="closeMathModal()" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-600 cursor-pointer">Batal</button>
                    <button type="button" @click="commitMath()" data-testid="btn-commit-math"
                            class="rounded-xl bg-[#1976D2] hover:bg-[#0D47A1] text-white px-4 py-2 text-xs font-bold shadow-sm cursor-pointer">
                        <span x-text="mathTarget.chipEl ? 'Perbarui Rumus' : (mathTarget.type === 'field' ? 'Sisipkan ke Pilihan' : 'Sisipkan ke Soal')"></span>
                    </button>
                </div>
            </div>
        </div>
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
                        <div class="text-sm text-slate-800 cbt-rich-content">{!! $q->question_text !!}</div>
                        @if ($q->question_type === 'essay')
                            <div class="space-y-1">
                                @if (! empty($q->answer_key_json['exact_answer']))
                                    <p class="text-xs text-blue-800 bg-blue-50 border border-blue-100 rounded-lg px-3 py-1.5">
                                        <strong>Kunci Jawaban (Auto-Koreksi):</strong> {{ $q->answer_key_json['exact_answer'] }} <span class="text-blue-600">(tidak peka huruf besar/kecil)</span>
                                    </p>
                                @endif
                                @if (! empty($q->answer_key_json['rubric']))
                                    <p class="text-xs text-emerald-700 bg-emerald-50 rounded-lg px-3 py-1.5">
                                        <strong>Rubrik:</strong> {{ $q->answer_key_json['rubric'] }}
                                    </p>
                                @endif
                            </div>
                        @endif
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                        <button type="button" wire:click="editQuestion({{ $q->id }})" class="rounded-lg bg-blue-50 text-[#1976D2] px-3 py-1.5 text-xs font-semibold cursor-pointer">Edit</button>
                        <button type="button" wire:click="deleteQuestion({{ $q->id }})" class="rounded-lg bg-red-50 text-red-600 px-3 py-1.5 text-xs font-semibold cursor-pointer">Hapus</button>
                    </div>
                </div>
            @empty
                <div class="p-10 text-center text-sm text-slate-400">Belum ada butir soal untuk jenis soal ini.</div>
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
                    <div class="text-sm text-slate-800 leading-relaxed border-b border-slate-100 pb-4 cbt-rich-content">
                        {!! $question_text ?: '<em class=\'text-slate-400\'>(Belum ada teks soal yang ditulis — isi pertanyaan & opsi pada form editor terlebih dahulu)</em>' !!}
                        @if ($question_image)
                            <div class="mt-3">
                                <img src="{{ $question_image->temporaryUrl() }}" alt="Preview Gambar Soal" class="max-h-72 rounded-xl border border-slate-200">
                            </div>
                        @elseif ($existing_question_image && ! str_contains((string) $question_text, $existing_question_image))
                            <div class="mt-3">
                                <img src="/storage/{{ $existing_question_image }}" alt="Gambar Soal" class="max-h-72 rounded-xl border border-slate-200">
                            </div>
                        @endif
                    </div>

                    @if (in_array($blueprint->question_type, ['pg', 'benar_salah']))
                        <div class="space-y-2.5">
                            @foreach ($options as $idx => $opt)
                                <label class="flex items-start gap-3 rounded-xl border border-slate-200 p-3 hover:border-[#1976D2] cursor-pointer">
                                    <input type="radio" name="preview_single" class="mt-1 text-[#1976D2]">
                                    <div class="text-sm">
                                        <span class="font-bold text-[#0F295C] mr-1">{{ $opt['id'] }}.</span>
                                        <span>{!! $opt['text'] ?: '...' !!}</span>
                                        @if (isset($optionImages[$idx]) && $optionImages[$idx])
                                            <img src="{{ $optionImages[$idx]->temporaryUrl() }}" alt="Opsi {{ $opt['id'] }}" class="mt-2 max-h-40 rounded-lg border">
                                        @elseif (! empty($opt['image_url']))
                                            <img src="/storage/{{ $opt['image_url'] }}" alt="Opsi {{ $opt['id'] }}" class="mt-2 max-h-40 rounded-lg border">
                                        @endif
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    @elseif ($blueprint->question_type === 'pg_kompleks')
                        <div class="space-y-2.5">
                            @foreach ($options as $idx => $opt)
                                <label class="flex items-start gap-3 rounded-xl border border-slate-200 p-3 hover:border-[#1976D2] cursor-pointer">
                                    <input type="checkbox" class="mt-1 rounded text-[#1976D2]">
                                    <div class="text-sm">
                                        <span class="font-bold text-[#0F295C] mr-1">{{ $opt['id'] }}.</span>
                                        <span>{!! $opt['text'] ?: '...' !!}</span>
                                        @if (isset($optionImages[$idx]) && $optionImages[$idx])
                                            <img src="{{ $optionImages[$idx]->temporaryUrl() }}" alt="Opsi {{ $opt['id'] }}" class="mt-2 max-h-40 rounded-lg border">
                                        @elseif (! empty($opt['image_url']))
                                            <img src="/storage/{{ $opt['image_url'] }}" alt="Opsi {{ $opt['id'] }}" class="mt-2 max-h-40 rounded-lg border">
                                        @endif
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
                        <div class="space-y-3" x-data="{ previewEssayText: '', expectedEssayKey: @js(trim($essayExactAnswer)) }">
                            <textarea rows="4" x-model="previewEssayText" placeholder="Area jawaban uraian murid (coba ketik untuk menguji auto-koreksi)..."
                                      class="w-full rounded-xl border border-slate-200 p-3 text-sm"></textarea>
                            @if (trim($essayExactAnswer) !== '')
                                <div class="rounded-xl bg-slate-50 border border-slate-200 px-3.5 py-2.5 text-xs flex flex-wrap items-center justify-between gap-2">
                                    <span>Kunci Auto-Koreksi: <strong class="text-[#0F295C]">{{ $essayExactAnswer }}</strong> (case-insensitive)</span>
                                    <template x-if="previewEssayText.trim() !== ''">
                                        <span :class="previewEssayText.trim().replace(/\s+/g, ' ').toLowerCase() === expectedEssayKey.trim().replace(/\s+/g, ' ').toLowerCase()
                                                ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700'"
                                              class="inline-flex rounded-full px-2.5 py-0.5 font-bold"
                                              x-text="previewEssayText.trim().replace(/\s+/g, ' ').toLowerCase() === expectedEssayKey.trim().replace(/\s+/g, ' ').toLowerCase() ? 'Simulasi: Benar (Otomatis)' : 'Simulasi: Salah'">
                                        </span>
                                    </template>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>
