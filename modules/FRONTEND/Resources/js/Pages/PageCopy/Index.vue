<script setup>
import AdminLayout from '../../../../../CORE/Resources/js/Layouts/AdminLayout.vue'
import Button from '../../../../../CORE/Resources/js/Components/ui/Button.vue'
import FormField from '../../../../../CORE/Resources/js/Components/ui/FormField.vue'
import Input from '../../../../../CORE/Resources/js/Components/ui/Input.vue'
import MediaUploader from '../../../../../CORE/Resources/js/Components/ui/MediaUploader.vue'
import BnField from '../../../../../CORE/Resources/js/Components/ui/BnField.vue'
import LocaleTabs from '../../../../../CORE/Resources/js/Components/ui/LocaleTabs.vue'
import PageHeader from '../../../../../CORE/Resources/js/Components/ui/PageHeader.vue'
import Switch from '../../../../../CORE/Resources/js/Components/ui/Switch.vue'
import { useGoogleTranslate } from '../../../../../CORE/Resources/js/Composables/useGoogleTranslate'
import { toast } from '../../../../../CORE/Resources/js/Composables/useToast'
import { Head, Link, useForm } from '@inertiajs/vue3'
import { Plus, Trash2 } from 'lucide-vue-next'
import { ref } from 'vue'

const props = defineProps({
  page: { type: String, required: true },
  pageLabel: { type: String, required: true },
  pages: { type: Array, default: () => [] },
  sections: { type: Array, default: () => [] },
})

const form = useForm({
  sections: props.sections.map((section) => ({
    id: section.id ?? null,
    section_key: section.section_key,
    badge: section.badge ?? '',
    title: section.title ?? '',
    subtitle: section.subtitle ?? '',
    image: section.image ?? '',
    primary_button_text: section.primary_button_text ?? '',
    primary_button_url: section.primary_button_url ?? '',
    secondary_button_text: section.secondary_button_text ?? '',
    secondary_button_url: section.secondary_button_url ?? '',
    is_active: section.is_active !== false,
    items: (section.items || []).map((item) => ({ ...item })),
    bn: {
      badge: section.bn?.badge ?? '',
      title: section.bn?.title ?? '',
      subtitle: section.bn?.subtitle ?? '',
      primary_button_text: section.bn?.primary_button_text ?? '',
      secondary_button_text: section.bn?.secondary_button_text ?? '',
    },
    fields: section.fields || [],
    item_fields: section.item_fields || [],
    label: section.label,
  })),
})

const lang = ref('en')
const openBn = ref({})
const { busy: translating, fillFromEnglish } = useGoogleTranslate()

async function translateAll() {
  try {
    await fillFromEnglish(
      form.sections.map((section) => ({
        badge: section.badge,
        title: section.title,
        subtitle: section.subtitle,
        primary_button_text: section.primary_button_text,
        secondary_button_text: section.secondary_button_text,
      })),
      form.sections.map((section) => section.bn),
    )
    toast.success({ title: 'Bangla filled from English' })
  } catch (error) {
    toast.error({ title: error instanceof Error ? error.message : 'Translation failed.' })
  }
}

function hasField(section, name) {
  return (section.fields || []).includes(name)
}

function addItem(index) {
  const fields = form.sections[index].item_fields || []
  const item = {}
  fields.forEach((field) => {
    item[field] = ''
  })
  form.sections[index].items.push(item)
}

function removeItem(sectionIndex, itemIndex) {
  form.sections[sectionIndex].items.splice(itemIndex, 1)
}

function submit() {
  form.put(`/admin/pages/${props.page}`, {
    preserveScroll: true,
    onSuccess: () => toast.success({ title: 'Page copy saved' }),
    onError: () => toast.error({ title: 'Please review the highlighted fields.' }),
  })
}
</script>

