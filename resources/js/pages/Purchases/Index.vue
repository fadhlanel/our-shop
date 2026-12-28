<script setup>
import { computed, nextTick, ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AppLayout from '../../layouts/AppLayout.vue';
import ModalDialog from '../../components/ModalDialog.vue';
import StatusBadge from '../../components/StatusBadge.vue';
import { usePageLoading } from '../../composables/usePageLoading.js';
import { formatDate, formatRupiah } from '../../lib/format.js';

const props = defineProps({
    suppliers: { type: Array, default: () => [] },
    products: { type: Array, default: () => [] },
    purchases: { type: Array, default: () => [] },
    nextPurchaseNumber: { type: String, default: '' },
});

const loading = usePageLoading();
const purchaseCard = ref(null);
const supplierSelect = ref(null);

const purchaseForm = useForm({
    supplier_id: '',
    product_id: '',
    quantity: '',
});

const selectedProduct = computed(() => props.products.find((p) => String(p.id) === String(purchaseForm.product_id)) || null);
const quantityNumber = computed(() => {
    const parsed = Number(purchaseForm.quantity);
    return Number.isFinite(parsed) && parsed > 0 ? Math.floor(parsed) : 0;
});
const totalPreview = computed(() => (selectedProduct.value?.buy_price ?? 0) * quantityNumber.value);

function submitPurchase() {
    purchaseForm.transform((data) => ({
        supplier_id: data.supplier_id === '' ? null : Number(data.supplier_id),
        product_id: data.product_id === '' ? null : Number(data.product_id),
        quantity: data.quantity === '' ? null : Number(data.quantity),
    })).post('/purchases', {
        preserveScroll: true,
        onSuccess: () => {
            purchaseForm.reset('product_id', 'quantity');
            purchaseForm.clearErrors();
        },
    });
}

function focusPurchaseForm() {
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    purchaseCard.value?.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth', block: 'start' });
    nextTick(() => supplierSelect.value?.focus({ preventScroll: true }));
}

/* Supplier modal */
const supplierModalOpen = ref(false);
const supplierForm = useForm({ name: '', phone: '', address: '' });

function openSupplierModal() {
    supplierForm.reset();
    supplierForm.clearErrors();
    supplierModalOpen.value = true;
}

function closeSupplierModal() {
    if (supplierForm.processing) return;
    supplierModalOpen.value = false;
}

function submitSupplier() {
    supplierForm.post('/suppliers', {
        preserveScroll: true,
        onSuccess: () => {
            supplierModalOpen.value = false;
            supplierForm.reset();
        },
    });
}
</script>

<template>
    <Head title="Pembelian & Supplier" />
    <AppLayout title="Manajemen Pembelian & Supplier">
        <template #actions>
            <button
                type="button"
                class="inline-flex min-h-11 items-center justify-center gap-1 rounded-lg bg-primary-soft px-4 text-[13px] font-semibold text-primary transition-colors hover:bg-blue-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                @click="openSupplierModal"
            >
                <span class="material-symbols-outlined text-base" aria-hidden="true">add</span>
                Tambah Supplier
            </button>
            <button
                type="button"
                class="inline-flex min-h-11 items-center justify-center gap-1 rounded-lg bg-primary px-4 text-[13px] font-semibold text-white transition-colors hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                @click="focusPurchaseForm"
            >
                <span class="material-symbols-outlined text-base" aria-hidden="true">add</span>
                Catat Pembelian
            </button>
        </template>

        <!-- Inline purchase form -->
        <section ref="purchaseCard" class="scroll-mt-4 rounded-xl border border-line bg-white p-5 shadow-card sm:p-6" aria-labelledby="purchase-form-heading">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <h2 id="purchase-form-heading" class="text-[17px] font-semibold text-slate-900">Form Catat Pembelian Baru</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Stok produk dan nomor PO tercatat otomatis setelah dikonfirmasi.</p>
                </div>
                <p class="font-mono text-xs font-semibold leading-5 text-primary" aria-label="Nomor PO berikutnya">{{ nextPurchaseNumber }}</p>
            </div>

            <form
                class="mt-5 grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-[minmax(0,1.05fr)_minmax(0,1.25fr)_140px_minmax(128px,auto)_auto] xl:items-end"
                novalidate
                @submit.prevent="submitPurchase"
            >
                <div>
                    <label for="purchase-supplier" class="mb-1.5 block text-[11px] font-semibold text-slate-800">Pilih Supplier</label>
                    <select
                        id="purchase-supplier"
                        ref="supplierSelect"
                        v-model="purchaseForm.supplier_id"
                        class="min-h-11 w-full rounded-lg border px-3 text-[13px] text-slate-900 focus:bg-white focus:outline-none focus:ring-2"
                        :class="purchaseForm.errors.supplier_id ? 'border-red-300 bg-red-50/40 focus:border-red-500 focus:ring-red-100' : 'border-line bg-slate-50 focus:border-primary focus:ring-primary/20'"
                        :aria-invalid="Boolean(purchaseForm.errors.supplier_id)"
                        :aria-describedby="purchaseForm.errors.supplier_id ? 'purchase-supplier-error' : undefined"
                        :disabled="purchaseForm.processing"
                        @change="purchaseForm.clearErrors('supplier_id')"
                    >
                        <option value="">Pilih supplier...</option>
                        <option v-for="supplier in suppliers" :key="supplier.id" :value="String(supplier.id)">{{ supplier.name }}</option>
                    </select>
                    <p v-if="purchaseForm.errors.supplier_id" id="purchase-supplier-error" role="alert" class="mt-1.5 text-xs font-medium text-red-700">{{ purchaseForm.errors.supplier_id }}</p>
                </div>

                <div>
                    <label for="purchase-product" class="mb-1.5 block text-[11px] font-semibold text-slate-800">Produk Dibeli</label>
                    <select
                        id="purchase-product"
                        v-model="purchaseForm.product_id"
                        class="min-h-11 w-full rounded-lg border px-3 text-[13px] text-slate-900 focus:bg-white focus:outline-none focus:ring-2"
                        :class="purchaseForm.errors.product_id ? 'border-red-300 bg-red-50/40 focus:border-red-500 focus:ring-red-100' : 'border-line bg-slate-50 focus:border-primary focus:ring-primary/20'"
                        :aria-invalid="Boolean(purchaseForm.errors.product_id)"
                        :aria-describedby="purchaseForm.errors.product_id ? 'purchase-product-error' : undefined"
                        :disabled="purchaseForm.processing"
                        @change="purchaseForm.clearErrors('product_id')"
                    >
                        <option value="">Pilih produk...</option>
                        <option v-for="product in products" :key="product.id" :value="String(product.id)">
                            {{ product.name }} ({{ product.unit }})
                        </option>
                    </select>
                    <p v-if="purchaseForm.errors.product_id" id="purchase-product-error" role="alert" class="mt-1.5 text-xs font-medium text-red-700">{{ purchaseForm.errors.product_id }}</p>
                </div>

                <div>
                    <label for="purchase-quantity" class="mb-1.5 block text-[11px] font-semibold text-slate-800">Jumlah</label>
                    <input
                        id="purchase-quantity"
                        v-model="purchaseForm.quantity"
                        type="number"
                        min="1"
                        step="1"
                        inputmode="numeric"
                        placeholder="0"
                        class="min-h-11 w-full rounded-lg border px-3 text-sm font-semibold text-slate-900 tabular-nums placeholder:font-normal placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2"
                        :class="purchaseForm.errors.quantity ? 'border-red-300 bg-red-50/40 focus:border-red-500 focus:ring-red-100' : 'border-line bg-slate-50 focus:border-primary focus:ring-primary/20'"
                        :aria-invalid="Boolean(purchaseForm.errors.quantity)"
                        :aria-describedby="purchaseForm.errors.quantity ? 'purchase-quantity-error' : undefined"
                        :disabled="purchaseForm.processing"
                        @input="purchaseForm.clearErrors('quantity')"
                    />
                    <p v-if="purchaseForm.errors.quantity" id="purchase-quantity-error" role="alert" class="mt-1.5 text-xs font-medium text-red-700">{{ purchaseForm.errors.quantity }}</p>
                </div>

                <div class="min-w-0 xl:pb-1.5" aria-live="polite">
                    <p class="text-[11px] leading-4 text-slate-600">Total Biaya</p>
                    <p class="mt-0.5 whitespace-nowrap text-[19px] font-bold leading-7 text-primary tabular-nums">{{ formatRupiah(totalPreview) }}</p>
                    <p v-if="selectedProduct" class="whitespace-nowrap text-[10px] leading-4 text-slate-500">
                        {{ formatRupiah(selectedProduct.buy_price) }} / {{ selectedProduct.unit }}
                    </p>
                </div>

                <button
                    type="submit"
                    class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg bg-primary px-5 py-3 text-xs font-semibold leading-4 text-white transition-colors hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60 md:col-span-2 xl:col-span-1"
                    :disabled="purchaseForm.processing"
                >
                    <span v-if="purchaseForm.processing" class="material-symbols-outlined animate-spin text-base" aria-hidden="true">progress_activity</span>
                    <span v-else class="material-symbols-outlined text-base" aria-hidden="true">inventory</span>
                    <span class="text-center">{{ purchaseForm.processing ? 'Menyimpan...' : 'Konfirmasi & Tambah Stok' }}</span>
                </button>
            </form>
        </section>

        <div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-[minmax(0,0.92fr)_minmax(0,1.08fr)]">
            <!-- Suppliers -->
            <section class="rounded-xl border border-line bg-white p-5 shadow-card" aria-labelledby="supplier-list-heading">
                <div class="flex items-center justify-between gap-2">
                    <h2 id="supplier-list-heading" class="text-[16px] font-semibold text-slate-900">Daftar Supplier</h2>
                    <StatusBadge tone="slate">{{ suppliers.length }} Supplier</StatusBadge>
                </div>

                <div v-if="!suppliers.length" class="mt-4 flex flex-col items-center justify-center rounded-xl border border-dashed border-line bg-slate-50/60 px-4 py-10 text-center">
                    <span class="material-symbols-outlined text-3xl text-slate-400" aria-hidden="true">local_shipping</span>
                    <p class="mt-2 text-sm font-semibold text-slate-800">Belum ada supplier.</p>
                    <p class="mt-1 text-xs text-slate-500">Tambahkan supplier agar pembelian stok dapat dicatat.</p>
                    <button
                        type="button"
                        class="mt-4 inline-flex min-h-11 items-center justify-center gap-1 rounded-lg bg-primary-soft px-4 text-xs font-semibold text-primary hover:bg-blue-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                        @click="openSupplierModal"
                    >
                        <span class="material-symbols-outlined text-base" aria-hidden="true">add</span>
                        Tambah Supplier
                    </button>
                </div>

                <ul v-else class="mt-3.5 space-y-3">
                    <li v-for="supplier in suppliers" :key="supplier.id" class="flex items-start justify-between gap-3 rounded-xl bg-slate-50 px-4 py-3.5">
                        <div class="min-w-0">
                            <p class="text-[13px] font-semibold leading-5 text-slate-900">{{ supplier.name }}</p>
                            <p class="mt-1 text-[11px] leading-4 text-slate-600">
                                {{ supplier.address || 'Alamat belum diisi' }}
                                <span class="mx-1 text-slate-400" aria-hidden="true">•</span>
                                {{ supplier.phone || 'Kontak belum diisi' }}
                            </p>
                        </div>
                        <StatusBadge tone="blue">Aktif</StatusBadge>
                    </li>
                </ul>
            </section>

            <!-- Purchase history -->
            <section class="rounded-xl border border-line bg-white p-5 shadow-card" aria-labelledby="purchase-history-heading" :aria-busy="loading">
                <div class="flex items-center justify-between gap-2">
                    <h2 id="purchase-history-heading" class="text-[16px] font-semibold text-slate-900">Riwayat Pembelian dari Supplier</h2>
                    <span v-if="loading" class="inline-flex items-center gap-1.5 text-[11px] font-medium text-primary" role="status">
                        <span class="material-symbols-outlined animate-spin text-base" aria-hidden="true">progress_activity</span>
                        Memuat...
                    </span>
                </div>

                <div v-if="!purchases.length" class="mt-4 flex flex-col items-center justify-center rounded-xl border border-dashed border-line bg-slate-50/60 px-4 py-10 text-center">
                    <span class="material-symbols-outlined text-3xl text-slate-400" aria-hidden="true">receipt_long</span>
                    <p class="mt-2 text-sm font-semibold text-slate-800">Belum ada riwayat pembelian.</p>
                    <p class="mt-1 text-xs text-slate-500">Gunakan formulir di atas untuk mencatat pembelian pertama.</p>
                </div>

                <div v-else class="mt-3 overflow-x-auto">
                    <table class="w-full min-w-[540px] text-left text-[12.5px]">
                        <thead>
                            <tr class="border-b border-line text-[11px] font-medium text-slate-500">
                                <th scope="col" class="py-3 pr-3 font-medium">No. PO</th>
                                <th scope="col" class="px-3 py-3 font-medium">Tanggal</th>
                                <th scope="col" class="px-3 py-3 font-medium">Supplier</th>
                                <th scope="col" class="px-3 py-3 text-right font-medium">Total Biaya</th>
                                <th scope="col" class="py-3 pl-3 text-center font-medium">Status Stok</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="purchase in purchases" :key="purchase.id" class="border-b border-slate-100 last:border-0">
                                <td class="max-w-[116px] py-3.5 pr-3 align-top">
                                    <p class="break-words text-[11.5px] font-semibold leading-5 text-primary">{{ purchase.invoice_number }}</p>
                                </td>
                                <td class="whitespace-nowrap px-3 py-3.5 align-top leading-5 text-slate-700">
                                    {{ formatDate(purchase.purchased_at) }}
                                </td>
                                <td class="px-3 py-3.5 align-top leading-5 text-slate-800">{{ purchase.supplier_name }}</td>
                                <td class="whitespace-nowrap px-3 py-3.5 text-right align-top font-medium text-slate-900 tabular-nums">{{ formatRupiah(purchase.total) }}</td>
                                <td class="py-3 pl-3 text-center align-top">
                                    <span class="inline-flex min-w-[82px] items-center justify-center rounded-full bg-sky-100 px-3 py-1.5 text-center text-[11px] font-semibold leading-4 text-sky-700">
                                        {{ purchase.status }}
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <!-- Add supplier modal -->
        <ModalDialog :open="supplierModalOpen" title="Tambah Supplier" max-width="max-w-md" @close="closeSupplierModal">
            <form novalidate @submit.prevent="submitSupplier">
                <div>
                    <label for="supplier-name" class="mb-1.5 block text-xs font-semibold text-slate-800">Nama Supplier <span class="text-red-600">*</span></label>
                    <input
                        id="supplier-name"
                        v-model="supplierForm.name"
                        type="text"
                        placeholder="Contoh: PT Sumber Makmur Jaya"
                        autocomplete="off"
                        class="min-h-11 w-full rounded-lg border px-3 text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-2"
                        :class="supplierForm.errors.name ? 'border-red-300 bg-red-50/40 focus:border-red-500 focus:ring-red-100' : 'border-line bg-white focus:border-primary focus:ring-primary/20'"
                        :aria-invalid="Boolean(supplierForm.errors.name)"
                        :aria-describedby="supplierForm.errors.name ? 'supplier-name-error' : undefined"
                        :disabled="supplierForm.processing"
                    />
                    <p v-if="supplierForm.errors.name" id="supplier-name-error" role="alert" class="mt-1.5 text-xs font-medium text-red-700">{{ supplierForm.errors.name }}</p>
                </div>
                <div class="mt-4">
                    <label for="supplier-phone" class="mb-1.5 block text-xs font-semibold text-slate-800">Nomor Kontak <span class="font-normal text-slate-500">(opsional)</span></label>
                    <input
                        id="supplier-phone"
                        v-model="supplierForm.phone"
                        type="tel"
                        placeholder="Contoh: 0812-3456-7890"
                        autocomplete="off"
                        class="min-h-11 w-full rounded-lg border px-3 text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-2"
                        :class="supplierForm.errors.phone ? 'border-red-300 bg-red-50/40 focus:border-red-500 focus:ring-red-100' : 'border-line bg-white focus:border-primary focus:ring-primary/20'"
                        :disabled="supplierForm.processing"
                    />
                    <p v-if="supplierForm.errors.phone" role="alert" class="mt-1.5 text-xs font-medium text-red-700">{{ supplierForm.errors.phone }}</p>
                </div>
                <div class="mt-4">
                    <label for="supplier-address" class="mb-1.5 block text-xs font-semibold text-slate-800">Alamat <span class="font-normal text-slate-500">(opsional)</span></label>
                    <textarea
                        id="supplier-address"
                        v-model="supplierForm.address"
                        rows="2"
                        placeholder="Alamat gudang atau toko supplier"
                        class="w-full rounded-lg border px-3 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-2"
                        :class="supplierForm.errors.address ? 'border-red-300 bg-red-50/40 focus:border-red-500 focus:ring-red-100' : 'border-line bg-white focus:border-primary focus:ring-primary/20'"
                        :disabled="supplierForm.processing"
                    ></textarea>
                    <p v-if="supplierForm.errors.address" role="alert" class="mt-1.5 text-xs font-medium text-red-700">{{ supplierForm.errors.address }}</p>
                </div>
                <div class="mt-5 flex flex-wrap items-center justify-end gap-2 border-t border-slate-100 pt-4">
                    <button
                        type="button"
                        class="inline-flex min-h-11 items-center justify-center rounded-lg border border-line bg-white px-4 text-xs font-semibold text-slate-700 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                        :disabled="supplierForm.processing"
                        @click="closeSupplierModal"
                    >Batal</button>
                    <button
                        type="submit"
                        class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg bg-primary px-5 text-xs font-semibold text-white hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
                        :disabled="supplierForm.processing"
                    >
                        <span v-if="supplierForm.processing" class="material-symbols-outlined animate-spin text-base" aria-hidden="true">progress_activity</span>
                        {{ supplierForm.processing ? 'Menyimpan...' : 'Simpan Supplier' }}
                    </button>
                </div>
            </form>
        </ModalDialog>
    </AppLayout>
</template>
