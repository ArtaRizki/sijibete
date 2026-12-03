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
    <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-100">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-base font-bold text-slate-800">Tambah Jenis Soal (Blueprint)</h2>
            <span class="text-xs font-semibold {{ $totalWeight >= 100 ? 'text-emerald-600' : 'text-[#1976D2]' }}">
                Sisa Bobot: {{ max(0, 100 - $totalWeight) }} poin
            </span>
        </div>

        <form wire:submit="addBlueprint" class="grid grid-cols-1 md:grid-cols-5 gap-4 items-start">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Jenis Soal *</label>
                <select wire:model="question_type" data-testid="select-bp-type" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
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
                <label class="block text-xs font-semibold text-slate-700 mb-1">Mode Skoring *</label>
                <select wire:model="scoring_mode" data-testid="select-bp-scoring" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    <option value="partial">Partial (Parsial)</option>
                    <option value="exact">Exact (Harus Persis)</option>
                </select>
            </div>

            <div class="pt-5">
                <button type="submit" data-testid="btn-add-blueprint"
                        class="w-full rounded-xl bg-[#1976D2] hover:bg-[#0D47A1] text-white font-semibold text-sm py-2.5 transition cursor-pointer">
                    + Tambah Jenis
                </button>
            </div>
        </form>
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
                        <th class="px-5 py-3.5 text-center">Mode Skoring</th>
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
                            <td class="px-5 py-3.5 text-center text-xs uppercase font-semibold text-slate-600">{{ $bp->scoring_mode }}</td>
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
