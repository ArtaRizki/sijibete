@props([
    'wireModel',
    'placeholder' => 'hh/bb/tttt',
])

<div
    x-data="window.cbtDateInput($wire, @js($wireModel))"
    @click.outside="open = false"
    class="relative"
>
    <div class="relative flex items-center">
        <input
            type="text"
            inputmode="numeric"
            maxlength="10"
            placeholder="{{ $placeholder }}"
            x-model="display"
            @input="onInput()"
            @blur="commitDisplay()"
            @keydown.enter.prevent="commitDisplay()"
            {{ $attributes->merge(['class' => 'w-full rounded-xl border border-slate-200 pl-3 pr-9 py-2 text-sm font-mono font-semibold text-slate-800']) }}
        >
        <button
            type="button"
            @click="open = !open"
            title="Pilih Tanggal (Tanggal/Bulan/Tahun)"
            class="absolute right-2 text-slate-500 hover:text-[#1976D2] p-1 rounded-lg hover:bg-blue-50 transition cursor-pointer"
        >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
            </svg>
        </button>
    </div>

    <div
        x-show="open"
        x-cloak
        class="absolute left-0 top-full mt-1.5 z-30 w-64 rounded-xl bg-white border border-slate-200 shadow-xl p-3 space-y-2.5"
    >
        <div class="flex items-center justify-between gap-2">
            <button type="button" @click="prevMonth()" class="w-7 h-7 rounded-lg hover:bg-slate-100 text-slate-600 flex items-center justify-center font-bold cursor-pointer">&lsaquo;</button>
            <span class="text-xs font-bold text-[#0F295C]" x-text="monthNames[viewMonth] + ' ' + viewYear"></span>
            <button type="button" @click="nextMonth()" class="w-7 h-7 rounded-lg hover:bg-slate-100 text-slate-600 flex items-center justify-center font-bold cursor-pointer">&rsaquo;</button>
        </div>

        <div class="grid grid-cols-7 gap-1 text-center text-[10px] font-bold text-slate-400">
            <span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span><span>Min</span>
        </div>

        <div class="grid grid-cols-7 gap-1 text-center text-xs">
            <template x-for="(day, idx) in calendarCells" :key="idx">
                <div>
                    <button
                        x-show="day !== null"
                        type="button"
                        @click="selectDay(day)"
                        :class="isSelected(day)
                            ? 'bg-[#1976D2] text-white font-bold'
                            : (isToday(day) ? 'bg-blue-50 text-[#0F295C] font-bold border border-blue-200' : 'text-slate-700 hover:bg-slate-100')"
                        class="w-7 h-7 rounded-lg text-xs transition cursor-pointer"
                        x-text="day"
                    ></button>
                </div>
            </template>
        </div>

        <div class="flex items-center justify-between pt-1.5 border-t border-slate-100 text-[11px]">
            <button type="button" @click="selectToday()" class="font-semibold text-[#1976D2] hover:underline cursor-pointer">Hari Ini</button>
            <button type="button" @click="open = false" class="text-slate-500 hover:text-slate-700 font-semibold cursor-pointer">Tutup</button>
        </div>
    </div>
</div>
