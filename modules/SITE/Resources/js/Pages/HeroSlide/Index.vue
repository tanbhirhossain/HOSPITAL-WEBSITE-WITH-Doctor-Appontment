<script setup lang="ts">
import AdminLayout from '../../../../../CORE/Resources/js/Layouts/AdminLayout.vue';
import Badge from '../../../../../CORE/Resources/js/Components/ui/Badge.vue';
import Button from '../../../../../CORE/Resources/js/Components/ui/Button.vue';
import ConfirmDialog from '../../../../../CORE/Resources/js/Components/ui/ConfirmDialog.vue';
import FormField from '../../../../../CORE/Resources/js/Components/ui/FormField.vue';
import Input from '../../../../../CORE/Resources/js/Components/ui/Input.vue';
import MediaUploader from '../../../../../CORE/Resources/js/Components/ui/MediaUploader.vue';
import Modal from '../../../../../CORE/Resources/js/Components/ui/Modal.vue';
import PageHeader from '../../../../../CORE/Resources/js/Components/ui/PageHeader.vue';
import Switch from '../../../../../CORE/Resources/js/Components/ui/Switch.vue';
import Textarea from '../../../../../CORE/Resources/js/Components/ui/Textarea.vue';
import { toast } from '../../../../../CORE/Resources/js/Composables/useToast';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ImagePlus, Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface Slide {
    id: number;
    title: string | null;
    heading_title: string | null;
    highlight_text: string | null;
    image: string;
    alt_text: string | null;
    link_url: string | null;
    sort_order: number;
    is_active: boolean;
}

const props = defineProps<{ slides: Slide[] }>();

const editing = ref<Slide | null>(null);
const showForm = ref(false);
const pendingDelete = ref<Slide | null>(null);

const isEditing = computed(() => editing.value !== null);

/**
 * Create forms have no record id to attach a file to, so the image parks
 * under this token and moves onto the slide when the form is saved.
 */
const draftToken = ref('');

function newDraftToken(): string {
    return crypto.randomUUID ? crypto.randomUUID() : String(Date.now()) + Math.random().toString(16).slice(2);
}

const form = useForm({
    draft_token: '',
    title: '',
    heading_title: '',
    highlight_text: '',
    image: '',
    alt_text: '',
    link_url: '',
    sort_order: 0,
    is_active: true,
});

function openCreate() {
    editing.value = null;
    hasUploadedImage.value = false;
    form.reset();
    draftToken.value = newDraftToken();
    form.draft_token = draftToken.value;
    form.is_active = true;
    form.sort_order = props.slides.length;
    showForm.value = true;
}

function openEdit(slide: Slide) {
    editing.value = slide;
    hasUploadedImage.value = false;
    draftToken.value = '';
    form.draft_token = '';
    form.title = slide.title ?? '';
    form.heading_title = slide.heading_title ?? '';
    form.highlight_text = slide.highlight_text ?? '';
    form.image = slide.image;
    form.alt_text = slide.alt_text ?? '';
    form.link_url = slide.link_url ?? '';
    form.sort_order = slide.sort_order;
    form.is_active = slide.is_active;
    showForm.value = true;
}

/**
 * The highlight only ever colours a phrase that already exists inside the
 * heading, so the two fields are kept in sync here rather than left to
 * chance: a phrase that is not part of the heading would silently render
 * nothing on the homepage.
 */
const headingText = computed(() => String(form.heading_title ?? ''));

const highlightPhrase = computed(() => String(form.highlight_text ?? '').trim());

/** True when the typed phrase is not present in the heading. */
const highlightMismatch = computed(
    () =>
        highlightPhrase.value !== '' &&
        headingText.value.trim() !== '' &&
        !headingText.value.toLowerCase().includes(highlightPhrase.value.toLowerCase()),
);

/**
 * The heading with the highlight marked, so the editor sees the result on the
 * homepage without saving first.
 */
const headingPreview = computed(() => {
    const heading = headingText.value;

    // Inline **markup** wins, mirroring what the homepage does.
    const marked = heading.match(/\*\*([^*]+)\*\*/);

    if (marked && marked.index !== undefined) {
        return {
            before: heading.slice(0, marked.index).replace(/\*\*/g, ''),
            highlight: marked[1].trim(),
            after: heading.slice(marked.index + marked[0].length).replace(/\*\*/g, ''),
        };
    }

    const phrase = highlightPhrase.value;

    if (!phrase || !heading) {
        return { before: heading, highlight: null, after: '' };
    }

    const at = heading.toLowerCase().indexOf(phrase.toLowerCase());

    if (at === -1) {
        return { before: heading, highlight: null, after: '' };
    }

    return {
        before: heading.slice(0, at),
        highlight: heading.slice(at, at + phrase.length),
        after: heading.slice(at + phrase.length),
    };
});

