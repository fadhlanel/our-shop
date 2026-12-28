<script setup>
import { computed, onBeforeUnmount, reactive, ref, watch } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AppLayout from '../../layouts/AppLayout.vue';
import Pagination from '../../components/Pagination.vue';
import StatusBadge from '../../components/StatusBadge.vue';
import { usePageLoading } from '../../composables/usePageLoading.js';
import { formatDate, formatDateTime, formatDateTimeLong, formatRupiah } from '../../lib/format.js';

const props = defineProps({
    sales: { type: Object, required: true },
    filters: {
        type: Object,
        default: () => ({ search: '', date: '', cashier: '' }),
    },
    cashiers: { type: Array, default: () => [] },
    selectedSale: { type: Object, default: null },
});

const loading = usePageLoading();
const filterState = reactive({
    search: props.filters.search ?? '',
    date: props.filters.date ?? '',
    cashier: String(props.filters.cashier ?? ''),
});

watch(
    () => props.filters,
    (next) => {
        if (document.activeElement?.id !== 'history-search') filterState.search = next.search ?? '';
        filterState.date = next.date ?? '';
        filterState.cashier = String(next.cashier ?? '');
    },
    { deep: true },
);

const hasActiveFilters = computed(() => Boolean(
    filterState.search.trim() || filterState.date || filterState.cashier,
));

function cleanParams(source) {
    const params = {};
    Object.entries(source).forEach(([key, value]) => {
        if (key === 'page') {
            if (value) params.page = value;
            return;
        }
        const stringValue = value === null || value === undefined ? '' : String(value).trim();
        if (stringValue !== '') params[key] = value;
    });
    return params;
}

