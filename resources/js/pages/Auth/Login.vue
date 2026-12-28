<script setup>
import { computed, reactive, ref } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';

const page = usePage();
const store = computed(() => page.props.store ?? { name: 'Toko Sembako Berkah Jaya' });

const form = useForm({ username: '', password: '', remember: false });
const showPassword = ref(false);
const localErrors = reactive({ username: '', password: '' });
const usernameInput = ref(null);
const passwordInput = ref(null);

const usernameError = computed(() => localErrors.username || form.errors.username || '');
const passwordError = computed(() => localErrors.password || form.errors.password || '');
const hasError = computed(() => Boolean(usernameError.value || passwordError.value));

function inputClass(hasFieldError) {
    return hasFieldError
        ? 'border-red-300 bg-red-50/40 focus:border-red-500 focus:ring-red-100'
        : 'border-line bg-slate-50 focus:border-primary focus:bg-white focus:ring-primary/15';
}

function submit() {
    localErrors.username = '';
    localErrors.password = '';
    form.clearErrors();

    const username = form.username.trim();
    const password = form.password;
    if (!username) localErrors.username = 'Username wajib diisi.';
    if (!password) localErrors.password = 'Password wajib diisi.';

    if (localErrors.username) {
        usernameInput.value?.focus();
        return;
    }
    if (localErrors.password) {
        passwordInput.value?.focus();
        return;
    }

    form.username = username;
    form.post('/login', {
        preserveScroll: true,
        onError: () => {
            if (form.errors.username) passwordInput.value?.focus();
        },
    });
}
</script>

<template>
    <Head title="Masuk" />
    <main class="flex min-h-screen items-center justify-center bg-slate-50 px-4 py-10">
        <section class="w-full max-w-[448px] rounded-2xl border border-line bg-white px-6 py-8 shadow-card sm:px-10 sm:py-10" aria-labelledby="login-heading">
            <div class="flex flex-col items-center text-center">
                <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-primary text-white">
                    <span class="material-symbols-outlined text-[28px]" aria-hidden="true">storefront</span>
                </span>
                <h1 id="login-heading" class="mt-4 text-[22px] font-bold leading-tight tracking-tight text-slate-900">
                    {{ store.name }}
                </h1>
                <p class="mt-2 text-[13px] leading-5 text-slate-600">
                    Masuk dengan akun kasir atau owner untuk memulai sesi
                </p>
            </div>

            <form class="mt-7 space-y-4" novalidate @submit.prevent="submit">
                <div>
                    <label for="username" class="mb-1.5 block text-xs font-semibold text-slate-800">Username</label>
                    <div class="relative">
                        <span class="material-symbols-outlined pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xl text-slate-500" aria-hidden="true">person</span>
                        <input
                            id="username"
                            ref="usernameInput"
                            v-model="form.username"
                            name="username"
                            type="text"
                            autocomplete="username"
                            autocapitalize="none"
                            spellcheck="false"
                            placeholder="Contoh: rina.owner"
                            class="min-h-11 w-full rounded-lg border py-2.5 pl-10 pr-3 text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-2 disabled:opacity-60"
                            :class="inputClass(Boolean(usernameError))"
                            :aria-invalid="Boolean(usernameError)"
                            :aria-describedby="usernameError ? 'username-error' : undefined"
                            :disabled="form.processing"
                            @input="localErrors.username = ''"
                        />
                    </div>
                    <p v-if="usernameError" id="username-error" role="alert" class="mt-1.5 text-xs font-medium text-red-700">{{ usernameError }}</p>
                </div>

                <div>
                    <label for="password" class="mb-1.5 block text-xs font-semibold text-slate-800">Password</label>
                    <div class="relative">
                        <span class="material-symbols-outlined pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xl text-slate-500" aria-hidden="true">lock</span>
                        <input
                            id="password"
                            ref="passwordInput"
                            v-model="form.password"
                            name="password"
                            :type="showPassword ? 'text' : 'password'"
                            autocomplete="current-password"
                            placeholder="Masukkan password"
                            class="min-h-11 w-full rounded-lg border py-2.5 pl-10 pr-12 text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-2 disabled:opacity-60"
                            :class="inputClass(Boolean(passwordError))"
                            :aria-invalid="Boolean(passwordError)"
                            :aria-describedby="passwordError ? 'password-error' : undefined"
                            :disabled="form.processing"
                            @input="localErrors.password = ''"
                        />
                        <button
                            type="button"
                            class="absolute right-1 top-1/2 inline-flex min-h-9 min-w-10 -translate-y-1/2 items-center justify-center rounded-md text-slate-500 hover:bg-slate-100 hover:text-slate-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                            :aria-label="showPassword ? 'Sembunyikan password' : 'Tampilkan password'"
                            :aria-pressed="showPassword"
                            @click="showPassword = !showPassword"
                        >
                            <span class="material-symbols-outlined text-xl" aria-hidden="true">{{ showPassword ? 'visibility_off' : 'visibility' }}</span>
                        </button>
                    </div>
                    <p v-if="passwordError" id="password-error" role="alert" class="mt-1.5 text-xs font-medium text-red-700">{{ passwordError }}</p>
                </div>

                <button
                    type="submit"
                    class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-lg bg-primary px-4 text-sm font-semibold text-white transition-colors hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
                    :disabled="form.processing"
                >
                    <span v-if="form.processing" class="material-symbols-outlined animate-spin text-lg" aria-hidden="true">progress_activity</span>
                    {{ form.processing ? 'Memproses...' : 'Masuk' }}
                </button>
                <p v-if="hasError && !localErrors.username && !localErrors.password" class="sr-only" role="alert">Gagal masuk. Periksa username dan password Anda.</p>
            </form>
        </section>
    </main>
</template>
