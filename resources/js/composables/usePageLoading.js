import { onBeforeUnmount, onMounted, ref } from 'vue';
import { router } from '@inertiajs/vue3';

export function usePageLoading() {
    const loading = ref(false);

    const start = () => {
        loading.value = true;
    };
    const finish = () => {
        loading.value = false;
    };

    onMounted(() => {
        router.on('start', start);
        router.on('finish', finish);
        router.on('cancel', finish);
    });

    onBeforeUnmount(() => {
        router.off('start', start);
        router.off('finish', finish);
        router.off('cancel', finish);
    });

    return loading;
}
