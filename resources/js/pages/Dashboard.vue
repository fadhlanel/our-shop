<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
defineProps({ summary: Object, lowStockProducts: Array });
const logout = () => router.post('/logout');
</script>
<template>
    <Head title="Dashboard" />
    <main class="min-h-screen p-6"><header class="mx-auto flex max-w-6xl items-center justify-between"><h1 class="text-2xl font-semibold">Dashboard</h1><button class="min-h-11 rounded border border-slate-300 px-4 hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-green-500" @click="logout">Keluar</button></header><section class="mx-auto mt-6 grid max-w-6xl gap-4 sm:grid-cols-2 lg:grid-cols-4"><article v-for="(value,key) in summary" :key="key" class="rounded-lg border border-slate-200 bg-white p-5"><p class="text-sm text-slate-600">{{ key }}</p><p class="mt-2 text-2xl font-semibold">{{ value }}</p></article></section><section class="mx-auto mt-6 max-w-6xl rounded-lg border border-slate-200 bg-white p-5"><h2 class="text-lg font-semibold">Stok menipis</h2><p v-if="!lowStockProducts.length" class="mt-3 text-slate-600">Belum ada produk stok menipis.</p><ul v-else class="mt-3 divide-y"><li v-for="product in lowStockProducts" :key="product.id" class="flex justify-between py-3"><span>{{ product.name }}</span><strong>{{ product.stock }} tersisa</strong></li></ul></section></main>
</template>
