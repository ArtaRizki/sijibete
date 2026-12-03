<div class="space-y-6">
    <div class="cbt-hero-gradient rounded-2xl p-6 text-white shadow-md">
        <h1 class="text-xl sm:text-2xl font-bold">Buat Soal — Penugasan Saya</h1>
        <p class="text-sm text-blue-100 mt-1">Pilih penugasan aktif dari Admin Sekolah untuk menyusun Blueprint dan butir soal (5 tipe soal).</p>
    </div>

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
                    <p class="text-xs text-slate-500 mt-1">{{ $assignment->questionBank?->title }}</p>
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
