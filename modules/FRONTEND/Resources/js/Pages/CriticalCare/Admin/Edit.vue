<script setup>
import AdminLayout from '../../../../../../CORE/Resources/js/Layouts/AdminLayout.vue'
import BnField from '../../../../../../CORE/Resources/js/Components/ui/BnField.vue'
import Button from '../../../../../../CORE/Resources/js/Components/ui/Button.vue'
import FormField from '../../../../../../CORE/Resources/js/Components/ui/FormField.vue'
import Input from '../../../../../../CORE/Resources/js/Components/ui/Input.vue'
import LocaleTabs from '../../../../../../CORE/Resources/js/Components/ui/LocaleTabs.vue'
import MediaUploader from '../../../../../../CORE/Resources/js/Components/ui/MediaUploader.vue'
import PageHeader from '../../../../../../CORE/Resources/js/Components/ui/PageHeader.vue'
import Switch from '../../../../../../CORE/Resources/js/Components/ui/Switch.vue'
import { useGoogleTranslate } from '../../../../../../CORE/Resources/js/Composables/useGoogleTranslate'
import { toast } from '../../../../../../CORE/Resources/js/Composables/useToast'
import { Head, Link, useForm } from '@inertiajs/vue3'
import { Plus, Trash2 } from 'lucide-vue-next'
import { computed, ref } from 'vue'

const props = defineProps({
  row: { type: Object, required: true },
})

const lang = ref('en')
const bn = props.row.translations?.bn || {}
const isCreate = computed(() => !props.row.id)
const { busy: translating, fillFromEnglish } = useGoogleTranslate()

function list(value) {
  return Array.isArray(value) ? value.map((item) => (typeof item === 'object' ? { ...item } : item)) : []
}

const draftToken = isCreate.value
  ? (crypto.randomUUID ? crypto.randomUUID() : String(Date.now()))
  : ''

const form = useForm({
  title: props.row.title ?? '',
  slug: props.row.slug ?? '',
  short_description: props.row.short_description ?? '',
  card_image: props.row.card_image ?? '',
  hero_title: props.row.hero_title ?? '',
  hero_description: props.row.hero_description ?? '',
  hero_image: props.row.hero_image ?? '',
  hero_badge_title: props.row.hero_badge_title ?? '',
  hero_badge_subtitle: props.row.hero_badge_subtitle ?? '',
  hero_pills: Array.isArray(props.row.hero_pills) ? props.row.hero_pills.join(', ') : '',
  overview_tagline: props.row.overview_tagline ?? '',
  overview_quote: props.row.overview_quote ?? '',
  overview_content: props.row.overview_content ?? '',
  overview_banner_image: props.row.overview_banner_image ?? '',
  overview_banner_title: props.row.overview_banner_title ?? '',
  overview_highlights: list(props.row.overview_highlights).map((item) =>
    typeof item === 'string' ? { title: item, description: '', icon: 'activity' } : item,
  ),
  feature_cards: list(props.row.feature_cards),
  process_tagline: props.row.process_tagline ?? '',
  process_title: props.row.process_title ?? '',
  process_steps: list(props.row.process_steps),
  team_section_title: props.row.team_section_title ?? '',
  team_badge_text: props.row.team_badge_text ?? '',
  team_roles: list(props.row.team_roles),
  gallery: list(props.row.gallery),
  gallery_visible: props.row.gallery_visible === true,
  assistance_title: props.row.assistance_title ?? '',
  assistance_image: props.row.assistance_image ?? '',
  assistances: list(props.row.assistances),
  faq_title: props.row.faq_title ?? '',
  faqs: list(props.row.faqs),
  cta_title: props.row.cta_title ?? '',
  cta_description: props.row.cta_description ?? '',
  sort_order: props.row.sort_order ?? 0,
  is_active: props.row.is_active !== false,
  translations: {
    bn: {
      title: bn.title ?? '',
      short_description: bn.short_description ?? '',
      hero_title: bn.hero_title ?? '',
      hero_description: bn.hero_description ?? '',
      overview_quote: bn.overview_quote ?? '',
      overview_content: bn.overview_content ?? '',
      process_title: bn.process_title ?? '',
      assistance_title: bn.assistance_title ?? '',
      faq_title: bn.faq_title ?? '',
      cta_title: bn.cta_title ?? '',
      cta_description: bn.cta_description ?? '',
    },
  },
  seo: { ...(props.row.seo || {}) },
  draft_token: draftToken,
})

