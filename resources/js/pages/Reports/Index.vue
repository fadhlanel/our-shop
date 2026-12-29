<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import AppLayout from '../../layouts/AppLayout.vue';
import ModalDialog from '../../components/ModalDialog.vue';
import StatCard from '../../components/StatCard.vue';
import { usePageLoading } from '../../composables/usePageLoading.js';
import { formatDate, formatRupiah, todayInput } from '../../lib/format.js';

const props = defineProps({
    period: { type: String, default: 'weekly' },
    periodLabel: { type: String, default: '' },
    stats: {
        type: Object,
        default: () => ({ omzet: 0, hpp: 0, grossProfit: 0, margin: 0, expensesTotal: 0, expensesCount: 0, purchasesTotal: 0, stockValue: 0 }),
    },
    topProducts: { type: Array, default: () => [] },
    expenses: { type: Array, default: () => [] },
});

const loading = usePageLoading();

const periods = [
    { value: 'daily', label: 'Harian' },
    { value: 'weekly', label: 'Mingguan' },
    { value: 'monthly', label: 'Bulanan' },
];

function changePeriod(period) {
    if (period === props.period) return;
    router.get('/reports', { period }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

function formatDecimal(value) {
    return Number(value || 0).toFixed(1).replace('.', ',');
}

const pdfUrl = computed(() => `/reports/print?period=${encodeURIComponent(props.period)}`);
const excelUrl = computed(() => `/reports/export?period=${encodeURIComponent(props.period)}`);
const expenseSub = computed(() => (props.stats.expensesCount > 0
    ? `${props.stats.expensesCount} catatan pengeluaran`
    : 'Belum ada pengeluaran'));

/* Expense modal */
const expenseModalOpen = ref(false);
const expenseForm = useForm({
    spent_at: todayInput(),
    category: 'Operasional',
    description: '',
    amount: '',
});

const categories = ['Kemasan', 'Utilitas', 'Operasional', 'Gaji', 'Lainnya'];

function openExpenseModal() {
    expenseForm.reset();
    expenseForm.spent_at = todayInput();
    expenseForm.clearErrors();
    expenseModalOpen.value = true;
}

function closeExpenseModal() {
    if (expenseForm.processing) return;
    expenseModalOpen.value = false;
}

function submitExpense() {
    expenseForm.transform((data) => ({
        spent_at: data.spent_at,
        category: data.category,
        description: data.description,
        amount: data.amount === '' ? null : Number(data.amount),
    })).post('/expenses', {
        preserveScroll: true,
        onSuccess: () => {
            expenseModalOpen.value = false;
            expenseForm.reset();
        },
    });
}
</script>

<template>
    <Head title="Laporan & Biaya" />
    <AppLayout title="Laporan Penjualan & Pengeluaran">
        <template #actions>
            <a
                :href="pdfUrl"
                target="_blank"
                rel="noopener"
                class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg border border-line bg-white px-4 text-[13px] font-semibold text-slate-800 transition-colors hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
            >
                <span class="material-symbols-outlined text-base" aria-hidden="true">picture_as_pdf</span>
                Ekspor PDF
            </a>
            <a
                :href="excelUrl"
                class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg bg-primary px-4 text-[13px] font-semibold text-white transition-colors hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
            >
                <span class="material-symbols-outlined text-base" aria-hidden="true">table_view</span>
                Ekspor Excel
            </a>
        </template>

        <!-- Period tabs -->
        <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Pilih periode laporan">
            <button
                v-for="item in periods"
                :key="item.value"
                type="button"
                class="min-h-11 rounded-full border px-4 text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                :class="period === item.value
                    ? 'border-primary bg-primary text-white shadow-sm'
                    : 'border-line bg-white text-slate-700 hover:bg-slate-50'"
                :aria-pressed="period === item.value"
                @click="changePeriod(item.value)"
            >{{ item.label }}</button>
            <span v-if="loading" class="ml-1 inline-flex items-center gap-1.5 text-[11px] font-medium text-primary" role="status">
                <span class="material-symbols-outlined animate-spin text-base" aria-hidden="true">progress_activity</span>
                Memuat laporan...
            </span>
            <span v-else class="ml-1 text-[11px] text-slate-500" aria-live="polite">Periode: {{ periodLabel }}</span>
        </div>

        <!-- Stats -->
        <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
            <StatCard
                label="Total Omzet Penjualan"
                :value="formatRupiah(stats.omzet)"
                :sub="`Periode ${periodLabel}`"
                tone="primary"
            />
            <StatCard
                label="Harga Pokok Penjualan (HPP)"
                :value="formatRupiah(stats.hpp)"
                :sub="`Modal barang terjual, rata-rata tertimbang`"
                tone="slate"
            />
            <StatCard
                label="Estimasi Keuntungan Kotor"
                :value="formatRupiah(stats.grossProfit)"
                :sub="`Margin rata-rata ${formatDecimal(stats.margin)}%`"
                tone="primary"
            />
            <StatCard
                label="Total Pembelian Stok"
                :value="formatRupiah(stats.purchasesTotal)"
                :sub="`Pembelian pada periode ${periodLabel}`"
                tone="slate"
            />
            <StatCard
                label="Nilai Stok Tersisa"
                :value="formatRupiah(stats.stockValue)"
                :sub="`Stok aktif × HPP rata-rata saat ini`"
                tone="slate"
            />
            <StatCard
                label="Total Pengeluaran Operasional"
                :value="formatRupiah(stats.expensesTotal)"
                :sub="expenseSub"
                tone="amber"
            />
        </div>

        <div class="mt-4 grid grid-cols-1 items-start gap-4 xl:grid-cols-[minmax(0,0.95fr)_minmax(0,1.05fr)]">
            <!-- Best sellers -->
            <section class="rounded-xl border border-line bg-white p-5 shadow-card" aria-labelledby="top-products-heading">
                <h2 id="top-products-heading" class="text-[16px] font-semibold text-slate-900">Produk Paling Laris</h2>

                <div v-if="!topProducts.length" class="mt-4 flex flex-col items-center justify-center rounded-xl border border-dashed border-line bg-slate-50/60 px-4 py-12 text-center">
                    <span class="material-symbols-outlined text-4xl text-slate-400" aria-hidden="true">bar_chart</span>
                    <p class="mt-2 text-sm font-semibold text-slate-800">Belum ada penjualan.</p>
                    <p class="mt-1 max-w-xs text-xs leading-5 text-slate-500">Produk terlaris akan tampil setelah ada transaksi pada periode ini.</p>
                </div>

                <div v-else class="mt-3 overflow-x-auto">
                    <table class="w-full min-w-[360px] text-left text-[13px]">
                        <thead>
                            <tr class="border-b border-line text-[11px] font-medium text-slate-500">
                                <th scope="col" class="py-3 pr-3 font-medium">Produk</th>
                                <th scope="col" class="px-3 py-3 text-right font-medium">Terjual</th>
                                <th scope="col" class="py-3 pl-3 text-right font-medium">Omzet</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="product in topProducts" :key="product.product_id" class="border-b border-slate-100 last:border-0">
                                <td class="py-3.5 pr-3 font-medium leading-5 text-slate-900">{{ product.name }}</td>
                                <td class="whitespace-nowrap px-3 py-3.5 text-right text-slate-700 tabular-nums">{{ product.quantity }} {{ product.unit }}</td>
                                <td class="whitespace-nowrap py-3.5 pl-3 text-right font-medium text-primary tabular-nums">{{ formatRupiah(product.omzet) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Expenses -->
            <section class="rounded-xl border border-line bg-white p-5 shadow-card" aria-labelledby="expense-heading">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 id="expense-heading" class="text-[16px] font-semibold leading-6 text-slate-900">Manajemen Pengeluaran Operasional</h2>
                        <p class="mt-0.5 text-xs text-slate-500">Catatan biaya di luar stok barang pada periode ini.</p>
                    </div>
                    <button
                        type="button"
                        class="inline-flex min-h-11 shrink-0 items-center justify-center gap-1 rounded-lg bg-primary-soft px-3.5 text-xs font-semibold text-primary transition-colors hover:bg-blue-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                        @click="openExpenseModal"
                    >
                        <span class="material-symbols-outlined text-base" aria-hidden="true">add</span>
                        Catat Pengeluaran
                    </button>
                </div>

                <div v-if="!expenses.length" class="mt-4 flex flex-col items-center justify-center rounded-xl border border-dashed border-line bg-slate-50/60 px-4 py-10 text-center">
                    <span class="material-symbols-outlined text-4xl text-slate-400" aria-hidden="true">account_balance_wallet</span>
                    <p class="mt-2 text-sm font-semibold text-slate-800">Belum ada pengeluaran tercatat.</p>
                    <p class="mt-1 max-w-xs text-xs leading-5 text-slate-500">Catat biaya kemasan, listrik, transportasi, atau operasional toko lainnya.</p>
                    <button
                        type="button"
                        class="mt-4 inline-flex min-h-11 items-center justify-center gap-1 rounded-lg bg-primary-soft px-4 text-xs font-semibold text-primary hover:bg-blue-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                        @click="openExpenseModal"
                    >
                        <span class="material-symbols-outlined text-base" aria-hidden="true">add</span>
                        Catat Pengeluaran
                    </button>
                </div>

                <div v-else class="mt-3 overflow-x-auto">
                    <table class="w-full min-w-[460px] text-left text-[12px]">
                        <thead>
                            <tr class="border-b border-line text-[11px] font-medium text-slate-500">
                                <th scope="col" class="py-3 pr-3 font-medium">Tanggal</th>
                                <th scope="col" class="px-2 py-3 font-medium">Jenis</th>
                                <th scope="col" class="px-2 py-3 font-medium">Keterangan</th>
                                <th scope="col" class="py-3 pl-2 text-right font-medium">Nominal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="expense in expenses" :key="expense.id" class="border-b border-slate-100 last:border-0">
                                <td class="whitespace-nowrap py-3.5 pr-3 align-top leading-5 text-slate-700">{{ formatDate(expense.spent_at) }}</td>
                                <td class="px-2 py-3.5 align-top">
                                    <span class="inline-flex whitespace-nowrap rounded-full bg-slate-100 px-2.5 py-1 text-[10.5px] font-semibold leading-4 text-slate-700">{{ expense.category }}</span>
                                </td>
                                <td class="px-2 py-3.5 align-top leading-5 text-slate-800">{{ expense.description }}</td>
                                <td class="whitespace-nowrap py-3.5 pl-2 text-right align-top font-medium leading-5 text-red-700 tabular-nums">{{ formatRupiah(expense.amount) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <!-- Expense modal -->
        <ModalDialog :open="expenseModalOpen" title="Catat Pengeluaran" max-width="max-w-md" @close="closeExpenseModal">
            <form novalidate @submit.prevent="submitExpense">
                <div>
                    <label for="expense-date" class="mb-1.5 block text-xs font-semibold text-slate-800">Tanggal <span class="text-red-600">*</span></label>
                    <input
                        id="expense-date"
                        v-model="expenseForm.spent_at"
                        type="date"
                        class="min-h-11 w-full rounded-lg border px-3 text-sm text-slate-900 focus:outline-none focus:ring-2"
                        :class="expenseForm.errors.spent_at ? 'border-red-300 bg-red-50/40 focus:border-red-500 focus:ring-red-100' : 'border-line bg-white focus:border-primary focus:ring-primary/20'"
                        :aria-invalid="Boolean(expenseForm.errors.spent_at)"
                        :disabled="expenseForm.processing"
                    />
                    <p v-if="expenseForm.errors.spent_at" role="alert" class="mt-1.5 text-xs font-medium text-red-700">{{ expenseForm.errors.spent_at }}</p>
                </div>

                <div class="mt-4">
                    <label for="expense-category" class="mb-1.5 block text-xs font-semibold text-slate-800">Jenis Pengeluaran <span class="text-red-600">*</span></label>
                    <select
                        id="expense-category"
                        v-model="expenseForm.category"
                        class="min-h-11 w-full rounded-lg border px-3 text-sm text-slate-900 focus:outline-none focus:ring-2"
                        :class="expenseForm.errors.category ? 'border-red-300 bg-red-50/40 focus:border-red-500 focus:ring-red-100' : 'border-line bg-white focus:border-primary focus:ring-primary/20'"
                        :aria-invalid="Boolean(expenseForm.errors.category)"
                        :disabled="expenseForm.processing"
                    >
                        <option v-for="category in categories" :key="category" :value="category">{{ category }}</option>
                    </select>
                    <p v-if="expenseForm.errors.category" role="alert" class="mt-1.5 text-xs font-medium text-red-700">{{ expenseForm.errors.category }}</p>
                </div>

                <div class="mt-4">
                    <label for="expense-description" class="mb-1.5 block text-xs font-semibold text-slate-800">Keterangan <span class="text-red-600">*</span></label>
                    <input
                        id="expense-description"
                        v-model="expenseForm.description"
                        type="text"
                        maxlength="255"
                        placeholder="Contoh: Token listrik toko bulan Desember"
                        autocomplete="off"
                        class="min-h-11 w-full rounded-lg border px-3 text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-2"
                        :class="expenseForm.errors.description ? 'border-red-300 bg-red-50/40 focus:border-red-500 focus:ring-red-100' : 'border-line bg-white focus:border-primary focus:ring-primary/20'"
                        :aria-invalid="Boolean(expenseForm.errors.description)"
                        :aria-describedby="expenseForm.errors.description ? 'expense-description-error' : undefined"
                        :disabled="expenseForm.processing"
                    />
                    <p v-if="expenseForm.errors.description" id="expense-description-error" role="alert" class="mt-1.5 text-xs font-medium text-red-700">{{ expenseForm.errors.description }}</p>
                </div>

                <div class="mt-4">
                    <label for="expense-amount" class="mb-1.5 block text-xs font-semibold text-slate-800">Nominal (Rp) <span class="text-red-600">*</span></label>
                    <div class="relative">
                        <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-slate-500">Rp</span>
                        <input
                            id="expense-amount"
                            v-model="expenseForm.amount"
                            type="number"
                            min="1"
                            step="1"
                            inputmode="numeric"
                            placeholder="0"
                            class="min-h-11 w-full rounded-lg border py-2 pl-9 pr-3 text-sm font-semibold text-slate-900 tabular-nums placeholder:font-normal placeholder:text-slate-400 focus:outline-none focus:ring-2"
                            :class="expenseForm.errors.amount ? 'border-red-300 bg-red-50/40 focus:border-red-500 focus:ring-red-100' : 'border-line bg-white focus:border-primary focus:ring-primary/20'"
                            :aria-invalid="Boolean(expenseForm.errors.amount)"
                            :aria-describedby="expenseForm.errors.amount ? 'expense-amount-error' : undefined"
                            :disabled="expenseForm.processing"
                        />
                    </div>
                    <p v-if="expenseForm.errors.amount" id="expense-amount-error" role="alert" class="mt-1.5 text-xs font-medium text-red-700">{{ expenseForm.errors.amount }}</p>
                    <p v-else-if="Number(expenseForm.amount) > 0" class="mt-1.5 text-[11px] text-slate-500">Nominal: {{ formatRupiah(expenseForm.amount) }}</p>
                </div>

                <div class="mt-5 flex flex-wrap items-center justify-end gap-2 border-t border-slate-100 pt-4">
                    <button
                        type="button"
                        class="inline-flex min-h-11 items-center justify-center rounded-lg border border-line bg-white px-4 text-xs font-semibold text-slate-700 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                        :disabled="expenseForm.processing"
                        @click="closeExpenseModal"
                    >Batal</button>
                    <button
                        type="submit"
                        class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg bg-primary px-5 text-xs font-semibold text-white hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
                        :disabled="expenseForm.processing"
                    >
                        <span v-if="expenseForm.processing" class="material-symbols-outlined animate-spin text-base" aria-hidden="true">progress_activity</span>
                        {{ expenseForm.processing ? 'Menyimpan...' : 'Simpan Pengeluaran' }}
                    </button>
                </div>
            </form>
        </ModalDialog>
    </AppLayout>
</template>
