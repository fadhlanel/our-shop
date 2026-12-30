<script setup>
import { computed, nextTick, onBeforeUnmount, ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AppLayout from '../../layouts/AppLayout.vue';
import ModalDialog from '../../components/ModalDialog.vue';
import StatusBadge from '../../components/StatusBadge.vue';
import { usePageLoading } from '../../composables/usePageLoading.js';
import { formatDate, formatQty, formatRupiah, todayInput } from '../../lib/format.js';

const props = defineProps({
    suppliers: { type: Array, default: () => [] },
    products: { type: Array, default: () => [] },
    purchases: { type: Array, default: () => [] },
    nextPurchaseNumber: { type: String, default: '' },
});

const loading = usePageLoading();
const purchaseModalOpen = ref(false);

const purchaseForm = useForm({
    supplier_id: '',
    supplier_name: '',
    purchased_at: todayInput(),
    source: 'supplier',
    note: '',
    discount: '',
    extra_cost: '',
    extra_cost_in_stock: false,
    receipt_path: null,
    items: [],
});

let rowSeq = 0;
function newRow(initial = {}) {
    rowSeq += 1;
    return {
        uid: rowSeq,
        product_id: '',
        unit_id: '',
        quantity: 1,
        buy_price: '',
        rack_count: '',
        piece_count: '',
        ...initial,
    };
}

const rows = ref([newRow()]);

function productFor(row) {
    return props.products.find((product) => String(product.id) === String(row.product_id)) ?? null;
}

function unitsForProduct(product) {
    if (!product) return [];
    if (product.units?.length) return product.units;
    return [{
        id: null,
        name: product.unit,
        conversion_factor: 1,
        buy_price: product.buy_price,
        is_base: true,
    }];
}

function unitsFor(row) {
    return unitsForProduct(productFor(row));
}

function defaultBuyPrice(product, unit) {
    if (!product) return '';
    if (unit?.buy_price !== null && unit?.buy_price !== undefined && Number(unit.buy_price) > 0) {
        return Number(unit.buy_price);
    }
    const conversion = Number(unit?.conversion_factor) || 1;
    return Math.round((Number(product.buy_price) || 0) * conversion * 100) / 100;
}

function onProductChange(row) {
    const product = productFor(row);
    if (!product) {
        row.unit_id = '';
        row.buy_price = '';
        return;
    }
    const base = product.units?.find((unit) => unit.is_base) ?? product.units?.[0] ?? null;
    row.unit_id = base?.id ? String(base.id) : '';
    row.buy_price = defaultBuyPrice(product, base);
    if (!row.quantity || Number(row.quantity) <= 0) row.quantity = 1;
    row.rack_count = '';
    row.piece_count = '';
    purchaseForm.clearErrors();
}

function onUnitChange(row) {
    const product = productFor(row);
    const unit = unitsFor(row).find((item) => String(item.id ?? '') === String(row.unit_id ?? ''));
    if (!product || !unit) return;
    row.buy_price = defaultBuyPrice(product, unit);
}

function isWeightRow(row) {
    return productFor(row)?.stock_mode === 'weight';
}

function rowConversion(row) {
    const unit = unitsFor(row).find((item) => String(item.id ?? '') === String(row.unit_id ?? ''));
    return Number(unit?.conversion_factor) || 1;
}

function rowBaseQuantity(row) {
    return Math.round((Number(row.quantity) || 0) * rowConversion(row));
}

function rowAvgPieceWeight(row) {
    const pieces = Number(row.piece_count) || 0;
    const base = rowBaseQuantity(row);
    if (pieces <= 0 || base <= 0) return null;
    return Math.round((base / pieces) * 100) / 100;
}

function rowSubtotal(row) {
    return (Number(row.buy_price) || 0) * (Number(row.quantity) || 0);
}

function addRow() {
    rows.value.push(newRow());
}

function removeRow(index) {
    if (rows.value.length === 1) {
        rows.value.splice(0, 1, newRow());
        return;
    }
    rows.value.splice(index, 1);
}

const subtotalPreview = computed(() => rows.value.reduce((sum, row) => sum + rowSubtotal(row), 0));
const discountPreview = computed(() => {
    const value = Number(purchaseForm.discount) || 0;
    return Math.min(Math.max(value, 0), subtotalPreview.value);
});
const extraCostPreview = computed(() => Math.max(Number(purchaseForm.extra_cost) || 0, 0));
const totalPreview = computed(() => Math.max(subtotalPreview.value - discountPreview.value + extraCostPreview.value, 0));

const formError = computed(() => {
    const errors = Object.values(purchaseForm.errors ?? {}).filter(Boolean);
    return errors[0] ?? '';
});

function openPurchaseModal() {
    purchaseForm.purchased_at = todayInput();
    purchaseModalOpen.value = true;
}

function resetPurchase() {
    purchaseModalOpen.value = false;
    rows.value = [newRow()];
    purchaseForm.reset();
    purchaseForm.clearErrors();
}

function closePurchaseModal() {
    if (!purchaseForm.processing) resetPurchase();
}

function submitPurchase() {
    const filledRows = rows.value.filter((row) => row.product_id);
    if (!filledRows.length) {
        purchaseForm.setError('items', 'Tambahkan minimal satu barang pembelian.');
        return;
    }
    const invalid = filledRows.find((row) => !(Number(row.quantity) > 0));
    if (invalid) {
        purchaseForm.setError('items', 'Jumlah setiap barang harus lebih dari 0.');
        return;
    }

    purchaseForm
        .transform((data) => ({
            supplier_id: data.supplier_id === '' ? null : Number(data.supplier_id),
            supplier_name: data.supplier_id === '' && data.supplier_name.trim() !== '' ? data.supplier_name.trim() : null,
            purchased_at: data.purchased_at || todayInput(),
            source: data.source || 'manual',
            note: data.note?.trim() ? data.note.trim() : null,
            discount: Number(data.discount) || 0,
            extra_cost: Number(data.extra_cost) || 0,
            extra_cost_in_stock: Boolean(data.extra_cost_in_stock),
            receipt_path: data.receipt_path || null,
            items: filledRows.map((row) => {
                const unit = unitsFor(row).find((item) => String(item.id ?? '') === String(row.unit_id ?? ''));
                return {
                    product_id: Number(row.product_id),
                    product_unit_id: unit?.id ? Number(unit.id) : null,
                    quantity: Number(row.quantity),
                    buy_price: row.buy_price === '' || row.buy_price === null ? null : Number(row.buy_price),
                    rack_count: row.rack_count === '' || row.rack_count === null ? null : Number(row.rack_count),
                    piece_count: row.piece_count === '' || row.piece_count === null ? null : Number(row.piece_count),
                };
            }),
        }))
        .post('/purchases', {
            preserveScroll: true,
            onSuccess: resetPurchase,
        });
}

/* Receipt scan flow */
const scanModalOpen = ref(false);
const scanFile = ref(null);
const scanLoading = ref(false);
const scanError = ref('');
const scanText = ref('');
const scanReceiptPath = ref('');
const scanItems = ref([]);
const scanHasRun = ref(false);
let scanSeq = 0;

const cameraInput = ref(null);
const galleryInput = ref(null);
const cameraVideo = ref(null);
const cameraOpen = ref(false);
const cameraReady = ref(false);
let cameraSession = 0;

function stopCamera() {
    cameraSession++;
    cameraVideo.value?.srcObject?.getTracks().forEach(track => track.stop());
    cameraOpen.value = false;
    cameraReady.value = false;
}

onBeforeUnmount(stopCamera);

async function openCamera() {
    scanError.value = '';
    if (!navigator.mediaDevices?.getUserMedia) {
        cameraInput.value.click();
        return;
    }
    const session = ++cameraSession;
    cameraOpen.value = true;
    try {
        await nextTick();
        if (session !== cameraSession) return;
        const stream = await navigator.mediaDevices.getUserMedia({
            video: { facingMode: { ideal: 'environment' }, width: { ideal: 1920 }, height: { ideal: 1080 } },
        });
        if (session !== cameraSession) {
            stream.getTracks().forEach(track => track.stop());
            return;
        }
        cameraVideo.value.srcObject = stream;
        await cameraVideo.value.play();
        if (session === cameraSession) cameraReady.value = true;
    } catch {
        if (session !== cameraSession) return;
        stopCamera();
        scanError.value = 'Kamera tidak bisa dibuka. Periksa izin kamera atau pilih foto dari galeri.';
    }
}

function takePhoto() {
    const video = cameraVideo.value;
    if (!cameraReady.value || !video?.videoWidth) return;
    const session = cameraSession;
    cameraReady.value = false;
    const canvas = document.createElement('canvas');
    canvas.width = video.videoWidth;
    canvas.height = video.videoHeight;
    canvas.getContext('2d').drawImage(video, 0, 0);
    canvas.toBlob(blob => {
        if (session !== cameraSession) return;
        stopCamera();
        if (blob) selectReceipt(new File([blob], 'struk.jpg', { type: 'image/jpeg' }));
        else scanError.value = 'Foto gagal disimpan. Silakan ambil foto lagi.';
    }, 'image/jpeg', 0.92);
}

function openScanModal() {
    scanFile.value = null;
    scanLoading.value = false;
    scanError.value = '';
    scanText.value = '';
    scanReceiptPath.value = '';
    scanItems.value = [];
    scanHasRun.value = false;
    scanModalOpen.value = true;
}

function closeScanModal() {
    if (scanLoading.value) return;
    stopCamera();
    scanModalOpen.value = false;
}

function onScanFileChange(event) {
    const file = event.target.files?.[0];
    event.target.value = '';
    if (file) selectReceipt(file);
}

function selectReceipt(file) {
    scanFile.value = file;
    scanText.value = '';
    scanReceiptPath.value = '';
    scanItems.value = [];
    scanHasRun.value = false;
    scanError.value = '';
}

async function submitScan() {
    if (!scanFile.value) {
        scanError.value = 'Pilih foto struk terlebih dahulu.';
        return;
    }
    scanLoading.value = true;
    scanError.value = '';
    try {
        const payload = new FormData();
        payload.append('receipt', scanFile.value);
        const token = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
        if (token) payload.append('_token', token);

        const response = await fetch('/purchases/scan', {
            method: 'POST',
            body: payload,
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'same-origin',
        });
        const data = await response.json().catch(() => ({}));
        if (!response.ok) {
            const firstError = data.errors ? Object.values(data.errors)[0]?.[0] : null;
            scanError.value = firstError || data.message || 'Foto struk gagal diproses. Coba lagi.';
            return;
        }
        scanHasRun.value = true;
        scanReceiptPath.value = data.receipt_path ?? '';
        scanText.value = data.text ?? '';
        const mapped = (data.items ?? []).map((item) => {
            const product = props.products.find((entry) => String(entry.id) === String(item.product_id)) ?? null;
            const base = product ? (product.units?.find((unit) => unit.is_base) ?? product.units?.[0] ?? null) : null;
            const wantedUnit = normalizeUnitName(item.unit ?? '');
            const matchedUnit = product?.units?.find((unit) => normalizeUnitName(unit.name) === wantedUnit) ?? null;
            const chosenUnit = matchedUnit ?? base;
            scanSeq += 1;
            return {
                uid: scanSeq,
                include: true,
                raw_name: item.name ?? '',
                raw: item.raw ?? '',
                product_id: product ? String(product.id) : '',
                unit_id: chosenUnit?.id ? String(chosenUnit.id) : '',
                quantity: Number(item.quantity) || 1,
                buy_price: Number(item.unit_price) || 0,
                matched_name: item.product_name ?? null,
            };
        });
        scanItems.value = mapped;
        if (!mapped.length) {
            scanError.value = data.message || 'Teks struk tidak terbaca. Coba foto lebih terang dan lurus, atau input manual.';
        }
    } catch {
        scanError.value = 'Tidak dapat terhubung ke server. Periksa koneksi lalu coba lagi.';
    } finally {
        scanLoading.value = false;
    }
}

function normalizeUnitName(value) {
    const name = String(value || '').trim().toLowerCase();
    const aliases = { gr: 'gram', g: 'gram', l: 'liter', pcs: 'pcs', biji: 'biji', butir: 'biji' };
    return aliases[name] ?? name;
}

function scanProductFor(item) {
    return props.products.find((product) => String(product.id) === String(item.product_id)) ?? null;
}

function scanUnitsFor(item) {
    return unitsForProduct(scanProductFor(item));
}

function onScanProductChange(item) {
    const product = scanProductFor(item);
    const base = product ? (product.units?.find((unit) => unit.is_base) ?? product.units?.[0] ?? null) : null;
    item.unit_id = base?.id ? String(base.id) : '';
}

function scanSubtotal(item) {
    return (Number(item.buy_price) || 0) * (Number(item.quantity) || 0);
}

function scanTotalPreview() {
    return scanItems.value
        .filter((item) => item.include && item.product_id)
        .reduce((sum, item) => sum + scanSubtotal(item), 0);
}

function applyScanResults() {
    const chosen = scanItems.value.filter((item) => item.include);
    if (!chosen.length) {
        scanError.value = 'Pilih minimal satu barang dari struk.';
        return;
    }
    const missing = chosen.find((item) => !item.product_id);
    if (missing) {
        scanError.value = `Pilih produk untuk "${missing.raw_name || 'barang tanpa nama'}" terlebih dahulu.`;
        return;
    }
    rows.value = chosen.map((item) => newRow({
        product_id: String(item.product_id),
        unit_id: item.unit_id,
        quantity: Number(item.quantity) || 1,
        buy_price: Number(item.buy_price) || 0,
    }));
    purchaseForm.receipt_path = scanReceiptPath.value || null;
    purchaseForm.source = 'receipt';
    purchaseForm.clearErrors();
    scanModalOpen.value = false;
    nextTick(openPurchaseModal);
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
    <Head title="Pembelian & Sumber Belanja" />
    <AppLayout title="Manajemen Pembelian & Sumber Belanja">
        <template #actions>
            <button
                type="button"
                class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg bg-primary-soft px-4 text-[13px] font-semibold text-primary transition-colors hover:bg-blue-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                @click="openSupplierModal"
            >
                <span class="material-symbols-outlined text-base" aria-hidden="true">add</span>
                Tambah Sumber Belanja
            </button>
            <button
                type="button"
                class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg border border-line bg-white px-4 text-[13px] font-semibold text-slate-700 transition-colors hover:bg-slate-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                @click="openScanModal"
            >
                <span class="material-symbols-outlined text-base" aria-hidden="true">photo_camera</span>
                Scan Struk
            </button>
            <button
                type="button"
                class="inline-flex min-h-11 w-full items-center justify-center gap-1.5 rounded-lg bg-primary px-4 text-[13px] font-semibold text-white transition-colors hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 sm:w-auto"
                @click="openPurchaseModal"
            >
                <span class="material-symbols-outlined text-base" aria-hidden="true">add</span>
                Catat Pembelian
            </button>
        </template>

        <ModalDialog :open="purchaseModalOpen" title="Catat Pembelian" max-width="max-w-5xl" @close="closePurchaseModal">
            <form v-if="purchaseModalOpen" class="space-y-5" novalidate @submit.prevent="submitPurchase">
                <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                    <p class="text-slate-600">Stok dan HPP rata-rata diperbarui setelah pembelian dikonfirmasi.</p>
                    <p class="font-mono font-semibold text-primary" aria-label="Nomor PO berikutnya">{{ nextPurchaseNumber }}</p>
                </div>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
                    <div>
                        <label for="purchase-supplier" class="mb-1.5 block text-[11px] font-semibold text-slate-800">Sumber belanja <span class="font-normal text-slate-500">(opsional)</span></label>
                        <select
                            id="purchase-supplier"
                            autofocus
                            v-model="purchaseForm.supplier_id"
                            class="min-h-11 w-full rounded-lg border border-line bg-slate-50 px-3 text-[13px] text-slate-900 focus:bg-white focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                            :disabled="purchaseForm.processing"
                            @change="purchaseForm.clearErrors()"
                        >
                            <option value="">Tanpa nama (beli langsung)</option>
                            <option v-for="supplier in suppliers" :key="supplier.id" :value="String(supplier.id)">{{ supplier.name }}</option>
                        </select>
                    </div>

                    <div>
                        <label for="purchase-date" class="mb-1.5 block text-[11px] font-semibold text-slate-800">Tanggal Pembelian</label>
                        <input
                            id="purchase-date"
                            v-model="purchaseForm.purchased_at"
                            type="date"
                            class="min-h-11 w-full rounded-lg border border-line bg-slate-50 px-3 text-sm text-slate-900 focus:bg-white focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                            :disabled="purchaseForm.processing"
                        />
                    </div>

                    <div>
                        <label for="purchase-source" class="mb-1.5 block text-[11px] font-semibold text-slate-800">Sumber Pembelian</label>
                        <select
                            id="purchase-source"
                            v-model="purchaseForm.source"
                            class="min-h-11 w-full rounded-lg border border-line bg-slate-50 px-3 text-[13px] text-slate-900 focus:bg-white focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                            :disabled="purchaseForm.processing"
                        >
                            <option value="supplier">Sales / langganan</option>
                            <option value="market">Pasar / warung</option>
                            <option value="receipt">Scan struk</option>
                            <option value="manual">Input manual</option>
                        </select>
                    </div>

                    <div>
                        <label for="purchase-note" class="mb-1.5 block text-[11px] font-semibold text-slate-800">Catatan <span class="font-normal text-slate-500">(opsional)</span></label>
                        <input
                            id="purchase-note"
                            v-model="purchaseForm.note"
                            type="text"
                            placeholder="Contoh: belanja pasar pagi"
                            maxlength="500"
                            class="min-h-11 w-full rounded-lg border border-line bg-slate-50 px-3 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                            :disabled="purchaseForm.processing"
                        />
                    </div>
                </div>

                <div v-if="purchaseForm.receipt_path" class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-sky-200 bg-sky-50 px-3.5 py-2.5">
                    <p class="inline-flex items-center gap-2 text-xs font-medium text-sky-900">
                        <span class="material-symbols-outlined text-base" aria-hidden="true">receipt_long</span>
                        Foto struk terhubung dan akan disimpan bersama pembelian ini.
                    </p>
                    <button
                        type="button"
                        class="quick-action quick-action-danger"
                        @click="purchaseForm.receipt_path = null"
                    >Lepas struk</button>
                </div>

                <div>
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 class="text-xs font-semibold text-slate-800">Barang yang Dibeli</h3>
                            <p class="mt-0.5 text-[11px] leading-4 text-slate-500">Pilih satuan beli (dus, kg, ons, biji) dan harga beli per satuan. Harga pokok dihitung per satuan dasar.</p>
                        </div>
                        <button
                            type="button"
                            class="inline-flex min-h-10 items-center gap-1 rounded-lg border border-line bg-white px-3 text-xs font-semibold text-primary hover:bg-primary-soft focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                            :disabled="purchaseForm.processing"
                            @click="addRow"
                        >
                            <span class="material-symbols-outlined text-base" aria-hidden="true">add</span>
                            Tambah Barang
                        </button>
                    </div>

                    <div class="mt-3 space-y-3">
                        <div
                            v-for="(row, index) in rows"
                            :key="row.uid"
                            class="rounded-xl border border-line bg-slate-50/70 p-3.5"
                        >
                            <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-[11px] font-semibold text-slate-600">Barang #{{ index + 1 }}</span>
                                    <span v-if="isWeightRow(row)" class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-semibold text-amber-800">Ditimbang</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="text-xs font-semibold text-slate-900 tabular-nums">{{ formatRupiah(rowSubtotal(row)) }}</span>
                                    <button
                                        type="button"
                                        class="inline-flex min-h-9 min-w-9 items-center justify-center rounded-lg text-slate-500 hover:bg-white hover:text-red-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                                        :aria-label="`Hapus barang ${index + 1}`"
                                        :disabled="purchaseForm.processing"
                                        @click="removeRow(index)"
                                    >
                                        <span class="material-symbols-outlined text-lg" aria-hidden="true">delete</span>
                                    </button>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 gap-3 md:grid-cols-12 md:items-end">
                                <div class="md:col-span-4">
                                    <label :for="`purchase-product-${row.uid}`" class="mb-1 block text-[11px] font-semibold text-slate-700">Produk</label>
                                    <select
                                        :id="`purchase-product-${row.uid}`"
                                        v-model="row.product_id"
                                        class="min-h-11 w-full rounded-lg border border-line bg-white px-2.5 text-[13px] text-slate-900 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                                        :disabled="purchaseForm.processing"
                                        @change="onProductChange(row)"
                                    >
                                        <option value="">Pilih produk...</option>
                                        <option v-for="product in products" :key="product.id" :value="String(product.id)">
                                            {{ product.name }} ({{ product.unit }})
                                        </option>
                                    </select>
                                </div>

                                <div class="md:col-span-2">
                                    <label :for="`purchase-unit-${row.uid}`" class="mb-1 block text-[11px] font-semibold text-slate-700">Satuan Beli</label>
                                    <select
                                        :id="`purchase-unit-${row.uid}`"
                                        v-model="row.unit_id"
                                        class="min-h-11 w-full rounded-lg border border-line bg-white px-2.5 text-[13px] text-slate-900 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20 disabled:bg-slate-100"
                                        :disabled="purchaseForm.processing || !row.product_id"
                                        @change="onUnitChange(row)"
                                    >
                                        <option v-for="unit in unitsFor(row)" :key="unit.id ?? unit.name" :value="unit.id ? String(unit.id) : ''">
                                            {{ unit.name }}
                                        </option>
                                    </select>
                                </div>

                                <div class="md:col-span-2">
                                    <label :for="`purchase-qty-${row.uid}`" class="mb-1 block text-[11px] font-semibold text-slate-700">Jumlah</label>
                                    <input
                                        :id="`purchase-qty-${row.uid}`"
                                        v-model="row.quantity"
                                        type="number"
                                        min="0.001"
                                        :step="isWeightRow(row) ? 'any' : '1'"
                                        :inputmode="isWeightRow(row) ? 'decimal' : 'numeric'"
                                        class="min-h-11 w-full rounded-lg border border-line bg-white px-2.5 text-sm font-semibold text-slate-900 tabular-nums focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                                        :disabled="purchaseForm.processing"
                                    />
                                </div>

                                <div class="md:col-span-4">
                                    <label :for="`purchase-price-${row.uid}`" class="mb-1 block text-[11px] font-semibold text-slate-700">
                                        Harga Beli per {{ unitsFor(row).find((unit) => String(unit.id ?? '') === String(row.unit_id ?? ''))?.name || 'satuan' }} (Rp)
                                    </label>
                                    <input
                                        :id="`purchase-price-${row.uid}`"
                                        v-model="row.buy_price"
                                        type="number"
                                        min="0"
                                        step="any"
                                        inputmode="decimal"
                                        placeholder="0"
                                        class="min-h-11 w-full rounded-lg border border-line bg-white px-2.5 text-sm font-semibold text-slate-900 tabular-nums focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                                        :disabled="purchaseForm.processing"
                                    />
                                </div>
                            </div>

                            <div v-if="isWeightRow(row)" class="mt-3 grid grid-cols-1 gap-3 rounded-lg border border-amber-200 bg-amber-50/60 p-3 sm:grid-cols-3 sm:items-end">
                                <div>
                                    <label :for="`purchase-rack-${row.uid}`" class="mb-1 block text-[11px] font-semibold text-amber-900">Jumlah Rak <span class="font-normal">(opsional)</span></label>
                                    <input
                                        :id="`purchase-rack-${row.uid}`"
                                        v-model="row.rack_count"
                                        type="number"
                                        min="0"
                                        step="1"
                                        inputmode="numeric"
                                        placeholder="0"
                                        class="min-h-10 w-full rounded-lg border border-amber-200 bg-white px-2.5 text-sm text-slate-900 tabular-nums focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                                        :disabled="purchaseForm.processing"
                                    />
                                </div>
                                <div>
                                    <label :for="`purchase-piece-${row.uid}`" class="mb-1 block text-[11px] font-semibold text-amber-900">Jumlah Biji <span class="font-normal">(opsional)</span></label>
                                    <input
                                        :id="`purchase-piece-${row.uid}`"
                                        v-model="row.piece_count"
                                        type="number"
                                        min="1"
                                        step="1"
                                        inputmode="numeric"
                                        placeholder="Contoh: 30"
                                        class="min-h-10 w-full rounded-lg border border-amber-200 bg-white px-2.5 text-sm text-slate-900 tabular-nums focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                                        :disabled="purchaseForm.processing"
                                    />
                                </div>
                                <div class="text-[11px] leading-4 text-amber-900 sm:pb-2" aria-live="polite">
                                    <p class="font-semibold">Stok masuk: {{ formatQty(rowBaseQuantity(row)) }} {{ productFor(row)?.unit || 'gram' }}</p>
                                    <p v-if="rowAvgPieceWeight(row) !== null">Rata-rata per biji: {{ formatQty(rowAvgPieceWeight(row)) }} gram</p>
                                    <p v-else>Isi jumlah biji untuk menghitung berat rata-rata per biji.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div>
                        <label for="purchase-discount" class="mb-1.5 block text-[11px] font-semibold text-slate-800">Diskon Nota (Rp)</label>
                        <input
                            id="purchase-discount"
                            v-model="purchaseForm.discount"
                            type="number"
                            min="0"
                            step="1"
                            inputmode="numeric"
                            placeholder="0"
                            class="min-h-11 w-full rounded-lg border border-line bg-slate-50 px-3 text-sm text-slate-900 tabular-nums placeholder:text-slate-400 focus:bg-white focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                            :disabled="purchaseForm.processing"
                        />
                    </div>
                    <div>
                        <label for="purchase-extra-cost" class="mb-1.5 block text-[11px] font-semibold text-slate-800">Ongkos Pasar / Transportasi (Rp)</label>
                        <input
                            id="purchase-extra-cost"
                            v-model="purchaseForm.extra_cost"
                            type="number"
                            min="0"
                            step="1"
                            inputmode="numeric"
                            placeholder="0"
                            class="min-h-11 w-full rounded-lg border border-line bg-slate-50 px-3 text-sm text-slate-900 tabular-nums placeholder:text-slate-400 focus:bg-white focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                            :disabled="purchaseForm.processing"
                        />
                    </div>
                    <div class="flex flex-col justify-end">
                        <label class="flex min-h-11 cursor-pointer items-start gap-2.5 rounded-lg border border-line bg-slate-50 px-3 py-2.5">
                            <input
                                v-model="purchaseForm.extra_cost_in_stock"
                                type="checkbox"
                                class="mt-0.5 h-4 w-4 rounded border-slate-300 text-primary focus:ring-2 focus:ring-primary/30"
                                :disabled="purchaseForm.processing"
                            />
                            <span class="text-[11px] leading-4 text-slate-700">
                                <span class="block font-semibold text-slate-900">Ongkos masuk ke HPP stok</span>
                                Jika tidak dicentang, ongkos dicatat sebagai pengeluaran operasional.
                            </span>
                        </label>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-4 border-t border-slate-100 pt-4">
                    <dl class="flex flex-wrap items-center gap-x-6 gap-y-2 text-xs tabular-nums">
                        <div>
                            <dt class="text-slate-500">Subtotal</dt>
                            <dd class="mt-0.5 font-semibold text-slate-800">{{ formatRupiah(subtotalPreview) }}</dd>
                        </div>
                        <div>
                            <dt class="text-slate-500">Diskon</dt>
                            <dd class="mt-0.5 font-semibold text-slate-800">− {{ formatRupiah(discountPreview) }}</dd>
                        </div>
                        <div>
                            <dt class="text-slate-500">Total Bayar</dt>
                            <dd class="mt-0.5 text-base font-bold text-primary">{{ formatRupiah(totalPreview) }}</dd>
                        </div>
                    </dl>
                    <div class="ml-auto flex flex-wrap justify-end gap-2">
                        <button
                            type="button"
                            class="min-h-11 rounded-lg border border-line bg-white px-4 text-xs font-semibold text-slate-700 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                            :disabled="purchaseForm.processing"
                            @click="closePurchaseModal"
                        >Batal</button>
                        <button
                            type="submit"
                            class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg bg-primary px-4 py-3 text-xs font-semibold leading-4 text-white transition-colors hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
                            :disabled="purchaseForm.processing"
                        >
                            <span v-if="purchaseForm.processing" class="material-symbols-outlined animate-spin text-base" aria-hidden="true">progress_activity</span>
                            <span v-else class="material-symbols-outlined text-base" aria-hidden="true">inventory</span>
                            <span>{{ purchaseForm.processing ? 'Menyimpan...' : 'Konfirmasi & Tambah Stok' }}</span>
                        </button>
                    </div>
                </div>

                <p v-if="formError" role="alert" class="rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs font-medium leading-5 text-red-700">{{ formError }}</p>
            </form>
        </ModalDialog>

        <div class="grid grid-cols-1 gap-4 xl:grid-cols-[minmax(0,1fr)_minmax(640px,1.65fr)]">
            <!-- Suppliers -->
            <section class="rounded-xl border border-line bg-white p-5 shadow-card" aria-labelledby="supplier-list-heading">
                <div class="flex items-center justify-between gap-2">
                    <h2 id="supplier-list-heading" class="text-[16px] font-semibold text-slate-900">Daftar Sumber Belanja</h2>
                    <StatusBadge tone="slate">{{ suppliers.length }} sumber</StatusBadge>
                </div>

                <div v-if="!suppliers.length" class="mt-4 flex flex-col items-center justify-center rounded-xl border border-dashed border-line bg-slate-50/60 px-4 py-10 text-center">
                    <span class="material-symbols-outlined text-3xl text-slate-400" aria-hidden="true">local_shipping</span>
                    <p class="mt-2 text-sm font-semibold text-slate-800">Belum ada sumber belanja.</p>
                    <p class="mt-1 text-xs text-slate-500">Nama sumber belanja bersifat opsional. Belanja langsung ke pasar tetap bisa dicatat.</p>
                    <button
                        type="button"
                        class="mt-4 inline-flex min-h-11 items-center justify-center gap-1 rounded-lg bg-primary-soft px-4 text-xs font-semibold text-primary hover:bg-blue-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                        @click="openSupplierModal"
                    >
                        <span class="material-symbols-outlined text-base" aria-hidden="true">add</span>
                        Tambah Sumber Belanja
                    </button>
                </div>

                <ul v-else class="mt-3.5 space-y-3">
                    <li v-for="supplier in suppliers" :key="supplier.id" class="flex items-start justify-between gap-3 rounded-xl bg-slate-50 px-4 py-3.5">
                        <div class="min-w-0">
                            <p class="text-[13px] font-semibold leading-5 text-slate-900">{{ supplier.name }}</p>
                            <p class="mt-1 text-[11px] leading-4 text-slate-600">
                                {{ supplier.address || 'Alamat belum diisi' }}
                                <span class="mx-1 text-slate-400" aria-hidden="true">•</span>
                                <span class="inline-block">{{ supplier.phone || 'Kontak belum diisi' }}</span>
                            </p>
                        </div>
                        <StatusBadge tone="blue">Aktif</StatusBadge>
                    </li>
                </ul>
            </section>

            <!-- Purchase history -->
            <section class="rounded-xl border border-line bg-white p-5 shadow-card" aria-labelledby="purchase-history-heading" :aria-busy="loading">
                <div class="flex items-center justify-between gap-2">
                    <h2 id="purchase-history-heading" class="text-[16px] font-semibold text-slate-900">Riwayat Pembelian</h2>
                    <span v-if="loading" class="inline-flex items-center gap-1.5 text-[11px] font-medium text-primary" role="status">
                        <span class="material-symbols-outlined animate-spin text-base" aria-hidden="true">progress_activity</span>
                        Memuat...
                    </span>
                </div>

                <div v-if="!purchases.length" class="mt-4 flex flex-col items-center justify-center rounded-xl border border-dashed border-line bg-slate-50/60 px-4 py-10 text-center">
                    <span class="material-symbols-outlined text-3xl text-slate-400" aria-hidden="true">receipt_long</span>
                    <p class="mt-2 text-sm font-semibold text-slate-800">Belum ada riwayat pembelian.</p>
                    <p class="mt-1 text-xs text-slate-500">Pilih Catat Pembelian atau Scan Struk untuk mencatat pembelian pertama.</p>
                </div>

                <div v-else class="mt-3 table-frame">
                    <table class="min-w-[580px]">
                        <thead>
                            <tr>
                                <th scope="col">No. PO</th>
                                <th scope="col">Tanggal</th>
                                <th scope="col">Supplier / Sumber</th>
                                <th scope="col" class="text-right">Total Biaya</th>
                                <th scope="col" class="text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="purchase in purchases" :key="purchase.id">
                                <td class="whitespace-nowrap align-top">
                                    <p class="text-[11.5px] font-semibold leading-5 text-primary">{{ purchase.invoice_number }}</p>
                                    <a
                                        v-if="purchase.receipt_url"
                                        :href="purchase.receipt_url"
                                        target="_blank"
                                        rel="noopener"
                                        class="quick-action mt-1.5 px-2.5"
                                        :aria-label="`Lihat struk ${purchase.invoice_number} di tab baru`"
                                    >
                                        <span class="material-symbols-outlined text-sm" aria-hidden="true">receipt_long</span>
                                        Lihat Struk
                                    </a>
                                </td>
                                <td class="whitespace-nowrap align-top leading-5 text-slate-700">
                                    {{ formatDate(purchase.purchased_at) }}
                                </td>
                                <td class="align-top leading-5">
                                    <p class="text-slate-800">{{ purchase.supplier_name || (purchase.source === 'market' ? 'Pasar' : 'Beli langsung') }}</p>
                                    <p class="mt-0.5 text-[11px] text-slate-500">
                                        {{ purchase.source_label }} • {{ purchase.items_count }} barang
                                    </p>
                                    <p v-if="purchase.note" class="mt-0.5 max-w-[180px] text-[11px] leading-4 text-slate-500">{{ purchase.note }}</p>
                                </td>
                                <td class="whitespace-nowrap text-right align-top font-medium text-slate-900">{{ formatRupiah(purchase.total) }}</td>
                                <td class="text-center align-top">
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

        <!-- Receipt scan modal -->
        <ModalDialog :open="scanModalOpen" title="Scan Foto Struk" max-width="max-w-3xl" @close="closeScanModal">
            <div v-if="scanModalOpen" class="space-y-4">
                <div class="rounded-xl border border-line bg-slate-50/70 p-4">
                    <p class="mb-2 text-xs font-semibold text-slate-800">Foto Struk Belanja</p>
                    <input ref="cameraInput" hidden type="file" accept="image/*" capture="environment" @change="onScanFileChange" />
                    <input ref="galleryInput" hidden type="file" accept="image/jpeg,image/png,image/webp" @change="onScanFileChange" />
                    <div v-if="cameraOpen" class="space-y-2">
                        <video ref="cameraVideo" muted playsinline class="max-h-[45vh] w-full rounded-lg bg-black"></video>
                        <div class="grid grid-cols-2 gap-2">
                            <button type="button" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg border border-line bg-white px-3 text-sm font-semibold text-primary hover:bg-primary-soft disabled:opacity-60" :disabled="!cameraReady" @click="takePhoto">
                                {{ cameraReady ? 'Jepret' : 'Menunggu kamera…' }}
                            </button>
                            <button type="button" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg border border-line bg-white px-3 text-sm font-semibold text-primary hover:bg-primary-soft disabled:opacity-60" @click="stopCamera">Batal</button>
                        </div>
                    </div>
                    <div v-else class="grid gap-2 sm:grid-cols-2">
                        <button type="button" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg border border-line bg-white px-3 text-sm font-semibold text-primary hover:bg-primary-soft disabled:opacity-60" :disabled="scanLoading" @click="openCamera">
                            <span class="material-symbols-outlined text-lg" aria-hidden="true">photo_camera</span>
                            Ambil Foto
                        </button>
                        <button type="button" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg border border-line bg-white px-3 text-sm font-semibold text-primary hover:bg-primary-soft disabled:opacity-60" :disabled="scanLoading" @click="galleryInput.click()">
                            <span class="material-symbols-outlined text-lg" aria-hidden="true">photo_library</span>
                            Pilih dari Galeri
                        </button>
                    </div>
                    <p class="mt-1.5 text-[11px] leading-4 text-slate-500">Format JPG, PNG, atau WEBP maksimal 8 MB. Foto lurus dan terang agar teks mudah dibaca.</p>
                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg bg-primary px-4 text-xs font-semibold text-white hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
                            :disabled="cameraOpen || scanLoading || !scanFile"
                            @click="submitScan"
                        >
                            <span v-if="scanLoading" class="material-symbols-outlined animate-spin text-base" aria-hidden="true">progress_activity</span>
                            <span v-else class="material-symbols-outlined text-base" aria-hidden="true">document_scanner</span>
                            {{ scanLoading ? 'Membaca struk...' : 'Baca Struk' }}
                        </button>
                        <p v-if="scanFile" class="truncate text-[11px] text-slate-600">{{ scanFile.name }}</p>
                    </div>
                    <p v-if="scanError" role="alert" class="mt-3 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs leading-5 text-amber-900">{{ scanError }}</p>
                </div>

                <div v-if="scanHasRun && !cameraOpen">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <h3 class="text-xs font-semibold text-slate-900">Periksa Hasil Bacaan Struk</h3>
                            <p class="mt-0.5 text-[11px] leading-4 text-slate-500">Cocokkan setiap barang dengan katalog. Hasil OCR tidak langsung mengubah stok sebelum Anda setujui dan simpan pembelian.</p>
                        </div>
                        <span v-if="scanItems.length" class="rounded-full bg-sky-100 px-2.5 py-1 text-[11px] font-semibold text-sky-700">{{ scanItems.length }} baris</span>
                    </div>

                    <div v-if="scanItems.length" class="mt-3 space-y-2.5">
                        <div
                            v-for="item in scanItems"
                            :key="item.uid"
                            class="rounded-xl border p-3"
                            :class="item.product_id ? 'border-line bg-white' : 'border-amber-200 bg-amber-50/50'"
                        >
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <label class="inline-flex items-start gap-2 text-[11px] leading-4 text-slate-700">
                                    <input
                                        v-model="item.include"
                                        type="checkbox"
                                        class="mt-0.5 h-4 w-4 rounded border-slate-300 text-primary focus:ring-2 focus:ring-primary/30"
                                    />
                                    <span>
                                        <span class="block text-[12px] font-semibold text-slate-900">{{ item.raw_name || 'Barang tanpa nama' }}</span>
                                        <span v-if="item.raw" class="mt-0.5 block font-mono text-[10px] text-slate-500">{{ item.raw }}</span>
                                    </span>
                                </label>
                                <span
                                    v-if="!item.product_id"
                                    class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-semibold text-amber-800"
                                >Belum ada di katalog</span>
                            </div>

                            <div class="mt-2.5 grid grid-cols-1 gap-2.5 sm:grid-cols-12 sm:items-end">
                                <div class="sm:col-span-5">
                                    <label class="mb-1 block text-[11px] font-semibold text-slate-700">Produk Tujuan</label>
                                    <select
                                        v-model="item.product_id"
                                        class="min-h-10 w-full rounded-lg border border-line bg-white px-2.5 text-xs text-slate-900 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                                        :disabled="!item.include"
                                        @change="onScanProductChange(item)"
                                    >
                                        <option value="">Pilih produk...</option>
                                        <option v-for="product in products" :key="product.id" :value="String(product.id)">{{ product.name }}</option>
                                    </select>
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="mb-1 block text-[11px] font-semibold text-slate-700">Satuan</label>
                                    <select
                                        v-model="item.unit_id"
                                        class="min-h-10 w-full rounded-lg border border-line bg-white px-2 text-xs text-slate-900 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20 disabled:bg-slate-100"
                                        :disabled="!item.include || !item.product_id"
                                    >
                                        <option v-for="unit in scanUnitsFor(item)" :key="unit.id ?? unit.name" :value="unit.id ? String(unit.id) : ''">{{ unit.name }}</option>
                                    </select>
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="mb-1 block text-[11px] font-semibold text-slate-700">Jumlah</label>
                                    <input
                                        v-model="item.quantity"
                                        type="number"
                                        min="0.001"
                                        step="any"
                                        inputmode="decimal"
                                        class="min-h-10 w-full rounded-lg border border-line bg-white px-2 text-xs font-semibold text-slate-900 tabular-nums focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                                        :disabled="!item.include"
                                    />
                                </div>
                                <div class="sm:col-span-3">
                                    <label class="mb-1 block text-[11px] font-semibold text-slate-700">Harga Satuan (Rp)</label>
                                    <input
                                        v-model="item.buy_price"
                                        type="number"
                                        min="0"
                                        step="any"
                                        inputmode="decimal"
                                        class="min-h-10 w-full rounded-lg border border-line bg-white px-2 text-xs font-semibold text-slate-900 tabular-nums focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                                        :disabled="!item.include"
                                    />
                                </div>
                            </div>
                            <div class="mt-2 flex flex-wrap items-center justify-between gap-2 text-[11px]">
                                <p class="text-slate-500">Subtotal baris: <span class="font-semibold text-slate-800 tabular-nums">{{ formatRupiah(scanSubtotal(item)) }}</span></p>
                                <a href="/products/create" target="_blank" rel="noopener" class="quick-action">Tambah produk baru</a>
                            </div>
                        </div>
                    </div>

                    <details v-if="scanText" class="mt-3 rounded-lg border border-line bg-slate-50">
                        <summary class="cursor-pointer px-3 py-2 text-[11px] font-semibold text-slate-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50">Lihat teks OCR lengkap</summary>
                        <pre class="max-h-40 overflow-auto whitespace-pre-wrap px-3 pb-3 font-mono text-[10px] leading-4 text-slate-600">{{ scanText }}</pre>
                    </details>

                    <div v-if="scanItems.length" class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
                        <p class="text-xs text-slate-600">Total baris terpilih: <span class="font-bold text-primary tabular-nums">{{ formatRupiah(scanTotalPreview()) }}</span></p>
                        <button
                            type="button"
                            class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg bg-primary px-4 text-xs font-semibold text-white hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
                            :disabled="!scanItems.some((item) => item.include)"
                            @click="applyScanResults"
                        >
                            <span class="material-symbols-outlined text-base" aria-hidden="true">checklist</span>
                            Masukkan ke Form Pembelian
                        </button>
                    </div>
                </div>
            </div>
        </ModalDialog>

        <!-- Add supplier modal -->
        <ModalDialog :open="supplierModalOpen" title="Tambah Sumber Belanja" max-width="max-w-md" @close="closeSupplierModal">
            <form novalidate @submit.prevent="submitSupplier">
                <div>
                    <label for="supplier-name" class="mb-1.5 block text-xs font-semibold text-slate-800">Nama Sumber belanja <span class="text-red-600">*</span></label>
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
                        placeholder="Contoh: nama sales, warung, atau pasar"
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
                        {{ supplierForm.processing ? 'Menyimpan...' : 'Simpan Sumber Belanja' }}
                    </button>
                </div>
            </form>
        </ModalDialog>
    </AppLayout>
</template>
