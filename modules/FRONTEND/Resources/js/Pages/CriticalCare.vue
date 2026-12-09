<script setup>
import { Head, Link } from '@inertiajs/vue3'
import { computed } from 'vue'
import UiIcon from '../Components/UiIcon.vue'
import FrontendLayout from '../Layouts/FrontendLayout.vue'
import { usePageCopy } from '../Composables/usePageCopy'

/**
 * Critical care listing. Hero is centered with unit chips and a mosaic
 * (left 50%, two photos 25% + 25%). Copy comes from CMS / seeders.
 */
const props = defineProps({
  moments: { type: Array, default: () => [] },
  levels: { type: Array, default: () => [] },
  steps: { type: Array, default: () => [] },
  hotline: { type: String, default: '10699' },
  copy: { type: Object, default: () => ({}) },
  seo: { type: Object, default: () => ({}) },
})

const { section: chrome } = usePageCopy(() => props.copy)

const hero = computed(() => chrome('hero', {
  badge: 'AMZ Critical Care',
  title: 'Expert Care When It Matters Most.',
  subtitle: 'Five dedicated critical care units under one roof. Each brings specialist doctors, trained nurses and round-the-clock monitoring to patients who need a higher level of care.',
  image: '/assets/images/critical-care/NICU.png',
  images: [
    '/storage/53/nicu-2.jpg',
    '/storage/42/icu-1.jpg',
    '/storage/51/hdu-4.jpg',
  ],
  items: [
    { title: 'Intensive Care Unit (ICU)', url: '/critical-care/icu' },
    { title: 'Coronary Care Unit (CCU)', url: '/critical-care/ccu' },
    { title: 'High Dependency Unit (HDU)', url: '/critical-care/hdu' },
    { title: 'Neonatal Intensive Care Unit (NICU)', url: '/critical-care/nicu' },
    { title: 'Post-Operative High Dependency Care Unit (Surgical HDU)', url: '/critical-care/surgical-hdu' },
  ],
}))
const heroImages = computed(() => {
  const rows = Array.isArray(hero.value.images) ? hero.value.images.filter(Boolean) : []
  const fallback = [
    hero.value.image || '/storage/53/nicu-2.jpg',
    '/storage/42/icu-1.jpg',
    '/storage/51/hdu-4.jpg',
  ]
  return [...rows, ...fallback].filter(Boolean).slice(0, 3)
})
const quick = computed(() => chrome('quick', {
  items: [
    { icon: 'phone', title: 'Need Emergency Help?', body: 'Call 10699', url: `tel:${props.hotline}` },
    { icon: 'users', title: 'Looking for a Specialist?', body: 'Find a Doctor', url: '/find-doctor' },
    { icon: 'hospital', title: 'More about Critical Care?', body: 'Explore Units', url: '#units' },
  ],
}))
const momentsBlock = computed(() => chrome('moments', { badge: 'Critical Care at AMZ', title: 'Care Designed Around Every Critical Moment.', subtitle: 'Critical care at AMZ links our emergency department, in-house diagnostics and imaging, operation theatre, cath. lab, blood bank. Here, patients are never far from the life-saving support they need from our experienced Critical Care Teams.' }))
const levelsBlock = computed(() => chrome('levels', { badge: 'Know Your Options', title: 'Different Needs. Different Levels of Care.', subtitle: 'AMZ runs five specialized units, each built around one kind of critical need, from life support for adults to intensive care for newborns.' }))
const journey = computed(() => chrome('journey', { badge: 'A Clearer Way Forward', title: 'From Assessment to Recovery.', subtitle: 'Knowing the journey can make a difficult time easier to face.' }))
const emergency = computed(() => chrome('emergency', { badge: 'Immediate Assistance', title: 'Need Immediate Medical Help?', subtitle: "If this is an emergency, contact AMZ Hospital's emergency service immediately.", primary_button: { text: 'Call Emergency', url: `tel:${props.hotline}` }, secondary_button: { text: 'Get Directions', url: 'https://maps.google.com/?q=AMZ+Hospital+Dhaka' } }))
const cta = computed(() => chrome('cta', { badge: 'AMZ Critical Care', title: 'Life-saving Care. Right Place at the Right Time.', subtitle: 'Explore our critical care units, or talk to our team directly about admission and next steps.', primary_button: { text: 'Contact AMZ', url: `tel:${props.hotline}` }, secondary_button: { text: 'Find a Doctor', url: '/find-doctor' } }))

