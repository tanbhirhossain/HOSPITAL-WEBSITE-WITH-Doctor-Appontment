<script setup lang="ts">
import DataTable from '../../../../../../CORE/Resources/js/Components/DataTable/DataTable.vue';
import Badge from '../../../../../../CORE/Resources/js/Components/ui/Badge.vue';
import Button from '../../../../../../CORE/Resources/js/Components/ui/Button.vue';
import ConfirmDialog from '../../../../../../CORE/Resources/js/Components/ui/ConfirmDialog.vue';
import Dropdown from '../../../../../../CORE/Resources/js/Components/ui/Dropdown.vue';
import DropdownItem from '../../../../../../CORE/Resources/js/Components/ui/DropdownItem.vue';
import FormField from '../../../../../../CORE/Resources/js/Components/ui/FormField.vue';
import Input from '../../../../../../CORE/Resources/js/Components/ui/Input.vue';
import MediaUploader from '../../../../../../CORE/Resources/js/Components/ui/MediaUploader.vue';
import Modal from '../../../../../../CORE/Resources/js/Components/ui/Modal.vue';
import PageHeader from '../../../../../../CORE/Resources/js/Components/ui/PageHeader.vue';
import Switch from '../../../../../../CORE/Resources/js/Components/ui/Switch.vue';
import Textarea from '../../../../../../CORE/Resources/js/Components/ui/Textarea.vue';
import { usePermission } from '../../../../../../CORE/Resources/js/Composables/usePermission';
import { toast } from '../../../../../../CORE/Resources/js/Composables/useToast';
import AdminLayout from '../../../../../../CORE/Resources/js/Layouts/AdminLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { MoreHorizontal, Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import type { DataTableColumn, DataTableFilter, Paginated } from '../../../../../../CORE/Resources/js/Types';

interface ServiceRow {
    id: number;
    kicker: string | null;
    title: string;
    phone: string | null;
    summary: string | null;
    image: string | null;
    sort_order: number;
    is_active: boolean;
}

const props = defineProps<{
    services: Paginated<ServiceRow>;
    filters: Record<string, unknown>;
    query: { search: string; sort: string; direction: 'asc' | 'desc'; per_page: number };
}>();

const { can } = usePermission();

const columns: DataTableColumn[] = [
    { key: 'title', label: 'Section', sortable: true },
    { key: 'phone', label: 'Phone', sortable: true, width: '11rem' },
    { key: 'summary', label: 'Copy', sortable: false, hideBelow: 'md' },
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

type ServiceForm = {
    kicker: string;
    title: string;
    phone: string;
    summary: string;
    sort_order: number;
    is_active: boolean;
    draft_token: string;
};

const blank = (): ServiceForm => ({
    kicker: '',
    title: '',
    phone: '',
    summary: '',
    sort_order: 0,
    is_active: true,
    draft_token: '',
});

const form = useForm<ServiceForm>(blank());
const modalOpen = ref(false);
const editing = ref<ServiceRow | null>(null);
const isEditing = computed(() => editing.value !== null);
const draftToken = ref('');

function newDraftToken(): string {
    return crypto.randomUUID ? crypto.randomUUID() : String(Date.now());
}

function openCreate(): void {
    editing.value = null;
    form.reset();
    form.clearErrors();
    Object.assign(form, blank());
    draftToken.value = newDraftToken();
    form.draft_token = draftToken.value;
    modalOpen.value = true;
}

function openEdit(row: ServiceRow): void {
    editing.value = row;
    draftToken.value = '';
    form.draft_token = '';
    form.kicker = row.kicker ?? '';
    form.title = row.title;
    form.phone = row.phone ?? '';
    form.summary = row.summary ?? '';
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
        form.put(`/admin/emergency/${editing.value.id}`, options);
        return;
    }

    form.post('/admin/emergency', options);
}

const confirmOpen = ref(false);
const deleting = ref(false);
const pendingDelete = ref<ServiceRow | null>(null);

function askDelete(row: ServiceRow): void {
    pendingDelete.value = row;
    confirmOpen.value = true;
}

