<script setup>
import { computed, nextTick, onBeforeUnmount, ref } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import ToastNotification from '../../components/ToastNotification.vue';
import { formatNumber, formatRupiah } from '../../lib/format.js';

const props = defineProps({
    products: { type: Array, default: () => [] },
    categories: { type: Array, default: () => [] },
    debtCustomers: { type: Array, default: () => [] },
});

defineEmits(['open-nav']);
defineOptions({ layout: false });

const form = useForm({
    items: [],
    discount: 0,
    paid: 0,
    payment_method: 'cash',
    customer_name: null,
    due_date: null,
});
const search = ref('');
const activeCategory = ref('all');
const cart = ref([]);
const paymentMethod = ref('cash');
const paidInput = ref('');
const discountInput = ref('');
const searchInput = ref(null);
const cartSection = ref(null);
const notice = ref('');
let noticeTimer = null;

const methods = [
    { value: 'cash', label: 'Tunai' },
    { value: 'qris', label: 'QRIS' },
    { value: 'transfer', label: 'Transfer' },
    { value: 'debt', label: 'Hutang' },
];
const customerName = ref('');
const dueDate = ref('');
const customerFocused = ref(false);
const matchingCustomers = computed(() => {
    const query = customerName.value.trim().toLowerCase();
    if (!query) return props.debtCustomers.slice(0, 8);
    return props.debtCustomers.filter((name) => name.toLowerCase().includes(query)).slice(0, 8);
});
const isNewCustomer = computed(() => Boolean(customerName.value.trim()) && !props.debtCustomers.some((name) => name.toLowerCase() === customerName.value.trim().toLowerCase()));
function selectCustomer(name) {
    customerName.value = name;
    customerFocused.value = false;
    form.clearErrors('customer_name');
}
function completeCustomer(event) {
    if (!customerFocused.value || !matchingCustomers.value.length) return;
    if (['Tab', 'ArrowRight', 'Enter'].includes(event.key)) {
        event.preventDefault();
        selectCustomer(matchingCustomers.value[0]);
    }
}
const quickCash = [
    { label: '50 rb', amount: 50000 },
    { label: '100 rb', amount: 100000 },
    { label: '200 rb', amount: 200000 },
];
const isQrisPending = ref(false);
const menuOpen = ref(false);
const page = usePage();

const normalizedQuery = computed(() => search.value.trim().toLowerCase());

const filteredProducts = computed(() => props.products.filter((product) => {
    const inCategory = activeCategory.value === 'all' || product.category_id === activeCategory.value;
    if (!inCategory) return false;
    if (!normalizedQuery.value) return true;
    return [
        product.name,
        product.sku,
        product.barcode,
        product.unit,
        ...(product.units ?? []).map((unit) => unit.name),
    ]
        .filter(Boolean)
        .some((value) => String(value).toLowerCase().includes(normalizedQuery.value));
}));

function baseUnitFor(product) {
    const units = product.units ?? [];
    return units.find((unit) => unit.is_base) ?? units[0] ?? {
        id: null,
        name: product.unit,
        conversion_factor: 1,
        sell_price: product.sell_price,
    };
}

function productOf(line) {
    return props.products.find((product) => product.id === line.product_id) ?? null;
}

function baseUsedByProduct(productId) {
    return cart.value
        .filter((line) => line.product_id === productId)
        .reduce((sum, line) => sum + line.quantity * line.conversion_factor, 0);
}

function maxQuantity(line) {
    const others = cart.value
        .filter((item) => item.product_id === line.product_id && item.key !== line.key)
        .reduce((sum, item) => sum + item.quantity * item.conversion_factor, 0);
    const conversion = Number(line.conversion_factor) || 1;
    const available = Math.max(0, line.stock - others);
    if (line.stock_mode === 'weight') {
        return Math.floor((available / conversion) * 1000) / 1000;
    }
    return Math.floor(available / conversion);
}

function formatQty(value) {
    const number = Number(value) || 0;
    return Number.isInteger(number) ? formatNumber(number) : String(Number(number.toFixed(3))).replace('.', ',');
}

function stockLabel(product) {
    return `${formatNumber(product.stock)} ${product.unit}`;
}

function unitSummary(product) {
    const units = product.units ?? [];
    if (units.length <= 1) return product.unit;
    return units.map((unit) => unit.name).join(', ');
}

