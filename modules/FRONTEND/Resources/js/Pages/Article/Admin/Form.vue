<script setup lang="ts">
import AdminLayout from '../../../../../../CORE/Resources/js/Layouts/AdminLayout.vue';
import BnField from '../../../../../../CORE/Resources/js/Components/ui/BnField.vue';
import Button from '../../../../../../CORE/Resources/js/Components/ui/Button.vue';
import FormField from '../../../../../../CORE/Resources/js/Components/ui/FormField.vue';
import Input from '../../../../../../CORE/Resources/js/Components/ui/Input.vue';
import Select from '../../../../../../CORE/Resources/js/Components/ui/Select.vue';
import LocaleTabs from '../../../../../../CORE/Resources/js/Components/ui/LocaleTabs.vue';
import MediaUploader from '../../../../../../CORE/Resources/js/Components/ui/MediaUploader.vue';
import PageHeader from '../../../../../../CORE/Resources/js/Components/ui/PageHeader.vue';
import RichTextEditor from '../../../../../../CORE/Resources/js/Components/ui/RichTextEditor.vue';
import { useGoogleTranslate } from '../../../../../../CORE/Resources/js/Composables/useGoogleTranslate';
import { toast } from '../../../../../../CORE/Resources/js/Composables/useToast';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Languages, Loader2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';

type Kind = 'news' | 'blog';
type Status = 'active' | 'draft';

interface ArticlePayload {
    id: number;
    kind: Kind;
    title: string;
    slug: string | null;
    excerpt: string | null;
    body: string | null;
    image: string | null;
    author: string | null;
    published_at: string | null;
    sort_order: number;
    is_active: boolean;
    status: Status;
    translations?: { bn?: { title?: string; excerpt?: string; body?: string } };
    url?: string | null;
}

const props = defineProps<{
    article: ArticlePayload | null;
}>();

const isEditing = computed(() => props.article !== null);
const lang = ref('en');
const { busy: translating, fillFromEnglish, translate } = useGoogleTranslate();

const draftToken = isEditing.value
    ? ''
    : crypto.randomUUID
      ? crypto.randomUUID()
      : String(Date.now());

const form = useForm({
    kind: (props.article?.kind ?? 'news') as Kind,
    title: props.article?.title ?? '',
    slug: props.article?.slug ?? '',
    excerpt: props.article?.excerpt ?? '',
    body: props.article?.body ?? '',
    image: props.article?.image ?? '',
    author: props.article?.author ?? '',
    published_at: props.article?.published_at ?? new Date().toISOString().slice(0, 10),
    sort_order: props.article?.sort_order ?? 0,
    status: (props.article?.status ?? (props.article?.is_active === false ? 'draft' : 'active')) as Status,
    translations: {
        bn: {
            title: props.article?.translations?.bn?.title ?? '',
            excerpt: props.article?.translations?.bn?.excerpt ?? '',
            body: props.article?.translations?.bn?.body ?? '',
        },
    },
    draft_token: draftToken,
});

async function translateAll() {
    try {
        await fillFromEnglish(
            { title: form.title, excerpt: form.excerpt, body: form.body },
            form.translations.bn,
        );
        toast.success({ title: 'Bangla filled from English' });
    } catch (error) {
        toast.error({ title: error instanceof Error ? error.message : 'Translation failed.' });
    }
}

async function translateBody() {
    const source = String(form.body || '').trim();
    if (!source) {
        toast.error({ title: 'Write the English text first, then translate.' });
        return;
    }
    try {
        form.translations.bn.body = await translate(source);
    } catch (error) {
        toast.error({ title: error instanceof Error ? error.message : 'Translation failed.' });
    }
}

function submit() {
    const options = {
        preserveScroll: true,
        onError: () => toast.error({ title: 'Please review the highlighted fields.' }),
    };

    if (props.article) {
        form.put(`/admin/articles/${props.article.id}`, options);
        return;
    }

    form.post('/admin/articles', options);
}
</script>

