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
import Select from '../../../../../../CORE/Resources/js/Components/ui/Select.vue';
import Switch from '../../../../../../CORE/Resources/js/Components/ui/Switch.vue';
import Textarea from '../../../../../../CORE/Resources/js/Components/ui/Textarea.vue';
import { usePermission } from '../../../../../../CORE/Resources/js/Composables/usePermission';
import { toast } from '../../../../../../CORE/Resources/js/Composables/useToast';
import AdminLayout from '../../../../../../CORE/Resources/js/Layouts/AdminLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { MoreHorizontal, Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import type { DataTableColumn, DataTableFilter, Paginated } from '../../../../../../CORE/Resources/js/Types';

interface MenuRow {
    id: number;
    label: string;
    label_bn: string | null;
    url: string;
    mega_type: string | null;
    per_page: number;
    description: string | null;
    description_bn: string | null;
    sort_order: number;
    is_active: boolean;
}

const props = defineProps<{
    items: Paginated<MenuRow>;
    filters: Record<string, unknown>;
    query: { search: string; sort: string; direction: 'asc' | 'desc'; per_page: number };
}>();

const { can } = usePermission();

const megaLabels: Record<string, string> = {
    doctors: 'Doctors mega',
    departments: 'Departments mega',
    blogs: 'Blogs mega',
};

const megaOptions = [
    { value: '', label: 'Simple link — no mega menu' },
    { value: 'doctors', label: 'Doctors mega menu' },
    { value: 'departments', label: 'Departments mega menu' },
    { value: 'blogs', label: 'Blogs mega menu' },
];

const columns: DataTableColumn[] = [
    { key: 'label', label: 'Label', sortable: true },
    { key: 'url', label: 'URL', sortable: false, hideBelow: 'md' },
    { key: 'mega_type', label: 'Mega', sortable: true, hideBelow: 'lg' },
    { key: 'sort_order', label: 'Order', sortable: true, align: 'center', width: '6rem', hideBelow: 'xl' },
    { key: 'is_active', label: 'Status', sortable: true, align: 'center', width: '7rem' },
];

const filterDefs = computed<DataTableFilter[]>(() => [
    {
        key: 'is_active',
        label: 'Status',
        options: [
            { value: 1, label: 'Visible' },
            { value: 0, label: 'Hidden' },
        ],
    },
    {
        key: 'mega_type',
        label: 'Mega',
        options: [
            { value: 'doctors', label: 'Doctors' },
            { value: 'departments', label: 'Departments' },
            { value: 'blogs', label: 'Blogs' },
        ],
    },
]);

type MenuForm = {
    label: string;
    label_bn: string;
    url: string;
    mega_type: string;
    per_page: number;
    description: string;
    description_bn: string;
    sort_order: number;
    is_active: boolean;
};

const blank = (): MenuForm => ({
    label: '',
    label_bn: '',
    url: '/',
    mega_type: '',
    per_page: 8,
    description: '',
    description_bn: '',
    sort_order: 0,
    is_active: true,
});

const form = useForm<MenuForm>(blank());
const modalOpen = ref(false);
const editing = ref<MenuRow | null>(null);
const isEditing = computed(() => editing.value !== null);

function openCreate(): void {
    editing.value = null;
    form.reset();
    form.clearErrors();
    Object.assign(form, blank());
    modalOpen.value = true;
}

function openEdit(row: MenuRow): void {
    editing.value = row;
    form.label = row.label;
    form.label_bn = row.label_bn ?? '';
    form.url = row.url;
    form.mega_type = row.mega_type ?? '';
    form.per_page = row.per_page || 8;
    form.description = row.description ?? '';
    form.description_bn = row.description_bn ?? '';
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
        form.put(`/admin/menu/${editing.value.id}`, options);
        return;
    }

    form.post('/admin/menu', options);
}

const confirmOpen = ref(false);
const deleting = ref(false);
const pendingDelete = ref<MenuRow | null>(null);

function askDelete(row: MenuRow): void {
    pendingDelete.value = row;
    confirmOpen.value = true;
}

