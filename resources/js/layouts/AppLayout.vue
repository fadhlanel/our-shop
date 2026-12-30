<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import ToastNotification from '../components/ToastNotification.vue';
import { initials } from '../lib/format.js';

defineProps({
    title: { type: String, required: true },
});

const page = usePage();
const mobileOpen = ref(false);
const closeButton = ref(null);

const user = computed(() => page.props.auth?.user);
const store = computed(() => page.props.store ?? { brand: 'Berkah Jaya' });
const lowStockCount = computed(() => Number(page.props.lowStockCount || 0));

const navigation = [
    { label: 'Dashboard', href: '/dashboard', icon: 'dashboard' },
    { label: 'Kasir', href: '/sales', icon: 'point_of_sale' },
    { label: 'Produk & Kategori', href: '/products', icon: 'inventory_2' },
    { label: 'Stok & Inventaris', href: '/inventory', icon: 'warehouse', dot: true },
    { label: 'Pembelian & Sumber Belanja', href: '/purchases', icon: 'shopping_cart' },
    { label: 'Hutang Piutang', href: '/debts', icon: 'account_balance_wallet' },
    { label: 'Riwayat Transaksi', href: '/sales/history', icon: 'receipt_long' },
    { label: 'Riwayat Aktivitas', href: '/activity-logs', icon: 'history' },
    { label: 'Laporan & Biaya', href: '/reports', icon: 'bar_chart' },
    { label: 'Pengaturan Toko', href: '/settings', icon: 'settings' },
];

const currentPath = computed(() => page.url.split('?')[0]);

function isActive(href) {
    const path = currentPath.value;
    if (href === '/dashboard') return path === '/dashboard' || path === '/';
    if (href === '/sales') return path === '/sales';
    if (href === '/sales/history') return path.startsWith('/sales/history');
    if (href === '/products') return path === '/products' || path.startsWith('/products/');
    if (href === '/purchases') return path === '/purchases' || path.startsWith('/purchases/');
    if (href === '/activity-logs') return path.startsWith('/activity-logs');
    return path === href;
}

function navClass(href) {
    return isActive(href)
        ? 'bg-primary-soft font-semibold text-primary'
        : 'font-medium text-slate-700 hover:bg-slate-100 hover:text-slate-900';
}

const logout = () => router.post('/logout');

function onKeydown(event) {
    if (event.key === 'Escape' && mobileOpen.value) mobileOpen.value = false;
}

watch(mobileOpen, async (open) => {
    if (typeof document === 'undefined') return;
    document.body.style.overflow = open ? 'hidden' : '';
    if (open) {
        await nextTick();
        closeButton.value?.focus();
    }
});

onMounted(() => window.addEventListener('keydown', onKeydown));
onBeforeUnmount(() => {
    window.removeEventListener('keydown', onKeydown);
    document.body.style.overflow = '';
});
</script>

