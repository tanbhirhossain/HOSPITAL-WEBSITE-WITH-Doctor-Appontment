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

interface StoryRow {
    id: number;
    patient_name: string;
    role: string | null;
    quote: string | null;
    rating: number;
    photo: string | null;
    sort_order: number;
    is_active: boolean;
}

const props = defineProps<{
    testimonials: Paginated<StoryRow>;
    filters: Record<string, unknown>;
    query: { search: string; sort: string; direction: 'asc' | 'desc'; per_page: number };
}>();

const { can } = usePermission();

const columns: DataTableColumn[] = [
    { key: 'patient_name', label: 'Patient', sortable: true },
    { key: 'quote', label: 'Story', sortable: false, hideBelow: 'md' },
    { key: 'rating', label: 'Rating', sortable: true, align: 'center', width: '7rem', hideBelow: 'lg' },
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

type StoryForm = {
    patient_name: string;
    role: string;
    quote: string;
    rating: number;
    sort_order: number;
    is_active: boolean;
    draft_token: string;
};

const blank = (): StoryForm => ({
    patient_name: '',
    role: '',
    quote: '',
    rating: 5,
    sort_order: 0,
    is_active: true,
    draft_token: '',
});

const form = useForm<StoryForm>(blank());
const modalOpen = ref(false);
const editing = ref<StoryRow | null>(null);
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

function openEdit(row: StoryRow): void {
    editing.value = row;
    draftToken.value = '';
    form.draft_token = '';
    form.patient_name = row.patient_name;
    form.role = row.role ?? '';
    form.quote = row.quote ?? '';
    form.rating = row.rating || 5;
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
        form.put(`/admin/testimonials/${editing.value.id}`, options);
        return;
    }

    form.post('/admin/testimonials', options);
}

const confirmOpen = ref(false);
const deleting = ref(false);
const pendingDelete = ref<StoryRow | null>(null);

function askDelete(row: StoryRow): void {
    pendingDelete.value = row;
    confirmOpen.value = true;
}

function confirmDelete(): void {
    if (!pendingDelete.value) return;
    deleting.value = true;
    form.delete(`/admin/testimonials/${pendingDelete.value.id}`, {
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
        <Head title="Patient stories" />

        <PageHeader
            title="Patient stories"
            description="Quotes on the homepage. Upload a photograph — do not paste an image URL."
            :breadcrumbs="[{ title: 'Content' }, { title: 'Patient stories' }]"
        >
            <template #actions>
                <Button v-if="can('testimonial.create')" @click="openCreate">
                    <Plus class="size-4" />
                    New story
                </Button>
            </template>
        </PageHeader>

        <div class="mt-6">
            <DataTable
                :columns="columns"
                :rows="testimonials.data"
                :meta="testimonials"
                url="/admin/testimonials"
                :only="['testimonials']"
                :filter-defs="filterDefs"
                :initial-filters="filters"
                :initial-search="query.search"
                :initial-sort="query.sort || 'sort_order'"
                :initial-direction="query.direction || 'asc'"
                :initial-per-page="query.per_page"
                search-placeholder="Search stories…"
                empty-title="No patient stories yet"
                empty-description="Add a quote so the homepage carousel can fill."
            >
                <template #cell-patient_name="{ row }">
                    <div class="flex min-w-0 items-center gap-3">
                        <img v-if="row.photo" :src="row.photo" alt="" class="size-10 rounded-full object-cover bg-muted" />
                        <div class="min-w-0">
                            <p class="truncate font-medium text-foreground">{{ row.patient_name }}</p>
                            <p class="truncate text-xs text-muted-foreground">{{ row.role || '—' }}</p>
                        </div>
                    </div>
                </template>
                <template #cell-quote="{ row }">
                    <span class="line-clamp-2 text-sm text-muted-foreground">{{ row.quote || '—' }}</span>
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
                        <DropdownItem v-if="can('testimonial.update')" @click="openEdit(row)">
                            <Pencil class="size-4 text-muted-foreground" />
                            Edit
                        </DropdownItem>
                        <DropdownItem v-if="can('testimonial.delete')" tone="danger" @click="askDelete(row)">
                            <Trash2 class="size-4" />
                            Delete
                        </DropdownItem>
                    </Dropdown>
                </template>
            </DataTable>
        </div>

        <Modal :open="modalOpen" :title="isEditing ? 'Edit story' : 'New story'" @close="closeModal">
            <form class="space-y-4 p-5" @submit.prevent="submit">
                <FormField label="Patient name" required :error="form.errors.patient_name">
                    <Input v-model="form.patient_name" placeholder="Ayesha Rahman" />
                </FormField>
                <FormField label="Role" :error="form.errors.role">
                    <Input v-model="form.role" placeholder="Cardiology patient" />
                </FormField>
                <FormField label="Quote" required :error="form.errors.quote">
                    <Textarea v-model="form.quote" :rows="4" placeholder="The team looked after me with care and clarity." />
                </FormField>
                <FormField label="Photograph">
                    <MediaUploader
                        subject-type="testimonial"
                        :subject-id="editing?.id ?? null"
                        :draft-token="draftToken || null"
                        collection="photo"
                        label="Patient photo"
                    />
                </FormField>
                <div class="grid gap-4 sm:grid-cols-2">
                    <FormField label="Rating" :error="form.errors.rating">
                        <Input v-model="form.rating" type="number" min="1" max="5" />
                    </FormField>
                    <FormField label="Sort order">
                        <Input v-model="form.sort_order" type="number" min="0" />
                    </FormField>
                </div>
                <Switch v-model="form.is_active" label="Visible on the homepage" />
            </form>
            <template #footer>
                <Button variant="ghost" :disabled="form.processing" @click="closeModal">Cancel</Button>
                <Button :loading="form.processing" @click="submit">{{ isEditing ? 'Save changes' : 'Create story' }}</Button>
            </template>
        </Modal>

        <ConfirmDialog
            :open="confirmOpen"
            title="Delete this story?"
            message="It will disappear from the homepage. This cannot be undone."
            :processing="deleting"
            @close="confirmOpen = false"
            @confirm="confirmDelete"
        />
    </AdminLayout>
</template>
