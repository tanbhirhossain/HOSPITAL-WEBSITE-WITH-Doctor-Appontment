<script setup lang="ts">
import DataTable from '../../../../../CORE/Resources/js/Components/DataTable/DataTable.vue';
import Badge from '../../../../../CORE/Resources/js/Components/ui/Badge.vue';
import Button from '../../../../../CORE/Resources/js/Components/ui/Button.vue';
import ConfirmDialog from '../../../../../CORE/Resources/js/Components/ui/ConfirmDialog.vue';
import Dropdown from '../../../../../CORE/Resources/js/Components/ui/Dropdown.vue';
import DropdownItem from '../../../../../CORE/Resources/js/Components/ui/DropdownItem.vue';
import FormField from '../../../../../CORE/Resources/js/Components/ui/FormField.vue';
import Input from '../../../../../CORE/Resources/js/Components/ui/Input.vue';
import Modal from '../../../../../CORE/Resources/js/Components/ui/Modal.vue';
import PageHeader from '../../../../../CORE/Resources/js/Components/ui/PageHeader.vue';
import Select from '../../../../../CORE/Resources/js/Components/ui/Select.vue';
import { toast } from '../../../../../CORE/Resources/js/Composables/useToast';
import AdminLayout from '../../../../../CORE/Resources/js/Layouts/AdminLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { usePermission } from '../../../../../CORE/Resources/js/Composables/usePermission';
import {
    Banknote,
    CalendarCheck,
    Plus,
    CheckCircle2,
    MoreHorizontal,
    Printer,
    RotateCcw,
    Undo2,
    XCircle,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import type { DataTableColumn, DataTableFilter, DateRangeValue, Paginated } from '../../../../../CORE/Resources/js/Types';

type Status = 'pending' | 'confirmed' | 'rejected' | 'cancelled' | 'completed';

interface AppointmentRow {
    id: number;
    reference: string;
    name: string;
    phone: string;
    email: string | null;
    doctor: string | null;
    doctor_id: number | null;
    date: string | null;
    date_human: string | null;
    slot: string | null;
    slot_label: string | null;
    consultation_type: string;
    status: Status;
    serial: number | null;
    serial_mode: string | null;
    suggested_serial: number | null;
    notes: string | null;
    rejection_reason: string | null;
    created_at_human: string | null;
    patient_type: string | null;
    visiting_fee: number | null;
    reporting_fee: number | null;
    can_collect_fee: boolean;
    fee: {
        id: number;
        receipt_no: string | null;
        paid: number;
        fee_type: string;
        status: string;
    } | null;
}

const { can } = usePermission();

const props = defineProps<{
    appointments: Paginated<AppointmentRow>;
    doctors: Record<number, string>;
    statuses: string[];
    filters: Record<string, unknown>;
    query: { search: string; sort: string; direction: 'asc' | 'desc'; per_page: number };
    serial_mode: 'auto' | 'manual';
    fee_types: string[];
    payment_methods: string[];
    fee_type_labels: Record<string, string>;
    payment_method_labels: Record<string, string>;
}>();

const TONE: Record<Status, 'success' | 'info' | 'danger' | 'neutral'> = {
    pending: 'info',
    confirmed: 'success',
    completed: 'success',
    rejected: 'danger',
    cancelled: 'neutral',
};

const table = ref<{ setFilter: (key: string, value: unknown) => void } | null>(null);

const dateRange = computed<DateRangeValue>(() => {
    const value = props.filters.appointment_date;

    if (value && typeof value === 'object' && !Array.isArray(value)) {
        return value as DateRangeValue;
    }

    return {};
});

function setDate(part: 'from' | 'to', value: string): void {
    table.value?.setFilter('appointment_date', {
        from: part === 'from' ? value : dateRange.value.from,
        to: part === 'to' ? value : dateRange.value.to,
    });
}

const filterDefs = computed<DataTableFilter[]>(() => [
    {
        key: 'status',
        label: 'Status',
        options: props.statuses.map((s) => ({
            value: s,
            label: s.charAt(0).toUpperCase() + s.slice(1),
        })),
    },
    {
        key: 'doctor_id',
        label: 'Doctor',
        options: Object.entries(props.doctors).map(([id, name]) => ({
            value: Number(id),
            label: name,
        })),
    },
]);

const columns: DataTableColumn[] = [
    { key: 'serial', label: 'Serial', sortable: true, width: '5rem' },
    { key: 'name', label: 'Patient', sortable: true },
    { key: 'doctor', label: 'Doctor', sortable: false, hideBelow: 'md' },
    { key: 'date', label: 'When', sortable: true },
    { key: 'contact', label: 'Contact', sortable: false, hideBelow: 'xl' },
    { key: 'consultation_type', label: 'Type', sortable: false, width: '8rem', hideBelow: 'lg' },
    { key: 'fee', label: 'Fee', sortable: false, width: '7rem', hideBelow: 'md' },
    { key: 'status', label: 'Status', sortable: true, align: 'center', width: '8rem' },
];

const acting = ref(false);

function move(url: string, message: string, payload: Record<string, unknown> = {}): void {
    if (acting.value) return;
    acting.value = true;

    router.patch(url, payload, {
        preserveScroll: true,
        onSuccess: () => toast.success({ title: message }),
        onError: () => toast.error({ title: 'That change was not possible.' }),
        onFinish: () => (acting.value = false),
    });
}

const confirmOpen = ref(false);
const pendingAction = ref<{ row: AppointmentRow; url: string; message: string } | null>(null);

function ask(row: AppointmentRow, url: string, message: string): void {
    pendingAction.value = { row, url, message };
    confirmOpen.value = true;
}

function runPending(): void {
    const action = pendingAction.value;
    if (!action) return;

    confirmOpen.value = false;
    move(action.url, action.message);
}

/* ----------------------------- approval ------------------------------ */
const approveOpen = ref(false);
const approveRow = ref<AppointmentRow | null>(null);
const approveMode = ref<'auto' | 'manual'>(props.serial_mode);
const approveSerial = ref<number | ''>('');

function openApprove(row: AppointmentRow): void {
    approveRow.value = row;
    approveMode.value = props.serial_mode;
    approveSerial.value = row.suggested_serial ?? '';
    approveOpen.value = true;
}

function submitApprove(): void {
    const row = approveRow.value;
    if (!row) return;

    acting.value = true;

    router.patch(
        `/admin/appointments/${row.id}/confirm`,
        {
            serial_mode: approveMode.value,
            serial: approveMode.value === 'manual' ? approveSerial.value || null : null,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                toast.success({ title: 'Appointment confirmed' });
                approveOpen.value = false;
                approveRow.value = null;
            },
            onError: (errors) => {
                const first = Object.values(errors)[0];
                toast.error({ title: typeof first === 'string' ? first : 'That change was not possible.' });
            },
            onFinish: () => (acting.value = false),
        },
    );
}

