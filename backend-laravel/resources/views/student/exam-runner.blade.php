<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Pengerjaan Ujian — {{ $attempt->examSchedule->subject->name ?? 'CBT Sekolah' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F4F7FC] text-slate-800 select-none">
    <div id="exam-app" class="min-h-screen flex flex-col">
        {{-- Header Biru Sticky --}}
        <header class="sticky top-0 z-30 cbt-hero-gradient text-white shadow-lg">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 py-3.5 flex flex-wrap items-center justify-between gap-4">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2 text-xs text-blue-100">
                        <span class="font-bold text-white">{{ $attempt->examSchedule->subject->name ?? '-' }}</span>
                        <span>&bull;</span>
                        <span>Kelas {{ $attempt->examSchedule->schoolClass->full_name ?? '-' }}</span>
                        <span>&bull;</span>
                        <span>Token: <strong class="font-mono tracking-wider">{{ $attempt->examSchedule->token }}</strong></span>
                    </div>
                    <p class="text-sm font-bold mt-0.5 truncate">
                        {{ $attempt->student->name }} <span class="font-normal text-blue-100">(No. Absen: {{ $attempt->student->nisn }})</span>
                    </p>
                </div>

                {{-- Progress Bar & Sisa Waktu Server --}}
                <div class="flex items-center gap-4 sm:gap-6">
                    <div class="hidden sm:block w-44">
                        <div class="flex items-center justify-between text-[11px] text-blue-100 mb-1">
                            <span id="save-status-text">Tersimpan otomatis</span>
                            <span id="progress-percent-text" class="font-bold text-white">0%</span>
                        </div>
                        <div class="w-full h-2 rounded-full bg-white/20 overflow-hidden">
                            <div id="progress-bar-fill" class="h-full rounded-full bg-emerald-400 transition-all duration-300" style="width: 0%"></div>
                        </div>
                    </div>

                    <div class="rounded-xl bg-white/15 border border-white/25 px-3.5 py-1.5 text-center min-w-28" data-testid="exam-timer-box">
                        <p class="text-[10px] uppercase tracking-wider text-blue-100 font-semibold">Sisa Waktu</p>
                        <p id="countdown-display" class="font-mono text-lg font-bold tracking-wider">--:--</p>
                    </div>
                </div>
            </div>
        </header>

        {{-- Body 2 Kolom --}}
        <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 py-6 grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            {{-- Area Kiri: Kartu Soal --}}
            <section class="lg:col-span-8 bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2 bg-slate-50/70">
                    <div class="flex items-center gap-2.5">
                        <span id="question-counter-badge" class="inline-flex rounded-xl bg-[#0F295C] text-white px-3 py-1 text-xs font-bold tracking-wide" data-testid="question-counter">
                            SOAL 1 / {{ count($questions) }}
                        </span>
                        <span id="question-type-badge" class="inline-flex rounded-full bg-blue-50 text-[#1976D2] px-2.5 py-0.5 text-xs font-semibold"></span>
                        <span id="question-points-badge" class="inline-flex rounded-full bg-slate-100 text-slate-600 px-2.5 py-0.5 text-xs font-semibold"></span>
                    </div>
                    <span id="question-answer-status" class="inline-flex rounded-full px-3 py-1 text-xs font-semibold"></span>
                </div>

                <div class="p-6 space-y-6">
                    {{-- Teks Soal (Rich Text + Rumus + Gambar) --}}
                    <div id="question-text-container" class="text-base text-slate-800 leading-relaxed prose prose-sm max-w-none cbt-rich-content" data-testid="question-text"></div>

                    {{-- Area Jawaban Dinamis (5 Tipe Soal) --}}
                    <div id="answer-area" class="space-y-3" data-testid="answer-area"></div>
                </div>

                {{-- Footer Navigasi --}}
                <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/50 flex items-center justify-between gap-3">
                    <button type="button" id="btn-prev-question" data-testid="btn-prev-question"
                            class="rounded-xl border border-slate-200 bg-white hover:bg-slate-50 disabled:opacity-40 text-slate-700 font-semibold text-sm px-4 py-2.5 transition cursor-pointer">
                        &larr; Soal Sebelumnya
                    </button>
                    <button type="button" id="btn-next-question" data-testid="btn-next-question"
                            class="rounded-xl bg-[#1976D2] hover:bg-[#0D47A1] text-white font-semibold text-sm px-5 py-2.5 shadow-sm transition cursor-pointer">
                        Soal Selanjutnya &rarr;
                    </button>
                </div>
            </section>

            {{-- Area Kanan: Grid Nomor Soal & Kumpulkan --}}
            <aside class="lg:col-span-4 space-y-4 lg:sticky lg:top-24">
                <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-100 space-y-4">
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-bold text-[#0F295C]">Navigasi Nomor Soal</h2>
                        <span id="answered-summary" class="text-xs font-semibold text-slate-500">0 / {{ count($questions) }} terjawab</span>
                    </div>

                    <div id="question-grid" class="grid grid-cols-5 gap-2" data-testid="question-number-grid"></div>

                    <div class="flex flex-wrap items-center gap-3 pt-2 border-t border-slate-100 text-[11px] text-slate-600">
                        <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-[#1976D2]"></span> Sedang dilihat</span>
                        <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-emerald-500"></span> Sudah dijawab</span>
                        <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-slate-200"></span> Belum dijawab</span>
                    </div>

                    <button type="button" id="btn-open-submit-modal" data-testid="btn-open-submit-modal"
                            class="w-full rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm py-3 px-4 shadow-sm transition cursor-pointer">
                        Kumpulkan Jawaban
                    </button>
                </div>

                <div class="bg-white rounded-2xl p-4 shadow-sm border border-slate-100 flex items-center justify-between text-xs">
                    <span class="font-semibold text-slate-600">Status Anti-Contek</span>
                    <span id="violation-badge" class="inline-flex rounded-full {{ $attempt->violation_count > 0 ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-700' }} px-2.5 py-0.5 font-bold" data-testid="violation-counter">
                        Pelanggaran: {{ $attempt->violation_count }} / {{ $attempt->examSchedule->max_violations }}
                    </span>
                </div>

                @if ($attempt->examSchedule?->questionBank?->description || $attempt->examSchedule?->questionBank?->instructions)
                    <div class="bg-white rounded-2xl p-4 shadow-sm border border-slate-100 space-y-2 text-xs" data-testid="exam-instructions-card">
                        <h3 class="font-bold text-[#0F295C] text-sm">Petunjuk Pengerjaan</h3>
                        @if ($attempt->examSchedule?->questionBank?->description)
                            <p class="text-slate-600 leading-relaxed">{{ $attempt->examSchedule->questionBank->description }}</p>
                        @endif
                        @if ($attempt->examSchedule?->questionBank?->instructions)
                            <div class="rounded-xl bg-blue-50/70 border border-blue-100 p-3 text-slate-700 whitespace-pre-line leading-relaxed">{{ $attempt->examSchedule->questionBank->instructions }}</div>
                        @endif
                    </div>
                @endif
            </aside>
        </main>
    </div>

    {{-- Modal Konfirmasi Kumpulkan Jawaban --}}
    <div id="modal-submit-confirm" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 p-4" role="dialog">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl">
            <h3 class="text-lg font-bold text-slate-800">Kumpulkan Jawaban Ujian?</h3>
            <p id="submit-confirm-text" class="text-sm text-slate-600 mt-2 leading-relaxed"></p>
            <div class="mt-5 flex justify-end gap-2">
                <button type="button" id="btn-cancel-submit" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 cursor-pointer">Periksa Kembali</button>
                <button type="button" id="btn-confirm-submit" data-testid="btn-confirm-submit" class="rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white px-5 py-2 text-sm font-bold cursor-pointer">
                    Ya, Kumpulkan Sekarang
                </button>
            </div>
        </div>
    </div>

    {{-- Modal Peringatan Anti-Contek --}}
    <div id="modal-anticheat-warning" class="fixed inset-0 z-50 hidden items-center justify-center bg-red-950/70 backdrop-blur-xs p-4" role="alertdialog" data-testid="modal-anticheat-warning">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border-2 border-red-500">
            <div class="flex items-center gap-3 text-red-600 mb-3">
                <div class="w-10 h-10 rounded-xl bg-red-100 flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
                <h3 class="text-lg font-bold">Peringatan Anti-Contek!</h3>
            </div>
            <p id="anticheat-message" class="text-sm text-slate-700 leading-relaxed" data-testid="anticheat-message"></p>
            <div class="mt-5 flex justify-end">
                <button type="button" id="btn-close-anticheat" data-testid="btn-close-anticheat" class="rounded-xl bg-red-600 hover:bg-red-700 text-white font-semibold px-5 py-2.5 text-sm cursor-pointer">
                    Kembali ke Ujian
                </button>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const QUESTIONS = @json($questions);
            const INITIAL_ANSWERS = @json($savedAnswers);
            const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').content;
            const SAVE_URL = @json(route('student.exam.save-answer', $attempt->id));
            const VIOLATION_URL = @json(route('student.exam.violation', $attempt->id));
            const SUBMIT_URL = @json(route('student.exam.submit', $attempt->id));
            const FINISHED_URL = @json(route('student.exam.finished', $attempt->id));
            const SERVER_NOW_MS = Date.parse(@json($serverNowIso));
            const EXPIRES_AT_MS = Date.parse(@json($expiresAtIso));
            const MAX_VIOLATIONS = {{ (int) $attempt->examSchedule->max_violations }};

            // Server-authoritative remaining ms anchored to monotonic performance.now()
            const INITIAL_REMAINING_MS = Math.max(0, EXPIRES_AT_MS - SERVER_NOW_MS);
            const MONOTONIC_START = performance.now();

            const TYPE_LABELS = {
                pg: 'Pilihan Ganda',
                pg_kompleks: 'PG Kompleks (Multi-Pilih)',
                benar_salah: 'Benar / Salah',
                menjodohkan: 'Menjodohkan (SVG)',
                essay: 'Essay / Uraian',
            };

            const LINE_COLORS = ['#1976D2', '#10B981', '#F59E0B', '#EC4899', '#8B5CF6', '#06B6D4', '#EF4444'];

            let currentIndex = 0;
            let answers = Object.assign({}, INITIAL_ANSWERS || {});
            let violationCount = {{ (int) $attempt->violation_count }};
            let isSubmitting = false;
            let activeMatchLeft = null;
            let essayDebounceTimer = null;

            function isQuestionAnswered(q) {
                const ans = answers[q.id];
                if (!ans || typeof ans !== 'object') return false;
                if (q.question_type === 'pg' || q.question_type === 'benar_salah') {
                    return typeof ans.selected === 'string' && ans.selected.length > 0;
                }
                if (q.question_type === 'pg_kompleks') {
                    return Array.isArray(ans.selected) && ans.selected.length > 0;
                }
                if (q.question_type === 'menjodohkan') {
                    return ans.pairs && Object.keys(ans.pairs).length > 0;
                }
                if (q.question_type === 'essay') {
                    return typeof ans.text === 'string' && ans.text.trim().length > 0;
                }
                return false;
            }

            async function persistAnswer(questionId, answerJson) {
                const statusEl = document.getElementById('save-status-text');
                if (statusEl) statusEl.textContent = 'Menyimpan...';
                try {
                    const res = await fetch(SAVE_URL, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': CSRF_TOKEN,
                        },
                        body: JSON.stringify({ question_id: questionId, answer_json: answerJson }),
                    });
                    if (res.status === 422) {
                        const data = await res.json();
                        if (data.force_redirect) {
                            window.location.href = data.force_redirect;
                            return;
                        }
                    }
                    if (statusEl) statusEl.textContent = res.ok ? 'Tersimpan otomatis' : 'Gagal menyimpan';
                } catch (e) {
                    if (statusEl) statusEl.textContent = 'Koneksi terganggu';
                }
            }

            function updateProgressAndGrid() {
                const total = QUESTIONS.length;
                const answeredCount = QUESTIONS.filter(isQuestionAnswered).length;
                const pct = total > 0 ? Math.round((answeredCount / total) * 100) : 0;

                document.getElementById('progress-percent-text').textContent = pct + '%';
                document.getElementById('progress-bar-fill').style.width = pct + '%';
                document.getElementById('answered-summary').textContent = `${answeredCount} / ${total} terjawab`;

                const grid = document.getElementById('question-grid');
                grid.innerHTML = '';
                QUESTIONS.forEach((q, idx) => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.textContent = String(idx + 1);
                    btn.dataset.testid = `grid-btn-${idx + 1}`;
                    const isCurrent = idx === currentIndex;
                    const answered = isQuestionAnswered(q);

                    let cls = 'h-10 rounded-xl font-bold text-xs transition cursor-pointer border ';
                    if (isCurrent) {
                        cls += 'bg-[#1976D2] text-white border-[#0D47A1] shadow-sm ring-2 ring-blue-300';
                    } else if (answered) {
                        cls += 'bg-emerald-500 text-white border-emerald-600 hover:bg-emerald-600';
                    } else {
                        cls += 'bg-slate-100 text-slate-600 border-slate-200 hover:bg-slate-200';
                    }
                    btn.className = cls;
                    btn.addEventListener('click', () => {
                        currentIndex = idx;
                        activeMatchLeft = null;
                        renderCurrentQuestion();
                    });
                    grid.appendChild(btn);
                });
            }

            function drawMatchingLines(q) {
                const container = document.getElementById('matching-stage');
                const svg = document.getElementById('matching-svg');
                if (!container || !svg) return;

                const rect = container.getBoundingClientRect();
                svg.setAttribute('viewBox', `0 0 ${Math.max(1, rect.width)} ${Math.max(1, rect.height)}`);
                svg.innerHTML = '';

                const pairs = (answers[q.id] && answers[q.id].pairs) ? answers[q.id].pairs : {};
                Object.entries(pairs).forEach(([leftId, rightId], idx) => {
                    const leftDot = container.querySelector(`[data-match-left-dot="${leftId}"]`);
                    const rightDot = container.querySelector(`[data-match-right-dot="${rightId}"]`);
                    if (!leftDot || !rightDot) return;

                    const lRect = leftDot.getBoundingClientRect();
                    const rRect = rightDot.getBoundingClientRect();
                    const x1 = lRect.left + lRect.width / 2 - rect.left;
                    const y1 = lRect.top + lRect.height / 2 - rect.top;
                    const x2 = rRect.left + rRect.width / 2 - rect.left;
                    const y2 = rRect.top + rRect.height / 2 - rect.top;
                    const dx = Math.max(40, Math.abs(x2 - x1) * 0.45);
                    const color = LINE_COLORS[idx % LINE_COLORS.length];

                    const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
                    path.setAttribute('d', `M ${x1} ${y1} C ${x1 + dx} ${y1}, ${x2 - dx} ${y2}, ${x2} ${y2}`);
                    path.setAttribute('stroke', color);
                    path.setAttribute('stroke-width', '3');
                    path.setAttribute('fill', 'none');
                    path.setAttribute('stroke-linecap', 'round');
                    svg.appendChild(path);
                });
            }

            function renderCurrentQuestion() {
                const q = QUESTIONS[currentIndex];
                if (!q) return;

                document.getElementById('question-counter-badge').textContent = `SOAL ${currentIndex + 1} / ${QUESTIONS.length}`;
                document.getElementById('question-type-badge').textContent = TYPE_LABELS[q.question_type] || q.question_type;
                document.getElementById('question-points-badge').textContent = `${q.points} Poin`;

                const answered = isQuestionAnswered(q);
                const statusBadge = document.getElementById('question-answer-status');
                statusBadge.textContent = answered ? 'Sudah dijawab' : 'Belum dijawab';
                statusBadge.className = 'inline-flex rounded-full px-3 py-1 text-xs font-semibold ' +
                    (answered ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600');

                const qContainer = document.getElementById('question-text-container');
                qContainer.innerHTML = q.question_text;

                const area = document.getElementById('answer-area');
                area.innerHTML = '';

                if (q.question_type === 'pg' || q.question_type === 'benar_salah') {
                    const selected = answers[q.id]?.selected || '';
                    (q.options_json || []).forEach((opt) => {
                        const isChecked = selected === opt.id;
                        const label = document.createElement('label');
                        label.dataset.testid = `opt-single-${opt.id}`;
                        label.className = `flex items-start gap-3 rounded-xl border-2 p-3.5 cursor-pointer transition ${
                            isChecked ? 'border-[#1976D2] bg-blue-50/70' : 'border-slate-200 hover:border-blue-300 bg-white'
                        }`;
                        label.innerHTML = `
                            <input type="radio" name="q_${q.id}" value="${opt.id}" ${isChecked ? 'checked' : ''} class="mt-1 text-[#1976D2]">
                            <div class="text-sm flex-1">
                                <span class="font-bold text-[#0F295C] mr-1.5">${opt.id}.</span>
                                <span>${opt.text || ''}</span>
                                ${opt.image_url ? `<img src="${opt.image_url}" alt="Opsi ${opt.id}" class="mt-2 max-h-48 rounded-lg border">` : ''}
                            </div>
                        `;
                        label.querySelector('input').addEventListener('change', () => {
                            answers[q.id] = { selected: opt.id };
                            persistAnswer(q.id, answers[q.id]);
                            renderCurrentQuestion();
                        });
                        area.appendChild(label);
                    });
                } else if (q.question_type === 'pg_kompleks') {
                    const selectedArr = Array.isArray(answers[q.id]?.selected) ? [...answers[q.id].selected] : [];
                    const hint = document.createElement('p');
                    hint.className = 'text-xs text-slate-500';
                    hint.textContent = 'Pilih lebih dari satu jawaban yang menurut Anda benar:';
                    area.appendChild(hint);

                    (q.options_json || []).forEach((opt) => {
                        const isChecked = selectedArr.includes(opt.id);
                        const label = document.createElement('label');
                        label.dataset.testid = `opt-multi-${opt.id}`;
                        label.className = `flex items-start gap-3 rounded-xl border-2 p-3.5 cursor-pointer transition ${
                            isChecked ? 'border-[#1976D2] bg-blue-50/70' : 'border-slate-200 hover:border-blue-300 bg-white'
                        }`;
                        label.innerHTML = `
                            <input type="checkbox" value="${opt.id}" ${isChecked ? 'checked' : ''} class="mt-1 rounded text-[#1976D2]">
                            <div class="text-sm flex-1">
                                <span class="font-bold text-[#0F295C] mr-1.5">${opt.id}.</span>
                                <span>${opt.text || ''}</span>
                                ${opt.image_url ? `<img src="${opt.image_url}" alt="Opsi ${opt.id}" class="mt-2 max-h-48 rounded-lg border">` : ''}
                            </div>
                        `;
                        label.querySelector('input').addEventListener('change', (e) => {
                            let next = Array.isArray(answers[q.id]?.selected) ? [...answers[q.id].selected] : [];
                            if (e.target.checked) {
                                if (!next.includes(opt.id)) next.push(opt.id);
                            } else {
                                next = next.filter((v) => v !== opt.id);
                            }
                            answers[q.id] = { selected: next };
                            persistAnswer(q.id, answers[q.id]);
                            renderCurrentQuestion();
                        });
                        area.appendChild(label);
                    });
                } else if (q.question_type === 'menjodohkan') {
                    const pairs = (answers[q.id] && answers[q.id].pairs) ? { ...answers[q.id].pairs } : {};
                    const usedRightIds = new Set(Object.values(pairs));

                    const help = document.createElement('p');
                    help.className = 'text-xs text-slate-500';
                    help.textContent = 'Klik item di Kolom Kiri lalu klik pasangannya di Kolom Kanan untuk menghubungkan garis. Klik item kiri yang sudah terhubung untuk memutus pasangan.';
                    area.appendChild(help);

                    const stage = document.createElement('div');
                    stage.id = 'matching-stage';
                    stage.className = 'relative grid grid-cols-2 gap-12 sm:gap-20 pt-2';

                    const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
                    svg.id = 'matching-svg';
                    svg.setAttribute('class', 'absolute inset-0 w-full h-full pointer-events-none z-10');
                    stage.appendChild(svg);

                    const leftCol = document.createElement('div');
                    leftCol.className = 'space-y-3 relative z-20';
                    const rightCol = document.createElement('div');
                    rightCol.className = 'space-y-3 relative z-20';

                    (q.options_json?.left || []).forEach((l) => {
                        const isConnected = Boolean(pairs[l.id]);
                        const isSelected = activeMatchLeft === l.id;
                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.dataset.testid = `match-left-${l.id}`;
                        btn.className = `w-full flex items-center justify-between gap-2 text-left rounded-xl border-2 px-3.5 py-3 text-sm font-medium transition cursor-pointer ${
                            isSelected
                                ? 'border-[#1976D2] bg-blue-50 ring-2 ring-blue-200'
                                : isConnected
                                    ? 'border-emerald-500 bg-emerald-50/70'
                                    : 'border-slate-200 bg-white hover:border-blue-300'
                        }`;
                        btn.innerHTML = `
                            <span><strong class="text-[#0F295C]">${l.id}.</strong> ${l.text}</span>
                            <span data-match-left-dot="${l.id}" class="w-3.5 h-3.5 rounded-full shrink-0 border-2 ${isConnected ? 'bg-emerald-500 border-emerald-600' : (isSelected ? 'bg-[#1976D2] border-[#0D47A1]' : 'bg-white border-slate-400')}"></span>
                        `;
                        btn.addEventListener('click', () => {
                            if (pairs[l.id]) {
                                const updated = { ...pairs };
                                delete updated[l.id];
                                answers[q.id] = { pairs: updated };
                                activeMatchLeft = null;
                                persistAnswer(q.id, answers[q.id]);
                                renderCurrentQuestion();
                            } else {
                                activeMatchLeft = activeMatchLeft === l.id ? null : l.id;
                                renderCurrentQuestion();
                            }
                        });
                        leftCol.appendChild(btn);
                    });

                    (q.options_json?.right || []).forEach((r) => {
                        const isUsed = usedRightIds.has(r.id);
                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.dataset.testid = `match-right-${r.id}`;
                        btn.className = `w-full flex items-center gap-2.5 text-left rounded-xl border-2 px-3.5 py-3 text-sm font-medium transition cursor-pointer ${
                            isUsed
                                ? 'border-emerald-500 bg-emerald-50/70'
                                : activeMatchLeft
                                    ? 'border-blue-300 bg-blue-50/30 hover:border-[#1976D2]'
                                    : 'border-slate-200 bg-white'
                        }`;
                        btn.innerHTML = `
                            <span data-match-right-dot="${r.id}" class="w-3.5 h-3.5 rounded-full shrink-0 border-2 ${isUsed ? 'bg-emerald-500 border-emerald-600' : 'bg-white border-slate-400'}"></span>
                            <span><strong class="text-[#1976D2]">${r.id}.</strong> ${r.text}</span>
                        `;
                        btn.addEventListener('click', () => {
                            if (!activeMatchLeft || isUsed) return;
                            const updated = { ...pairs, [activeMatchLeft]: r.id };
                            answers[q.id] = { pairs: updated };
                            activeMatchLeft = null;
                            persistAnswer(q.id, answers[q.id]);
                            renderCurrentQuestion();
                        });
                        rightCol.appendChild(btn);
                    });

                    stage.appendChild(leftCol);
                    stage.appendChild(rightCol);
                    area.appendChild(stage);

                    requestAnimationFrame(() => drawMatchingLines(q));
                } else if (q.question_type === 'essay') {
                    const textarea = document.createElement('textarea');
                    textarea.rows = 6;
                    textarea.dataset.testid = 'input-essay-answer';
                    textarea.placeholder = 'Tulis jawaban uraian Anda di sini (tersimpan otomatis)...';
                    textarea.className = 'w-full rounded-xl border-2 border-slate-200 focus:border-[#1976D2] p-4 text-sm text-slate-800 outline-none select-text';
                    textarea.value = answers[q.id]?.text || '';
                    textarea.addEventListener('input', () => {
                        answers[q.id] = { text: textarea.value };
                        updateProgressAndGrid();
                        clearTimeout(essayDebounceTimer);
                        essayDebounceTimer = setTimeout(() => {
                            persistAnswer(q.id, answers[q.id]);
                        }, 600);
                    });
                    area.appendChild(textarea);
                }

                // Prev/Next buttons
                document.getElementById('btn-prev-question').disabled = currentIndex === 0;
                const nextBtn = document.getElementById('btn-next-question');
                if (currentIndex === QUESTIONS.length - 1) {
                    nextBtn.textContent = 'Selesai & Kumpulkan';
                } else {
                    nextBtn.textContent = 'Soal Selanjutnya →';
                }

                updateProgressAndGrid();

                if (window.renderCbtMath) {
                    window.renderCbtMath(qContainer);
                    window.renderCbtMath(area);
                }
            }

            // Navigasi
            document.getElementById('btn-prev-question').addEventListener('click', () => {
                if (currentIndex > 0) {
                    currentIndex--;
                    activeMatchLeft = null;
                    renderCurrentQuestion();
                }
            });

            document.getElementById('btn-next-question').addEventListener('click', () => {
                if (currentIndex < QUESTIONS.length - 1) {
                    currentIndex++;
                    activeMatchLeft = null;
                    renderCurrentQuestion();
                } else {
                    openSubmitModal();
                }
            });

            // Modal Submit
            const submitModal = document.getElementById('modal-submit-confirm');
            function openSubmitModal() {
                const answered = QUESTIONS.filter(isQuestionAnswered).length;
                const unanswered = QUESTIONS.length - answered;
                document.getElementById('submit-confirm-text').innerHTML = unanswered > 0
                    ? `Anda telah menjawab <strong>${answered}</strong> dari <strong>${QUESTIONS.length}</strong> soal. Masih ada <strong class="text-amber-600">${unanswered} soal belum dijawab</strong>. Yakin ingin mengumpulkan sekarang?`
                    : `Seluruh <strong>${QUESTIONS.length} soal</strong> sudah terjawab! Setelah dikumpulkan, jawaban tidak dapat diubah lagi.`;
                submitModal.classList.remove('hidden');
                submitModal.classList.add('flex');
            }

            document.getElementById('btn-open-submit-modal').addEventListener('click', openSubmitModal);
            document.getElementById('btn-cancel-submit').addEventListener('click', () => {
                submitModal.classList.add('hidden');
                submitModal.classList.remove('flex');
            });

            async function submitFinalExam() {
                if (isSubmitting) return;
                isSubmitting = true;
                const confirmBtn = document.getElementById('btn-confirm-submit');
                confirmBtn.disabled = true;
                confirmBtn.textContent = 'Mengumpulkan...';
                try {
                    const res = await fetch(SUBMIT_URL, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': CSRF_TOKEN,
                        },
                    });
                    const data = await res.json();
                    window.location.href = data.redirect_url || FINISHED_URL;
                } catch {
                    window.location.href = FINISHED_URL;
                }
            }

            document.getElementById('btn-confirm-submit').addEventListener('click', submitFinalExam);

            // Server-Authoritative Countdown Timer (Kebal manipulasi jam sistem klien!)
            function tickTimer() {
                const elapsed = performance.now() - MONOTONIC_START;
                const remainingMs = Math.max(0, INITIAL_REMAINING_MS - elapsed);
                const totalSec = Math.floor(remainingMs / 1000);
                const hrs = Math.floor(totalSec / 3600);
                const mins = Math.floor((totalSec % 3600) / 60);
                const secs = totalSec % 60;
                const formatted = hrs > 0
                    ? `${String(hrs).padStart(2, '0')}:${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`
                    : `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;

                const display = document.getElementById('countdown-display');
                display.textContent = formatted;
                if (totalSec <= 60) {
                    display.classList.add('text-amber-300');
                }
                if (remainingMs <= 0 && !isSubmitting) {
                    submitFinalExam();
                }
            }

            tickTimer();
            setInterval(tickTimer, 1000);

            // Redraw SVG lines on resize
            window.addEventListener('resize', () => {
                const q = QUESTIONS[currentIndex];
                if (q && q.question_type === 'menjodohkan') {
                    drawMatchingLines(q);
                }
            });

            // =================================================================
            // ANTI-CONTEK WEB (Grace Period 2 Detik + Auto-Submit 3/3)
            // =================================================================
            let leaveStartedAt = null;
            let leaveType = 'tab_switch';
            let graceTimer = null;
            let pendingViolation = false;

            const antiCheatModal = document.getElementById('modal-anticheat-warning');
            const antiCheatMsg = document.getElementById('anticheat-message');
            document.getElementById('btn-close-anticheat').addEventListener('click', () => {
                antiCheatModal.classList.add('hidden');
                antiCheatModal.classList.remove('flex');
            });

            function startLeaveMonitor(type) {
                if (isSubmitting || leaveStartedAt !== null) return;
                leaveStartedAt = Date.now();
                leaveType = type;
                graceTimer = setTimeout(() => {
                    pendingViolation = true;
                }, 2000);
            }

            async function handleReturnFocus() {
                if (graceTimer) {
                    clearTimeout(graceTimer);
                    graceTimer = null;
                }
                if (leaveStartedAt === null || isSubmitting) return;
                const durationSec = Math.max(2, Math.round((Date.now() - leaveStartedAt) / 1000));
                const shouldReport = pendingViolation || (Date.now() - leaveStartedAt) >= 2000;
                leaveStartedAt = null;
                pendingViolation = false;

                if (!shouldReport) return;

                try {
                    const res = await fetch(VIOLATION_URL, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': CSRF_TOKEN,
                        },
                        body: JSON.stringify({
                            violation_type: leaveType,
                            duration_seconds: durationSec,
                        }),
                    });
                    if (!res.ok) return;
                    const data = await res.json();
                    violationCount = data.violation_count;
                    const badge = document.getElementById('violation-badge');
                    badge.textContent = `Pelanggaran: ${data.violation_count} / ${data.max_violations}`;
                    badge.className = 'inline-flex rounded-full bg-red-100 text-red-700 px-2.5 py-0.5 font-bold';

                    if (data.is_force_submitted) {
                        isSubmitting = true;
                        window.location.href = data.redirect_url || FINISHED_URL;
                        return;
                    }

                    antiCheatMsg.innerHTML = `Terdeteksi meninggalkan halaman ujian selama <strong>${durationSec} detik</strong>.<br><br><strong>Pelanggaran: ${data.violation_count} / ${data.max_violations}.</strong> Jika mengulang hingga batas maksimal, ujian akan otomatis dikumpulkan.`;
                    antiCheatModal.classList.remove('hidden');
                    antiCheatModal.classList.add('flex');
                } catch {}
            }

            document.addEventListener('visibilitychange', () => {
                if (document.hidden) {
                    startLeaveMonitor('tab_switch');
                } else {
                    handleReturnFocus();
                }
            });

            window.addEventListener('blur', () => startLeaveMonitor('window_blur'));
            window.addEventListener('focus', () => handleReturnFocus());

            // Render soal pertama
            renderCurrentQuestion();
        })();
    </script>
</body>
</html>
