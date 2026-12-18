<script setup>
import { Head } from '@inertiajs/vue3';

defineProps({
    appName: String,
});
</script>

<template>
    <Head title="Beranda" />

    <main class="min-h-screen flex items-center justify-center p-6">
        <div class="w-full max-w-md rounded-xl border border-slate-200 bg-white p-8 text-center shadow-sm">
            <h1 class="text-2xl font-semibold text-slate-900">{{ appName }}</h1>
            <p class="mt-2 text-sm text-slate-500">
                Fondasi Laravel + Inertia + Vue 3 + Tailwind siap.
            </p>
        </div>
    </main>
</template>
