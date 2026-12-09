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
import Switch from '../../../../../CORE/Resources/js/Components/ui/Switch.vue';
import { toast } from '../../../../../CORE/Resources/js/Composables/useToast';
import AdminLayout from '../../../../../CORE/Resources/js/Layouts/AdminLayout.vue';
import MediaUploader from '../../../../../CORE/Resources/js/Components/ui/MediaUploader.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ExternalLink, MoreHorizontal, Pencil, Plus, Sparkles, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import type { DataTableColumn, DataTableFilter, Paginated } from '../../../../../CORE/Resources/js/Types';

interface CentreRow {
    id: number;
    title: string;
    slug: string | null;
    description: string | null;
    image: string | null;
    link_url: string | null;
    link_label: string | null;
    sort_order: number;
    is_active: boolean;
    url: string | null;
    created_at_human: string | null;
}

const props = defineProps<{
    centres: Paginated<CentreRow>;
    filters: Record<string, unknown>;
    query: { search: string; sort: string; direction: 'asc' | 'desc'; per_page: number };
}>();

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

const columns: DataTableColumn[] = [
    { key: 'title', label: 'Centre', sortable: true },
    { key: 'slug', label: 'Slug', sortable: false, width: '13rem', hideBelow: 'lg' },
    { key: 'sort_order', label: 'Order', sortable: true, align: 'center', width: '6rem', hideBelow: 'md' },
    { key: 'is_active', label: 'Status', sortable: true, align: 'center', width: '7rem' },
];

type CentreForm = {
    title: string;
    slug: string;
    description: string;
    body: string;
    image: string;
    link_url: string;
    link_label: string;
    sort_order: number;
    is_active: boolean;
};

const blank = (): CentreForm => ({
    title: '',
    slug: '',
    description: '',
    body: '',
    image: '',
    link_url: '',
    link_label: '',
    sort_order: 0,
    is_active: true,
});

const form = useForm<CentreForm & { draft_token: string }>({ ...blank(), draft_token: '' });

/**
 * Create forms have no record id, so files cannot be attached to the
 * centre yet. They park under this token and move across on save.
 */
const draftToken = ref('');

function newDraftToken(): string {
    return crypto.randomUUID ? crypto.randomUUID() : String(Date.now()) + Math.random().toString(16).slice(2);
}

const modalOpen = ref(false);
const editing = ref<CentreRow | null>(null);
const isEditing = computed(() => editing.value !== null);

function openCreate(): void {
    editing.value = null;
    draftToken.value = newDraftToken();
    form.draft_token = draftToken.value;
    form.reset();
    form.clearErrors();
    modalOpen.value = true;
}

function openEdit(row: CentreRow & Partial<CentreForm>): void {
    editing.value = row;
    draftToken.value = '';
    form.draft_token = '';    form.title = row.title;
    form.slug = row.slug ?? '';
    form.description = row.description ?? '';
    form.body = (row as CentreForm).body ?? '';
    form.image = row.image ?? '';
    form.link_url = row.link_url ?? '';
    form.link_label = row.link_label ?? '';
    form.sort_order = row.sort_order;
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
            toast.success({ title: isEditing.value ? 'Centre updated' : 'Centre created' });
        },
        onError: () => toast.error({ title: 'Please review the highlighted fields.' }),
    };

    if (editing.value) {
        form.put(`/admin/centres/${editing.value.id}`, options);

        return;
    }

    form.post('/admin/centres', options);
}

const confirmOpen = ref(false);
const pendingDelete = ref<CentreRow | null>(null);
const deleting = ref(false);

function askDelete(row: CentreRow): void {
    pendingDelete.value = row;
    confirmOpen.value = true;
}

