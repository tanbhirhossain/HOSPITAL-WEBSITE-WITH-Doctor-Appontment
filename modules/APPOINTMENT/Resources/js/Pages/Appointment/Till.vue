<script setup lang="ts">
import Badge from '../../../../../CORE/Resources/js/Components/ui/Badge.vue';
import Button from '../../../../../CORE/Resources/js/Components/ui/Button.vue';
import ConfirmDialog from '../../../../../CORE/Resources/js/Components/ui/ConfirmDialog.vue';
import FormField from '../../../../../CORE/Resources/js/Components/ui/FormField.vue';
import Input from '../../../../../CORE/Resources/js/Components/ui/Input.vue';
import PageHeader from '../../../../../CORE/Resources/js/Components/ui/PageHeader.vue';
import Select from '../../../../../CORE/Resources/js/Components/ui/Select.vue';
import AdminLayout from '../../../../../CORE/Resources/js/Layouts/AdminLayout.vue';
import { toast } from '../../../../../CORE/Resources/js/Composables/useToast';
import { usePermission } from '../../../../../CORE/Resources/js/Composables/usePermission';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Banknote, Printer, Undo2 } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

interface DoctorFee {
    id: number;
    name: string;
    visiting_fee: number | null;
    reporting_fee: number | null;
}

interface ReceiptRow {
    id: number;
    receipt_no: string | null;
    doctor: string | null;
    patient_name: string;
    phone: string;
    serial: number | null;
    fee_type: string;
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
    doctor_fees: DoctorFee[];
    doctor_id: number | null;
    day: string;
    status: string | null;
    fee_types: string[];
    payment_methods: string[];
    type_labels: Record<string, string>;
    method_labels: Record<string, string>;
    summary: {
        receipts: number;
        visiting_total: number;
        reporting_total: number;
        discount_total: number;
        net: number;
        voided: number;
    };
    rows: ReceiptRow[];
}>();

const { can } = usePermission();

function taka(value: number | null | undefined): string {
    if (value === null || value === undefined) return '—';

    return `৳${Number(value).toLocaleString('en-BD', { minimumFractionDigits: 0, maximumFractionDigits: 2 })}`;
}

const filters = ref({
    doctor_id: props.doctor_id ? String(props.doctor_id) : '',
    day: props.day,
    status: props.status ?? '',
});

function applyFilters(): void {
    router.get(
        '/admin/appointments/collections',
        {
            doctor_id: filters.value.doctor_id || undefined,
            day: filters.value.day,
            status: filters.value.status || undefined,
        },
        { preserveState: true, replace: true },
    );
}

const walkIn = useForm({
    doctor_id: '' as number | '',
    name: '',
    phone: '',
    fee_type: 'visiting',
    amount: '' as number | '',
    discount: 0 as number | '',
    payment_method: 'cash',
    notes: '',
});

const selectedDoctor = computed(() => props.doctor_fees.find((d) => d.id === Number(walkIn.doctor_id)) ?? null);

function listedFee(type: string): number | null {
    if (!selectedDoctor.value) return null;

    return type === 'reporting' ? selectedDoctor.value.reporting_fee : selectedDoctor.value.visiting_fee;
}

watch(
    () => [walkIn.doctor_id, walkIn.fee_type],
    () => {
        const listed = listedFee(walkIn.fee_type);
        walkIn.amount = listed ?? '';
    },
);

const amountHint = computed(() => {
    const listed = listedFee(walkIn.fee_type);
    const label = (props.type_labels[walkIn.fee_type] ?? walkIn.fee_type).toLowerCase();
    if (listed != null) {
        return `Listed ${label} fee: ${taka(listed)}`;
    }
    if (!selectedDoctor.value) {
        return 'Pick a doctor to load the visiting or reporting fee';
    }
    return `No listed ${label} fee — enter the amount`;
});

const amountPlaceholder = computed(() => {
    const listed = listedFee(walkIn.fee_type);
    return listed != null ? String(listed) : '';
});

const doctorFeeOptions = computed(() => [
    { value: '', label: 'Select a doctor' },
    ...props.doctor_fees.map((d) => ({ value: d.id, label: d.name })),
]);

const doctorFilterOptions = computed(() => [
    { value: '', label: 'All doctors' },
    ...Object.entries(props.doctors).map(([id, name]) => ({ value: String(id), label: String(name) })),
]);

const paymentOptions = computed(() =>
    props.payment_methods.map((method) => ({ value: method, label: props.method_labels[method] ?? method })),
);

const statusOptions = [
    { value: '', label: 'All' },
    { value: 'paid', label: 'Paid' },
    { value: 'voided', label: 'Voided' },
];

const due = computed(() => {
    const amount = Number(walkIn.amount || 0);
    const discount = Number(walkIn.discount || 0);

    return Math.max(0, amount - discount);
});

