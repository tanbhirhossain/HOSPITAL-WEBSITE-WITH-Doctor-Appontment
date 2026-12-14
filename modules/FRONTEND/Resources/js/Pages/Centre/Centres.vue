<script setup>
import { bannerFocus } from '../../Utils/bannerFocus'
import { computed, ref } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import EmptyState from '../../Components/EmptyState.vue'
import UiIcon from '../../Components/UiIcon.vue'
import FrontendLayout from '../../Layouts/FrontendLayout.vue'
import { usePageCopy } from '../../Composables/usePageCopy'

/**
 * Centers of Excellence listing.
 *
 * Layout follows the attached PDF (2-column hero, featured + stack,
 * journey strip, specialists, services, FAQ). Centre / doctor / service
 * rows come from CMS — dump Plastic / Cardiac / Dr. [Name] cards are
 * not frozen, and empty blocks stay hidden rather than showing
 * “Verified information required”.
 */
const props = defineProps({
  centres: { type: Array, default: () => [] },
  doctors: { type: Array, default: () => [] },
  services: { type: Array, default: () => [] },
  contact: { type: Object, default: () => ({}) },
  copy: { type: Object, default: () => ({}) },
})

const { section: chrome } = usePageCopy(() => props.copy)
const hero = computed(() => chrome('hero', {
  badge: 'AMZ Centers of Excellence',
  title: 'Focused Expertise. Exceptional Care.',
  subtitle: 'Discover specialized healthcare centers bringing together experienced specialists, advanced capabilities, and coordinated patient care.',
  image: '/assets/images/pages/facility-theatre.jpg',
}))
const listing = computed(() => chrome('explore', { badge: 'Focused expertise', title: 'Explore Our Centers of Excellence' }))
const differenceBlock = computed(() => chrome('difference', {
  badge: 'A clearer care model',
  title: 'What Makes a Center of Excellence Different?',
  subtitle: 'A Center of Excellence brings focused expertise and coordinated care together around a specific area of healthcare.',
  items: [],
}))
const path = computed(() => chrome('path', {
  badge: 'Your next step',
  title: 'Your Journey With AMZ',
  items: [],
}))
const faqsBlock = computed(() => chrome('faq', { badge: 'Helpful answers', title: 'Frequently Asked Questions', items: [] }))
const needs = computed(() => chrome('needs', { badge: 'Start with your need', title: 'Looking for Specialized Care?', subtitle: 'Start with what you need help with.' }))
const journeyStrip = computed(() => chrome('journey', { badge: 'More than a department', title: 'Expertise, Connected Around You.', subtitle: 'A Center of Excellence brings the right capabilities together around one focused patient journey.', items: [] }))
const specialistsBlock = computed(() => chrome('specialists', { badge: 'Human expertise', title: 'Meet the Specialists', subtitle: 'Explore specialists working within our Centers of Excellence.', primary_button: { text: 'View All Specialists', url: '/find-doctor' } }))
const servicesBlock = computed(() => chrome('services', { badge: 'Specialized support', title: 'Specialized Care & Services', subtitle: 'Published services available through the featured Center.' }))
const urgent = computed(() => chrome('urgent', {
  badge: 'Urgent care',
  title: 'Need Urgent Medical Care?',
  subtitle: "For emergencies, contact AMZ Hospital's emergency service immediately.",
  primary_button: { text: 'Call Emergency', url: `tel:${props.contact?.hotline || '10699'}` },
  secondary_button: { text: 'Get Directions', url: props.contact?.map_embed || 'https://maps.google.com/?q=AMZ+Hospital+Dhaka' },
}))
const spotlight = computed(() => chrome('spotlight', { badge: 'Featured center', items: [] }))
const cta = computed(() => chrome('cta', {
  badge: 'Your next step',
  title: 'Ready to Find the Right Care?',
  subtitle: 'Connect with an AMZ specialist and take the next step with confidence.',
  primary_button: { text: 'Explore Centers', url: '#centers' },
  secondary_button: { text: 'Book Appointment', url: '/appointments/book' },
}))

const featured = computed(() => props.centres[0] ?? null)
const rest = computed(() => props.centres.slice(1, 4))
const needTiles = computed(() => props.centres)
const listedDoctors = computed(() => props.doctors.slice(0, 4))
const listedServices = computed(() => props.services.slice(0, 4))