/**
 * Every run of words in the heading that can be picked as the highlight.
 * Selecting one sets the phrase to the heading's exact wording, which is why
 * a mismatch is never produced by using this control.
 */
const highlightOptions = computed(() => {
    const heading = headingText.value;
    const words = [...heading.matchAll(/\S+/g)];

    if (!words.length) {
        return [];
    }

    const ranges: Array<{ start: number; end: number }> = [];
    const maxSpan = 6;

    for (let i = 0; i < words.length; i += 1) {
        for (let span = 1; span <= maxSpan && i + span <= words.length; span += 1) {
            const first = words[i];
            const last = words[i + span - 1];
            ranges.push({
                start: first.index ?? 0,
                end: (last.index ?? 0) + last[0].length,
            });
        }
    }

    const seen = new Set<string>();

    return ranges
        .map(({ start, end }) => heading.slice(start, end))
        .filter((text) => {
            const key = text.toLowerCase();

            if (seen.has(key)) return false;

            seen.add(key);

            return true;
        });
});

function toggleHighlight(option: string): void {
    form.highlight_text =
        highlightPhrase.value.toLowerCase() === option.toLowerCase() ? '' : option;
}

/** True once the media library actually holds a file for this slide. */
const hasUploadedImage = ref(false);

/**
 * The uploader emits '' while it is loading, and on every load when the
 * slide's image lives in the `image` column rather than in the media
 * library. Ignoring an empty emit keeps the existing value, so an update
 * that only touches other fields no longer trips the `image` required rule.
 */
function onImageUrl(url: string): void {
    if (!url) return;

    form.image = url;
    hasUploadedImage.value = true;
}

function closeForm() {
    showForm.value = false;
    editing.value = null;
    hasUploadedImage.value = false;
}

function submit() {
    const wasEditing = editing.value !== null;

    const options = {
        preserveScroll: true,
        onSuccess: () => {
            showForm.value = false;
            editing.value = null;
            hasUploadedImage.value = false;
            form.reset();
            toast.success({ title: wasEditing ? 'Slide updated' : 'Slide added' });
        },
        onError: () => toast.error({ title: 'Please review the highlighted fields.' }),
    };

    if (wasEditing) {
        // `image` is `sometimes|required` on update, so an empty value must be
        // left out entirely rather than sent as '' - the slide keeps the image
        // it already has.
        form.transform((payload: Record<string, unknown>) => {
            const data = { ...payload };

            if (!data.image) {
                delete data.image;
            }

            return data;
        }).put(`/admin/site/hero-slides/${editing.value!.id}`, {
            ...options,
            onFinish: () => form.transform((payload) => payload),
        });

        return;
    }

    form.post('/admin/site/hero-slides', options);
}

function toggle(slide: Slide) {
    router.patch(
        `/admin/site/hero-slides/${slide.id}/toggle`,
        {},
        {
            preserveScroll: true,
            onSuccess: () => toast.success({ title: 'Visibility updated' }),
        },
    );
}