/* ----------------------------- rejection ------------------------------ */
const rejectOpen = ref(false);
const rejectRow = ref<AppointmentRow | null>(null);
const rejectReason = ref('');

function openReject(row: AppointmentRow): void {
    rejectRow.value = row;
    rejectReason.value = '';
    rejectOpen.value = true;
}

function taka(value: number | null | undefined): string {
    if (value === null || value === undefined) return '—';

    return `৳${Number(value).toLocaleString('en-BD', { minimumFractionDigits: 0, maximumFractionDigits: 2 })}`;
}

/* ----------------------------- fee collection ------------------------- */
const collectOpen = ref(false);
const collectRow = ref<AppointmentRow | null>(null);
const collectType = ref('visiting');
const collectAmount = ref<number | ''>('');
const collectDiscount = ref<number | ''>(0);
const collectMethod = ref('cash');
const collectNotes = ref('');

function listedFeeFor(row: AppointmentRow, type: string): number | null {
    return type === 'reporting' ? row.reporting_fee : row.visiting_fee;
}

function openCollect(row: AppointmentRow): void {
    collectRow.value = row;
    collectType.value = row.patient_type === 'returning' ? 'reporting' : 'visiting';
    collectAmount.value = listedFeeFor(row, collectType.value) ?? '';
    collectDiscount.value = 0;
    collectMethod.value = 'cash';
    collectNotes.value = '';
    collectOpen.value = true;
}

function setCollectType(type: string): void {
    collectType.value = type;
    if (collectRow.value) {
        collectAmount.value = listedFeeFor(collectRow.value, type) ?? collectAmount.value;
    }
}

const collectDue = computed(() => Math.max(0, Number(collectAmount.value || 0) - Number(collectDiscount.value || 0)));

const collectAmountHint = computed(() => {
    const row = collectRow.value;
    if (!row) {
        return 'Enter the visiting or reporting fee';
    }
    const listed = listedFeeFor(row, collectType.value);
    const label = (props.fee_type_labels?.[collectType.value] ?? collectType.value).toString().toLowerCase();
    if (listed != null) {
        return `Listed ${label} fee: ${taka(listed)}`;
    }
    return `No listed ${label} fee — enter the amount`;
});

