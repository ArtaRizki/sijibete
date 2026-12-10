@props([
    'wireModel',
    'placeholder' => '07:30',
])

<div
    x-data="{
        open: false,
        hour: '07',
        minute: '30',
        syncFromInput() {
            const val = ($refs.timeInput.value || '').trim();
            const m = val.match(/^(\d{1,2}):(\d{1,2})$/);
            if (m) {
                const h = Math.min(23, Math.max(0, parseInt(m[1], 10)));
                const min = Math.min(59, Math.max(0, parseInt(m[2], 10)));
                this.hour = String(h).padStart(2, '0');
                this.minute = String(min).padStart(2, '0');
            }
        },
        applyFormatted(val) {
            $refs.timeInput.value = val;
            $refs.timeInput.dispatchEvent(new Event('input', { bubbles: true }));
        },
        normalizeOnBlur() {
            let raw = ($refs.timeInput.value || '').replace(/[^\d:]/g, '');
            if (/^\d{3,4}$/.test(raw)) {
                raw = raw.padStart(4, '0');
                raw = raw.slice(0, 2) + ':' + raw.slice(2, 4);
            }
            const m = raw.match(/^(\d{1,2}):(\d{1,2})$/);
            if (m) {
                const h = Math.min(23, Math.max(0, parseInt(m[1], 10)));
                const min = Math.min(59, Math.max(0, parseInt(m[2], 10)));
                const formatted = String(h).padStart(2, '0') + ':' + String(min).padStart(2, '0');
                this.hour = formatted.slice(0, 2);
                this.minute = formatted.slice(3, 5);
                this.applyFormatted(formatted);
            }
        },
        pickPart() {
            this.applyFormatted(this.hour + ':' + this.minute);
        }
    }"
    @click.outside="open = false"
    class="relative"
>
    <div class="relative flex items-center">
        <input
            x-ref="timeInput"
            type="text"
            inputmode="numeric"
            maxlength="5"
            placeholder="{{ $placeholder }}"
            wire:model="{{ $wireModel }}"
            @focus="syncFromInput()"
            @blur="normalizeOnBlur()"
            {{ $attributes->merge(['class' => 'w-full rounded-xl border border-slate-200 pl-3 pr-14 py-2 text-sm font-mono font-semibold text-slate-800']) }}
        >
        <button
            type="button"
            @click="syncFromInput(); open = !open"
            title="Pilih format 24 jam (WIB)"
            class="absolute right-1.5 inline-flex items-center gap-1 rounded-lg bg-slate-100 hover:bg-blue-50 hover:text-[#1976D2] text-slate-600 px-2 py-1 text-[11px] font-bold transition cursor-pointer"
        >
            <span>WIB</span>
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2m6-2a10 10 0 11-20 0 10 10 0 0120 0z"/>
            </svg>
        </button>
    </div>

    <div
        x-show="open"
        x-cloak
        class="absolute left-0 top-full mt-1.5 z-30 w-56 rounded-xl bg-white border border-slate-200 shadow-xl p-3 space-y-2.5"
    >
        <div class="flex items-center justify-between text-[11px] font-bold text-[#0F295C]">
            <span>Format 24 Jam (WIB)</span>
            <span class="font-mono" x-text="hour + ':' + minute"></span>
        </div>
        <div class="grid grid-cols-2 gap-2 text-xs">
            <div>
                <label class="block text-[10px] font-semibold text-slate-500 mb-1">Jam (00–23)</label>
                <select x-model="hour" @change="pickPart()" class="w-full rounded-lg border border-slate-200 px-2 py-1.5 text-xs font-mono font-semibold">
                    @for ($h = 0; $h <= 23; $h++)
                        @php $hh = str_pad((string) $h, 2, '0', STR_PAD_LEFT); @endphp
                        <option value="{{ $hh }}">{{ $hh }}</option>
                    @endfor
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-semibold text-slate-500 mb-1">Menit (00–59)</label>
                <select x-model="minute" @change="pickPart()" class="w-full rounded-lg border border-slate-200 px-2 py-1.5 text-xs font-mono font-semibold">
                    @for ($m = 0; $m <= 59; $m++)
                        @php $mm = str_pad((string) $m, 2, '0', STR_PAD_LEFT); @endphp
                        <option value="{{ $mm }}">{{ $mm }}</option>
                    @endfor
                </select>
            </div>
        </div>
        <div class="flex justify-end">
            <button type="button" @click="pickPart(); open = false" class="rounded-lg bg-[#1976D2] text-white px-2.5 py-1 text-[11px] font-semibold cursor-pointer">
                Selesai
            </button>
        </div>
    </div>
</div>
