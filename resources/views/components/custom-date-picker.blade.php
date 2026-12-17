@props([
    'model',
    'placeholder' => 'Set due date',
    'onChange' => null,
    'position' => 'bottom',
])

@php
    $popoverPosition = $position === 'top'
        ? 'bottom-full mb-2'
        : 'top-full mt-1.5';
@endphp

<div
    x-data="{
        open: false,
        value: $wire.entangle('{{ $model }}').live,
        viewYear: new Date().getFullYear(),
        viewMonth: new Date().getMonth(),
        months: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
        weekdays: ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'],
        init() {
            this.syncCalendarToValue();
            this.$watch('value', () => this.syncCalendarToValue());
        },
        syncCalendarToValue() {
            if (this.value && /^\d{4}-\d{2}-\d{2}$/.test(this.value)) {
                const [y, m] = this.value.split('-').map(Number);
                this.viewYear = y;
                this.viewMonth = m - 1;
            }
        },
        toYmd(date) {
            const y = date.getFullYear();
            const m = String(date.getMonth() + 1).padStart(2, '0');
            const d = String(date.getDate()).padStart(2, '0');
            return `${y}-${m}-${d}`;
        },
        todayYmd() {
            return this.toYmd(new Date());
        },
        formattedLabel() {
            if (!this.value || !/^\d{4}-\d{2}-\d{2}$/.test(this.value)) {
                return @js($placeholder);
            }
            const [y, m, d] = this.value.split('-').map(Number);
            return `${d} ${this.months[m - 1]} ${y}`;
        },
        prevMonth() {
            if (this.viewMonth === 0) {
                this.viewMonth = 11;
                this.viewYear--;
            } else {
                this.viewMonth--;
            }
        },
        nextMonth() {
            if (this.viewMonth === 11) {
                this.viewMonth = 0;
                this.viewYear++;
            } else {
                this.viewMonth++;
            }
        },
        calendarDays() {
            const firstDay = new Date(this.viewYear, this.viewMonth, 1).getDay();
            const daysInMonth = new Date(this.viewYear, this.viewMonth + 1, 0).getDate();
            const cells = [];
            for (let i = 0; i < firstDay; i++) {
                cells.push(null);
            }
            for (let day = 1; day <= daysInMonth; day++) {
                const m = String(this.viewMonth + 1).padStart(2, '0');
                const d = String(day).padStart(2, '0');
                cells.push({
                    day,
                    ymd: `${this.viewYear}-${m}-${d}`,
                });
            }
            return cells;
        },
        pickDate(ymd) {
            this.value = ymd;
            this.open = false;
            @if ($onChange)
                $nextTick(() => $wire.call('{{ $onChange }}'));
            @endif
        },
        pickOffset(days) {
            const d = new Date();
            d.setDate(d.getDate() + days);
            this.pickDate(this.toYmd(d));
        }
    }"
    @click.outside="open = false"
    @keydown.escape.window="open = false"
    class="relative w-full"
