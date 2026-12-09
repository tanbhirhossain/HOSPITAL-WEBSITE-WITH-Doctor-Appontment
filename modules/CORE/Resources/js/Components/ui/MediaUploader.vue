<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue';
import { ImagePlus, Loader2, Trash2, UploadCloud } from 'lucide-vue-next';
import { route } from '@/ziggy';
import Button from './Button.vue';

/** The shape MediaController::payload() returns. */
export interface MediaItem {
    id: number;
    uuid: string;
    name: string;
    file_name: string;
    collection_name: string;
    mime_type: string;
    size: number;
    url: string;
    thumb: string;
    order: number | null;
}

const props = withDefaults(
    defineProps<{
        subjectType:
            | 'doctor'
            | 'department'
            | 'article'
            | 'centre'
            | 'hero-slide'
            | 'care-unit'
            | 'care-team-member'
            | 'critical-care-page'
            | 'seo'
            | 'health-package'
            | 'partner'
            | 'testimonial'
            | 'page-section';
        /** Null while the record is unsaved — there is no id to attach to. */
        subjectId?: number | null;
        /**
         * Set on a create form, which has no id yet. Files park under this
         * token and are moved onto the record when the form is saved.
         */
        draftToken?: string | null;
        collection?: string;
        multiple?: boolean;
        label?: string;
        hint?: string;
    }>(),
    {
        subjectId: null,
        draftToken: null,
        collection: 'featured',
        multiple: false,
        label: '',
        hint: '',
    },
);

const emit = defineEmits<{
    uploaded: [item: MediaItem];
    'update:url': [url: string];
}>();

const items = ref<MediaItem[]>([]);
const fileInput = ref<HTMLInputElement | null>(null);
const busy = ref(false);
const error = ref('');

// Either there is a record to attach to, or a token to park the file under.
const hasDraft = computed(() => !!props.draftToken);
const canUpload = computed(
    () => (props.subjectId !== null && props.subjectId !== undefined) || hasDraft.value,
);

/**
 * Laravel ships an encrypted `XSRF-TOKEN` cookie and VerifyCsrfToken accepts
 * it back on the `X-XSRF-TOKEN` header. This app's layout has no
 * `csrf-token` meta tag, so the cookie is the only source available.
 */
function csrfToken(): string {
    const match = document.cookie.match(/XSRF-TOKEN=([^;]+)/);

    return match ? decodeURIComponent(match[1]) : '';
}

function mediaPath(name: 'index' | 'store' | 'destroy', id?: number): string {
    try {
        if (typeof route === 'function') {
            if (name === 'destroy' && id !== undefined) {
                return route('core.media.destroy', id);
            }
            if (name === 'index') {
                return route('core.media.index');
            }
            if (name === 'store') {
                return route('core.media.store');
            }
        }
    } catch {
        // Ziggy missing — fall through to the known path.
    }

    return name === 'destroy' && id !== undefined ? `/admin/media/${id}` : '/admin/media';
}

function errorMessage(data: Record<string, unknown>, fallback: string): string {
    const errors = data.errors;

    if (errors && typeof errors === 'object') {
        const first = Object.values(errors as Record<string, unknown>).flat()[0];

        if (typeof first === 'string' && first !== '') {
            return first;
        }
    }

    return typeof data.message === 'string' && data.message !== '' ? data.message : fallback;
}

async function request(url: string, method: 'GET' | 'POST' | 'DELETE', body?: FormData): Promise<Record<string, unknown>> {
    const response = await fetch(url, {
        method,
        headers: {
            'X-XSRF-TOKEN': csrfToken(),
            'X-Requested-With': 'XMLHttpRequest',
            Accept: 'application/json',
        },
        body,
        credentials: 'same-origin',
    });

    const data = (await response.json().catch(() => ({}))) as Record<string, unknown>;

    if (!response.ok) {
        throw new Error(errorMessage(data, `Request failed with ${response.status}`));
    }

    return data;
}

/** The fields that identify where a file belongs. */
function identify(): Record<string, string> {
    const fields: Record<string, string> = { collection: props.collection };

    if (props.draftToken) {
        fields.draft_token = props.draftToken;
    } else {
        fields.subject_type = props.subjectType;
        fields.subject_id = String(props.subjectId);
    }

    return fields;
}

/**
 * Loads whatever is already attached. Doing this here rather than through a
 * page prop means a form only has to pass a subject id to get a working
 * uploader — no controller or Inertia payload changes.
 */
