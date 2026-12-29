<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '../../layouts/AppLayout.vue';
import { formatDateTimeLong, formatRupiah } from '../../lib/format.js';

const props = defineProps({
    sale: { type: Object, required: true },
    items: { type: Array, default: () => [] },
});
</script>

<template>
    <Head :title="`Detail Transaksi ${sale.invoice_number}`" />

    <AppLayout title="Detail Transaksi">
        <template #actions>
            <Link
                href="/sales/history"
                class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-line bg-white px-4 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
            >
                <span class="material-symbols-outlined text-lg" aria-hidden="true">arrow_back</span>
                Riwayat Transaksi
            </Link>
        </template>

        <div class="grid gap-4 lg:grid-cols-[minmax(0,1.6fr)_minmax(280px,0.8fr)] items-start">
            <section class="rounded-xl border border-line bg-white p-5 shadow-card" aria-labelledby="sale-items-heading">
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-line pb-4">
                    <div>
                        <p class="font-mono text-sm font-semibold text-slate-900">{{ sale.invoice_number }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ formatDateTimeLong(sale.created_at) }} · Pemilik: {{ sale.cashier_name }}</p>
                    </div>
                    <span class="inline-flex rounded-full bg-sky-100 px-2.5 py-1 text-xs font-semibold text-sky-700">{{ sale.payment_label }}</span>
                </div>

                <h2 id="sale-items-heading" class="mt-4 text-sm font-semibold text-slate-900">Barang yang Dibeli</h2>
                <div v-if="items.length" class="mt-3 overflow-x-auto">
                    <table class="w-full min-w-[480px] text-left text-sm">
                        <thead class="text-xs uppercase tracking-wide text-slate-500">
                            <tr class="border-b border-line">
                                <th scope="col" class="py-2.5 pr-3 font-semibold">Barang</th>
                                <th scope="col" class="px-3 py-2.5 text-right font-semibold">Harga</th>
                                <th scope="col" class="px-3 py-2.5 text-right font-semibold">Qty</th>
                                <th scope="col" class="py-2.5 pl-3 text-right font-semibold">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            <tr v-for="(item, index) in items" :key="index">
                                <td class="py-3 pr-3 font-medium text-slate-900">{{ item.product_name }}</td>
                                <td class="whitespace-nowrap px-3 py-3 text-right tabular-nums text-slate-700">{{ formatRupiah(item.unit_price) }}</td>
                                <td class="whitespace-nowrap px-3 py-3 text-right tabular-nums text-slate-700">{{ item.quantity }} {{ item.unit }}</td>
                                <td class="whitespace-nowrap py-3 pl-3 text-right font-semibold tabular-nums text-slate-900">{{ formatRupiah(item.subtotal) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <p v-else class="mt-3 rounded-lg border border-dashed border-line bg-slate-50/60 px-4 py-8 text-center text-xs text-slate-500">
                    Tidak ada barang pada transaksi ini.
                </p>
            </section>

            <aside class="rounded-xl border border-line bg-white p-5 shadow-card" aria-labelledby="sale-summary-heading">
                <h2 id="sale-summary-heading" class="text-sm font-semibold text-slate-900">Ringkasan Pembayaran</h2>
                <div class="mt-3 rounded-lg bg-slate-100 p-4">
                    <dl class="space-y-1.5 text-xs leading-5">
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-slate-600">Subtotal</dt>
                            <dd class="tabular-nums text-slate-800">{{ formatRupiah(sale.subtotal) }}</dd>
                        </div>
                        <div v-if="sale.discount > 0" class="flex items-center justify-between gap-3">
                            <dt class="text-slate-600">Diskon</dt>
                            <dd class="tabular-nums text-red-700">− {{ formatRupiah(sale.discount) }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3 border-t border-slate-300 pt-2">
                            <dt class="text-sm font-bold text-slate-900">Total</dt>
                            <dd class="text-sm font-bold tabular-nums text-slate-900">{{ formatRupiah(sale.total) }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-slate-600">{{ sale.payment_label }}</dt>
                            <dd class="tabular-nums text-slate-800">{{ formatRupiah(sale.paid) }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="font-semibold text-primary">Kembalian</dt>
                            <dd class="font-semibold tabular-nums text-primary">{{ formatRupiah(sale.change) }}</dd>
                        </div>
                    </dl>
                </div>

                <a
                    :href="`/sales/${sale.id}/receipt`"
                    target="_blank"
                    rel="noopener"
                    class="mt-4 inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-lg bg-primary px-4 text-xs font-semibold text-white transition-colors hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                >
                    <span class="material-symbols-outlined text-base" aria-hidden="true">print</span>
                    Cetak Ulang Struk
                </a>
                <p class="mt-2 text-center text-[10.5px] leading-4 text-slate-500">Struk terbuka di tab baru dan siap dicetak.</p>
            </aside>
        </div>
    </AppLayout>
</template>