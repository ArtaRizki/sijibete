<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk — CBT Sekolah</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F4F7FC] flex items-center justify-center p-4 sm:p-6">
    <div class="w-full max-w-4xl bg-white rounded-3xl shadow-xl shadow-slate-900/10 overflow-hidden grid grid-cols-1 md:grid-cols-12 border border-slate-100">
        {{-- Panel Kiri: Gradasi Biru --}}
        <div class="md:col-span-5 cbt-hero-gradient text-white p-8 sm:p-10 flex flex-col justify-between relative overflow-hidden">
            <div class="absolute -top-12 -right-12 w-48 h-48 rounded-full bg-white/10 blur-2xl"></div>
            <div class="absolute -bottom-16 -left-16 w-56 h-56 rounded-full bg-sky-300/15 blur-2xl"></div>

            <div class="relative z-10">
                <div class="flex items-center gap-3 mb-8">
                    <div class="w-11 h-11 rounded-2xl bg-white/20 backdrop-blur flex items-center justify-center border border-white/25 shadow-sm">
                        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 14l9-5-9-5-9 5 9 5z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 14l6.16-3.422A12.083 12.083 0 0119 16.5c0 1.25-3.134 2.5-7 2.5s-7-1.25-7-2.5c0-2.094.294-4.12.84-5.922L12 14z"/>
                        </svg>
                    </div>
                    <div>
                        <p class="text-xs uppercase tracking-widest text-blue-100 font-semibold">Platform Ujian Digital</p>
                        <h2 class="text-lg font-bold leading-tight">CBT Sekolah</h2>
                    </div>
                </div>

                <h1 class="text-2xl sm:text-3xl font-bold leading-snug mb-3">
                    Selamat Datang di Sistem CBT Sekolah
                </h1>
                <p class="text-sm text-blue-100 leading-relaxed">
                    Kelola ujian berbasis komputer multi-sekolah secara aman, terstruktur, dan real-time untuk Super Admin, Admin Sekolah, Guru, serta Peserta Didik.
                </p>
            </div>

            {{-- Ilustrasi Vektor Ringan --}}
            <div class="relative z-10 mt-8">
                <div class="bg-white/10 backdrop-blur-sm border border-white/20 rounded-2xl p-4">
                    <svg viewBox="0 0 260 115" class="w-full h-28" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <rect x="12" y="14" width="150" height="88" rx="12" fill="white" fill-opacity="0.16" stroke="white" stroke-opacity="0.35" stroke-width="1.5"/>
                        <rect x="24" y="28" width="76" height="8" rx="4" fill="white" fill-opacity="0.75"/>
                        <rect x="24" y="44" width="124" height="6" rx="3" fill="white" fill-opacity="0.4"/>
                        <rect x="24" y="58" width="106" height="6" rx="3" fill="white" fill-opacity="0.4"/>
                        <rect x="24" y="76" width="52" height="14" rx="7" fill="#4ADE80" fill-opacity="0.9"/>
                        <rect x="84" y="76" width="44" height="14" rx="7" fill="white" fill-opacity="0.28"/>
                        <rect x="176" y="24" width="72" height="78" rx="12" fill="white" fill-opacity="0.18" stroke="white" stroke-opacity="0.35" stroke-width="1.5"/>
                        <circle cx="212" cy="50" r="14" fill="white" fill-opacity="0.85"/>
                        <path d="M206 50L210 54L219 45" stroke="#0D47A1" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                        <rect x="190" y="74" width="44" height="6" rx="3" fill="white" fill-opacity="0.65"/>
                        <rect x="196" y="85" width="32" height="5" rx="2.5" fill="white" fill-opacity="0.35"/>
                    </svg>
                    <div class="flex items-center justify-between text-xs text-blue-100 mt-2">
                        <span>Multi-Tenant NPSN</span>
                        <span>Anti-Contek &amp; Real-time</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Panel Kanan: Form Login --}}
        <div class="md:col-span-7 p-8 sm:p-10 flex flex-col justify-center">
            <div class="mb-6">
                <h2 class="text-2xl font-bold text-slate-800">Masuk ke Akun Anda</h2>
                <p class="text-sm text-slate-500 mt-1">Gunakan email dan password yang terdaftar oleh sekolah atau administrator.</p>
            </div>

            @if (session('status'))
                <div class="mb-4 rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-700" role="alert">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-4 rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-700" role="alert" data-testid="login-error">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="email" class="block text-sm font-semibold text-slate-700 mb-1.5">Email</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email') }}"
                        required
                        autofocus
                        placeholder="contoh@cbt.local"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-2.5 text-sm text-slate-800 focus:bg-white focus:border-[#1976D2] focus:ring-2 focus:ring-[#1976D2]/20 outline-none transition"
                    >
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="password" class="block text-sm font-semibold text-slate-700">Password</label>
                        <button
                            type="button"
                            id="btn-forgot-password"
                            class="text-xs font-semibold text-[#1976D2] hover:text-[#0D47A1] transition cursor-pointer"
                        >
                            Lupa Password?
                        </button>
                    </div>
                    <div class="relative">
                        <input
                            id="password"
                            name="password"
                            type="password"
                            required
                            placeholder="Masukkan password"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-2.5 pr-11 text-sm text-slate-800 focus:bg-white focus:border-[#1976D2] focus:ring-2 focus:ring-[#1976D2]/20 outline-none transition"
                        >
                        <button
                            type="button"
                            id="btn-toggle-password"
                            aria-label="Tampilkan atau sembunyikan password"
                            class="absolute inset-y-0 right-0 px-3.5 flex items-center text-slate-400 hover:text-slate-600 cursor-pointer"
                        >
                            <svg id="icon-eye-open" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                            <svg id="icon-eye-closed" class="w-5 h-5 hidden" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 012.228-3.592M6.223 6.223A9.956 9.956 0 0112 5c4.478 0 8.268 2.943 9.543 7a9.978 9.978 0 01-4.132 5.411M3 3l18 18"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="flex items-center justify-between pt-1">
                    <label class="inline-flex items-center gap-2 text-xs text-slate-600 cursor-pointer">
                        <input type="checkbox" name="remember" class="rounded border-slate-300 text-[#1976D2] focus:ring-[#1976D2]">
                        <span>Ingat saya di perangkat ini</span>
                    </label>
                </div>

                <button
                    type="submit"
                    data-testid="btn-login-submit"
                    class="w-full rounded-xl bg-[#1976D2] hover:bg-[#0D47A1] text-white font-semibold py-2.5 px-4 text-sm shadow-md shadow-blue-600/20 transition cursor-pointer"
                >
                    Masuk ke Sistem
                </button>
            </form>

            {{-- Pembatas Dekoratif --}}
            <div class="relative my-6">
                <div class="absolute inset-0 flex items-center">
                    <div class="w-full border-t border-slate-200"></div>
                </div>
                <div class="relative flex justify-center text-xs">
                    <span class="bg-white px-3 text-slate-400 font-medium">Atau masuk sebagai peserta ujian</span>
                </div>
            </div>

            <a
                href="{{ route('student.exam.entry') }}"
                data-testid="btn-student-entry"
                class="w-full inline-flex items-center justify-center gap-2 rounded-xl border-2 border-[#1976D2]/25 bg-[#F4F7FC] hover:bg-blue-50 text-[#0F295C] font-semibold py-2.5 px-4 text-sm transition"
            >
                <svg class="w-4 h-4 text-[#1976D2]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/>
                </svg>
                Masuk Ujian (Murid)
            </a>
        </div>
    </div>

    {{-- Modal Lupa Password --}}
    <div id="modal-forgot-password" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4" role="dialog" aria-modal="true">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-100">
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-xl bg-blue-50 text-[#1976D2] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z"/>
                    </svg>
                </div>
                <div>
                    <h3 class="text-base font-bold text-slate-800">Informasi Reset Password</h3>
                    <p class="text-sm text-slate-600 mt-1.5 leading-relaxed">
                        Pada mode jaringan lokal sekolah (localhost/LAN), fitur kirim email otomatis tidak digunakan. Silakan hubungi <strong>Admin Sekolah</strong> untuk melakukan reset password akun Guru melalui menu <em>Data Guru &rarr; Reset Password</em>, atau hubungi <strong>Super Admin</strong> untuk akun Admin Sekolah.
                    </p>
                </div>
            </div>
            <div class="mt-5 flex justify-end">
                <button
                    type="button"
                    id="btn-close-forgot-modal"
                    class="rounded-xl bg-[#1976D2] hover:bg-[#0D47A1] text-white text-sm font-semibold px-4 py-2 transition cursor-pointer"
                >
                    Mengerti
                </button>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const pwdInput = document.getElementById('password');
            const toggleBtn = document.getElementById('btn-toggle-password');
            const eyeOpen = document.getElementById('icon-eye-open');
            const eyeClosed = document.getElementById('icon-eye-closed');

            toggleBtn?.addEventListener('click', function () {
                const isPwd = pwdInput.type === 'password';
                pwdInput.type = isPwd ? 'text' : 'password';
                eyeOpen.classList.toggle('hidden', isPwd);
                eyeClosed.classList.toggle('hidden', !isPwd);
            });

            const modal = document.getElementById('modal-forgot-password');
            const openBtn = document.getElementById('btn-forgot-password');
            const closeBtn = document.getElementById('btn-close-forgot-modal');

            openBtn?.addEventListener('click', function () {
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            });

            closeBtn?.addEventListener('click', function () {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            });

            modal?.addEventListener('click', function (e) {
                if (e.target === modal) {
                    modal.classList.add('hidden');
                    modal.classList.remove('flex');
                }
            });
        })();
    </script>
</body>
</html>
