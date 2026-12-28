<script setup>
import ProductForm from '../../components/ProductForm.vue';

defineProps({
    product: { type: Object, required: true },
    categories: { type: Array, default: () => [] },
    units: { type: Array, default: () => [] },
});
</script>

<template>
    <ProductForm :product="product" :categories="categories" :units="units" />
</template>
