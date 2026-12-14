<script setup>
import { bannerFocus } from '../../Utils/bannerFocus'
import { computed, ref } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import EmptyState from '../../Components/EmptyState.vue'
import UiIcon from '../../Components/UiIcon.vue'
import FrontendLayout from '../../Layouts/FrontendLayout.vue'
import { usePageCopy } from '../../Composables/usePageCopy'

/**
 * A single Center of Excellence.
 *
 * Layout follows the attached single PDF (2-column hero, identity cards,
 * needs, about + facts, specialists, FAQ). Rows come from this centre
 * and any linked department — dump Plastic tiles, Dr. [Name], and
 * “Verified information required” are not frozen.
 */
const props = defineProps({
  centre: { type: Object, default: null },
  others: { type: Array, default: () => [] },
  doctors: { type: Array, default: () => [] },
  services: { type: Array, default: () => [] },
  conditions: { type: Array, default: () => [] },
  department: { type: Object, default: null },
  contact: { type: Object, default: () => ({}) },
  copy: { type: Object, default: () => ({}) },
  identity: { type: Array, default: () => [] },
  faqs: { type: Array, default: () => [] },
})

const { section: chrome } = usePageCopy(() => props.copy)
const heroChrome = computed(() => chrome('hero', { badge: 'Center of Excellence' }))
const identityBlock = computed(() => chrome('identity', {
  badge: 'Center identity',
  title: 'Specialized Expertise, Connected Around You.',
  subtitle: 'A Center of Excellence brings focused specialists, services and supporting capabilities together around a specific area of care.',
  items: [],
}))
const faqChrome = computed(() => chrome('faq', { badge: 'Helpful answers', title: 'Questions About This Center?' }))
const needsChrome = computed(() => chrome('needs', { badge: 'Patient need', title: 'Is This Center Right for You?', subtitle: 'Explore the types of healthcare needs this Center is designed to support.' }))
const aboutChrome = computed(() => chrome('about', { badge: 'Center overview', title: 'About the Center' }))
const specialistsChrome = computed(() => chrome('specialists', { badge: 'Human expertise', title: 'Meet the Specialists Behind the Center', subtitle: 'Explore specialists associated with this Center.' }))
const ctaChrome = computed(() => chrome('cta', {
  badge: 'Your next step',
  title: 'Specialized Care, Designed Around You.',
  subtitle: 'Connect with the right specialist and take the next step in your care.',
  primary_button: { text: 'Book', url: '/appointments/book' },
  secondary_button: { text: 'Meet Specialists', url: '#specialists' },
}))

const title = computed(() => props.centre?.title ?? 'Centre not found')
const lead = computed(() => props.centre?.subline || props.centre?.description || '')
const body = computed(() => props.centre?.body || lead.value)
const listedDoctors = computed(() => props.doctors.slice(0, 4))
const relatedCentres = computed(() =>
  props.others.filter((item) => item.slug !== props.centre?.slug).slice(0, 4),
)
const recommended = computed(() => props.doctors[0] ?? null)

const hotline = computed(() => props.contact?.hotline || '10699')
const hospital = computed(() => props.contact?.hospital || 'AMZ Hospital Ltd.')
const address = computed(() => props.contact?.address || 'Dhaka, Bangladesh')
const directionsUrl = computed(
  () => props.contact?.map_embed || `https://maps.google.com/?q=${encodeURIComponent(hospital.value + ' Dhaka')}`,
)

const openFaq = ref(0)
const aboutExpanded = ref(false)
const toggleFaq = (index) => (openFaq.value = openFaq.value === index ? null : index)

const identity = [
  {
    icon: 'target',
    title: 'Focused Expertise',
    body: 'Care organized around a defined area of patient need.',
  },
  {
    icon: 'users',
    title: 'Specialist Team',
    body: 'Relevant specialists work together across the care journey.',
  },
  {
    icon: 'sparkles',
    title: 'Advanced Care',
    body: 'Specialized services and capabilities brought connected care.',
  },
  {
    icon: 'layers',
    title: 'Coordinated Journey',
    body: 'Your next step is easier to understand and navigate.',
  },
]

