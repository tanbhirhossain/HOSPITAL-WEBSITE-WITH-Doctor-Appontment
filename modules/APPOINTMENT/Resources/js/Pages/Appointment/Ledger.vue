<script setup lang="ts">
import Badge from '../../../../../CORE/Resources/js/Components/ui/Badge.vue';
import Button from '../../../../../CORE/Resources/js/Components/ui/Button.vue';
import PageHeader from '../../../../../CORE/Resources/js/Components/ui/PageHeader.vue';
import Select from '../../../../../CORE/Resources/js/Components/ui/Select.vue';
import AdminLayout from '../../../../../CORE/Resources/js/Layouts/AdminLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { Printer } from 'lucide-vue-next';
import { computed, reactive } from 'vue';

interface LedgerRow {
    id: number;
    receipt_no: string | null;
    patient_name: string;
    phone: string;
    serial: number | null;
    fee_type_label: string;
    amount: number;
    discount: number;
    paid: number;
    method_label: string;
    status: 'paid' | 'voided';
    collected_at_human: string | null;
    collected_by: string | null;
}

const props = defineProps<{
    doctors: Record<number, string>;
    doctor_id: number | null;
    from: string;
    to: string;
    doctor: {
        id: number;
        name: string;
        specialty: string | null;
        department: string | null;
        visiting_fee: number | null;
        reporting_fee: number | null;
    } | null;
    summary: {
        receipts: number;
        voided: number;
        visiting_count: number;
        reporting_count: number;
        visiting_total: number;
        reporting_total: number;
        discount_total: number;
        gross: number;
        net: number;
        voided_total: number;
    };
    rows: LedgerRow[];
}>();

const filters = reactive({
    doctor_id: props.doctor_id ? String(props.doctor_id) : '',
    from: props.from,
    to: props.to,
});

function taka(value: number | null | undefined): string {
    if (value === null || value === undefined) return '—';

    return `৳${Number(value).toLocaleString('en-BD', { minimumFractionDigits: 0, maximumFractionDigits: 2 })}`;
}

const printHref = computed(
    () =>
        `/admin/appointments/ledger?print=1&from=${filters.from}&to=${filters.to}${
            filters.doctor_id ? `&doctor_id=${filters.doctor_id}` : ''
        }`,
);

const doctorOptions = computed(() => [
    { value: '', label: 'Select a doctor' },
    ...Object.entries(props.doctors).map(([id, name]) => ({ value: String(id), label: String(name) })),
]);

function openPrintView(): void {
    if (!filters.doctor_id) {
        return;
    }
    window.open(printHref.value, '_blank', 'noopener,noreferrer');
}

function printNow(): void {
    window.print();
}

function apply(): void {
    router.get(
        '/admin/appointments/ledger',
        {
            doctor_id: filters.doctor_id || undefined,
            from: filters.from,
            to: filters.to,
        },
        { preserveState: true, replace: true },
    );
}
</script>

