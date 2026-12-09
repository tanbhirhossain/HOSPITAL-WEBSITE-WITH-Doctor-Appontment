<script setup lang="ts">
import Badge from '../../../../../CORE/Resources/js/Components/ui/Badge.vue';
import Button from '../../../../../CORE/Resources/js/Components/ui/Button.vue';
import PageHeader from '../../../../../CORE/Resources/js/Components/ui/PageHeader.vue';
import Select from '../../../../../CORE/Resources/js/Components/ui/Select.vue';
import AdminLayout from '../../../../../CORE/Resources/js/Layouts/AdminLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { Printer } from 'lucide-vue-next';
import { computed, reactive } from 'vue';

type Status = 'pending' | 'confirmed' | 'rejected' | 'cancelled' | 'completed';

interface ReportRow {
    id: number;
    reference: string;
    name: string;
    phone: string;
    serial: number | null;
    date_human: string | null;
    slot_label: string | null;
    consultation_type: string;
    status: Status;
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
        consultation_fee: number | null;
    } | null;
    summary: {
        total: number;
        pending: number;
        confirmed: number;
        completed: number;
        cancelled: number;
        rejected: number;
        in_person: number;
        online: number;
        billable: number;
        expected_collection: number | null;
    };
    rows: ReportRow[];
}>();

const filters = reactive({
    doctor_id: props.doctor_id ? String(props.doctor_id) : '',
    from: props.from,
    to: props.to,
});

function apply(): void {
    router.get('/admin/appointments/reports', {
        doctor_id: filters.doctor_id || undefined,
        from: filters.from,
        to: filters.to,
    }, { preserveState: true, replace: true });
}

function money(value: number | null): string {
    if (value === null) return '—';

    return `৳${value.toLocaleString('en-BD', { minimumFractionDigits: 0 })}`;
}

const printHref = computed(
    () =>
        `/admin/appointments/reports?print=1&from=${filters.from}&to=${filters.to}${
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

const TONE: Record<Status, 'success' | 'info' | 'danger' | 'neutral'> = {
    pending: 'info',
    confirmed: 'success',
    completed: 'success',
    rejected: 'danger',
    cancelled: 'neutral',
};
</script>

<template>
    <AdminLayout>
        <Head title="Doctor-wise report" />

        <div class="print:hidden">
            <PageHeader
                title="Doctor-wise report"
                description="Serial list, visit mix and expected collection for one doctor over a date range."
                :breadcrumbs="[{ title: 'APPOINTMENT' }, { title: 'Doctor reports' }]"
            >
                <template #actions>
                    <Button variant="outline" href="/admin/appointments">Back to appointments</Button>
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
            <Button type="submit">Show report</Button>
        </form>

        <div v-if="!doctor" class="rounded-xl border bg-card p-8 text-sm text-muted-foreground">
            Pick a doctor to load the serial sheet.
        </div>

        <div v-else class="space-y-6">
            <header class="hidden print:block">
                <p class="text-xs uppercase tracking-widest text-neutral-500">AMZ Hospital Ltd.</p>
                <h1 class="text-2xl font-semibold">Daily serial sheet</h1>
                <p class="text-sm text-neutral-600">{{ doctor.name }} · {{ doctor.department || doctor.specialty || '—' }}</p>
                <p class="text-sm text-neutral-600">{{ from }}{{ from !== to ? ` – ${to}` : '' }}</p>
            </header>

            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4 print:grid-cols-4">
                <div v-for="card in [
                    { label: 'Total', value: summary.total },
                    { label: 'Confirmed', value: summary.confirmed },
                    { label: 'Pending', value: summary.pending },
                    { label: 'Completed', value: summary.completed },
                    { label: 'Cancelled', value: summary.cancelled },
                    { label: 'Rejected', value: summary.rejected },
                    { label: 'In person', value: summary.in_person },
                    { label: 'Online', value: summary.online },
                ]" :key="card.label" class="rounded-xl border bg-card p-4">
                    <p class="text-xs uppercase tracking-wide text-muted-foreground">{{ card.label }}</p>
                    <p class="mt-1 text-2xl font-semibold">{{ card.value }}</p>
                </div>
            </div>

            <div class="rounded-xl border bg-card p-4">
                <p class="text-xs uppercase tracking-wide text-muted-foreground">Expected collection</p>
                <p class="mt-1 text-2xl font-semibold">{{ money(summary.expected_collection) }}</p>
                <p class="mt-1 text-xs text-muted-foreground">
                    {{ summary.billable }} confirmed or completed visit{{ summary.billable === 1 ? '' : 's' }}
                    <span v-if="doctor.consultation_fee !== null"> × {{ money(doctor.consultation_fee) }}</span>
                    <span v-else> · set a consultation fee on the doctor profile to calculate this.</span>
                </p>
            </div>

            <div class="overflow-hidden rounded-xl border bg-card">
                <table class="w-full min-w-[40rem] text-sm">
                    <thead class="bg-muted/50 text-left text-xs uppercase tracking-wide text-muted-foreground">
                        <tr>
                            <th class="px-4 py-2">Serial</th>
                            <th class="px-4 py-2">Patient</th>
                            <th class="px-4 py-2">When</th>
                            <th class="px-4 py-2">Type</th>
                            <th class="px-4 py-2">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="row in rows" :key="row.id">
                            <td class="px-4 py-2 font-mono font-semibold">{{ row.serial ?? '—' }}</td>
                            <td class="px-4 py-2">
                                <div class="font-medium">{{ row.name }}</div>
                                <div class="text-xs text-muted-foreground">{{ row.phone }} · {{ row.reference }}</div>
                            </td>
                            <td class="px-4 py-2">
                                <div>{{ row.date_human }}</div>
                                <div class="text-xs text-muted-foreground">{{ row.slot_label }}</div>
                            </td>
                            <td class="px-4 py-2">{{ row.consultation_type === 'online' ? 'Online' : 'In person' }}</td>
                            <td class="px-4 py-2">
                                <Badge :tone="TONE[row.status]" dot>{{ row.status }}</Badge>
                            </td>
                        </tr>
                        <tr v-if="!rows.length">
                            <td colspan="5" class="px-4 py-8 text-center text-muted-foreground">No bookings in this range.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AdminLayout>
</template>
