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
import Textarea from '../../../../../../CORE/Resources/js/Components/ui/Textarea.vue';
import { usePermission } from '../../../../../../CORE/Resources/js/Composables/usePermission';
import { toast } from '../../../../../../CORE/Resources/js/Composables/useToast';
import AdminLayout from '../../../../../../CORE/Resources/js/Layouts/AdminLayout.vue';
import type { DataTableColumn, DataTableFilter, Paginated } from '../../../../../../CORE/Resources/js/Types';
import { Head, useForm } from '@inertiajs/vue3';
import { ExternalLink, MoreHorizontal, Pencil, Plus, Trash2, Users } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface Unit {
    id: number;
    title: string;
    slug: string;
    edit_url: string;
    public_url: string | null;
}

interface TeamRow {
    id: number;
    title: string;
    slug: string;
    lead: string | null;
    initials: string;
    action_label: string | null;
    sort_order: number;
    is_active: boolean;
    members_count: number;
    public_url: string;
    members_url: string;
}

const props = defineProps<{
    unit: Unit;
    teams: Paginated<TeamRow>;
    filters: Record<string, unknown>;
    query: { search: string; sort: string; direction: 'asc' | 'desc'; per_page: number };
}>();

const { can } = usePermission();

const columns: DataTableColumn[] = [
    { key: 'title', label: 'Team', sortable: true },
    { key: 'slug', label: 'Slug', sortable: true, width: '12rem', hideBelow: 'md' },
    { key: 'members_count', label: 'Members', sortable: false, align: 'center', width: '7rem' },
    { key: 'sort_order', label: 'Order', sortable: true, align: 'center', width: '6rem', hideBelow: 'xl' },
    { key: 'is_active', label: 'Status', sortable: true, align: 'center', width: '7rem' },
];

const filterDefs = computed<DataTableFilter[]>(() => [
    {
        key: 'is_active',
        label: 'Status',
        options: [
            { value: 1, label: 'Live' },
            { value: 0, label: 'Hidden' },
        ],
    },
]);

type TeamForm = {
    title: string;
    slug: string;
    lead: string;
    initials: string;
    action_label: string;
    sort_order: number;
    is_active: boolean;
};

const blank = (): TeamForm => ({
    title: '',
    slug: '',
    lead: '',
    initials: '',
    action_label: 'Meet the Team',
    sort_order: 0,
    is_active: true,
});

const form = useForm<TeamForm>(blank());
const modalOpen = ref(false);
const editing = ref<TeamRow | null>(null);
const isEditing = computed(() => editing.value !== null);

function openCreate(): void {
    editing.value = null;
    form.reset();
    form.clearErrors();
    Object.assign(form, blank());
    modalOpen.value = true;
}

function openEdit(row: TeamRow): void {
    editing.value = row;
    form.title = row.title;
    form.slug = row.slug;
    form.lead = row.lead ?? '';
    form.initials = row.initials ?? '';
    form.action_label = row.action_label ?? 'Meet the Team';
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
        form.put(`/admin/critical-care/${props.unit.id}/teams/${editing.value.id}`, options);
        return;
    }

    form.post(`/admin/critical-care/${props.unit.id}/teams`, options);
}

const confirmOpen = ref(false);
const deleting = ref(false);
const pendingDelete = ref<TeamRow | null>(null);

function askDelete(row: TeamRow): void {
    pendingDelete.value = row;
    confirmOpen.value = true;
}