const identityItems = computed(() => (props.identity.length ? props.identity : (identityBlock.value.items.length ? identityBlock.value.items : [])))

const CONDITION_ICONS = ['layers', 'sparkles', 'clock', 'refresh', 'activity', 'shield']

const snapshotRows = computed(() => {
  if (!props.centre) return []
  const rows = [{ label: 'Specialized Focus', value: props.centre.title }]
  if (props.department?.name) {
    rows.push({ label: 'Related Departments', value: props.department.name })
  }
  if (props.doctors.length) {
    const count = props.doctors.length
    rows.push({ label: 'Specialist Team', value: count === 1 ? '1 specialist' : `${count} specialists` })
  }
  rows.push({ label: 'Care Type', value: 'Specialized care' })
  return rows
})

const fallbackFaqs = computed(() => [
  {
    title: 'What does this Center specialize in?',
    body:
      lead.value ||
      `${title.value} brings focused expertise, specialized services and coordinated patient support together around each person's care needs.`,
  },
  {
    title: 'Which specialists work here?',
    body: listedDoctors.value.length
      ? `Published specialist profiles include ${listedDoctors.value.map((doctor) => doctor.name).join(', ')}.`
      : 'Use Find a Doctor to explore specialists associated with this Center.',
  },
  {
    title: 'What services are available?',
    body: props.services.length
      ? `Published services include ${props.services.map((item) => item.title).join(', ')}.`
      : 'A specialist can help you understand which services are appropriate for your next step.',
  },
  {
    title: 'How can I book an appointment?',
    body: 'Choose a specialist profile and continue through the booking journey, or call the hospital hotline for support.',
  },
  {
    title: 'Where is the Center located?',
    body: `Care is delivered at ${hospital.value}, ${address.value}.`,
  },
])

const faqItems = computed(() => (props.faqs.length ? props.faqs : []))

const needChips = computed(() => {
  if (props.conditions.length) {
    return props.conditions.slice(0, 6).map((item) => item.title)
  }
  return ['I need a consultation']
})

function doctorAvailability(doctor) {
  if (doctor.available === true) return 'Appointments open'
  if (doctor.available === false) return 'See profile for schedule'
  return null
}

function scrollTo(id) {
  document.querySelector(id)?.scrollIntoView({ behavior: 'smooth', block: 'start' })
}
</script>

