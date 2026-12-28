<script setup>
import ProductForm from '../../components/ProductForm.vue';

defineProps({
    categories: { type: Array, default: () => [] },
    units: { type: Array, default: () => [] },
});
</script>

<template>
    <ProductForm :categories="categories" :units="units" />
</template>