const hotline = computed(() => props.contact?.hotline || '10699')
const directionsUrl = computed(
  () => props.contact?.map_embed || 'https://maps.google.com/?q=AMZ+Hospital+Dhaka',
)

const openFaq = ref(0)
const toggleFaq = (index) => (openFaq.value = openFaq.value === index ? null : index)

const difference = [
  {
    icon: 'target',
    title: 'Focused Expertise',
    body: 'Care is organized around a specific area of need, not a general directory.',
  },
  {
    icon: 'users',
    title: 'Specialist Team',
    body: 'Relevant specialists work together around your care journey.',
  },
  {
    icon: 'sparkles',
    title: 'Advanced Care',
    body: 'Specialized services and capabilities designed around a focused area of care.',
  },
  {
    icon: 'layers',
    title: 'Coordinated Journey',
    body: 'Your next step is easier to understand because care is connected.',
  },
]

const journeySteps = [
  { icon: 'users', title: 'Specialists' },
  { icon: 'activity', title: 'Diagnostics' },
  { icon: 'heart-pulse', title: 'Treatment' },
  { icon: 'refresh', title: 'Follow-up' },
]

const pathSteps = [
  { n: '01', title: 'Explore Your Care', body: 'Understand the Center and the care it brings together.' },
  { n: '02', title: 'Choose a Specialist', body: 'Find a relevant specialist profile.' },
  { n: '03', title: 'Book an Appointment', body: 'Connect with the right appointment path.' },
  { n: '04', title: 'Receive Personalized Care', body: 'Discuss your needs with your care team.' },
  { n: '05', title: 'Follow-up & Recovery', body: 'Continue with the next step in your journey.' },
]

const faqs = computed(() => [
  {
    title: 'What is a Center of Excellence?',
    body: 'A Center of Excellence brings focused expertise, specialist teams and coordinated care together around a specific area of healthcare.',
  },
  {
    title: 'How is it different from a Department?',
    body: 'Departments organise clinical specialties. A Center of Excellence connects specialists, services and follow-up around one focused patient journey.',
  },
  {
    title: 'Which specialists work within the Center?',
    body: listedDoctors.value.length
      ? `Published specialist profiles include ${listedDoctors.value.map((doctor) => doctor.name).join(', ')}. Explore Find a Doctor for the full directory.`
      : 'Use Find a Doctor to explore specialists associated with our centres.',
  },
  {
    title: 'What services are available?',
    body: listedServices.value.length
      ? `Published services through the featured centre include ${listedServices.value.map((item) => item.title).join(', ')}.`
      : 'Open a centre page to see the services published for that area of care.',
  },
  {
    title: 'How do I book an appointment?',
    body: 'Choose a specialist profile and continue through the booking journey, or call the hospital hotline for support.',
  },
  {
    title: 'Where is the Center located?',
    body: `Care is delivered at ${props.contact?.hospital || 'AMZ Hospital Ltd.'}, ${props.contact?.address || 'Dhaka, Bangladesh'}.`,
  },
])

const differenceItems = computed(() => differenceBlock.value.items.length ? differenceBlock.value.items : difference)
const pathItems = computed(() => {
  const source = path.value.items.length ? path.value.items : pathSteps
  return source.map((item, index) => ({
    n: item.n || item.number || String(index + 1).padStart(2, '0'),
    title: item.title,
    body: item.body,
  }))
})
const faqItems = computed(() => faqsBlock.value.items.length ? faqsBlock.value.items : faqs.value)

const SIDE_TONES = [
  { strip: 'bg-gradient-to-b from-emerald-50 to-teal-50', icon: 'heart' },
  { strip: 'bg-gradient-to-b from-orange-50 to-amber-50', icon: 'baby' },
  { strip: 'bg-gradient-to-b from-sky-50 to-blue-50', icon: 'target' },
]

const SERVICE_ICONS = ['sparkles', 'target', 'scan', 'shield']

function doctorAvailability(doctor) {
  if (doctor.available === true) return 'Appointments open'
  if (doctor.available === false) return 'See profile for schedule'
  return null
}

