<script setup>
import { computed, onBeforeUnmount, reactive, ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '../../layouts/AppLayout.vue';
import ModalDialog from '../../components/ModalDialog.vue';
import Pagination from '../../components/Pagination.vue';
import StatusBadge from '../../components/StatusBadge.vue';
import { usePageLoading } from '../../composables/usePageLoading.js';
import { formatNumber, formatRupiah } from '../../lib/format.js';

const props = defineProps({
    products: { type: Object, required: true },
    filters: { type: Object, default: () => ({ search: '', category: '', unit: '', status: '' }) },
    categories: { type: Array, default: () => [] },
    totalProducts: { type: Number, default: 0 },
    units: { type: Array, default: () => [] },
});

const loading = usePageLoading();

const filterState = reactive({
    search: props.filters.search ?? '',
    category: String(props.filters.category ?? ''),
    unit: props.filters.unit ?? '',
    status: props.filters.status ?? '',
});

watch(
    () => props.filters,
    (next) => {
        filterState.search = next.search ?? '';
        filterState.category = String(next.category ?? '');
        filterState.unit = next.unit ?? '';
        filterState.status = next.status ?? '';
    },
    { deep: true },
);

const categoryCards = computed(() => [
    {
        id: '',
        name: 'Semua Produk',
        count: props.totalProducts,
    },
    ...props.categories.map((category) => ({
        id: String(category.id),
        name: category.name,
        count: category.products_count ?? 0,
    })),
]);

const hasActiveFilters = computed(() => Boolean(
    filterState.search.trim() || filterState.category !== '' || filterState.unit !== '' || filterState.status !== '',
));

function cleanParams(source) {
    const params = {};
    Object.entries(source).forEach(([key, value]) => {
        const stringValue = value === null || value === undefined ? '' : String(value).trim();
        if (stringValue !== '') {
            params[key] = key === 'search' ? value.trim() : value;
        }
    });
    return params;
}

function fetchProducts(source, { replace = false } = {}) {
    router.get('/products', cleanParams(source), {
        preserveState: true,
        preserveScroll: true,
        replace,
    });
}

function applyFilters(overrides = {}, options = {}) {
    const next = { ...filterState, ...overrides };
    fetchProducts(next, options);
}

let searchTimer = null;
function onSearchInput() {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => applyFilters({}, { replace: true }), 350);
}

function applyNow() {
    clearTimeout(searchTimer);
    applyFilters({}, { replace: true });
}

function selectCategory(id) {
    if (filterState.category === id) return;
    clearTimeout(searchTimer);
    filterState.category = id;
    applyFilters({ category: id });
}

function resetFilters() {
    clearTimeout(searchTimer);
    filterState.search = '';
    filterState.category = '';
    filterState.unit = '';
    filterState.status = '';
    fetchProducts({});
}

function goToPage(page) {
    const next = { ...filterState, page };
    router.get('/products', cleanParams(next), {
        preserveState: true,
        preserveScroll: true,
    });
}

function stockClass(product) {
    if (product.stock <= 0) return 'text-red-700';
    if (product.stock <= product.minimum_stock) return 'text-amber-700';
    return 'text-slate-700';
}

function toggleStatus(product) {
    router.patch(`/products/${product.id}/status`, {}, { preserveScroll: true });
}

const categoryModalOpen = ref(false);
const categoryForm = useForm({ name: '', description: '' });

function openCategoryModal() {
    categoryForm.reset();
    categoryForm.clearErrors();
    categoryModalOpen.value = true;
}

function closeCategoryModal() {
    if (categoryForm.processing) return;
    categoryModalOpen.value = false;
}

function submitCategory() {
    categoryForm.post('/categories', {
        preserveScroll: true,
        onSuccess: () => {
            categoryModalOpen.value = false;
            categoryForm.reset();
        },
    });
}

onBeforeUnmount(() => clearTimeout(searchTimer));
</script>

