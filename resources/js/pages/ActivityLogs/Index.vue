<script setup>
import { Head } from '@inertiajs/vue3';
import AppLayout from '../../layouts/AppLayout.vue';
import Pagination from '../../components/Pagination.vue';
import { formatTimeWib } from '../../lib/format.js';

defineProps({
    activityLogs: { type: Object, default: () => ({ data: [], links: [] }) },
});
</script>

<template>
    <Head title="Riwayat Aktivitas" />
    <AppLayout title="Riwayat Aktivitas">
        <div class="space-y-4">
            <section class="rounded-xl border border-line bg-white p-5 shadow-card" aria-labelledby="activity-heading">
                <h2 id="activity-heading" class="text-[17px] font-semibold text-slate-900">Semua Aktivitas Sistem</h2>
                <p class="mt-0.5 text-xs text-slate-500">Catatan lengkap aktivitas transaksi, stok, dan pengaturan.</p>

                <div v-if="!activityLogs.data.length" class="mt-6 flex flex-col items-center justify-center rounded-xl border border-dashed border-line bg-slate-50/60 px-4 py-12 text-center">
                    <span class="material-symbols-outlined text-3xl text-slate-400" aria-hidden="true">history</span>
                    <p class="mt-2 text-sm font-semibold text-slate-800">Belum ada aktivitas tercatat.</p>
                </div>

                <ul v-else class="mt-4 divide-y divide-line">
                    <li v-for="log in activityLogs.data" :key="log.id" class="flex items-start justify-between gap-4 py-3.5 first:pt-0 last:pb-0">
                        <div class="min-w-0">
                            <p class="text-[13px] font-semibold leading-5 text-slate-900">{{ log.title }}</p>
                            <p v-if="log.detail" class="mt-0.5 text-[12px] leading-5 text-slate-600">{{ log.detail }}</p>
                        </div>
                        <time class="shrink-0 whitespace-nowrap pt-0.5 text-[11px] font-medium text-slate-500 tabular-nums">{{ formatTimeWib(log.created_at) }}</time>
                    </li>
                </ul>

                <div v-if="activityLogs.links && activityLogs.links.length > 3" class="mt-5 border-t border-line pt-4">
                    <Pagination :links="activityLogs.links" />
                </div>
            </section>
        </div>
    </AppLayout>
</template>
