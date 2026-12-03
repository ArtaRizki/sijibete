<div class="space-y-6">
    <div class="cbt-hero-gradient rounded-2xl p-6 text-white shadow-md flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold">Pantauan Bank Soal Lintas Sekolah</h1>
            <p class="text-sm text-blue-100 mt-1">Tampilan read-only seluruh bank soal aktif dari setiap sekolah terdaftar.</p>
        </div>
        <a href="{{ route('super-admin.dashboard') }}" class="rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 px-4 py-2 text-sm font-semibold text-white transition">
            &larr; Kembali ke Dashboard
        </a>
    </div>

    <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-100 grid grid-cols-1 md:grid-cols-3 gap-4">
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Filter Sekolah</label>
            <select wire:model.live="schoolFilter" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                <option value="">Semua Sekolah</option>
                @foreach ($schools as $school)
                    <option value="{{ $school->id }}">{{ $school->name }} ({{ $school->npsn }})</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Filter Mata Pelajaran</label>
            <select wire:model.live="subjectFilter" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                <option value="">Semua Mata Pelajaran</option>
                @foreach ($subjects as $subject)
                    <option value="{{ $subject->id }}">{{ $subject->name }} ({{ $subject->code }})</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Cari Judul / Tingkat</label>
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari bank soal..."
                   class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
        </div>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500 font-semibold">
                    <tr>
                        <th class="px-5 py-3.5">Sekolah</th>
                        <th class="px-5 py-3.5">Judul Bank Soal</th>
                        <th class="px-5 py-3.5">Mapel</th>
                        <th class="px-5 py-3.5">Tingkat</th>
                        <th class="px-5 py-3.5">Pembuat</th>
                        <th class="px-5 py-3.5 text-center">Jumlah Butir</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($banks as $bank)
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-5 py-3.5 font-semibold text-slate-700">{{ $bank->school?->name ?? '-' }}</td>
                            <td class="px-5 py-3.5 font-semibold text-[#0F295C]">{{ $bank->title }}</td>
                            <td class="px-5 py-3.5">{{ $bank->subject?->name ?? '-' }}</td>
                            <td class="px-5 py-3.5">Tingkat {{ $bank->grade_level }}</td>
                            <td class="px-5 py-3.5 text-slate-600">{{ $bank->creator?->name ?? '-' }}</td>
                            <td class="px-5 py-3.5 text-center">
                                <span class="inline-flex rounded-full bg-blue-50 text-[#1976D2] px-2.5 py-0.5 text-xs font-bold">{{ $bank->questions_count }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-slate-400">Belum ada bank soal lintas sekolah.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-5 py-3 border-t border-slate-100">
            {{ $banks->links() }}
        </div>
    </div>
</div>
