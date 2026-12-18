<script setup>
import { Head, useForm } from '@inertiajs/vue3';
const form = useForm({ username: '', password: '', remember: false });
const submit = () => form.post('/login');
</script>
<template>
    <Head title="Masuk" />
    <main class="min-h-screen grid place-items-center p-6 bg-slate-100">
        <form class="w-full max-w-sm rounded-lg bg-white p-6 shadow-sm" @submit.prevent="submit">
            <h1 class="text-2xl font-semibold text-slate-900">Masuk ke SembakoPOS</h1>
            <p class="mt-1 text-sm text-slate-600">Gunakan akun toko Anda.</p>
            <label class="mt-6 block text-sm font-medium" for="username">Username</label>
            <input id="username" v-model="form.username" class="mt-1 min-h-11 w-full rounded border border-slate-300 px-3 focus:border-green-600 focus:outline-none focus:ring-2 focus:ring-green-200" autocomplete="username" required>
            <p v-if="form.errors.username" class="mt-1 text-sm text-red-700">{{ form.errors.username }}</p>
            <label class="mt-4 block text-sm font-medium" for="password">Password</label>
            <input id="password" v-model="form.password" type="password" class="mt-1 min-h-11 w-full rounded border border-slate-300 px-3 focus:border-green-600 focus:outline-none focus:ring-2 focus:ring-green-200" autocomplete="current-password" required>
            <label class="mt-4 flex min-h-11 items-center gap-2 text-sm"><input v-model="form.remember" type="checkbox"> Ingat saya</label>
            <button class="mt-4 min-h-11 w-full rounded bg-green-700 px-4 font-medium text-white hover:bg-green-800 focus:outline-none focus:ring-2 focus:ring-green-500 disabled:opacity-50" :disabled="form.processing">{{ form.processing ? 'Memproses...' : 'Masuk' }}</button>
        </form>
    </main>
</template>