function fetchHistory(overrides = {}, extra = {}) {
    const params = cleanParams({ ...filterState, ...overrides, ...extra });
    router.get('/sales/history', params, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

let searchTimer = null;
function onSearchInput() {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => fetchHistory(), 350);
}

function applyNow() {
    clearTimeout(searchTimer);
    fetchHistory();
}

function resetFilters() {
    clearTimeout(searchTimer);
    filterState.search = '';
    filterState.date = '';
    filterState.cashier = '';
    fetchHistory();
}

function selectSale(sale) {
    fetchHistory({ invoice: sale.invoice_number }, { page: props.sales.current_page > 1 ? props.sales.current_page : null });
}

function goToPage(page) {
    fetchHistory({}, { page });
}

function isSelected(sale) {
    return props.selectedSale?.id === sale.id;
}

function receiptUrl(sale) {
    return `/sales/${sale.id}/receipt`;
}

onBeforeUnmount(() => clearTimeout(searchTimer));
</script>

<template>
    <Head title="Riwayat Transaksi" />
    <AppLayout title="Riwayat Transaksi">
        <!-- Filters -->
        <section class="rounded-xl border border-line bg-white p-5 shadow-card" aria-label="Filter riwayat transaksi" :aria-busy="loading">
            <div class="grid grid-cols-1 gap-4 md:grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)_minmax(0,1fr)]">
                <div>
                    <label for="history-search" class="mb-1.5 block text-[11px] font-semibold text-slate-800">Cari Nomor Transaksi</label>
                    <div class="relative">
                        <span class="material-symbols-outlined pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-lg text-slate-500" aria-hidden="true">search</span>
                        <input
                            id="history-search"
                            v-model="filterState.search"
                            type="search"
                            placeholder="Contoh: TRX-20261222-048"
                            autocomplete="off"
                            spellcheck="false"
                            class="min-h-11 w-full rounded-lg border border-line bg-slate-50 py-2 pl-9 pr-3 font-mono text-xs text-slate-900 placeholder:font-sans placeholder:text-slate-400 focus:border-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary/20"
                            @input="onSearchInput"
                            @keydown.enter.prevent="applyNow"
                        />
                    </div>
                </div>

                <div>
                    <label for="history-date" class="mb-1.5 block text-[11px] font-semibold text-slate-800">Tanggal Transaksi</label>
                    <input
                        id="history-date"
                        v-model="filterState.date"
                        type="date"
                        class="min-h-11 w-full rounded-lg border border-line bg-slate-50 px-3 text-xs text-slate-900 focus:border-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary/20"
                        @change="fetchHistory()"
                    />
                </div>

                <div>
                    <label for="history-cashier" class="mb-1.5 block text-[11px] font-semibold text-slate-800">Kasir</label>
                    <select
                        id="history-cashier"
                        v-model="filterState.cashier"
                        class="min-h-11 w-full rounded-lg border border-line bg-slate-50 px-3 text-xs text-slate-900 focus:border-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary/20"
                        @change="fetchHistory()"
                    >
                        <option value="">Semua Kasir</option>
                        <option v-for="cashier in cashiers" :key="cashier.id" :value="String(cashier.id)">{{ cashier.name }}</option>
                    </select>
                </div>
            </div>

            <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <button
                        v-if="hasActiveFilters"
                        type="button"
                        class="inline-flex min-h-11 items-center gap-1 rounded-lg px-2 text-[11px] font-semibold text-primary hover:bg-primary-soft focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                        @click="resetFilters"
                    >
                        <span class="material-symbols-outlined text-base" aria-hidden="true">filter_alt_off</span>
                        Reset Filter
                    </button>
                    <p v-if="filterState.date" class="text-[11px] text-slate-500">Menampilkan transaksi tanggal {{ formatDate(filterState.date) }}</p>
                </div>
                <span v-if="loading" class="inline-flex items-center gap-1.5 text-[11px] font-medium text-primary" role="status">
                    <span class="material-symbols-outlined animate-spin text-base" aria-hidden="true">progress_activity</span>
                    Memuat transaksi...
                </span>
            </div>
        </section>

        <div class="mt-4 grid grid-cols-1 items-start gap-4 xl:grid-cols-[minmax(0,1.6fr)_minmax(300px,0.85fr)]">
            <!-- Transaction table -->
            <section class="rounded-xl border border-line bg-white p-5 shadow-card" aria-labelledby="history-table-heading">
                <h2 id="history-table-heading" class="sr-only">Daftar Transaksi</h2>

                <div v-if="!sales.data.length" class="flex flex-col items-center justify-center rounded-xl border border-dashed border-line bg-slate-50/60 px-4 py-14 text-center">
                    <span class="material-symbols-outlined text-4xl text-slate-400" aria-hidden="true">receipt_long</span>
                    <template v-if="hasActiveFilters">
                        <p class="mt-2 text-sm font-semibold text-slate-800">Transaksi tidak ditemukan.</p>
                        <p class="mt-1 max-w-sm text-xs leading-5 text-slate-500">Coba kata kunci, tanggal, atau kasir yang berbeda.</p>
                        <button
                            type="button"
                            class="mt-4 inline-flex min-h-11 items-center justify-center rounded-lg border border-line bg-white px-4 text-xs font-semibold text-slate-700 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                            @click="resetFilters"
                        >Reset Filter</button>
                    </template>
                    <template v-else>
                        <p class="mt-2 text-sm font-semibold text-slate-800">Belum ada transaksi.</p>
                        <p class="mt-1 max-w-sm text-xs leading-5 text-slate-500">Transaksi yang diproses di Kasir akan tampil di halaman ini.</p>
                    </template>
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="w-full min-w-[620px] text-left text-[12.5px]">
                        <thead>
                            <tr class="border-b border-line text-[11px] font-medium text-slate-500">
                                <th scope="col" class="py-3 pr-3 font-medium">No. Transaksi</th>
                                <th scope="col" class="px-3 py-3 font-medium">Tanggal &amp; Jam</th>
                                <th scope="col" class="px-3 py-3 font-medium">Kasir</th>
                                <th scope="col" class="px-3 py-3 font-medium">Metode</th>
                                <th scope="col" class="px-3 py-3 text-right font-medium">Total</th>
                                <th scope="col" class="py-3 pl-3 text-right font-medium">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="sale in sales.data"
                                :key="sale.id"
                                class="border-b border-slate-100 transition-colors last:border-0"
                                :class="isSelected(sale) ? 'bg-primary-soft/50' : 'hover:bg-slate-50/70'"
                            >
                                <td class="py-3.5 pr-3">
                                    <button
                                        type="button"
                                        class="text-left font-mono text-[11.5px] font-semibold text-primary hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                                        :aria-label="`Lihat detail transaksi ${sale.invoice_number}`"
                                        @click="selectSale(sale)"
                                    >{{ sale.invoice_number }}</button>
                                </td>
                                <td class="whitespace-nowrap px-3 py-3.5 text-slate-700 tabular-nums">{{ formatDateTime(sale.created_at) }}</td>
                                <td class="whitespace-nowrap px-3 py-3.5 text-slate-800">{{ sale.cashier_name }}</td>
                                <td class="whitespace-nowrap px-3 py-3.5 text-slate-700">{{ sale.payment_label }}</td>
                                <td class="whitespace-nowrap px-3 py-3.5 text-right font-semibold text-slate-900 tabular-nums">{{ formatRupiah(sale.total) }}</td>
                                <td class="whitespace-nowrap py-3 pl-3 text-right">
                                    <button
                                        type="button"
                                        class="inline-flex min-h-11 items-center justify-center rounded-lg px-3 text-[11.5px] font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                                        :class="isSelected(sale) ? 'bg-primary text-white' : 'text-primary hover:bg-primary-soft'"
                                        :aria-pressed="isSelected(sale)"
                                        @click="selectSale(sale)"
                                    >Detail</button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <Pagination
                    v-if="sales.data.length"
                    :page="sales.current_page"
                    :last-page="sales.last_page"
                    :from="sales.from"
                    :to="sales.to"
                    :total="sales.total"
                    label="transaksi"
                    @change="goToPage"
                />
            </section>

            <!-- Detail panel -->
            <aside class="rounded-xl border border-line bg-white p-5 shadow-card" aria-labelledby="sale-detail-heading" aria-live="polite">
                <div class="flex items-center justify-between gap-2">
                    <h2 id="sale-detail-heading" class="text-[16px] font-semibold text-slate-900">Detail Transaksi</h2>
                    <StatusBadge v-if="selectedSale" tone="blue">{{ selectedSale.status }}</StatusBadge>
                </div>

                <div v-if="!selectedSale" class="mt-4 flex flex-col items-center justify-center rounded-xl border border-dashed border-line bg-slate-50/60 px-4 py-12 text-center">
                    <span class="material-symbols-outlined text-4xl text-slate-400" aria-hidden="true">receipt</span>
                    <p class="mt-2 text-sm font-semibold text-slate-800">Belum ada transaksi dipilih.</p>
                    <p class="mt-1 max-w-[240px] text-xs leading-5 text-slate-500">Pilih salah satu transaksi di tabel untuk melihat rincian dan mencetak ulang struk.</p>
                </div>

                <template v-else>
                    <div class="mt-3.5 rounded-lg bg-slate-100 p-4">
                        <p class="break-words font-mono text-xs font-semibold leading-5 text-slate-900">{{ selectedSale.invoice_number }}</p>
                        <p class="mt-1 text-[11px] leading-4 text-slate-600">
                            {{ formatDateTimeLong(selectedSale.created_at) }} • Kasir: {{ selectedSale.cashier_name }}
                        </p>

                        <div class="my-3 border-t border-dashed border-slate-300"></div>

                        <ul class="space-y-2">
                            <li v-for="item in selectedSale.items" :key="item.id" class="flex items-start justify-between gap-3 text-[11.5px] leading-4">
                                <span class="min-w-0 text-slate-800">
                                    {{ item.product_name }}
                                    <span class="whitespace-nowrap text-slate-500">({{ item.quantity }} {{ item.unit }})</span>
                                </span>
                                <span class="shrink-0 font-medium text-slate-900 tabular-nums">{{ formatRupiah(item.subtotal) }}</span>
                            </li>
                        </ul>

                        <div class="my-3 border-t border-dashed border-slate-300"></div>

                        <dl class="space-y-1.5 text-[11px] leading-4">
                            <div v-if="selectedSale.discount > 0" class="flex items-center justify-between gap-3">
                                <dt class="text-slate-600">SUBTOTAL</dt>
                                <dd class="text-slate-700 tabular-nums">{{ formatRupiah(selectedSale.subtotal) }}</dd>
                            </div>
                            <div v-if="selectedSale.discount > 0" class="flex items-center justify-between gap-3">
                                <dt class="text-slate-600">DISKON</dt>
                                <dd class="text-red-700 tabular-nums">− {{ formatRupiah(selectedSale.discount) }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <dt class="font-bold uppercase tracking-wide text-slate-900">Total</dt>
                                <dd class="font-bold text-slate-900 tabular-nums">{{ formatRupiah(selectedSale.total) }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <dt class="uppercase tracking-wide text-slate-600">{{ selectedSale.payment_label }}</dt>
                                <dd class="text-slate-800 tabular-nums">{{ formatRupiah(selectedSale.paid) }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <dt class="font-semibold uppercase tracking-wide text-primary">Kembalian</dt>
                                <dd class="font-semibold text-primary tabular-nums">{{ formatRupiah(selectedSale.change) }}</dd>
                            </div>
                        </dl>
                    </div>

                    <a
                        :href="receiptUrl(selectedSale)"
                        target="_blank"
                        rel="noopener"
                        class="mt-4 inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-lg bg-primary px-4 text-xs font-semibold text-white transition-colors hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                    >
                        <span class="material-symbols-outlined text-base" aria-hidden="true">print</span>
                        Cetak Ulang Struk
                    </a>
                    <p class="mt-2 text-center text-[10.5px] leading-4 text-slate-500">Struk terbuka di tab baru dan siap dicetak.</p>
                </template>
            </aside>
        </div>
    </AppLayout>
</template>
