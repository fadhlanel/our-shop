<script setup>
import { computed, watch } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '../../layouts/AppLayout.vue';
import StatusBadge from '../../components/StatusBadge.vue';
import { formatTimeWib } from '../../lib/format.js';

const props = defineProps({
    storeSetting: {
        type: Object,
        default: () => ({ name: '', address_contact: '', receipt_footer: '', logo_url: null, qris_url: null }),
    },
    activityLogs: { type: Array, default: () => [] },
});

const page = usePage();
const currentUser = computed(() => page.props.auth?.user ?? null);

/* Store settings */
const storeForm = useForm({
    name: props.storeSetting.name ?? '',
    address_contact: props.storeSetting.address_contact ?? '',
    receipt_footer: props.storeSetting.receipt_footer ?? '',
    logo: null,
    qris: null,
});

watch(
    () => props.storeSetting,
    (next) => {
        if (storeForm.processing) return;
        storeForm.name = next?.name ?? '';
        storeForm.address_contact = next?.address_contact ?? '';
        storeForm.receipt_footer = next?.receipt_footer ?? '';
    },
    { deep: true },
);

function submitStore() {
    storeForm.post('/settings/store', {
        forceFormData: true,
        preserveScroll: true,
    });
}

function inputClass(hasError) {
    return hasError
        ? 'border-red-300 bg-red-50/40 focus:border-red-500 focus:ring-red-100'
        : 'border-line bg-white focus:border-primary focus:ring-primary/20';
}
</script>

