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

interface PackageRow {
    id: number;
    title: string;
    summary: string | null;
    icon: string | null;
    weekly_price: string | number | null;
    monthly_price: string | number | null;
    yearly_price: string | number | null;
    link_url: string | null;
    is_featured: boolean;
    sort_order: number;
    is_active: boolean;
}

const props = defineProps<{
    packages: Paginated<PackageRow>;
    filters: Record<string, unknown>;
    query: { search: string; sort: string; direction: 'asc' | 'desc'; per_page: number };
}>();

const { can } = usePermission();

const columns: DataTableColumn[] = [
    { key: 'title', label: 'Package', sortable: true },
    { key: 'monthly_price', label: 'Monthly', sortable: false, width: '8rem', hideBelow: 'md' },
    { key: 'is_featured', label: 'Featured', sortable: true, align: 'center', width: '7rem', hideBelow: 'lg' },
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
    {
        key: 'is_featured',
        label: 'Featured',
        options: [
            { value: 1, label: 'Featured' },
            { value: 0, label: 'Standard' },
        ],
    },
]);

type PackageForm = {
    title: string;
    summary: string;
    icon: string;
    weekly_price: string;
    monthly_price: string;
    yearly_price: string;
    link_url: string;
    is_featured: boolean;
    sort_order: number;
    is_active: boolean;
    draft_token: string;
};

const blank = (): PackageForm => ({
    title: '',
    summary: '',
    icon: 'stethoscope',
    weekly_price: '',
    monthly_price: '',
    yearly_price: '',
    link_url: '',
    is_featured: false,
    sort_order: 0,
    is_active: true,
    draft_token: '',
});

const form = useForm<PackageForm>(blank());
const modalOpen = ref(false);
const editing = ref<PackageRow | null>(null);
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

function openEdit(row: PackageRow): void {
    editing.value = row;
    draftToken.value = '';
    form.draft_token = '';
    form.title = row.title;
    form.summary = row.summary ?? '';
    form.icon = row.icon ?? 'stethoscope';
    form.weekly_price = row.weekly_price == null ? '' : String(row.weekly_price);
    form.monthly_price = row.monthly_price == null ? '' : String(row.monthly_price);
    form.yearly_price = row.yearly_price == null ? '' : String(row.yearly_price);
    form.link_url = row.link_url ?? '';
    form.is_featured = row.is_featured;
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
        onSuccess: () => {
            closeModal();
            toast.success({ title: isEditing.value ? 'Package updated' : 'Package created' });
        },
        onError: () => toast.error({ title: 'Please review the highlighted fields.' }),
    };

    if (editing.value) {
        form.put(`/admin/health-packages/${editing.value.id}`, options);
        return;
    }

    form.post('/admin/health-packages', options);
}

const confirmOpen = ref(false);
const deleting = ref(false);
const pendingDelete = ref<PackageRow | null>(null);

function askDelete(row: PackageRow): void {
    pendingDelete.value = row;
    confirmOpen.value = true;
}

