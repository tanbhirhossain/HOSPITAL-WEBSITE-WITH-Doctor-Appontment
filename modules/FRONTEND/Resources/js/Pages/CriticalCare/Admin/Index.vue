<script setup>
import DataTable from '../../../../../../CORE/Resources/js/Components/DataTable/DataTable.vue'
import Badge from '../../../../../../CORE/Resources/js/Components/ui/Badge.vue'
import Button from '../../../../../../CORE/Resources/js/Components/ui/Button.vue'
import ConfirmDialog from '../../../../../../CORE/Resources/js/Components/ui/ConfirmDialog.vue'
import Dropdown from '../../../../../../CORE/Resources/js/Components/ui/Dropdown.vue'
import DropdownItem from '../../../../../../CORE/Resources/js/Components/ui/DropdownItem.vue'
import PageHeader from '../../../../../../CORE/Resources/js/Components/ui/PageHeader.vue'
import { toast } from '../../../../../../CORE/Resources/js/Composables/useToast'
import AdminLayout from '../../../../../../CORE/Resources/js/Layouts/AdminLayout.vue'
import { Head, router } from '@inertiajs/vue3'
import { ExternalLink, FileText, MoreHorizontal, Pencil, Plus, Trash2, Users } from 'lucide-vue-next'
import { computed, ref } from 'vue'

const props = defineProps({
  rows: { type: Object, required: true },
  filters: { type: Object, default: () => ({}) },
  query: { type: Object, required: true },
  page_url: { type: String, default: '/admin/critical-care/page' },
})

const filterDefs = computed(() => [
  {
    key: 'is_active',
    label: 'Status',
    options: [
      { value: 1, label: 'Active' },
      { value: 0, label: 'Hidden' },
    ],
  },
])

const columns = [
  { key: 'title', label: 'Unit', sortable: true },
  { key: 'slug', label: 'Slug', sortable: true, width: '10rem' },
  { key: 'sort_order', label: 'Order', sortable: true, align: 'center', width: '6rem' },
  { key: 'is_active', label: 'Status', sortable: true, align: 'center', width: '7rem' },
]

const pending = ref(null)

function destroy(row) {
  router.delete(`/admin/critical-care/${row.id}`, {
    preserveScroll: true,
    onSuccess: () => toast.success({ title: 'Unit deleted' }),
    onError: () => toast.error({ title: 'Could not delete this unit.' }),
    onFinish: () => (pending.value = null),
  })
}
</script>

<template>
  <AdminLayout>
    <Head title="Critical Care" />
    <div class="space-y-6">
      <PageHeader
        title="Critical Care"
        description="The listing page and each unit (ICU, CCU, HDU…) have their own copy, images and SEO."
        :breadcrumbs="[{ title: 'Content' }, { title: 'Critical Care' }]"
      >
        <template #actions>
          <Button variant="outline" :href="page_url">
            <FileText class="size-4" />
            Listing page
          </Button>
          <Button href="/admin/critical-care/create">
            <Plus class="size-4" />
            New unit
          </Button>
        </template>
      </PageHeader>

      <DataTable
        :columns="columns"
        :rows="rows.data || []"
        :meta="rows"
        url="/admin/critical-care"
        :only="['rows']"
        :filter-defs="filterDefs"
        :initial-filters="filters"
        :initial-search="query.search"
        :initial-sort="query.sort || 'sort_order'"
        :initial-direction="query.direction"
        :initial-per-page="query.per_page"
        search-placeholder="Search units…"
      >
        <template #cell-title="{ row }">
          <div class="flex items-center gap-3">
            <img
              v-if="row.image"
              :src="row.image"
              :alt="row.title"
              class="size-10 rounded-md object-cover"
            />
            <div>
              <p class="font-medium">{{ row.title }}</p>
              <p class="line-clamp-1 text-xs text-muted-foreground">{{ row.short_description }}</p>
            </div>
          </div>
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
            <DropdownItem v-if="row.url" as="a" :href="row.url" target="_blank">
              <ExternalLink class="size-4 text-muted-foreground" />
              View page
            </DropdownItem>
            <DropdownItem as="a" :href="`/admin/critical-care/${row.id}/teams`">
              <Users class="size-4 text-muted-foreground" />
              Team
            </DropdownItem>
            <DropdownItem as="a" :href="row.edit_url">
              <Pencil class="size-4 text-muted-foreground" />
              Edit unit
            </DropdownItem>
            <DropdownItem @click="pending = row">
              <Trash2 class="size-4 text-muted-foreground" />
              Delete
            </DropdownItem>
          </Dropdown>
        </template>
      </DataTable>
    </div>

    <ConfirmDialog
      :open="Boolean(pending)"
      title="Delete this unit?"
      :description="pending ? `“${pending.title}” will be removed from the public site.` : ''"
      confirm-label="Delete"
      @cancel="pending = null"
      @confirm="destroy(pending)"
    />
  </AdminLayout>
</template>
