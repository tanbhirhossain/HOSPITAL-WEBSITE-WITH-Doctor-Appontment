<script setup lang="ts">
import DataTable from '../../../../../CORE/Resources/js/Components/DataTable/DataTable.vue';
import Button from '../../../../../CORE/Resources/js/Components/ui/Button.vue';
import ConfirmDialog from '../../../../../CORE/Resources/js/Components/ui/ConfirmDialog.vue';
import Dropdown from '../../../../../CORE/Resources/js/Components/ui/Dropdown.vue';
import DropdownItem from '../../../../../CORE/Resources/js/Components/ui/DropdownItem.vue';
import FormField from '../../../../../CORE/Resources/js/Components/ui/FormField.vue';
import Input from '../../../../../CORE/Resources/js/Components/ui/Input.vue';
import Modal from '../../../../../CORE/Resources/js/Components/ui/Modal.vue';
import PageHeader from '../../../../../CORE/Resources/js/Components/ui/PageHeader.vue';
import Select from '../../../../../CORE/Resources/js/Components/ui/Select.vue';
import Textarea from '../../../../../CORE/Resources/js/Components/ui/Textarea.vue';
import { usePermission } from '../../../../../CORE/Resources/js/Composables/usePermission';
import { toast } from '../../../../../CORE/Resources/js/Composables/useToast';
import AdminLayout from '../../../../../CORE/Resources/js/Layouts/AdminLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { CalendarOff, MoreHorizontal, Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import type { DataTableColumn, DataTableFilter, Paginated, SelectOption } from '../../../../../CORE/Resources/js/Types';

interface RestRow {
    id: number;
    doctor_id: number;
    doctor_name: string | null;
    start_date: string | null;
    end_date: string | null;
    period: string;
    type: string;
    type_label: string;
    reason: string | null;
    length_in_days: number;
    is_open_ended: boolean;
    is_active: boolean;
    created_at_human: string | null;
}

const props = defineProps<{
    rests: Paginated<RestRow>;
    filters: Record<string, unknown>;
    query: { search: string; sort: string; direction: 'asc' | 'desc'; per_page: number };
    doctorOptions: SelectOption[];
    typeOptions: SelectOption[];
}>();

const { can } = usePermission();

const columns: DataTableColumn[] = [
    { key: 'doctor.name', label: 'Doctor', sortable: true, width: '14rem' },
    { key: 'start_date', label: 'Period', sortable: true },
    { key: 'type', label: 'Type', sortable: true, width: '9rem', hideBelow: 'md' },
    { key: 'is_active', label: 'Status', sortable: true, align: 'center', width: '7rem', hideBelow: 'lg' },
    { key: 'created_at', label: 'Added', sortable: true, align: 'right', width: '9rem', hideBelow: 'xl' },
];

const filterDefs = computed<DataTableFilter[]>(() => [
    { key: 'doctor_id', label: 'Doctor', options: props.doctorOptions },
    { key: 'type', label: 'Type', options: props.typeOptions },
]);

const form = useForm({
    doctor_id: '' as string | number,
    start_date: '',
    end_date: '',
    type: 'leave',
    reason: '',
    is_active: true,
});

const modalOpen = ref(false);
const editing = ref<RestRow | null>(null);
const isEditing = computed(() => editing.value !== null);

function openCreate(): void {
    editing.value = null;
    form.reset();
    form.clearErrors();
    modalOpen.value = true;
}

function openEdit(row: RestRow): void {
    editing.value = row;
    form.doctor_id = row.doctor_id;
    form.start_date = row.start_date ?? '';
    form.end_date = row.end_date ?? '';
    form.type = row.type;
    form.reason = row.reason ?? '';
    form.is_active = row.is_active;
    form.clearErrors();
    modalOpen.value = true;
}

function closeModal(): void {
    modalOpen.value = false;
    editing.value = null;
    form.reset();
    form.clearErrors();
}

function submit(): void {
    const options = {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            closeModal();
            toast.success({ title: isEditing.value ? 'Time off updated' : 'Time off recorded' });
        },
        onError: () => toast.error({ title: 'Please review the highlighted fields.' }),
    };

    if (editing.value) {
        form.put(`/admin/doctors/time-off/${editing.value.id}`, options);

        return;
    }

    form.post('/admin/doctors/time-off', options);
}

const confirmOpen = ref(false);
const pendingDelete = ref<RestRow | null>(null);
const deleting = ref(false);

function askDelete(row: RestRow): void {
    pendingDelete.value = row;
    confirmOpen.value = true;
}

