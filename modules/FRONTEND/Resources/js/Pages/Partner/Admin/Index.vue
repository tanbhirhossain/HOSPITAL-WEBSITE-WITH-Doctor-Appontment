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
import { usePermission } from '../../../../../../CORE/Resources/js/Composables/usePermission';
import { toast } from '../../../../../../CORE/Resources/js/Composables/useToast';
import AdminLayout from '../../../../../../CORE/Resources/js/Layouts/AdminLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { MoreHorizontal, Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import type { DataTableColumn, DataTableFilter, Paginated } from '../../../../../../CORE/Resources/js/Types';

interface PartnerRow {
    id: number;
    name: string;
    logo: string | null;
    url: string | null;
    sort_order: number;
    is_active: boolean;
}

const props = defineProps<{
    partners: Paginated<PartnerRow>;
    filters: Record<string, unknown>;
    query: { search: string; sort: string; direction: 'asc' | 'desc'; per_page: number };
}>();

const { can } = usePermission();

const columns: DataTableColumn[] = [
    { key: 'name', label: 'Client', sortable: true },
    { key: 'url', label: 'Website', sortable: false, hideBelow: 'md' },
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

type PartnerForm = {
    name: string;
    url: string;
    sort_order: number;
    is_active: boolean;
    draft_token: string;
};

const blank = (): PartnerForm => ({
    name: '',
    url: '',
    sort_order: 0,
    is_active: true,
    draft_token: '',
});

const form = useForm<PartnerForm>(blank());
const modalOpen = ref(false);
const editing = ref<PartnerRow | null>(null);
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

function openEdit(row: PartnerRow): void {
    editing.value = row;
    draftToken.value = '';
    form.draft_token = '';
    form.name = row.name;
    form.url = row.url ?? '';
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
        form.put(`/admin/partners/${editing.value.id}`, options);
        return;
    }

    form.post('/admin/partners', options);
}

const confirmOpen = ref(false);
const deleting = ref(false);
const pendingDelete = ref<PartnerRow | null>(null);

function askDelete(row: PartnerRow): void {
    pendingDelete.value = row;
    confirmOpen.value = true;
}

function confirmDelete(): void {
    if (!pendingDelete.value) return;
    deleting.value = true;
    form.delete(`/admin/partners/${pendingDelete.value.id}`, {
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
        <Head title="Corporate clients" />

        <PageHeader
            title="Corporate clients"
            description="Logos on the homepage corporate strip. Upload a mark — do not paste an image URL."
            :breadcrumbs="[{ title: 'Content' }, { title: 'Corporate clients' }]"
        >
            <template #actions>
                <Button v-if="can('partner.create')" @click="openCreate">
                    <Plus class="size-4" />
                    New client
                </Button>
            </template>
        </PageHeader>

        <div class="mt-6">
            <DataTable
                :columns="columns"
                :rows="partners.data"
                :meta="partners"
                url="/admin/partners"
                :only="['partners']"
                :filter-defs="filterDefs"
                :initial-filters="filters"
                :initial-search="query.search"
                :initial-sort="query.sort || 'sort_order'"
                :initial-direction="query.direction || 'asc'"
                :initial-per-page="query.per_page"
                search-placeholder="Search clients…"
                empty-title="No corporate clients yet"
                empty-description="Add a logo so the homepage strip can fill."
            >
                <template #cell-name="{ row }">
                    <div class="flex min-w-0 items-center gap-3">
                        <img v-if="row.logo" :src="row.logo" alt="" class="size-10 rounded-md object-contain bg-muted" />
                        <p class="truncate font-medium text-foreground">{{ row.name }}</p>
                    </div>
                </template>
                <template #cell-url="{ row }">
                    <span class="truncate text-sm text-muted-foreground">{{ row.url || '—' }}</span>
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
                        <DropdownItem v-if="can('partner.update')" @click="openEdit(row)">
                            <Pencil class="size-4 text-muted-foreground" />
                            Edit
                        </DropdownItem>
                        <DropdownItem v-if="can('partner.delete')" tone="danger" @click="askDelete(row)">
                            <Trash2 class="size-4" />
                            Delete
                        </DropdownItem>
                    </Dropdown>
                </template>
            </DataTable>
        </div>

        <Modal :open="modalOpen" :title="isEditing ? 'Edit client' : 'New client'" @close="closeModal">
            <form class="space-y-4 p-5" @submit.prevent="submit">
                <FormField label="Name" required :error="form.errors.name">
                    <Input v-model="form.name" placeholder="Acme Health" />
                </FormField>
                <FormField label="Website" :error="form.errors.url">
                    <Input v-model="form.url" placeholder="https://example.com" />
                </FormField>
                <FormField label="Logo" hint="Upload the mark shown on the homepage.">
                    <MediaUploader
                        subject-type="partner"
                        :subject-id="editing?.id ?? null"
                        :draft-token="draftToken || null"
                        collection="featured"
                        label="Client logo"
                    />
                </FormField>
                <FormField label="Sort order">
                    <Input v-model="form.sort_order" type="number" min="0" />
                </FormField>
                <Switch v-model="form.is_active" label="Visible on the homepage" />
            </form>
            <template #footer>
                <Button variant="ghost" :disabled="form.processing" @click="closeModal">Cancel</Button>
                <Button :loading="form.processing" @click="submit">{{ isEditing ? 'Save changes' : 'Create client' }}</Button>
            </template>
        </Modal>

        <ConfirmDialog
            :open="confirmOpen"
            title="Delete this client?"
            message="The logo will disappear from the homepage. This cannot be undone."
            :processing="deleting"
            @close="confirmOpen = false"
            @confirm="confirmDelete"
        />
    </AdminLayout>
</template>
