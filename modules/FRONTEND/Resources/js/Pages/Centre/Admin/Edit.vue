<script setup>
import AdminLayout from '../../../../../../CORE/Resources/js/Layouts/AdminLayout.vue'
import Button from '../../../../../../CORE/Resources/js/Components/ui/Button.vue'
import FormField from '../../../../../../CORE/Resources/js/Components/ui/FormField.vue'
import Input from '../../../../../../CORE/Resources/js/Components/ui/Input.vue'
import BnField from '../../../../../../CORE/Resources/js/Components/ui/BnField.vue'
import LocaleTabs from '../../../../../../CORE/Resources/js/Components/ui/LocaleTabs.vue'
import PageHeader from '../../../../../../CORE/Resources/js/Components/ui/PageHeader.vue'
import { useGoogleTranslate } from '../../../../../../CORE/Resources/js/Composables/useGoogleTranslate'
import { toast } from '../../../../../../CORE/Resources/js/Composables/useToast'
import { Head, Link, useForm } from '@inertiajs/vue3'
import { Plus, Trash2 } from 'lucide-vue-next'
import { ref } from 'vue'

const props = defineProps({
  centre: { type: Object, required: true },
  contents: { type: Array, default: () => [] },
})

const lang = ref('en')

function bnBag(source) {
  return source?.bn && typeof source.bn === 'object' ? source.bn : {}
}

const form = useForm({
  title: props.centre.title ?? '',
  slug: props.centre.slug ?? '',
  description: props.centre.description ?? '',
  body: props.centre.body ?? '',
  image: props.centre.image ?? '',
  link_url: props.centre.link_url ?? '',
  link_label: props.centre.link_label ?? '',
  sort_order: props.centre.sort_order ?? 0,
  is_active: props.centre.is_active !== false,
  payload: {
    hero: { badge: props.centre.payload?.hero?.badge ?? 'Center of Excellence' },
    identity: {
      badge: props.centre.payload?.identity?.badge ?? '',
      title: props.centre.payload?.identity?.title ?? '',
      subtitle: props.centre.payload?.identity?.subtitle ?? '',
    },
    needs: {
      badge: props.centre.payload?.needs?.badge ?? '',
      title: props.centre.payload?.needs?.title ?? '',
      subtitle: props.centre.payload?.needs?.subtitle ?? '',
    },
    about: {
      badge: props.centre.payload?.about?.badge ?? '',
      title: props.centre.payload?.about?.title ?? '',
    },
    specialists: {
      badge: props.centre.payload?.specialists?.badge ?? '',
      title: props.centre.payload?.specialists?.title ?? '',
      subtitle: props.centre.payload?.specialists?.subtitle ?? '',
    },
    faq: {
      badge: props.centre.payload?.faq?.badge ?? '',
      title: props.centre.payload?.faq?.title ?? '',
    },
    cta: {
      badge: props.centre.payload?.cta?.badge ?? '',
      title: props.centre.payload?.cta?.title ?? '',
      subtitle: props.centre.payload?.cta?.subtitle ?? '',
      primary_button_text: props.centre.payload?.cta?.primary_button_text ?? '',
      primary_button_url: props.centre.payload?.cta?.primary_button_url ?? '',
      secondary_button_text: props.centre.payload?.cta?.secondary_button_text ?? '',
      secondary_button_url: props.centre.payload?.cta?.secondary_button_url ?? '',
    },
  },
  translations: {
    bn: {
      title: bnBag(props.centre.translations).title ?? '',
      description: bnBag(props.centre.translations).description ?? '',
      body: bnBag(props.centre.translations).body ?? '',
      link_label: bnBag(props.centre.translations).link_label ?? '',
      hero: bnBag(props.centre.translations).hero ?? { badge: '' },
      identity: bnBag(props.centre.translations).identity ?? { badge: '', title: '', subtitle: '' },
      needs: bnBag(props.centre.translations).needs ?? { badge: '', title: '', subtitle: '' },
      about: bnBag(props.centre.translations).about ?? { badge: '', title: '' },
      specialists: bnBag(props.centre.translations).specialists ?? { badge: '', title: '', subtitle: '' },
      faq: bnBag(props.centre.translations).faq ?? { badge: '', title: '' },
      cta: bnBag(props.centre.translations).cta ?? { badge: '', title: '', subtitle: '', primary_button_text: '', secondary_button_text: '' },
    },
  },
  contents: props.contents.map((row) => ({
    id: row.id,
    type: row.type,
    title: row.title ?? '',
    body: row.body ?? '',
    icon: row.icon ?? '',
    sort_order: row.sort_order ?? 0,
    is_active: row.is_active !== false,
    translations: { bn: { title: bnBag(row.translations).title ?? '', body: bnBag(row.translations).body ?? '' } },
  })),
})

function addBlock(type) {
  form.contents.push({
    id: null,
    type,
    title: '',
    body: '',
    icon: '',
    sort_order: form.contents.length + 1,
    is_active: true,
    translations: { bn: { title: '', body: '' } },
  })
}

function removeBlock(index) {
  form.contents.splice(index, 1)
}

function ofType(type) {
  return form.contents
    .map((row, index) => ({ row, index }))
    .filter((item) => item.row.type === type)
}