>
    <button
        type="button"
        @click="open = !open; if (open) syncCalendarToValue();"
        :aria-expanded="open.toString()"
        class="w-full rounded-xl border border-[#E4DFF5] dark:border-dark-border bg-white dark:bg-dark-surface hover:border-[#B69BFF] dark:hover:border-[#8C68F2] focus:outline-none focus:ring-2 focus:ring-[#B69BFF]/40 px-3.5 py-2 text-sm text-[#242238] dark:text-dark-on-surface flex items-center justify-between gap-2 transition"
    >
        <span class="flex items-center gap-2 min-w-0 truncate">
            <svg class="w-4 h-4 shrink-0 text-[#7655D9] dark:text-[#B69BFF]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M6.75 2.25A.75.75 0 0 1 7.5 3v1.5h9V3A.75.75 0 0 1 18 3v1.5h.75a3 3 0 0 1 3 3v11.25a3 3 0 0 1-3 3H5.25a3 3 0 0 1-3-3V7.5a3 3 0 0 1 3-3H6V3a.75.75 0 0 1 .75-.75Zm13.5 9a1.5 1.5 0 0 0-1.5-1.5H5.25a1.5 1.5 0 0 0-1.5 1.5v7.5a1.5 1.5 0 0 0 1.5 1.5h13.5a1.5 1.5 0 0 0 1.5-1.5v-7.5Z" clip-rule="evenodd" />
            </svg>
            <span
                class="truncate tabular-nums"
                :class="value ? 'font-medium text-[#242238] dark:text-dark-on-surface' : 'text-light-on-surface-muted dark:text-dark-on-surface-muted'"
                x-text="formattedLabel()"
            ></span>
        </span>

        <svg
            class="w-4 h-4 shrink-0 text-[#7655D9]/70 dark:text-[#B69BFF] transition-transform duration-150"
            :class="open ? 'rotate-180' : ''"
            viewBox="0 0 20 20"
            fill="currentColor"
            aria-hidden="true"
        >
            <path fill-rule="evenodd" d="M5.22 8.22a.75.75 0 0 1 1.06 0L10 11.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 9.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
        </svg>
    </button>

    <div
        x-cloak
        x-show="open"
        x-transition:enter="transition ease-out duration-100"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-75"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        class="absolute left-0 {{ $popoverPosition }} w-[280px] sm:w-[296px] max-w-[calc(100vw-2rem)] rounded-2xl border border-[#E4DFF5] dark:border-dark-border bg-white dark:bg-dark-surface shadow-lg shadow-purple-500/10 p-3 z-50 space-y-3"
    >
        {{-- Quick Shortcuts --}}
        <div class="flex flex-wrap gap-1.5">
            <button type="button" @click="pickOffset(0)" class="whitespace-nowrap px-2.5 py-1 rounded-lg text-xs font-medium bg-[#F5F2FF] dark:bg-[#2A2247] text-[#7655D9] dark:text-[#D4C5FF] hover:opacity-90 transition">
                Today
            </button>
            <button type="button" @click="pickOffset(1)" class="whitespace-nowrap px-2.5 py-1 rounded-lg text-xs font-medium bg-[#F5F2FF] dark:bg-[#2A2247] text-[#7655D9] dark:text-[#D4C5FF] hover:opacity-90 transition">
                Tomorrow
            </button>
            <button type="button" @click="pickOffset(7)" class="whitespace-nowrap px-2.5 py-1 rounded-lg text-xs font-medium bg-[#F5F2FF] dark:bg-[#2A2247] text-[#7655D9] dark:text-[#D4C5FF] hover:opacity-90 transition">
                Next Week
            </button>
            <button type="button" @click="pickDate('')" class="whitespace-nowrap px-2.5 py-1 rounded-lg text-xs font-medium bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface-muted dark:text-dark-on-surface-muted hover:text-[#E05260] transition">
                Clear
            </button>
        </div>

        {{-- Month Navigation --}}
        <div class="flex items-center justify-between px-1">
            <button type="button" @click="prevMonth()" class="p-1 rounded-lg text-light-on-surface-muted dark:text-dark-on-surface-muted hover:bg-[#F5F2FF] dark:hover:bg-[#2A2247] hover:text-[#7655D9] transition" aria-label="Previous month">
                <svg class="w-4 h-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M11.78 5.22a.75.75 0 0 1 0 1.06L8.06 10l3.72 3.72a.75.75 0 1 1-1.06 1.06l-4.25-4.25a.75.75 0 0 1 0-1.06l4.25-4.25a.75.75 0 0 1 1.06 0Z" clip-rule="evenodd" />
                </svg>
            </button>
            <span class="text-xs font-bold text-[#242238] dark:text-dark-on-surface tabular-nums" x-text="`${months[viewMonth]} ${viewYear}`"></span>
            <button type="button" @click="nextMonth()" class="p-1 rounded-lg text-light-on-surface-muted dark:text-dark-on-surface-muted hover:bg-[#F5F2FF] dark:hover:bg-[#2A2247] hover:text-[#7655D9] transition" aria-label="Next month">
                <svg class="w-4 h-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M8.22 5.22a.75.75 0 0 1 1.06 0l4.25 4.25a.75.75 0 0 1 0 1.06l-4.25 4.25a.75.75 0 0 1-1.06-1.06L11.94 10 8.22 6.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                </svg>
            </button>
        </div>

        {{-- Weekday Headers --}}
        <div class="grid grid-cols-7 gap-1 text-center">
            <template x-for="dayName in weekdays" :key="dayName">
                <span class="text-[10px] font-bold uppercase text-light-on-surface-muted dark:text-dark-on-surface-muted py-1" x-text="dayName"></span>
            </template>
        </div>

        {{-- Days Grid --}}
        <div class="grid grid-cols-7 gap-1 text-center">
            <template x-for="(cell, idx) in calendarDays()" :key="idx">
                <div>
                    <template x-if="cell === null">
                        <span class="block h-8"></span>
                    </template>
                    <template x-if="cell !== null">
                        <button
                            type="button"
                            @click="pickDate(cell.ymd)"
                            class="w-8 h-8 mx-auto rounded-lg text-xs tabular-nums flex items-center justify-center transition"
                            :class="value === cell.ymd
                                ? 'bg-[#7655D9] text-white font-semibold shadow-sm'
                                : (todayYmd() === cell.ymd
                                    ? 'ring-1 ring-[#D4C5FF] dark:ring-[#5033A9] text-[#7655D9] dark:text-[#D4C5FF] font-semibold hover:bg-[#F5F2FF] dark:hover:bg-[#2A2247]'
                                    : 'text-[#242238] dark:text-dark-on-surface hover:bg-[#F5F2FF] dark:hover:bg-[#2A2247]')"
                            x-text="cell.day"
                        ></button>
                    </template>
                </div>
            </template>
        </div>
    </div>
</div>
