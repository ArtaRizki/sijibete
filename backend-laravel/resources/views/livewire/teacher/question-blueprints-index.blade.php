<div class="space-y-6">
    <div class="cbt-hero-gradient rounded-2xl p-6 text-white shadow-md flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <span class="inline-flex rounded-full bg-white/15 px-3 py-0.5 text-xs font-semibold">
                {{ $assignment->examPeriod?->name }} &bull; Kelas {{ $assignment->schoolClass?->full_name }}
            </span>
            <h1 class="text-xl sm:text-2xl font-bold mt-2">Blueprint Soal: {{ $assignment->subject?->name }}</h1>
            <p class="text-sm text-blue-100 mt-1">Bank Soal: {{ $assignment->questionBank?->title }} &bull; Total Bobot Terpakai: <strong>{{ number_format($totalWeight, 0) }} / 100</strong></p>
        </div>
        <a href="{{ route('guru.questions') }}" class="rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 px-4 py-2.5 text-sm font-semibold text-white shrink-0">
            &larr; Kembali
        </a>
    </div>

    @if (session()->has('success'))
        <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-700 font-medium" data-testid="flash-success">
            {{ session('success') }}
        </div>
    @endif

    {{-- Form Tambah Blueprint --}}
    <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-100 space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="text-base font-bold text-slate-800">{{ $editingBlueprintId ? 'Edit Jenis Soal (Blueprint)' : 'Tambah Jenis Soal (Blueprint)' }}</h2>
            <span class="text-xs font-semibold {{ $totalWeight >= 100 ? 'text-emerald-600' : 'text-[#1976D2]' }}">
                Sisa Bobot: {{ max(0, 100 - $totalWeight) }} poin
            </span>
        </div>

        <form wire:submit="addBlueprint" class="grid grid-cols-1 md:grid-cols-5 gap-4 items-start">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Jenis Soal *</label>
                <select wire:model.live="question_type" data-testid="select-bp-type" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    @foreach ($typeLabels as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Jumlah Soal *</label>
                <input type="number" wire:model="target_count" data-testid="input-bp-count" min="1" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                @error('target_count') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Bobot Nilai (Maks Total 100) *</label>
                <input type="number" step="0.01" wire:model="weight_score" data-testid="input-bp-weight" min="1" max="100" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                @error('weight_score') <p class="text-xs text-red-600 mt-1" data-testid="error-bp-weight">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Cara Penilaian *</label>
                @if ($supportsScoringChoice)
                    <select wire:model.live="scoring_mode" data-testid="select-bp-scoring" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                        <option value="partial">Nilai Sebagian (Parsial)</option>
                        <option value="exact">Harus Benar Semua</option>
                    </select>
                @else
                    <div class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-600 font-medium">
                        {{ \App\Livewire\Teacher\QuestionBlueprintsIndex::scoringModeLabel($question_type, $scoring_mode) }}
                    </div>
                @endif
            </div>

            <div class="pt-5 flex gap-2">
                @if ($editingBlueprintId)
                    <button type="button" wire:click="cancelEditBlueprint"
                            class="rounded-xl border border-slate-200 px-3 py-2.5 text-xs font-semibold text-slate-600 cursor-pointer">
                        Batal
                    </button>
                @endif
                <button type="submit" data-testid="btn-add-blueprint"
                        class="w-full rounded-xl bg-[#1976D2] hover:bg-[#0D47A1] text-white font-semibold text-sm py-2.5 transition cursor-pointer">
                    {{ $editingBlueprintId ? 'Simpan' : '+ Tambah Jenis' }}
                </button>
            </div>
        </form>

        {{-- Keterangan Singkat Cara Penilaian --}}
        <div class="rounded-xl bg-blue-50/70 border border-blue-100 px-3.5 py-2.5 text-xs text-slate-700">
            @if ($question_type === 'essay')
                <strong>Koreksi Manual Guru:</strong> Jawaban uraian murid dibaca dan diberi skor secara manual oleh guru di menu <em>Koreksi Essay</em>.
            @elseif (in_array($question_type, ['pg', 'benar_salah'], true))
                <strong>Otomatis (Benar / Salah):</strong> Murid mendapat poin penuh jika memilih jawaban benar, dan 0 jika salah.
            @elseif ($scoring_mode === 'exact')
                <strong>Harus Benar Semua:</strong> Murid hanya mendapat poin penuh jika seluruh pilihan/pasangan 100% tepat; salah atau kurang satu saja bernilai 0.
            @else
                <strong>Nilai Sebagian (Parsial):</strong> Murid tetap mendapat poin proporsional sesuai jumlah jawaban/pasangan yang benar (pada PG Kompleks, pilihan salah mengurangi skor agar tidak asal mencentang semua).
            @endif
        </div>
    </div>

    {{-- Tabel Blueprint --}}
    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
        <div class="p-5 border-b border-slate-100">
            <h2 class="text-base font-bold text-slate-800">Daftar Blueprint Soal</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500 font-semibold">
                    <tr>
                        <th class="px-5 py-3.5">Jenis Soal</th>
                        <th class="px-5 py-3.5 text-center">Cara Penilaian</th>
                        <th class="px-5 py-3.5 text-center">Jumlah Soal</th>
                        <th class="px-5 py-3.5 text-center">Soal Dibuat</th>
                        <th class="px-5 py-3.5 text-center">Nilai (Terpakai / Bobot)</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($blueprints as $bp)
                        <tr class="hover:bg-slate-50/60" data-testid="blueprint-row-{{ $bp->question_type }}">
                            <td class="px-5 py-3.5 font-bold text-[#0F295C]">{{ $typeLabels[$bp->question_type] ?? $bp->question_type }}</td>
                            <td class="px-5 py-3.5 text-center">
                                <span class="inline-flex rounded-full bg-slate-100 text-slate-700 px-2.5 py-0.5 text-xs font-semibold">
                                    {{ \App\Livewire\Teacher\QuestionBlueprintsIndex::scoringModeLabel($bp->question_type, (string) $bp->scoring_mode) }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-center font-semibold">{{ $bp->target_count }}</td>
                            <td class="px-5 py-3.5 text-center">
                                <span class="inline-flex rounded-full {{ $bp->questions_count >= $bp->target_count ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }} px-2.5 py-0.5 text-xs font-bold">
                                    {{ $bp->questions_count }} / {{ $bp->target_count }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-center font-semibold text-slate-700">
                                {{ number_format((float) ($bp->questions_sum_points ?? 0), 1) }} / {{ number_format((float) $bp->weight_score, 1) }}
                            </td>
                            <td class="px-5 py-3.5 text-right space-x-1.5 whitespace-nowrap">
                                <a href="{{ route('guru.questions.editor', [$assignment->id, $bp->id]) }}"
                                   data-testid="btn-buat-soal-{{ $bp->question_type }}"
                                   class="inline-flex rounded-lg bg-[#1976D2] hover:bg-[#0D47A1] text-white px-3 py-1.5 text-xs font-semibold">
                                    Buat Soal
                                </a>
                                <button type="button" wire:click="editBlueprint({{ $bp->id }})" class="rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200 px-2.5 py-1.5 text-xs font-semibold cursor-pointer">
                                    Edit
                                </button>
                                <button type="button" wire:click="deleteBlueprint({{ $bp->id }})" class="rounded-lg bg-red-50 text-red-600 hover:bg-red-100 px-2.5 py-1.5 text-xs font-semibold cursor-pointer">
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-slate-400">Belum ada blueprint jenis soal. Tambahkan minimal satu jenis di form atas.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
