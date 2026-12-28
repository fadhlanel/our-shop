<script setup>
defineProps({
    page: { type: Number, default: 1 },
    lastPage: { type: Number, default: 1 },
    from: { type: Number, default: 0 },
    to: { type: Number, default: 0 },
    total: { type: Number, default: 0 },
    label: { type: String, default: 'data' },
});
const emit = defineEmits(['change']);
</script>

<template>
    <div v-if="total > 0" class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4 text-xs text-slate-500">
        <p>Menampilkan {{ from }}–{{ to }} dari {{ total }} {{ label }}</p>
        <nav v-if="lastPage > 1" class="flex items-center gap-2" aria-label="Navigasi halaman">
            <button
                type="button"
                class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg border border-line bg-white text-slate-700 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 disabled:cursor-not-allowed disabled:opacity-40"
                :disabled="page <= 1"
                aria-label="Halaman sebelumnya"
                @click="emit('change', page - 1)"
            >
                <span class="material-symbols-outlined text-lg" aria-hidden="true">chevron_left</span>
            </button>
            <span class="px-1 text-slate-600" aria-live="polite">Halaman {{ page }} dari {{ lastPage }}</span>
            <button
                type="button"
                class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg border border-line bg-white text-slate-700 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 disabled:cursor-not-allowed disabled:opacity-40"
                :disabled="page >= lastPage"
                aria-label="Halaman berikutnya"
                @click="emit('change', page + 1)"
            >
                <span class="material-symbols-outlined text-lg" aria-hidden="true">chevron_right</span>
            </button>
        </nav>
    </div>
</template>