function confirmDelete(): void {
    if (!pendingDelete.value) return;
    deleting.value = true;
    form.delete(`/admin/emergency/${pendingDelete.value.id}`, {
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
        <Head title="Emergency" />

        <PageHeader
            title="Emergency"
            description="Ambulance, emergency room and hotline desks on /emergency. The homepage Emergency Call tile opens this page."
            :breadcrumbs="[{ title: 'Content' }, { title: 'Emergency' }]"
        >
            <template #actions>
                <Button v-if="can('emergency.create')" @click="openCreate">
                    <Plus class="size-4" />
                    New section
                </Button>
            </template>
        </PageHeader>

        <div class="mt-6">
            <DataTable
                :columns="columns"
                :rows="services.data"
                :meta="services"
                url="/admin/emergency"
                :only="['services']"
                :filter-defs="filterDefs"
                :initial-filters="filters"
                :initial-search="query.search"
                :initial-sort="query.sort || 'sort_order'"
                :initial-direction="query.direction || 'asc'"
                :initial-per-page="query.per_page"
                search-placeholder="Search emergency sections…"
                empty-title="No emergency sections yet"
                empty-description="Add ambulance, ER or hotline so /emergency can fill."
            >
                <template #cell-title="{ row }">
                    <div class="flex min-w-0 items-center gap-3">
                        <img v-if="row.image" :src="row.image" alt="" class="size-12 rounded-md object-cover bg-muted" />
                        <div class="min-w-0">
                            <p class="truncate font-medium text-foreground">{{ row.title }}</p>
                            <p class="truncate text-xs uppercase tracking-wide text-muted-foreground">{{ row.kicker || '—' }}</p>
                        </div>
                    </div>
                </template>
                <template #cell-phone="{ row }">
                    <span class="tabular-nums">{{ row.phone || '—' }}</span>
                </template>
                <template #cell-summary="{ row }">
                    <span class="line-clamp-2 text-sm text-muted-foreground">{{ row.summary || '—' }}</span>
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
                        <DropdownItem v-if="can('emergency.update')" @click="openEdit(row)">
                            <Pencil class="size-4 text-muted-foreground" />
                            Edit
                        </DropdownItem>
                        <DropdownItem v-if="can('emergency.delete')" tone="danger" @click="askDelete(row)">
                            <Trash2 class="size-4" />
                            Delete
                        </DropdownItem>
                    </Dropdown>
                </template>
            </DataTable>
        </div>

        <Modal :open="modalOpen" :title="isEditing ? 'Edit section' : 'New section'" @close="closeModal">
            <form class="space-y-4 p-5" @submit.prevent="submit">
                <FormField label="Title" required :error="form.errors.title">
                    <Input v-model="form.title" placeholder="Ambulance" />
                </FormField>
                <FormField label="Kicker" :error="form.errors.kicker" hint="Small red line above the title. e.g. Rapid response">
                    <Input v-model="form.kicker" placeholder="Rapid response" />
                </FormField>
                <FormField label="Phone" :error="form.errors.phone">
                    <Input v-model="form.phone" placeholder="+8801409961020" />
                </FormField>
                <FormField label="A few lines" :error="form.errors.summary">
                    <Textarea v-model="form.summary" :rows="4" placeholder="A dedicated ambulance is dispatched the moment you call." />
                </FormField>
                <FormField label="Image">
                    <MediaUploader
                        subject-type="emergency-service"
                        :subject-id="editing?.id ?? null"
                        :draft-token="draftToken || null"
                        collection="featured"
                        label="Section image"
                    />
                </FormField>
                <FormField label="Sort order">
                    <Input v-model="form.sort_order" type="number" min="0" />
                </FormField>
                <Switch v-model="form.is_active" label="Visible on /emergency" />
            </form>
            <template #footer>
                <Button variant="ghost" :disabled="form.processing" @click="closeModal">Cancel</Button>
                <Button :loading="form.processing" @click="submit">{{ isEditing ? 'Save changes' : 'Create section' }}</Button>
            </template>
        </Modal>

        <ConfirmDialog
            :open="confirmOpen"
            title="Delete this section?"
            message="It will disappear from the emergency page. This cannot be undone."
            :processing="deleting"
            @close="confirmOpen = false"
            @confirm="confirmDelete"
        />
    </AdminLayout>
</template>
