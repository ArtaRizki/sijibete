<div class="space-y-6">
    <div class="cbt-hero-gradient rounded-2xl p-6 text-white shadow-md flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold">Buat Soal — Paket &amp; Penugasan Saya</h1>
            <p class="text-sm text-blue-100 mt-1">Buat paket soal baru dengan jenis ujian, nama, deskripsi, dan instruksi, atau pilih penugasan yang sudah ada.</p>
        </div>
        <button type="button" wire:click="$toggle('showCreateForm')"
                class="shrink-0 rounded-xl bg-white text-[#0F295C] hover:bg-blue-50 font-bold text-sm px-4 py-2.5 shadow-sm transition cursor-pointer">
            {{ $showCreateForm ? 'Tutup Form' : '+ Buat Paket Soal Baru' }}
        </button>
    </div>

    @if (session()->has('success'))
        <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-700 font-medium">
            {{ session('success') }}
        </div>
    @endif

    @if ($showCreateForm)
        <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-100">
            <h2 class="text-base font-bold text-[#0F295C] mb-4">Buat Paket Soal Baru</h2>
            <form wire:submit="createAssignment" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Jenis Ujian *</label>
                        <select wire:model="exam_period_name" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                            <option value="">-- Pilih Jenis Ujian --</option>
                            @foreach ($examTypeOptions as $epName)
                                <option value="{{ $epName }}">{{ $epName }}</option>
                            @endforeach
                        </select>
                        @error('exam_period_name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Mata Pelajaran *</label>
                        <select wire:model="subject_name" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                            <option value="">-- Pilih Mata Pelajaran --</option>
                            @foreach ($subjectOptions as $subName)
                                <option value="{{ $subName }}">{{ $subName }}</option>
                            @endforeach
                        </select>
                        @error('subject_name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kelas *</label>
                        <select wire:model="class_grade" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                            <option value="">-- Pilih Kelas --</option>
                            @foreach ($classOptions as $clsGrade)
                                <option value="{{ $clsGrade }}">Kelas {{ $clsGrade }}</option>
                            @endforeach
                        </select>
                        @error('class_grade') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama / Judul Paket Soal *</label>
                    <input type="text" wire:model="title" placeholder="Contoh: PTS Bahasa Indonesia Semester Ganjil" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    @error('title') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Deskripsi</label>
                        <textarea wire:model="description" rows="3" placeholder="Deskripsi singkat materi atau cakupan soal..." class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"></textarea>
                        @error('description') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Instruksi Ujian</label>
                        <textarea wire:model="instructions" rows="3" placeholder="Petunjuk pengerjaan untuk peserta ujian..." class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"></textarea>
                        @error('instructions') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="flex justify-end gap-2">
                    <button type="button" wire:click="$set('showCreateForm', false)" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 cursor-pointer">Batal</button>
                    <button type="submit" class="rounded-xl bg-[#1976D2] hover:bg-[#0D47A1] text-white px-5 py-2 text-sm font-semibold cursor-pointer">Simpan Paket Soal</button>
                </div>
            </form>
        </div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        @forelse ($assignments as $assignment)
            <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-100 flex flex-col justify-between gap-4" data-testid="assignment-card-{{ $assignment->id }}">
                <div>
                    <div class="flex items-center justify-between gap-2 mb-2">
                        <span class="inline-flex rounded-full bg-blue-50 text-[#1976D2] px-2.5 py-0.5 text-xs font-bold">
                            {{ $assignment->examPeriod?->name }}
                        </span>
                        <span class="text-xs font-semibold text-slate-500">Kelas {{ $assignment->schoolClass?->full_name }}</span>
                    </div>
                    <h2 class="text-lg font-bold text-[#0F295C]">{{ $assignment->subject?->name }}</h2>
                    <p class="text-xs font-semibold text-slate-700 mt-1">{{ $assignment->questionBank?->title }}</p>
                    @if ($assignment->questionBank?->description)
                        <p class="text-xs text-slate-500 mt-1 line-clamp-2">{{ $assignment->questionBank->description }}</p>
                    @endif
                    @if ($assignment->questionBank?->instructions)
                        <p class="text-[11px] text-slate-400 mt-1 italic line-clamp-2">Instruksi: {{ $assignment->questionBank->instructions }}</p>
                    @endif
                    <p class="text-xs text-slate-600 mt-3">Blueprint tersusun: <strong>{{ $assignment->blueprints_count }}</strong> jenis soal</p>
                </div>
                <a href="{{ route('guru.questions.blueprints', $assignment->id) }}"
                   data-testid="btn-open-assignment-{{ $assignment->id }}"
                   class="w-full inline-flex items-center justify-center rounded-xl bg-[#1976D2] hover:bg-[#0D47A1] text-white font-semibold text-sm py-2.5 transition">
                    Kelola Blueprint &amp; Soal &rarr;
                </a>
            </div>
        @empty
            <div class="md:col-span-2 lg:col-span-3 bg-white rounded-2xl p-10 text-center text-slate-400 border border-slate-100">
                Belum ada penugasan pembuatan soal aktif untuk Anda. Hubungi Admin Sekolah melalui menu Petugas Soal.
            </div>
        @endforelse
    </div>
</div>
