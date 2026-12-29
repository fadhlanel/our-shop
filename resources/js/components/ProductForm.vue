<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AppLayout from '../layouts/AppLayout.vue';
import { formatRupiah } from '../lib/format.js';

const props = defineProps({
    product: { type: Object, default: null },
    categories: { type: Array, default: () => [] },
    units: { type: Array, default: () => [] },
});

const isEdit = computed(() => Boolean(props.product?.id));
const pageTitle = computed(() => (isEdit.value ? 'Edit Produk' : 'Tambah Produk'));

const form = useForm({
    name: props.product?.name ?? '',
    sku: props.product?.sku ?? '',
    barcode: props.product?.barcode ?? '',
    category_id: props.product?.category_id ?? '',
    unit: props.product?.unit ?? 'pcs',
    stock_mode: props.product?.stock_mode ?? 'unit',
    weight_per_piece: props.product?.weight_per_piece ?? '',
    buy_price: props.product?.buy_price ?? '',
    sell_price: props.product?.sell_price ?? '',
    stock: props.product?.stock ?? 0,
    minimum_stock: props.product?.minimum_stock ?? 5,
    is_active: props.product?.is_active ?? true,
});

const submitted = ref(false);
const extraUnits = ref((props.product?.units ?? [])
    .filter((unit) => !unit.is_base)
    .map((unit) => ({
        name: unit.name,
        conversion_factor: unit.conversion_factor,
        sell_price: unit.sell_price,
        buy_price: unit.buy_price ?? '',
    })));

function addUnitRow() {
    extraUnits.value.push({ name: '', conversion_factor: '', sell_price: '', buy_price: '' });
}

function removeUnitRow(index) {
    extraUnits.value.splice(index, 1);
}

function onStockModeChange() {
    if (form.stock_mode === 'weight') {
        form.unit = 'gram';
    }
}

watch(() => form.weight_per_piece, (value) => {
    const biji = extraUnits.value.find((unit) => ['biji', 'butir'].includes(unit.name.trim().toLowerCase()));
    if (biji && Number(value) > 0) {
        biji.conversion_factor = Number(value);
    }
});

function applyWeightPresets() {
    const presets = [
        { name: 'biji', conversion_factor: Number(form.weight_per_piece) || 60, sell_price: '' },
        { name: '1/4 ons', conversion_factor: 25, sell_price: '' },
        { name: '1/2 ons', conversion_factor: 50, sell_price: '' },
        { name: '1 ons', conversion_factor: 100, sell_price: '' },
        { name: 'kg', conversion_factor: 1000, sell_price: '' },
    ];
    for (const preset of presets) {
        if (!extraUnits.value.some((unit) => unit.name.trim().toLowerCase() === preset.name)) {
            extraUnits.value.push({ ...preset, buy_price: '' });
        }
    }
}

const margin = computed(() => {
    const buy = Number(form.buy_price);
    const sell = Number(form.sell_price);
    if (!Number.isFinite(buy) || !Number.isFinite(sell) || sell <= 0) return null;
    return Math.round(((sell - buy) / sell) * 1000) / 10;
});

function fieldClass(field) {
    return form.errors[field]
        ? 'border-red-300 bg-red-50/40 focus:border-red-500 focus:ring-red-100'
        : 'border-line bg-white focus:border-primary focus:ring-primary/20';
}

function submit() {
    submitted.value = true;
    const options = {
        preserveScroll: true,
        onError: () => {
            submitted.value = false;
            const firstError = Object.keys(form.errors)[0];
            if (firstError) {
                document.getElementById(`product-${firstError}`)?.focus();
            }
        },
    };

    form.transform((data) => ({
        ...data,
        category_id: data.category_id === '' ? null : data.category_id,
        barcode: data.barcode === '' ? null : data.barcode,
        is_active: Boolean(data.is_active),
        weight_per_piece: data.weight_per_piece === '' || data.weight_per_piece === null ? null : Number(data.weight_per_piece),
        units: extraUnits.value
            .filter((unit) => unit.name.trim() !== '')
            .map((unit) => ({
                name: unit.name.trim(),
                conversion_factor: Number(unit.conversion_factor),
                sell_price: Number(unit.sell_price),
                buy_price: unit.buy_price === '' || unit.buy_price === null ? null : Number(unit.buy_price),
            })),
    }));

    if (isEdit.value) {
        form.put(`/products/${props.product.id}`, options);
    } else {
        form.post('/products', options);
    }
}
</script>