function centreIcon(centre, index) {
  const title = String(centre?.title || '').toLowerCase()
  if (title.includes('cardiac') || title.includes('heart')) return 'heart'
  if (title.includes('mother') || title.includes('child') || title.includes('women')) return 'baby'
  if (title.includes('oncol') || title.includes('cancer')) return 'target'
  if (title.includes('plastic') || title.includes('aesthetic') || title.includes('laser')) return 'sparkles'
  return SIDE_TONES[index % SIDE_TONES.length].icon
}
</script>

<template>
  <Head title="Centers of Excellence | AMZ Hospital">
    <link rel="preconnect" href="https://fonts.bunny.net" />
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600" rel="stylesheet" />
  </Head>

  <FrontendLayout>
    <div class="bg-white text-neutral-950 antialiased" style="font-family: Inter, ui-sans-serif, system-ui, sans-serif">
      <div>
        <!-- ============================== Hero ============================= -->
        <section class="mx-auto w-full max-w-[1216px] px-4 py-10 sm:px-8" aria-labelledby="centres-page-title">
          <nav class="flex items-center gap-2 pb-8 text-xs leading-4 text-neutral-500" aria-label="Breadcrumb">
            <Link href="/" class="hover:text-neutral-950">Home</Link>
            <UiIcon name="chevron-right" class="size-3" />
            <span class="font-medium text-neutral-950">Centers of Excellence</span>
          </nav>

          <div class="grid grid-cols-1 items-start gap-8 lg:grid-cols-2 lg:gap-10">
            <div class="flex flex-col gap-6">
              <p class="text-xs font-semibold uppercase leading-4 tracking-[4.80px] text-red-600">
                {{ hero.badge }}
              </p>
              <h1
                id="centres-page-title"
                class="max-w-[620px] text-4xl font-semibold leading-10 text-neutral-950 sm:text-6xl sm:leading-[60px] lg:text-7xl lg:leading-[69px]"
              >
                {{ hero.title }}
              </h1>
              <p class="max-w-[510px] text-lg leading-8 text-neutral-500">
                {{ hero.subtitle }}
              </p>
              <div class="flex flex-wrap items-center gap-6 pt-2">
                <span class="inline-flex items-center gap-2 text-xs leading-4 text-neutral-500">
                  <UiIcon name="shield" class="size-4 text-red-600" />Focused expertise
                </span>
                <span class="inline-flex items-center gap-2 text-xs leading-4 text-neutral-500">
                  <UiIcon name="users" class="size-4 text-red-600" />Coordinated teams
                </span>
                <span class="inline-flex items-center gap-2 text-xs leading-4 text-neutral-500">
                  <UiIcon name="heart" class="size-4 text-red-600" />Patient-first care
                </span>
              </div>
            </div>

            <div class="relative h-80 overflow-hidden rounded-3xl bg-gradient-to-br from-emerald-50 via-white to-rose-50 lg:h-[430px]">
              <img
                :src="hero.image || '/assets/images/pages/facility-theatre.jpg'"
                alt="AMZ Hospital clinical care setting"
                class="h-full w-full object-cover"
              />
              <div class="absolute bottom-6 left-6 max-w-sm rounded-2xl bg-white/95 p-5 shadow-lg">
                <p class="text-xs font-semibold uppercase leading-4 tracking-[3.84px] text-red-600">
                  A coordinated care experience
                </p>
                <p class="mt-2 text-sm leading-5 text-neutral-950">
                  A dedicated center connects expertise, services and specialists around a focused patient need.
                </p>
              </div>
            </div>
          </div>
        </section>

        <!-- ====================== What makes a centre different =========== -->
        <section v-if="differenceItems.length" class="bg-neutral-50 py-20" aria-labelledby="difference-heading">
          <div class="mx-auto w-full max-w-[1216px] px-4 sm:px-8">
            <p class="text-xs font-semibold uppercase leading-4 tracking-[4.80px] text-red-600">
              {{ differenceBlock.badge }}
            </p>
            <h2 id="difference-heading" class="mt-3 max-w-[720px] text-4xl font-semibold leading-10 text-neutral-950 lg:text-5xl lg:leading-[48px]">
              {{ differenceBlock.title }}
            </h2>
            <p class="mt-4 max-w-[640px] text-lg leading-8 text-neutral-500">
              {{ differenceBlock.subtitle }}
            </p>

            <div class="mt-10 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
              <article
                v-for="item in difference"
                :key="item.title"
                class="flex flex-col gap-4 rounded-2xl bg-white p-6 shadow-[0px_1px_3px_0px_rgba(0,0,0,0.06)]"
              >
                <UiIcon :name="item.icon" class="size-6 text-red-600" />
                <h3 class="text-xl font-semibold leading-7 text-neutral-950">{{ item.title }}</h3>
                <p class="text-sm leading-6 text-neutral-500">{{ item.body }}</p>
              </article>
            </div>
          </div>
        </section>

        <!-- ======================== Explore our centres =================== -->
        <section id="centers" class="mx-auto w-full max-w-[1216px] px-4 py-20 sm:px-8" aria-labelledby="explore-heading">
          <div class="flex flex-col justify-between gap-4 md:flex-row md:items-end">
            <div>
              <p class="text-xs font-semibold uppercase leading-4 tracking-[4.80px] text-red-600">{{ listing.badge }}</p>
              <h2 id="explore-heading" class="mt-3 text-4xl font-semibold leading-10 text-neutral-950 lg:text-5xl lg:leading-[48px]">
                {{ listing.title }}
              </h2>
              <p class="mt-3 text-lg leading-7 text-neutral-500">
                Find specialized care designed around specific healthcare needs.
              </p>
            </div>
            <a href="#centers" class="inline-flex items-center gap-2 text-sm font-medium leading-5 text-neutral-950 hover:text-red-600">
              View all centers
              <UiIcon name="arrow-right" class="size-4" />
            </a>
          </div>

          <div v-if="featured" class="mt-10 grid grid-cols-1 gap-4 lg:grid-cols-[minmax(0,1.15fr)_minmax(0,0.85fr)]">
            <Link
              :href="featured.url"
              class="flex flex-col overflow-hidden rounded-3xl bg-white outline outline-1 outline-offset-[-1px] outline-neutral-200"
            >
              <div
                class="relative flex h-64 items-center justify-center bg-gradient-to-br from-rose-100 via-stone-50 to-emerald-50"
              >
                <img
                  v-if="featured.image"
                  :src="featured.image"
                  :alt="featured.title"
                  class="absolute inset-0 h-full w-full object-cover"
                  :style="{ objectPosition: bannerFocus(featured.image, 'wide') }"
                />
                <UiIcon v-else name="sparkles" class="size-12 text-neutral-400" />
                <span class="absolute left-5 top-5 rounded-full bg-white/90 px-3 py-1 text-xs font-medium leading-4 text-neutral-950">
                  Featured center
                </span>
              </div>
              <div class="flex flex-1 flex-col gap-3 p-6">
                <p class="text-xs font-semibold uppercase leading-4 tracking-[3.20px] text-red-600">
                  Center of Excellence
                </p>
                <h3 class="text-2xl font-semibold leading-8 text-neutral-950">{{ featured.title }}</h3>
                <p v-if="featured.card_line || featured.description" class="text-sm leading-6 text-neutral-500">
                  {{ featured.card_line || featured.description }}
                </p>
                <span class="mt-auto inline-flex items-center gap-2 pt-4 text-sm font-medium leading-5 text-red-600">
                  Explore Center
                  <UiIcon name="arrow-up-right" class="size-4" />
                </span>
              </div>
            </Link>

            <div class="flex flex-col gap-4">
              <Link
                v-for="(centre, index) in rest"
                :key="centre.id"
                :href="centre.url"
                class="flex min-h-[132px] overflow-hidden rounded-2xl bg-white outline outline-1 outline-offset-[-1px] outline-neutral-200"
              >
                <span
                  class="flex w-24 shrink-0 items-center justify-center sm:w-28"
                  :class="SIDE_TONES[index % SIDE_TONES.length].strip"
                >
                  <UiIcon :name="centreIcon(centre, index)" class="size-7 text-neutral-500" />
                </span>
                <span class="flex min-w-0 flex-1 flex-col justify-center gap-1 p-5">
                  <strong class="text-lg font-semibold leading-7 text-neutral-950">{{ centre.title }}</strong>
                  <span v-if="centre.card_line || centre.description" class="line-clamp-2 text-sm leading-5 text-neutral-500">
                    {{ centre.card_line || centre.description }}
                  </span>
                  <span class="pt-1 text-sm font-medium leading-5 text-red-600">
                    Explore Center →
                  </span>
                </span>
              </Link>
            </div>
          </div>

          <EmptyState
            v-else
            class="mt-10"
            title="No centres published yet"
            description="Centres added in the admin panel appear here automatically."
          />
        </section>

        <!-- ====================== Looking for specialized care ============ -->
        <section v-if="needTiles.length" class="bg-neutral-50 py-20" aria-labelledby="needs-heading">
          <div class="mx-auto w-full max-w-[1216px] px-4 sm:px-8">
            <p class="text-xs font-semibold uppercase leading-4 tracking-[4.80px] text-red-600">{{ needs.badge }}</p>
            <h2 id="needs-heading" class="mt-3 text-4xl font-semibold leading-10 text-neutral-950 lg:text-5xl lg:leading-[48px]">
              {{ needs.title }}
            </h2>
            <p class="mt-3 text-lg leading-7 text-neutral-500">{{ needs.subtitle }}</p>

            <div class="mt-8 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
              <Link
                v-for="(centre, index) in needTiles"
                :key="centre.id"
                :href="centre.url"
                class="flex flex-col items-start gap-3 rounded-2xl bg-white p-5 outline outline-1 outline-offset-[-1px] outline-neutral-200/70"
              >
                <strong class="text-base font-semibold leading-6 text-neutral-950">{{ centre.title }}</strong>
                <p v-if="centre.description" class="line-clamp-3 text-sm leading-5 text-neutral-500">
                  {{ centre.description }}
                </p>
                <span class="mt-auto inline-flex items-center gap-1 pt-2 text-sm font-medium text-red-600">
                  Explore
                  <UiIcon name="arrow-right" class="size-3.5" />
                </span>
              </Link>
            </div>

            <p class="mt-6 flex items-center gap-2 text-xs leading-4 text-neutral-500">
              <UiIcon name="info" class="size-3.5" />
              This is a navigation tool and does not provide diagnosis or treatment recommendations.
            </p>
          </div>
        </section>

        <!-- ======================== Featured centre spotlight ============= -->
        <section v-if="featured" class="mx-auto w-full max-w-[1216px] px-4 py-20 sm:px-8">
          <div class="grid grid-cols-1 items-center gap-10 lg:grid-cols-2">
            <div class="flex h-80 items-center justify-center overflow-hidden rounded-3xl bg-neutral-100 lg:h-[430px]">
              <img
                v-if="featured.image"
                :src="featured.image"
                :alt="featured.title"
                class="h-full w-full object-cover"
                :style="{ objectPosition: bannerFocus(featured.image, 'hero') }"
              />
              <UiIcon v-else name="image" class="size-12 text-neutral-400" />
            </div>
            <div>
              <p class="text-xs font-semibold uppercase leading-4 tracking-[4.80px] text-red-600">Featured center</p>
              <h2 class="mt-3 text-4xl font-semibold leading-10 text-neutral-950 lg:text-5xl lg:leading-[48px]">
                {{ featured.title }}
              </h2>
              <p v-if="featured.description" class="mt-4 text-lg leading-8 text-neutral-500">
                {{ featured.description }}
              </p>
              <div class="mt-8 border-y border-neutral-200 py-5">
                <p class="flex items-center gap-3 py-2 text-sm leading-5 text-neutral-950">
                  <UiIcon name="users" class="size-4 text-red-600" />Specialist Expertise
                </p>
                <p class="flex items-center gap-3 py-2 text-sm leading-5 text-neutral-950">
                  <UiIcon name="activity" class="size-4 text-red-600" />Advanced Procedures
                </p>
                <p class="flex items-center gap-3 py-2 text-sm leading-5 text-neutral-950">
                  <UiIcon name="heart" class="size-4 text-red-600" />Patient-Centered Care
                </p>
              </div>
              <div class="mt-6 flex flex-wrap items-center gap-3">
                <Link
                  :href="featured.url"
                  class="inline-flex h-10 items-center gap-2 rounded-full bg-red-600 px-4 text-sm font-medium text-white hover:bg-red-700"
                >
                  Explore Center
                  <UiIcon name="arrow-right" class="size-4" />
                </Link>
                <a
                  href="#specialists"
                  class="inline-flex h-10 items-center rounded-full bg-white px-5 text-sm font-medium text-neutral-950 outline outline-1 outline-offset-[-1px] outline-neutral-200 hover:bg-gray-50"
                >
                  Meet Specialists
                </a>
              </div>
            </div>
          </div>
        </section>

        <!-- ======================== Connected journey ===================== -->
        <section class="bg-neutral-50 py-20">
          <div class="mx-auto flex w-full max-w-[1216px] flex-col items-center px-4 text-center sm:px-8">
            <p class="text-xs font-semibold uppercase leading-4 tracking-[4.80px] text-red-600">
              {{ journeyStrip.badge }}
            </p>
            <h2 class="mt-3 max-w-[720px] text-4xl font-semibold leading-10 text-neutral-950 lg:text-5xl lg:leading-[48px]">
              {{ journeyStrip.title }}
            </h2>
            <p class="mt-4 max-w-[640px] text-lg leading-8 text-neutral-500">
              {{ journeyStrip.subtitle }}
            </p>

            <div class="relative mt-14 grid w-full grid-cols-2 gap-8 lg:grid-cols-4">
              <div class="pointer-events-none absolute left-[12%] right-[12%] top-8 hidden h-px bg-neutral-200 lg:block"></div>
              <article v-for="step in journeySteps" :key="step.title" class="relative flex flex-col items-center gap-3">
                <span class="relative z-10 grid size-16 place-items-center rounded-full bg-white shadow-[0px_1px_3px_0px_rgba(0,0,0,0.08)]">
                  <UiIcon :name="step.icon" class="size-6 text-red-600" />
                </span>
                <strong class="text-sm font-semibold leading-5 text-neutral-950">{{ step.title }}</strong>
              </article>
            </div>

            <p class="mt-10 inline-flex items-center gap-2 rounded-full bg-white px-5 py-3 text-sm font-medium text-neutral-950 shadow-[0px_1px_2px_0px_rgba(0,0,0,0.05)]">
              <UiIcon name="heart" class="size-4 text-red-600" />
              One Coordinated Care Experience
            </p>
          </div>
        </section>

        <!-- ======================== Meet the specialists ================== -->
        <section id="specialists" class="mx-auto w-full max-w-[1216px] px-4 py-20 sm:px-8">
          <div class="flex flex-col justify-between gap-4 md:flex-row md:items-end">
            <div>
              <p class="text-xs font-semibold uppercase leading-4 tracking-[4.80px] text-red-600">{{ specialistsBlock.badge }}</p>
              <h2 class="mt-3 text-4xl font-semibold leading-10 text-neutral-950 lg:text-5xl lg:leading-[48px]">
                {{ specialistsBlock.title }}
              </h2>
              <p class="mt-3 text-lg leading-7 text-neutral-500">
                {{ specialistsBlock.subtitle }}
              </p>
            </div>
            <Link href="/find-doctor" class="inline-flex items-center gap-2 text-sm font-medium leading-5 text-neutral-950 hover:text-red-600">
              View All Specialists
              <UiIcon name="arrow-right" class="size-4" />
            </Link>
          </div>

          <div v-if="listedDoctors.length" class="mt-10 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <article
              v-for="doctor in listedDoctors"
              :key="doctor.id"
              class="flex flex-col gap-3 rounded-2xl bg-white p-4 outline outline-1 outline-offset-[-1px] outline-neutral-200"
            >
              <img
                v-if="doctor.image"
                :src="doctor.image"
                :alt="doctor.name"
                loading="lazy"
                class="h-56 w-full rounded-xl bg-neutral-100 object-cover object-top"
              />
              <div v-else class="flex h-56 items-center justify-center rounded-xl bg-neutral-100 text-neutral-400">
                <UiIcon name="user" class="size-16" />
              </div>
              <h3 class="pt-1 text-lg font-semibold leading-7 text-neutral-950">{{ doctor.name }}</h3>
              <p v-if="doctor.specialty || doctor.degree" class="text-sm leading-5 text-neutral-500">
                {{ doctor.specialty || doctor.degree }}
              </p>
              <p v-if="doctor.department?.name" class="text-sm font-semibold leading-5 text-red-600">
                {{ doctor.department.name }}
              </p>
              <p v-if="doctorAvailability(doctor)" class="flex items-center gap-2 text-sm leading-5 text-neutral-500">
                <UiIcon name="calendar" class="size-4" />
                {{ doctorAvailability(doctor) }}
              </p>
              <div class="mt-auto flex items-center justify-center gap-2 pt-3">
                <Link
                  :href="doctor.url"
                  class="inline-flex h-9 flex-1 items-center justify-center rounded-full bg-white text-sm font-medium text-neutral-950 outline outline-1 outline-offset-[-1px] outline-neutral-200 hover:bg-gray-50"
                >
                  View Profile
                </Link>
                <!-- Step 3 for this consultant; was a link to their profile. -->
        <Link
                  :href="`/appointments/book?doctor=${doctor.id}`"
                  class="inline-flex h-9 flex-1 items-center justify-center rounded-full bg-red-600 text-sm font-medium text-white hover:bg-red-700"
                >
                  Book
                </Link>
              </div>
            </article>
          </div>

          <EmptyState
            v-else
            class="mt-10"
            title="No specialists listed yet"
            description="Published doctors appear here as soon as they are assigned."
          />
        </section>

        <!-- ======================== Specialized care & services =========== -->
        <section v-if="listedServices.length" class="bg-neutral-50 py-20">
          <div class="mx-auto w-full max-w-[1216px] px-4 sm:px-8">
            <p class="text-xs font-semibold uppercase leading-4 tracking-[4.80px] text-red-600">{{ servicesBlock.badge }}</p>
            <h2 class="mt-3 text-4xl font-semibold leading-10 text-neutral-950 lg:text-5xl lg:leading-[48px]">
              {{ servicesBlock.title }}
            </h2>
            <p class="mt-3 text-lg leading-7 text-neutral-500">
              {{ servicesBlock.subtitle }}
            </p>

            <div class="mt-10 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
              <article
                v-for="(service, index) in listedServices"
                :key="service.title"
                class="flex flex-col gap-3 rounded-2xl bg-white p-6 outline outline-1 outline-offset-[-1px] outline-neutral-200"
              >
                <UiIcon :name="SERVICE_ICONS[index % SERVICE_ICONS.length]" class="size-6 text-red-600" />
                <h3 class="pt-4 text-xl font-semibold leading-7 text-neutral-950">{{ service.title }}</h3>
                <p v-if="service.body" class="text-sm leading-6 text-neutral-500">{{ service.body }}</p>
                <Link
                  :href="featured?.url || '/find-doctor'"
                  class="mt-auto inline-flex items-center gap-2 pt-4 text-sm font-medium text-red-600"
                >
                  Explore
                  <UiIcon name="arrow-right" class="size-4" />
                </Link>
              </article>
            </div>
          </div>
        </section>

        <!-- ======================== Your journey ========================== -->
        <section v-if="pathItems.length" class="mx-auto w-full max-w-[1216px] px-4 py-20 sm:px-8">
          <p class="text-center text-xs font-semibold uppercase leading-4 tracking-[4.80px] text-red-600">{{ path.badge }}</p>
          <h2 class="mt-3 text-center text-4xl font-semibold leading-10 text-neutral-950 lg:text-5xl lg:leading-[48px]">
            {{ path.title }}
          </h2>

          <div class="mt-14 grid grid-cols-1 gap-8 sm:grid-cols-2 lg:grid-cols-5">
            <article v-for="step in pathItems" :key="step.n || step.title" class="flex flex-col items-center text-center">
              <span class="grid size-10 place-items-center rounded-full bg-red-600 text-sm font-semibold text-white">
                {{ step.n }}
              </span>
              <h3 class="mt-4 text-base font-semibold leading-6 text-neutral-950">{{ step.title }}</h3>
              <p class="mt-2 max-w-[200px] text-sm leading-5 text-neutral-500">{{ step.body }}</p>
            </article>
          </div>
        </section>

        <!-- ======================== FAQ =================================== -->
        <section class="mx-auto w-full max-w-[896px] px-4 pb-16 sm:px-8">
          <p class="text-center text-xs font-semibold uppercase leading-4 tracking-[4.80px] text-red-600">{{ faqsBlock.badge }}</p>
          <h2 class="mt-3 text-center text-4xl font-semibold leading-10 text-neutral-950 lg:text-5xl lg:leading-[48px]">
            {{ faqsBlock.title }}
          </h2>

          <div class="mt-10 rounded-2xl bg-white p-2 outline outline-1 outline-offset-[-1px] outline-neutral-200">
            <div
              v-for="(faq, index) in faqItems"
              :key="faq.title"
              class="p-6"
              :class="index < faqItems.length - 1 ? 'border-b border-neutral-200' : ''"
            >
              <button
                type="button"
                class="flex min-h-11 w-full items-center justify-between gap-4 py-2 text-left"
                :aria-expanded="openFaq === index"
                @click="toggleFaq(index)"
              >
                <span class="text-lg font-semibold leading-7 text-neutral-950">{{ faq.title }}</span>
                <UiIcon :name="openFaq === index ? 'minus' : 'chevron-down'" class="size-5 shrink-0" />
              </button>
              <p v-if="faq.body && openFaq === index" class="max-w-[768px] pt-4 text-base leading-7 text-neutral-500">
                {{ faq.body }}
              </p>
            </div>
          </div>
        </section>

        <!-- ======================== Urgent care =========================== -->
        <section class="mx-auto w-full max-w-[1216px] px-4 pb-10 sm:px-8">
          <div class="flex flex-col justify-between gap-6 rounded-3xl bg-neutral-950 px-8 py-10 md:flex-row md:items-center md:px-12">
            <div>
              <p class="text-xs font-semibold uppercase leading-4 tracking-[4.80px] text-red-600">Urgent care</p>
              <p class="mt-3 text-4xl font-semibold leading-10 text-white">Need Urgent Medical Care?</p>
              <p class="mt-3 text-base leading-6 text-white/70">
                For emergencies, contact AMZ Hospital's emergency service immediately.
              </p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
              <a
                :href="`tel:${hotline}`"
                class="inline-flex h-9 items-center gap-3 rounded-full bg-red-600 px-4 text-sm font-medium text-white hover:bg-red-700"
              >
                Call Emergency
                <UiIcon name="phone" class="size-4" />
              </a>
              <a
                :href="directionsUrl"
                target="_blank"
                rel="noreferrer"
                class="inline-flex h-9 items-center gap-3 rounded-full px-3 text-sm font-medium text-white hover:bg-white/10"
              >
                Get Directions
                <UiIcon name="navigation" class="size-4" />
              </a>
            </div>
          </div>
        </section>

        <!-- ======================== Closing CTA =========================== -->
        <section class="mx-auto w-full max-w-[1216px] px-4 py-10 sm:px-8">
          <div class="flex flex-col items-center rounded-3xl bg-neutral-100 px-8 py-20 text-center">
            <p class="text-xs font-semibold uppercase leading-4 tracking-[4.80px] text-red-600">{{ cta.badge }}</p>
            <h2 class="mt-4 text-4xl font-semibold leading-10 text-neutral-950 md:text-6xl md:leading-[60px]">
              {{ cta.title }}
            </h2>
            <p class="mt-5 max-w-[672px] text-lg leading-7 text-neutral-500">
              {{ cta.subtitle }}
            </p>
            <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
              <a
                :href="cta.primary_button?.url || '#centers'"
                class="inline-flex h-9 items-center gap-3 rounded-full bg-red-600 px-4 text-sm font-medium text-white hover:bg-red-700"
              >
                {{ cta.primary_button?.text || 'Explore Centers' }}
                <UiIcon name="arrow-up-right" class="size-4" />
              </a>
              <Link
                :href="cta.secondary_button?.url || '/appointments/book'"
                class="inline-flex h-9 items-center rounded-full bg-white px-7 text-sm font-medium text-neutral-950 outline outline-1 outline-offset-[-1px] outline-neutral-200 hover:bg-gray-50"
              >
                {{ cta.secondary_button?.text || 'Book Appointment' }}
              </Link>
            </div>
          </div>
        </section>
      </div>
    </div>
  </FrontendLayout>
</template>