function confirmDelete(): void {
    if (!pendingDelete.value) return;
    deleting.value = true;
    form.delete(`/admin/health-packages/${pendingDelete.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            confirmOpen.value = false;
            pendingDelete.value = null;
            toast.success({ title: 'Package deleted' });
        },
        onFinish: () => {
            deleting.value = false;
        },
    });
}
</script>

<template>
    <AdminLayout>
        <Head title="Health packages" />

        <PageHeader
            title="Health packages"
            description="The checkup cards on the homepage. Prices can differ by weekly, monthly and yearly."
            :breadcrumbs="[{ title: 'Content' }, { title: 'Health packages' }]"
        >
            <template #actions>
                <Button v-if="can('health-package.create')" @click="openCreate">
                    <Plus class="size-4" />
                    New package
                </Button>
            </template>
        </PageHeader>

        <div class="mt-6">
            <DataTable
                :columns="columns"
                :rows="packages.data"
                :meta="packages"
                url="/admin/health-packages"
                :only="['packages']"
                :filter-defs="filterDefs"
                :initial-filters="filters"
                :initial-search="query.search"
                :initial-sort="query.sort || 'sort_order'"
                :initial-direction="query.direction || 'asc'"
                :initial-per-page="query.per_page"
                search-placeholder="Search packages…"
                empty-title="No health packages yet"
                empty-description="Add a package so the homepage section can fill."
            >
                <template #cell-title="{ row }">
                    <div class="min-w-0 max-w-[20rem]">
                        <p class="truncate font-medium text-foreground">{{ row.title }}</p>
                        <p class="truncate text-xs text-muted-foreground">{{ row.summary || '—' }}</p>
                    </div>
                </template>
                <template #cell-monthly_price="{ row }">
                    <span class="text-sm">{{ row.monthly_price ?? '—' }}</span>
                </template>
                <template #cell-is_featured="{ row }">
                    <Badge :tone="row.is_featured ? 'info' : 'neutral'">{{ row.is_featured ? 'Featured' : 'Standard' }}</Badge>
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
                        <DropdownItem v-if="can('health-package.update')" @click="openEdit(row)">
                            <Pencil class="size-4 text-muted-foreground" />
                            Edit
                        </DropdownItem>
                        <DropdownItem v-if="can('health-package.delete')" tone="danger" @click="askDelete(row)">
                            <Trash2 class="size-4" />
                            Delete
                        </DropdownItem>
                    </Dropdown>
                </template>
            </DataTable>
        </div>

        <Modal :open="modalOpen" :title="isEditing ? 'Edit package' : 'New package'" @close="closeModal">
            <form class="space-y-4 p-5" @submit.prevent="submit">
                <FormField label="Title" required :error="form.errors.title">
                    <Input v-model="form.title" />
                </FormField>
                <FormField label="Summary" :error="form.errors.summary">
                    <Textarea v-model="form.summary" :rows="3" />
                </FormField>
                <FormField label="Icon" hint="A small glyph name, e.g. stethoscope." :error="form.errors.icon">
                    <Input v-model="form.icon" />
                </FormField>
                <div class="grid gap-4 sm:grid-cols-3">
                    <FormField label="Weekly" :error="form.errors.weekly_price">
                        <Input v-model="form.weekly_price" type="number" min="0" step="0.01" />
                    </FormField>
                    <FormField label="Monthly" :error="form.errors.monthly_price">
                        <Input v-model="form.monthly_price" type="number" min="0" step="0.01" />
                    </FormField>
                    <FormField label="Yearly" :error="form.errors.yearly_price">
                        <Input v-model="form.yearly_price" type="number" min="0" step="0.01" />
                    </FormField>
                </div>
                <FormField label="Link" :error="form.errors.link_url">
                    <Input v-model="form.link_url" placeholder="/appointments" />
                </FormField>
                <FormField label="Photograph" hint="Optional card image. The public layout still uses the icon.">
                    <MediaUploader
                        subject-type="health-package"
                        :subject-id="editing?.id ?? null"
                        :draft-token="draftToken || null"
                        collection="featured"
                        label="Package image"
                    />
                </FormField>
                <FormField label="Sort order">
                    <Input v-model="form.sort_order" type="number" min="0" />
                </FormField>
                <Switch v-model="form.is_featured" label="Featured card" />
                <Switch v-model="form.is_active" label="Visible on the homepage" />
            </form>
            <template #footer>
                <Button variant="ghost" :disabled="form.processing" @click="closeModal">Cancel</Button>
                <Button :loading="form.processing" @click="submit">{{ isEditing ? 'Save changes' : 'Create package' }}</Button>
            </template>
        </Modal>

        <ConfirmDialog
            :open="confirmOpen"
            title="Delete this package?"
            message="It will disappear from the homepage. This cannot be undone."
            :processing="deleting"
            @close="confirmOpen = false"
            @confirm="confirmDelete"
        />
    </AdminLayout>
</template>
