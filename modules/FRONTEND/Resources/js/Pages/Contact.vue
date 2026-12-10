<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3'
import { computed } from 'vue'
import UiIcon from '../Components/UiIcon.vue'
import FrontendLayout from '../Layouts/FrontendLayout.vue'
import { usePageCopy } from '../Composables/usePageCopy'

/**
 * Contact Us (content doc §8.16).
 *
 * Details, form and map all come from `contact.*` page sections, so the
 * badge/title/subtitle and the contact rows are editable in the admin.
 */
const props = defineProps({
  copy: { type: Object, default: () => ({}) },
  contact: { type: Object, default: () => ({}) },
})

const { section } = usePageCopy(() => props.copy)

const hero = computed(() => section('hero', {
  badge: 'Contact Us',
  title: 'We are here 24 hours a day. Call, write or visit us.',
  subtitle: '',
  payload: { details: [] },
}))

const formSection = computed(() => section('form', {
  badge: 'Send a message',
  title: 'Write to us',
  subtitle: 'Fill in the form and our team will contact you within one working day.',
  payload: { success: 'Thank you. Our team will contact you within one working day.' },
}))

const mapSection = computed(() => section('map', { title: 'AMZ Hospital Ltd.', subtitle: '', payload: {} }))

// Prefer the section's own embed, then the site-wide `map.embed_url` setting.
const mapEmbed = computed(() => mapSection.value?.payload?.embed_url || props.contact?.map_embed_url || '')

const details = computed(() => hero.value?.payload?.details || [])

const form = useForm({
  name: '',
  phone: '',
  email: '',
  subject: '',
  message: '',
})

const sent = computed(() => form.recentlySuccessful)

function submit() {
  // The site has no public message queue yet, so the form opens the visitor's
  // mail client with everything prefilled. Nothing is silently dropped.
  const body = [
    `Name: ${form.name}`,
    `Mobile: ${form.phone}`,
    `Email: ${form.email}`,
    '',
    form.message,
  ].join('\n')
  const href = `mailto:info@amzhospitalbd.com?subject=${encodeURIComponent(form.subject || 'Website enquiry')}&body=${encodeURIComponent(body)}`
  window.location.href = href
  form.reset()
}
</script>