const tel = () => emergency.value.primary_button?.url || `tel:${props.hotline}`
const directionsUrl = computed(() => emergency.value.secondary_button?.url || 'https://maps.google.com/?q=AMZ+Hospital+Dhaka')
</script>

<template>
  <Head :title="seo.meta_title || 'Critical Care | AMZ Hospital'">
    <meta v-if="seo.meta_description" head-key="description" name="description" :content="seo.meta_description" />
  </Head>

  <FrontendLayout>
    <div class="bg-white text-neutral-950 antialiased">
      <div class="mx-auto w-full max-w-[1280px] px-5 pt-6 md:px-8">
        <nav class="flex items-center gap-2 text-xs leading-4 text-neutral-500" aria-label="Breadcrumb">
          <Link href="/" class="hover:text-neutral-950">Home</Link>
          <UiIcon name="chevron-right" class="size-3" />
          <span>Critical Care</span>
        </nav>
      </div>

      <!-- ============================== Hero ============================== -->
      <section class="w-full pb-16 pt-10 md:pb-20 md:pt-14">
        <div class="mx-auto flex max-w-[760px] flex-col items-center px-5 text-center md:px-8">
          <div class="flex items-center justify-center gap-3">
            <span class="h-px w-8 bg-pink-900" aria-hidden="true"></span>
            <span class="text-xs font-bold uppercase leading-6 tracking-[5.6px] text-pink-900">{{ hero.badge }}</span>
            <span class="h-px w-8 bg-pink-900" aria-hidden="true"></span>
          </div>
          <h1 class="mt-5 whitespace-pre-line text-4xl font-semibold leading-[44px] text-gray-900 md:text-6xl md:leading-[59px] lg:text-7xl lg:leading-[69px]">
            {{ hero.title }}
          </h1>
          <p class="mt-5 text-base leading-7 text-neutral-500 md:text-lg md:leading-8">
            {{ hero.subtitle }}
          </p>
          <div v-if="hero.items?.length" class="mt-6 flex flex-wrap justify-center gap-2">
            <component
              :is="chip.url ? Link : 'span'"
              v-for="chip in hero.items"
              :key="chip.title"
              :href="chip.url || undefined"
              class="inline-flex min-h-10 items-center rounded-full bg-gray-50 px-4 text-xs font-medium text-neutral-950 outline outline-1 outline-neutral-200 transition-colors duration-200 hover:bg-white"
            >
              {{ chip.title }}
            </component>
          </div>
        </div>

<div class="mt-10 grid w-full grid-cols-1 sm:h-[250px] sm:grid-cols-4 lg:h-[250px]"> 
  
  <div class="relative min-h-[160px] overflow-hidden sm:col-span-2 sm:min-h-0 border-b-4 border-neutral-200 sm:border-b-0 sm:border-r-4"> 
    <!-- Added object-bottom class below -->
    <img src="/storage/55/nicu-1.jpg" alt="AMZ critical care" class="absolute inset-0 h-full w-full object-cover object-bottom" /> 
  </div> 

  <div class="relative min-h-[160px] overflow-hidden sm:col-span-1 sm:min-h-0 border-b-4 border-neutral-200 sm:border-b-0 sm:border-r-4"> 
    <img src="/storage/42/icu-1.jpg" alt="Critical care nursing" class="absolute inset-0 h-full w-full object-cover" /> 
  </div> 

  <div class="relative min-h-[160px] overflow-hidden sm:col-span-1 sm:min-h-0 border-b-4 border-neutral-200 sm:border-b-0 sm:border-r-4"> 
    <img src="/storage/51/hdu-4.jpg" alt="Critical care station" class="absolute inset-0 h-full w-full object-cover" /> 
  </div> 

