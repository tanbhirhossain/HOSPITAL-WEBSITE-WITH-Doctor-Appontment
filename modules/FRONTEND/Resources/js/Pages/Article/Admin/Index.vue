<script setup lang="ts">
import DataTable from '../../../../../../CORE/Resources/js/Components/DataTable/DataTable.vue';
import Badge from '../../../../../../CORE/Resources/js/Components/ui/Badge.vue';
import Button from '../../../../../../CORE/Resources/js/Components/ui/Button.vue';
import ConfirmDialog from '../../../../../../CORE/Resources/js/Components/ui/ConfirmDialog.vue';
import Dropdown from '../../../../../../CORE/Resources/js/Components/ui/Dropdown.vue';
import DropdownItem from '../../../../../../CORE/Resources/js/Components/ui/DropdownItem.vue';
import PageHeader from '../../../../../../CORE/Resources/js/Components/ui/PageHeader.vue';
import { toast } from '../../../../../../CORE/Resources/js/Composables/useToast';
import AdminLayout from '../../../../../../CORE/Resources/js/Layouts/AdminLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { CalendarDays, ExternalLink, MoreHorizontal, Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import type { DataTableColumn, DataTableFilter, Paginated } from '../../../../../../CORE/Resources/js/Types';

type Kind = 'news' | 'blog';

interface ArticleRow {
    id: number;
    kind: Kind;
    title: string;
    slug: string | null;
    excerpt: string | null;
    image: string | null;
    image_url: string | null;
    author: string | null;
    published_at: string | null;
    published_at_human: string | null;
    sort_order: number;
    is_active: boolean;
    status?: 'active' | 'draft';
    url: string | null;
}

const props = defineProps<{
    articles: Paginated<ArticleRow>;
    filters: Record<string, unknown>;
    query: { search: string; sort: string; direction: 'asc' | 'desc'; per_page: number };
    kind_counts: Record<string, number>;
    kinds: Array<{ value: string; label: string }>;
}>();

const filterDefs = computed<DataTableFilter[]>(() => [
    {
        key: 'kind',
        label: 'Type',
        options: props.kinds.map((k) => ({ value: k.value, label: k.label })),
    },
    {
        key: 'is_active',
        label: 'Status',
        options: [
            { value: 1, label: 'Active' },
            { value: 0, label: 'Draft' },
        ],
    },
]);

const columns: DataTableColumn[] = [
    { key: 'title', label: 'Title', sortable: true },
    { key: 'kind', label: 'Type', sortable: true, width: '7rem' },
    { key: 'author', label: 'Author', sortable: false, width: '11rem', hideBelow: 'lg' },
    { key: 'published_at', label: 'Published', sortable: true, width: '10rem', hideBelow: 'md' },
    { key: 'is_active', label: 'Status', sortable: true, align: 'center', width: '7rem' },
];

const form = useForm({});
const confirmOpen = ref(false);
const deleting = ref(false);
const pendingDelete = ref<ArticleRow | null>(null);

function askDelete(row: ArticleRow): void {
    pendingDelete.value = row;
    confirmOpen.value = true;
}

function confirmDelete(): void {
    const row = pendingDelete.value;
    if (!row) return;
    deleting.value = true;
    form.delete(`/admin/articles/${row.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            confirmOpen.value = false;
            pendingDelete.value = null;
            toast.success({ title: 'Article deleted' });
        },
        onFinish: () => {
            deleting.value = false;
        },
    });
}

const newsCount = computed(() => props.kind_counts?.news ?? 0);
const blogCount = computed(() => props.kind_counts?.blog ?? 0);
</script>

<template>
    <AdminLayout>
        <Head title="Blog & News" />

        <PageHeader
            title="Blog & News"
            description="Write the articles that appear under News and Blog on the public site."
            :breadcrumbs="[{ title: 'Content' }, { title: 'Blog & News' }]"
        >
            <template #actions>
                <Button href="/admin/articles/create">
                    <Plus class="size-4" />
                    New article
                </Button>
            </template>
        </PageHeader>

        <div class="mt-6 flex flex-wrap gap-2">
            <Badge tone="neutral">{{ newsCount }} news</Badge>
            <Badge tone="neutral">{{ blogCount }} blog</Badge>
        </div>

        <div class="mt-4">
            <DataTable
                :columns="columns"
                :rows="articles.data"
                :meta="articles"
                url="/admin/articles"
                :only="['articles']"
                :filter-defs="filterDefs"
                :initial-filters="filters"
                :initial-search="query.search"
                :initial-sort="query.sort || 'published_at'"
                :initial-direction="query.direction || 'desc'"
                :initial-per-page="query.per_page"
                search-placeholder="Search articles…"
                empty-title="No articles yet"
                empty-description="Write your first news item or blog post."
            >
                <template #cell-title="{ row }">
                    <div class="flex min-w-0 max-w-[22rem] items-center gap-2.5">
                        <span v-if="row.image_url || row.image" class="size-8 shrink-0 overflow-hidden rounded-lg bg-muted">
                            <img :src="row.image_url || row.image" :alt="row.title" class="size-full object-cover" />
                        </span>
                        <span v-else class="grid size-8 shrink-0 place-items-center rounded-lg bg-rose-50">
                            <CalendarDays class="size-4 text-rose-600" />
                        </span>
                        <span class="min-w-0">
                            <span class="block truncate font-medium text-foreground">{{ row.title }}</span>
                            <span class="block truncate text-xs text-muted-foreground">{{ row.excerpt || row.slug || '—' }}</span>
                        </span>
                    </div>
                </template>
                <template #cell-kind="{ row }">
                    <Badge :tone="row.kind === 'news' ? 'info' : 'neutral'">
                        {{ row.kind === 'news' ? 'News' : 'Blog' }}
                    </Badge>
                </template>
                <template #cell-author="{ row }">
                    <span class="truncate text-sm text-muted-foreground">{{ row.author || '—' }}</span>
                </template>
                <template #cell-published_at="{ row }">
                    <span class="text-sm text-muted-foreground">{{ row.published_at_human || '—' }}</span>
                </template>
                <template #cell-is_active="{ row }">
                    <Badge :tone="row.is_active ? 'success' : 'neutral'" dot>
                        {{ row.is_active ? 'Active' : 'Draft' }}
                    </Badge>
                </template>
                <template #row-actions="{ row }">
                    <Dropdown align="right">
                        <template #trigger="{ toggle }">
                            <Button variant="ghost" size="icon-sm" aria-label="Row actions" @click="toggle">
                                <MoreHorizontal class="size-4" />
                            </Button>
                        </template>
                        <DropdownItem @click="router.visit(`/admin/articles/${row.id}/edit`)">
                            <Pencil class="size-4 text-muted-foreground" />
                            Edit
                        </DropdownItem>
                        <DropdownItem v-if="row.url" :href="row.url">
                            <ExternalLink class="size-4 text-muted-foreground" />
                            View
                        </DropdownItem>
                        <DropdownItem tone="danger" @click="askDelete(row)">
                            <Trash2 class="size-4" />
                            Delete
                        </DropdownItem>
                    </Dropdown>
                </template>
            </DataTable>
        </div>

        <ConfirmDialog
            :open="confirmOpen"
            title="Delete this article?"
            message="The article and its page will be removed. This cannot be undone."
            :processing="deleting"
            @close="confirmOpen = false"
            @confirm="confirmDelete"
        />
    </AdminLayout>
</template>