<template>
    <AdminLayout>
        <Head title="Doctor ledger" />

        <div class="print:hidden">
            <PageHeader
                title="Doctor ledger"
                description="Actual visiting and reporting fees collected for one doctor."
                :breadcrumbs="[{ title: 'APPOINTMENT' }, { title: 'Doctor ledger' }]"
            >
                <template #actions>
                    <Button variant="outline" href="/admin/appointments/collections">Fee collection</Button>
                    <Button variant="outline" :disabled="!doctor" @click="openPrintView">
                        <Printer class="size-4" />
                        HTML / PDF
                    </Button>
                    <Button :disabled="!doctor" @click="printNow">Print</Button>
                </template>
            </PageHeader>
        </div>

        <form class="mb-6 flex flex-wrap items-end gap-3 rounded-xl border bg-card p-4 print:hidden" @submit.prevent="apply">
            <label class="flex min-w-56 flex-col gap-1 text-xs font-medium text-muted-foreground">
                Doctor
                <Select v-model="filters.doctor_id" :options="doctorOptions" placeholder="Select a doctor" />
            </label>
            <label class="flex flex-col gap-1 text-xs font-medium text-muted-foreground">
                From
                <input v-model="filters.from" type="date" class="h-9 rounded-md border border-input bg-background px-3 text-sm text-foreground" />
            </label>
            <label class="flex flex-col gap-1 text-xs font-medium text-muted-foreground">
                To
                <input v-model="filters.to" type="date" class="h-9 rounded-md border border-input bg-background px-3 text-sm text-foreground" />
            </label>
            <Button type="submit">Show ledger</Button>
        </form>

        <div v-if="!doctor" class="rounded-xl border bg-card p-8 text-sm text-muted-foreground">
            Pick a doctor to load the fee ledger.
        </div>

        <div v-else class="space-y-6">
            <header class="hidden print:block">
                <p class="text-xs uppercase tracking-widest text-neutral-500">AMZ Hospital Ltd.</p>
                <h1 class="text-2xl font-semibold">Doctor fee ledger</h1>
                <p class="text-sm text-neutral-600">{{ doctor.name }} · {{ doctor.department || doctor.specialty || '—' }}</p>
                <p class="text-sm text-neutral-600">{{ from }}{{ from !== to ? ` – ${to}` : '' }}</p>
            </header>

            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-xl border bg-card p-4">
                    <p class="text-xs uppercase tracking-wide text-muted-foreground">Net collected</p>
                    <p class="mt-1 text-2xl font-semibold">{{ taka(summary.net) }}</p>
                    <p class="mt-1 text-xs text-muted-foreground">{{ summary.receipts }} paid receipt{{ summary.receipts === 1 ? '' : 's' }}</p>
                </div>
                <div class="rounded-xl border bg-card p-4">
                    <p class="text-xs uppercase tracking-wide text-muted-foreground">Visiting</p>
                    <p class="mt-1 text-2xl font-semibold">{{ taka(summary.visiting_total) }}</p>
                    <p class="mt-1 text-xs text-muted-foreground">{{ summary.visiting_count }} visit{{ summary.visiting_count === 1 ? '' : 's' }}</p>
                </div>
                <div class="rounded-xl border bg-card p-4">
                    <p class="text-xs uppercase tracking-wide text-muted-foreground">Reporting</p>
                    <p class="mt-1 text-2xl font-semibold">{{ taka(summary.reporting_total) }}</p>
                    <p class="mt-1 text-xs text-muted-foreground">{{ summary.reporting_count }} visit{{ summary.reporting_count === 1 ? '' : 's' }}</p>
                </div>
                <div class="rounded-xl border bg-card p-4">
                    <p class="text-xs uppercase tracking-wide text-muted-foreground">Discount / voided</p>
                    <p class="mt-1 text-2xl font-semibold">{{ taka(summary.discount_total) }}</p>
                    <p class="mt-1 text-xs text-muted-foreground">
                        {{ summary.voided }} voided · {{ taka(summary.voided_total) }}
                    </p>
                </div>
            </div>

            <p class="text-xs text-muted-foreground">
                Listed rates:
                visiting {{ taka(doctor.visiting_fee) }},
                reporting {{ taka(doctor.reporting_fee) }}.
                The ledger uses the amount actually taken, not these rates.
            </p>

            <div class="overflow-hidden rounded-xl border bg-card">
                <table class="w-full min-w-[44rem] text-sm">
                    <thead class="bg-muted/50 text-left text-xs uppercase tracking-wide text-muted-foreground">
                        <tr>
                            <th class="px-4 py-2">Receipt</th>
                            <th class="px-4 py-2">Patient</th>
                            <th class="px-4 py-2">Fee</th>
                            <th class="px-4 py-2">Gross</th>
                            <th class="px-4 py-2">Paid</th>
                            <th class="px-4 py-2">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="row in rows" :key="row.id" :class="row.status === 'voided' ? 'text-muted-foreground' : ''">
                            <td class="px-4 py-3">
                                <a class="font-mono text-sm font-semibold hover:underline" :href="`/admin/appointments/collections/${row.id}/receipt`">
                                    {{ row.receipt_no }}
                                </a>
                                <div class="text-xs text-muted-foreground">{{ row.collected_at_human }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-foreground">{{ row.patient_name }}</div>
                                <div class="text-xs text-muted-foreground">
                                    {{ row.phone }}<span v-if="row.serial"> · #{{ row.serial }}</span>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <div>{{ row.fee_type_label }}</div>
                                <div class="text-xs text-muted-foreground">{{ row.method_label }}</div>
                            </td>
                            <td class="px-4 py-3">{{ taka(row.amount) }}</td>
                            <td class="px-4 py-3 font-semibold">{{ taka(row.paid) }}</td>
                            <td class="px-4 py-3">
                                <Badge :tone="row.status === 'paid' ? 'success' : 'neutral'" dot>
                                    {{ row.status === 'paid' ? 'Paid' : 'Voided' }}
                                </Badge>
                            </td>
                        </tr>
                        <tr v-if="!rows.length">
                            <td colspan="6" class="px-4 py-8 text-center text-muted-foreground">No receipts in this range.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AdminLayout>
</template>
