<div class="space-y-6">
    <div class="cbt-hero-gradient rounded-2xl p-6 sm:p-8 text-white shadow-lg shadow-blue-900/15">
        <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-xs font-semibold text-blue-50">
            {{ auth()->user()->school?->name ?? 'Sekolah CBT' }}
        </span>
        <h1 class="text-2xl sm:text-3xl font-bold mt-3">Selamat Datang, {{ auth()->user()->name }}</h1>
        <p class="text-sm text-blue-100 mt-1">
            Kelola penugasan soal, jadwal mengawas ujian, serta data murid kelas binaan Anda.
        </p>
        @if ($homeroomClasses->isNotEmpty())
            <div class="mt-4">
                <a href="{{ route('guru.walikelas.students') }}" class="inline-flex items-center gap-2 rounded-xl bg-white text-[#0D47A1] hover:bg-blue-50 font-semibold text-sm px-4 py-2.5 shadow-sm transition">
                    Kelola Data Murid Wali Kelas
                </a>
            </div>
        @endif
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-100">
            <p class="text-xs font-semibold text-slate-500">Penugasan Buat Soal</p>
            <p class="text-2xl font-bold text-[#0F295C] mt-1">{{ $assignmentCount }}</p>
            <p class="text-[11px] text-slate-400 mt-1">Aktif ditugaskan</p>
        </div>
        <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-100">
            <p class="text-xs font-semibold text-slate-500">Jadwal Mengawas</p>
            <p class="text-2xl font-bold text-[#1976D2] mt-1">{{ $proctorScheduleCount }}</p>
            <p class="text-[11px] text-slate-400 mt-1">Sebagai pengawas ruang</p>
        </div>
        <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-100">
            <p class="text-xs font-semibold text-slate-500">Murid Kelas Binaan</p>
            <p class="text-2xl font-bold text-emerald-600 mt-1">{{ $homeroomStudentCount }}</p>
            <p class="text-[11px] text-slate-400 mt-1">
                @if ($homeroomClasses->isNotEmpty())
                    Wali Kelas: {{ $homeroomClasses->pluck('full_name')->join(', ') }}
                @else
                    Bukan wali kelas pada TA aktif
                @endif
            </p>
        </div>
    </div>
</div>