<template>
  <AdminLayout>
    <Head :title="`${pageLabel} copy`" />

    <div class="mx-auto w-full max-w-5xl space-y-6 p-6">
      <PageHeader
        :title="`${pageLabel} copy`"
        description="Every heading, card and button on this public page. Layout stays the same."
        :breadcrumbs="[{ title: 'Content' }, { title: 'Page copy' }]"
      >
        <template #actions>
          <LocaleTabs v-model="lang" :translating="translating" @translate="translateAll" />
        </template>
      </PageHeader>

      <nav class="flex flex-wrap gap-2">
        <Link
          v-for="item in pages"
          :key="item.key"
          :href="`/admin/pages/${item.key}`"
          class="rounded-full px-4 py-2 text-sm font-medium"
          :class="item.key === page ? 'bg-red-600 text-white' : 'bg-white text-neutral-700 outline outline-1 outline-neutral-200 hover:bg-neutral-50'"
        >
          {{ item.label }}
        </Link>
      </nav>

      <form class="space-y-4" @submit.prevent="submit">
        <article
          v-for="(section, index) in form.sections"
          :key="section.section_key"
          class="rounded-xl border bg-card p-5"
        >
          <div class="mb-4 flex items-center justify-between gap-3">
            <div>
              <h2 class="text-base font-semibold">{{ section.label }}</h2>
              <p class="font-mono text-xs text-muted-foreground">{{ section.section_key }}</p>
            </div>
            <Switch v-model="section.is_active" label="Visible" />
          </div>

          <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <FormField v-if="hasField(section, 'badge')" :label="lang === 'bn' ? 'Kicker (বাংলা)' : 'Kicker / badge'">
              <Input v-if="lang === 'en'" v-model="section.badge" />
              <BnField v-else v-model="section.bn.badge" :source="section.badge" />
            </FormField>
            <FormField v-if="hasField(section, 'title')" :label="lang === 'bn' ? 'Title (বাংলা)' : 'Title'">
              <Input v-if="lang === 'en'" v-model="section.title" />
              <BnField v-else v-model="section.bn.title" :source="section.title" />
            </FormField>
            <FormField v-if="hasField(section, 'subtitle')" class="md:col-span-2" :label="lang === 'bn' ? 'Subtitle (বাংলা)' : 'Subtitle'">
              <textarea v-if="lang === 'en'" v-model="section.subtitle" rows="3" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm" />
              <BnField v-else v-model="section.bn.subtitle" :source="section.subtitle" :rows="3" />
            </FormField>
            <FormField v-if="hasField(section, 'image')" class="md:col-span-2" label="Image" hint="Save the page first if this section is new, then upload.">
              <MediaUploader
                subject-type="page-section"
                :subject-id="section.id || null"
                collection="featured"
                label="Section image"
                @update:url="section.image = $event"
              />
              <input type="hidden" v-model="section.image" />
            </FormField>
            <FormField v-if="hasField(section, 'primary_button_text')" :label="lang === 'bn' ? 'Primary button (বাংলা)' : 'Primary button'">
              <Input v-if="lang === 'en'" v-model="section.primary_button_text" />
              <BnField v-else v-model="section.bn.primary_button_text" :source="section.primary_button_text" />
            </FormField>
            <FormField v-if="hasField(section, 'primary_button_url')" label="Primary URL">
              <Input v-model="section.primary_button_url" />
            </FormField>
            <FormField v-if="hasField(section, 'secondary_button_text')" :label="lang === 'bn' ? 'Secondary button (বাংলা)' : 'Secondary button'">
              <Input v-if="lang === 'en'" v-model="section.secondary_button_text" />
              <BnField v-else v-model="section.bn.secondary_button_text" :source="section.secondary_button_text" />
            </FormField>
            <FormField v-if="hasField(section, 'secondary_button_url')" label="Secondary URL">
              <Input v-model="section.secondary_button_url" />
            </FormField>
          </div>

          <div v-if="section.item_fields?.length" class="mt-5 space-y-3">
            <div class="flex items-center justify-between">
              <p class="text-sm font-medium">Cards / items</p>
              <Button type="button" variant="outline" size="sm" @click="addItem(index)">
                <Plus class="size-4" />
                Add
              </Button>
            </div>
            <div
              v-for="(item, itemIndex) in section.items"
              :key="itemIndex"
              class="grid grid-cols-1 gap-3 rounded-lg border p-3 md:grid-cols-12"
            >
              <FormField
                v-for="field in section.item_fields"
                :key="field"
                :class="field === 'body' ? 'md:col-span-12' : 'md:col-span-4'"
                :label="field"
              >
                <textarea
                  v-if="field === 'body'"
                  v-model="item[field]"
                  rows="2"
                  class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                />
                <Input v-else v-model="item[field]" />
              </FormField>
              <div class="md:col-span-12 flex justify-end">
                <Button type="button" variant="ghost" size="sm" @click="removeItem(index, itemIndex)">
                  <Trash2 class="size-4" />
                  Remove
                </Button>
              </div>
            </div>
          </div>

          <div class="mt-4 border-t pt-4">
            <button
              type="button"
              class="text-sm font-medium text-red-700"
              @click="openBn[index] = !openBn[index]"
            >
              {{ openBn[index] ? 'Hide Bangla' : 'Bangla translation' }}
            </button>
            <div v-if="openBn[index]" class="mt-3 grid grid-cols-1 gap-3 md:grid-cols-2">
              <FormField label="বাংলা kicker">
                <Input v-model="section.bn.badge" />
              </FormField>
              <FormField label="বাংলা title">
                <Input v-model="section.bn.title" />
              </FormField>
              <FormField class="md:col-span-2" label="বাংলা subtitle">
                <textarea v-model="section.bn.subtitle" rows="2" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm" />
              </FormField>
              <FormField label="বাংলা primary button">
                <Input v-model="section.bn.primary_button_text" />
              </FormField>
              <FormField label="বাংলা secondary button">
                <Input v-model="section.bn.secondary_button_text" />
              </FormField>
            </div>
          </div>
        </article>

        <div class="flex justify-end gap-2 pb-10">
          <Button type="submit" :loading="form.processing">Save {{ pageLabel }}</Button>
        </div>
      </form>
    </div>
  </AdminLayout>
</template>