<template>
    <Head title="Produk & Kategori" />
    <AppLayout title="Manajemen Produk & Kategori">
        <template #actions>
            <button
                type="button"
                class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg bg-primary-soft px-4 text-[13px] font-semibold text-primary transition-colors hover:bg-blue-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                @click="openCategoryModal"
            >
                <span class="material-symbols-outlined text-lg" aria-hidden="true">category</span>
                Tambah Kategori
            </button>
            <Link
                href="/products/create"
                class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg bg-primary px-4 text-[13px] font-semibold text-white transition-colors hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
            >
                <span class="material-symbols-outlined text-lg" aria-hidden="true">add</span>
                Tambah Produk
            </Link>
        </template>

        <!-- Category summary cards -->
        <div class="no-scrollbar -mx-1 flex snap-x gap-3 overflow-x-auto px-1 pb-1 sm:grid sm:grid-cols-3 sm:overflow-visible lg:grid-cols-4 xl:grid-cols-6" role="group" aria-label="Filter kategori produk">
            <button
                v-for="card in categoryCards"
                :key="card.id || 'all'"
                type="button"
                class="min-w-[142px] shrink-0 snap-start rounded-xl border bg-white px-4 py-3.5 text-left transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 sm:min-w-0"
                :class="filterState.category === card.id ? 'border-primary shadow-card ring-1 ring-primary/15' : 'border-line hover:border-primary/40 hover:bg-slate-50/60'"
                :aria-pressed="filterState.category === card.id"
                @click="selectCategory(card.id)"
            >
                <span class="block truncate text-xs font-semibold leading-5" :class="filterState.category === card.id ? 'text-primary' : 'text-slate-700'">{{ card.name }}</span>
                <span class="mt-0.5 block text-[19px] font-bold leading-7 text-slate-900 tabular-nums">{{ formatNumber(card.count) }} <span class="text-xs font-normal text-slate-600">item</span></span>
            </button>
        </div>

        <!-- Toolbar + table -->
        <section class="mt-4 rounded-xl border border-line bg-white p-5 shadow-card" aria-labelledby="product-table-heading" :aria-busy="loading">
            <h2 id="product-table-heading" class="sr-only">Daftar Produk</h2>

            <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <div class="relative w-full lg:max-w-[360px]">
                    <span class="material-symbols-outlined pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xl text-slate-500" aria-hidden="true">search</span>
                    <input
                        v-model="filterState.search"
                        type="search"
                        placeholder="Cari nama produk, SKU, atau barcode..."
                        aria-label="Cari nama produk, SKU, atau barcode"
                        autocomplete="off"
                        class="min-h-11 w-full rounded-lg border border-line bg-slate-50 py-2 pl-10 pr-3 text-[13px] text-slate-900 placeholder:text-slate-400 focus:border-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary/20"
                        @input="onSearchInput"
                        @keydown.enter.prevent="applyNow"
                    />
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <span v-if="loading" class="inline-flex items-center gap-1.5 text-[11px] font-medium text-primary" role="status">
                        <span class="material-symbols-outlined animate-spin text-base" aria-hidden="true">progress_activity</span>
                        Memuat...
                    </span>
                    <label class="sr-only" for="filter-unit">Filter satuan</label>
                    <select
                        id="filter-unit"
                        v-model="filterState.unit"
                        class="min-h-11 min-w-[132px] rounded-lg border border-line bg-slate-50 px-3 text-xs font-medium text-slate-700 focus:border-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary/20"
                        @change="applyFilters()"
                    >
                        <option value="">Semua Satuan</option>
                        <option v-for="unit in units" :key="unit" :value="unit">{{ unit }}</option>
                    </select>
                    <label class="sr-only" for="filter-status">Filter status produk</label>
                    <select
                        id="filter-status"
                        v-model="filterState.status"
                        class="min-h-11 min-w-[132px] rounded-lg border border-line bg-slate-50 px-3 text-xs font-medium text-slate-700 focus:border-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary/20"
                        @change="applyFilters()"
                    >
                        <option value="">Semua Status</option>
                        <option value="active">Aktif</option>
                        <option value="inactive">Nonaktif</option>
                    </select>
                </div>
            </div>

            <!-- Empty states -->
            <div v-if="!products.data.length" class="mt-5 flex flex-col items-center justify-center rounded-xl border border-dashed border-line bg-slate-50/60 px-4 py-14 text-center">
                <span class="material-symbols-outlined text-4xl text-slate-400" aria-hidden="true">inventory_2</span>
                <template v-if="hasActiveFilters">
                    <p class="mt-2 text-sm font-semibold text-slate-800">Tidak ada produk yang cocok.</p>
                    <p class="mt-1 max-w-sm text-xs leading-5 text-slate-500">Coba ubah kata kunci atau filter kategori, satuan, dan status.</p>
                    <button
                        type="button"
                        class="mt-4 inline-flex min-h-11 items-center justify-center rounded-lg border border-line bg-white px-4 text-xs font-semibold text-slate-700 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                        @click="resetFilters"
                    >Reset Filter</button>
                </template>
                <template v-else>
                    <p class="mt-2 text-sm font-semibold text-slate-800">Belum ada produk.</p>
                    <p class="mt-1 max-w-sm text-xs leading-5 text-slate-500">Tambahkan produk sembako pertama agar bisa dijual di Kasir.</p>
                    <Link href="/products/create" class="mt-4 inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg bg-primary px-4 text-xs font-semibold text-white hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2">
                        <span class="material-symbols-outlined text-base" aria-hidden="true">add</span>
                        Tambah Produk
                    </Link>
                </template>
            </div>

            <div v-else class="mt-4 overflow-x-auto">
                <table class="w-full min-w-[1040px] text-left text-[13px]">
                    <thead>
                        <tr class="border-b border-line text-[11px] font-medium text-slate-500">
                            <th scope="col" class="py-3 pr-3 font-medium">Produk</th>
                            <th scope="col" class="px-3 py-3 font-medium">SKU / Barcode</th>
                            <th scope="col" class="px-3 py-3 font-medium">Kategori</th>
                            <th scope="col" class="px-3 py-3 font-medium">Satuan</th>
                            <th scope="col" class="px-3 py-3 font-medium">Harga Modal</th>
                            <th scope="col" class="px-3 py-3 font-medium">Harga Jual</th>
                            <th scope="col" class="px-3 py-3 font-medium">Stok</th>
                            <th scope="col" class="px-3 py-3 font-medium">Status</th>
                            <th scope="col" class="py-3 pl-3 text-right font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="product in products.data" :key="product.id" class="border-b border-slate-100 last:border-0">
                            <td class="py-3.5 pr-3">
                                <p class="font-semibold leading-5 text-slate-900">{{ product.name }}</p>
                                <p v-if="!product.is_active" class="mt-0.5 text-[11px] text-slate-500">Tidak tampil di Kasir</p>
                            </td>
                            <td class="whitespace-nowrap px-3 py-3.5">
                                <p class="font-mono text-[11px] leading-4 text-slate-700">{{ product.sku }}</p>
                                <p class="font-mono text-[11px] leading-4 text-slate-500">{{ product.barcode || '—' }}</p>
                            </td>
                            <td class="whitespace-nowrap px-3 py-3.5 text-slate-700">{{ product.category_name }}</td>
                            <td class="whitespace-nowrap px-3 py-3.5 text-slate-700">{{ product.unit }}</td>
                            <td class="whitespace-nowrap px-3 py-3.5 text-slate-700 tabular-nums">{{ formatRupiah(product.buy_price) }}</td>
                            <td class="whitespace-nowrap px-3 py-3.5 font-semibold text-primary tabular-nums">{{ formatRupiah(product.sell_price) }}</td>
                            <td class="whitespace-nowrap px-3 py-3.5 tabular-nums" :class="stockClass(product)">{{ product.stock }}</td>
                            <td class="whitespace-nowrap px-3 py-3.5">
                                <StatusBadge :tone="product.is_active ? 'blue' : 'slate'">{{ product.is_active ? 'Aktif' : 'Nonaktif' }}</StatusBadge>
                            </td>
                            <td class="whitespace-nowrap py-3 pl-3 text-right">
                                <div class="inline-flex items-center gap-1">
                                    <Link
                                        :href="`/products/${product.id}/edit`"
                                        class="inline-flex min-h-11 items-center rounded-lg px-2.5 text-xs font-semibold text-primary hover:bg-primary-soft focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                                    >Edit</Link>
                                    <button
                                        type="button"
                                        class="inline-flex min-h-11 items-center rounded-lg px-2.5 text-xs font-semibold hover:bg-slate-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                                        :class="product.is_active ? 'text-red-700' : 'text-slate-700'"
                                        @click="toggleStatus(product)"
                                    >{{ product.is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                </div>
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

        <!-- Add category modal -->
        <ModalDialog :open="categoryModalOpen" title="Tambah Kategori" max-width="max-w-md" @close="closeCategoryModal">
            <form novalidate @submit.prevent="submitCategory">
                <div>
                    <label for="category-name" class="mb-1.5 block text-xs font-semibold text-slate-800">Nama Kategori <span class="text-red-600">*</span></label>
                    <input
                        id="category-name"
                        v-model="categoryForm.name"
                        type="text"
                        placeholder="Contoh: Bumbu Dapur"
                        autocomplete="off"
                        class="min-h-11 w-full rounded-lg border px-3 text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-2"
                        :class="categoryForm.errors.name ? 'border-red-300 bg-red-50/40 focus:border-red-500 focus:ring-red-100' : 'border-line bg-white focus:border-primary focus:ring-primary/20'"
                        :aria-invalid="Boolean(categoryForm.errors.name)"
                        :aria-describedby="categoryForm.errors.name ? 'category-name-error' : undefined"
                        :disabled="categoryForm.processing"
                    />
                    <p v-if="categoryForm.errors.name" id="category-name-error" role="alert" class="mt-1.5 text-xs font-medium text-red-700">{{ categoryForm.errors.name }}</p>
                </div>
                <div class="mt-4">
                    <label for="category-description" class="mb-1.5 block text-xs font-semibold text-slate-800">Deskripsi <span class="font-normal text-slate-500">(opsional)</span></label>
                    <textarea
                        id="category-description"
                        v-model="categoryForm.description"
                        rows="3"
                        placeholder="Keterangan singkat kategori"
                        class="w-full rounded-lg border px-3 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-2"
                        :class="categoryForm.errors.description ? 'border-red-300 bg-red-50/40 focus:border-red-500 focus:ring-red-100' : 'border-line bg-white focus:border-primary focus:ring-primary/20'"
                        :aria-invalid="Boolean(categoryForm.errors.description)"
                        :disabled="categoryForm.processing"
                    ></textarea>
                    <p v-if="categoryForm.errors.description" role="alert" class="mt-1.5 text-xs font-medium text-red-700">{{ categoryForm.errors.description }}</p>
                </div>
                <div class="mt-5 flex flex-wrap items-center justify-end gap-2 border-t border-slate-100 pt-4">
                    <button
                        type="button"
                        class="inline-flex min-h-11 items-center justify-center rounded-lg border border-line bg-white px-4 text-xs font-semibold text-slate-700 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                        :disabled="categoryForm.processing"
                        @click="closeCategoryModal"
                    >Batal</button>
                    <button
                        type="submit"
                        class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg bg-primary px-5 text-xs font-semibold text-white hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
                        :disabled="categoryForm.processing"
                    >
                        <span v-if="categoryForm.processing" class="material-symbols-outlined animate-spin text-base" aria-hidden="true">progress_activity</span>
                        {{ categoryForm.processing ? 'Menyimpan...' : 'Simpan Kategori' }}
                    </button>
                </div>
            </form>
        </ModalDialog>
    </AppLayout>
</template>
