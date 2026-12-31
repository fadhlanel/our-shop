<script setup>
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '../../layouts/AppLayout.vue';
import ModalDialog from '../../components/ModalDialog.vue';
import { formatDateTimeLong, formatRupiah, initials } from '../../lib/format.js';
import { computed, ref } from 'vue';

const props = defineProps({
    debts: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
});

const page = usePage();
const filters = ref({ search: props.filters?.search ?? '', status: props.filters?.status ?? '' });
const payForm = useForm({});
const payTarget = ref(null);
const searchInput = ref(null);

const statusMeta = {
    unpaid: { label: 'Belum Lunas', classes: 'bg-amber-100 text-amber-800' },
    paid: { label: 'Lunas', classes: 'bg-emerald-100 text-emerald-800' },
};

const summary = computed(() => {
    const open = props.debts.filter((debt) => debt.status !== 'paid');
    return {
        openCount: open.length,
        openTotal: open.reduce((sum, debt) => sum + Number(debt.remaining_amount ?? 0), 0),
    };
});

const statusOptions = [
    { value: '', label: 'Semua' },
    { value: 'unpaid', label: 'Belum Lunas' },
    { value: 'paid', label: 'Lunas' },
];

function applyFilters() {
    router.get('/debts', {
        search: filters.value.search,
        status: filters.value.status,
    }, {
        preserveState: true,
        preserveScroll: true,
        only: ['debts', 'filters'],
    });
}

function clearFilters() {
    filters.value = { search: '', status: '' };
    applyFilters();
}

function openPay(debt) {
    payTarget.value = debt;
    payForm.reset();
}

function cancelPay() {
    payTarget.value = null;
}

function confirmPay() {
    if (!payTarget.value) return;
    payForm.post(`/debts/${payTarget.value.id}/pay`, {
        onSuccess: () => {
            payTarget.value = null;
        },
        onError: () => {
            payForm.processing = false;
        },
    });
}

const notice = computed(() => page.props.flash?.success ?? '');
</script>