function collectWalkIn(): void {
    walkIn.post('/admin/appointments/collections', {
        preserveScroll: true,
        onSuccess: (page) => {
            const flash = (page.props as { flash?: { error?: string } }).flash;
            if (flash?.error) {
                toast.error({ title: flash.error });
            }
        },
        onError: (errors) => {
            const first = Object.values(errors)[0];
            toast.error({ title: typeof first === 'string' ? first : 'Could not collect this fee.' });
        },
    });
}

const voidOpen = ref(false);
const voidRow = ref<ReceiptRow | null>(null);
const voidReason = ref('');
const voiding = ref(false);

function askVoid(row: ReceiptRow): void {
    voidRow.value = row;
    voidReason.value = '';
    voidOpen.value = true;
}

function confirmVoid(): void {
    if (!voidRow.value) return;

    voiding.value = true;

    router.patch(
        `/admin/appointments/collections/${voidRow.value.id}/void`,
        { reason: voidReason.value || null },
        {
            preserveScroll: true,
            onSuccess: () => {
                toast.success({ title: 'Receipt voided' });
                voidOpen.value = false;
                voidRow.value = null;
            },
            onError: () => toast.error({ title: 'That receipt could not be voided.' }),
            onFinish: () => (voiding.value = false),
        },
    );
}
</script>