<template>
  <Head title="Contact Us | AMZ Hospital" />

  <FrontendLayout>
    <div class="bg-white text-neutral-950 antialiased" style="font-family: Inter, ui-sans-serif, system-ui, sans-serif">
      <nav class="mx-auto flex w-full max-w-[1216px] items-center gap-2 px-4 pt-8 text-xs leading-4 text-neutral-500 sm:px-8" aria-label="Breadcrumb">
        <Link href="/" class="hover:text-neutral-950">Home</Link>
        <UiIcon name="chevron-right" class="size-3" />
        <span class="font-medium text-neutral-950">Contact Us</span>
      </nav>

      <!-- Hero + details -->
      <section class="mx-auto w-full max-w-[1216px] px-4 pt-8 sm:px-8" aria-labelledby="contact-title">
        <div class="flex items-center gap-3">
          <span class="h-px w-8 bg-neutral-900"></span>
          <p class="text-xs font-semibold uppercase leading-4 tracking-[4.48px] text-neutral-900">{{ hero.badge || 'Contact Us' }}</p>
        </div>
        <h1 id="contact-title" class="mt-4 max-w-[820px] text-4xl font-semibold leading-10 text-neutral-950 sm:text-5xl sm:leading-[52px]">
          {{ hero.title }}
        </h1>
        <p v-if="hero.subtitle" class="mt-4 max-w-[672px] text-lg leading-8 text-neutral-500">{{ hero.subtitle }}</p>

        <div class="mt-10 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
          <component
            :is="row.href ? 'a' : 'div'"
            v-for="row in details"
            :key="row.label"
            :href="row.href || undefined"
            class="flex items-start gap-4 rounded-2xl bg-neutral-50 p-5 outline outline-1 outline-offset-[-1px] outline-neutral-200"
            :class="row.href ? 'transition hover:bg-white hover:shadow-[0px_12px_30px_0px_rgba(2,6,5,0.08)]' : ''"
          >
            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-white text-red-600 outline outline-1 outline-offset-[-1px] outline-neutral-200">
              <UiIcon :name="row.icon || 'info'" class="size-5" />
            </span>
            <span class="min-w-0">
              <span class="block text-xs font-semibold uppercase leading-4 tracking-[1.6px] text-neutral-500">{{ row.label }}</span>
              <span class="mt-1 block text-base font-medium leading-6 text-neutral-950">{{ row.value }}</span>
            </span>
          </component>
        </div>
      </section>

      <!-- Form + map -->
      <section class="mx-auto w-full max-w-[1216px] px-4 py-16 sm:px-8">
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
          <div class="rounded-3xl bg-white p-6 outline outline-1 outline-offset-[-1px] outline-neutral-200 sm:p-8">
            <p class="text-xs font-semibold uppercase leading-4 tracking-[3.84px] text-red-600">{{ formSection.badge }}</p>
            <h2 class="mt-3 text-2xl font-semibold leading-8 text-neutral-950 sm:text-3xl">{{ formSection.title }}</h2>
            <p v-if="formSection.subtitle" class="mt-2 text-base leading-6 text-neutral-500">{{ formSection.subtitle }}</p>

            <div v-if="sent" class="mt-6 flex items-start gap-3 rounded-2xl bg-emerald-50 p-4 text-sm leading-6 text-emerald-900">
              <UiIcon name="check-circle" class="mt-0.5 size-5 shrink-0 text-emerald-600" />
              <span>{{ formSection?.payload?.success }}</span>
            </div>

            <form class="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-2" @submit.prevent="submit">
              <div>
                <label for="c-name" class="text-sm font-medium leading-5 text-neutral-950">Name</label>
                <input id="c-name" v-model="form.name" type="text" required class="mt-2 h-12 w-full rounded-xl bg-white px-4 text-sm outline outline-1 outline-offset-[-1px] outline-neutral-200 focus:outline-red-600" />
              </div>
              <div>
                <label for="c-phone" class="text-sm font-medium leading-5 text-neutral-950">Mobile</label>
                <input id="c-phone" v-model="form.phone" type="tel" required class="mt-2 h-12 w-full rounded-xl bg-white px-4 text-sm outline outline-1 outline-offset-[-1px] outline-neutral-200 focus:outline-red-600" />
              </div>
              <div>
                <label for="c-email" class="text-sm font-medium leading-5 text-neutral-950">Email</label>
                <input id="c-email" v-model="form.email" type="email" class="mt-2 h-12 w-full rounded-xl bg-white px-4 text-sm outline outline-1 outline-offset-[-1px] outline-neutral-200 focus:outline-red-600" />
              </div>
              <div>
                <label for="c-subject" class="text-sm font-medium leading-5 text-neutral-950">Subject</label>
                <input id="c-subject" v-model="form.subject" type="text" required class="mt-2 h-12 w-full rounded-xl bg-white px-4 text-sm outline outline-1 outline-offset-[-1px] outline-neutral-200 focus:outline-red-600" />
              </div>
              <div class="sm:col-span-2">
                <label for="c-message" class="text-sm font-medium leading-5 text-neutral-950">Message</label>
                <textarea id="c-message" v-model="form.message" rows="5" required class="mt-2 w-full resize-none rounded-xl bg-white p-4 text-sm outline outline-1 outline-offset-[-1px] outline-neutral-200 focus:outline-red-600"></textarea>
              </div>
              <div class="sm:col-span-2">
                <button type="submit" class="inline-flex h-12 items-center justify-center gap-2 rounded-xl bg-red-600 px-6 text-sm font-semibold text-white transition hover:bg-red-700">
                  Submit
                  <UiIcon name="arrow-up-right" class="size-4" />
                </button>
              </div>
            </form>
          </div>

          <div class="flex flex-col gap-4">
            <div class="overflow-hidden rounded-3xl bg-neutral-100 outline outline-1 outline-offset-[-1px] outline-neutral-200">
              <iframe
                v-if="mapEmbed"
                :src="mapEmbed"
                class="h-[360px] w-full border-0"
                loading="lazy"
                referrerpolicy="no-referrer-when-downgrade"
                title="AMZ Hospital location"
              ></iframe>
              <div v-else class="flex h-[360px] flex-col items-center justify-center gap-3 p-8 text-center">
                <UiIcon name="map-pin" class="size-10 text-neutral-400" />
                <p class="text-base font-semibold text-neutral-950">{{ mapSection.title }}</p>
                <p class="max-w-[320px] text-sm leading-6 text-neutral-500">{{ mapSection.subtitle }}</p>
                <a
                  v-if="mapSection?.payload?.directions_url"
                  :href="mapSection.payload.directions_url"
                  target="_blank"
                  rel="noopener"
                  class="mt-1 inline-flex h-10 items-center gap-2 rounded-lg bg-neutral-950 px-4 text-sm font-medium text-white"
                >
                  Get Directions
                  <UiIcon name="arrow-up-right" class="size-4" />
                </a>
              </div>
            </div>

            <div class="flex items-start gap-3 rounded-2xl bg-neutral-50 p-5 text-sm leading-6 text-neutral-600 outline outline-1 outline-offset-[-1px] outline-neutral-200">
              <UiIcon name="headphones" class="mt-0.5 size-5 shrink-0 text-red-600" />
              <p>
                Prefer to talk? Call <a :href="`tel:${contact?.hotline || '10699'}`" class="font-semibold text-neutral-950 underline-offset-2 hover:underline">{{ contact?.hotline || '10699' }}</a>
                — we answer 24 hours a day.
              </p>
            </div>
          </div>
        </div>
      </section>
    </div>
  </FrontendLayout>
</template>
