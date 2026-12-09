<script setup lang="ts">
import Button from '../../../../../../CORE/Resources/js/Components/ui/Button.vue';
import PageHeader from '../../../../../../CORE/Resources/js/Components/ui/PageHeader.vue';
import Select from '../../../../../../CORE/Resources/js/Components/ui/Select.vue';
import AdminLayout from '../../../../../../CORE/Resources/js/Layouts/AdminLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { Printer } from 'lucide-vue-next';
import { computed, reactive } from 'vue';

interface Group {
    user_id: number;
    user_name: string;
    receipts: number;
    visiting_total: number;
    reporting_total: number;
    discount_total: number;
    net: number;
}

interface Row {
    id: number;
    receipt_no: string | null;
    patient_name: string;
    fee_type_label: string;
    paid: number;
    method_label: string;
    status: string;
    collected_at_human: string | null;
    collected_by: string | null;
    doctor: string | null;
}

const props = defineProps<{
    from: string;
    to: string;
    user_id: number | null;
    users: Record<number, string>;
    summary: { receipts: number; net: number; voided: number };
    groups: Group[];
    rows: Row[];
}>();

const filters = reactive({
    user_id: props.user_id ? String(props.user_id) : '',
    from: props.from,
    to: props.to,
});

function taka(value: number): string {
    return `৳${Number(value).toLocaleString('en-BD', { minimumFractionDigits: 0, maximumFractionDigits: 2 })}`;
}

function apply(): void {
    router.get(
        '/admin/appointments/collections/users',
        { user_id: filters.user_id || undefined, from: filters.from, to: filters.to },
        { preserveState: true, replace: true },
    );
}

const printHref = computed(
    () =>
        `/admin/appointments/collections/users?print=1&from=${filters.from}&to=${filters.to}${
            filters.user_id ? `&user_id=${filters.user_id}` : ''
        }`,
);

const userOptions = computed(() => [
    { value: '', label: 'All collectors' },
    ...Object.entries(props.users).map(([id, name]) => ({ value: String(id), label: String(name) })),
]);

function openPrintView(): void {
    window.open(printHref.value, '_blank', 'noopener,noreferrer');
}

function printNow(): void {
    window.print();
}
</script>

<template>
    <AdminLayout>
        <Head title="User-wise collection" />

        <div class="print:hidden">
            <PageHeader
                title="User-wise collection"
                description="Fees collected by each desk user over a date range."
                :breadcrumbs="[{ title: 'APPOINTMENT' }, { title: 'User collection' }]"
            >
                <template #actions>
                    <Button variant="outline" @click="openPrintView">
                        <Printer class="size-4" />
                        HTML / PDF
                    </Button>
                    <Button @click="printNow">Print</Button>
                </template>
            </PageHeader>
        </div>

        <form class="mb-6 flex flex-wrap items-end gap-3 rounded-xl border bg-card p-4 print:hidden" @submit.prevent="apply">
            <label class="flex min-w-56 flex-col gap-1 text-xs font-medium text-muted-foreground">
                User
                <Select v-model="filters.user_id" :options="userOptions" placeholder="All collectors" />
            </label>
            <label class="flex flex-col gap-1 text-xs font-medium text-muted-foreground">
                From
                <input v-model="filters.from" type="date" class="h-9 rounded-md border border-input bg-background px-3 text-sm" />
            </label>
            <label class="flex flex-col gap-1 text-xs font-medium text-muted-foreground">
                To
                <input v-model="filters.to" type="date" class="h-9 rounded-md border border-input bg-background px-3 text-sm" />
            </label>
            <Button type="submit">Show report</Button>
        </form>

        <div class="mb-6 grid gap-3 sm:grid-cols-3">
            <div class="rounded-xl border bg-card p-4">
                <p class="text-xs uppercase text-muted-foreground">Receipts</p>
                <p class="mt-1 text-2xl font-semibold">{{ summary.receipts }}</p>
            </div>
            <div class="rounded-xl border bg-card p-4">
                <p class="text-xs uppercase text-muted-foreground">Net collected</p>
                <p class="mt-1 text-2xl font-semibold">{{ taka(summary.net) }}</p>
            </div>
            <div class="rounded-xl border bg-card p-4">
                <p class="text-xs uppercase text-muted-foreground">Voided</p>
                <p class="mt-1 text-2xl font-semibold">{{ summary.voided }}</p>
            </div>
        </div>

        <div class="overflow-hidden rounded-xl border bg-card">
            <table class="w-full text-sm">
                <thead class="bg-muted/50 text-left text-xs uppercase text-muted-foreground">
                    <tr>
                        <th class="px-4 py-2">User</th>
                        <th class="px-4 py-2">Receipts</th>
                        <th class="px-4 py-2">Visiting</th>
                        <th class="px-4 py-2">Reporting</th>
                        <th class="px-4 py-2">Discount</th>
                        <th class="px-4 py-2">Net</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <tr v-for="group in groups" :key="group.user_id">
                        <td class="px-4 py-2 font-medium">{{ group.user_name }}</td>
                        <td class="px-4 py-2">{{ group.receipts }}</td>
                        <td class="px-4 py-2">{{ taka(group.visiting_total) }}</td>
                        <td class="px-4 py-2">{{ taka(group.reporting_total) }}</td>
                        <td class="px-4 py-2">{{ taka(group.discount_total) }}</td>
                        <td class="px-4 py-2 font-semibold">{{ taka(group.net) }}</td>
                    </tr>
                    <tr v-if="!groups.length">
                        <td colspan="6" class="px-4 py-8 text-center text-muted-foreground">No collections in this range.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </AdminLayout>
</template>
