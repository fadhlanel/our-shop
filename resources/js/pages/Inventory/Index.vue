<script setup>
import { computed, onBeforeUnmount, reactive, ref, watch } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import AppLayout from '../../layouts/AppLayout.vue';
import ModalDialog from '../../components/ModalDialog.vue';
import Pagination from '../../components/Pagination.vue';
import StatusBadge from '../../components/StatusBadge.vue';
import { usePageLoading } from '../../composables/usePageLoading.js';
import { formatDateTime, formatNumber } from '../../lib/format.js';

const props = defineProps({
    products: { type: Object, required: true },
    movements: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({ search: '' }) },
    lowStock: {
        type: Object,
        default: () => ({ count: 0, out_of_stock: 0, items: [] }),
    },
    allProducts: { type: Array, default: () => [] },
});

const loading = usePageLoading();
const search = ref(props.filters.search ?? '');

watch(() => props.filters.search, (value) => {
    if (document.activeElement?.id !== 'inventory-search') {
        search.value = value ?? '';
    }
});

let searchTimer = null;
function onSearchInput() {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
        const value = search.value.trim();
        router.get('/inventory', value ? { search: value } : {}, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    }, 350);
}

function applySearchNow() {
    clearTimeout(searchTimer);
    const value = search.value.trim();
    router.get('/inventory', value ? { search: value } : {}, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

function resetSearch() {
    search.value = '';
    applySearchNow();
}

function goToPage(page) {
    const params = {};
    if (search.value.trim()) params.search = search.value.trim();
    params.page = page;
    router.get('/inventory', params, { preserveState: true, preserveScroll: true });
}

const lowStockMessage = computed(() => {
    const items = props.lowStock?.items ?? [];
    if (!items.length) return '';
    const parts = items.slice(0, 3).map((item) => (item.stock <= 0
        ? `${item.name} habis`
        : `${item.name} sisa ${item.stock} ${item.unit} di bawah batas minimum`));
    const rest = items.length > 3 ? `; dan ${items.length - 3} produk lainnya` : '';
    return `${parts.join('; ')}${rest}.`;
});

function stockStatusLabel(status) {
    if (status === 'Aman') return 'Stok Aman';
    if (status === 'Menipis') return 'Stok Menipis';
    return status;
}

function statusTone(status) {
    if (status === 'Habis') return 'red';
    if (status === 'Menipis') return 'amber';
    return 'blue';
}

function stockTone(product) {
    if (product.stock <= 0) return 'text-red-700 font-semibold';
    if (product.stock <= product.minimum_stock) return 'text-amber-700 font-semibold';
    return 'text-slate-700';
}

function movementTone(type) {
    if (type === 'in' || type === 'purchase') return 'blue';
    if (type === 'out' || type === 'adjustment') return 'amber';
    return 'slate';
}

function movementLabel(movement) {
    return {
        in: 'Stok Masuk',
        out: 'Stok Keluar',
        adjustment: 'Penyesuaian',
        sale: 'Penjualan',
        purchase: 'Pembelian',
    }[movement.type] || movement.type_label;
}

function movementQuantity(movement) {
    return `${movement.quantity > 0 ? '+' : ''}${formatNumber(movement.quantity)} ${movement.unit}`;
}

/* Stock movement modal */
const modalOpen = ref(false);
const form = useForm({
    product_id: '',
    type: 'in',
    quantity: '',
    note: '',
});

const typeOptions = [
    { value: 'in', label: 'Stok Masuk', icon: 'add_box' },
    { value: 'out', label: 'Stok Keluar', icon: 'indeterminate_check_box' },
    { value: 'adjustment', label: 'Penyesuaian', icon: 'tune' },
];

const modalTitle = computed(() => {
    if (form.type === 'out') return 'Catat Stok Keluar';
    if (form.type === 'adjustment') return 'Penyesuaian Stok';
    return 'Catat Stok Masuk';
});

const selectedProduct = computed(() => props.allProducts.find((p) => String(p.id) === String(form.product_id)) || null);
const quantityNumber = computed(() => {
    if (form.quantity === '' || form.quantity === null) return null;
    const parsed = Number(form.quantity);
    return Number.isFinite(parsed) ? Math.floor(parsed) : null;
});

const previewDelta = computed(() => {
    if (!selectedProduct.value || quantityNumber.value === null) return null;
    if (form.type === 'in') return quantityNumber.value;
    if (form.type === 'out') return -quantityNumber.value;
    return quantityNumber.value - selectedProduct.value.stock;
});

const previewAfter = computed(() => {
    if (!selectedProduct.value || previewDelta.value === null) return null;
    return selectedProduct.value.stock + previewDelta.value;
});

const quantityLabel = computed(() => (form.type === 'adjustment' ? 'Stok Baru' : 'Jumlah'));
const quantityHint = computed(() => {
    if (!selectedProduct.value) return 'Pilih produk terlebih dahulu.';
    if (form.type === 'adjustment') return `Stok saat ini ${selectedProduct.value.stock} ${selectedProduct.value.unit}. Masukkan jumlah stok setelah penyesuaian.`;
    return `Stok saat ini ${selectedProduct.value.stock} ${selectedProduct.value.unit}.`;
});

function openModal(type, productId = null) {
    form.reset();
    form.clearErrors();
    form.type = type;
    form.product_id = productId ? String(productId) : '';
    const product = props.allProducts.find((p) => String(p.id) === String(form.product_id));
    if (type === 'adjustment' && product) {
        form.quantity = String(product.stock);
    }
    modalOpen.value = true;
}

function closeModal() {
    if (form.processing) return;
    modalOpen.value = false;
}

function setType(type) {
    if (form.type === type) return;
    form.type = type;
    form.clearErrors('quantity');
    form.quantity = type === 'adjustment' && selectedProduct.value ? String(selectedProduct.value.stock) : '';
}

function onProductChange() {
    form.clearErrors('product_id', 'quantity');
    if (form.type === 'adjustment' && selectedProduct.value) {
        form.quantity = String(selectedProduct.value.stock);
    }
}

function submitMovement() {
    form.transform((data) => ({
        product_id: data.product_id === '' ? null : Number(data.product_id),
        type: data.type,
        quantity: data.quantity === '' ? null : Number(data.quantity),
        note: data.note === '' ? null : data.note,
    })).post('/inventory/movements', {
        preserveScroll: true,
        onSuccess: () => {
            modalOpen.value = false;
            form.reset();
        },
    });
}

onBeforeUnmount(() => clearTimeout(searchTimer));
</script>

<template>
    <Head title="Stok & Inventaris" />
    <AppLayout title="Manajemen Stok & Inventaris">
        <template #actions>
            <button
                type="button"
                class="inline-flex min-h-11 items-center justify-center rounded-lg border border-line bg-white px-4 text-[13px] font-semibold text-slate-700 transition-colors hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                @click="openModal('adjustment')"
            >Penyesuaian Stok</button>
            <button
                type="button"
                class="inline-flex min-h-11 items-center justify-center gap-1 rounded-lg bg-primary-soft px-4 text-[13px] font-semibold text-primary transition-colors hover:bg-blue-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                @click="openModal('out')"
            >
                <span class="material-symbols-outlined text-base" aria-hidden="true">remove</span>
                Stok Keluar
            </button>
            <button
                type="button"
                class="inline-flex min-h-11 items-center justify-center gap-1 rounded-lg bg-primary px-4 text-[13px] font-semibold text-white transition-colors hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                @click="openModal('in')"
            >
                <span class="material-symbols-outlined text-base" aria-hidden="true">add</span>
                Stok Masuk
            </button>
        </template>

        <!-- Low stock banner -->
        <div
            v-if="lowStock.count > 0"
            role="status"
            class="flex items-start gap-3 rounded-xl border border-amber-300 bg-[#fef3c7] px-4 py-3.5 text-amber-900"
        >
            <span class="material-symbols-outlined mt-0.5 text-[22px] text-amber-700" aria-hidden="true">warning</span>
            <div class="min-w-0">
                <p class="text-[13px] font-semibold leading-5">Notifikasi Stok Menipis: {{ lowStock.count }} Barang Perlu Restok</p>
                <p class="mt-0.5 text-xs leading-5 text-amber-900/90">{{ lowStockMessage }}</p>
            </div>
            <button
                type="button"
                class="ml-auto hidden min-h-11 shrink-0 items-center justify-center rounded-lg bg-white/70 px-3 text-xs font-semibold text-amber-900 hover:bg-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-600/50 sm:inline-flex"
                @click="openModal('adjustment', lowStock.items[0]?.id ?? null)"
            >Sesuaikan</button>
        </div>
        <div v-else role="status" class="flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3.5 text-emerald-900">
            <span class="material-symbols-outlined mt-0.5 text-[22px] text-emerald-600" aria-hidden="true">check_circle</span>
            <div>
                <p class="text-[13px] font-semibold leading-5">Semua stok aman</p>
                <p class="mt-0.5 text-xs leading-5 text-emerald-900/90">Tidak ada produk yang mencapai batas minimum stok saat ini.</p>
            </div>
        </div>

        <!-- Stock overview -->
        <section class="mt-4 rounded-xl border border-line bg-white p-5 shadow-card" aria-labelledby="stock-overview-heading" :aria-busy="loading">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <h2 id="stock-overview-heading" class="text-[16px] font-semibold text-slate-900">Pantauan Jumlah Stok Tersedia</h2>
                <div class="flex items-center gap-2">
                    <span v-if="loading" class="inline-flex items-center gap-1.5 text-[11px] font-medium text-primary" role="status">
                        <span class="material-symbols-outlined animate-spin text-base" aria-hidden="true">progress_activity</span>
                        Memuat...
                    </span>
                    <div class="relative w-full sm:w-[260px]">
                        <span class="material-symbols-outlined pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-lg text-slate-500" aria-hidden="true">search</span>
                        <input
                            id="inventory-search"
                            v-model="search"
                            type="search"
                            placeholder="Cari produk atau SKU..."
                            aria-label="Cari produk atau SKU di inventaris"
                            autocomplete="off"
                            class="min-h-11 w-full rounded-lg border border-line bg-slate-50 py-2 pl-9 pr-3 text-xs text-slate-900 placeholder:text-slate-400 focus:border-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary/20"
                            @input="onSearchInput"
                            @keydown.enter.prevent="applySearchNow"
                        />
                    </div>
                </div>
            </div>

            <div v-if="!products.data.length" class="mt-4 flex flex-col items-center justify-center rounded-xl border border-dashed border-line bg-slate-50/60 px-4 py-12 text-center">
                <span class="material-symbols-outlined text-4xl text-slate-400" aria-hidden="true">warehouse</span>
                <template v-if="search.trim()">
                    <p class="mt-2 text-sm font-semibold text-slate-800">Produk tidak ditemukan.</p>
                    <p class="mt-1 text-xs text-slate-500">Coba kata kunci lain atau reset pencarian.</p>
                    <button
                        type="button"
                        class="mt-4 inline-flex min-h-11 items-center justify-center rounded-lg border border-line bg-white px-4 text-xs font-semibold text-slate-700 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                        @click="resetSearch"
                    >Reset Pencarian</button>
                </template>
                <template v-else>
                    <p class="mt-2 text-sm font-semibold text-slate-800">Belum ada produk aktif.</p>
                    <p class="mt-1 text-xs text-slate-500">Tambahkan produk terlebih dahulu untuk memantau stok.</p>
                </template>
            </div>

            <div v-else class="mt-3 overflow-x-auto">
                <table class="w-full min-w-[760px] text-left text-[13px]">
                    <thead>
                        <tr class="border-b border-line text-[11px] font-medium text-slate-500">
                            <th scope="col" class="py-3 pr-3 font-medium">Nama Produk</th>
                            <th scope="col" class="px-3 py-3 font-medium">SKU</th>
                            <th scope="col" class="px-3 py-3 text-right font-medium">Stok Tersedia</th>
                            <th scope="col" class="px-3 py-3 font-medium">Batas Min.</th>
                            <th scope="col" class="px-3 py-3 font-medium">Status</th>
                            <th scope="col" class="py-3 pl-3 text-right font-medium">Aksi Cepat</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="product in products.data" :key="product.id" class="border-b border-slate-100 last:border-0">
                            <td class="py-3.5 pr-3 font-semibold text-slate-900">{{ product.name }}</td>
                            <td class="whitespace-nowrap px-3 py-3.5 font-mono text-[11px] text-slate-500">{{ product.sku }}</td>
                            <td class="whitespace-nowrap px-3 py-3.5 text-right tabular-nums" :class="stockTone(product)">{{ product.stock }} {{ product.unit }}</td>
                            <td class="whitespace-nowrap px-3 py-3.5 text-slate-700 tabular-nums">{{ product.minimum_stock }} {{ product.unit }}</td>
                            <td class="whitespace-nowrap px-3 py-3.5">
                                <StatusBadge :tone="statusTone(product.status)">{{ stockStatusLabel(product.status) }}</StatusBadge>
                            </td>
                            <td class="whitespace-nowrap py-3 pl-3 text-right">
                                <button
                                    type="button"
                                    class="inline-flex min-h-11 items-center justify-center rounded-lg px-3 text-xs font-semibold text-primary hover:bg-primary-soft focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                                    :aria-label="`Sesuaikan stok ${product.name}`"
                                    @click="openModal('adjustment', product.id)"
                                >Sesuaikan</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <Pagination
                v-if="products.data.length"
                :page="products.current_page"
                :last-page="products.last_page"
                :from="products.from"
                :to="products.to"
                :total="products.total"
                label="produk"
                @change="goToPage"
            />
        </section>

        <!-- Stock movement history -->
        <section class="mt-4 rounded-xl border border-line bg-white p-5 shadow-card" aria-labelledby="movement-history-heading">
            <h2 id="movement-history-heading" class="text-[16px] font-semibold text-slate-900">Riwayat Perubahan Stok</h2>

            <div v-if="!movements.length" class="mt-4 flex flex-col items-center justify-center rounded-xl border border-dashed border-line bg-slate-50/60 px-4 py-10 text-center">
                <span class="material-symbols-outlined text-3xl text-slate-400" aria-hidden="true">history</span>
                <p class="mt-2 text-sm font-semibold text-slate-800">Belum ada riwayat mutasi stok.</p>
                <p class="mt-1 text-xs text-slate-500">Penjualan, pembelian, dan penyesuaian stok akan tercatat di sini.</p>
            </div>

            <div v-else class="mt-3 overflow-x-auto">
                <table class="w-full min-w-[940px] text-left text-[13px]">
                    <thead>
                        <tr class="border-b border-line text-[11px] font-medium text-slate-500">
                            <th scope="col" class="py-3 pr-3 font-medium">Waktu</th>
                            <th scope="col" class="px-3 py-3 font-medium">Produk</th>
                            <th scope="col" class="px-3 py-3 font-medium">Jenis Mutasi</th>
                            <th scope="col" class="px-3 py-3 font-medium">Jumlah</th>
                            <th scope="col" class="px-3 py-3 font-medium">Keterangan</th>
                            <th scope="col" class="py-3 pl-3 font-medium">Petugas</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="movement in movements" :key="movement.id" class="border-b border-slate-100 last:border-0">
                            <td class="whitespace-nowrap py-3.5 pr-3 text-slate-700 tabular-nums">{{ formatDateTime(movement.created_at) }}</td>
                            <td class="px-3 py-3.5">
                                <p class="font-medium text-slate-900">{{ movement.product_name }}</p>
                                <p class="font-mono text-[11px] text-slate-500">{{ movement.product_sku }}</p>
                            </td>
                            <td class="whitespace-nowrap px-3 py-3.5">
                                <StatusBadge :tone="movementTone(movement.type)">{{ movementLabel(movement) }}</StatusBadge>
                            </td>
                            <td class="whitespace-nowrap px-3 py-3.5 font-semibold tabular-nums" :class="movement.quantity > 0 ? 'text-primary' : 'text-red-700'">
                                {{ movementQuantity(movement) }}
                            </td>
                            <td class="max-w-[300px] px-3 py-3.5 text-slate-700">{{ movement.note || '—' }}</td>
                            <td class="whitespace-nowrap py-3 pl-3 text-slate-700">{{ movement.user_name }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Movement modal -->
        <ModalDialog :open="modalOpen" :title="modalTitle" max-width="max-w-lg" @close="closeModal">
            <form novalidate @submit.prevent="submitMovement">
                <div class="grid grid-cols-3 gap-2" role="group" aria-label="Jenis mutasi stok">
                    <button
                        v-for="option in typeOptions"
                        :key="option.value"
                        type="button"
                        class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg border px-2 text-[11px] font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                        :class="form.type === option.value ? 'border-primary bg-primary-soft text-primary' : 'border-line bg-white text-slate-600 hover:bg-slate-50'"
                        :aria-pressed="form.type === option.value"
                        @click="setType(option.value)"
                    >
                        <span class="material-symbols-outlined text-base" aria-hidden="true">{{ option.icon }}</span>
                        {{ option.label }}
                    </button>
                </div>

                <div class="mt-4">
                    <label for="movement-product" class="mb-1.5 block text-xs font-semibold text-slate-800">Produk <span class="text-red-600">*</span></label>
                    <select
                        id="movement-product"
                        v-model="form.product_id"
                        class="min-h-11 w-full rounded-lg border px-3 text-sm text-slate-900 focus:outline-none focus:ring-2"
                        :class="form.errors.product_id ? 'border-red-300 bg-red-50/40 focus:border-red-500 focus:ring-red-100' : 'border-line bg-white focus:border-primary focus:ring-primary/20'"
                        :aria-invalid="Boolean(form.errors.product_id)"
                        :disabled="form.processing"
                        @change="onProductChange"
                    >
                        <option value="">Pilih produk...</option>
                        <option v-for="product in allProducts" :key="product.id" :value="String(product.id)">
                            {{ product.name }} — stok {{ product.stock }} {{ product.unit }}
                        </option>
                    </select>
                    <p v-if="form.errors.product_id" role="alert" class="mt-1.5 text-xs font-medium text-red-700">{{ form.errors.product_id }}</p>
                </div>

                <div class="mt-4">
                    <label for="movement-quantity" class="mb-1.5 block text-xs font-semibold text-slate-800">{{ quantityLabel }} <span class="text-red-600">*</span></label>
                    <div class="flex items-stretch gap-2">
                        <input
                            id="movement-quantity"
                            v-model="form.quantity"
                            type="number"
                            min="0"
                            step="1"
                            inputmode="numeric"
                            placeholder="0"
                            class="min-h-11 min-w-0 flex-1 rounded-lg border px-3 text-sm font-semibold text-slate-900 tabular-nums placeholder:font-normal placeholder:text-slate-400 focus:outline-none focus:ring-2"
                            :class="form.errors.quantity ? 'border-red-300 bg-red-50/40 focus:border-red-500 focus:ring-red-100' : 'border-line bg-white focus:border-primary focus:ring-primary/20'"
                            :aria-invalid="Boolean(form.errors.quantity)"
                            :aria-describedby="form.errors.quantity ? 'movement-quantity-error' : 'movement-quantity-hint'"
                            :disabled="form.processing"
                            @input="form.clearErrors('quantity')"
                        />
                        <span v-if="selectedProduct" class="inline-flex min-h-11 min-w-[72px] items-center justify-center rounded-lg border border-line bg-slate-50 px-3 text-xs font-medium text-slate-600">
                            {{ selectedProduct.unit }}
                        </span>
                    </div>
                    <p v-if="form.errors.quantity" id="movement-quantity-error" role="alert" class="mt-1.5 text-xs font-medium text-red-700">{{ form.errors.quantity }}</p>
                    <p v-else id="movement-quantity-hint" class="mt-1.5 text-[11px] leading-4 text-slate-500">{{ quantityHint }}</p>
                </div>

                <div
                    v-if="selectedProduct && previewDelta !== null"
                    class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-lg px-3.5 py-3 text-xs"
                    :class="previewAfter < 0 ? 'bg-red-50 text-red-700' : 'bg-primary-soft text-slate-700'"
                    aria-live="polite"
                >
                    <span>Stok setelah perubahan</span>
                    <span class="font-semibold" :class="previewAfter < 0 ? 'text-red-700' : 'text-primary'">
                        {{ selectedProduct.stock }} → {{ previewAfter }} {{ selectedProduct.unit }}
                        <span v-if="previewDelta !== 0">({{ previewDelta > 0 ? '+' : '' }}{{ previewDelta }})</span>
                    </span>
                </div>

                <div class="mt-4">
                    <label for="movement-note" class="mb-1.5 block text-xs font-semibold text-slate-800">Keterangan <span class="font-normal text-slate-500">(opsional)</span></label>
                    <textarea
                        id="movement-note"
                        v-model="form.note"
                        rows="2"
                        maxlength="255"
                        placeholder="Contoh: Barang rusak, retur supplier, atau stok opname"
                        class="w-full rounded-lg border px-3 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-2"
                        :class="form.errors.note ? 'border-red-300 bg-red-50/40 focus:border-red-500 focus:ring-red-100' : 'border-line bg-white focus:border-primary focus:ring-primary/20'"
                        :disabled="form.processing"
                    ></textarea>
                    <p v-if="form.errors.note" role="alert" class="mt-1.5 text-xs font-medium text-red-700">{{ form.errors.note }}</p>
                </div>

                <div class="mt-5 flex flex-wrap items-center justify-end gap-2 border-t border-slate-100 pt-4">
                    <button
                        type="button"
                        class="inline-flex min-h-11 items-center justify-center rounded-lg border border-line bg-white px-4 text-xs font-semibold text-slate-700 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                        :disabled="form.processing"
                        @click="closeModal"
                    >Batal</button>
                    <button
                        type="submit"
                        class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg bg-primary px-5 text-xs font-semibold text-white hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
                        :disabled="form.processing"
                    >
                        <span v-if="form.processing" class="material-symbols-outlined animate-spin text-base" aria-hidden="true">progress_activity</span>
                        {{ form.processing ? 'Menyimpan...' : 'Simpan Perubahan Stok' }}
                    </button>
                </div>
            </form>
        </ModalDialog>
    </AppLayout>
</template>
