<script setup lang="ts">
import AdminLayout from '../../../../../CORE/Resources/js/Layouts/AdminLayout.vue';
import Badge from '../../../../../CORE/Resources/js/Components/ui/Badge.vue';
import Button from '../../../../../CORE/Resources/js/Components/ui/Button.vue';
import ConfirmDialog from '../../../../../CORE/Resources/js/Components/ui/ConfirmDialog.vue';
import FormField from '../../../../../CORE/Resources/js/Components/ui/FormField.vue';
import Input from '../../../../../CORE/Resources/js/Components/ui/Input.vue';
import Select from '../../../../../CORE/Resources/js/Components/ui/Select.vue';
import Modal from '../../../../../CORE/Resources/js/Components/ui/Modal.vue';
import PageHeader from '../../../../../CORE/Resources/js/Components/ui/PageHeader.vue';
import Switch from '../../../../../CORE/Resources/js/Components/ui/Switch.vue';
import { toast } from '../../../../../CORE/Resources/js/Composables/useToast';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Globe, Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface Link {
    id: number;
    platform: string;
    label: string | null;
    display_label: string;
    glyph: string;
    url: string;
    sort_order: number;
    is_active: boolean;
}

type Platform = [string, string];

const props = defineProps<{
    links: Link[];
    platforms: Record<string, Platform>;
    available: string[];
}>();

const editing = ref<Link | null>(null);
const showForm = ref(false);
const pendingDelete = ref<Link | null>(null);

const isEditing = computed(() => editing.value !== null);

// When editing, the row's own platform stays selectable; otherwise only
// platforms not already in use are offered, so the footer cannot end up
// with two identical icons.
const platformOptions = computed<string[]>(() =>
    isEditing.value && editing.value
        ? [editing.value.platform, ...props.available]
        : props.available,
);

const form = useForm({
    platform: '',
    label: '',
    url: '',
    sort_order: 0,
    is_active: true,
});

function openCreate() {
    editing.value = null;
    form.reset();
    form.platform = props.available[0] ?? '';
    form.is_active = true;
    form.sort_order = props.links.length;
    showForm.value = true;
}

function openEdit(link: Link) {
    editing.value = link;
    form.platform = link.platform;
    form.label = link.label ?? '';
    form.url = link.url;
    form.sort_order = link.sort_order;
    form.is_active = link.is_active;
    showForm.value = true;
}

function submit() {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            showForm.value = false;
            editing.value = null;
            form.reset();
            toast.success({ title: isEditing.value ? 'Link updated' : 'Link added' });
        },
        onError: () => toast.error({ title: 'Please review the highlighted fields.' }),
    };

    if (editing.value) {
        form.put(`/admin/site/social-links/${editing.value.id}`, options);
    } else {
        form.post('/admin/site/social-links', options);
    }
}

function toggle(link: Link) {
    router.patch(
        `/admin/site/social-links/${link.id}/toggle`,
        {},
        {
            preserveScroll: true,
            onSuccess: () => toast.success({ title: 'Visibility updated' }),
        },
    );
}

function confirmDelete() {
    if (!pendingDelete.value) return;

    router.delete(`/admin/site/social-links/${pendingDelete.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            pendingDelete.value = null;
            toast.success({ title: 'Link removed' });
        },
    });
}
</script>

<template>
    <AdminLayout>
        <Head title="Social Media" />

        <div class="mx-auto w-full max-w-5xl space-y-6 p-6">
            <PageHeader
                title="Social Media"
                description="Profiles linked from the site footer."
            >
                <template #actions>
                    <Button :disabled="!available.length" @click="openCreate">
                        <Plus class="size-4" />
                        Add profile
                    </Button>
                </template>
            </PageHeader>

            <p v-if="!available.length" class="rounded-lg border bg-muted/40 p-3 text-sm text-muted-foreground">
                Every supported platform already has a link. Remove one to add a different profile.
            </p>

            <div v-if="!links.length" class="rounded-xl border border-dashed p-12 text-center">
                <Globe class="mx-auto size-8 text-muted-foreground" />
                <p class="mt-3 text-sm font-medium">No social profiles yet</p>
                <p class="mt-1 text-sm text-muted-foreground">
                    The footer shows social icons only for profiles added here.
                </p>
            </div>

            <ul v-else class="space-y-3">
                <li
                    v-for="link in links"
                    :key="link.id"
                    class="flex items-center gap-4 rounded-xl border bg-card p-3"
                >
                    <span
                        class="grid size-10 shrink-0 place-items-center rounded-full bg-muted text-sm font-semibold"
                        aria-hidden="true"
                    >{{ link.glyph }}</span>

                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium">{{ link.display_label }}</p>
                        <a
                            :href="link.url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="truncate text-xs text-muted-foreground hover:underline"
                        >{{ link.url }}</a>
                    </div>

                    <Badge :tone="link.is_active ? 'success' : 'neutral'">
                        {{ link.is_active ? 'Visible' : 'Hidden' }}
                    </Badge>

                    <div class="flex shrink-0 items-center gap-2">
                        <Button variant="ghost" size="icon-sm" @click="toggle(link)">
                            <Switch :model-value="link.is_active" size="sm" />
                            <span class="sr-only">Toggle visibility</span>
                        </Button>
                        <Button variant="ghost" size="icon-sm" @click="openEdit(link)">
                            <Pencil class="size-4" />
                            <span class="sr-only">Edit</span>
                        </Button>
                        <Button variant="ghost" size="icon-sm" @click="pendingDelete = link">
                            <Trash2 class="size-4" />
                            <span class="sr-only">Delete</span>
                        </Button>
                    </div>
                </li>
            </ul>
        </div>

        <Modal
            :open="showForm"
            :title="isEditing ? 'Edit profile' : 'Add profile'"
            @close="showForm = false"
        >
            <form class="space-y-4" @submit.prevent="submit">
                <FormField label="Platform" :error="form.errors.platform" required>
                    <Select
                        v-model="form.platform"
                        :options="platformOptions.map((key) => ({ value: key, label: platforms[key] ? platforms[key][0] : key }))"
                        placeholder="Choose a platform"
                    />
                </FormField>

                <FormField
                    label="Label"
                    hint="Optional. Defaults to the platform name."
                    :error="form.errors.label"
                >
                    <Input v-model="form.label" />
                </FormField>

                <FormField label="Profile URL" :error="form.errors.url" required>
                    <Input v-model="form.url" type="url" placeholder="https://facebook.com/..." />
                </FormField>

                <FormField label="Sort order" hint="Lower shows first." :error="form.errors.sort_order">
                    <Input v-model="form.sort_order" type="number" min="0" />
                </FormField>

                <FormField label="Visible">
                    <Switch v-model="form.is_active" />
                </FormField>

                <div class="flex justify-end gap-2 pt-2">
                    <Button type="button" variant="outline" @click="showForm = false">Cancel</Button>
                    <Button type="submit" :loading="form.processing">
                        {{ isEditing ? 'Save changes' : 'Add profile' }}
                    </Button>
                </div>
            </form>
        </Modal>

        <ConfirmDialog
            :open="pendingDelete !== null"
            title="Remove this profile?"
            :message="pendingDelete ? `The ${pendingDelete.display_label} icon will no longer appear in the footer.` : ''"
            confirm-label="Remove"
            tone="danger"
            @close="pendingDelete = null"
            @confirm="confirmDelete"
        />
    </AdminLayout>
</template>
