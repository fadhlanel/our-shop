<script setup>
import { computed, ref, watch } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '../../layouts/AppLayout.vue';
import ModalDialog from '../../components/ModalDialog.vue';
import StatusBadge from '../../components/StatusBadge.vue';
import { formatTimeWib } from '../../lib/format.js';

const props = defineProps({
    users: { type: Array, default: () => [] },
    roles: { type: Array, default: () => [] },
    storeSetting: {
        type: Object,
        default: () => ({ name: '', address_contact: '', receipt_footer: '' }),
    },
    activityLogs: { type: Array, default: () => [] },
});

const page = usePage();
const currentUser = computed(() => page.props.auth?.user ?? null);

/* User management */
const userModalOpen = ref(false);
const editingUser = ref(null);

const userForm = useForm({
    name: '',
    username: '',
    role_id: '',
    password: '',
    is_active: true,
});

const isEdit = computed(() => Boolean(editingUser.value));
const modalTitle = computed(() => (isEdit.value ? 'Edit Pengguna' : 'Tambah Pengguna'));
const isSelf = computed(() => Boolean(editingUser.value && currentUser.value && editingUser.value.id === currentUser.value.id));

function openCreateUser() {
    editingUser.value = null;
    userForm.reset();
    userForm.clearErrors();
    userForm.name = '';
    userForm.username = '';
    userForm.role_id = '';
    userForm.password = '';
    userForm.is_active = true;
    userModalOpen.value = true;
}

function openEditUser(user) {
    editingUser.value = user;
    userForm.clearErrors();
    userForm.name = user.name;
    userForm.username = user.username;
    userForm.role_id = user.role_id;
    userForm.password = '';
    userForm.is_active = user.is_active;
    userModalOpen.value = true;
}

function closeUserModal() {
    if (userForm.processing) return;
    userModalOpen.value = false;
}

function submitUser() {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            userModalOpen.value = false;
            userForm.reset();
            userForm.clearErrors();
        },
    };

    userForm.transform((data) => ({
        name: data.name,
        username: data.username,
        role_id: data.role_id === '' ? null : Number(data.role_id),
        password: data.password === '' ? null : data.password,
        is_active: Boolean(data.is_active),
    }));

    if (isEdit.value) {
        userForm.put(`/users/${editingUser.value.id}`, options);
    } else {
        userForm.post('/users', options);
    }
}

/* Store settings */
const storeForm = useForm({
    name: props.storeSetting.name ?? '',
    address_contact: props.storeSetting.address_contact ?? '',
    receipt_footer: props.storeSetting.receipt_footer ?? '',
});

watch(
    () => props.storeSetting,
    (next) => {
        if (storeForm.processing) return;
        storeForm.name = next?.name ?? '';
        storeForm.address_contact = next?.address_contact ?? '';
        storeForm.receipt_footer = next?.receipt_footer ?? '';
    },
    { deep: true },
);

function submitStore() {
    storeForm.post('/settings/store', {
        preserveScroll: true,
    });
}

function inputClass(hasError) {
    return hasError
        ? 'border-red-300 bg-red-50/40 focus:border-red-500 focus:ring-red-100'
        : 'border-line bg-white focus:border-primary focus:ring-primary/20';
}
</script>