<template>
    <AdminLayout>
        <Head :title="isEditing ? 'Edit article' : 'New article'" />

        <PageHeader
            :title="isEditing ? 'Edit article' : 'New article'"
            description="News and blog posts for the public site. Drafts stay in the admin until you set them Active."
            :breadcrumbs="[{ title: 'Content' }, { title: 'Blog & News', href: '/admin/articles' }, { title: isEditing ? 'Edit' : 'New' }]"
        >
            <template #actions>
                <LocaleTabs v-model="lang" :translating="translating" @translate="translateAll" />
                <Link href="/admin/articles" class="text-sm font-medium underline">Back to list</Link>
                <Button :loading="form.processing" @click="submit">
                    {{ isEditing ? 'Save changes' : 'Create article' }}
                </Button>
            </template>
        </PageHeader>

        <form class="mx-auto max-w-3xl space-y-5 rounded-xl border bg-card p-6" @submit.prevent="submit">
            <div class="grid gap-4 sm:grid-cols-2">
                <FormField label="Type" required :error="form.errors.kind">
                    <Select
                        v-model="form.kind"
                        :options="[
                            { value: 'news', label: 'News' },
                            { value: 'blog', label: 'Blog' },
                        ]"
                    />
                </FormField>
                <FormField label="Status" required :error="form.errors.status">
                    <Select
                        v-model="form.status"
                        :options="[
                            { value: 'active', label: 'Active' },
                            { value: 'draft', label: 'Draft' },
                        ]"
                    />
                </FormField>
            </div>

            <FormField :label="lang === 'bn' ? 'Title (বাংলা)' : 'Title'" required :error="form.errors.title">
                <Input v-if="lang === 'en'" v-model="form.title" />
                <BnField v-else v-model="form.translations.bn.title" :source="form.title" />
            </FormField>

            <FormField label="Slug" hint="Leave blank to generate it from the title." :error="form.errors.slug">
                <Input v-model="form.slug" />
            </FormField>

            <FormField :label="lang === 'bn' ? 'Excerpt (বাংলা)' : 'Excerpt'" :error="form.errors.excerpt">
                <textarea
                    v-if="lang === 'en'"
                    v-model="form.excerpt"
                    rows="2"
                    class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                />
                <BnField v-else v-model="form.translations.bn.excerpt" :source="form.excerpt" :rows="2" />
            </FormField>

            <FormField :label="lang === 'bn' ? 'Body (বাংলা)' : 'Body'" :error="form.errors.body">
                <RichTextEditor v-if="lang === 'en'" v-model="form.body" placeholder="Write the article…" />
                <div v-else class="space-y-2">
                    <button
                        type="button"
                        class="inline-flex h-8 items-center gap-1.5 rounded-md border border-neutral-200 bg-white px-2.5 text-xs font-medium text-neutral-700 hover:bg-neutral-50 disabled:opacity-50"
                        :disabled="translating"
                        @click="translateBody"
                    >
                        <Loader2 v-if="translating" class="size-3.5 animate-spin" />
                        <Languages v-else class="size-3.5" />
                        Translate from English
                    </button>
                    <RichTextEditor v-model="form.translations.bn.body" placeholder="বাংলায় লিখুন…" />
                </div>
            </FormField>

            <FormField label="Image" hint="Upload a photograph. A preview appears after the file is chosen." :error="form.errors.image">
                <MediaUploader
                    subject-type="article"
                    :subject-id="article?.id ?? null"
                    :draft-token="draftToken || null"
                    collection="featured"
                    label="Article image"
                    @update:url="form.image = $event"
                />
                <input type="hidden" v-model="form.image" />
            </FormField>

            <div class="grid gap-4 sm:grid-cols-2">
                <FormField label="Author" :error="form.errors.author">
                    <Input v-model="form.author" placeholder="AMZ Hospital" />
                </FormField>
                <FormField label="Published date" :error="form.errors.published_at">
                    <Input v-model="form.published_at" type="date" />
                </FormField>
            </div>

            <FormField label="Sort order">
                <Input v-model="form.sort_order" type="number" min="0" />
            </FormField>

            <div class="flex justify-end gap-2">
                <Button variant="outline" href="/admin/articles">Cancel</Button>
                <Button :loading="form.processing" @click="submit">
                    {{ isEditing ? 'Save changes' : 'Create article' }}
                </Button>
            </div>
        </form>
    </AdminLayout>
</template>