function confirmDelete(): void {
    if (!pendingDelete.value) return;
    deleting.value = true;
    form.delete(`/admin/critical-care/${props.unit.id}/teams/${pendingDelete.value.id}`, {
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
        <Head :title="`${unit.title} teams`" />

        <PageHeader
            :title="`${unit.title} teams`"
            description="Each critical-care unit has its own team. Members and photographs are managed on the next screen."
            :breadcrumbs="[
                { title: 'Content' },
                { title: 'Critical Care', href: '/admin/critical-care' },
                { title: unit.title, href: unit.edit_url },
                { title: 'Teams' },
            ]"
        >
            <template #actions>
                <Button variant="outline" :href="unit.edit_url">Edit unit</Button>
                <Button v-if="can('critical-care.create')" @click="openCreate">
                    <Plus class="size-4" />
                    New team
                </Button>
            </template>
        </PageHeader>

        <div class="mt-6">
            <DataTable
                :columns="columns"
                :rows="teams.data"
                :meta="teams"
                :url="`/admin/critical-care/${unit.id}/teams`"
                :only="['teams']"
                :filter-defs="filterDefs"
                :initial-filters="filters"
                :initial-search="query.search"
                :initial-sort="query.sort || 'sort_order'"
                :initial-direction="query.direction || 'asc'"
                :initial-per-page="query.per_page"
                search-placeholder="Search teams…"
                empty-title="No team yet"
                empty-description="Add a team for this unit, then add members with photographs."
            >
                <template #cell-title="{ row }">
                    <div class="min-w-0">
                        <p class="truncate font-medium text-foreground">{{ row.title }}</p>
                        <p class="truncate text-xs text-muted-foreground">{{ row.lead || '—' }}</p>
                    </div>
                </template>
                <template #cell-members_count="{ row }">
                    <span class="tabular-nums">{{ row.members_count }}</span>
                </template>
                <template #cell-is_active="{ row }">
                    <Badge :tone="row.is_active ? 'success' : 'neutral'" dot>{{ row.is_active ? 'Live' : 'Hidden' }}</Badge>
                </template>
                <template #row-actions="{ row }">
                    <Dropdown align="right">
                        <template #trigger="{ toggle }">
                            <Button variant="ghost" size="icon-sm" aria-label="Row actions" @click="toggle">
                                <MoreHorizontal class="size-4" />
                            </Button>
                        </template>
                        <DropdownItem as="a" :href="row.members_url">
                            <Users class="size-4 text-muted-foreground" />
                            Members
                        </DropdownItem>
                        <DropdownItem v-if="row.public_url" as="a" :href="row.public_url" target="_blank">
                            <ExternalLink class="size-4 text-muted-foreground" />
                            View page
                        </DropdownItem>
                        <DropdownItem v-if="can('critical-care.update')" @click="openEdit(row)">
                            <Pencil class="size-4 text-muted-foreground" />
                            Edit
                        </DropdownItem>
                        <DropdownItem v-if="can('critical-care.delete')" tone="danger" @click="askDelete(row)">
                            <Trash2 class="size-4" />
                            Delete
                        </DropdownItem>
                    </Dropdown>
                </template>
            </DataTable>
        </div>

        <Modal :open="modalOpen" :title="isEditing ? 'Edit team' : 'New team'" @close="closeModal">
            <form class="space-y-4 p-5" @submit.prevent="submit">
                <FormField label="Title" required :error="form.errors.title">
                    <Input v-model="form.title" placeholder="ICU Care Team" />
                </FormField>
                <FormField label="Slug" :error="form.errors.slug" hint="Used in /critical-care/…/teams/slug. Leave blank to generate.">
                    <Input v-model="form.slug" placeholder="icu-care-team" />
                </FormField>
                <FormField label="Short description" :error="form.errors.lead">
                    <Textarea v-model="form.lead" :rows="3" placeholder="Specialists, nurses and support staff for this unit." />
                </FormField>
                <div class="grid gap-4 sm:grid-cols-2">
                    <FormField label="Initials" :error="form.errors.initials">
                        <Input v-model="form.initials" placeholder="ICU" />
                    </FormField>
                    <FormField label="Button label" :error="form.errors.action_label">
                        <Input v-model="form.action_label" placeholder="Meet the Team" />
                    </FormField>
                </div>
                <FormField label="Sort order">
                    <Input v-model="form.sort_order" type="number" min="0" />
                </FormField>
                <Switch v-model="form.is_active" label="Visible on the public unit page" />
            </form>
            <template #footer>
                <Button variant="ghost" :disabled="form.processing" @click="closeModal">Cancel</Button>
                <Button :loading="form.processing" @click="submit">{{ isEditing ? 'Save changes' : 'Create team' }}</Button>
            </template>
        </Modal>

        <ConfirmDialog
            :open="confirmOpen"
            title="Delete this team?"
            message="Members on this team will be removed. This cannot be undone."
            :processing="deleting"
            @close="confirmOpen = false"
            @confirm="confirmDelete"
        />
    </AdminLayout>
</template>