function confirmDelete(): void {
    if (!pendingDelete.value) {
        return;
    }

    deleting.value = true;

    router.delete(`/admin/centres/${pendingDelete.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            toast.success({ title: 'Centre deleted' });
            confirmOpen.value = false;
            pendingDelete.value = null;
        },
        onError: () => toast.error({ title: 'This centre could not be deleted.' }),
        onFinish: () => (deleting.value = false),
    });
}
</script>

<template>
    <AdminLayout>
        <Head title="Centers of Excellence" />

        <PageHeader
            title="Centers of Excellence"
            description="Manage the centres shown across the site. Each centre has its own public page."
            :breadcrumbs="[{ title: 'FRONTEND' }, { title: 'Centres' }]"
        >
            <template #actions>
                <Button @click="openCreate">
                    <Plus class="size-4" />
                    New centre
                </Button>
            </template>
        </PageHeader>

        <DataTable
            :columns="columns"
            :rows="centres.data"
            :meta="centres"
            url="/admin/centres"
            :only="['centres']"
            :filter-defs="filterDefs"
            :initial-filters="filters"
            :initial-search="query.search"
            :initial-sort="query.sort || 'sort_order'"
            :initial-direction="query.direction"
            :initial-per-page="query.per_page"
            search-placeholder="Search centres…"
            empty-title="No centres yet"
            empty-description="Create a centre to feature your specialist services."
        >
            <template #cell-title="{ row }">
                <div class="flex items-center gap-2.5">
                    <span
                        v-if="row.image"
                        class="size-8 shrink-0 overflow-hidden rounded-lg bg-muted"
                    >
                        <img :src="row.image" :alt="row.title" class="size-full object-cover" />
                    </span>
                    <span
                        v-else
                        class="grid size-8 shrink-0 place-items-center rounded-lg bg-rose-50 dark:bg-rose-950/50"
                    >
                        <Sparkles class="size-4 text-rose-600 dark:text-rose-400" />
                    </span>
                    <span class="truncate font-medium text-foreground">{{ row.title }}</span>
                </div>
            </template>

            <template #cell-slug="{ row }">
                <span class="font-mono text-xs text-muted-foreground">{{ row.slug || '—' }}</span>
            </template>

            <template #cell-sort_order="{ row }">
                <span class="text-sm text-muted-foreground">{{ row.sort_order }}</span>
            </template>

            <template #cell-is_active="{ row }">
                <Badge :tone="row.is_active ? 'success' : 'neutral'" dot>
                    {{ row.is_active ? 'Active' : 'Hidden' }}
                </Badge>
            </template>

            <template #row-actions="{ row }">
                <Dropdown align="right">
                    <template #trigger="{ toggle }">
                        <Button variant="ghost" size="icon-sm" aria-label="Row actions" @click="toggle">
                            <MoreHorizontal class="size-4" />
                        </Button>
                    </template>

                    <DropdownItem as="a" :href="row.url" target="_blank" v-if="row.url">
                        <ExternalLink class="size-4 text-muted-foreground" />
                        View page
                    </DropdownItem>

                    <DropdownItem as="a" :href="row.edit_url" v-if="row.edit_url">
                        <Pencil class="size-4 text-muted-foreground" />
                        Edit page
                    </DropdownItem>

                    <DropdownItem @click="openEdit(row)">
                        <Pencil class="size-4 text-muted-foreground" />
                        Edit
                    </DropdownItem>

                    <DropdownItem tone="danger" @click="askDelete(row)">
                        <Trash2 class="size-4" />
                        Delete
                    </DropdownItem>
                </Dropdown>
            </template>
        </DataTable>

        <Modal
            :open="modalOpen"
            :title="isEditing ? 'Edit centre' : 'New centre'"
            :description="
                isEditing
                    ? 'Update this centre and the page it renders.'
                    : 'Add a centre of excellence with its own page.'
            "
            @close="closeModal"
        >
            <form class="space-y-4 p-5" @submit.prevent="submit">
                <FormField label="Title" required :error="form.errors.title">
                    <template #default="{ id, describedBy, invalid }">
                        <Input :id="id" v-model="form.title" :aria-describedby="describedBy" :invalid="invalid" />
                    </template>
                </FormField>

                <FormField label="Slug" :error="form.errors.slug" hint="Leave blank to generate it from the title.">
                    <template #default="{ id, describedBy, invalid }">
                        <Input :id="id" v-model="form.slug" :aria-describedby="describedBy" :invalid="invalid" />
                    </template>
                </FormField>

                <FormField label="Short description" :error="form.errors.description" hint="Shown on cards and listings.">
                    <template #default="{ id, describedBy, invalid }">
                        <Input :id="id" v-model="form.description" :aria-describedby="describedBy" :invalid="invalid" />
                    </template>
                </FormField>

                <FormField label="Body" :error="form.errors.body" hint="The main copy on the centre's own page.">
                    <template #default="{ id, describedBy, invalid }">
                        <textarea
                            :id="id"
                            v-model="form.body"
                            rows="4"
                            :aria-describedby="describedBy"
                            :aria-invalid="invalid"
                            class="flex w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                        ></textarea>
                    </template>
                </FormField>

                <FormField
                    label="Image"
                    :error="form.errors.image"
                    hint="Upload the centre photograph. A preview appears after the file is chosen."
                >
                    <MediaUploader
                        subject-type="centre"
                        :subject-id="editing?.id ?? null"
                        :draft-token="draftToken || null"
                        collection="featured"
                        label="Centre image"
                        @update:url="form.image = $event"
                    />
                    <input type="hidden" v-model="form.image" />
                </FormField>


                <FormField label="Link URL" :error="form.errors.link_url">
                    <template #default="{ id, describedBy, invalid }">
                        <Input :id="id" v-model="form.link_url" :aria-describedby="describedBy" :invalid="invalid" />
                    </template>
                </FormField>

                <FormField label="Link label" :error="form.errors.link_label">
                    <template #default="{ id, describedBy, invalid }">
                        <Input :id="id" v-model="form.link_label" :aria-describedby="describedBy" :invalid="invalid" />
                    </template>
                </FormField>

                <FormField label="Sort order" hint="Lower numbers appear first.">
                    <template #default="{ id, describedBy, invalid }">
                        <Input
                            :id="id"
                            v-model="form.sort_order"
                            type="number"
                            min="0"
                            :aria-describedby="describedBy"
                            :invalid="invalid"
                        />
                    </template>
                </FormField>

                <Switch
                    v-model="form.is_active"
                    label="Visible on the public site"
                    description="Hidden centres are not listed but stay in the admin."
                />
            </form>

            <template #footer>
                <Button variant="ghost" :disabled="form.processing" @click="closeModal">Cancel</Button>
                <Button :loading="form.processing" @click="submit">
                    {{ isEditing ? 'Save changes' : 'Create centre' }}
                </Button>
            </template>
        </Modal>

        <ConfirmDialog
            :open="confirmOpen"
            title="Delete this centre?"
            message="The centre and its page will be removed. This cannot be undone."
            :processing="deleting"
            @close="confirmOpen = false"
            @confirm="confirmDelete"
        />
    </AdminLayout>
</template>