<template>
    <Head title="Pengaturan Toko" />
    <AppLayout title="Pengaturan Toko">
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-[1fr_380px] items-start">
            <div class="space-y-4">
                <!-- Store settings card -->
                <section class="rounded-xl border border-line bg-white p-5 shadow-card" aria-labelledby="store-settings-heading">
                    <h2 id="store-settings-heading" class="text-[17px] font-semibold text-slate-900">Identitas Toko</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Nama dan kontak ini tampil di struk serta laporan cetak.</p>

                    <form class="mt-4 space-y-3.5" novalidate @submit.prevent="submitStore">
                        <div>
                            <label class="mb-1 block text-[11px] font-semibold text-slate-800">Logo Toko</label>
                            <input type="file" @input="storeForm.logo = $event.target.files[0]" class="block w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-primary/10 file:text-primary hover:file:bg-primary/20"/>
                            <img v-if="storeSetting.logo_url" :src="storeSetting.logo_url" class="mt-2 h-16 w-16 rounded-full object-cover" />
                        </div>
                        <div>
                            <label class="mb-1 block text-[11px] font-semibold text-slate-800">QRIS Toko</label>
                            <input type="file" @input="storeForm.qris = $event.target.files[0]" class="block w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-primary/10 file:text-primary hover:file:bg-primary/20"/>
                            <img v-if="storeSetting.qris_url" :src="storeSetting.qris_url" class="mt-2 h-32 w-32 rounded-lg object-cover" />
                        </div>
                        <div>
                            <label for="store-name" class="mb-1 block text-[11px] font-semibold text-slate-800">Nama Toko</label>
                            <input
                                id="store-name"
                                v-model="storeForm.name"
                                type="text"
                                maxlength="255"
                                autocomplete="organization"
                                class="min-h-11 w-full rounded-lg border px-3 text-[13px] text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-2"
                                :class="inputClass(Boolean(storeForm.errors.name))"
                                :aria-invalid="Boolean(storeForm.errors.name)"
                                :aria-describedby="storeForm.errors.name ? 'store-name-error' : undefined"
                                :disabled="storeForm.processing"
                                @input="storeForm.clearErrors('name')"
                            />
                            <p v-if="storeForm.errors.name" id="store-name-error" role="alert" class="mt-1.5 text-xs font-medium text-red-700">{{ storeForm.errors.name }}</p>
                        </div>

                        <div>
                            <label for="store-address" class="mb-1 block text-[11px] font-semibold text-slate-800">Alamat &amp; Kontak Toko</label>
                            <input
                                id="store-address"
                                v-model="storeForm.address_contact"
                                type="text"
                                maxlength="500"
                                placeholder="Contoh: Jl. Pasar Baru No. 18, Bandung - 0812-0000-8899"
                                class="min-h-11 w-full rounded-lg border px-3 text-[13px] text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-2"
                                :class="inputClass(Boolean(storeForm.errors.address_contact))"
                                :aria-invalid="Boolean(storeForm.errors.address_contact)"
                                :disabled="storeForm.processing"
                                @input="storeForm.clearErrors('address_contact')"
                            />
                            <p v-if="storeForm.errors.address_contact" role="alert" class="mt-1.5 text-xs font-medium text-red-700">{{ storeForm.errors.address_contact }}</p>
                        </div>

                        <div>
                            <label for="store-footer" class="mb-1 block text-[11px] font-semibold text-slate-800">Format Struk &amp; Catatan Kaki</label>
                            <input
                                id="store-footer"
                                v-model="storeForm.receipt_footer"
                                type="text"
                                maxlength="255"
                                placeholder="Thermal 58mm - Terima kasih sudah berbelanja"
                                class="min-h-11 w-full rounded-lg border px-3 text-[13px] text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-2"
                                :class="inputClass(Boolean(storeForm.errors.receipt_footer))"
                                :aria-invalid="Boolean(storeForm.errors.receipt_footer)"
                                :disabled="storeForm.processing"
                                @input="storeForm.clearErrors('receipt_footer')"
                            />
                            <p v-if="storeForm.errors.receipt_footer" role="alert" class="mt-1.5 text-xs font-medium text-red-700">{{ storeForm.errors.receipt_footer }}</p>
                        </div>

                        <button
                            type="submit"
                            class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg bg-primary px-5 text-xs font-semibold text-white transition-colors hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
                            :disabled="storeForm.processing"
                        >
                            <span v-if="storeForm.processing" class="material-symbols-outlined animate-spin text-base" aria-hidden="true">progress_activity</span>
                            {{ storeForm.processing ? 'Menyimpan...' : 'Simpan Pengaturan' }}
                        </button>
                    </form>
                </section>

                <!-- Owner account info -->
                <section class="rounded-xl border border-line bg-white p-5 shadow-card" aria-labelledby="owner-account-heading">
                    <div class="flex items-center justify-between gap-2">
                        <h2 id="owner-account-heading" class="text-[17px] font-semibold text-slate-900">Akun Pemilik</h2>
                        <StatusBadge tone="blue">Satu Perangkat</StatusBadge>
                    </div>

                    <div class="mt-3.5 flex items-center gap-3 rounded-xl bg-slate-50 px-4 py-3.5">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-sky-100 text-xs font-semibold text-sky-700" aria-hidden="true">
                            {{ (currentUser?.name || 'P').charAt(0).toUpperCase() }}
                        </span>
                        <div class="min-w-0">
                            <p class="truncate text-[13px] font-semibold leading-5 text-slate-900">{{ currentUser?.name ?? '-' }}</p>
                            <p class="truncate font-mono text-[11px] leading-4 text-slate-500">{{ currentUser?.username ?? '-' }}</p>
                        </div>
                    </div>

                    <p class="mt-3 text-[11px] leading-4 text-slate-500">
                        Aplikasi ini dipakai pada satu perangkat dengan satu akun pemilik. Tidak ada akun kasir atau karyawan tambahan.
                    </p>
                </section>
            </div>

            <!-- Sidebar Activity log -->
            <aside class="sticky top-6 hidden lg:block">
                <section class="rounded-xl border border-line bg-white p-5 shadow-card" aria-labelledby="activity-log-heading">
                    <h2 id="activity-log-heading" class="mb-4 text-[17px] font-semibold text-slate-900">Riwayat Aktivitas</h2>

                    <div v-if="!activityLogs.length" class="flex flex-col items-center justify-center rounded-xl border border-dashed border-line bg-slate-50/60 px-4 py-10 text-center">
                        <span class="material-symbols-outlined text-3xl text-slate-400" aria-hidden="true">history</span>
                        <p class="mt-2 text-sm font-semibold text-slate-800">Belum ada aktivitas.</p>
                    </div>

                    <ul v-else class="space-y-3">
                        <li v-for="log in activityLogs" :key="log.id" class="flex items-start justify-between gap-4 rounded-xl border border-line bg-white px-4 py-3">
                            <div class="min-w-0">
                                <p class="text-[12.5px] font-semibold leading-5 text-slate-900">{{ log.title }}</p>
                                <p v-if="log.detail" class="mt-0.5 text-[11px] leading-5 text-slate-600">{{ log.detail }}</p>
                            </div>
                            <time class="shrink-0 whitespace-nowrap pt-0.5 text-[10px] font-medium text-slate-500 tabular-nums">{{ formatTimeWib(log.created_at) }}</time>
                        </li>
                    </ul>
                </section>
            </aside>
        </div>
    </AppLayout>
</template>