const cartCount = computed(() => cart.value.reduce((sum, line) => sum + line.quantity, 0));
const subtotal = computed(() => cart.value.reduce((sum, line) => sum + line.price * line.quantity, 0));
const discount = computed(() => {
    const raw = Number(String(discountInput.value).replace(',', '.'));
    if (!Number.isFinite(raw) || raw <= 0) return 0;
    return Math.min(Math.floor(raw), subtotal.value);
});
const total = computed(() => Math.max(subtotal.value - discount.value, 0));
const paid = computed(() => {
    if (paymentMethod.value !== 'cash') return total.value;
    const raw = Number(String(paidInput.value).replace(',', '.'));
    return Number.isFinite(raw) && raw > 0 ? raw : 0;
});
const change = computed(() => paid.value - total.value);
const canSubmit = computed(() => {
    if (!cart.value.length || form.processing) return false;
    if (paymentMethod.value === 'cash' && (paid.value < total.value || paid.value === 0)) return false;
    if (paymentMethod.value === 'debt' && !customerName.value.trim()) return false;
    return true;
});
const formError = computed(() => form.errors.items || form.errors.paid || form.errors.discount || form.errors.payment_method || form.errors.customer_name || form.errors.due_date || form.errors.error || '');

function showNotice(message) {
    notice.value = message;
    clearTimeout(noticeTimer);
    noticeTimer = setTimeout(() => {
        notice.value = '';
    }, 3500);
}

function lineFor(productId) {
    return cart.value.find((line) => line.product_id === productId);
}

function addToCart(product, chosenUnit = null) {
    if (product.stock <= 0) {
        showNotice(`${product.name} sedang habis.`);
        return;
    }
    const unit = chosenUnit ?? baseUnitFor(product);
    const conversion = Number(unit.conversion_factor) || 1;
    const key = `${product.id}-${unit.id ?? 'base'}`;
    const existing = cart.value.find((line) => line.key === key);
    const availableBase = product.stock - baseUsedByProduct(product.id);
    if (existing) {
        if (availableBase < conversion) {
            showNotice(`Stok ${product.name} hanya ${stockLabel(product)}.`);
            return;
        }
        existing.quantity += 1;
    } else {
        if (availableBase < conversion) {
            showNotice(`Stok ${product.name} tidak cukup untuk 1 ${unit.name} (tersisa ${stockLabel(product)}).`);
            return;
        }
        cart.value.push({
            key,
            product_id: product.id,
            unit_id: unit.id,
            name: product.name,
            sku: product.sku,
            unit: unit.name,
            conversion_factor: conversion,
            price: Number(unit.sell_price) || 0,
            stock: product.stock,
            stock_mode: product.stock_mode ?? 'unit',
            units: product.units ?? [],
            quantity: 1,
        });
    }
    form.clearErrors();
}

function increment(line) {
    const max = maxQuantity(line);
    if (line.quantity >= max) {
        showNotice(`Stok ${line.name} hanya ${formatNumber(line.stock)} ${productOf(line)?.unit ?? line.unit}.`);
        return;
    }
    line.quantity += 1;
}

function decrement(line) {
    if (line.quantity > 1) line.quantity -= 1;
}

function onQtyChange(line, event) {
    const weight = line.stock_mode === 'weight';
    let next = weight ? Number(event.target.value) : Math.floor(Number(event.target.value) || 0);
    if (!Number.isFinite(next) || next <= 0) next = weight ? 0.001 : 1;
    if (!weight) next = Math.max(1, next);
    const max = maxQuantity(line);
    if (next > max) {
        next = Math.max(max, weight ? 0.001 : 1);
        showNotice(`Maksimal ${formatQty(max)} ${line.unit} untuk ${line.name}.`);
    }
    line.quantity = next;
    event.target.value = next;
}