</div>



      </section>

      <!-- =========================== Quick bar =========================== -->
      <section class="border-y border-neutral-200 bg-white">
        <div class="mx-auto grid w-full max-w-[1280px] grid-cols-1 md:grid-cols-3">
          <component
            :is="item.url && item.url.startsWith('/') ? Link : 'a'"
            v-for="(item, index) in (quick.items || [])"
            :key="item.title"
            :href="item.url || tel()"
            class="flex items-center gap-4 px-6 py-7 transition-colors duration-200 hover:bg-gray-50"
            :class="index < (quick.items || []).length - 1 ? 'border-b border-neutral-200 md:border-b-0 md:border-r' : ''"
          >
            <UiIcon :name="item.icon || 'phone'" class="size-6 shrink-0 text-rose-700" />
            <span>
              <span class="block text-sm font-semibold leading-5 text-neutral-950">{{ item.title }}</span>
              <span class="mt-1 inline-flex items-center gap-1 text-xs font-medium text-rose-700">
                {{ item.body }} <UiIcon name="arrow-right" class="size-3" />
              </span>
            </span>
          </component>
        </div>
      </section>

      <!-- ============================= Moments =========================== -->
      <!-- <section v-if="moments.length" class="mx-auto w-full max-w-[1280px] px-5 py-16 md:px-8 md:py-24">
        <p class="text-center text-xs font-bold uppercase leading-6 tracking-[5.6px] text-pink-900">{{ momentsBlock.badge }}</p>
        <h2 class="mx-auto mt-4 max-w-[672px] whitespace-pre-line text-center text-3xl font-semibold leading-10 text-neutral-950 md:text-5xl md:leading-[60px]">
          {{ momentsBlock.title }}
        </h2>
        <p class="mx-auto mt-4 max-w-[672px] text-center text-base leading-7 text-neutral-500">
          {{ momentsBlock.subtitle }}
        </p>

        <div class="mt-8 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
          <article
            v-for="moment in moments"
            :key="moment.title"
            class="rounded-2xl bg-white px-5 pb-6 pt-5 shadow-[0px_1px_3px_0px_rgba(0,0,0,0.10)] outline outline-1 outline-neutral-200 transition-shadow duration-200"
          >
            <span class="flex size-9 items-center justify-center rounded-full bg-rose-700 text-xs font-bold text-white">
              {{ moment.number }}
            </span>
            <h3 class="mt-5 text-base font-semibold leading-6 text-neutral-950">{{ moment.title }}</h3>
            <p class="mt-2 text-xs leading-5 text-neutral-500">{{ moment.body }}</p>
          </article>
        </div>

        <p class="mt-4 text-center text-xs leading-4 text-neutral-500">
          The appropriate level of care is determined by the treating medical team based on the patient's condition.
        </p>
      </section> -->

      <!-- =========================== Care levels ========================= -->
      <section v-if="levels.length" id="units" class="bg-gray-50 px-5 py-16 md:px-20 md:py-24">
        <div class="mx-auto w-full max-w-[1280px]">
          <p class="text-xs font-bold uppercase leading-6 tracking-[5.6px] text-pink-900">{{ levelsBlock.badge }}</p>
          <h2 class="mt-4 max-w-[576px] whitespace-pre-line text-3xl font-semibold leading-10 text-neutral-950 md:text-5xl md:leading-[60px]">
            {{ levelsBlock.title }}
          </h2>
          <p class="mt-4 max-w-[576px] text-base leading-7 text-neutral-500">
            {{ levelsBlock.subtitle }}
          </p>

          <div class="mt-8 flex flex-col gap-6">
            <article
              v-for="level in levels"
              :key="level.slug || level.title"
              class="group overflow-hidden rounded-3xl bg-white shadow-[0px_12px_35px_0px_rgba(17,24,39,0.07)] transition-shadow duration-200"
            >
              <div class="relative h-56 overflow-hidden md:h-72">
                <img
                  :src="level.image || '/assets/images/pages/facility-icu.jpg'"
                  :alt="level.title"
                  class="h-full w-full object-cover"
                />
                <span
                  v-if="level.featured"
                  class="absolute bottom-6 left-6 rounded-full bg-white/90 px-4 py-2 text-xs font-semibold uppercase tracking-[2.88px] text-red-700"
                >
                  {{ level.number }}
                </span>
              </div>
              <div class="flex flex-col gap-4 p-7">
                <div>
                  <h3 class="text-2xl font-bold leading-8 text-neutral-950 md:text-3xl md:leading-9">{{ level.title }}</h3>
                  <p v-if="level.lead" class="mt-1 text-sm font-medium leading-5 text-gray-500">{{ level.lead }}</p>
                </div>
                <p v-if="level.body" class="max-w-md text-base leading-7 text-gray-500">{{ level.body }}</p>
                <Link
                  v-if="level.action_url"
                  :href="level.action_url"
                  class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold leading-5 text-red-700 transition-colors duration-200 hover:text-red-800"
                >
                  {{ level.action_text }}
                  <UiIcon name="arrow-right" class="size-4" />
                </Link>
              </div>
            </article>
          </div>
        </div>
      </section>

      <!-- ============================= Journey =========================== -->
      <section v-if="steps.length" class="mx-auto w-full max-w-[1280px] px-5 py-16 md:px-8 md:py-24">
        <p class="text-center text-xs font-bold uppercase leading-6 tracking-[5.6px] text-pink-900">{{ journey.badge }}</p>
        <h2 class="mt-4 text-center text-3xl font-semibold leading-10 text-neutral-950 md:text-5xl md:leading-[48px]">
          {{ journey.title }}
        </h2>
        <p class="mx-auto mt-4 max-w-[672px] text-center text-base leading-6 text-neutral-500">
          {{ journey.subtitle }}
        </p>

        <div class="mt-14 grid grid-cols-1 gap-6 border-t border-rose-700/40 pt-8 sm:grid-cols-2 lg:grid-cols-5">
          <article v-for="step in steps" :key="step.title" class="transition duration-300 ease-out">
            <p class="text-4xl font-light leading-10 text-rose-700">{{ step.number }}</p>
            <h3 class="mt-2 text-base font-semibold leading-6 text-neutral-950">{{ step.title }}</h3>
            <p class="mt-1 text-sm leading-6 text-neutral-500">{{ step.body }}</p>
          </article>
        </div>
      </section>

      <!-- =========================== Emergency =========================== -->
      <section class="bg-neutral-950 px-5 py-16 md:px-20">
        <div class="mx-auto flex w-full max-w-[1280px] flex-col items-start justify-between gap-6 md:flex-row md:items-center">
          <div>
            <p class="text-xs font-bold uppercase leading-6 tracking-[5.6px] text-rose-300">{{ emergency.badge }}</p>
            <h2 class="mt-1 text-3xl font-semibold leading-10 text-white md:text-4xl">{{ emergency.title }}</h2>
            <p class="mt-2 text-sm leading-5 text-slate-300">
              {{ emergency.subtitle }}
            </p>
          </div>
          <div class="flex flex-wrap gap-3">
            <a :href="tel()" class="inline-flex h-12 items-center gap-3 rounded-full bg-rose-700 px-5 text-sm font-semibold text-white shadow-sm transition-colors duration-200 hover:bg-rose-800">
              <UiIcon name="phone" class="size-4" />
              {{ emergency.primary_button?.text || 'Call Emergency' }}
            </a>
            <a
              :href="directionsUrl"
              target="_blank"
              rel="noreferrer"
              class="inline-flex h-12 items-center gap-3 rounded-full bg-white px-5 text-sm font-medium text-neutral-950 shadow-sm transition-colors duration-200 hover:bg-gray-100"
            >
              <UiIcon name="map-pin" class="size-4" />
              {{ emergency.secondary_button?.text || 'Get Directions' }}
            </a>
          </div>
        </div>
      </section>

      <!-- ============================ Final CTA ========================== -->
      <section class="mx-auto w-full max-w-[1280px] px-5 py-16 text-center md:px-8 md:py-24">
        <p class="text-xs font-bold uppercase leading-6 tracking-[5.6px] text-pink-900">{{ cta.badge }}</p>
        <h2 class="mx-auto mt-4 max-w-[672px] whitespace-pre-line text-3xl font-semibold leading-10 text-neutral-950 md:text-5xl md:leading-[60px]">
          {{ cta.title }}
        </h2>
        <p v-if="cta.subtitle" class="mt-4 text-base leading-6 text-neutral-500">
          {{ cta.subtitle }}
        </p>
        <div class="mt-6 flex flex-wrap justify-center gap-3">
          <a :href="cta.primary_button?.url || tel()" class="inline-flex h-12 items-center rounded-full bg-rose-700 px-7 text-sm font-semibold text-white shadow-sm transition-colors duration-200 hover:bg-rose-800">
            {{ cta.primary_button?.text || 'Contact AMZ' }}
          </a>
          <Link :href="cta.secondary_button?.url || '/find-doctor'" class="inline-flex h-12 items-center gap-2 rounded-full bg-white px-5 text-sm font-semibold text-neutral-950 outline outline-1 outline-neutral-200 transition-colors duration-200 hover:bg-gray-50">
            {{ cta.secondary_button?.text || 'Find a Doctor' }}
            <UiIcon name="arrow-right" class="size-4" />
          </Link>
        </div>
      </section>
    </div>
  </FrontendLayout>
</template>
