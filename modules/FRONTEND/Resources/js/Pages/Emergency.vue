<script setup>
import { Head, Link } from '@inertiajs/vue3'
import { computed } from 'vue'
import UiIcon from '../Components/UiIcon.vue'
import FrontendLayout from '../Layouts/FrontendLayout.vue'
import { usePageCopy } from '../Composables/usePageCopy'

/**
 * Public emergency page. Desks (ambulance, ER, hotline) come from CMS.
 * Layout matches the hospital's other listing pages: 2-column hero,
 * then stacked image + copy desks. Empty desks hide.
 */
const props = defineProps({
  services: { type: Array, default: () => [] },
  copy: { type: Object, default: () => ({}) },
  hotline: { type: String, default: '10699' },
})

const { section } = usePageCopy(() => props.copy)

const hero = computed(() => section('hero', {
  badge: 'Emergency',
  title: 'When minutes matter, we are already moving.',
  subtitle: 'Ambulance, emergency room and a 24-hour desk — one campus, one team, answered without the runaround.',
  image: '/assets/images/amz_building.png',
}))

const cta = computed(() => section('cta', {
  title: 'Need us now?',
  subtitle: 'Call the desk, or come straight to Cha-80/3, Progati Sarani, Uttar Badda, Dhaka.',
  primary_button: { text: `Call ${props.hotline}`, url: `tel:${props.hotline}` },
  secondary_button: { text: 'Get directions', url: 'https://maps.google.com/?q=AMZ+Hospital+Dhaka' },
}))

const desks = computed(() => (props.services || []).filter((row) => row.title))
const heroImage = computed(() => hero.value.image || '/assets/images/amz_building.png')

function telHref(phone) {
  const raw = String(phone || '').trim()
  if (!raw) return ''
  if (/^(tel:|mailto:)/i.test(raw)) return raw
  return `tel:${raw.replace(/[^\d+]/g, '')}`
}
</script>

