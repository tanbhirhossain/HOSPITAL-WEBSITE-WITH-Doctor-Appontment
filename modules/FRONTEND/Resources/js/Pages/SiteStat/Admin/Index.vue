<script setup lang="ts">
import DataTable from '../../../../../../CORE/Resources/js/Components/DataTable/DataTable.vue';
import Badge from '../../../../../../CORE/Resources/js/Components/ui/Badge.vue';
import Button from '../../../../../../CORE/Resources/js/Components/ui/Button.vue';
import ConfirmDialog from '../../../../../../CORE/Resources/js/Components/ui/ConfirmDialog.vue';
import Dropdown from '../../../../../../CORE/Resources/js/Components/ui/Dropdown.vue';
import DropdownItem from '../../../../../../CORE/Resources/js/Components/ui/DropdownItem.vue';
import FormField from '../../../../../../CORE/Resources/js/Components/ui/FormField.vue';
import Input from '../../../../../../CORE/Resources/js/Components/ui/Input.vue';
import Modal from '../../../../../../CORE/Resources/js/Components/ui/Modal.vue';
import PageHeader from '../../../../../../CORE/Resources/js/Components/ui/PageHeader.vue';
import Switch from '../../../../../../CORE/Resources/js/Components/ui/Switch.vue';
import { usePermission } from '../../../../../../CORE/Resources/js/Composables/usePermission';
import { toast } from '../../../../../../CORE/Resources/js/Composables/useToast';
import AdminLayout from '../../../../../../CORE/Resources/js/Layouts/AdminLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { MoreHorizontal, Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import type { DataTableColumn, DataTableFilter, Paginated } from '../../../../../../CORE/Resources/js/Types';

interface StatRow {
    id: number;
    label: string;
    value: string;
    sort_order: number;
    is_active: boolean;
}

const props = defineProps<{
    stats: Paginated<StatRow>;
    filters: Record<string, unknown>;
    query: { search: string; sort: string; direction: 'asc' | 'desc'; per_page: number };
}>();

const { can } = usePermission();

const columns: DataTableColumn[] = [
    { key: 'label', label: 'Label', sortable: true },
    { key: 'value', label: 'Value', sortable: true, width: '8rem' },
    { key: 'sort_order', label: 'Order', sortable: true, align: 'center', width: '6rem', hideBelow: 'xl' },
    { key: 'is_active', label: 'Status', sortable: true, align: 'center', width: '7rem' },
];

const filterDefs = computed<DataTableFilter[]>(() => [
    {
        key: 'is_active',
        label: 'Status',
        options: [
            { value: 1, label: 'Active' },
            { value: 0, label: 'Hidden' },
        ],
    },
]);

type StatForm = {
    label: string;
    value: string;
    sort_order: number;
    is_active: boolean;
};

const blank = (): StatForm => ({
    label: '',
    value: '',
    sort_order: 0,
    is_active: true,
});

const form = useForm<StatForm>(blank());
const modalOpen = ref(false);
const editing = ref<StatRow | null>(null);
const isEditing = computed(() => editing.value !== null);

function openCreate(): void {
    editing.value = null;
    form.reset();
    form.clearErrors();
    Object.assign(form, blank());
    modalOpen.value = true;
}

function openEdit(row: StatRow): void {
    editing.value = row;
    form.label = row.label;
    form.value = row.value;
    form.sort_order = row.sort_order;
    form.is_active = row.is_active;
    form.clearErrors();
    modalOpen.value = true;
}

function closeModal(): void {
    modalOpen.value = false;
    editing.value = null;
    form.reset();
}

function submit(): void {
    const options = {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => closeModal(),
        onError: () => toast.error({ title: 'Please review the highlighted fields.' }),
    };

    if (editing.value) {
        form.put(`/admin/stats/${editing.value.id}`, options);
        return;
    }

    form.post('/admin/stats', options);
}

const confirmOpen = ref(false);
const deleting = ref(false);
const pendingDelete = ref<StatRow | null>(null);