const collectPaymentOptions = computed(() =>
    props.payment_methods.map((method) => ({ value: method, label: props.payment_method_labels[method] ?? method })),
);

function submitCollect(): void {
    const row = collectRow.value;
    if (!row) return;

    acting.value = true;

    router.post(
        `/admin/appointments/${row.id}/collect`,
        {
            fee_type: collectType.value,
            amount: collectAmount.value || null,
            discount: collectDiscount.value || 0,
            payment_method: collectMethod.value,
            notes: collectNotes.value || null,
        },
        {
            preserveScroll: true,
            onSuccess: (page) => {
                const flash = (page.props as { flash?: { error?: string } }).flash;
                if (flash?.error) {
                    toast.error({ title: flash.error });
                    return;
                }
                collectOpen.value = false;
                collectRow.value = null;
            },
            onError: (errors) => {
                const first = Object.values(errors)[0];
                toast.error({ title: typeof first === 'string' ? first : 'That fee could not be collected.' });
            },
            onFinish: () => (acting.value = false),
        },
    );
}

function submitReject(): void {
    const row = rejectRow.value;
    if (!row) return;

    acting.value = true;

    router.patch(
        `/admin/appointments/${row.id}/reject`,
        { reason: rejectReason.value || null },
        {
            preserveScroll: true,
            onSuccess: () => {
                toast.success({ title: 'Appointment rejected' });
                rejectOpen.value = false;
                rejectRow.value = null;
            },
            onError: () => toast.error({ title: 'That change was not possible.' }),
            onFinish: () => (acting.value = false),
        },
    );
}
</script>

