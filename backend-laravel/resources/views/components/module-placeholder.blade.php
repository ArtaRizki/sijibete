@component('layouts.panel', ['title' => $title ?? 'Modul', 'breadcrumb' => $title ?? 'Modul'])
    <div class="cbt-hero-gradient rounded-2xl p-6 text-white shadow-md mb-6">
        <h1 class="text-xl sm:text-2xl font-bold">{{ $title ?? 'Modul CBT Sekolah' }}</h1>
        <p class="text-sm text-blue-100 mt-1">{{ $description ?? 'Modul ini akan dilengkapi pada fase pengembangan berikutnya.' }}</p>
    </div>

    <div class="bg-white rounded-2xl p-8 shadow-sm border border-slate-100 text-center">
        <div class="w-12 h-12 rounded-2xl bg-blue-50 text-[#1976D2] mx-auto flex items-center justify-center mb-3">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
        </div>
        <h2 class="text-base font-bold text-slate-800">Siap di {{ $phase ?? 'Fase Berikutnya' }}</h2>
        <p class="text-sm text-slate-500 mt-1 max-w-md mx-auto">
            Navigasi dan hak akses role sudah aktif. Fungsionalitas lengkap halaman ini dijadwalkan pada {{ $phase ?? 'fase selanjutnya' }}.
        </p>
    </div>
@endcomponent