function confirmDelete(): void {
    if (!pendingDelete.value) return;
    deleting.value = true;
    form.delete(`/admin/menu/${pendingDelete.value.id}`, {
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
        <Head title="Header menu" />

        <PageHeader
            title="Header menu"
            description="The public navigation. Attach a mega menu to Doctors, Departments or Blogs — the panel lists live records with pagination."
            :breadcrumbs="[{ title: 'Content' }, { title: 'Header menu' }]"
        >
            <template #actions>
                <Button v-if="can('menu.create')" @click="openCreate">
                    <Plus class="size-4" />
                    New item
                </Button>
            </template>
        </PageHeader>

        <div class="mt-6">
            <DataTable
                :columns="columns"
                :rows="items.data"
                :meta="items"
                url="/admin/menu"
                :only="['items']"
                :filter-defs="filterDefs"
                :initial-filters="filters"
                :initial-search="query.search"
                :initial-sort="query.sort || 'sort_order'"
                :initial-direction="query.direction || 'asc'"
                :initial-per-page="query.per_page"
                search-placeholder="Search menu…"
                empty-title="No menu items"
                empty-description="Add Doctors, Departments and Blogs so the header can open mega menus."
            >
                <template #cell-label="{ row }">
                    <div class="min-w-0">
                        <p class="font-medium text-foreground">{{ row.label }}</p>
                        <p v-if="row.label_bn" class="truncate text-xs text-muted-foreground">{{ row.label_bn }}</p>
                    </div>
                </template>
                <template #cell-url="{ row }">
                    <span class="truncate text-sm text-muted-foreground">{{ row.url }}</span>
                </template>
                <template #cell-mega_type="{ row }">
                    <Badge :tone="row.mega_type ? 'info' : 'neutral'">
                        {{ row.mega_type ? megaLabels[row.mega_type] || row.mega_type : 'Link' }}
                    </Badge>
                </template>
                <template #cell-is_active="{ row }">
                    <Badge :tone="row.is_active ? 'success' : 'neutral'" dot>{{ row.is_active ? 'Visible' : 'Hidden' }}</Badge>
                </template>
                <template #row-actions="{ row }">
                    <Dropdown align="right">
                        <template #trigger="{ toggle }">
                            <Button variant="ghost" size="icon-sm" aria-label="Row actions" @click="toggle">
                                <MoreHorizontal class="size-4" />
                            </Button>
                        </template>
                        <DropdownItem v-if="can('menu.update')" @click="openEdit(row)">
                            <Pencil class="size-4 text-muted-foreground" />
                            Edit
                        </DropdownItem>
                        <DropdownItem v-if="can('menu.delete')" tone="danger" @click="askDelete(row)">
                            <Trash2 class="size-4" />
                            Delete
                        </DropdownItem>
                    </Dropdown>
                </template>
            </DataTable>
        </div>

        <Modal :open="modalOpen" :title="isEditing ? 'Edit menu item' : 'New menu item'" @close="closeModal">
            <form class="space-y-4 p-5" @submit.prevent="submit">
                <div class="grid gap-4 sm:grid-cols-2">
                    <FormField label="Label" required :error="form.errors.label">
                        <Input v-model="form.label" placeholder="Doctors" />
                    </FormField>
                    <FormField label="Label (বাংলা)" :error="form.errors.label_bn">
                        <Input v-model="form.label_bn" placeholder="ডাক্তার" />
                    </FormField>
                </div>
                <FormField label="URL" required :error="form.errors.url" hint="Where the top link goes, e.g. /find-doctor">
                    <Input v-model="form.url" placeholder="/find-doctor" />
                </FormField>
                <FormField
                    label="Mega menu"
                    hint="Doctors, Departments and Blogs list live records. Simple link has no panel."
                    :error="form.errors.mega_type"
                >
                    <Select v-model="form.mega_type" :options="megaOptions" placeholder="Simple link" />
                </FormField>
                <FormField v-if="form.mega_type" label="Cards per page" :error="form.errors.per_page">
                    <Input v-model="form.per_page" type="number" min="4" max="16" />
                </FormField>
                <FormField v-if="form.mega_type" label="Intro" :error="form.errors.description">
                    <Textarea v-model="form.description" :rows="2" placeholder="Browse consultants and book a visit." />
                </FormField>
                <FormField v-if="form.mega_type" label="Intro (বাংলা)" :error="form.errors.description_bn">
                    <Textarea v-model="form.description_bn" :rows="2" />
                </FormField>
                <FormField label="Sort order">
                    <Input v-model="form.sort_order" type="number" min="0" />
                </FormField>
                <Switch v-model="form.is_active" label="Visible in the header" />
            </form>
            <template #footer>
                <Button variant="ghost" :disabled="form.processing" @click="closeModal">Cancel</Button>
                <Button :loading="form.processing" @click="submit">{{ isEditing ? 'Save changes' : 'Create item' }}</Button>
            </template>
        </Modal>

        <ConfirmDialog
            :open="confirmOpen"
            title="Delete this menu item?"
            message="It will disappear from the public header. This cannot be undone."
            :processing="deleting"
            @close="confirmOpen = false"
            @confirm="confirmDelete"
        />
    </AdminLayout>
</template>