function add(name, item) {
  form[name].push(item)
}
function remove(name, index) {
  form[name].splice(index, 1)
}

async function translateAll() {
  try {
    await fillFromEnglish(form, form.translations.bn)
    toast.success({ title: 'Bangla filled from English' })
  } catch (error) {
    toast.error({ title: error instanceof Error ? error.message : 'Translation failed.' })
  }
}

function submit() {
  form.hero_pills = String(form.hero_pills || '')
    .split(',')
    .map((item) => item.trim())
    .filter(Boolean)

  const options = {
    preserveScroll: true,
    onSuccess: () => toast.success({ title: isCreate.value ? 'Unit created' : 'Unit saved' }),
    onError: () => toast.error({ title: 'Please review the highlighted fields.' }),
  }

  if (isCreate.value) {
    form.post('/admin/critical-care', options)
    return
  }

  form.put(`/admin/critical-care/${props.row.id}`, options)
}
</script>

<template>
  <AdminLayout>
    <Head :title="isCreate ? 'New care unit' : `Edit ${row.title}`" />
    <div class="mx-auto w-full max-w-5xl space-y-6 p-6">
      <PageHeader
        :title="isCreate ? 'New care unit' : row.title"
        description="This unit's own page. Images upload through the media library. SEO is on this record."
        :breadcrumbs="[{ title: 'Content' }, { title: 'Critical Care', href: '/admin/critical-care' }, { title: isCreate ? 'New' : row.title }]"
      >
        <template #actions>
          <LocaleTabs v-model="lang" :translating="translating" @translate="translateAll" />
          <Link v-if="row.url" :href="row.url" class="text-sm font-medium underline">View page</Link>
          <Button :loading="form.processing" @click="submit">{{ isCreate ? 'Create unit' : 'Save unit' }}</Button>
        </template>
      </PageHeader>

      <section class="space-y-4 rounded-xl border bg-card p-5">
        <h2 class="text-base font-semibold">Listing card</h2>
        <div class="grid gap-4 md:grid-cols-2">
          <FormField :label="lang === 'bn' ? 'Title (বাংলা)' : 'Title'" required>
            <Input v-if="lang === 'en'" v-model="form.title" />
            <BnField v-else v-model="form.translations.bn.title" :source="form.title" />
          </FormField>
          <FormField label="Slug"><Input v-model="form.slug" /></FormField>
          <FormField class="md:col-span-2" :label="lang === 'bn' ? 'Short description (বাংলা)' : 'Short description'">
            <textarea v-if="lang === 'en'" v-model="form.short_description" rows="2" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm" />
            <BnField v-else v-model="form.translations.bn.short_description" :source="form.short_description" :rows="2" />
          </FormField>
        </div>
        <FormField label="Card photograph">
          <MediaUploader
            subject-type="care-unit"
            :subject-id="row.id"
            :draft-token="isCreate ? form.draft_token : null"
            collection="featured"
            label="Card photograph"
            @update:url="form.card_image = $event"
          />
          <input type="hidden" v-model="form.card_image" />
        </FormField>
      </section>

      <section class="space-y-4 rounded-xl border bg-card p-5">
        <h2 class="text-base font-semibold">Hero</h2>
        <FormField :label="lang === 'bn' ? 'Hero title (বাংলা)' : 'Hero title'">
          <Input v-if="lang === 'en'" v-model="form.hero_title" />
          <BnField v-else v-model="form.translations.bn.hero_title" :source="form.hero_title" />
        </FormField>
        <FormField :label="lang === 'bn' ? 'Hero description (বাংলা)' : 'Hero description'">
          <textarea v-if="lang === 'en'" v-model="form.hero_description" rows="3" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm" />
          <BnField v-else v-model="form.translations.bn.hero_description" :source="form.hero_description" :rows="3" />
        </FormField>
        <div class="grid gap-4 md:grid-cols-2">
          <FormField label="Badge kicker"><Input v-model="form.hero_badge_title" /></FormField>
          <FormField label="Badge title"><Input v-model="form.hero_badge_subtitle" /></FormField>
        </div>
        <FormField label="Pills (comma separated)"><Input v-model="form.hero_pills" /></FormField>
        <FormField label="Hero photograph">
          <MediaUploader
            subject-type="care-unit"
            :subject-id="row.id"
            :draft-token="isCreate ? form.draft_token : null"
            collection="hero"
            label="Hero photograph"
            @update:url="form.hero_image = $event"
          />
          <input type="hidden" v-model="form.hero_image" />
        </FormField>
      </section>

      <section class="space-y-3 rounded-xl border bg-card p-5">
        <h2 class="text-base font-semibold">Overview</h2>
        <Input v-model="form.overview_tagline" placeholder="Tagline" />
        <Input v-if="lang === 'en'" v-model="form.overview_quote" placeholder="Quote / headline" />
        <BnField v-else v-model="form.translations.bn.overview_quote" :source="form.overview_quote" />
        <textarea v-if="lang === 'en'" v-model="form.overview_content" rows="5" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm" placeholder="Paragraphs, blank line between them" />
        <BnField v-else v-model="form.translations.bn.overview_content" :source="form.overview_content" :rows="5" />
        <Input v-model="form.overview_banner_title" placeholder="Banner caption" />
        <MediaUploader
          subject-type="care-unit"
          :subject-id="row.id"
          :draft-token="isCreate ? form.draft_token : null"
          collection="banner"
          label="Overview banner"
        />
        <div class="flex items-center justify-between pt-2">
          <p class="text-sm font-medium">Highlights</p>
          <Button type="button" variant="outline" size="sm" @click="add('overview_highlights', { title: '', description: '', icon: 'activity' })"><Plus class="size-4" /> Add</Button>
        </div>
        <div v-for="(item, index) in form.overview_highlights" :key="index" class="grid gap-2 md:grid-cols-12">
          <Input v-model="item.title" class="md:col-span-4" placeholder="Title" />
          <Input v-model="item.description" class="md:col-span-7" placeholder="Description" />
          <Button type="button" variant="ghost" size="icon-sm" @click="remove('overview_highlights', index)"><Trash2 class="size-4" /></Button>
        </div>
      </section>

      <section class="space-y-3 rounded-xl border bg-card p-5">
        <div class="flex items-center justify-between">
          <h2 class="text-base font-semibold">Feature strip</h2>
          <Button type="button" variant="outline" size="sm" @click="add('feature_cards', { number: '', title: '', icon: 'activity' })"><Plus class="size-4" /> Add</Button>
        </div>
        <div v-for="(item, index) in form.feature_cards" :key="index" class="grid gap-2 md:grid-cols-12">
          <Input v-model="item.number" class="md:col-span-2" placeholder="01" />
          <Input v-model="item.title" class="md:col-span-8" placeholder="Title" />
          <Input v-model="item.icon" class="md:col-span-1" placeholder="icon" />
          <Button type="button" variant="ghost" size="icon-sm" @click="remove('feature_cards', index)"><Trash2 class="size-4" /></Button>
        </div>
      </section>

      <section class="space-y-3 rounded-xl border bg-card p-5">
        <div class="flex items-center justify-between">
          <h2 class="text-base font-semibold">Process</h2>
          <Button type="button" variant="outline" size="sm" @click="add('process_steps', { step: '', title: '', description: '', icon: 'activity' })"><Plus class="size-4" /> Add</Button>
        </div>
        <Input v-if="lang === 'en'" v-model="form.process_title" placeholder="Section title" />
        <BnField v-else v-model="form.translations.bn.process_title" :source="form.process_title" />
        <div v-for="(item, index) in form.process_steps" :key="index" class="grid gap-2 md:grid-cols-12">
          <Input v-model="item.step" class="md:col-span-2" placeholder="01" />
          <Input v-model="item.title" class="md:col-span-4" placeholder="Title" />
          <Input v-model="item.description" class="md:col-span-5" placeholder="Description" />
          <Button type="button" variant="ghost" size="icon-sm" @click="remove('process_steps', index)"><Trash2 class="size-4" /></Button>
        </div>
      </section>

      <section class="space-y-3 rounded-xl border bg-card p-5">
        <div class="flex items-center justify-between">
          <h2 class="text-base font-semibold">Team</h2>
          <div class="flex gap-2">
            <Button v-if="row.id" variant="outline" size="sm" :href="`/admin/critical-care/${row.id}/teams`">Manage team</Button>
            <Button type="button" variant="outline" size="sm" @click="add('team_roles', { role: '', description: '' })"><Plus class="size-4" /> Add role</Button>
          </div>
        </div>
        <p class="text-sm text-muted-foreground">Hub chips stay here. Named teams and member photographs are on Manage team.</p>
        <Input v-model="form.team_section_title" placeholder="Section title" />
        <Input v-model="form.team_badge_text" placeholder="Kicker" />
        <div v-for="(item, index) in form.team_roles" :key="index" class="grid gap-2 md:grid-cols-12">
          <Input v-model="item.role" class="md:col-span-4" placeholder="Role" />
          <Input v-model="item.description" class="md:col-span-7" placeholder="Description" />
          <Button type="button" variant="ghost" size="icon-sm" @click="remove('team_roles', index)"><Trash2 class="size-4" /></Button>
        </div>
      </section>

      <section class="space-y-3 rounded-xl border bg-card p-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <h2 class="text-base font-semibold">Gallery</h2>
          <Switch v-model="form.gallery_visible" label="Show on public unit page" />
        </div>
        <p class="text-sm text-muted-foreground">Photographs stay in the CMS. The public “Inside the Unit” block is hidden until this is turned on.</p>
        <MediaUploader
          subject-type="care-unit"
          :subject-id="row.id"
          :draft-token="isCreate ? form.draft_token : null"
          collection="gallery"
          multiple
          label="Gallery"
        />
      </section>

      <section class="space-y-3 rounded-xl border bg-card p-5">
        <div class="flex items-center justify-between">
          <h2 class="text-base font-semibold">Family / assistance</h2>
          <Button type="button" variant="outline" size="sm" @click="add('assistances', { title: '', description: '' })"><Plus class="size-4" /> Add</Button>
        </div>
        <Input v-if="lang === 'en'" v-model="form.assistance_title" placeholder="Title" />
        <BnField v-else v-model="form.translations.bn.assistance_title" :source="form.assistance_title" />
        <MediaUploader
          subject-type="care-unit"
          :subject-id="row.id"
          :draft-token="isCreate ? form.draft_token : null"
          collection="assistance"
          label="Assistance photograph"
        />
        <div v-for="(item, index) in form.assistances" :key="index" class="grid gap-2 md:grid-cols-2">
          <Input v-model="item.title" placeholder="Question" />
          <Input v-model="item.description" placeholder="Answer" />
        </div>
      </section>

      <section class="space-y-3 rounded-xl border bg-card p-5">
        <div class="flex items-center justify-between">
          <h2 class="text-base font-semibold">FAQs</h2>
          <Button type="button" variant="outline" size="sm" @click="add('faqs', { question: '', answer: '' })"><Plus class="size-4" /> Add</Button>
        </div>
        <Input v-if="lang === 'en'" v-model="form.faq_title" placeholder="FAQ heading" />
        <BnField v-else v-model="form.translations.bn.faq_title" :source="form.faq_title" />
        <div v-for="(item, index) in form.faqs" :key="index" class="grid gap-2 md:grid-cols-2">
          <Input v-model="item.question" placeholder="Question" />
          <textarea v-model="item.answer" rows="2" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm" placeholder="Answer" />
        </div>
      </section>

      <section class="space-y-3 rounded-xl border bg-card p-5">
        <h2 class="text-base font-semibold">Closing CTA + SEO</h2>
        <Input v-if="lang === 'en'" v-model="form.cta_title" placeholder="CTA title" />
        <BnField v-else v-model="form.translations.bn.cta_title" :source="form.cta_title" />
        <Input v-if="lang === 'en'" v-model="form.cta_description" placeholder="CTA description" />
        <BnField v-else v-model="form.translations.bn.cta_description" :source="form.cta_description" />
        <div class="grid gap-4 md:grid-cols-2">
          <FormField label="Meta title"><Input v-model="form.seo.meta_title" /></FormField>
          <FormField label="Canonical URL"><Input v-model="form.seo.canonical_url" /></FormField>
          <FormField class="md:col-span-2" label="Meta description">
            <textarea v-model="form.seo.meta_description" rows="2" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm" />
          </FormField>
        </div>
        <Switch v-model="form.is_active" label="Visible on the public site" />
      </section>

      <div class="flex justify-end"><Button :loading="form.processing" @click="submit">{{ isCreate ? 'Create unit' : 'Save unit' }}</Button></div>
    </div>
  </AdminLayout>
</template>