<template>
    <AdminLayout>
        <Head title="Fee collection" />

        <PageHeader
            title="Fee collection"
            description="Take visiting and reporting fees, print a money receipt, and see today's till."
            :breadcrumbs="[{ title: 'APPOINTMENT' }, { title: 'Fee collection' }]"
        >
            <template #actions>
                <Button variant="outline" href="/admin/appointments">Appointments</Button>
                <Button v-if="can('fee.view')" variant="outline" href="/admin/appointments/ledger">Doctor ledger</Button>
            </template>
        </PageHeader>

        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-xl border bg-card p-4">
                <p class="text-xs uppercase tracking-wide text-muted-foreground">Collected today</p>
                <p class="mt-1 text-2xl font-semibold">{{ taka(summary.net) }}</p>
                <p class="mt-1 text-xs text-muted-foreground">{{ summary.receipts }} receipt{{ summary.receipts === 1 ? '' : 's' }}</p>
            </div>
            <div class="rounded-xl border bg-card p-4">
                <p class="text-xs uppercase tracking-wide text-muted-foreground">Visiting</p>
                <p class="mt-1 text-2xl font-semibold">{{ taka(summary.visiting_total) }}</p>
            </div>
            <div class="rounded-xl border bg-card p-4">
                <p class="text-xs uppercase tracking-wide text-muted-foreground">Reporting</p>
                <p class="mt-1 text-2xl font-semibold">{{ taka(summary.reporting_total) }}</p>
            </div>
            <div class="rounded-xl border bg-card p-4">
                <p class="text-xs uppercase tracking-wide text-muted-foreground">Discount / voided</p>
                <p class="mt-1 text-2xl font-semibold">{{ taka(summary.discount_total) }}</p>
                <p class="mt-1 text-xs text-muted-foreground">{{ summary.voided }} voided</p>
            </div>
        </div>

        <div class="mt-6 grid gap-6 xl:grid-cols-[minmax(0,22rem)_minmax(0,1fr)]">
            <section v-if="can('fee.collect')" class="rounded-xl border bg-card p-5">
                <div class="flex items-center gap-2">
                    <Banknote class="size-4 text-muted-foreground" />
                    <h2 class="text-sm font-semibold">Walk-in receipt</h2>
                </div>
                <p class="mt-1 text-xs text-muted-foreground">
                    For a patient who did not book. Confirmed appointments are collected from the appointments list.
                </p>

                <form class="mt-4 space-y-4" @submit.prevent="collectWalkIn">
                    <FormField label="Doctor" :error="walkIn.errors.doctor_id" required>
                        <Select v-model="walkIn.doctor_id" :options="doctorFeeOptions" placeholder="Select a doctor" :invalid="Boolean(walkIn.errors.doctor_id)" />
                    </FormField>

                    <FormField label="Patient name" :error="walkIn.errors.name" required>
                        <Input v-model="walkIn.name" />
                    </FormField>

                    <FormField label="Phone" :error="walkIn.errors.phone" required>
                        <Input v-model="walkIn.phone" />
                    </FormField>

                    <FormField label="Fee type" :error="walkIn.errors.fee_type">
                        <div class="flex gap-2">
                            <button
                                v-for="type in fee_types"
                                :key="type"
                                type="button"
                                class="flex-1 rounded-lg border px-3 py-2 text-sm"
                                :class="walkIn.fee_type === type ? 'border-neutral-900 bg-neutral-900 text-white' : 'border-input'"
                                @click="walkIn.fee_type = type"
                            >
                                {{ type_labels[type] }}
                            </button>
                        </div>
                    </FormField>

                    <div class="grid grid-cols-2 gap-3">
                        <FormField label="Amount" :error="walkIn.errors.amount" :hint="amountHint" required>
                            <Input v-model="walkIn.amount" type="number" min="0" step="1" :placeholder="amountPlaceholder" />
                        </FormField>
                        <FormField label="Discount" :error="walkIn.errors.discount">
                            <Input v-model="walkIn.discount" type="number" min="0" step="1" />
                        </FormField>
                    </div>

                    <FormField label="Payment" :error="walkIn.errors.payment_method">
                        <Select v-model="walkIn.payment_method" :options="paymentOptions" placeholder="Payment method" />
                    </FormField>

                    <FormField label="Notes" :error="walkIn.errors.notes">
                        <Input v-model="walkIn.notes" />
                    </FormField>

                    <div class="flex items-center justify-between border-t pt-4">
                        <p class="text-sm text-muted-foreground">
                            Due
                            <span class="font-semibold text-foreground">{{ taka(due) }}</span>
                        </p>
                        <Button type="submit" :loading="walkIn.processing">Collect &amp; print</Button>
                    </div>
                </form>
            </section>

            <section class="min-w-0 space-y-4">
                <form class="flex flex-wrap items-end gap-3 rounded-xl border bg-card p-4" @submit.prevent="applyFilters">
                    <label class="flex min-w-56 flex-col gap-1 text-xs font-medium text-muted-foreground">
                        Doctor
                        <Select v-model="filters.doctor_id" :options="doctorFilterOptions" placeholder="All doctors" />
                    </label>
                    <label class="flex flex-col gap-1 text-xs font-medium text-muted-foreground">
                        Day
                        <input v-model="filters.day" type="date" class="h-9 rounded-md border border-input bg-background px-3 text-sm text-foreground" />
                    </label>
                    <label class="flex min-w-40 flex-col gap-1 text-xs font-medium text-muted-foreground">
                        Status
                        <Select v-model="filters.status" :options="statusOptions" placeholder="All" />
                    </label>
                    <Button type="submit">Show</Button>
                </form>

                <div class="overflow-hidden rounded-xl border bg-card">
                    <table class="w-full min-w-[40rem] text-sm">
                        <thead class="bg-muted/50 text-left text-xs uppercase tracking-wide text-muted-foreground">
                            <tr>
                                <th class="px-4 py-2">Receipt</th>
                                <th class="px-4 py-2">Patient</th>
                                <th class="px-4 py-2">Fee</th>
                                <th class="px-4 py-2">Paid</th>
                                <th class="px-4 py-2">Status</th>
                                <th class="px-4 py-2" />
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr v-for="row in rows" :key="row.id">
                                <td class="px-4 py-3">
                                    <div class="font-mono text-sm font-semibold">{{ row.receipt_no }}</div>
                                    <div class="text-xs text-muted-foreground">{{ row.collected_at_human }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium">{{ row.patient_name }}</div>
                                    <div class="text-xs text-muted-foreground">
                                        {{ row.doctor }}<span v-if="row.serial"> · #{{ row.serial }}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <div>{{ row.fee_type_label }}</div>
                                    <div class="text-xs text-muted-foreground">{{ row.method_label }}</div>
                                </td>
                                <td class="px-4 py-3 font-semibold">{{ taka(row.paid) }}</td>
                                <td class="px-4 py-3">
                                    <Badge :tone="row.status === 'paid' ? 'success' : 'neutral'" dot>
                                        {{ row.status === 'paid' ? 'Paid' : 'Voided' }}
                                    </Badge>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex justify-end gap-1">
                                        <Button variant="ghost" size="sm" :href="`/admin/appointments/collections/${row.id}/receipt`">
                                            <Printer class="size-4" />
                                            Print
                                        </Button>
                                        <Button
                                            v-if="row.status === 'paid' && can('fee.void')"
                                            variant="ghost"
                                            size="sm"
                                            @click="askVoid(row)"
                                        >
                                            <Undo2 class="size-4" />
                                            Void
                                        </Button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="!rows.length">
                                <td colspan="6" class="px-4 py-10 text-center text-muted-foreground">
                                    No receipts on this day.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <ConfirmDialog
            :open="voidOpen"
            title="Void this receipt?"
            :message="voidRow ? `This reverses ${voidRow.receipt_no} for ${voidRow.patient_name}. The appointment can be collected again.` : ''"
            confirm-label="Void receipt"
            :processing="voiding"
            @close="voidOpen = false"
            @confirm="confirmVoid"
        >
            <label class="block text-sm">
                <span class="mb-1 block text-xs font-medium text-muted-foreground">Reason (optional)</span>
                <input v-model="voidReason" class="h-9 w-full rounded-md border border-input bg-background px-3 text-sm" />
            </label>
        </ConfirmDialog>
    </AdminLayout>
</template>