<template>
    <div class="min-h-screen bg-slate-50 text-slate-900">
        <!-- Sidebar desktop -->
        <aside class="fixed inset-y-0 left-0 z-30 hidden w-[228px] flex-col border-r border-line bg-white lg:flex" aria-label="Navigasi utama">
            <div class="flex h-[72px] items-center gap-3 px-5">
                <img v-if="store.logo_url" :src="store.logo_url" class="h-10 w-10 shrink-0 rounded-xl object-cover" />
                <span v-else class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary text-white">
                    <span class="material-symbols-outlined text-[22px]" aria-hidden="true">storefront</span>
                </span>
                <span class="truncate text-[17px] font-bold tracking-tight text-slate-900">{{ store.brand }}</span>
            </div>

            <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-2" aria-label="Menu aplikasi">
                <Link
                    v-for="item in navigation"
                    :key="item.href"
                    :href="item.href"
                    class="flex min-h-11 items-center gap-3 rounded-lg px-3 text-sm transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                    :class="navClass(item.href)"
                    :aria-current="isActive(item.href) ? 'page' : undefined"
                >
                    <span class="material-symbols-outlined text-xl" aria-hidden="true">{{ item.icon }}</span>
                    <span class="truncate">{{ item.label }}</span>
                    <span
                        v-if="item.dot && lowStockCount > 0"
                        class="ml-auto h-2 w-2 shrink-0 rounded-full bg-amber-500"
                        :title="`${lowStockCount} produk stok menipis`"
                        aria-hidden="true"
                    ></span>
                    <span v-if="item.dot && lowStockCount > 0" class="sr-only">{{ lowStockCount }} produk stok menipis</span>
                </Link>
            </nav>

            <div class="border-t border-line p-4">
                <div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-sky-100 text-xs font-semibold text-sky-700" aria-hidden="true">
                        {{ initials(user?.name) }}
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-[13px] font-semibold leading-5 text-slate-900">{{ user?.name ?? '-' }}</p>
                        <p class="truncate text-[11px] leading-4 text-slate-500">{{ user?.role_label ?? 'Pemilik' }} • Aktif</p>
                    </div>
                    <button
                        type="button"
                        class="inline-flex min-h-11 min-w-11 shrink-0 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                        aria-label="Keluar dari akun"
                        title="Keluar"
                        @click="logout"
                    >
                        <span class="material-symbols-outlined text-xl" aria-hidden="true">logout</span>
                    </button>
                </div>
            </div>
        </aside>

        <!-- Drawer mobile -->
        <Teleport to="body">
            <div v-if="mobileOpen" class="lg:hidden">
                <div class="fixed inset-0 z-40 bg-slate-900/50" aria-hidden="true" @click="mobileOpen = false"></div>
                <aside
                    class="fixed inset-y-0 left-0 z-50 flex w-[272px] max-w-[85vw] flex-col border-r border-line bg-white"
                    role="dialog"
                    aria-modal="true"
                    aria-label="Menu navigasi mobile"
                >
                    <div class="flex h-[72px] items-center justify-between gap-3 px-5">
                    <div class="flex min-w-0 items-center gap-3">
                        <img v-if="store.logo_url" :src="store.logo_url" class="h-10 w-10 shrink-0 rounded-xl object-cover" />
                        <span v-else class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary text-white">
                            <span class="material-symbols-outlined text-[22px]" aria-hidden="true">storefront</span>
                        </span>
                        <span class="truncate text-[17px] font-bold tracking-tight text-slate-900">{{ store.brand }}</span>
                    </div>
                        <button
                            ref="closeButton"
                            type="button"
                            class="inline-flex min-h-11 min-w-11 shrink-0 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                            aria-label="Tutup menu navigasi"
                            @click="mobileOpen = false"
                        >
                            <span class="material-symbols-outlined text-xl" aria-hidden="true">close</span>
                        </button>
                    </div>
                    <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-2" aria-label="Menu aplikasi mobile">
                        <Link
                            v-for="item in navigation"
                            :key="item.href"
                            :href="item.href"
                            class="flex min-h-11 items-center gap-3 rounded-lg px-3 text-sm transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                            :class="navClass(item.href)"
                            :aria-current="isActive(item.href) ? 'page' : undefined"
                            @click="mobileOpen = false"
                        >
                            <span class="material-symbols-outlined text-xl" aria-hidden="true">{{ item.icon }}</span>
                            <span class="truncate">{{ item.label }}</span>
                            <span v-if="item.dot && lowStockCount > 0" class="ml-auto h-2 w-2 rounded-full bg-amber-500" aria-hidden="true"></span>
                        </Link>
                    </nav>
                    <div class="border-t border-line p-4">
                        <div class="flex items-center gap-3">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-sky-100 text-xs font-semibold text-sky-700" aria-hidden="true">
                                {{ initials(user?.name) }}
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-[13px] font-semibold leading-5 text-slate-900">{{ user?.name ?? '-' }}</p>
                                <p class="truncate text-[11px] leading-4 text-slate-500">{{ user?.role_label ?? 'Pemilik' }} • Aktif</p>
                            </div>
                            <button
                                type="button"
                                class="inline-flex min-h-11 min-w-11 shrink-0 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                                aria-label="Keluar dari akun"
                                @click="logout"
                            >
                                <span class="material-symbols-outlined text-xl" aria-hidden="true">logout</span>
                            </button>
                        </div>
                    </div>
                </aside>
            </div>
        </Teleport>

        <div class="lg:pl-[228px]">
            <main class="mx-auto w-full max-w-[1420px] px-4 pb-12 pt-5 sm:px-6 lg:px-8 lg:pt-6">
                <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex min-w-0 items-center gap-3">
                        <button
                            type="button"
                            class="inline-flex min-h-11 min-w-11 shrink-0 items-center justify-center rounded-lg border border-line bg-white text-slate-700 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50 lg:hidden"
                            aria-label="Buka menu navigasi"
                            aria-controls="mobile-navigation"
                            :aria-expanded="mobileOpen"
                            @click="mobileOpen = true"
                        >
                            <span class="material-symbols-outlined text-xl" aria-hidden="true">menu</span>
                        </button>
                        <h1 class="min-w-0 text-[22px] font-bold leading-tight tracking-tight text-slate-900 sm:text-[26px]">{{ title }}</h1>
                    </div>
                    <div v-if="$slots.actions" class="flex flex-wrap items-center gap-2">
                        <slot name="actions" />
                    </div>
                </div>
                <slot />
            </main>
        </div>

        <ToastNotification />
    </div>
</template>