<template>
  <Head title="Emergency | AMZ Hospital">
    <meta
      head-key="description"
      name="description"
      content="AMZ Hospital emergency: ambulance, emergency room and 24/7 hotline. Call 10699."
    />
  </Head>

  <FrontendLayout>
    <div class="bg-white text-neutral-950 antialiased">
      <div class="mx-auto w-full max-w-[1280px] px-5 pt-6 md:px-8">
        <nav class="flex items-center gap-2 text-xs leading-4 text-neutral-500" aria-label="Breadcrumb">
          <Link href="/" class="hover:text-neutral-950">Home</Link>
          <UiIcon name="chevron-right" class="size-3" />
          <span>Emergency</span>
        </nav>
      </div>

      <section class="mx-auto w-full max-w-[1280px] px-5 pb-16 pt-10 md:px-8 md:pb-20 md:pt-14">
        <div class="grid grid-cols-1 items-center gap-10 lg:grid-cols-2 lg:gap-14">
          <div class="flex max-w-[560px] flex-col gap-6">
            <div class="flex items-center gap-3">
              <span class="h-px w-8 bg-pink-900" aria-hidden="true"></span>
              <span class="text-xs font-bold uppercase leading-6 tracking-[5.6px] text-pink-900">{{ hero.badge }}</span>
            </div>
            <h1 class="text-4xl font-semibold leading-[44px] tracking-[-0.04em] text-gray-900 md:text-6xl md:leading-[59px]">
              {{ hero.title }}
            </h1>
            <p v-if="hero.subtitle" class="text-base leading-7 text-neutral-500 md:text-lg md:leading-8">
              {{ hero.subtitle }}
            </p>
            <div class="flex flex-wrap items-center gap-3">
              <a
                class="inline-flex h-12 min-w-[180px] items-center justify-center gap-2 rounded-full bg-rose-700 px-7 text-sm font-semibold text-white shadow-sm hover:bg-rose-800"
                :href="`tel:${hotline}`"
              >
                <UiIcon name="phone" class="size-4" />
                Call {{ hotline }}
              </a>
              <a
                v-if="desks.length"
                class="inline-flex h-12 items-center gap-2 rounded-full bg-white px-5 text-sm font-semibold text-neutral-950 outline outline-1 outline-neutral-200 hover:bg-gray-50"
                href="#desks"
              >
                Ambulance, ER &amp; hotline
                <UiIcon name="arrow-right" class="size-4" />
              </a>
            </div>
          </div>

          <div class="relative h-[340px] overflow-hidden rounded-3xl shadow-xl md:h-[480px]">
            <img
              class="h-full w-full object-cover"
              :src="heroImage"
              alt="AMZ Hospital emergency entrance"
            />
          </div>
        </div>
      </section>

      <div v-if="desks.length" id="desks" class="bg-gray-50">
        <article
          v-for="(desk, index) in desks"
          :key="desk.id"
          class="mx-auto grid w-full max-w-[1280px] grid-cols-1 items-center gap-10 px-5 py-16 md:px-8 lg:grid-cols-2 lg:gap-16"
        >
          <div
            class="relative h-[280px] overflow-hidden rounded-3xl shadow-lg md:h-[420px]"
            :class="index % 2 === 1 ? 'lg:order-2' : ''"
          >
            <img
              v-if="desk.image"
              class="h-full w-full object-cover"
              :src="desk.image"
              :alt="desk.title"
            />
            <div
              v-else
              class="h-full w-full bg-neutral-200"
              aria-hidden="true"
            />
          </div>

          <div :class="index % 2 === 1 ? 'lg:order-1' : ''">
            <p v-if="desk.kicker" class="text-xs font-bold uppercase tracking-[5.6px] text-pink-900">
              {{ desk.kicker }}
            </p>
            <h2 class="mt-3 text-3xl font-semibold leading-10 tracking-[-0.03em] text-neutral-950 md:text-5xl md:leading-[56px]">
              {{ desk.title }}
            </h2>
            <p v-if="desk.summary" class="mt-4 max-w-[36rem] text-base leading-7 text-neutral-500">
              {{ desk.summary }}
            </p>
            <a
              v-if="desk.phone"
              class="mt-6 inline-block text-3xl font-light tracking-[-0.04em] text-neutral-950 transition hover:text-rose-700 md:text-4xl"
              :href="telHref(desk.phone)"
            >
              <span class="tabular-nums">{{ desk.phone }}</span>
            </a>
            <div v-if="desk.phone" class="mt-6">
              <a
                class="inline-flex h-12 items-center gap-2 rounded-full bg-rose-700 px-7 text-sm font-semibold text-white hover:bg-rose-800"
                :href="telHref(desk.phone)"
              >
                Call {{ desk.title }}
                <UiIcon name="phone" class="size-4" />
              </a>
            </div>
          </div>
        </article>
      </div>

      <section class="bg-neutral-950 px-5 py-16 md:px-8">
        <div class="mx-auto flex w-full max-w-[1280px] flex-col items-start justify-between gap-8 lg:flex-row lg:items-center">
          <div>
            <p class="text-xs font-bold uppercase tracking-[5.6px] text-rose-300">AMZ Hospital Ltd.</p>
            <h2 class="mt-3 max-w-[18ch] text-3xl font-semibold tracking-[-0.03em] text-white sm:text-4xl">
              {{ cta.title }}
            </h2>
            <p v-if="cta.subtitle" class="mt-3 max-w-[36rem] text-sm leading-6 text-slate-300">
              {{ cta.subtitle }}
            </p>
          </div>
          <div class="flex flex-wrap gap-3">
            <a
              class="inline-flex h-12 min-w-[180px] items-center justify-center rounded-full bg-rose-700 px-6 text-sm font-semibold text-white hover:bg-rose-800"
              :href="cta.primary_button?.url || `tel:${hotline}`"
            >
              {{ cta.primary_button?.text || `Call ${hotline}` }}
            </a>
            <a
              v-if="cta.secondary_button?.url"
              class="inline-flex h-12 items-center justify-center rounded-full bg-white px-6 text-sm font-semibold text-neutral-950 hover:bg-gray-100"
              :href="cta.secondary_button.url"
              target="_blank"
              rel="noopener noreferrer"
            >
              {{ cta.secondary_button.text }}
            </a>
          </div>
        </div>
      </section>
    </div>
  </FrontendLayout>
</template>