<template>
    <Head :title="pageTitle" />
    <AppLayout :title="pageTitle">
        <template #actions>
            <Link
                href="/products"
                class="inline-flex min-h-11 items-center gap-1.5 rounded-lg border border-line bg-white px-4 text-[13px] font-semibold text-slate-700 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
            >
                <span class="material-symbols-outlined text-lg" aria-hidden="true">arrow_back</span>
                Kembali
            </Link>
        </template>

        <form class="rounded-xl border border-line bg-white p-5 shadow-card sm:p-6" novalidate @submit.prevent="submit">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Informasi Produk</h2>
                    <p class="mt-0.5 text-xs text-slate-500">
                        {{ isEdit ? 'Perbarui informasi produk. Perubahan stok dilakukan melalui menu Stok & Inventaris.' : 'Lengkapi data produk sembako. Stok awal otomatis tercatat sebagai stok masuk.' }}
                    </p>
                </div>
                <span class="inline-flex items-center gap-2 text-xs font-medium" :class="form.is_active ? 'text-primary' : 'text-slate-500'">
                    <span class="h-2 w-2 rounded-full" :class="form.is_active ? 'bg-primary' : 'bg-slate-400'" aria-hidden="true"></span>
                    {{ form.is_active ? 'Produk Aktif' : 'Produk Nonaktif' }}
                </span>
            </div>

            <div v-if="submitted && Object.keys(form.errors).length" role="alert" class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-xs leading-5 text-red-700">
                Periksa kembali data produk. Beberapa kolom belum sesuai.
            </div>

            <div class="mt-5 grid grid-cols-1 gap-4 md:grid-cols-2">
                <div class="md:col-span-2">
                    <label for="product-name" class="mb-1.5 block text-xs font-semibold text-slate-800">Nama Produk <span class="text-red-600">*</span></label>
                    <input
                        id="product-name"
                        v-model="form.name"
                        type="text"
                        placeholder="Contoh: Beras Pandan Wangi 5kg"
                        autocomplete="off"
                        class="min-h-11 w-full rounded-lg border px-3 text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-2"
                        :class="fieldClass('name')"
                        :aria-invalid="Boolean(form.errors.name)"
                        :aria-describedby="form.errors.name ? 'product-name-error' : undefined"
                        :disabled="form.processing"
                    />
                    <p v-if="form.errors.name" id="product-name-error" class="mt-1.5 text-xs font-medium text-red-700">{{ form.errors.name }}</p>
                </div>

                <div>
                    <label for="product-sku" class="mb-1.5 block text-xs font-semibold text-slate-800">SKU <span class="text-red-600">*</span></label>
                    <input
                        id="product-sku"
                        v-model="form.sku"
                        type="text"
                        placeholder="Contoh: SKU-BRS-001"
                        autocomplete="off"
                        class="min-h-11 w-full rounded-lg border px-3 font-mono text-sm text-slate-900 placeholder:font-sans placeholder:text-slate-400 focus:outline-none focus:ring-2"
                        :class="fieldClass('sku')"
                        :aria-invalid="Boolean(form.errors.sku)"
                        :aria-describedby="form.errors.sku ? 'product-sku-error' : undefined"
                        :disabled="form.processing"
                    />
                    <p v-if="form.errors.sku" id="product-sku-error" class="mt-1.5 text-xs font-medium text-red-700">{{ form.errors.sku }}</p>
                </div>

                <div>
                    <label for="product-barcode" class="mb-1.5 block text-xs font-semibold text-slate-800">Barcode <span class="font-normal text-slate-500">(opsional)</span></label>
                    <input
                        id="product-barcode"
                        v-model="form.barcode"
                        type="text"
                        inputmode="numeric"
                        placeholder="Untuk pemindaian di Kasir"
                        autocomplete="off"
                        class="min-h-11 w-full rounded-lg border px-3 font-mono text-sm text-slate-900 placeholder:font-sans placeholder:text-slate-400 focus:outline-none focus:ring-2"
                        :class="fieldClass('barcode')"
                        :aria-invalid="Boolean(form.errors.barcode)"
                        :aria-describedby="form.errors.barcode ? 'product-barcode-error' : undefined"
                        :disabled="form.processing"
                    />
                    <p v-if="form.errors.barcode" id="product-barcode-error" class="mt-1.5 text-xs font-medium text-red-700">{{ form.errors.barcode }}</p>
                </div>

                <div>
                    <label for="product-category" class="mb-1.5 block text-xs font-semibold text-slate-800">Kategori</label>
                    <select
                        id="product-category"
                        v-model="form.category_id"
                        class="min-h-11 w-full rounded-lg border px-3 text-sm text-slate-900 focus:outline-none focus:ring-2"
                        :class="fieldClass('category_id')"
                        :aria-invalid="Boolean(form.errors.category_id)"
                        :disabled="form.processing"
                    >
                        <option value="">Tanpa Kategori</option>
                        <option v-for="category in categories" :key="category.id" :value="category.id">{{ category.name }}</option>
                    </select>
                    <p v-if="form.errors.category_id" class="mt-1.5 text-xs font-medium text-red-700">{{ form.errors.category_id }}</p>
                </div>

                <div>
                    <label for="product-stock-mode" class="mb-1.5 block text-xs font-semibold text-slate-800">Cara Stok</label>
                    <select
                        id="product-stock-mode"
                        v-model="form.stock_mode"
                        class="min-h-11 w-full rounded-lg border px-3 text-sm text-slate-900 focus:outline-none focus:ring-2"
                        :class="fieldClass('stock_mode')"
                        :disabled="form.processing"
                        @change="onStockModeChange"
                    >
                        <option value="unit">Satuan / Kemasan (pcs, dus, bungkus)</option>
                        <option value="weight">Ditimbang (gram, kg, biji telur)</option>
                    </select>
                    <p class="mt-1.5 text-[11px] leading-4 text-slate-500">Untuk telur atau barang timbang, stok disimpan dalam gram.</p>
                </div>

                <div v-if="form.stock_mode === 'weight'">
                    <label for="product-weight-per-piece" class="mb-1.5 block text-xs font-semibold text-slate-800">Berat Rata-rata per Biji (gram)</label>
                    <input
                        id="product-weight-per-piece"
                        v-model="form.weight_per_piece"
                        type="number"
                        min="0"
                        step="0.1"
                        inputmode="decimal"
                        placeholder="Contoh: 60"
                        class="min-h-11 w-full rounded-lg border px-3 text-sm text-slate-900 tabular-nums placeholder:text-slate-400 focus:outline-none focus:ring-2"
                        :class="fieldClass('weight_per_piece')"
                        :disabled="form.processing"
                    />
                    <p class="mt-1.5 text-[11px] leading-4 text-slate-500">Dipakai saat pelanggan membeli per biji.</p>
                </div>

                <div>
                    <label for="product-unit" class="mb-1.5 block text-xs font-semibold text-slate-800">Satuan Dasar Stok <span class="text-red-600">*</span></label>
                    <input
                        id="product-unit"
                        v-model="form.unit"
                        type="text"
                        list="product-unit-options"
                        placeholder="pcs, kg, karung, dus..."
                        autocomplete="off"
                        class="min-h-11 w-full rounded-lg border px-3 text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-2"
                        :class="fieldClass('unit')"
                        :aria-invalid="Boolean(form.errors.unit)"
                        :aria-describedby="form.errors.unit ? 'product-unit-error' : undefined"
                        :disabled="form.processing"
                    />
                    <datalist id="product-unit-options">
                        <option v-for="unit in units" :key="unit" :value="unit"></option>
                    </datalist>
                    <p v-if="form.errors.unit" id="product-unit-error" class="mt-1.5 text-xs font-medium text-red-700">{{ form.errors.unit }}</p>
                </div>

                <div class="md:col-span-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 class="text-xs font-semibold text-slate-800">Satuan Jual Tambahan</h3>
                            <p class="mt-0.5 text-[11px] leading-4 text-slate-500">Contoh: dus isi 40 bungkus, kg isi 1000 gram, biji telur mengikuti berat rata-rata, ons isi 100 gram. Harga jual diatur per satuan.</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <button
                                v-if="form.stock_mode === 'weight'"
                                type="button"
                                class="inline-flex min-h-10 items-center gap-1 rounded-lg border border-line bg-white px-3 text-xs font-semibold text-primary hover:bg-primary-soft focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                                @click="applyWeightPresets"
                            >
                                <span class="material-symbols-outlined text-base" aria-hidden="true">scale</span>
                                Isi Preset Berat
                            </button>
                            <button
                                type="button"
                                class="inline-flex min-h-10 items-center gap-1 rounded-lg border border-line bg-white px-3 text-xs font-semibold text-primary hover:bg-primary-soft focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                                @click="addUnitRow"
                            >
                                <span class="material-symbols-outlined text-base" aria-hidden="true">add</span>
                                Tambah Satuan
                            </button>
                        </div>
                    </div>

                    <div v-if="extraUnits.length" class="mt-3 space-y-2">
                        <div class="hidden gap-2 px-1 text-[11px] font-semibold text-slate-500 sm:grid sm:grid-cols-[minmax(0,1.1fr)_minmax(0,0.7fr)_minmax(0,0.9fr)_minmax(0,0.9fr)_44px]">
                            <span>Nama Satuan</span>
                            <span>Isi ({{ form.unit || 'satuan dasar' }})</span>
                            <span>Harga Jual (Rp)</span>
                            <span>Harga Beli (Rp)</span>
                            <span></span>
                        </div>
                        <div
                            v-for="(unit, index) in extraUnits"
                            :key="index"
                            class="grid grid-cols-1 gap-2 rounded-lg border border-line bg-slate-50/70 p-2 sm:grid-cols-[minmax(0,1.1fr)_minmax(0,0.7fr)_minmax(0,0.9fr)_minmax(0,0.9fr)_44px] sm:items-center"
                        >
                            <input
                                v-model="unit.name"
                                type="text"
                                placeholder="dus / kg / biji / ons"
                                :aria-label="`Nama satuan tambahan ${index + 1}`"
                                class="min-h-10 rounded-lg border border-line bg-white px-2.5 text-xs text-slate-900 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                                :disabled="form.processing"
                            />
                            <input
                                v-model="unit.conversion_factor"
                                type="number"
                                min="0.0001"
                                step="any"
                                inputmode="decimal"
                                placeholder="Isi"
                                :aria-label="`Isi satuan tambahan ${index + 1}`"
                                class="min-h-10 rounded-lg border border-line bg-white px-2.5 text-xs text-slate-900 tabular-nums focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                                :disabled="form.processing"
                            />
                            <input
                                v-model="unit.sell_price"
                                type="number"
                                min="0"
                                step="1"
                                inputmode="numeric"
                                placeholder="Harga jual"
                                :aria-label="`Harga jual satuan tambahan ${index + 1}`"
                                class="min-h-10 rounded-lg border border-line bg-white px-2.5 text-xs text-slate-900 tabular-nums focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                                :disabled="form.processing"
                            />
                            <input
                                v-model="unit.buy_price"
                                type="number"
                                min="0"
                                step="1"
                                inputmode="numeric"
                                placeholder="Opsional"
                                :aria-label="`Harga beli satuan tambahan ${index + 1}`"
                                class="min-h-10 rounded-lg border border-line bg-white px-2.5 text-xs text-slate-900 tabular-nums focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                                :disabled="form.processing"
                            />
                            <button
                                type="button"
                                class="inline-flex min-h-10 min-w-10 items-center justify-center rounded-lg text-slate-500 hover:bg-white hover:text-red-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                                :aria-label="`Hapus satuan tambahan ${index + 1}`"
                                @click="removeUnitRow(index)"
                            >
                                <span class="material-symbols-outlined text-lg" aria-hidden="true">delete</span>
                            </button>
                        </div>
                    </div>
                    <p v-else class="mt-2 rounded-lg border border-dashed border-line bg-slate-50/60 px-3 py-3 text-[11px] leading-4 text-slate-500">
                        Belum ada satuan tambahan. Produk dijual dalam satuan dasar saja.
                    </p>
                    <p v-if="form.errors.units" class="mt-1.5 text-xs font-medium text-red-700">{{ form.errors.units }}</p>
                </div>

                <div>
                    <label for="product-buy-price" class="mb-1.5 block text-xs font-semibold text-slate-800">Harga Modal per {{ form.unit || 'Satuan' }} (Rp) <span class="text-red-600">*</span></label>
                    <div class="relative">
                        <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-slate-500">Rp</span>
                        <input
                            id="product-buy-price"
                            v-model="form.buy_price"
                            type="number"
                            min="0"
                            step="1"
                            inputmode="numeric"
                            placeholder="0"
                            class="min-h-11 w-full rounded-lg border py-2 pl-9 pr-3 text-sm text-slate-900 tabular-nums placeholder:text-slate-400 focus:outline-none focus:ring-2"
                            :class="fieldClass('buy_price')"
                            :aria-invalid="Boolean(form.errors.buy_price)"
                            :aria-describedby="form.errors.buy_price ? 'product-buy-price-error' : undefined"
                            :disabled="form.processing"
                        />
                    </div>
                    <p v-if="form.errors.buy_price" id="product-buy-price-error" class="mt-1.5 text-xs font-medium text-red-700">{{ form.errors.buy_price }}</p>
                </div>

                <div>
                    <label for="product-sell-price" class="mb-1.5 block text-xs font-semibold text-slate-800">Harga Jual (Rp) <span class="text-red-600">*</span></label>
                    <div class="relative">
                        <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-slate-500">Rp</span>
                        <input
                            id="product-sell-price"
                            v-model="form.sell_price"
                            type="number"
                            min="0"
                            step="1"
                            inputmode="numeric"
                            placeholder="0"
                            class="min-h-11 w-full rounded-lg border py-2 pl-9 pr-3 text-sm text-slate-900 tabular-nums placeholder:text-slate-400 focus:outline-none focus:ring-2"
                            :class="fieldClass('sell_price')"
                            :aria-invalid="Boolean(form.errors.sell_price)"
                            :aria-describedby="form.errors.sell_price ? 'product-sell-price-error' : undefined"
                            :disabled="form.processing"
                        />
                    </div>
                    <p v-if="form.errors.sell_price" id="product-sell-price-error" class="mt-1.5 text-xs font-medium text-red-700">{{ form.errors.sell_price }}</p>
                </div>

                <div class="md:col-span-2" aria-live="polite">
                    <div v-if="margin !== null" class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-primary-soft px-4 py-3 text-xs">
                        <span class="text-slate-700">Perkiraan margin per unit</span>
                        <span class="font-semibold text-primary">
                            {{ formatRupiah(Math.max(Number(form.sell_price || 0) - Number(form.buy_price || 0), 0)) }} ({{ String(margin).replace('.', ',') }}%)
                        </span>
                    </div>
                    <p v-else class="rounded-lg bg-slate-50 px-4 py-3 text-xs text-slate-500">Isi harga modal dan harga jual untuk melihat perkiraan margin.</p>
                </div>

                <div>
                    <label for="product-stock" class="mb-1.5 block text-xs font-semibold text-slate-800">Stok Awal <span class="text-red-600">*</span></label>
                    <input
                        id="product-stock"
                        v-model="form.stock"
                        type="number"
                        min="0"
                        step="1"
                        inputmode="numeric"
                        placeholder="0"
                        class="min-h-11 w-full rounded-lg border px-3 text-sm text-slate-900 tabular-nums focus:outline-none focus:ring-2"
                        :class="[fieldClass('stock'), isEdit ? 'cursor-not-allowed bg-slate-100 text-slate-500' : '']"
                        :aria-invalid="Boolean(form.errors.stock)"
                        :aria-describedby="form.errors.stock ? 'product-stock-error' : 'product-stock-hint'"
                        :disabled="form.processing || isEdit"
                    />
                    <p v-if="form.errors.stock" id="product-stock-error" class="mt-1.5 text-xs font-medium text-red-700">{{ form.errors.stock }}</p>
                    <p v-else-if="isEdit" id="product-stock-hint" class="mt-1.5 text-[11px] leading-4 text-slate-500">Stok saat ini {{ product.stock }} {{ product.unit }}. Gunakan menu Stok &amp; Inventaris untuk mengubah stok.</p>
                </div>

                <div>
                    <label for="product-minimum-stock" class="mb-1.5 block text-xs font-semibold text-slate-800">Minimum Stok <span class="text-red-600">*</span></label>
                    <input
                        id="product-minimum-stock"
                        v-model="form.minimum_stock"
                        type="number"
                        min="0"
                        step="1"
                        inputmode="numeric"
                        placeholder="0"
                        class="min-h-11 w-full rounded-lg border px-3 text-sm text-slate-900 tabular-nums focus:outline-none focus:ring-2"
                        :class="fieldClass('minimum_stock')"
                        :aria-invalid="Boolean(form.errors.minimum_stock)"
                        :aria-describedby="form.errors.minimum_stock ? 'product-minimum-stock-error' : 'minimum-stock-hint'"
                        :disabled="form.processing"
                    />
                    <p v-if="form.errors.minimum_stock" id="product-minimum-stock-error" class="mt-1.5 text-xs font-medium text-red-700">{{ form.errors.minimum_stock }}</p>
                    <p v-else id="minimum-stock-hint" class="mt-1.5 text-[11px] leading-4 text-slate-500">Sistem memberi peringatan jika stok mencapai batas ini.</p>
                </div>

                <div class="md:col-span-2">
                    <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-line bg-slate-50/60 p-4">
                        <input
                            v-model="form.is_active"
                            type="checkbox"
                            class="mt-0.5 h-5 w-5 rounded border-slate-300 text-primary focus:ring-2 focus:ring-primary/40"
                            :disabled="form.processing"
                        />
                        <span>
                            <span class="block text-sm font-semibold text-slate-800">Aktifkan produk</span>
                            <span class="mt-0.5 block text-xs leading-5 text-slate-500">Produk aktif dapat dijual di Kasir dan dihitung dalam pemantauan stok.</span>
                        </span>
                    </label>
                </div>
            </div>

            <div class="mt-6 flex flex-wrap items-center justify-end gap-2 border-t border-slate-100 pt-5">
                <Link
                    href="/products"
                    class="inline-flex min-h-11 items-center justify-center rounded-lg border border-line bg-white px-5 text-sm font-semibold text-slate-700 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                >Batal</Link>
                <button
                    type="submit"
                    class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-primary px-6 text-sm font-semibold text-white hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
                    :disabled="form.processing"
                >
                    <span v-if="form.processing" class="material-symbols-outlined animate-spin text-lg" aria-hidden="true">progress_activity</span>
                    <span v-else class="material-symbols-outlined text-lg" aria-hidden="true">save</span>
                    {{ form.processing ? 'Menyimpan...' : 'Simpan Produk' }}
                </button>
            </div>
        </form>
    </AppLayout>
</template>
