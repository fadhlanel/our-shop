<script setup>
import { computed, ref } from 'vue';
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
    buy_price: props.product?.buy_price ?? '',
    sell_price: props.product?.sell_price ?? '',
    stock: props.product?.stock ?? 0,
    minimum_stock: props.product?.minimum_stock ?? 5,
    is_active: props.product?.is_active ?? true,
});

const submitted = ref(false);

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
                    <label for="product-unit" class="mb-1.5 block text-xs font-semibold text-slate-800">Satuan <span class="text-red-600">*</span></label>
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

                <div>
                    <label for="product-buy-price" class="mb-1.5 block text-xs font-semibold text-slate-800">Harga Modal (Rp) <span class="text-red-600">*</span></label>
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