function askDelete(row: StatRow): void {
    pendingDelete.value = row;
    confirmOpen.value = true;
}

function confirmDelete(): void {
    if (!pendingDelete.value) return;
    deleting.value = true;
    form.delete(`/admin/stats/${pendingDelete.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            confirmOpen.value = false;
            pendingDelete.value = null;
        },
        onFinish: () => {
            deleting.value = false;
        },
    });
}
</script>

<template>
    <AdminLayout>
        <Head title="Statistics" />

        <PageHeader
            title="Statistics"
            description="Counters on the homepage black band. The number portion animates when it scrolls into view."
            :breadcrumbs="[{ title: 'Content' }, { title: 'Statistics' }]"
        >
            <template #actions>
                <Button v-if="can('stat.create')" @click="openCreate">
                    <Plus class="size-4" />
                    New statistic
                </Button>
            </template>
        </PageHeader>

        <div class="mt-6">
            <DataTable
                :columns="columns"
                :rows="stats.data"
                :meta="stats"
                url="/admin/stats"
                :only="['stats']"
                :filter-defs="filterDefs"
                :initial-filters="filters"
                :initial-search="query.search"
                :initial-sort="query.sort || 'sort_order'"
                :initial-direction="query.direction || 'asc'"
                :initial-per-page="query.per_page"
                search-placeholder="Search statistics…"
                empty-title="No statistics yet"
                empty-description="Add a counter so the homepage band can fill."
            >
                <template #cell-value="{ row }">
                    <span class="font-semibold tabular-nums">{{ row.value }}</span>
                </template>
                <template #cell-is_active="{ row }">
                    <Badge :tone="row.is_active ? 'success' : 'neutral'" dot>{{ row.is_active ? 'Active' : 'Hidden' }}</Badge>
                </template>
                <template #row-actions="{ row }">
                    <Dropdown align="right">
                        <template #trigger="{ toggle }">
                            <Button variant="ghost" size="icon-sm" aria-label="Row actions" @click="toggle">
                                <MoreHorizontal class="size-4" />
                            </Button>
                        </template>
                        <DropdownItem v-if="can('stat.update')" @click="openEdit(row)">
                            <Pencil class="size-4 text-muted-foreground" />
                            Edit
                        </DropdownItem>
                        <DropdownItem v-if="can('stat.delete')" tone="danger" @click="askDelete(row)">
                            <Trash2 class="size-4" />
                            Delete
                        </DropdownItem>
                    </Dropdown>
                </template>
            </DataTable>
        </div>

        <Modal :open="modalOpen" :title="isEditing ? 'Edit statistic' : 'New statistic'" @close="closeModal">
            <form class="space-y-4 p-5" @submit.prevent="submit">
                <FormField label="Label" required :error="form.errors.label" hint="Shown under the number. e.g. Happy Patients">
                    <Input v-model="form.label" placeholder="Happy Patients" />
                </FormField>
                <FormField label="Value" required :error="form.errors.value" hint="The number portion counts up. Suffixes like K+ stay put — 300K+, 50+, 4.9">
                    <Input v-model="form.value" placeholder="300K+" />
                </FormField>
                <FormField label="Sort order">
                    <Input v-model="form.sort_order" type="number" min="0" />
                </FormField>
                <Switch v-model="form.is_active" label="Visible on the homepage" />
            </form>
            <template #footer>
                <Button variant="ghost" :disabled="form.processing" @click="closeModal">Cancel</Button>
                <Button :loading="form.processing" @click="submit">{{ isEditing ? 'Save changes' : 'Create statistic' }}</Button>
            </template>
        </Modal>

        <ConfirmDialog
            :open="confirmOpen"
            title="Delete this statistic?"
            message="It will disappear from the homepage band. This cannot be undone."
            :processing="deleting"
            @close="confirmOpen = false"
            @confirm="confirmDelete"
        />
    </AdminLayout>
</template>
