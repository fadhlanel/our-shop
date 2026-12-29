<script setup>
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '../layouts/AppLayout.vue';
import StatCard from '../components/StatCard.vue';
import StatusBadge from '../components/StatusBadge.vue';
import { formatCompactRupiah, formatNumber, formatRupiah, formatTimeWib } from '../lib/format.js';

const props = defineProps({
    summary: {
        type: Object,
        default: () => ({
            salesToday: 0, transactionsToday: 0, products: 0, categoriesCount: 0, lowStock: 0,
            outOfStockCount: 0, belowMinCount: 0, growthPercent: null, averageTransaction: 0,
            purchasesThisMonth: 0, stockValue: 0,
        }),
    },
    lowStockProducts: { type: Array, default: () => [] },
    chart: { type: Object, default: () => ({ 7: [], 30: [] }) },
    recentSales: { type: Array, default: () => [] },
});

const range = ref('7');
const series = computed(() => props.chart?.[range.value] ?? []);
const hasSalesInRange = computed(() => series.value.some((point) => point.total > 0));
const maxTotal = computed(() => Math.max(...series.value.map((point) => point.total), 1));
const totalRange = computed(() => series.value.reduce((sum, point) => sum + point.total, 0));

const chartPoints = computed(() => {
    const s = series.value;
    if (!s.length) return '';
    const width = 1000;
    const height = 200;
    const padding = 20;
    const usableWidth = width - (padding * 2);
    const usableHeight = height - (padding * 2);

    return s.map((point, i) => {
        const x = padding + (i * (usableWidth / (s.length - 1 || 1)));
        const y = (height - padding) - ((point.total / maxTotal.value) * usableHeight);
        return `${x},${y}`;
    }).join(' ');
});

const chartPath = computed(() => `M ${chartPoints.value}`);

function showValue(index) {
    if (range.value === '7') return true;
    return index === series.value.length - 1 || (index % 5 === 0 && series.value[index]?.total > 0);
}

function showLabel(index) {
    if (range.value === '7') return true;
    return index === 0 || index === series.value.length - 1 || index % 5 === 0;
}

const growth = computed(() => {
    const value = props.summary.growthPercent;
    if (value === null || value === undefined) {
        return props.summary.salesToday > 0 ? 'Belum ada penjualan kemarin' : 'Belum ada penjualan hari ini';
    }
    const sign = value > 0 ? '+' : '';
    return `${sign}${String(value).replace('.', ',')}% dibanding kemarin`;
});

const growthTone = computed(() => {
    const value = props.summary.growthPercent;
    if (value === null || value === undefined) return 'text-slate-500';
    if (value < 0) return 'text-red-700';
    return 'text-sky-700';
});

const chartTitle = computed(() => (range.value === '7' ? 'Grafik Penjualan 7 Hari Terakhir' : 'Grafik Penjualan 30 Hari Terakhir'));
const chartSubtitle = computed(() => (range.value === '7' ? 'Total omzet harian dalam Rupiah (7 hari terakhir)' : 'Total omzet harian dalam Rupiah (30 hari terakhir)'));

function stockTone(product) {
    return product.stock <= 0 ? 'red' : 'amber';
}
</script>