<template>
  <Head :title="`${title} | AMZ Hospital`">
    <link rel="preconnect" href="https://fonts.bunny.net" />
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600" rel="stylesheet" />
  </Head>

  <FrontendLayout>
    <div class="bg-white text-neutral-950 antialiased" style="font-family: Inter, ui-sans-serif, system-ui, sans-serif">
      <div>
        <template v-if="!centre">
          <div class="mx-auto w-full max-w-[1216px] px-4 py-12 sm:px-8">
            <nav class="flex items-center gap-2 text-sm leading-5 text-neutral-500" aria-label="Breadcrumb">
              <Link href="/" class="hover:text-neutral-950">Home</Link>
              <UiIcon name="chevron-right" class="size-4" />
              <Link href="/centers-of-excellence" class="hover:text-neutral-950">Centers of Excellence</Link>
            </nav>
            <h1 class="mt-8 text-4xl font-semibold leading-10 text-neutral-950 md:text-5xl md:leading-[48px]">
              We could not find that centre.
            </h1>
            <p class="mt-4 max-w-[576px] text-lg leading-8 text-neutral-500">
              It may have been renamed or unpublished.
            </p>
            <Link
              href="/centers-of-excellence"
              class="mt-6 inline-flex h-12 items-center justify-center rounded-full bg-red-600 px-6 text-sm font-medium text-white hover:bg-red-700"
            >
              All centres
            </Link>
          </div>
        </template>

        <template v-else>
          <!-- ============================== Hero ========================= -->
          <section class="mx-auto w-full max-w-[1216px] px-4 py-10 sm:px-8" aria-labelledby="centre-page-title">
            <nav class="flex flex-wrap items-center gap-2 pb-8 text-xs leading-4 text-neutral-500" aria-label="Breadcrumb">
              <Link href="/" class="hover:text-neutral-950">Home</Link>
              <UiIcon name="chevron-right" class="size-3" />
              <Link href="/centers-of-excellence" class="hover:text-neutral-950">Centers of Excellence</Link>
              <UiIcon name="chevron-right" class="size-3" />
              <span class="font-medium text-neutral-950">{{ centre.title }}</span>
            </nav>

            <div class="grid grid-cols-1 items-start gap-8 lg:grid-cols-2 lg:gap-10">
              <div class="flex flex-col gap-6">
                <p class="text-xs font-semibold uppercase leading-4 tracking-[4.80px] text-red-600">
                  {{ heroChrome.badge }}
                </p>
                <h1
                  id="centre-page-title"
                  class="max-w-[620px] text-4xl font-semibold leading-10 text-neutral-950 sm:text-6xl sm:leading-[60px]"
                >
                  {{ centre.title }}
                </h1>
                <p v-if="lead" class="max-w-[510px] text-lg leading-8 text-neutral-500">{{ lead }}</p>
                <div class="flex flex-wrap items-center gap-6 pt-2">
                  <span class="inline-flex items-center gap-2 text-xs leading-4 text-neutral-500">
                    <UiIcon name="target" class="size-4 text-red-600" />Specialized Expertise
                  </span>
                  <span class="inline-flex items-center gap-2 text-xs leading-4 text-neutral-500">
                    <UiIcon name="users" class="size-4 text-red-600" />Experienced Specialists
                  </span>
                  <span class="inline-flex items-center gap-2 text-xs leading-4 text-neutral-500">
                    <UiIcon name="heart" class="size-4 text-red-600" />Coordinated Care
                  </span>
                </div>
              </div>

              <div class="relative h-80 overflow-hidden rounded-3xl bg-gradient-to-br from-emerald-50 via-white to-rose-50 lg:h-[430px]">
                <img
                  v-if="centre.image"
                  :src="centre.image"
                  :alt="centre.title"
                  class="h-full w-full object-cover"
                  :style="{ objectPosition: bannerFocus(centre.image, 'hero') }"
                />
                <div v-else class="flex h-full items-center justify-center">
                  <span class="grid size-28 place-items-center rounded-full bg-white/70 outline outline-8 outline-white/80">
                    <UiIcon name="stethoscope" class="size-12 text-neutral-400" />
                  </span>
                </div>
                <div class="absolute bottom-6 left-6 rounded-2xl bg-white/95 p-5 shadow-lg">
                  <p class="text-xs font-semibold uppercase leading-4 tracking-[3.84px] text-red-600">
                    Specialized care
                  </p>
                  <div class="mt-3 flex items-center gap-5 text-sm font-medium leading-5 text-neutral-950">
                    <span>Consultation</span>
                    <span>Treatment</span>
                    <span>Follow-up</span>
                  </div>
                </div>
              </div>
            </div>
          </section>

          <!-- ======================== Center identity ==================== -->
          <section v-if="identityItems.length" class="bg-neutral-50 py-20">
            <div class="mx-auto w-full max-w-[1216px] px-4 sm:px-8">
              <p class="text-xs font-semibold uppercase leading-4 tracking-[4.80px] text-red-600">{{ identityBlock.badge }}</p>
              <h2 class="mt-3 max-w-[780px] text-4xl font-semibold leading-10 text-neutral-950 lg:text-5xl lg:leading-[48px]">
                {{ identityBlock.title }}
              </h2>
              <p class="mt-4 max-w-[640px] text-lg leading-8 text-neutral-500">
                {{ identityBlock.subtitle }}
              </p>

              <div class="mt-10 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <article
                  v-for="item in identityItems"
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

          <!-- ======================== Is this center right =============== -->
          <section v-if="conditions.length" class="mx-auto w-full max-w-[1216px] px-4 py-20 sm:px-8">
            <p class="text-xs font-semibold uppercase leading-4 tracking-[4.80px] text-red-600">{{ needsChrome.badge }}</p>
            <h2 class="mt-3 text-4xl font-semibold leading-10 text-neutral-950 lg:text-5xl lg:leading-[48px]">
              {{ needsChrome.title }}
            </h2>
            <p class="mt-3 text-lg leading-8 text-neutral-500">
              {{ needsChrome.subtitle }}
            </p>

            <div class="mt-10 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
              <article
                v-for="(condition, index) in conditions"
                :key="condition.title"
                class="flex flex-col gap-3 rounded-2xl bg-white p-6 outline outline-1 outline-offset-[-1px] outline-neutral-200"
              >
                <UiIcon :name="CONDITION_ICONS[index % CONDITION_ICONS.length]" class="size-6 text-red-600" />
                <h3 class="pt-4 text-xl font-semibold leading-7 text-neutral-950">{{ condition.title }}</h3>
                <p v-if="condition.body" class="text-sm leading-6 text-neutral-500">{{ condition.body }}</p>
                <Link href="/find-doctor" class="mt-auto inline-flex items-center gap-2 pt-4 text-sm font-medium text-red-600">
                  Explore
                  <UiIcon name="arrow-up-right" class="size-4" />
                </Link>
              </article>
            </div>

            <p class="mt-8 text-xs leading-4 text-neutral-500">
              This information is provided for general guidance and does not replace professional medical advice.
            </p>
          </section>

          <!-- ======================== About + quick facts ================ -->
          <section class="bg-neutral-50 py-20">
            <div class="mx-auto grid w-full max-w-[1216px] grid-cols-1 items-start gap-10 px-4 sm:px-8 lg:grid-cols-[1fr_minmax(280px,420px)]">
              <div>
                <p class="text-xs font-semibold uppercase leading-4 tracking-[4.80px] text-red-600">{{ aboutChrome.badge }}</p>
                <h2 class="mt-3 text-4xl font-semibold leading-10 text-neutral-950 lg:text-5xl lg:leading-[48px]">
                  {{ aboutChrome.title }}
                </h2>
                <p
                  v-if="body"
                  class="mt-6 max-w-[640px] whitespace-pre-line text-lg leading-8 text-neutral-500"
                  :class="aboutExpanded ? '' : 'line-clamp-4'"
                >
                  {{ body }}
                </p>
                <button
                  v-if="body && body.length > 180"
                  type="button"
                  class="mt-4 inline-flex items-center gap-2 text-sm font-medium text-red-600"
                  @click="aboutExpanded = !aboutExpanded"
                >
                  {{ aboutExpanded ? 'Read Less' : 'Read More' }}
                  <UiIcon name="arrow-right" class="size-4" />
                </button>
              </div>

              <aside class="rounded-2xl bg-white p-8 outline outline-1 outline-offset-[-1px] outline-neutral-200">
                <p class="text-xs font-normal uppercase leading-4 tracking-[4px] text-neutral-500">Quick facts</p>
                <dl class="mt-6">
                  <div
                    v-for="(row, index) in snapshotRows"
                    :key="row.label"
                    class="flex items-start justify-between gap-4 py-4"
                    :class="index < snapshotRows.length - 1 ? 'border-b border-neutral-200' : ''"
                  >
                    <dt class="text-base leading-6 text-neutral-500">{{ row.label }}</dt>
                    <dd class="text-right text-base font-medium leading-6 text-neutral-950">{{ row.value }}</dd>
                  </div>
                </dl>
              </aside>
            </div>
          </section>

          <!-- ======================== Looking for specialized care ======= -->
          <section v-if="relatedCentres.length" class="mx-auto w-full max-w-[1216px] px-4 py-20 sm:px-8">
            <p class="text-xs font-semibold uppercase leading-4 tracking-[4.80px] text-red-600">Patient-first discovery</p>
            <h2 class="mt-3 text-4xl font-semibold leading-10 text-neutral-950 lg:text-5xl lg:leading-[48px]">
              Other Centers of Excellence
            </h2>
            <p class="mt-3 text-lg leading-7 text-neutral-500">Start with what you need help with.</p>

            <div class="mt-8 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
              <Link
                v-for="other in relatedCentres"
                :key="other.id"
                :href="other.url"
                class="flex flex-col items-start gap-3 rounded-2xl bg-white p-5 outline outline-1 outline-offset-[-1px] outline-neutral-200"
              >
                <UiIcon name="sparkles" class="size-5 text-red-600" />
                <strong class="text-base font-semibold leading-6 text-neutral-950">{{ other.title }}</strong>
                <p v-if="other.description" class="line-clamp-3 text-sm leading-5 text-neutral-500">
                  {{ other.description }}
                </p>
                <span class="mt-auto inline-flex items-center gap-1 pt-2 text-sm font-medium text-red-600">
                  Explore
                  <UiIcon name="arrow-up-right" class="size-3.5" />
                </span>
              </Link>
            </div>

            <p class="mt-6 text-xs leading-4 text-neutral-500">
              This is a navigation tool and does not provide diagnosis or treatment recommendations.
            </p>
          </section>

          <!-- ======================== Specialists ======================== -->
          <section id="specialists" class="mx-auto w-full max-w-[1216px] px-4 py-20 sm:px-8">
            <div>
              <p class="text-xs font-semibold uppercase leading-4 tracking-[4.80px] text-red-600">{{ specialistsChrome.badge }}</p>
              <h2 class="mt-3 text-4xl font-semibold leading-10 text-neutral-950 lg:text-5xl lg:leading-[48px]">
                {{ specialistsChrome.title }}
              </h2>
              <p class="mt-3 text-lg leading-7 text-neutral-500">
                {{ specialistsChrome.subtitle }}
              </p>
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
                <p v-if="doctor.department?.name || centre.title" class="text-sm font-semibold leading-5 text-red-600">
                  {{ doctor.department?.name || centre.title }}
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
                    Book Appointment
                  </Link>
                </div>
              </article>
            </div>

            <EmptyState
              v-else
              class="mt-10"
              title="No specialists listed yet"
              description="Doctors associated with this centre appear here as soon as they are published."
            />

            <div class="mt-8 flex justify-center">
              <Link href="/find-doctor" class="inline-flex items-center gap-2 text-sm font-medium text-red-600">
                View All Specialists
                <UiIcon name="arrow-up-right" class="size-4" />
              </Link>
            </div>
          </section>

          <!-- ======================== Not sure which specialist ========== -->
          <section class="bg-neutral-50 py-20">
            <div class="mx-auto grid w-full max-w-[1216px] grid-cols-1 items-start gap-8 px-4 sm:px-8 lg:grid-cols-[1fr_minmax(280px,420px)]">
              <div>
                <p class="text-xs font-semibold uppercase leading-4 tracking-[4.80px] text-red-600">Patient guidance</p>
                <h2 class="mt-3 max-w-[520px] text-4xl font-semibold leading-10 text-neutral-950 lg:text-5xl lg:leading-[48px]">
                  Not Sure Which Specialist to Choose?
                </h2>
                <p class="mt-4 max-w-[480px] text-lg leading-8 text-neutral-500">
                  Start with what you need help with and explore relevant specialists.
                </p>
                <div class="mt-8 flex flex-wrap gap-2">
                  <button
                    v-for="chip in needChips"
                    :key="chip"
                    type="button"
                    class="h-9 rounded-md bg-white px-4 text-sm font-medium leading-5 text-neutral-950 outline outline-1 outline-offset-[-1px] outline-neutral-200 hover:bg-gray-50"
                    @click="scrollTo('#specialists')"
                  >
                    {{ chip }}
                  </button>
                </div>
              </div>

              <aside class="rounded-2xl bg-white p-8 outline outline-1 outline-offset-[-1px] outline-neutral-200">
                <p class="text-xs font-semibold uppercase leading-4 tracking-[3.20px] text-red-600">
                  Recommended next step
                </p>
                <h3 class="mt-4 text-xl font-semibold leading-7 text-neutral-950">
                  {{ recommended ? recommended.name : 'Explore relevant specialists' }}
                </h3>
                <p class="mt-2 text-sm leading-6 text-neutral-500">
                  {{
                    recommended
                      ? [recommended.specialty, recommended.department?.name].filter(Boolean).join(' · ') || centre.title
                      : 'Your selected starting point.'
                  }}
                </p>
                <Link
                  :href="recommended?.url || '/find-doctor'"
                  class="mt-6 inline-flex h-9 items-center gap-2 rounded-full bg-white px-4 text-sm font-medium text-neutral-950 outline outline-1 outline-offset-[-1px] outline-neutral-200 hover:bg-gray-50"
                >
                  {{ recommended ? 'View Profile' : 'Explore Relevant Specialists' }}
                  <UiIcon name="arrow-up-right" class="size-4" />
                </Link>
                <p class="mt-6 text-xs leading-4 text-neutral-500">
                  This is a navigation tool only and does not diagnose or recommend treatment.
                </p>
              </aside>
            </div>
          </section>

          <!-- ======================== FAQ ================================ -->
          <section v-if="faqItems.length" class="mx-auto w-full max-w-[896px] px-4 py-20 sm:px-8">
            <p class="text-center text-xs font-semibold uppercase leading-4 tracking-[4.80px] text-red-600">{{ faqChrome.badge }}</p>
            <h2 class="mt-3 text-center text-4xl font-semibold leading-10 text-neutral-950 lg:text-5xl lg:leading-[48px]">
              {{ faqChrome.title }}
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

          <!-- ======================== Urgent care ======================== -->
          <section class="mx-auto w-full max-w-[1216px] px-4 pb-10 sm:px-8">
            <div class="flex flex-col justify-between gap-6 rounded-3xl bg-neutral-950 px-8 py-10 md:flex-row md:items-center md:px-12">
              <div>
                <p class="text-xs font-semibold uppercase leading-4 tracking-[4.80px] text-red-600">Urgent care</p>
                <p class="mt-3 text-4xl font-semibold leading-10 text-white">Need Urgent Medical Care?</p>
                <p class="mt-3 text-base leading-6 text-white/70">
                  For severe or sudden symptoms, seek immediate emergency medical care.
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

          <!-- ======================== Closing CTA ======================== -->
          <section class="mx-auto w-full max-w-[1216px] px-4 py-10 sm:px-8">
            <div class="flex flex-col items-center rounded-3xl bg-neutral-100 px-8 py-20 text-center">
              <p class="text-xs font-semibold uppercase leading-4 tracking-[4.80px] text-red-600">{{ ctaChrome.badge }}</p>
              <h2 class="mt-4 max-w-[720px] text-4xl font-semibold leading-10 text-neutral-950 md:text-6xl md:leading-[60px]">
                {{ ctaChrome.title }}
              </h2>
              <p class="mt-5 max-w-[672px] text-lg leading-7 text-neutral-500">
                {{ ctaChrome.subtitle }}
              </p>
              <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
                <Link
                  :href="ctaChrome.primary_button?.url || '/appointments/book'"
                  class="inline-flex h-9 items-center gap-3 rounded-full bg-red-600 px-4 text-sm font-medium text-white hover:bg-red-700"
                >
                  {{ ctaChrome.primary_button?.text || 'Book' }}
                  <UiIcon name="arrow-up-right" class="size-4" />
                </Link>
                <a
                  :href="ctaChrome.secondary_button?.url || '#specialists'"
                  class="inline-flex h-9 items-center rounded-full bg-white px-7 text-sm font-medium text-neutral-950 outline outline-1 outline-offset-[-1px] outline-neutral-200 hover:bg-gray-50"
                >
                  {{ ctaChrome.secondary_button?.text || 'Meet Specialists' }}
                </a>
              </div>
            </div>
          </section>
        </template>
      </div>
    </div>
  </FrontendLayout>
</template>
