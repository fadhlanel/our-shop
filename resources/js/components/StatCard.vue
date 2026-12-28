<script setup>
import { computed } from 'vue';

const props = defineProps({
    label: { type: String, required: true },
    value: { type: [String, Number], required: true },
    sub: { type: String, default: '' },
    icon: { type: String, default: '' },
    tone: { type: String, default: 'slate' },
    iconTone: { type: String, default: 'text-primary' },
    subTone: { type: String, default: 'text-slate-500' },
    large: { type: Boolean, default: false },
});

const valueTones = {
    slate: 'text-slate-900',
    primary: 'text-primary',
    sky: 'text-sky-700',
    amber: 'text-amber-700',
    red: 'text-red-700',
};

const valueClass = computed(() => valueTones[props.tone] || valueTones.slate);
</script>

<template>
    <article class="rounded-xl border border-line bg-white p-5 shadow-card">
        <div class="flex items-start justify-between gap-3">
            <p class="text-xs font-medium leading-5 text-slate-600">{{ label }}</p>
            <span v-if="icon" class="material-symbols-outlined text-xl" :class="iconTone" aria-hidden="true">{{ icon }}</span>
        </div>
        <p
            class="mt-2 whitespace-nowrap font-bold tracking-tight tabular-nums"
            :class="[large ? 'text-[26px] leading-8 sm:text-[28px]' : 'text-2xl leading-8', valueClass]"
        >
            {{ value }}
        </p>
        <p v-if="sub" class="mt-2 text-xs leading-5" :class="subTone">{{ sub }}</p>
    </article>
</template>
