<script setup>
import { nextTick, onBeforeUnmount, ref, useId, watch } from 'vue';

const props = defineProps({
    open: { type: Boolean, default: false },
    title: { type: String, required: true },
    maxWidth: { type: String, default: 'max-w-lg' },
});
const emit = defineEmits(['close']);

const dialogEl = ref(null);
const titleId = useId();

function requestClose() {
    emit('close');
}

function sync() {
    const el = dialogEl.value;
    if (!el) return;
    if (props.open && !el.open) {
        el.showModal();
    } else if (!props.open && el.open) {
        el.close();
    }
}

watch(() => props.open, async () => {
    await nextTick();
    sync();
});

function onBackdrop(event) {
    if (event.target === dialogEl.value) requestClose();
}

function onKeydown(event) {
    if (event.key === 'Escape' && props.open && dialogEl.value?.open) {
        event.preventDefault();
        requestClose();
    }
}

watch(() => props.open, (value) => {
    if (typeof document === 'undefined') return;
    if (value) document.addEventListener('keydown', onKeydown);
    else document.removeEventListener('keydown', onKeydown);
});

onBeforeUnmount(() => {
    document.removeEventListener('keydown', onKeydown);
    if (dialogEl.value?.open) dialogEl.value.close();
});
</script>

<template>
    <dialog
        ref="dialogEl"
        class="app-dialog m-auto w-[calc(100%-2rem)] rounded-xl border border-line bg-white p-0 text-slate-900 shadow-xl"
        :class="maxWidth"
        :aria-labelledby="titleId"
        @click="onBackdrop"
        @cancel.prevent="requestClose"
    >
        <div class="flex items-center justify-between gap-4 border-b border-line px-5 py-4">
            <h2 :id="titleId" class="text-base font-semibold text-slate-900">{{ title }}</h2>
            <button
                type="button"
                class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                aria-label="Tutup dialog"
                @click="requestClose"
            >
                <span class="material-symbols-outlined text-xl" aria-hidden="true">close</span>
            </button>
        </div>
        <div class="max-h-[75vh] overflow-y-auto px-5 py-5">
            <slot />
        </div>
        <div v-if="$slots.footer" class="flex flex-wrap items-center justify-end gap-2 border-t border-line px-5 py-4">
            <slot name="footer" />
        </div>
    </dialog>
</template>