function confirmDelete(): void {
    if (!pendingDelete.value) {
        return;
    }

    deleting.value = true;

    router.delete(`/admin/doctors/time-off/${pendingDelete.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            toast.success({ title: 'Time off removed' });
            confirmOpen.value = false;
            pendingDelete.value = null;
        },
        onError: () => toast.error({ title: 'That record could not be deleted.' }),
        onFinish: () => (deleting.value = false),
    });
}
</script>

<template>
    <AdminLayout>
        <Head title="Doctor Time Off" />

        <PageHeader
            title="Time Off"
            description="Leave, holidays and other periods a doctor is not consulting. These dates close automatically on the booking calendar."
            :breadcrumbs="[{ title: 'DOCTOR' }, { title: 'Time Off' }]"
        >
            <template #actions>
                <Button v-if="can('doctor-leave.create')" @click="openCreate">
                    <Plus class="size-4" />
                    Record time off
                </Button>
            </template>
        </PageHeader>

        <DataTable
            :columns="columns"
            :rows="rests.data"
            :meta="rests"
            url="/admin/doctors/time-off"
            :only="['rests']"
            :filter-defs="filterDefs"
            :initial-filters="filters"
            :initial-search="query.search"
            :initial-sort="query.sort"
            :initial-direction="query.direction"
            :initial-per-page="query.per_page"
            search-placeholder="Search time off…"
            empty-title="No time off recorded"
            empty-description="Record leave or holidays here and those dates stop being bookable."
        >
            <template #cell-doctor.name="{ row }">
                <span class="truncate text-sm font-medium text-foreground">{{ row.doctor_name ?? '—' }}</span>
            </template>

            <template #cell-start_date="{ row }">
                <div class="min-w-0">
                    <p class="text-sm text-foreground">{{ row.period }}</p>
                    <p class="truncate text-xs text-muted-foreground">
                        {{ row.is_open_ended ? 'Open ended' : `${row.length_in_days} day${row.length_in_days === 1 ? '' : 's'}` }}
                        <template v-if="row.reason"> · {{ row.reason }}</template>
                    </p>
                </div>
            </template>

            <template #cell-type="{ row }">
                <span class="text-sm text-muted-foreground">{{ row.type_label }}</span>
            </template>

            <template #cell-is_active="{ row }">
                <span
                    class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium"
                    :class="row.is_active ? 'bg-rose-100 text-rose-700' : 'bg-muted text-muted-foreground'"
                >
                    {{ row.is_active ? 'Blocking' : 'Ignored' }}
                </span>
            </template>

            <template #cell-created_at="{ row }">
                <span class="text-sm text-muted-foreground">{{ row.created_at_human ?? '—' }}</span>
            </template>

            <template #row-actions="{ row }">
                <Dropdown align="right">
                    <template #trigger="{ toggle }">
                        <Button variant="ghost" size="icon-sm" aria-label="Row actions" @click="toggle">
                            <MoreHorizontal class="size-4" />
                        </Button>
                    </template>

                    <DropdownItem v-if="can('doctor-leave.update')" @click="openEdit(row)">
                        <Pencil class="size-4 text-muted-foreground" />
                        Edit
                    </DropdownItem>

                    <DropdownItem v-if="can('doctor-leave.delete')" tone="danger" @click="askDelete(row)">
                        <Trash2 class="size-4" />
                        Delete
                    </DropdownItem>
                </Dropdown>
            </template>
        </DataTable>

        <Modal
            :open="modalOpen"
            :title="isEditing ? 'Edit time off' : 'Record time off'"
            description="Every date in the range disappears from the booking calendar. Leave the end date blank for an open-ended absence."
            @close="closeModal"
        >
            <form class="space-y-4 p-5" @submit.prevent="submit">
                <FormField label="Doctor" required :error="form.errors.doctor_id">
                    <template #default="{ id, describedBy, invalid }">
                        <Select
                            :id="id"
                            v-model="form.doctor_id"
                            :options="doctorOptions"
                            placeholder="Choose a doctor"
                            :aria-describedby="describedBy"
                            :invalid="invalid"
                        />
                    </template>
                </FormField>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <FormField label="Start date" required :error="form.errors.start_date">
                        <template #default="{ id, describedBy, invalid }">
                            <Input
                                :id="id"
                                v-model="form.start_date"
                                type="date"
                                :aria-describedby="describedBy"
                                :invalid="invalid"
                            />
                        </template>
                    </FormField>

                    <FormField label="End date" hint="Blank = open ended." :error="form.errors.end_date">
                        <template #default="{ id, describedBy, invalid }">
                            <Input
                                :id="id"
                                v-model="form.end_date"
                                type="date"
                                :aria-describedby="describedBy"
                                :invalid="invalid"
                            />
                        </template>
                    </FormField>
                </div>

                <FormField label="Type" required :error="form.errors.type">
                    <template #default="{ id, describedBy, invalid }">
                        <Select
                            :id="id"
                            v-model="form.type"
                            :options="typeOptions"
                            :aria-describedby="describedBy"
                            :invalid="invalid"
                        />
                    </template>
                </FormField>

                <FormField label="Reason" hint="Shown to staff only." :error="form.errors.reason">
                    <template #default="{ id, describedBy, invalid }">
                        <Textarea
                            :id="id"
                            v-model="form.reason"
                            :rows="2"
                            :aria-describedby="describedBy"
                            :invalid="invalid"
                        />
                    </template>
                </FormField>

                <label class="flex items-center gap-2 text-sm text-foreground">
                    <input v-model="form.is_active" type="checkbox" class="size-4 rounded border-border" />
                    Block bookings for these dates
                </label>
            </form>

            <template #footer>
                <Button variant="ghost" :disabled="form.processing" @click="closeModal">Cancel</Button>
                <Button :loading="form.processing" @click="submit">
                    <CalendarOff class="size-4" />
                    {{ isEditing ? 'Save changes' : 'Record time off' }}
                </Button>
            </template>
        </Modal>

        <ConfirmDialog
            :open="confirmOpen"
            title="Delete this time off?"
            message="Those dates become bookable again immediately."
            :processing="deleting"
            @close="confirmOpen = false"
            @confirm="confirmDelete"
        />
    </AdminLayout>
</template>
