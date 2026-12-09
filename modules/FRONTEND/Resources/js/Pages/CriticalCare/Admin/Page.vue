<script setup>
import AdminLayout from '../../../../../../CORE/Resources/js/Layouts/AdminLayout.vue'
import BnField from '../../../../../../CORE/Resources/js/Components/ui/BnField.vue'
import Button from '../../../../../../CORE/Resources/js/Components/ui/Button.vue'
import FormField from '../../../../../../CORE/Resources/js/Components/ui/FormField.vue'
import Input from '../../../../../../CORE/Resources/js/Components/ui/Input.vue'
import LocaleTabs from '../../../../../../CORE/Resources/js/Components/ui/LocaleTabs.vue'
import MediaUploader from '../../../../../../CORE/Resources/js/Components/ui/MediaUploader.vue'
import PageHeader from '../../../../../../CORE/Resources/js/Components/ui/PageHeader.vue'
import { useGoogleTranslate } from '../../../../../../CORE/Resources/js/Composables/useGoogleTranslate'
import { toast } from '../../../../../../CORE/Resources/js/Composables/useToast'
import { Head, Link, useForm } from '@inertiajs/vue3'
import { Plus, Trash2 } from 'lucide-vue-next'
import { ref } from 'vue'

const props = defineProps({
  page: { type: Object, required: true },
})

const lang = ref('en')
const bn = props.page.translations?.bn || {}
const { busy: translating, fillFromEnglish } = useGoogleTranslate()

function list(value) {
  return Array.isArray(value) ? value.map((item) => (typeof item === 'object' ? { ...item } : item)) : []
}

const form = useForm({
  hero_tagline: props.page.hero_tagline ?? '',
  hero_title: props.page.hero_title ?? '',
  hero_description: props.page.hero_description ?? '',
  hero_image: props.page.hero_image ?? '',
  hero_badge_title: props.page.hero_badge_title ?? '',
  hero_badge_subtitle: props.page.hero_badge_subtitle ?? '',
  hero_pills: Array.isArray(props.page.hero_pills)
    ? props.page.hero_pills.map((item) => (typeof item === 'string' ? item : item?.title || '')).filter(Boolean).join(', ')
    : '',
  hero_highlights: list(props.page.hero_highlights),
  features_tagline: props.page.features_tagline ?? '',
  features_title: props.page.features_title ?? '',
  features_description: props.page.features_description ?? '',
  feature_cards: list(props.page.feature_cards),
  units_tagline: props.page.units_tagline ?? '',
  units_title: props.page.units_title ?? '',
  units_description: props.page.units_description ?? '',
  journey_tagline: props.page.journey_tagline ?? '',
  journey_title: props.page.journey_title ?? '',
  journey_description: props.page.journey_description ?? '',
  journey_steps: list(props.page.journey_steps),
  emergency_banner_title: props.page.emergency_banner_title ?? '',
  emergency_banner_phone: props.page.emergency_banner_phone ?? '',
  footer_cta_title: props.page.footer_cta_title ?? '',
  footer_cta_description: props.page.footer_cta_description ?? '',
  footer_cta_primary_btn_text: props.page.footer_cta_primary_btn_text ?? '',
  footer_cta_primary_btn_link: props.page.footer_cta_primary_btn_link ?? '',
  translations: {
    bn: {
      hero_tagline: bn.hero_tagline ?? '',
      hero_title: bn.hero_title ?? '',
      hero_description: bn.hero_description ?? '',
      features_title: bn.features_title ?? '',
      features_description: bn.features_description ?? '',
      units_title: bn.units_title ?? '',
      units_description: bn.units_description ?? '',
      journey_title: bn.journey_title ?? '',
      journey_description: bn.journey_description ?? '',
      emergency_banner_title: bn.emergency_banner_title ?? '',
      footer_cta_title: bn.footer_cta_title ?? '',
      footer_cta_description: bn.footer_cta_description ?? '',
      footer_cta_primary_btn_text: bn.footer_cta_primary_btn_text ?? '',
    },
  },
  seo: { ...(props.page.seo || {}) },
  draft_token: props.page.id ? '' : (crypto.randomUUID ? crypto.randomUUID() : String(Date.now())),
})