function changeUnit(line, event) {
    const unit = (line.units ?? []).find((item) => String(item.id) === String(event.target.value));
    if (!unit) return;
    const product = productOf(line);
    if (!product) return;
    const conversion = Number(unit.conversion_factor) || 1;
    const key = `${line.product_id}-${unit.id ?? 'base'}`;
    const duplicate = cart.value.find((item) => item.key === key && item !== line);
    if (duplicate) {
        const available = product.stock - baseUsedByProduct(product.id) - duplicate.quantity * duplicate.conversion_factor;
        if (available < conversion) {
            showNotice(`Stok ${product.name} tidak cukup untuk 1 ${unit.name}.`);
            event.target.value = line.unit_id;
            return;
        }
        duplicate.quantity += line.quantity;
        cart.value = cart.value.filter((item) => item !== line);
        return;
    }
    const others = cart.value
        .filter((item) => item.product_id === line.product_id && item.key !== line.key)
        .reduce((sum, item) => sum + item.quantity * item.conversion_factor, 0);
    const available = Math.max(0, product.stock - others);
    const max = line.stock_mode === 'weight'
        ? Math.floor((available / conversion) * 1000) / 1000
        : Math.floor(available / conversion);
    line.key = key;
    line.unit_id = unit.id;
    line.unit = unit.name;
    line.conversion_factor = conversion;
    line.price = Number(unit.sell_price) || 0;
    line.quantity = Math.min(Math.max(line.stock_mode === 'weight' ? 0.001 : 1, line.quantity), Math.max(max, line.stock_mode === 'weight' ? 0.001 : 1));
}

function removeLine(key) {
    cart.value = cart.value.filter((line) => line.key !== key);
    form.clearErrors();
}

function clearCart() {
    if (!cart.value.length) return;
    cart.value = [];
    discountInput.value = '';
    paidInput.value = '';
    paymentMethod.value = 'cash';
    form.clearErrors();
    showNotice('Keranjang dikosongkan.');
}

function handleSearchEnter() {
    const query = normalizedQuery.value;
    if (!query) return;
    const exact = props.products.find((product) =>
        (product.sku && product.sku.toLowerCase() === query)
        || (product.barcode && product.barcode.toLowerCase() === query)
        || product.name.toLowerCase() === query,
    );
    const target = exact || (filteredProducts.value.length === 1 ? filteredProducts.value[0] : null);
    if (!target) return;
    addToCart(target);
    search.value = '';
    nextTick(() => searchInput.value?.focus());
}

function setExactCash() {
    paidInput.value = String(Math.max(0, Math.round(total.value)));
    form.clearErrors('paid');
}

function addCash(amount) {
    const current = Number(String(paidInput.value).replace(',', '.')) || 0;
    paidInput.value = String(current + amount);
    form.clearErrors('paid');
}

function scrollToCart() {
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    cartSection.value?.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth', block: 'start' });
    nextTick(() => {
        cartSection.value?.querySelector('button:not([disabled])')?.focus({ preventScroll: true });
    });
}

function submit() {
    if (!cart.value.length) {
        showNotice('Keranjang masih kosong.');
        return;
    }
    if (paymentMethod.value === 'cash' && paid.value < total.value) {
        showNotice('Nominal pembayaran kurang dari total belanja.');
        return;
    }
    if (paymentMethod.value === 'debt' && !customerName.value.trim()) {
        showNotice('Nama pelanggan wajib diisi untuk transaksi hutang.');
        return;
    }
    if (paymentMethod.value === 'qris' || paymentMethod.value === 'transfer') {
        isQrisPending.value = true;
        return;
    }
    processTransaction();
}

function processTransaction() {
    isQrisPending.value = false;
    form.items = cart.value.map((line) => ({
        product_id: line.product_id,
        product_unit_id: line.unit_id,
        quantity: line.quantity,
    }));
    form.discount = discount.value;
    form.paid = paymentMethod.value === 'cash' ? paid.value : total.value;
    form.payment_method = paymentMethod.value;
    form.customer_name = paymentMethod.value === 'debt' ? customerName.value.trim() : null;
    form.due_date = paymentMethod.value === 'debt' ? dueDate.value : null;

    form.post('/sales', {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            cart.value = [];
            discountInput.value = '';
            paidInput.value = '';
            paymentMethod.value = 'cash';
            customerName.value = '';
            dueDate.value = '';
            search.value = '';
            activeCategory.value = 'all';
            form.reset('items', 'discount', 'paid', 'payment_method', 'customer_name', 'due_date');
            form.clearErrors();
            nextTick(() => searchInput.value?.focus());
        },
    });
}

onBeforeUnmount(() => clearTimeout(noticeTimer));
</script>