<template>
    <Head title="Pengguna & Toko" />
    <AppLayout title="Pengguna, Hak Akses & Pengaturan Toko">
        <template #actions>
            <button
                type="button"
                class="inline-flex min-h-11 items-center justify-center gap-1 rounded-lg bg-primary px-4 text-[13px] font-semibold text-white transition-colors hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                @click="openCreateUser"
            >
                <span class="material-symbols-outlined text-base" aria-hidden="true">add</span>
                Tambah Pengguna
            </button>
        </template>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-[minmax(0,0.92fr)_minmax(0,1.08fr)]">
            <!-- Users card -->
            <section class="rounded-xl border border-line bg-white p-5 shadow-card lg:col-start-1 lg:row-start-1" aria-labelledby="users-heading">
                <div class="flex items-center justify-between gap-2">
                    <h2 id="users-heading" class="text-[17px] font-semibold text-slate-900">Manajemen Pengguna</h2>
                    <StatusBadge tone="slate">{{ users.length }} Akun</StatusBadge>
                </div>

                <div v-if="!users.length" class="mt-4 flex flex-col items-center justify-center rounded-xl border border-dashed border-line bg-slate-50/60 px-4 py-10 text-center">
                    <span class="material-symbols-outlined text-3xl text-slate-400" aria-hidden="true">group</span>
                    <p class="mt-2 text-sm font-semibold text-slate-800">Belum ada pengguna.</p>
                    <button
                        type="button"
                        class="mt-4 inline-flex min-h-11 items-center justify-center gap-1 rounded-lg bg-primary-soft px-4 text-xs font-semibold text-primary hover:bg-blue-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                        @click="openCreateUser"
                    >
                        <span class="material-symbols-outlined text-base" aria-hidden="true">add</span>
                        Tambah Pengguna
                    </button>
                </div>

                <div v-else class="mt-3 overflow-x-auto">
                    <table class="w-full min-w-[420px] text-left text-[12.5px]">
                        <thead>
                            <tr class="border-b border-line text-[11px] font-medium text-slate-500">
                                <th scope="col" class="py-3 pr-2 font-medium">Nama</th>
                                <th scope="col" class="px-2 py-3 font-medium">Username</th>
                                <th scope="col" class="px-2 py-3 font-medium">Role</th>
                                <th scope="col" class="px-2 py-3 font-medium">Status</th>
                                <th scope="col" class="py-3 pl-2 text-right font-medium">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="user in users" :key="user.id" class="border-b border-slate-100 last:border-0">
                                <td class="py-3.5 pr-2">
                                    <p class="font-medium leading-5 text-slate-900">{{ user.name }}</p>
                                    <p v-if="currentUser?.id === user.id" class="text-[10.5px] leading-4 text-slate-500">Akun Anda</p>
                                </td>
                                <td class="whitespace-nowrap px-2 py-3.5 font-mono text-[11px] text-slate-700">{{ user.username }}</td>
                                <td class="whitespace-nowrap px-2 py-3.5"><StatusBadge tone="blue">{{ user.role_name }}</StatusBadge></td>
                                <td class="whitespace-nowrap px-2 py-3.5">
                                    <StatusBadge :tone="user.is_active ? 'blue' : 'slate'">{{ user.is_active ? 'Aktif' : 'Nonaktif' }}</StatusBadge>
                                </td>
                                <td class="whitespace-nowrap py-3 pl-2 text-right">
                                    <button
                                        type="button"
                                        class="inline-flex min-h-11 items-center justify-center rounded-lg px-2.5 text-xs font-semibold text-primary hover:bg-primary-soft focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                                        :aria-label="`Edit pengguna ${user.name}`"
                                        @click="openEditUser(user)"
                                    >Edit</button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Store settings card -->
            <section class="rounded-xl border border-line bg-white p-5 shadow-card lg:col-start-1 lg:row-start-2" aria-labelledby="store-settings-heading">
                <h2 id="store-settings-heading" class="text-[17px] font-semibold text-slate-900">Pengaturan</h2>

                <form class="mt-4 space-y-3.5" novalidate @submit.prevent="submitStore">
                    <div>
                        <label for="store-name" class="mb-1 block text-[11px] font-semibold text-slate-800">Nama Toko</label>
                        <input
                            id="store-name"
                            v-model="storeForm.name"
                            type="text"
                            maxlength="255"
                            autocomplete="organization"
                            class="min-h-11 w-full rounded-lg border px-3 text-[13px] text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-2"
                            :class="inputClass(Boolean(storeForm.errors.name))"
                            :aria-invalid="Boolean(storeForm.errors.name)"
                            :aria-describedby="storeForm.errors.name ? 'store-name-error' : undefined"
                            :disabled="storeForm.processing"
                            @input="storeForm.clearErrors('name')"
                        />
                        <p v-if="storeForm.errors.name" id="store-name-error" role="alert" class="mt-1.5 text-xs font-medium text-red-700">{{ storeForm.errors.name }}</p>
                    </div>

                    <div>
                        <label for="store-address" class="mb-1 block text-[11px] font-semibold text-slate-800">Alamat &amp; Kontak Toko</label>
                        <input
                            id="store-address"
                            v-model="storeForm.address_contact"
                            type="text"
                            maxlength="500"
                            placeholder="Contoh: Jl. Pasar Baru No. 18, Bandung • 0812-0000-8899"
                            class="min-h-11 w-full rounded-lg border px-3 text-[13px] text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-2"
                            :class="inputClass(Boolean(storeForm.errors.address_contact))"
                            :aria-invalid="Boolean(storeForm.errors.address_contact)"
                            :disabled="storeForm.processing"
                            @input="storeForm.clearErrors('address_contact')"
                        />
                        <p v-if="storeForm.errors.address_contact" role="alert" class="mt-1.5 text-xs font-medium text-red-700">{{ storeForm.errors.address_contact }}</p>
                    </div>

                    <div>
                        <label for="store-footer" class="mb-1 block text-[11px] font-semibold text-slate-800">Format Struk &amp; Catatan Kaki</label>
                        <input
                            id="store-footer"
                            v-model="storeForm.receipt_footer"
                            type="text"
                            maxlength="255"
                            placeholder="Thermal 58mm — Terima kasih sudah berbelanja"
                            class="min-h-11 w-full rounded-lg border px-3 text-[13px] text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-2"
                            :class="inputClass(Boolean(storeForm.errors.receipt_footer))"
                            :aria-invalid="Boolean(storeForm.errors.receipt_footer)"
                            :disabled="storeForm.processing"
                            @input="storeForm.clearErrors('receipt_footer')"
                        />
                        <p v-if="storeForm.errors.receipt_footer" role="alert" class="mt-1.5 text-xs font-medium text-red-700">{{ storeForm.errors.receipt_footer }}</p>
                    </div>

                    <button
                        type="submit"
                        class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg bg-primary px-5 text-xs font-semibold text-white transition-colors hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
                        :disabled="storeForm.processing"
                    >
                        <span v-if="storeForm.processing" class="material-symbols-outlined animate-spin text-base" aria-hidden="true">progress_activity</span>
                        {{ storeForm.processing ? 'Menyimpan...' : 'Simpan Pengaturan' }}
                    </button>
                </form>
            </section>

            <!-- Activity log card -->
            <section class="flex flex-col rounded-xl border border-line bg-white p-5 shadow-card lg:col-start-2 lg:row-span-2 lg:row-start-1" aria-labelledby="activity-log-heading">
                <h2 id="activity-log-heading" class="text-[17px] font-semibold text-slate-900">Riwayat Aktivitas (Activity Log)</h2>

                <div v-if="!activityLogs.length" class="mt-4 flex flex-1 flex-col items-center justify-center rounded-xl border border-dashed border-line bg-slate-50/60 px-4 py-10 text-center">
                    <span class="material-symbols-outlined text-3xl text-slate-400" aria-hidden="true">history</span>
                    <p class="mt-2 text-sm font-semibold text-slate-800">Belum ada aktivitas tercatat.</p>
                    <p class="mt-1 text-xs text-slate-500">Aktivitas transaksi, stok, dan pengguna akan muncul di sini.</p>
                </div>

                <ul v-else class="mt-3.5 space-y-2.5">
                    <li v-for="log in activityLogs" :key="log.id" class="flex items-start justify-between gap-4 rounded-xl bg-slate-50 px-4 py-3">
                        <div class="min-w-0">
                            <p class="text-[12.5px] font-semibold leading-5 text-slate-900">{{ log.title }}</p>
                            <p v-if="log.detail" class="mt-0.5 text-[11.5px] leading-5 text-slate-600">{{ log.detail }}</p>
                        </div>
                        <time class="shrink-0 whitespace-nowrap pt-0.5 text-[11px] font-medium text-slate-600 tabular-nums">{{ formatTimeWib(log.created_at) }}</time>
                    </li>
                </ul>
            </section>
        </div>

        <!-- User modal -->
        <ModalDialog :open="userModalOpen" :title="modalTitle" max-width="max-w-md" @close="closeUserModal">
            <form novalidate @submit.prevent="submitUser">
                <div class="space-y-4">
                    <div>
                        <label for="user-name" class="mb-1.5 block text-xs font-semibold text-slate-800">Nama Lengkap <span class="text-red-600">*</span></label>
                        <input
                            id="user-name"
                            v-model="userForm.name"
                            type="text"
                            placeholder="Contoh: Dewi Lestari"
                            autocomplete="off"
                            class="min-h-11 w-full rounded-lg border px-3 text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-2"
                            :class="inputClass(Boolean(userForm.errors.name))"
                            :aria-invalid="Boolean(userForm.errors.name)"
                            :aria-describedby="userForm.errors.name ? 'user-name-error' : undefined"
                            :disabled="userForm.processing"
                            @input="userForm.clearErrors('name')"
                        />
                        <p v-if="userForm.errors.name" id="user-name-error" role="alert" class="mt-1.5 text-xs font-medium text-red-700">{{ userForm.errors.name }}</p>
                    </div>

                    <div>
                        <label for="user-username" class="mb-1.5 block text-xs font-semibold text-slate-800">Username <span class="text-red-600">*</span></label>
                        <input
                            id="user-username"
                            v-model="userForm.username"
                            type="text"
                            placeholder="Contoh: dewi.kasir"
                            autocomplete="off"
                            autocapitalize="none"
                            spellcheck="false"
                            class="min-h-11 w-full rounded-lg border px-3 font-mono text-sm text-slate-900 placeholder:font-sans placeholder:text-slate-400 focus:outline-none focus:ring-2"
                            :class="inputClass(Boolean(userForm.errors.username))"
                            :aria-invalid="Boolean(userForm.errors.username)"
                            :aria-describedby="userForm.errors.username ? 'user-username-error' : 'user-username-hint'"
                            :disabled="userForm.processing"
                            @input="userForm.clearErrors('username')"
                        />
                        <p v-if="userForm.errors.username" id="user-username-error" role="alert" class="mt-1.5 text-xs font-medium text-red-700">{{ userForm.errors.username }}</p>
                        <p v-else id="user-username-hint" class="mt-1.5 text-[11px] leading-4 text-slate-500">Hanya huruf, angka, titik, garis bawah, atau tanda hubung.</p>
                    </div>

                    <div>
                        <label for="user-role" class="mb-1.5 block text-xs font-semibold text-slate-800">Role <span class="text-red-600">*</span></label>
                        <select
                            id="user-role"
                            v-model="userForm.role_id"
                            class="min-h-11 w-full rounded-lg border px-3 text-sm text-slate-900 focus:outline-none focus:ring-2 disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-500"
                            :class="inputClass(Boolean(userForm.errors.role_id))"
                            :aria-invalid="Boolean(userForm.errors.role_id)"
                            :aria-describedby="userForm.errors.role_id ? 'user-role-error' : (isSelf ? 'user-self-hint' : undefined)"
                            :disabled="userForm.processing || isSelf"
                            @change="userForm.clearErrors('role_id')"
                        >
                            <option value="">Pilih role...</option>
                            <option v-for="role in roles" :key="role.id" :value="role.id">{{ role.name }}</option>
                        </select>
                        <p v-if="userForm.errors.role_id" id="user-role-error" role="alert" class="mt-1.5 text-xs font-medium text-red-700">{{ userForm.errors.role_id }}</p>
                    </div>

                    <div>
                        <label for="user-password" class="mb-1.5 block text-xs font-semibold text-slate-800">
                            Password
                            <span v-if="!isEdit" class="text-red-600">*</span>
                            <span v-else class="font-normal text-slate-500">(kosongkan jika tidak diubah)</span>
                        </label>
                        <input
                            id="user-password"
                            v-model="userForm.password"
                            type="password"
                            :placeholder="isEdit ? 'Password baru minimal 8 karakter' : 'Minimal 8 karakter'"
                            autocomplete="new-password"
                            class="min-h-11 w-full rounded-lg border px-3 text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-2"
                            :class="inputClass(Boolean(userForm.errors.password))"
                            :aria-invalid="Boolean(userForm.errors.password)"
                            :aria-describedby="userForm.errors.password ? 'user-password-error' : undefined"
                            :disabled="userForm.processing"
                            @input="userForm.clearErrors('password')"
                        />
                        <p v-if="userForm.errors.password" id="user-password-error" role="alert" class="mt-1.5 text-xs font-medium text-red-700">{{ userForm.errors.password }}</p>
                    </div>

                    <label
                        class="flex items-start gap-3 rounded-lg border border-line bg-slate-50/60 p-3.5"
                        :class="isSelf ? 'cursor-not-allowed opacity-70' : 'cursor-pointer'"
                    >
                        <input
                            v-model="userForm.is_active"
                            type="checkbox"
                            class="mt-0.5 h-5 w-5 rounded border-slate-300 text-primary focus:ring-2 focus:ring-primary/40 disabled:cursor-not-allowed"
                            :disabled="userForm.processing || isSelf"
                        />
                        <span>
                            <span class="block text-sm font-semibold text-slate-800">Akun aktif</span>
                            <span class="mt-0.5 block text-xs leading-5 text-slate-500">Akun nonaktif tidak dapat masuk ke aplikasi.</span>
                        </span>
                    </label>

                    <p v-if="isSelf" id="user-self-hint" class="rounded-lg bg-amber-50 px-3 py-2.5 text-[11px] leading-4 text-amber-800">
                        Anda sedang mengedit akun sendiri. Role dan status aktif tidak dapat diubah.
                    </p>
                    <p v-if="userForm.errors.is_active" role="alert" class="text-xs font-medium text-red-700">{{ userForm.errors.is_active }}</p>
                </div>

                <div class="mt-5 flex flex-wrap items-center justify-end gap-2 border-t border-slate-100 pt-4">
                    <button
                        type="button"
                        class="inline-flex min-h-11 items-center justify-center rounded-lg border border-line bg-white px-4 text-xs font-semibold text-slate-700 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                        :disabled="userForm.processing"
                        @click="closeUserModal"
                    >Batal</button>
                    <button
                        type="submit"
                        class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg bg-primary px-5 text-xs font-semibold text-white hover:bg-primary-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
                        :disabled="userForm.processing"
                    >
                        <span v-if="userForm.processing" class="material-symbols-outlined animate-spin text-base" aria-hidden="true">progress_activity</span>
                        {{ userForm.processing ? 'Menyimpan...' : (isEdit ? 'Simpan Perubahan' : 'Tambah Pengguna') }}
                    </button>
                </div>
            </form>
        </ModalDialog>
    </AppLayout>
</template>
