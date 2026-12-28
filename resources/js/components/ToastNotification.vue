<script setup>
import { onBeforeUnmount, ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';

const page = usePage();
const visible = ref(false);
const tone = ref('success');
const message = ref('');
let timer = null;

function show(text, type = 'success') {
    message.value = text;
    tone.value = type;
    visible.value = true;
    clearTimeout(timer);
    timer = setTimeout(() => {
        visible.value = false;
    }, 5500);
}

function dismiss() {
    visible.value = false;
    clearTimeout(timer);
}

watch(
    () => [page.props.flash?.success, page.props.flash?.error],
    ([success, error]) => {
        if (success) show(success, 'success');
        else if (error) show(error, 'error');
    },
    { immediate: true },
);

onBeforeUnmount(() => clearTimeout(timer));
</script>

<template>
    <div
        v-if="visible"
        class="fixed right-4 top-4 z-[70] flex max-w-sm items-start gap-3 rounded-xl border bg-white p-4 shadow-lg"
        :class="tone === 'success' ? 'border-emerald-200' : 'border-red-200'"
        :role="tone === 'success' ? 'status' : 'alert'"
    >
        <span
            class="material-symbols-outlined text-xl"
            :class="tone === 'success' ? 'text-emerald-600' : 'text-red-600'"
            aria-hidden="true"
        >{{ tone === 'success' ? 'check_circle' : 'error' }}</span>
        <p class="flex-1 text-sm leading-5 text-slate-700">{{ message }}</p>
        <button
            type="button"
            class="inline-flex min-h-8 min-w-8 items-center justify-center rounded-md text-slate-400 hover:bg-slate-100 hover:text-slate-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
            aria-label="Tutup notifikasi"
            @click="dismiss"
        >
            <span class="material-symbols-outlined text-lg" aria-hidden="true">close</span>
        </button>
    </div>
</template>