async function load(): Promise<void> {
    items.value = [];

    if (!canUpload.value) {
        return;
    }

    busy.value = true;
    error.value = '';

    const query = new URLSearchParams(identify());

    try {
        const data = await request(`${mediaPath('index')}?${query.toString()}`, 'GET');
        const media = data.media as MediaItem[] | undefined;

        items.value = media ?? [];
        emit('update:url', items.value[0]?.url ?? '');
    } catch (e) {
        error.value = e instanceof Error ? e.message : 'Could not load the attached images.';
    } finally {
        busy.value = false;
    }
}

async function upload(file: File): Promise<void> {
    if (!canUpload.value) {
        return;
    }

    busy.value = true;
    error.value = '';

    const body = new FormData();
    for (const [key, value] of Object.entries(identify())) {
        body.append(key, value);
    }
    body.append('file', file);

    try {
        const data = await request(mediaPath('store'), 'POST', body);
        const media = data.media as MediaItem;

        // A single-file collection replaces whatever was there.
        items.value = props.multiple ? [...items.value, media] : [media];
        emit('uploaded', media);
        emit('update:url', items.value[0]?.url ?? '');
    } catch (e) {
        error.value = e instanceof Error ? e.message : 'Upload failed. Use a JPG, PNG, WEBP or GIF under 2 MB.';
    } finally {
        busy.value = false;
    }
}

function onPick(event: Event): void {
    const input = event.target as HTMLInputElement;

    // Reset before uploading so picking the same file twice still fires.
    const files = Array.from(input.files ?? []);
    input.value = '';

    files.forEach((file) => void upload(file));
}

async function remove(item: MediaItem): Promise<void> {
    busy.value = true;
    error.value = '';

    try {
        await request(mediaPath('destroy', item.id), 'DELETE');

        items.value = items.value.filter((existing) => existing.id !== item.id);
        emit('update:url', items.value[0]?.url ?? '');
    } catch {
        error.value = 'Could not delete that image. Please try again.';
    } finally {
        busy.value = false;
    }
}

onMounted(load);

// Re-fetch when the parent swaps in a different record (e.g. after a save
// that created the row, which is the first moment subjectId is known).
watch(() => props.subjectId, load);
</script>

<template>
    <div class="space-y-3">
        <div v-if="label" class="flex items-center justify-between gap-3">
            <span class="text-sm font-medium text-foreground">{{ label }}</span>

            <Button
                v-if="canUpload && items.length"
                type="button"
                variant="secondary"
                size="sm"
                :disabled="busy"
                @click="fileInput?.click()"
            >
                <Loader2 v-if="busy" class="size-4 shrink-0 animate-spin" />
                <ImagePlus v-else class="size-4 shrink-0" />
                {{ multiple ? 'Add image' : 'Replace image' }}
            </Button>
        </div>

        <input
            ref="fileInput"
            type="file"
            class="hidden"
            accept="image/jpeg,image/png,image/webp,image/gif"
            :multiple="multiple"
            @change="onPick"
        />

        <ul v-if="items.length" class="grid grid-cols-2 gap-3 sm:grid-cols-3">
            <li
                v-for="item in items"
                :key="item.id"
                class="group relative overflow-hidden rounded-lg border border-border bg-muted"
            >
                <img :src="item.thumb || item.url" :alt="item.name" class="aspect-square w-full object-cover" />

                <button
                    type="button"
                    class="absolute right-1.5 top-1.5 rounded-md bg-black/60 p-1.5 text-white opacity-0 transition focus:opacity-100 group-hover:opacity-100"
                    :title="`Remove ${item.file_name}`"
                    @click="remove(item)"
                >
                    <Trash2 class="size-4" />
                </button>

                <p class="truncate px-2 py-1.5 text-xs text-muted-foreground">{{ item.file_name }}</p>
            </li>
        </ul>

        <button
            v-if="!items.length || multiple"
            type="button"
            :disabled="!canUpload || busy"
            class="flex w-full flex-col items-center justify-center gap-1 rounded-lg border border-dashed border-border px-4 py-6 text-center transition hover:border-primary/60 hover:bg-muted/50 disabled:cursor-not-allowed disabled:opacity-60"
            @click="canUpload && fileInput?.click()"
        >
            <Loader2 v-if="busy" class="size-6 animate-spin text-muted-foreground" />
            <UploadCloud v-else class="size-6 text-muted-foreground" />
            <span class="text-sm text-muted-foreground">
                <template v-if="canUpload">
                    Click to upload — JPG, PNG, WEBP or GIF, up to 2 MB
                </template>
                <template v-else>
                    Save this record first, then you can attach images
                </template>
            </span>
        </button>

        <p v-if="error" class="text-xs text-red-600 dark:text-red-400">{{ error }}</p>
        <p v-else-if="hint" class="text-xs text-muted-foreground">{{ hint }}</p>
    </div>
</template>
