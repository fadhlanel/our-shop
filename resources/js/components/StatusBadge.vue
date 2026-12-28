<script setup>
import { computed } from 'vue';

const props = defineProps({
    tone: { type: String, default: 'blue' },
});

const tones = {
    blue: 'bg-sky-100 text-sky-700',
    amber: 'bg-amber-100 text-amber-800',
    red: 'bg-red-100 text-red-700',
    slate: 'bg-slate-100 text-slate-600',
    green: 'bg-emerald-100 text-emerald-700',
    teal: 'bg-teal-100 text-teal-700',
};

const toneClass = computed(() => tones[props.tone] || tones.blue);
</script>

<template>
    <span class="inline-flex items-center justify-center whitespace-nowrap rounded-full px-2.5 py-1 text-[11px] font-semibold leading-none" :class="toneClass">
        <slot />
    </span>
</template>