<template>
    <Head title="Hutang Piutang" />

    <AppLayout title="Hutang Piutang">
        <template #actions>
            <Link
                href="/sales"
                class="inline-flex min-h-11 items-center gap-2 rounded-lg bg-primary px-4 text-sm font-semibold text-white transition-colors hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
            >
                <span class="material-symbols-outlined text-lg" aria-hidden="true">add_shopping_cart</span>
                Transaksi Baru
            </Link>
        </template>

        <p v-if="notice" role="status" class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ notice }}
        </p>

        <div class="grid gap-3 sm:grid-cols-3">
            <div class="rounded-xl border border-line bg-white p-4 shadow-card">
                <p class="text-xs font-medium text-slate-500">Utang Belum Lunas</p>
                <p class="mt-1 text-[22px] font-bold leading-7 tabular-nums text-slate-900">{{ summary.openCount }}</p>
            </div>
            <div class="rounded-xl border border-line bg-white p-4 shadow-card">
                <p class="text-xs font-medium text-slate-500">Sisa Utang</p>
                <p class="mt-1 text-[22px] font-bold leading-7 tabular-nums text-slate-900">{{ formatRupiah(summary.openTotal) }}</p>
            </div>
            <div class="rounded-xl border border-line bg-white p-4 shadow-card">
                <p class="text-xs font-medium text-slate-500">Total Ditagih</p>
                <p class="mt-1 text-[22px] font-bold leading-7 tabular-nums text-slate-900">
                    {{ formatRupiah(props.debts.reduce((sum, debt) => sum + Number(debt.total_amount ?? 0), 0)) }}
                </p>
            </div>
        </div>

        <div class="mt-4 flex flex-col gap-2 rounded-xl border border-line bg-white p-3 shadow-card sm:flex-row sm:items-center sm:justify-between">
            <div class="relative w-full sm:max-w-xs">
                <span class="material-symbols-outlined pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xl text-slate-400" aria-hidden="true">search</span>
                <input
                    ref="searchInput"
                    v-model="filters.search"
                    type="search"
                    placeholder="Cari nama pelanggan"
                    aria-label="Cari nama pelanggan"
                    autocomplete="off"
                    class="h-11 w-full rounded-lg border border-line bg-slate-50/60 pl-10 pr-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary/20"
                    @keyup.enter="applyFilters"
                />
            </div>
            <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Filter status utang">
                <button
                    v-for="option in statusOptions"
                    :key="option.value || 'all'"
                    type="button"
                    class="min-h-10 rounded-lg border px-3 text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                    :class="filters.status === option.value ? 'border-primary bg-primary text-white' : 'border-line bg-white text-slate-600 hover:bg-slate-100'"
                    :aria-pressed="filters.status === option.value"
                    @click="filters.status = option.value; applyFilters()"
                >{{ option.label }}</button>
            </div>
        </div>

        <div class="mt-4 rounded-lg bg-white shadow-card">
            <div class="table-frame">
                <table class="min-w-[900px]">
                    <thead>
                        <tr>
                            <th scope="col">Pelanggan</th>
                            <th scope="col">Transaksi</th>
                            <th scope="col" class="text-right">Total</th>
                            <th scope="col" class="text-right">Sisa</th>
                            <th scope="col">Jatuh Tempo</th>
                            <th scope="col" class="text-center">Status</th>
                            <th scope="col" class="w-32 text-center">Aksi Cepat</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="debt in debts" :key="debt.id" class="align-top">
                            <td>
                                <div class="flex items-center gap-3">
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-sky-100 text-xs font-semibold text-sky-700" aria-hidden="true">
                                        {{ initials(debt.customer_name) }}
                                    </span>
                                    <div class="min-w-0">
                                        <p class="flex flex-wrap items-center gap-2 font-semibold text-slate-900">
                                            {{ debt.customer_name }}
                                            <span v-if="debt.transaction_count > 1" class="rounded-full bg-sky-100 px-2 py-0.5 text-[11px] font-semibold text-sky-700">
                                                {{ debt.transaction_count }} transaksi
                                            </span>
                                        </p>
                                        <p class="text-xs text-slate-500">{{ formatDateTimeLong(debt.created_at) }}</p>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="space-y-3">
                                    <div
                                        v-for="sale in debt.sales"
                                        :key="sale.id ?? sale.invoice_number"
                                        class="rounded-lg border border-line/60 p-2.5"
                                    >
                                        <div class="flex items-center justify-between gap-3">
                                            <Link
                                                :href="`/sales/${sale.id}`"
                                                class="group font-medium text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                                                :aria-label="`Lihat detail transaksi ${sale.invoice_number ?? ''}`"
                                            >
                                                <span class="group-hover:underline">{{ sale.invoice_number }}</span>
                                            </Link>
                                            <span
                                                v-if="debt.transaction_count > 1"
                                                class="inline-flex whitespace-nowrap rounded-full px-2 py-0.5 text-[11px] font-semibold"
                                                :class="statusMeta[sale.status]?.classes ?? 'bg-slate-100 text-slate-700'"
                                            >{{ statusMeta[sale.status]?.label ?? sale.status }}</span>
                                        </div>
                                        <p class="mt-1 text-xs text-slate-500">{{ sale.items?.length ?? 0 }} barang · {{ sale.due_date ? formatDateTimeLong(sale.due_date) : 'Tanpa jatuh tempo' }}</p>
                                        <p v-if="sale.status === 'unpaid'" class="mt-1 text-xs font-medium text-red-700">
                                            Sisa {{ formatRupiah(sale.remaining_amount) }}
                                        </p>
                                        <ul v-if="sale.items?.length" class="mt-2 space-y-1">
                                            <li
                                                v-for="item in sale.items"
                                                :key="item.id"
                                                class="flex items-baseline justify-between gap-3 text-xs text-slate-600"
                                            >
                                                <span class="min-w-0 truncate">{{ item.quantity }} × {{ item.product_name }}</span>
                                                <span class="shrink-0 tabular-nums text-slate-500">{{ formatRupiah(item.subtotal) }}</span>
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </td>
                            <td class="whitespace-nowrap text-right font-medium text-slate-900">{{ formatRupiah(debt.total_amount) }}</td>
                            <td class="whitespace-nowrap text-right font-semibold" :class="Number(debt.remaining_amount) > 0 ? 'text-red-700' : 'text-emerald-700'">
                                {{ formatRupiah(debt.remaining_amount) }}
                            </td>
                            <td class="text-slate-600">{{ debt.due_date ? formatDateTimeLong(debt.due_date) : '—' }}</td>
                            <td class="text-center align-middle">
                                <span
                                    class="inline-flex whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold"
                                    :class="statusMeta[debt.status]?.classes ?? 'bg-slate-100 text-slate-700'"
                                >{{ statusMeta[debt.status]?.label ?? debt.status }}</span>
                            </td>
                            <td class="text-center align-middle">
                                <button
                                    v-if="debt.status === 'unpaid'"
                                    type="button"
                                    class="quick-action"
                                    :aria-label="`Lunasi utang ${debt.customer_name}`"
                                    @click="openPay(debt)"
                                >Lunasi</button>
                                <Link
                                    v-else-if="debt.sale?.id"
                                    :href="`/sales/${debt.sale.id}`"
                                    class="quick-action"
                                    :aria-label="`Detail transaksi ${debt.sale.invoice_number}`"
                                >Detail</Link>
                                <span v-else class="text-xs font-medium text-slate-500">—</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="!debts.length" class="flex flex-col items-center justify-center px-6 py-14 text-center">
                <span class="material-symbols-outlined text-4xl text-slate-400" aria-hidden="true">account_balance_wallet</span>
                <p class="mt-3 text-sm font-semibold text-slate-900">Belum ada utang</p>
                <p class="mt-1 max-w-md text-xs text-slate-500">Transaksi dengan metode Hutang akan muncul di sini.</p>
                <Link
                    href="/sales"
                    class="mt-4 inline-flex min-h-11 items-center rounded-lg border border-line bg-white px-4 text-xs font-semibold text-slate-700 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                >Buat Transaksi Hutang</Link>
            </div>
        </div>
    </AppLayout>

    <ModalDialog
        :open="Boolean(payTarget)"
        title="Konfirmasi Lunasi Utang"
        @close="cancelPay"
    >
        <template #footer>
            <button
                type="button"
                class="inline-flex min-h-11 items-center justify-center rounded-lg border border-line bg-white px-4 text-xs font-semibold text-slate-700 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                :disabled="payForm.processing"
                @click="cancelPay"
            >Batal</button>
            <button
                type="button"
                class="inline-flex min-h-11 items-center justify-center rounded-lg bg-primary px-4 text-xs font-semibold text-white transition-colors hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                :disabled="payForm.processing"
                @click="confirmPay"
            >
                <span v-if="payForm.processing" class="material-symbols-outlined animate-spin text-base" aria-hidden="true">progress_activity</span>
                <span v-else class="material-symbols-outlined text-base" aria-hidden="true">check</span>
                <span class="ml-1.5">Lunasi</span>
            </button>
        </template>

        <div v-if="payTarget" class="space-y-3">
            <p class="text-sm leading-6 text-slate-600">
                Lunasi seluruh sisa utang <strong class="text-slate-900">{{ payTarget.customer_name }}</strong>?
                <span v-if="payTarget.transaction_count > 1">Semua {{ payTarget.transaction_count }} transaksi yang belum lunas akan berstatus Lunas.</span>
                <span v-else>Transaksi ini akan berstatus Lunas dan sisa utang menjadi 0.</span>
            </p>
            <div class="grid grid-cols-2 gap-3 rounded-lg bg-slate-50 p-3.5 text-sm">
                <div>
                    <p class="text-xs text-slate-500">Utang</p>
                    <p class="font-semibold tabular-nums text-slate-900">{{ formatRupiah(payTarget.total_amount) }}</p>
                </div>
                <div>
                    <p class="text-xs text-slate-500">Sisa</p>
                    <p class="font-semibold tabular-nums text-red-700">{{ formatRupiah(payTarget.remaining_amount) }}</p>
                </div>
                <div class="col-span-2">
                    <p class="text-xs text-slate-500">Transaksi</p>
                    <p class="font-semibold text-slate-900">
                        <template v-if="payTarget.transaction_count > 1">{{ payTarget.transaction_count }} transaksi digabung</template>
                        <template v-else>{{ payTarget.sale?.invoice_number ?? '—' }}</template>
                    </p>
                </div>
            </div>
            <p v-if="payForm.errors.error" role="alert" class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700">
                {{ payForm.errors.error }}
            </p>
        </div>
    </ModalDialog>
</template>