function confirmDelete() {
    if (!pendingDelete.value) return;

    router.delete(`/admin/site/hero-slides/${pendingDelete.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            pendingDelete.value = null;
            toast.success({ title: 'Slide removed' });
        },
    });
}
</script>

<template>
    <AdminLayout>
        <Head title="Hero Slider" />

        <div class="mx-auto w-full max-w-5xl space-y-6 p-6">
            <PageHeader
                title="Hero Slider"
                description="The full-bleed images that rotate behind the homepage headline."
            >
                <template #actions>
                    <Button @click="openCreate">
                        <Plus class="size-4" />
                        Add slide
                    </Button>
                </template>
            </PageHeader>

            <div v-if="!slides.length" class="rounded-xl border border-dashed p-12 text-center">
                <ImagePlus class="mx-auto size-8 text-muted-foreground" />
                <p class="mt-3 text-sm font-medium">No slides yet</p>
                <p class="mt-1 text-sm text-muted-foreground">
                    Add one to give the homepage a rotating backdrop.
                </p>
            </div>

            <ul v-else class="space-y-3">
                <li
                    v-for="slide in slides"
                    :key="slide.id"
                    class="flex items-center gap-4 rounded-xl border bg-card p-3"
                >
                    <img
                        :src="slide.image"
                        :alt="slide.alt_text ?? slide.title ?? 'Hero slide'"
                        class="size-20 shrink-0 rounded-lg object-cover"
                    />

                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium">
                            {{ slide.title || 'Untitled slide' }}
                        </p>
                        <p class="truncate text-xs text-muted-foreground">
                            {{ slide.image }}
                        </p>
                        <p v-if="slide.heading_title" class="mt-1 truncate text-xs text-foreground">
                            <span class="text-muted-foreground">Heading:</span> {{ slide.heading_title }}
                            <em v-if="slide.highlight_text" class="font-semibold not-italic text-amz-red">{{
                                slide.highlight_text
                            }}</em>
                        </p>
                        <p class="mt-1 text-xs text-muted-foreground">
                            Order {{ slide.sort_order }}<span v-if="slide.link_url"> · links out</span>
                        </p>
                    </div>

                    <Badge :tone="slide.is_active ? 'success' : 'neutral'">
                        {{ slide.is_active ? 'Visible' : 'Hidden' }}
                    </Badge>

                    <div class="flex shrink-0 items-center gap-2">
                        <Button variant="ghost" size="icon-sm" @click="toggle(slide)">
                            <span class="sr-only">Toggle visibility</span>
                            <Switch :model-value="slide.is_active" size="sm" @click.stop="toggle(slide)" />
                        </Button>
                        <Button variant="ghost" size="icon-sm" @click="openEdit(slide)">
                            <Pencil class="size-4" />
                            <span class="sr-only">Edit</span>
                        </Button>
                        <Button variant="ghost" size="icon-sm" @click="pendingDelete = slide">
                            <Trash2 class="size-4" />
                            <span class="sr-only">Delete</span>
                        </Button>
                    </div>
                </li>
            </ul>
        </div>

        <Modal
            :open="showForm"
            :title="isEditing ? 'Edit slide' : 'Add slide'"
            description="The image rotates behind the homepage headline. A heading set here appears while this slide is on screen."
            size="lg"
            @close="closeForm"
        >
            <form class="space-y-5 p-5" @submit.prevent="submit">
                <FormField
                    label="Image"
                    :error="form.errors.image"
                    hint="Upload the slide photograph. A preview appears after the file is chosen."
                >
                    <MediaUploader
                        subject-type="hero-slide"
                        :subject-id="editing?.id ?? null"
                        :draft-token="draftToken || null"
                        collection="featured"
                        label="Slide image"
                        @update:url="onImageUrl"
                    />
                    <input type="hidden" v-model="form.image" />

                    <!-- A slide may carry its image as a plain path (seeded, or the
                         URL column). The media library is empty in that case, so
                         preview the fallback here rather than an empty uploader. -->
                    <div v-if="form.image && !hasUploadedImage" class="mt-3 flex items-center gap-3">
                        <img
                            :src="form.image"
                            alt=""
                            class="size-16 shrink-0 rounded-lg border border-border object-cover"
                        />
                        <p class="min-w-0 flex-1 truncate text-xs text-muted-foreground">
                            {{ form.image }}
                        </p>
                    </div>
                </FormField>

                <FormField
                    label="Heading Title"
                    hint="Type the headline. Wrap any part in **double asterisks** to show it in brand red, e.g. Advanced care, delivered with **a steady hand.** Leave empty to keep the default site heading."
                    :error="form.errors.heading_title"
                >
                    <template #default="{ id, describedBy }">
                        <Textarea
                            :id="id"
                            v-model="form.heading_title"
                            :rows="2"
                            maxlength="180"
                            placeholder="Advanced care, delivered with a steady hand."
                            :aria-describedby="describedBy"
                            :invalid="Boolean(form.errors.heading_title)"
                        />

                        <!-- Live preview of the headline, with the highlight applied. -->
                        <div
                            v-if="headingText.trim()"
                            class="rounded-lg border border-border bg-muted/40 px-3 py-2.5"
                        >
                            <p class="text-[11px] font-medium tracking-wide text-muted-foreground uppercase">
                                Homepage preview
                            </p>
                            <p class="mt-1 text-sm leading-snug text-foreground">
                                <template v-if="headingPreview.highlight">
                                    {{ headingPreview.before
                                    }}<em class="font-semibold not-italic text-amz-red">{{
                                        headingPreview.highlight
                                    }}</em
                                    >{{ headingPreview.after }}
                                </template>
                                <template v-else>{{ headingPreview.before }}</template>
                            </p>
                        </div>
                    </template>
                </FormField>

                <FormField
                    label="Highlight phrase (optional)"
                    hint="Only used when the heading has no **markers**. Pick the words to show in brand red."
                    :error="form.errors.highlight_text"
                >
                    <template #default="{ id, describedBy }">
                        <Input
                            :id="id"
                            v-model="form.highlight_text"
                            placeholder="a steady hand."
                            :aria-describedby="describedBy"
                            :invalid="Boolean(form.errors.highlight_text)"
                        />

                        <div v-if="highlightOptions.length" class="flex flex-wrap gap-1.5">
                            <button
                                v-for="option in highlightOptions"
                                :key="option"
                                type="button"
                                class="rounded-full border px-2.5 py-1 text-xs transition"
                                :class="
                                    highlightPhrase.toLowerCase() === option.toLowerCase()
                                        ? 'border-amz-red bg-amz-red/10 font-medium text-amz-red'
                                        : 'border-border text-muted-foreground hover:border-foreground/30 hover:text-foreground'
                                "
                                @click="toggleHighlight(option)"
                            >
                                {{ option }}
                            </button>
                        </div>

                        <p v-if="highlightMismatch" class="text-xs leading-snug text-amber-600">
                            "{{ highlightPhrase }}" is not part of the heading above, so nothing
                            will be highlighted. Pick a phrase from the list instead.
                        </p>
                    </template>
                </FormField>

                <div class="grid grid-cols-1 gap-4 border-t border-border pt-5 sm:grid-cols-2">
                    <FormField label="Title" hint="Optional. Used for admin identification." :error="form.errors.title">
                        <template #default="{ id, describedBy }">
                            <Input
                                :id="id"
                                v-model="form.title"
                                :aria-describedby="describedBy"
                                :invalid="Boolean(form.errors.title)"
                            />
                        </template>
                    </FormField>

                    <FormField label="Sort order" hint="Lower shows first." :error="form.errors.sort_order">
                        <template #default="{ id, describedBy }">
                            <Input
                                :id="id"
                                v-model="form.sort_order"
                                type="number"
                                min="0"
                                :aria-describedby="describedBy"
                                :invalid="Boolean(form.errors.sort_order)"
                            />
                        </template>
                    </FormField>

                    <FormField
                        label="Alt text"
                        hint="Describes the image for screen readers."
                        :error="form.errors.alt_text"
                    >
                        <template #default="{ id, describedBy }">
                            <Input
                                :id="id"
                                v-model="form.alt_text"
                                :aria-describedby="describedBy"
                                :invalid="Boolean(form.errors.alt_text)"
                            />
                        </template>
                    </FormField>

                    <FormField
                        label="Link URL"
                        hint="Optional. Whole slide links here."
                        :error="form.errors.link_url"
                    >
                        <template #default="{ id, describedBy }">
                            <Input
                                :id="id"
                                v-model="form.link_url"
                                type="url"
                                placeholder="https://"
                                :aria-describedby="describedBy"
                                :invalid="Boolean(form.errors.link_url)"
                            />
                        </template>
                    </FormField>
                </div>

                <Switch
                    v-model="form.is_active"
                    label="Visible on the homepage"
                    description="Hidden slides stay in the admin but are left out of the rotation."
                />
            </form>

            <template #footer>
                <Button variant="ghost" :disabled="form.processing" @click="closeForm">Cancel</Button>
                <Button :loading="form.processing" @click="submit">
                    {{ isEditing ? 'Save changes' : 'Add slide' }}
                </Button>
            </template>
        </Modal>

        <ConfirmDialog
            :open="pendingDelete !== null"
            title="Remove this slide?"
            :message="pendingDelete ? `“${pendingDelete.title || 'Untitled slide'}” will no longer appear on the homepage.` : ''"
            confirm-label="Remove"
            tone="danger"
            @close="pendingDelete = null"
            @confirm="confirmDelete"
        />
    </AdminLayout>
</template>