<template>
    <Head title="Dashboard" />
    <AppLayout title="Dashboard Ringkasan">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <StatCard label="Penjualan Hari Ini" :value="formatRupiah(summary.salesToday)" :sub="growth" :sub-tone="growthTone" icon="payments" icon-tone="text-primary" />
            <StatCard label="Total Transaksi" :value="`${formatNumber(summary.transactionsToday)} Transaksi`" :sub="`Rata-rata ${formatRupiah(summary.averageTransaction)} / struk`" icon="receipt_long" icon-tone="text-primary" />
            <StatCard label="Total Produk Aktif" :value="`${formatNumber(summary.products)} Produk`" :sub="`Dalam ${summary.categoriesCount} kategori sembako`" icon="inventory_2" icon-tone="text-primary" />
            <StatCard label="Stok Menipis" :value="`${formatNumber(summary.lowStock)} Barang`" :sub="`${summary.outOfStockCount} barang habis, ${summary.belowMinCount} di bawah batas`" icon="warning_amber" icon-tone="text-amber-600" tone="amber" />
            <StatCard label="Pembelian Stok Bulan Ini" :value="formatRupiah(summary.purchasesThisMonth)" :sub="`Total belanja stok bulan berjalan`" icon="shopping_cart" icon-tone="text-primary" />
            <StatCard label="Nilai Stok Tersisa" :value="formatRupiah(summary.stockValue)" :sub="`Stok aktif × HPP rata-rata`" icon="warehouse" icon-tone="text-primary" />
        </div>

        <div class="mt-4 grid grid-cols-1 gap-4 xl:grid-cols-[minmax(0,1fr)_320px]">
            <!-- Chart -->
            <section class="rounded-xl border border-line bg-white p-5 shadow-card sm:p-6" aria-labelledby="chart-heading">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 id="chart-heading" class="text-[16px] font-semibold text-slate-900">{{ chartTitle }}</h2>
                        <p class="mt-0.5 text-xs text-slate-500">{{ chartSubtitle }}</p>
                    </div>
                    <div class="inline-flex rounded-lg bg-slate-100 p-1" role="group" aria-label="Pilih rentang grafik">
                        <button
                            type="button"
                            class="min-h-11 rounded-md px-3.5 text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                            :class="range === '7' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500 hover:text-slate-800'"
                            :aria-pressed="range === '7'"
                            @click="range = '7'"
                        >7 Hari</button>
                        <button
                            type="button"
                            class="min-h-11 rounded-md px-3.5 text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                            :class="range === '30' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500 hover:text-slate-800'"
                            :aria-pressed="range === '30'"
                            @click="range = '30'"
                        >30 Hari</button>
                    </div>
                </div>

                <div v-if="!hasSalesInRange" class="mt-5 flex min-h-[240px] flex-col items-center justify-center rounded-lg border border-dashed border-line bg-slate-50/60 p-6 text-center">
                    <span class="material-symbols-outlined text-3xl text-slate-400" aria-hidden="true">bar_chart</span>
                    <p class="mt-2 text-sm font-medium text-slate-700">Belum ada penjualan pada {{ range === '7' ? '7' : '30' }} hari terakhir.</p>
                    <p class="mt-1 text-xs text-slate-500">Grafik akan terisi setelah transaksi penjualan tersimpan.</p>
                </div>

                <div v-else class="mt-5">
                    <div class="relative h-[240px] w-full pt-8">
                        <svg viewBox="0 0 1000 240" class="h-full w-full overflow-visible" preserveAspectRatio="none">
                            <line x1="0" y1="220" x2="1000" y2="220" stroke="#e2e8f0" stroke-width="1" />
                            <path :d="chartPath" fill="none" stroke="#3b82f6" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />
                            <g v-for="(point, index) in series" :key="'dot-'+index">
                                <circle v-if="point.total > 0 || range === '7'" :cx="20 + (index * (960 / (series.length - 1 || 1)))" :cy="220 - ((point.total / maxTotal) * 200)" r="4" class="fill-white stroke-primary stroke-[2px]" />
                                <text v-if="showValue(index)" :x="20 + (index * (960 / (series.length - 1 || 1)))" :y="210 - ((point.total / maxTotal) * 200)" text-anchor="middle" class="fill-slate-600 text-[24px] font-semibold">{{ formatCompactRupiah(point.total) }}</text>
                            </g>
                        </svg>
                        <div class="mt-2 flex justify-between px-[10px]">
                            <span v-for="(point, index) in series" :key="'lbl-'+index" class="text-[10px] font-medium sm:text-[11px]" :class="[point.is_today ? 'text-primary' : 'text-slate-500', showLabel(index) ? '' : 'invisible']">{{ point.label }}</span>
                        </div>
                    </div>
                    <table class="sr-only">
                        <caption>{{ chartTitle }}</caption>
                        <thead><tr><th>Tanggal</th><th>Total omzet</th></tr></thead>
                        <tbody>
                            <tr v-for="point in series" :key="point.date"><td>{{ point.full_label }}</td><td>{{ formatRupiah(point.total) }}</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Low stock -->
            <section class="flex flex-col rounded-xl border border-line bg-white p-5 shadow-card" aria-labelledby="low-stock-heading">
                <div class="flex items-center justify-between gap-2">
                    <h2 id="low-stock-heading" class="text-[15px] font-semibold leading-snug text-slate-900">Peringatan Stok Menipis</h2>
                    <StatusBadge tone="amber">{{ lowStockProducts.length }} Item</StatusBadge>
                </div>

                <div v-if="!lowStockProducts.length" class="mt-4 flex flex-1 flex-col items-center justify-center rounded-lg bg-slate-50 p-5 text-center">
                    <span class="material-symbols-outlined text-3xl text-emerald-600" aria-hidden="true">check_circle</span>
                    <p class="mt-2 text-sm font-medium text-slate-700">Semua stok aman.</p>
                    <p class="mt-1 text-xs text-slate-500">Tidak ada produk yang mencapai batas minimum.</p>
                </div>

                <ul v-else class="mt-3.5 flex-1 space-y-2">
                    <li v-for="product in lowStockProducts" :key="product.id" class="flex items-center justify-between gap-2 rounded-lg bg-slate-50 px-3 py-2.5">
                        <div class="min-w-0">
                            <p class="truncate text-[12.5px] font-semibold text-slate-900">{{ product.name }}</p>
                            <p class="mt-0.5 truncate font-mono text-[11px] text-slate-500">{{ product.sku }}</p>
                        </div>
                        <StatusBadge :tone="stockTone(product)">{{ product.status }}</StatusBadge>
                    </li>
                </ul>

                <Link
                    href="/purchases"
                    class="mt-4 inline-flex min-h-11 w-full items-center justify-center rounded-lg bg-primary-soft px-4 text-[13px] font-semibold text-primary transition-colors hover:bg-blue-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                >Catat Pembelian / Scan Struk</Link>
            </section>
        </div>

        <!-- Recent sales -->
        <section class="mt-4 rounded-xl border border-line bg-white p-5 shadow-card sm:p-6" aria-labelledby="recent-heading">
            <div class="flex items-center justify-between gap-3">
                <h2 id="recent-heading" class="text-[16px] font-semibold text-slate-900">Transaksi Terbaru</h2>
                <Link href="/sales/history" class="inline-flex min-h-11 items-center text-xs font-semibold text-primary hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50">Lihat Semua Transaksi</Link>
            </div>

            <div v-if="!recentSales.length" class="mt-3 flex flex-col items-center justify-center rounded-lg border border-dashed border-line bg-slate-50/60 px-4 py-10 text-center">
                <span class="material-symbols-outlined text-3xl text-slate-400" aria-hidden="true">receipt_long</span>
                <p class="mt-2 text-sm font-medium text-slate-700">Belum ada transaksi.</p>
                <p class="mt-1 text-xs text-slate-500">Transaksi penjualan yang selesai akan tampil di sini.</p>
            </div>

            <div v-else class="mt-3 overflow-x-auto">
                <table class="w-full min-w-[760px] text-left text-[13px]">
                    <thead>
                        <tr class="border-b border-line text-[11px] font-medium text-slate-500">
                            <th scope="col" class="py-2.5 pr-3 font-medium">No. Transaksi</th>
                            <th scope="col" class="px-3 py-2.5 font-medium">Waktu</th>
                            <th scope="col" class="px-3 py-2.5 font-medium">Pemilik</th>
                            <th scope="col" class="px-3 py-2.5 font-medium">Item</th>
                            <th scope="col" class="px-3 py-2.5 font-medium">Metode</th>
                            <th scope="col" class="px-3 py-2.5 text-right font-medium">Total</th>
                            <th scope="col" class="py-2.5 pl-3 text-right font-medium">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="sale in recentSales" :key="sale.id" class="border-b border-slate-100 last:border-0">
                            <td class="py-3 pr-3">
                                <Link :href="`/sales/history?invoice=${encodeURIComponent(sale.invoice_number)}`" class="font-medium text-primary hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50">{{ sale.invoice_number }}</Link>
                            </td>
                            <td class="whitespace-nowrap px-3 py-3 text-slate-600 tabular-nums">{{ formatTimeWib(sale.created_at) }}</td>
                            <td class="whitespace-nowrap px-3 py-3 text-slate-700">{{ sale.cashier_name }}</td>
                            <td class="whitespace-nowrap px-3 py-3 text-slate-600">{{ sale.items_count }} barang</td>
                            <td class="whitespace-nowrap px-3 py-3 text-slate-700">{{ sale.payment_label }}</td>
                            <td class="whitespace-nowrap px-3 py-3 text-right font-semibold text-slate-900 tabular-nums">{{ formatRupiah(sale.total) }}</td>
                            <td class="py-3 pl-3 text-right"><StatusBadge tone="blue">{{ sale.status }}</StatusBadge></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </AppLayout>
</template>
