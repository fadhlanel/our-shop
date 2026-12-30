<script setup>
import { computed, ref, useId } from 'vue';
import { formatCompactRupiah, formatDateShort, formatRupiah } from '../lib/format.js';

const props = defineProps({
    series: { type: Array, required: true },
});

const gradientId = useId();
const axis = computed(() => {
    const peak = Math.max(1, ...props.series.map((day) => day.total));
    const magnitude = 10 ** Math.floor(Math.log10(peak / 4));
    const step = Math.max(1, Math.ceil(peak / 4 / magnitude) * magnitude);
    const intervals = Math.ceil(peak / step);
    return {
        max: intervals * step,
        ticks: Array.from({ length: intervals + 1 }, (_, i) => ({
            value: i * step,
            y: 100 - (i / intervals) * 100,
        })),
    };
});

// The line, markers and labels share the same percentages at every screen width.
const points = computed(() => props.series.map((day, i) => ({
    ...day,
    x: props.series.length === 1 ? 50 : (i / (props.series.length - 1)) * 100,
    y: 100 - (day.total / axis.value.max) * 100,
})));
const line = computed(() => points.value.map(({ x, y }) => `${x},${y}`).join(' '));
const labels = computed(() => {
    const last = points.value.length - 1;
    if (last < 7) return points.value;
    return Array.from({ length: 7 }, (_, i) => points.value[Math.round(i * last / 6)]);
});

const selectedIndex = ref(props.series.length - 1);
const showDetail = ref(false);
const selected = computed(() => points.value[selectedIndex.value]);

function inspectDay(index) {
    selectedIndex.value = index;
    showDetail.value = true;
}

function onPointerMove(event) {
    if (event.pointerType !== 'mouse' || event.buttons) return;
    const { left, width } = event.currentTarget.getBoundingClientRect();
    const position = Math.min(1, Math.max(0, (event.clientX - left) / width));
    inspectDay(Math.round(position * (points.value.length - 1)));
}
</script>

<template>
    <div class="pb-7 pl-14 pr-6 pt-3 text-[11px] text-slate-500 tabular-nums">
        <div class="relative h-48 rounded-sm focus-within:ring-2 focus-within:ring-primary/40 focus-within:ring-offset-4 sm:h-56">
            <div aria-hidden="true">
                <div
                    v-for="tick in axis.ticks"
                    :key="tick.value"
                    class="absolute inset-x-0 border-t"
                    :class="tick.value === 0 ? 'border-slate-300' : 'border-dashed border-slate-200'"
                    :style="{ top: tick.y + '%' }"
                >
                    <span class="absolute right-full mr-3 -translate-y-1/2 whitespace-nowrap">{{ formatCompactRupiah(tick.value) }}</span>
                </div>

                <svg class="absolute inset-0 h-full w-full overflow-visible" width="100%" height="100%">
                    <svg width="100%" height="100%" viewBox="0 0 100 100" preserveAspectRatio="none" overflow="visible">
                        <defs>
                            <linearGradient :id="gradientId" x1="0" y1="0" x2="0" y2="100" gradientUnits="userSpaceOnUse">
                                <stop offset="0" stop-color="#2563eb" stop-opacity="0.16" />
                                <stop offset="1" stop-color="#2563eb" stop-opacity="0.01" />
                            </linearGradient>
                        </defs>
                        <polygon :points="`0,100 ${line} 100,100`" :fill="`url(#${gradientId})`" />
                        <polyline :points="line" fill="none" stroke="#2563eb" stroke-width="2.5" vector-effect="non-scaling-stroke" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                    <line v-if="showDetail" :x1="selected.x + '%'" :x2="selected.x + '%'" y1="0" y2="100%" stroke="#60a5fa" stroke-dasharray="4 4" />
                    <template v-for="point in points" :key="point.date">
                        <circle
                            v-if="points.length <= 7 || point.is_today"
                            :cx="point.x + '%'" :cy="point.y + '%'" r="4"
                            stroke="#2563eb" stroke-width="2" :fill="point.is_today ? '#2563eb' : 'white'"
                        />
                    </template>
                    <circle v-if="showDetail" :cx="selected.x + '%'" :cy="selected.y + '%'" r="6" stroke="white" stroke-width="2" fill="#1e40af" />
                </svg>

                <span
                    v-for="(point, i) in labels"
                    :key="point.date"
                    class="absolute top-full mt-3 -translate-x-1/2 whitespace-nowrap"
                    :class="{
                        'font-semibold text-primary': point.is_today,
                        'hidden sm:block': i % 2 && i !== labels.length - 1,
                        'min-[390px]:block': points.length <= 7,
                    }"
                    :style="{ left: point.x + '%' }"
                >{{ points.length > 7 ? formatDateShort(point.date) : point.label }}</span>

                <div
                    v-if="showDetail"
                    class="absolute w-max rounded-lg bg-slate-900 px-3 py-2 text-center text-xs text-white shadow-md"
                    :class="selected.y < 35 ? 'mt-3' : '-mt-3 -translate-y-full'"
                    :style="{ top: selected.y + '%', left: selected.x + '%', translate: `-${selected.x}% 0` }"
                >
                    <p class="text-[11px] text-slate-300">{{ selected.full_label }}</p>
                    <p class="font-semibold">{{ formatRupiah(selected.total) }}</p>
                </div>
            </div>

            <input
                type="range"
                min="0"
                :max="points.length - 1"
                :value="selectedIndex"
                aria-label="Omzet per hari"
                :aria-valuetext="`${selected.full_label}, ${formatRupiah(selected.total)}`"
                class="absolute inset-0 h-full w-full cursor-crosshair opacity-0"
                @input="inspectDay($event.target.valueAsNumber)"
                @pointermove="onPointerMove"
                @pointerleave="$event.pointerType === 'mouse' && (showDetail = false)"
                @focus="showDetail = true"
                @blur="showDetail = false"
                @keydown.esc="showDetail = false"
            />
        </div>
    </div>
</template>
