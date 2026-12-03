<div class="space-y-6">
    {{-- Hero Banner --}}
    <div class="cbt-hero-gradient rounded-2xl p-6 sm:p-8 text-white shadow-lg shadow-blue-900/15">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-xs font-semibold text-blue-50">
                    NPSN: {{ auth()->user()->school?->npsn ?? '-' }} &bull;
                    TA Aktif: {{ $activeAcademicYear ? $activeAcademicYear->name . ' (' . ucfirst($activeAcademicYear->semester) . ')' : 'Belum Diaktifkan' }}
                </span>
                <h1 class="text-2xl sm:text-3xl font-bold mt-3">Dashboard Admin Sekolah</h1>
                <p class="text-sm text-blue-100 mt-1">
                    {{ auth()->user()->school?->name ?? 'Sekolah CBT' }} — Kelola master data akademik dan operasional ujian sekolah Anda.
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.teachers') }}" class="rounded-xl bg-white text-[#0D47A1] hover:bg-blue-50 font-semibold text-sm px-4 py-2.5 shadow-sm transition">
                    Kelola Guru
                </a>
                <a href="{{ route('admin.classes') }}" class="rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-white font-semibold text-sm px-4 py-2.5 transition">
                    Kelola Kelas
                </a>
            </div>
        </div>
    </div>

    {{-- Kartu Ringkasan Sekolah --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
        <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-100">
            <p class="text-xs font-semibold text-slate-500">Guru Aktif</p>
            <p class="text-2xl font-bold text-[#0F295C] mt-1">{{ $totalTeachers }}</p>
            <p class="text-[11px] text-slate-400 mt-1">Pengajar &amp; wali kelas</p>
        </div>
        <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-100">
            <p class="text-xs font-semibold text-slate-500">Kelas Aktif</p>
            <p class="text-2xl font-bold text-[#0F295C] mt-1">{{ $totalClasses }}</p>
            <p class="text-[11px] text-slate-400 mt-1">Rombel tahun ajaran aktif</p>
        </div>
        <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-100">
            <p class="text-xs font-semibold text-slate-500">Murid Aktif</p>
            <p class="text-2xl font-bold text-emerald-600 mt-1">{{ $totalStudents }}</p>
            <p class="text-[11px] text-slate-400 mt-1">Terdaftar di sekolah ini</p>
        </div>
        <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-100">
            <p class="text-xs font-semibold text-slate-500">Jadwal Hari Ini</p>
            <p class="text-2xl font-bold text-[#1976D2] mt-1">{{ $todaySchedulesCount }}</p>
            <p class="text-[11px] text-slate-400 mt-1">{{ $totalSubjects }} mapel tersedia</p>
        </div>
        <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-100">
            <p class="text-xs font-semibold text-slate-500">Sesi Bermasalah</p>
            <p class="text-2xl font-bold text-red-600 mt-1">{{ $problematicSessionsCount }}</p>
            <p class="text-[11px] text-red-400 mt-1">Perlu perhatian pengawas</p>
        </div>
    </div>

    {{-- Shortcut Master Data --}}
    <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-100">
        <h2 class="text-base font-bold text-slate-800 mb-4">Alur Cepat Penyiapan Master Data</h2>
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 text-sm">
            <a href="{{ route('admin.academic-years') }}" class="rounded-xl border border-slate-200 hover:border-[#1976D2] hover:bg-blue-50/40 p-4 transition">
                <p class="text-xs font-bold text-[#1976D2]">Langkah 1</p>
                <p class="font-bold text-slate-800 mt-1">Tahun Ajaran</p>
                <p class="text-xs text-slate-500 mt-1">Aktifkan semester berjalan.</p>
            </a>
            <a href="{{ route('admin.subjects') }}" class="rounded-xl border border-slate-200 hover:border-[#1976D2] hover:bg-blue-50/40 p-4 transition">
                <p class="text-xs font-bold text-[#1976D2]">Langkah 2</p>
                <p class="font-bold text-slate-800 mt-1">Mata Pelajaran</p>
                <p class="text-xs text-slate-500 mt-1">Atur kode, nama &amp; KKM default.</p>
            </a>
            <a href="{{ route('admin.teachers') }}" class="rounded-xl border border-slate-200 hover:border-[#1976D2] hover:bg-blue-50/40 p-4 transition">
                <p class="text-xs font-bold text-[#1976D2]">Langkah 3</p>
                <p class="font-bold text-slate-800 mt-1">Data Guru</p>
                <p class="text-xs text-slate-500 mt-1">Tambah akun &amp; reset password.</p>
            </a>
            <a href="{{ route('admin.classes') }}" class="rounded-xl border border-slate-200 hover:border-[#1976D2] hover:bg-blue-50/40 p-4 transition">
                <p class="text-xs font-bold text-[#1976D2]">Langkah 4</p>
                <p class="font-bold text-slate-800 mt-1">Data Kelas</p>
                <p class="text-xs text-slate-500 mt-1">Tingkat I-XII &amp; penetapan wali kelas.</p>
            </a>
        </div>
    </div>
</div>