const { busy: translating, fillFromEnglish } = useGoogleTranslate()

async function translateAll() {
  try {
    await fillFromEnglish(
      {
        title: form.title,
        description: form.description,
        body: form.body,
        link_label: form.link_label,
        ...form.payload,
      },
      form.translations.bn,
    )
    await fillFromEnglish(
      form.contents.map((row) => ({ title: row.title, body: row.body })),
      form.contents.map((row) => row.translations.bn),
    )
    toast.success({ title: 'Bangla filled from English' })
  } catch (error) {
    toast.error({ title: error instanceof Error ? error.message : 'Translation failed.' })
  }
}

function submit() {
  form.put(`/admin/centres/${props.centre.id}`, {
    preserveScroll: true,
    onSuccess: () => toast.success({ title: 'Centre page saved' }),
    onError: () => toast.error({ title: 'Please review the highlighted fields.' }),
  })
}
</script>

<template>
  <AdminLayout>
    <Head :title="`Edit ${centre.title}`" />
    <div class="mx-auto w-full max-w-5xl space-y-6 p-6">
      <PageHeader
        :title="centre.title"
        description="This centre's own page — headings, cards and Bangla. Other centres are not changed."
        :breadcrumbs="[{ title: 'Content' }, { title: 'Centres', href: '/admin/centres' }, { title: centre.title }]"
      >
        <template #actions>
          <LocaleTabs v-model="lang" :translating="translating" @translate="translateAll" />
          <Link v-if="centre.url" :href="centre.url" class="text-sm font-medium underline">View page</Link>
          <Button :loading="form.processing" @click="submit">Save page</Button>
        </template>
      </PageHeader>

      <section class="space-y-4 rounded-xl border bg-card p-5">
        <h2 class="text-base font-semibold">Details</h2>
        <div class="grid gap-4 md:grid-cols-2">
          <FormField :label="lang === 'bn' ? 'Title (বাংলা)' : 'Title'" required>
            <Input v-if="lang === 'en'" v-model="form.title" />
            <BnField v-else v-model="form.translations.bn.title" :source="form.title" />
          </FormField>
          <FormField label="Slug">
            <Input v-model="form.slug" />
          </FormField>
          <FormField :label="lang === 'bn' ? 'Lead (বাংলা)' : 'Lead'" class="md:col-span-2">
            <textarea
              v-if="lang === 'en'"
              v-model="form.description"
              rows="2"
              class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
            />
            <BnField v-else v-model="form.translations.bn.description" :source="form.description" :rows="2" />
          </FormField>
          <FormField :label="lang === 'bn' ? 'About (বাংলা)' : 'About'" class="md:col-span-2">
            <textarea
              v-if="lang === 'en'"
              v-model="form.body"
              rows="5"
              class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
            />
            <BnField v-else v-model="form.translations.bn.body" :source="form.body" :rows="5" />
          </FormField>
        </div>
      </section>

      <section class="space-y-4 rounded-xl border bg-card p-5">
        <h2 class="text-base font-semibold">Page headings</h2>
        <div class="grid gap-4 md:grid-cols-2">
          <FormField v-for="key in ['identity', 'needs', 'about', 'specialists', 'faq', 'cta']" :key="key" :label="key">
            <Input
              v-if="lang === 'en'"
              v-model="form.payload[key].title"
              :placeholder="`${key} title`"
            />
            <BnField
              v-else
              v-model="form.translations.bn[key].title"
              :source="form.payload[key].title"
              :placeholder="`${key} বাংলা`"
            />
          </FormField>
        </div>
      </section>

      <section v-for="group in [{ type: 'identity', label: 'Identity cards' }, { type: 'need', label: 'Need tiles' }, { type: 'service', label: 'Services' }, { type: 'faq', label: 'FAQs' }]" :key="group.type" class="space-y-3 rounded-xl border bg-card p-5">
        <div class="flex items-center justify-between">
          <h2 class="text-base font-semibold">{{ group.label }}</h2>
          <Button type="button" variant="outline" size="sm" @click="addBlock(group.type)">
            <Plus class="size-4" /> Add
          </Button>
        </div>
        <div v-for="item in ofType(group.type)" :key="item.index" class="grid gap-3 rounded-lg border p-3 md:grid-cols-12">
          <Input
            v-if="lang === 'en'"
            v-model="item.row.title"
            class="md:col-span-4"
            placeholder="Title"
          />
          <BnField
            v-else
            v-model="item.row.translations.bn.title"
            :source="item.row.title"
            class="md:col-span-4"
            placeholder="শিরোনাম"
          />
          <textarea
            v-if="lang === 'en'"
            v-model="item.row.body"
            rows="2"
            class="md:col-span-7 w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
            placeholder="Body"
          />
          <BnField
            v-else
            v-model="item.row.translations.bn.body"
            :source="item.row.body"
            class="md:col-span-7"
            :rows="2"
            placeholder="বিবরণ"
          />
          <Button type="button" variant="ghost" size="icon-sm" class="md:col-span-1" @click="removeBlock(item.index)">
            <Trash2 class="size-4" />
          </Button>
        </div>
      </section>

      <div class="flex justify-end">
        <Button :loading="form.processing" @click="submit">Save page</Button>
      </div>
    </div>
  </AdminLayout>
</template>