<template>
    <Head title="Kasir" />
    <div class="min-h-screen bg-slate-50 lg:grid lg:h-screen lg:grid-cols-[minmax(0,1fr)_460px] xl:grid-cols-[minmax(0,1fr)_480px] lg:overflow-hidden">
        <!-- Product browser -->
        <section class="flex min-w-0 flex-col px-4 py-5 sm:px-6 lg:h-screen lg:overflow-y-auto" aria-labelledby="pos-heading">
            <div class="flex shrink-0 items-center gap-2">
                <button
                    type="button"
                    class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg border border-line bg-white text-slate-700 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                    aria-label="Buka menu navigasi"
                    @click="menuOpen = !menuOpen"
                >
                    <span class="material-symbols-outlined text-xl" aria-hidden="true">menu</span>
                </button>
                <h1 id="pos-heading" class="text-2xl font-bold tracking-tight text-slate-900">Kasir</h1>
                <select
                    v-if="categories.length"
                    v-model="activeCategory"
                    aria-label="Filter kategori produk"
                    class="ml-auto min-h-11 min-w-0 max-w-[55%] truncate rounded-lg border border-line bg-white px-3 text-[13px] font-medium text-slate-700 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20 sm:max-w-60"
                >
                    <option value="all">Semua Kategori</option>
                    <option v-for="category in categories" :key="category.id" :value="category.id">{{ category.name }}</option>
                </select>
            </div>
            <div v-if="menuOpen" class="fixed inset-0 z-50 bg-slate-900/50" @click="menuOpen = false">
                <nav class="h-full w-72 bg-white p-5 shadow-xl overflow-y-auto" @click.stop>
                    <div class="mb-5 flex items-center justify-between"><strong class="text-lg">Menu</strong><button type="button" class="text-2xl" @click="menuOpen = false">&times;</button></div>
                    <Link v-for="item in [{ label: 'Dashboard', href: '/dashboard' }, { label: 'Kasir', href: '/sales' }, { label: 'Produk & Kategori', href: '/products' }, { label: 'Stok & Inventaris', href: '/inventory' }, { label: 'Pembelian & Sumber Belanja', href: '/purchases' }, { label: 'Hutang Piutang', href: '/debts' }, { label: 'Riwayat Transaksi', href: '/sales/history' }, { label: 'Riwayat Aktivitas', href: '/activity-logs' }, { label: 'Laporan & Biaya', href: '/reports' }, { label: 'Pengaturan Toko', href: '/settings' }]" :key="item.href" :href="item.href" class="block rounded-lg px-3 py-3 text-sm font-medium text-slate-700 hover:bg-slate-100" @click="menuOpen = false">{{ item.label }}</Link>
                </nav>
            </div>

            <div class="relative mt-4">
                <span class="material-symbols-outlined pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-xl text-slate-500" aria-hidden="true">search</span>
                <input
                    ref="searchInput"
                    v-model="search"
                    type="search"
                    placeholder="Cari produk, SKU, atau barcode..."
                    aria-label="Cari produk atau pindai barcode"
                    autocomplete="off"
                    class="min-h-12 w-full rounded-lg border border-line bg-white py-2.5 pl-10 pr-11 text-sm text-slate-900 placeholder:text-slate-400 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                    @keydown.enter.prevent="handleSearchEnter"
                />
                <span class="material-symbols-outlined pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-xl text-slate-500" aria-hidden="true">barcode_scanner</span>
            </div>

            <div v-if="filteredProducts.length" class="mt-4 grid grid-cols-1 gap-3 pb-24 sm:grid-cols-2 xl:grid-cols-3 lg:pb-2">
                <button
                    v-for="product in filteredProducts"
                    :key="product.id"
                    type="button"
                    class="flex flex-col rounded-xl border border-line bg-white p-4 text-left transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                    :class="product.stock > 0 ? 'hover:border-primary/40 hover:shadow-card' : 'cursor-not-allowed bg-slate-50/70'"
                    :aria-disabled="product.stock <= 0"
                    :aria-label="product.stock > 0 ? `Tambahkan ${product.name} ke keranjang` : `${product.name} stok habis`"
                    @click="addToCart(product)"
                >
                    <div class="flex items-start justify-between gap-2">
                        <p class="text-[15px] font-semibold leading-snug" :class="product.stock > 0 ? 'text-slate-900' : 'text-slate-400'">{{ product.name }}</p>
                        <span
                            v-if="product.is_out || product.is_low"
                            class="shrink-0 rounded-full px-2.5 py-1 text-[11px] font-semibold leading-none"
                            :class="product.is_out ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-800'"
                        >{{ product.is_out ? 'Habis' : `Sisa ${formatNumber(product.stock)} ${product.unit}` }}</span>
                    </div>
                    <p class="mt-1 font-mono text-[11px] text-slate-500">{{ product.sku }} • {{ unitSummary(product) }}</p>
                    <div class="mt-3 flex items-end justify-between gap-2">
                        <p class="text-base font-bold" :class="product.stock > 0 ? 'text-primary' : 'text-slate-400'">
                            {{ formatRupiah(baseUnitFor(product).sell_price) }}<span class="text-[11px] font-medium text-slate-500"> /{{ baseUnitFor(product).name }}</span>
                        </p>
                        <p v-if="product.stock > 0" class="text-[11px] text-slate-600">
                            Stok {{ stockLabel(product) }}<template v-if="product.stock_mode === 'weight' && product.weight_per_piece"> • ±{{ formatQty(product.weight_per_piece) }} g/biji</template>
                        </p>
                    </div>
                    <p v-if="lineFor(product.id)" class="mt-2 text-[11px] font-semibold text-primary">
                        Di keranjang:
                        <template v-for="line in cart.filter((item) => item.product_id === product.id)" :key="line.key">
                            {{ formatQty(line.quantity) }} {{ line.unit }},
                        </template>
                    </p>
                </button>
            </div>

            <div v-else class="mt-4 flex flex-1 flex-col items-center justify-center rounded-xl border border-dashed border-line bg-white/60 px-4 py-14 text-center">
                <span class="material-symbols-outlined text-3xl text-slate-400" aria-hidden="true">search_off</span>
                <p class="mt-2 text-sm font-semibold text-slate-800">Produk tidak ditemukan.</p>
                <p class="mt-1 text-xs text-slate-500">Coba kata kunci lain atau pilih kategori Semua.</p>
                <button
                    type="button"
                    class="mt-4 inline-flex min-h-11 items-center justify-center rounded-lg border border-line bg-white px-4 text-xs font-semibold text-slate-700 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                    @click="search = ''; activeCategory = 'all'"
                >Reset pencarian</button>
            </div>
        </section>

        <!-- Cart -->
        <aside ref="cartSection" class="flex scroll-mt-4 flex-col border-t border-line bg-white lg:h-screen lg:border-l lg:border-t-0" aria-labelledby="cart-heading">
            <div class="flex items-center justify-between gap-3 px-5 pb-3 pt-5">
                <div class="flex items-center gap-2">
                    <h2 id="cart-heading" class="text-[17px] font-semibold text-slate-900">Keranjang Belanja</h2>
                    <span class="inline-flex min-w-6 items-center justify-center rounded-full bg-sky-100 px-2 py-0.5 text-[11px] font-semibold leading-4 text-sky-700" aria-label="`${cartCount} item di keranjang`">{{ cartCount }}</span>
                </div>
                <button
                    type="button"
                    class="quick-action quick-action-danger px-2.5"
                    :disabled="!cart.length"
                    @click="clearCart"
                >
                    <span class="material-symbols-outlined text-base" aria-hidden="true">delete_sweep</span>
                    Kosongkan
                </button>
            </div>

            <div class="flex-1 overflow-y-auto px-5 py-2">
                <div v-if="!cart.length" class="flex h-full min-h-[180px] flex-col items-center justify-center rounded-xl bg-slate-50 px-4 py-10 text-center">
                    <span class="material-symbols-outlined text-4xl text-slate-400" aria-hidden="true">shopping_cart</span>
                    <p class="mt-2 text-sm font-semibold text-slate-800">Keranjang masih kosong.</p>
                    <p class="mt-1 max-w-[260px] text-xs leading-5 text-slate-500">Pilih produk dari daftar atau pindai barcode untuk menambahkan barang.</p>
                </div>

                <ul v-else class="space-y-2.5">
                    <li v-for="line in cart" :key="line.key" class="rounded-xl bg-[#f2f6fd] p-3.5">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-[13px] font-semibold leading-snug text-slate-900">{{ line.name }}</p>
                                <p class="mt-0.5 text-[11px] text-slate-600">{{ formatRupiah(line.price) }} / {{ line.unit }}</p>
                            </div>
                            <button
                                type="button"
                                class="-mr-1 -mt-1 inline-flex min-h-11 min-w-9 shrink-0 items-center justify-center rounded-lg text-slate-500 hover:bg-white hover:text-red-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                                :aria-label="`Hapus ${line.name} dari keranjang`"
                                @click="removeLine(line.key)"
                            >
                                <span class="material-symbols-outlined text-lg" aria-hidden="true">close</span>
                            </button>
                        </div>
                        <div class="mt-2 flex flex-wrap items-center gap-2">
                            <select
                                :value="line.unit_id"
                                class="min-h-11 rounded-lg border border-line bg-white px-2 text-xs font-semibold text-slate-700 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                                :aria-label="`Satuan ${line.name}`"
                                @change="changeUnit(line, $event)"
                            >
                                <option
                                    v-for="unit in line.units"
                                    :key="unit.id ?? unit.name"
                                    :value="unit.id"
                                >{{ unit.name }} ({{ formatRupiah(unit.sell_price) }})</option>
                            </select>
                            <div class="flex items-center gap-1">
                                <button
                                    type="button"
                                    class="inline-flex min-h-11 min-w-9 items-center justify-center rounded-lg border border-line bg-white text-slate-700 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 disabled:cursor-not-allowed disabled:opacity-40"
                                    :disabled="line.quantity <= 1"
                                    :aria-label="`Kurangi jumlah ${line.name}`"
                                    @click="decrement(line)"
                                >
                                    <span class="material-symbols-outlined text-base" aria-hidden="true">remove</span>
                                </button>
                                <input
                                    :value="line.quantity"
                                    type="number"
                                    :min="line.stock_mode === 'weight' ? '0.001' : '1'"
                                    :step="line.stock_mode === 'weight' ? 'any' : '1'"
                                    :max="maxQuantity(line)"
                                    :inputmode="line.stock_mode === 'weight' ? 'decimal' : 'numeric'"
                                    class="h-11 w-10 rounded-lg border border-transparent bg-transparent text-center text-sm font-semibold text-slate-900 tabular-nums focus:border-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary/20"
                                    :aria-label="`Jumlah ${line.name}`"
                                    @change="onQtyChange(line, $event)"
                                />
                                <button
                                    type="button"
                                    class="inline-flex min-h-11 min-w-9 items-center justify-center rounded-lg border border-line bg-white text-slate-700 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 disabled:cursor-not-allowed disabled:opacity-40"
                                    :disabled="line.quantity >= maxQuantity(line)"
                                    :aria-label="`Tambah jumlah ${line.name}`"
                                    @click="increment(line)"
                                >
                                    <span class="material-symbols-outlined text-base" aria-hidden="true">add</span>
                                </button>
                                <span class="ml-1 inline-flex min-h-11 items-center rounded-lg border border-line bg-white px-2.5 text-[11px] text-slate-600">{{ line.unit }}</span>
                            </div>
                            <p class="whitespace-nowrap text-sm font-semibold text-slate-900 tabular-nums">{{ formatRupiah(line.price * line.quantity) }}</p>
                        </div>
                    </li>
                </ul>
            </div>

            <div class="border-t border-line px-5 pb-5 pt-4">
                <dl class="space-y-1.5 text-[13px]">
                    <div class="flex items-center justify-between">
                        <dt class="text-slate-600">Subtotal</dt>
                        <dd class="font-medium text-slate-800 tabular-nums">{{ formatRupiah(subtotal) }}</dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt><label for="discount-input" class="text-slate-600">Diskon</label></dt>
                        <dd class="flex items-center gap-1">
                            <span class="text-[13px] text-slate-700">Rp</span>
                            <input
                                id="discount-input"
                                v-model="discountInput"
                                type="number"
                                min="0"
                                :max="subtotal"
                                inputmode="numeric"
                                placeholder="0"
                                class="h-9 w-24 rounded-md border border-transparent bg-transparent px-1 text-right text-[13px] font-medium text-slate-900 tabular-nums hover:border-line focus:border-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary/20 disabled:opacity-50"
                                :disabled="!cart.length"
                                aria-label="Diskon dalam Rupiah"
                                @input="form.clearErrors('discount')"
                            />
                        </dd>
                    </div>
                </dl>

                <div class="mt-2 flex items-baseline justify-between gap-3">
                    <p class="text-[15px] font-semibold text-slate-900">Total Belanja</p>
                    <p class="text-[24px] font-bold leading-8 tracking-tight text-primary tabular-nums">{{ formatRupiah(total) }}</p>
                </div>

                <div class="mt-3 grid grid-cols-4 gap-2" role="group" aria-label="Metode pembayaran">
                    <button
                        v-for="method in methods"
                        :key="method.value"
                        type="button"
                        class="min-h-11 rounded-lg border text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                        :class="paymentMethod === method.value ? 'border-primary bg-primary-soft text-primary' : 'border-line bg-slate-50 text-slate-600 hover:bg-slate-100'"
                        :aria-pressed="paymentMethod === method.value"
                        @click="paymentMethod = method.value"
                    >{{ method.label }}</button>
                </div>

                <div v-if="paymentMethod === 'qris' || paymentMethod === 'transfer'" class="mt-3">
                    <div class="flex flex-col items-center justify-center rounded-xl border border-line bg-slate-50 p-4">
                        <p class="mb-2 text-center text-[11px] font-semibold text-slate-700 uppercase">
                            {{ paymentMethod === 'qris' ? 'Scan QRIS Toko' : 'Informasi Transfer Bank' }}
                        </p>
                        
                        <div v-if="paymentMethod === 'qris'" class="overflow-hidden rounded-lg bg-white p-2 shadow-sm">
                            <img v-if="page.props.store?.qris_url" :src="page.props.store.qris_url" alt="QRIS Toko" class="h-48 w-48 object-contain" />
                            <p v-else class="text-[10px] text-slate-500 p-4">QRIS belum diatur.</p>
                        </div>
                        
                        <div v-else class="w-full space-y-2">
                            <div v-for="(no, bank) in page.props.store?.bank_details" :key="bank" class="flex justify-between items-center rounded-lg bg-white px-3 py-2 text-xs">
                                <span class="font-bold uppercase text-slate-700">{{ bank }}</span>
                                <span class="font-mono text-slate-900">{{ no }}</span>
                            </div>
                            <p v-if="!Object.keys(page.props.store?.bank_details || {}).length" class="text-[10px] text-center text-slate-500 p-2">Rekening belum diatur.</p>
                        </div>
                    </div>
                </div>

                <div v-if="paymentMethod === 'debt'" class="mt-3 space-y-2">
                    <div>
                        <label for="customer-name" class="text-[11px] font-semibold text-slate-700">Nama Pelanggan / Peminjam <span class="text-red-600">*</span></label>
                        <input
                            id="customer-name"
                            v-model="customerName"
                            type="text"
                            placeholder="Contoh: Budi Santoso"
                            class="mt-1 h-11 w-full rounded-lg border border-line bg-white px-3 text-sm font-semibold text-slate-900 placeholder:font-normal placeholder:text-slate-400 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                            autocomplete="off"
                            @focus="customerFocused = true"
                            @input="form.clearErrors('customer_name'); customerFocused = true"
                            @keydown="completeCustomer"
                            @blur="setTimeout(() => customerFocused = false, 150)"
                        />
                        <div v-if="customerFocused && matchingCustomers.length" class="relative z-10 -mt-1 max-h-44 overflow-y-auto rounded-b-lg border border-t-0 border-line bg-white shadow-lg">
                            <button v-for="name in matchingCustomers" :key="name" type="button" class="block w-full px-3 py-2.5 text-left text-sm hover:bg-primary-soft" @mousedown.prevent="selectCustomer(name)">{{ name }}</button>
                        </div>
                        <p v-if="isNewCustomer && customerName.trim()" class="text-[11px] font-medium text-sky-700">Pelanggan baru — nama akan disimpan sebagai peminjam baru.</p>
                    </div>
                    <div>
                        <label for="due-date" class="text-[11px] font-semibold text-slate-700">Jatuh Tempo (Opsional)</label>
                        <input
                            id="due-date"
                            v-model="dueDate"
                            type="date"
                            class="mt-1 h-11 w-full rounded-lg border border-line bg-white px-3 text-sm font-semibold text-slate-900 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                        />
                    </div>
                </div>

                <div v-if="paymentMethod === 'cash'" class="mt-3">
                    <label for="paid-input" class="text-[11px] font-semibold text-slate-700">Uang Diterima (Rp)</label>
                    <input
                        id="paid-input"
                        v-model="paidInput"
                        type="number"
                        min="0"
                        inputmode="numeric"
                        placeholder="0"
                        class="mt-1 h-11 w-full rounded-lg border border-line bg-white px-3 text-sm font-semibold text-slate-900 tabular-nums placeholder:font-normal placeholder:text-slate-400 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                        @input="form.clearErrors('paid')"
                    />
                    <div class="mt-2 grid grid-cols-4 gap-1.5">
                        <button
                            type="button"
                            class="min-h-11 rounded-md bg-slate-100 px-1 text-[11px] font-medium text-slate-700 hover:bg-slate-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                            @click="setExactCash"
                        >Uang Pas</button>
                        <button
                            v-for="cash in quickCash"
                            :key="cash.amount"
                            type="button"
                            class="min-h-11 rounded-md bg-slate-100 px-1 text-[11px] font-medium text-slate-700 hover:bg-slate-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                            @click="addCash(cash.amount)"
                        >{{ cash.label }}</button>
                    </div>
                </div>
                <p v-else class="mt-3 rounded-lg bg-slate-50 px-3 py-2.5 text-[11px] leading-4 text-slate-600">
                    Pembayaran {{ methods.find((m) => m.value === paymentMethod)?.label }} dicatat sebesar total belanja.
                </p>

                <div class="mt-3 flex items-center justify-between rounded-lg bg-slate-100 px-3.5 py-2.5">
                    <span class="text-xs font-medium text-slate-700">Kembalian</span>
                    <span class="text-base font-bold tabular-nums" :class="change < 0 ? 'text-red-700' : 'text-primary'">
                        {{ change < 0 ? `Kurang ${formatRupiah(Math.abs(change))}` : formatRupiah(change) }}
                    </span>
                </div>

                <div v-if="formError" role="alert" class="mt-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2.5 text-xs leading-5 text-red-700">{{ formError }}</div>

                <button
                    type="button"
                    class="mt-3 inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-lg bg-primary px-4 text-sm font-semibold text-white transition-colors hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                    :disabled="!canSubmit"
                    @click="submit"
                >
                    <span v-if="form.processing" class="material-symbols-outlined animate-spin text-lg" aria-hidden="true">progress_activity</span>
                    <span v-else class="material-symbols-outlined text-lg" aria-hidden="true">payments</span>
                    {{ form.processing ? 'Memproses...' : 'Proses Pembayaran' }}
                </button>
            </div>
        </aside>

        <!-- Mobile cart shortcut -->
        <div v-if="cartCount > 0" class="fixed inset-x-0 bottom-0 z-30 border-t border-line bg-white/95 px-4 py-3 shadow-[0_-4px_16px_rgb(15_23_42_/_0.06)] lg:hidden">
            <button
                type="button"
                class="flex min-h-12 w-full items-center justify-between gap-3 rounded-lg bg-primary px-4 text-sm font-semibold text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                @click="scrollToCart"
            >
                <span class="inline-flex items-center gap-2">
                    <span class="material-symbols-outlined text-lg" aria-hidden="true">shopping_cart</span>
                    Lihat Keranjang ({{ cartCount }})
                </span>
                <span class="tabular-nums">{{ formatRupiah(total) }}</span>
            </button>
        </div>
    </div>

    <div v-if="notice" class="fixed left-1/2 top-4 z-[65] w-max max-w-[calc(100%-2rem)] -translate-x-1/2 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-xs font-medium text-amber-900 shadow-sm" role="status">
        {{ notice }}
    </div>

    <div v-if="isQrisPending" class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-900/60 p-4">
        <div class="w-full max-w-sm rounded-2xl bg-white p-6 shadow-2xl">
            <h2 class="text-lg font-bold text-slate-900 text-center">Pembayaran {{ paymentMethod === 'qris' ? 'QRIS' : 'Transfer' }}</h2>
            <div v-if="paymentMethod === 'qris'" class="mt-4 flex justify-center">
                <img :src="page.props.store.qris_url" class="h-64 w-64 object-contain border rounded-lg" />
            </div>
            <p class="mt-4 text-center text-sm text-slate-600">{{ paymentMethod === 'qris' ? 'Silakan scan QRIS di atas untuk menyelesaikan pembayaran.' : 'Silakan lakukan transfer ke rekening toko.' }}</p>
            <div class="mt-6 flex gap-3">
                <button @click="isQrisPending = false" class="flex-1 rounded-lg border py-2 text-sm font-semibold text-slate-700">Batal</button>
                <button @click="processTransaction" class="flex-1 rounded-lg bg-primary py-2 text-sm font-semibold text-white">Pembayaran Selesai</button>
            </div>
        </div>
    </div>

    <ToastNotification />
</template>