<template>
    <AdminLayout>
        <Head title="Appointments" />

        <PageHeader
            title="Appointments"
            description="Review booking requests, issue a serial, or free the slot for someone else."
            :breadcrumbs="[{ title: 'APPOINTMENT' }, { title: 'Appointments' }]"
        >
            <template #actions>
                <Button v-if="can('appointment.report')" variant="outline" href="/admin/appointments/reports">
                    Doctor reports
                </Button>
                <Button v-if="can('fee.view')" variant="outline" href="/admin/appointments/collections">
                    Fee collection
                </Button>
                <a
                    v-if="can('appointment.create')"
                    href="/admin/appointments/create"
                    class="inline-flex h-9 items-center gap-2 rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground"
                >
                    <Plus class="size-4" />
                    Add appointment
                </a>
            </template>
        </PageHeader>

        <DataTable
            ref="table"
            :columns="columns"
            :rows="appointments.data"
            :meta="appointments"
            url="/admin/appointments"
            :only="['appointments']"
            :filter-defs="filterDefs"
            :initial-filters="filters"
            :initial-search="query.search"
            :initial-sort="query.sort || 'appointment_date'"
            :initial-direction="query.direction"
            :initial-per-page="query.per_page"
            search-placeholder="Search by patient, phone or email…"
            empty-title="No appointments yet"
            empty-description="Bookings made from the public form will appear here."
        >
            <template #toolbar>
                <label class="flex items-center gap-2 text-xs text-muted-foreground">
                    From
                    <input
                        type="date"
                        class="h-8 rounded-md border border-input bg-background px-2 text-sm text-foreground"
                        :value="dateRange.from ?? ''"
                        @change="setDate('from', ($event.target as HTMLInputElement).value)"
                    />
                </label>
                <label class="flex items-center gap-2 text-xs text-muted-foreground">
                    To
                    <input
                        type="date"
                        class="h-8 rounded-md border border-input bg-background px-2 text-sm text-foreground"
                        :value="dateRange.to ?? ''"
                        @change="setDate('to', ($event.target as HTMLInputElement).value)"
                    />
                </label>
            </template>

            <template #cell-serial="{ row }">
                <span v-if="row.serial" class="font-mono text-sm font-semibold text-foreground">{{ row.serial }}</span>
                <span v-else class="text-xs text-muted-foreground">—</span>
            </template>

            <template #cell-name="{ row }">
                <div class="min-w-0">
                    <div class="truncate font-medium text-foreground">{{ row.name }}</div>
                    <div class="truncate text-xs text-muted-foreground">{{ row.phone }} · {{ row.reference }}</div>
                </div>
            </template>

            <template #cell-doctor="{ row }">
                <span class="text-sm text-muted-foreground">{{ row.doctor ?? '—' }}</span>
            </template>

            <template #cell-date="{ row }">
                <div class="min-w-0">
                    <div class="text-sm text-foreground">{{ row.date_human ?? '—' }}</div>
                    <div class="text-xs text-muted-foreground">{{ row.slot_label }}</div>
                </div>
            </template>

            <template #cell-contact="{ row }">
                <div class="min-w-0">
                    <div class="truncate text-sm text-muted-foreground">{{ row.email || '—' }}</div>
                    <div class="truncate text-xs text-muted-foreground" :title="row.notes || ''">
                        {{ row.rejection_reason ? 'Reason: ' + row.rejection_reason : (row.notes || '—') }}
                    </div>
                </div>
            </template>

            <template #cell-consultation_type="{ row }">
                <span class="text-sm text-muted-foreground">
                    {{ row.consultation_type === 'online' ? 'Video' : 'In-Person' }}
                </span>
            </template>

            <template #cell-fee="{ row }">
                <span v-if="row.fee" class="text-sm font-medium text-emerald-700">{{ taka(row.fee.paid) }}</span>
                <span v-else-if="row.can_collect_fee" class="text-xs text-amber-700">Due</span>
                <span v-else class="text-xs text-muted-foreground">—</span>
            </template>

            <template #cell-status="{ row }">
                <Badge :tone="TONE[row.status] ?? 'neutral'" dot>
                    {{ row.status.charAt(0).toUpperCase() + row.status.slice(1) }}
                </Badge>
            </template>

            <template #row-actions="{ row }">
                <Dropdown align="right">
                    <template #trigger="{ toggle }">
                        <Button variant="ghost" size="icon-sm" aria-label="Row actions" @click="toggle">
                            <MoreHorizontal class="size-4" />
                        </Button>
                    </template>

                    <DropdownItem v-if="row.status === 'pending' && can('appointment.confirm')" @click="openApprove(row)">
                        <CheckCircle2 class="size-4 text-emerald-600" />
                        Confirm &amp; issue serial
                    </DropdownItem>

                    <DropdownItem
                        v-if="row.status === 'confirmed' && can('appointment.complete')"
                        @click="ask(row, `/admin/appointments/${row.id}/complete`, 'Marked complete')"
                    >
                        <CalendarCheck class="size-4 text-emerald-600" />
                        Mark complete
                    </DropdownItem>

                    <DropdownItem v-if="row.can_collect_fee && can('fee.collect')" @click="openCollect(row)">
                        <Banknote class="size-4 text-emerald-600" />
                        Collect fee
                    </DropdownItem>

                    <DropdownItem v-if="row.fee" as="a" :href="`/admin/appointments/collections/${row.fee.id}/receipt`">
                        <Printer class="size-4 text-muted-foreground" />
                        Print receipt
                    </DropdownItem>

                    <DropdownItem v-if="row.serial" as="a" :href="`/admin/appointments/${row.id}/token`">
                        <Printer class="size-4 text-muted-foreground" />
                        Print token
                    </DropdownItem>

                    <DropdownItem
                        v-if="(row.status === 'pending' || row.status === 'confirmed') && can('appointment.reject')"
                        @click="openReject(row)"
                    >
                        <XCircle class="size-4 text-red-600" />
                        Reject
                    </DropdownItem>

                    <DropdownItem
                        v-if="(row.status === 'pending' || row.status === 'confirmed') && can('appointment.cancel')"
                        @click="ask(row, `/admin/appointments/${row.id}/cancel`, 'Appointment cancelled')"
                    >
                        <Undo2 class="size-4 text-muted-foreground" />
                        Cancel
                    </DropdownItem>

                    <DropdownItem
                        v-if="(row.status === 'cancelled' || row.status === 'rejected') && can('appointment.update')"
                        @click="ask(row, `/admin/appointments/${row.id}/reopen`, 'Appointment reopened')"
                    >
                        <RotateCcw class="size-4 text-muted-foreground" />
                        Reopen
                    </DropdownItem>
                </Dropdown>
            </template>
        </DataTable>

        <Modal
            :open="approveOpen"
            title="Confirm this appointment?"
            :description="
                approveRow
                    ? `Issue a serial for ${approveRow.name} with ${approveRow.doctor ?? 'the doctor'} on ${approveRow.date_human ?? 'the chosen day'}.`
                    : ''
            "
            @close="approveOpen = false"
        >
            <div class="space-y-4 p-5">
                <div class="flex gap-2">
                    <button
                        type="button"
                        class="flex-1 rounded-lg border px-3 py-2 text-sm"
                        :class="approveMode === 'auto' ? 'border-neutral-900 bg-neutral-900 text-white' : 'border-input'"
                        @click="approveMode = 'auto'"
                    >
                        Automatic serial
                    </button>
                    <button
                        type="button"
                        class="flex-1 rounded-lg border px-3 py-2 text-sm"
                        :class="approveMode === 'manual' ? 'border-neutral-900 bg-neutral-900 text-white' : 'border-input'"
                        @click="approveMode = 'manual'"
                    >
                        Manual serial
                    </button>
                </div>

                <p v-if="approveMode === 'auto'" class="text-sm text-muted-foreground">
                    Next number for this doctor on this day:
                    <span class="font-mono font-semibold text-foreground">#{{ approveRow?.suggested_serial ?? '—' }}</span>
                </p>

                <FormField v-else label="Serial number" hint="Must be unused for this doctor on this day.">
                    <Input v-model="approveSerial" type="number" min="1" />
                </FormField>
            </div>

            <template #footer>
                <Button variant="ghost" :disabled="acting" @click="approveOpen = false">Keep pending</Button>
                <Button :loading="acting" @click="submitApprove">Confirm &amp; issue serial</Button>
            </template>
        </Modal>

        <Modal
            :open="rejectOpen"
            title="Reject this appointment?"
            :description="
                rejectRow
                    ? `This releases the slot booked by ${rejectRow.name}. Add a reason if you would like it recorded.`
                    : ''
            "
            @close="rejectOpen = false"
        >
            <div class="p-5">
                <FormField label="Reason (optional)">
                    <template #default="{ id, describedBy, invalid }">
                        <textarea
                            :id="id"
                            v-model="rejectReason"
                            rows="3"
                            :aria-describedby="describedBy"
                            :aria-invalid="invalid"
                            placeholder="e.g. Doctor unavailable at this time"
                            class="flex w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                        ></textarea>
                    </template>
                </FormField>
            </div>

            <template #footer>
                <Button variant="ghost" :disabled="acting" @click="rejectOpen = false">Keep it</Button>
                <Button variant="danger" :loading="acting" @click="submitReject">Reject appointment</Button>
            </template>
        </Modal>

        <Modal
            :open="collectOpen"
            title="Collect fee"
            :description="
                collectRow
                    ? `Take payment for ${collectRow.name} with ${collectRow.doctor ?? 'the doctor'}.`
                    : ''
            "
            @close="collectOpen = false"
        >
            <div class="space-y-4 p-5">
                <div class="flex gap-2">
                    <button
                        v-for="type in fee_types"
                        :key="type"
                        type="button"
                        class="flex-1 rounded-lg border px-3 py-2 text-sm"
                        :class="collectType === type ? 'border-neutral-900 bg-neutral-900 text-white' : 'border-input'"
                        @click="setCollectType(type)"
                    >
                        {{ fee_type_labels[type] }}
                    </button>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <FormField label="Amount (BDT)" :hint="collectAmountHint">
                        <Input
                            v-model="collectAmount"
                            type="number"
                            min="0"
                            step="1"
                            :placeholder="collectRow ? String(listedFeeFor(collectRow, collectType) ?? '') : ''"
                        />
                    </FormField>
                    <FormField label="Discount">
                        <Input v-model="collectDiscount" type="number" min="0" step="1" />
                    </FormField>
                </div>

                <FormField label="Payment">
                    <Select v-model="collectMethod" :options="collectPaymentOptions" placeholder="Payment method" />
                </FormField>

                <FormField label="Notes">
                    <Input v-model="collectNotes" />
                </FormField>

                <p class="text-sm text-muted-foreground">
                    Due <span class="font-semibold text-foreground">{{ taka(collectDue) }}</span>
                </p>
            </div>

            <template #footer>
                <Button variant="ghost" :disabled="acting" @click="collectOpen = false">Cancel</Button>
                <Button :loading="acting" @click="submitCollect">Collect &amp; print</Button>
            </template>
        </Modal>

        <ConfirmDialog
            :open="confirmOpen"
            :title="pendingAction?.message ?? 'Confirm this change?'"
            :message="
                pendingAction
                    ? `This affects the booking for ${pendingAction.row.name}.`
                    : ''
            "
            :processing="acting"
            @close="confirmOpen = false"
            @confirm="runPending"
        />
    </AdminLayout>
</template>