function add(listName, item) {
  form[listName].push(item)
}
function remove(listName, index) {
  form[listName].splice(index, 1)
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
  form.put('/admin/critical-care/page', {
    preserveScroll: true,
    onSuccess: () => toast.success({ title: 'Listing page saved' }),
    onError: () => toast.error({ title: 'Please review the highlighted fields.' }),
  })
}
</script>

<template>
  <AdminLayout>
    <Head title="Critical Care listing" />
    <div class="mx-auto w-full max-w-5xl space-y-6 p-6">
      <PageHeader
        title="Critical Care listing"
        description="Hero, feature cards, journey and CTAs for /critical-care. Units are edited separately."
        :breadcrumbs="[{ title: 'Content' }, { title: 'Critical Care', href: '/admin/critical-care' }, { title: 'Listing page' }]"
      >
        <template #actions>
          <LocaleTabs v-model="lang" :translating="translating" @translate="translateAll" />
          <Link href="/critical-care" class="text-sm font-medium underline">View page</Link>
          <Button :loading="form.processing" @click="submit">Save listing</Button>
        </template>
      </PageHeader>

      <section class="space-y-4 rounded-xl border bg-card p-5">
        <h2 class="text-base font-semibold">Hero</h2>
        <FormField :label="lang === 'bn' ? 'Tagline (বাংলা)' : 'Tagline'">
          <Input v-if="lang === 'en'" v-model="form.hero_tagline" />
          <BnField v-else v-model="form.translations.bn.hero_tagline" :source="form.hero_tagline" />
        </FormField>
        <FormField :label="lang === 'bn' ? 'Title (বাংলা)' : 'Title'" required>
          <textarea v-if="lang === 'en'" v-model="form.hero_title" rows="3" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm" />
          <BnField v-else v-model="form.translations.bn.hero_title" :source="form.hero_title" :rows="3" />
        </FormField>
        <FormField :label="lang === 'bn' ? 'Description (বাংলা)' : 'Description'">
          <textarea v-if="lang === 'en'" v-model="form.hero_description" rows="3" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm" />
          <BnField v-else v-model="form.translations.bn.hero_description" :source="form.hero_description" :rows="3" />
        </FormField>
        <div class="grid gap-4 md:grid-cols-2">
          <FormField label="Overlay kicker"><Input v-model="form.hero_badge_title" /></FormField>
          <FormField label="Overlay title"><Input v-model="form.hero_badge_subtitle" /></FormField>
        </div>
        <FormField label="Pills (comma separated)"><Input v-model="form.hero_pills" /></FormField>
        <FormField label="Hero photograph">
          <MediaUploader
            subject-type="critical-care-page"
            :subject-id="page.id"
            :draft-token="page.id ? null : form.draft_token"
            collection="hero"
            label="Hero photograph"
            @update:url="form.hero_image = $event"
          />
          <input type="hidden" v-model="form.hero_image" />
        </FormField>
      </section>

      <section class="space-y-3 rounded-xl border bg-card p-5">
        <div class="flex items-center justify-between">
          <h2 class="text-base font-semibold">Quick links</h2>
          <Button type="button" variant="outline" size="sm" @click="add('hero_highlights', { icon: 'phone', title: '', subtitle: '', url: '' })">
            <Plus class="size-4" /> Add
          </Button>
        </div>
        <div v-for="(item, index) in form.hero_highlights" :key="index" class="grid gap-2 md:grid-cols-12">
          <Input v-model="item.icon" class="md:col-span-2" placeholder="icon" />
          <Input v-model="item.title" class="md:col-span-4" placeholder="Title" />
          <Input v-model="item.subtitle" class="md:col-span-3" placeholder="Subtitle" />
          <Input v-model="item.url" class="md:col-span-2" placeholder="/url" />
          <Button type="button" variant="ghost" size="icon-sm" class="md:col-span-1" @click="remove('hero_highlights', index)"><Trash2 class="size-4" /></Button>
        </div>
      </section>

      <section class="space-y-3 rounded-xl border bg-card p-5">
        <h2 class="text-base font-semibold">Moments / features</h2>
        <Input v-if="lang === 'en'" v-model="form.features_title" placeholder="Section title" />
        <BnField v-else v-model="form.translations.bn.features_title" :source="form.features_title" />
        <textarea v-if="lang === 'en'" v-model="form.features_description" rows="2" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm" />
        <BnField v-else v-model="form.translations.bn.features_description" :source="form.features_description" :rows="2" />
        <Button type="button" variant="outline" size="sm" @click="add('feature_cards', { number: '', title: '', description: '' })"><Plus class="size-4" /> Add card</Button>
        <div v-for="(item, index) in form.feature_cards" :key="index" class="grid gap-2 md:grid-cols-12">
          <Input v-model="item.number" class="md:col-span-2" placeholder="01" />
          <Input v-model="item.title" class="md:col-span-4" placeholder="Title" />
          <Input v-model="item.description" class="md:col-span-5" placeholder="Description" />
          <Button type="button" variant="ghost" size="icon-sm" @click="remove('feature_cards', index)"><Trash2 class="size-4" /></Button>
        </div>
      </section>

      <section class="space-y-3 rounded-xl border bg-card p-5">
        <h2 class="text-base font-semibold">Units heading</h2>
        <Input v-if="lang === 'en'" v-model="form.units_title" placeholder="Title" />
        <BnField v-else v-model="form.translations.bn.units_title" :source="form.units_title" />
        <textarea v-if="lang === 'en'" v-model="form.units_description" rows="2" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm" />
        <BnField v-else v-model="form.translations.bn.units_description" :source="form.units_description" :rows="2" />
      </section>

      <section class="space-y-3 rounded-xl border bg-card p-5">
        <div class="flex items-center justify-between">
          <h2 class="text-base font-semibold">Journey</h2>
          <Button type="button" variant="outline" size="sm" @click="add('journey_steps', { step: '', title: '', description: '' })"><Plus class="size-4" /> Add</Button>
        </div>
        <Input v-if="lang === 'en'" v-model="form.journey_title" placeholder="Title" />
        <BnField v-else v-model="form.translations.bn.journey_title" :source="form.journey_title" />
        <div v-for="(item, index) in form.journey_steps" :key="index" class="grid gap-2 md:grid-cols-12">
          <Input v-model="item.step" class="md:col-span-2" placeholder="01" />
          <Input v-model="item.title" class="md:col-span-4" placeholder="Title" />
          <Input v-model="item.description" class="md:col-span-5" placeholder="Description" />
          <Button type="button" variant="ghost" size="icon-sm" @click="remove('journey_steps', index)"><Trash2 class="size-4" /></Button>
        </div>
      </section>

      <section class="space-y-3 rounded-xl border bg-card p-5">
        <h2 class="text-base font-semibold">Emergency + closing CTA</h2>
        <Input v-model="form.emergency_banner_title" placeholder="Emergency title" />
        <Input v-model="form.emergency_banner_phone" placeholder="Phone" />
        <Input v-if="lang === 'en'" v-model="form.footer_cta_title" placeholder="CTA title" />
        <BnField v-else v-model="form.translations.bn.footer_cta_title" :source="form.footer_cta_title" />
        <Input v-model="form.footer_cta_primary_btn_text" placeholder="Button text" />
        <Input v-model="form.footer_cta_primary_btn_link" placeholder="Button link" />
      </section>

      <section class="grid gap-4 rounded-xl border bg-card p-5 md:grid-cols-2">
        <h2 class="text-base font-semibold md:col-span-2">SEO</h2>
        <FormField label="Meta title"><Input v-model="form.seo.meta_title" /></FormField>
        <FormField label="Canonical URL"><Input v-model="form.seo.canonical_url" /></FormField>
        <FormField class="md:col-span-2" label="Meta description">
          <textarea v-model="form.seo.meta_description" rows="2" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm" />
        </FormField>
      </section>

      <div class="flex justify-end"><Button :loading="form.processing" @click="submit">Save listing</Button></div>
    </div>
  </AdminLayout>
</template>
