<script setup>
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '../../layouts/AppLayout.vue';
import { formatRupiah } from '../../lib/format.js';
import { ref } from 'vue';

const props = defineProps({ debts: Array, filters: Object });
const form = useForm({});

function pay(id) {
    if (confirm('Yakin ingin melunasi hutang ini?')) {
        form.post(`/debts/${id}/pay`);
    }
}
</script>

<template>
    <AppLayout title="Hutang Piutang">
        <div class="space-y-4">
            <div class="rounded-xl border border-line bg-white p-5 shadow-card">
                <table class="w-full text-left text-sm">
                    <thead class="text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-3 py-2">Pelanggan</th>
                            <th class="px-3 py-2">Total</th>
                            <th class="px-3 py-2">Sisa</th>
                            <th class="px-3 py-2">Status</th>
                            <th class="px-3 py-2">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        <tr v-for="debt in debts" :key="debt.id">
                            <td class="px-3 py-3 font-medium text-slate-900">{{ debt.customer_name }}</td>
                            <td class="px-3 py-3">{{ formatRupiah(debt.total_amount) }}</td>
                            <td class="px-3 py-3 font-semibold text-red-600">{{ formatRupiah(debt.remaining_amount) }}</td>
                            <td class="px-3 py-3">
                                <span :class="debt.status === 'paid' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'" class="rounded-full px-2 py-1 text-xs font-semibold">
                                    {{ debt.status === 'paid' ? 'Lunas' : 'Belum Lunas' }}
                                </span>
                            </td>
                            <td class="px-3 py-3">
                                <button v-if="debt.status === 'unpaid'" @click="pay(debt.id)" class="text-xs font-semibold text-primary hover:text-primary-hover">Lunasi</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AppLayout>
</template>
