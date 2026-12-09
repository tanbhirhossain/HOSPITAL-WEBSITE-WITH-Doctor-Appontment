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
import type { DataTableColumn, DataTableFilter, Paginated } from '../../../../../../CORE/Resources/js/Types';
import { Head, useForm } from '@inertiajs/vue3';
import { MoreHorizontal, Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface Unit {
    id: number;
    title: string;
    slug: string;
    teams_url: string;
    edit_url: string;
}

interface Team {
    id: number;
    title: string;
    slug: string;
    public_url: string;
}

interface MemberRow {
    id: number;
    name: string;
    role: string | null;
    qualification: string | null;
    bio: string | null;
    photo: string | null;
    sort_order: number;
    is_active: boolean;
}

const props = defineProps<{
    unit: Unit;
    team: Team;
    members: Paginated<MemberRow>;
    filters: Record<string, unknown>;
    query: { search: string; sort: string; direction: 'asc' | 'desc'; per_page: number };
}>();

const { can } = usePermission();

const columns: DataTableColumn[] = [
    { key: 'name', label: 'Member', sortable: true },
    { key: 'role', label: 'Role', sortable: true, hideBelow: 'md' },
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

type MemberForm = {
    name: string;
    role: string;
    qualification: string;
    bio: string;
    sort_order: number;
    is_active: boolean;
    draft_token: string;
};

const blank = (): MemberForm => ({
    name: '',
    role: '',
    qualification: '',
    bio: '',
    sort_order: 0,
    is_active: true,
    draft_token: '',
});

const form = useForm<MemberForm>(blank());
const modalOpen = ref(false);
const editing = ref<MemberRow | null>(null);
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

function openEdit(row: MemberRow): void {
    editing.value = row;
    draftToken.value = '';
    form.draft_token = '';
    form.name = row.name;
    form.role = row.role ?? '';
    form.qualification = row.qualification ?? '';
    form.bio = row.bio ?? '';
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

    const base = `/admin/critical-care/${props.unit.id}/teams/${props.team.id}/members`;

    if (editing.value) {
        form.put(`${base}/${editing.value.id}`, options);
        return;
    }

    form.post(base, options);
}

const confirmOpen = ref(false);
const deleting = ref(false);
const pendingDelete = ref<MemberRow | null>(null);

function askDelete(row: MemberRow): void {
    pendingDelete.value = row;
    confirmOpen.value = true;
}

function confirmDelete(): void {
    if (!pendingDelete.value) return;
    deleting.value = true;
    form.delete(`/admin/critical-care/${props.unit.id}/teams/${props.team.id}/members/${pendingDelete.value.id}`, {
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
        <Head :title="`${team.title} members`" />

        <PageHeader
            :title="team.title"
            :description="`People on the ${unit.title} team. Photograph uploads go through the media library.`"
            :breadcrumbs="[
                { title: 'Content' },
                { title: 'Critical Care', href: '/admin/critical-care' },
                { title: unit.title, href: unit.edit_url },
                { title: 'Teams', href: unit.teams_url },
                { title: team.title },
            ]"
        >
            <template #actions>
                <Button variant="outline" :href="unit.teams_url">All teams</Button>
                <Button v-if="can('critical-care.create')" @click="openCreate">
                    <Plus class="size-4" />
                    New member
                </Button>
            </template>
        </PageHeader>

        <div class="mt-6">
            <DataTable
                :columns="columns"
                :rows="members.data"
                :meta="members"
                :url="`/admin/critical-care/${unit.id}/teams/${team.id}/members`"
                :only="['members']"
                :filter-defs="filterDefs"
                :initial-filters="filters"
                :initial-search="query.search"
                :initial-sort="query.sort || 'sort_order'"
                :initial-direction="query.direction || 'asc'"
                :initial-per-page="query.per_page"
                search-placeholder="Search members…"
                empty-title="No members yet"
                empty-description="Add clinicians and nurses with a photograph. They appear on the public team page."
            >
                <template #cell-name="{ row }">
                    <div class="flex min-w-0 items-center gap-3">
                        <img
                            v-if="row.photo"
                            :src="row.photo"
                            :alt="row.name"
                            class="size-12 rounded-md object-cover bg-muted"
                        />
                        <span
                            v-else
                            class="grid size-12 place-items-center rounded-md bg-muted text-xs font-semibold text-muted-foreground"
                        >
                            {{ row.name.slice(0, 2) }}
                        </span>
                        <div class="min-w-0">
                            <p class="truncate font-medium text-foreground">{{ row.name }}</p>
                            <p class="truncate text-xs text-muted-foreground">{{ row.qualification || row.role || '—' }}</p>
                        </div>
                    </div>
                </template>
                <template #cell-role="{ row }">
                    <span class="text-sm">{{ row.role || '—' }}</span>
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

        <Modal :open="modalOpen" :title="isEditing ? 'Edit member' : 'New member'" @close="closeModal">
            <form class="space-y-4 p-5" @submit.prevent="submit">
                <FormField label="Name" required :error="form.errors.name">
                    <Input v-model="form.name" placeholder="Dr. Farhana Rahman" />
                </FormField>
                <FormField label="Role" :error="form.errors.role">
                    <Input v-model="form.role" placeholder="Consultant Intensivist" />
                </FormField>
                <FormField label="Qualification" :error="form.errors.qualification">
                    <Input v-model="form.qualification" placeholder="MBBS, MD (Critical Care)" />
                </FormField>
                <FormField label="Short profile" :error="form.errors.bio">
                    <Textarea v-model="form.bio" :rows="4" placeholder="A few lines families can read on the public profile." />
                </FormField>
                <FormField label="Photograph">
                    <MediaUploader
                        subject-type="care-team-member"
                        :subject-id="editing?.id ?? null"
                        :draft-token="draftToken || null"
                        collection="photo"
                        label="Portrait"
                    />
                </FormField>
                <FormField label="Sort order">
                    <Input v-model="form.sort_order" type="number" min="0" />
                </FormField>
                <Switch v-model="form.is_active" label="Visible on the public team page" />
            </form>
            <template #footer>
                <Button variant="ghost" :disabled="form.processing" @click="closeModal">Cancel</Button>
                <Button :loading="form.processing" @click="submit">{{ isEditing ? 'Save changes' : 'Add member' }}</Button>
            </template>
        </Modal>

        <ConfirmDialog
            :open="confirmOpen"
            title="Delete this member?"
            message="They will disappear from the public team page. This cannot be undone."
            :processing="deleting"
            @close="confirmOpen = false"
            @confirm="confirmDelete"
        />
    </AdminLayout>
</template>
