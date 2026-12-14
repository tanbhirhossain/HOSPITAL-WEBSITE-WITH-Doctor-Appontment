<script setup>
import { bannerFocus } from '../../Utils/bannerFocus'
import { computed, ref } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import EmptyState from '../../Components/EmptyState.vue'
import UiIcon from '../../Components/UiIcon.vue'
import FrontendLayout from '../../Layouts/FrontendLayout.vue'

/**
 * A single department page.
 *
 * Layout matches the Figma department-single frame. Copy, doctors,
 * conditions, services, FAQs and related cards come from CMS — dump
 * Cardiology / Dr. [Name] / "Verified info required" tiles are not frozen.
 */
const props = defineProps({
  department: { type: Object, default: null },
  doctors: { type: Array, default: () => [] },
  services: { type: Array, default: () => [] },
  conditions: { type: Array, default: () => [] },
  technology: { type: Array, default: () => [] },
  packages: { type: Array, default: () => [] },
  faqs: { type: Array, default: () => [] },
  related: { type: Array, default: () => [] },
  centres: { type: Array, default: () => [] },
  articles: { type: Array, default: () => [] },
  sections: { type: Object, default: () => ({}) },
  suggestions: { type: Array, default: () => [] },
  contact: { type: Object, default: () => ({}) },
})

const hero = computed(() => props.sections?.hero ?? null)
const cta = computed(() => props.sections?.bottom_cta ?? null)

const title = computed(() => props.department?.name ?? 'Department not found')

const headline = computed(
  () => hero.value?.title || props.department?.name || 'Department',
)

const lead = computed(() => hero.value?.subtitle || props.department?.description || '')

const hotline = computed(() => props.contact?.hotline || '10699')
const hospital = computed(() => props.contact?.hospital || 'AMZ Hospital Ltd.')
const address = computed(() => props.contact?.address || 'Dhaka, Bangladesh')
const hours = computed(() => props.contact?.hours || '')
const mapEmbed = computed(() => props.contact?.map_embed || '')
const directionsUrl = computed(
  () => mapEmbed.value || `https://maps.google.com/?q=${encodeURIComponent(hospital.value + ' Dhaka')}`,
)

const fallbackFaqs = computed(() => [
  {
    title: 'What conditions does this department treat?',
    body: `${title.value} may support evaluation and care planning for related concerns. A specialist can help determine the appropriate next step.`,
  },
  {
    title: 'Which specialist should I see?',
    body: 'Our Find a Doctor directory can help you explore relevant specialists and profiles.',
  },
  {
    title: 'How do I book an appointment?',
    body: 'Choose a doctor and use the booking journey, or call the hospital hotline for support.',
  },
  {
    title: 'What should I bring to my visit?',
    body: 'Bring relevant reports, medication lists, identification, and your appointment confirmation.',
  },
  {
    title: 'Where is the department located?',
    body: `The ${title.value} department is available at ${hospital.value}, Dhaka, Bangladesh.`,
  },
  {
    title: 'What tests may be recommended?',
    body: 'Tests depend on your consultation. A specialist will advise what is appropriate.',
  },
])

const questions = computed(() => (props.faqs.length ? props.faqs : fallbackFaqs.value))

const openFaq = ref(0)
const aboutExpanded = ref(false)
const toggleFaq = (index) => (openFaq.value = openFaq.value === index ? null : index)

const specialistsLabel = computed(() => {
  const count = props.doctors.length
  if (count === 0) return 'Available profiles'
  return count === 1 ? '1 specialist' : `${count} specialists`
})

const relatedServicesLabel = computed(() => {
  if (!props.services.length) return null
  return `${props.services.length} published`
})

const snapshotRows = computed(() => {
  const rows = [
    { label: 'Specialty', value: props.department?.name },
    { label: 'Care Type', value: 'Specialist care' },
  ]
  if (relatedServicesLabel.value) {
    rows.push({ label: 'Related Services', value: relatedServicesLabel.value })
  }
  rows.push({ label: 'Specialists', value: specialistsLabel.value })
  return rows
})

const locationRows = computed(() => {
  const rows = [
    { label: 'Department', value: props.department?.name },
    { label: 'Hospital', value: hospital.value },
    { label: 'Address', value: address.value },
  ]
  if (hotline.value) rows.push({ label: 'Contact', value: hotline.value })
  if (hours.value) rows.push({ label: 'Hours', value: hours.value })
  return rows
})

const techItems = computed(() => props.technology.slice(0, 6))

const recommended = computed(() => props.doctors.slice(0, 3))
const relatedCentres = computed(() => props.centres.slice(0, 2))

const CONDITION_ICONS = ['heart', 'activity', 'waves', 'heart-pulse', 'clipboard', 'target']
const SERVICE_ICONS = ['heart', 'activity', 'scan', 'clipboard', 'image', 'flask']

const expectations = [
  { icon: 'search', title: 'Choose Your Specialist', body: 'See profiles and chamber times for this department.' },
  { icon: 'calendar', title: 'Book Your Appointment', body: 'Book online, or call 10699 for a serial.' },
  { icon: 'stethoscope', title: 'Consultation & Evaluation', body: 'Share your problem; tests may be advised.' },
  { icon: 'waves', title: 'Follow-up Care', body: 'Continue your plan, with reports kept together at AMZ.' },
]

const checklist = [
  'Old prescriptions and reports',
  'List of medicines you take now',
  'X-ray, CT or MRI films / CDs',
  'NID or birth certificate',
  'Appointment SMS',
  'Come 15 minutes early',
]

function scrollTo(id) {
  document.querySelector(id)?.scrollIntoView({ behavior: 'smooth', block: 'start' })
}

function doctorAvailability(doctor) {
  if (doctor.available === true) return 'Availability: Appointments open'
  if (doctor.available === false) return 'Availability: See profile for schedule'
  return null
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
        <template v-if="!department">
          <div class="mx-auto w-full max-w-[1280px] px-5 py-12 md:px-20">
            <nav class="flex items-center gap-2 text-sm leading-5 text-neutral-500" aria-label="Breadcrumb">
              <Link href="/" class="hover:text-neutral-950">Home</Link>
              <UiIcon name="chevron-right" class="size-4" />
              <Link href="/departments" class="hover:text-neutral-950">Departments</Link>
              <UiIcon name="chevron-right" class="size-4" />
              <span class="font-medium text-neutral-950">Not found</span>
            </nav>

            <h1 class="mt-8 text-4xl font-semibold leading-10 text-neutral-950 md:text-5xl md:leading-[48px]">
              We could not find that department.
            </h1>
            <p class="mt-4 max-w-[576px] text-lg leading-8 text-neutral-500">
              It may have been renamed or unpublished. Browse the departments below, or start from the full list.
            </p>
            <Link
              href="/departments"
              class="mt-6 inline-flex h-12 items-center justify-center rounded-full bg-red-600 px-6 text-sm font-medium text-white hover:bg-red-700"
            >
              All departments
            </Link>

            <section v-if="suggestions.length" class="mt-16">
              <h2 class="text-3xl font-semibold leading-10 text-neutral-950">Popular departments</h2>
              <div class="mt-6 grid grid-cols-1 gap-4 md:grid-cols-3">
                <Link
                  v-for="suggestion in suggestions"
                  :key="suggestion.id"
                  :href="suggestion.url"
                  class="rounded-2xl bg-white p-6 outline outline-1 outline-offset-[-1px] outline-neutral-200"
                >
                  <h3 class="text-xl font-semibold leading-7 text-neutral-950">{{ suggestion.name }}</h3>
                  <p v-if="suggestion.description" class="mt-2 text-base leading-6 text-neutral-500">
                    {{ suggestion.description }}
                  </p>
                </Link>
              </div>
            </section>
          </div>
        </template>

        <template v-else>
          <!-- 01 ---------------------------------------- Hero ------------- -->
          <section class="border-b border-neutral-200 px-5 py-12 md:px-20">
            <div class="mx-auto flex w-full max-w-[1280px] flex-col gap-8">
              <nav class="flex items-center gap-2 text-sm leading-5 text-neutral-500" aria-label="Breadcrumb">
                <Link href="/" class="hover:text-neutral-950">Home</Link>
                <UiIcon name="chevron-right" class="size-4" />
                <Link href="/departments" class="hover:text-neutral-950">Departments</Link>
                <UiIcon name="chevron-right" class="size-4" />
                <span class="font-medium text-neutral-950">{{ department.name }}</span>
              </nav>

              <div class="grid grid-cols-1 items-start gap-10 lg:grid-cols-2">
                <div class="flex flex-col gap-6">
                  <p class="text-xs font-semibold uppercase leading-4 tracking-[5.60px] text-red-600">
                    {{ hero?.badge || 'AMZ MEDICAL DEPARTMENT' }}
                  </p>
                  <div class="flex flex-col gap-4">
                    <p class="text-sm font-semibold uppercase leading-5 tracking-[4.48px] text-neutral-500">
                      {{ department.name }}
                    </p>
                    <h1 class="max-w-[576px] text-4xl font-semibold leading-10 text-neutral-950 md:text-6xl md:leading-[59px]">
                      {{ headline }}
                    </h1>
                  </div>
                  <p v-if="lead" class="max-w-[512px] text-lg leading-8 text-neutral-500">{{ lead }}</p>

                  <div class="flex flex-wrap items-center gap-3">
                    <Link
                      href="/appointments/book"
                      class="inline-flex h-12 items-center gap-4 rounded-full bg-red-600 px-5 text-sm font-medium leading-5 text-white shadow-[0px_1px_2px_0px_rgba(0,0,0,0.05)] hover:bg-red-700"
                    >
                      Book Appointment
                      <UiIcon name="arrow-up-right" class="size-4" />
                    </Link>
                    <a
                      href="#specialists"
                      class="inline-flex h-12 items-center rounded-full bg-white px-6 text-sm font-medium leading-5 text-neutral-950 shadow-[0px_1px_2px_0px_rgba(0,0,0,0.05)] outline outline-1 outline-offset-[-1px] outline-neutral-200 hover:bg-gray-50"
                    >
                      Meet Our Specialists
                    </a>
                  </div>

                  <div class="flex flex-wrap items-center gap-6 pt-3">
                    <span class="inline-flex items-center gap-2 pr-8 text-sm leading-5 text-neutral-500">
                      <UiIcon name="users" class="size-4" />
                      <span>Experienced<br />Specialists</span>
                    </span>
                    <span class="inline-flex items-center gap-2 pr-8 text-sm leading-5 text-neutral-500">
                      <UiIcon name="scan" class="size-4" />
                      <span>Tests<br />In-house</span>
                    </span>
                    <span class="inline-flex items-center gap-2 text-sm leading-5 text-neutral-500">
                      <UiIcon name="heart" class="size-4" />
                      <span>Patient-Centered<br />Care</span>
                    </span>
                  </div>
                </div>

                <div class="relative h-80 overflow-hidden rounded-3xl bg-neutral-100 lg:h-[430px]">
                  <img
                    :src="department.image || hero?.image || '/assets/images/pages/department-consultation.jpg'"
                    :alt="department.name"
                    class="h-full w-full object-cover"
                    :style="{ objectPosition: bannerFocus(department.image || hero?.image, 'hero') }"
                  />
                  <div class="absolute left-10 top-14 flex size-36 items-center justify-center rounded-full bg-white/30 outline outline-8 outline-offset-[-8px] outline-white/80 md:size-44">
                    <UiIcon name="heart" class="size-16 text-white md:size-20" />
                  </div>
                  <div class="absolute bottom-6 left-6 rounded-2xl bg-white/95 p-5 shadow-lg">
                    <p class="text-xs font-semibold uppercase leading-4 tracking-[3.84px] text-red-600">
                      {{ department.name }} Care
                    </p>
                    <div class="mt-3 flex items-center gap-5 text-sm font-medium leading-5 text-neutral-950">
                      <span>Diagnosis</span>
                      <span>Treatment</span>
                      <span>Follow-up</span>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </section>

          <!-- 02 ----------------------------------- Action bar ------------->
          <div class="border-b border-neutral-200 bg-neutral-100 px-5 py-5 md:px-20">
            <div class="mx-auto flex w-full max-w-[1280px] flex-wrap items-center justify-between gap-3">
              <div class="flex flex-wrap items-center gap-3">
                <Link
                  href="/find-doctor"
                  class="inline-flex h-9 items-center gap-4 rounded-full bg-white px-3 text-sm font-medium leading-5 text-neutral-950 shadow-[0px_1px_2px_0px_rgba(0,0,0,0.05)] outline outline-1 outline-offset-[-1px] outline-neutral-200 hover:bg-gray-50"
                >
                  <UiIcon name="search" class="size-4" />
                  Find a Specialist
                </Link>
                <button
                  type="button"
                  class="inline-flex h-9 items-center gap-4 rounded-full bg-white px-3 text-sm font-medium leading-5 text-neutral-950 shadow-[0px_1px_2px_0px_rgba(0,0,0,0.05)] outline outline-1 outline-offset-[-1px] outline-neutral-200 hover:bg-gray-50"
                  @click="scrollTo('#services')"
                >
                  <UiIcon name="plus" class="size-4" />
                  Explore Services
                </button>
                <button
                  type="button"
                  class="inline-flex h-9 items-center gap-4 rounded-full bg-white px-3 text-sm font-medium leading-5 text-neutral-950 shadow-[0px_1px_2px_0px_rgba(0,0,0,0.05)] outline outline-1 outline-offset-[-1px] outline-neutral-200 hover:bg-gray-50"
                  @click="scrollTo('#specialists')"
                >
                  <UiIcon name="calendar" class="size-4" />
                  View Schedule
                </button>
              </div>
              <Link
                href="/appointments/book"
                class="inline-flex h-9 items-center gap-4 rounded-full bg-red-600 px-3 text-sm font-medium leading-5 text-neutral-950 shadow-[0px_1px_2px_0px_rgba(0,0,0,0.05)] hover:bg-red-700 hover:text-white"
              >
                Book Appointment
                <UiIcon name="arrow-up-right" class="size-4" />
              </Link>
            </div>
          </div>

          <!-- 03 ---------------------- Is this the right department -------->
          <section v-if="conditions.length" id="conditions" class="px-5 py-24 md:px-20">
            <div class="mx-auto w-full max-w-[1280px]">
              <p class="text-xs font-semibold uppercase leading-4 tracking-[4.80px] text-red-600">START WITH YOUR NEED</p>
              <h2 class="mt-3 max-w-[595px] text-4xl font-semibold leading-10 text-neutral-950 md:text-5xl md:leading-[48px]">
                Is This the Right Department for You?
              </h2>
              <p class="mt-4 max-w-[930px] text-lg leading-8 text-neutral-500">
                If you have any of these problems, this department is a good place to start.
              </p>

              <div class="mt-10 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <article
                  v-for="(condition, index) in conditions"
                  :key="condition.title"
                  class="flex flex-col gap-4 rounded-2xl bg-white p-6 outline outline-1 outline-offset-[-1px] outline-neutral-200"
                >
                  <UiIcon :name="CONDITION_ICONS[index % CONDITION_ICONS.length]" class="size-6 text-red-600" />
                  <h3 class="pt-6 text-xl font-semibold leading-7 text-neutral-950">{{ condition.title }}</h3>
                  <p v-if="condition.body" class="text-sm leading-6 text-neutral-500">{{ condition.body }}</p>
                  <Link
                    href="/find-doctor"
                    class="mt-auto inline-flex items-center justify-center gap-3 pt-6 text-sm font-medium leading-5 text-red-600"
                  >
                    Learn More
                    <UiIcon name="arrow-up-right" class="size-4" />
                  </Link>
                </article>
              </div>

              <p class="mt-10 flex items-center gap-2 text-sm leading-5 text-neutral-500">
                <UiIcon name="info" class="size-4" />
                This information is for general guidance and does not replace professional medical advice.
              </p>
            </div>
          </section>

          <!-- 04 ----------------------------- About + snapshot ------------->
          <section class="bg-neutral-100 px-5 py-24 md:px-20">
            <div class="mx-auto grid w-full max-w-[1280px] grid-cols-1 items-start gap-10 lg:grid-cols-[1fr_minmax(280px,505px)]">
              <div>
                <p class="text-xs font-semibold uppercase leading-4 tracking-[4.80px] text-red-600">A CLEARER NEXT STEP</p>
                <h2 class="mt-3 text-4xl font-semibold leading-10 text-neutral-950 md:text-5xl md:leading-[48px]">
                  About {{ department.name }}
                </h2>
                <p
                  v-if="lead"
                  class="mt-6 max-w-[672px] text-lg leading-8 text-neutral-500"
                  :class="aboutExpanded ? '' : 'line-clamp-4'"
                >
                  {{ lead }}
                </p>
                <button
                  v-if="lead && lead.length > 180"
                  type="button"
                  class="mt-4 inline-flex items-center gap-2 text-sm font-medium leading-5 text-red-600"
                  @click="aboutExpanded = !aboutExpanded"
                >
                  {{ aboutExpanded ? 'Read Less' : 'Read More' }}
                  <UiIcon name="arrow-right" class="size-4" />
                </button>
              </div>

              <aside class="rounded-2xl bg-white p-8 outline outline-1 outline-offset-[-1px] outline-neutral-200">
                <p class="text-xs font-normal uppercase leading-4 tracking-[4px] text-neutral-500">DEPARTMENT SNAPSHOT</p>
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

          <!-- 05 --------------------------------- Care & Services ---------->
          <section v-if="services.length" id="services" class="px-5 py-24 md:px-20">
            <div class="mx-auto w-full max-w-[1280px]">
              <div class="flex flex-col justify-between gap-4 md:flex-row md:items-end">
                <div>
                  <p class="text-xs font-semibold uppercase leading-4 tracking-[4.80px] text-red-600">DEPARTMENT-SPECIFIC CARE</p>
                  <h2 class="mt-3 text-4xl font-semibold leading-10 text-neutral-950 md:text-5xl md:leading-[48px]">
                    Care &amp; Services
                  </h2>
                </div>
                <p class="max-w-96 text-right text-base leading-6 text-neutral-500">
                  Explore services available through {{ department.name }}.
                </p>
              </div>

              <div class="mt-10 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <article
                  v-for="(service, index) in services"
                  :key="service.title"
                  class="flex flex-col gap-4 rounded-2xl bg-white p-6 outline outline-1 outline-offset-[-1px] outline-neutral-200"
                >
                  <UiIcon :name="SERVICE_ICONS[index % SERVICE_ICONS.length]" class="size-6 text-red-600" />
                  <h3 class="pt-6 text-xl font-semibold leading-7 text-neutral-950">{{ service.title }}</h3>
                  <p v-if="service.body" class="text-base leading-6 text-neutral-500">{{ service.body }}</p>
                  <Link
                    href="/find-doctor"
                    class="mt-auto inline-flex items-center justify-center gap-3 pt-6 text-sm font-medium leading-5 text-red-600"
                  >
                    Explore
                    <UiIcon name="arrow-right" class="size-4" />
                  </Link>
                </article>
              </div>
            </div>
          </section>

          <!-- 06 ------------------ Advanced care / technology -------------->
          <section class="bg-neutral-100 px-5 py-24 md:px-20">
            <div class="mx-auto flex w-full max-w-[1280px] flex-col items-center gap-16 lg:flex-row">
              <div class="flex h-96 flex-1 items-center justify-center rounded-3xl bg-neutral-100 p-8">
                <div class="flex h-full w-full items-center justify-center rounded-2xl outline outline-1 outline-offset-[-1px] outline-neutral-500/30">
                  <img
                    v-if="department.image || hero?.image"
                    :src="department.image || hero?.image"
                    :alt="`${department.name} care`"
                    class="h-full w-full rounded-2xl object-cover"
                    :style="{ objectPosition: bannerFocus(department.image || hero?.image, 'hero') }"
                  />
                  <div v-else class="flex flex-col items-center gap-4 text-neutral-500">
                    <UiIcon name="scan" class="size-12" />
                    <p class="text-center text-base leading-6">{{ department.name }} facilities</p>
                  </div>
                </div>
              </div>
              <div class="flex-1">
                <p class="text-xs font-semibold uppercase leading-4 tracking-[4.80px] text-red-600">CONFIDENT CARE</p>
                <h2 class="mt-3 text-4xl font-semibold leading-10 text-neutral-950 md:text-5xl md:leading-[48px]">
                  Advanced Care, Supported by Modern Technology
                </h2>
                <div v-if="techItems.length" class="mt-8">
                  <div
                    v-for="(item, index) in techItems"
                    :key="item.title"
                    class="flex items-start gap-4 py-5"
                    :class="index < techItems.length - 1 ? 'border-b border-neutral-200' : ''"
                  >
                    <UiIcon name="check-circle" class="mt-1 size-5 shrink-0 text-red-600" />
                    <div>
                      <p class="text-base font-semibold leading-6 text-neutral-950">{{ item.title }}</p>
                      <p class="text-sm leading-5 text-neutral-500">{{ item.body }}</p>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </section>

          <!-- 07 ----------------------------------- Specialists ------------>
          <section id="specialists" class="px-5 py-24 md:px-20">
            <div class="mx-auto w-full max-w-[1280px]">
              <div class="flex flex-col justify-between gap-4 md:flex-row md:items-end">
                <div>
                  <p class="text-xs font-semibold uppercase leading-4 tracking-[4.80px] text-red-600">A HUMAN NEXT STEP</p>
                  <h2 class="mt-3 text-4xl font-semibold leading-10 text-neutral-950 md:text-5xl md:leading-[48px]">
                    Meet Our {{ department.name }} Specialists
                  </h2>
                  <p class="mt-4 text-lg leading-7 text-neutral-500">
                    Meet the specialists who see patients in this department.
                  </p>
                </div>
                <Link href="/find-doctor" class="inline-flex h-9 items-center gap-4 text-sm font-medium leading-5 text-red-600">
                  View All Specialists
                  <UiIcon name="arrow-right" class="size-4" />
                </Link>
              </div>

              <div v-if="doctors.length" class="mt-10 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <article
                  v-for="doctor in doctors"
                  :key="doctor.id"
                  class="flex flex-col gap-4 rounded-2xl bg-white p-4 outline outline-1 outline-offset-[-1px] outline-neutral-200"
                >
                  <img
                    v-if="doctor.image"
                    :src="doctor.image"
                    :alt="doctor.name"
                    loading="lazy"
                    class="h-64 w-full rounded-xl bg-neutral-100 object-cover object-top"
                  />
                  <div
                    v-else
                    class="flex h-64 items-center justify-center rounded-xl bg-neutral-100 text-neutral-400"
                  >
                    <UiIcon name="user" class="size-20" />
                  </div>
                  <h3 class="pt-2 text-xl font-semibold leading-7 text-neutral-950">{{ doctor.name }}</h3>
                  <p class="text-sm leading-5 text-neutral-500">
                    {{ doctor.degree || doctor.designation || 'Specialist' }}
                  </p>
                  <p class="text-sm font-semibold leading-5 text-red-600">{{ doctor.specialty || department.name }}</p>
                  <p class="text-sm leading-5 text-neutral-500">Department of {{ department.name }}</p>
                  <p v-if="doctorAvailability(doctor)" class="flex items-center gap-2 pt-2 text-sm leading-5 text-neutral-500">
                    <UiIcon name="calendar" class="size-4" />
                    {{ doctorAvailability(doctor) }}
                  </p>
                  <div class="flex items-center justify-center gap-2 pt-4">
                    <Link
                      :href="doctor.url"
                      class="inline-flex h-9 w-32 items-center justify-center rounded-full bg-white text-sm font-medium leading-5 text-neutral-950 shadow-[0px_1px_2px_0px_rgba(0,0,0,0.05)] outline outline-1 outline-offset-[-1px] outline-neutral-200 hover:bg-gray-50"
                    >
                      View Profile
                    </Link>
                    <!-- Book goes straight to Step 3 for this consultant; it used to open
                         the profile, which made it a duplicate of View Profile. -->
                        <Link
                      :href="`/appointments/book?doctor=${doctor.id}`"
                      class="inline-flex h-9 w-32 items-center justify-center rounded-full bg-red-600 text-sm font-medium leading-5 text-neutral-950 shadow-[0px_1px_2px_0px_rgba(0,0,0,0.05)] hover:bg-red-700 hover:text-white"
                    >
                      Book
                    </Link>
                  </div>
                </article>
              </div>

              <EmptyState
                v-else
                class="mt-10"
                title="No consultants listed yet"
                description="Doctors assigned to this department appear here as soon as they are published."
              />
            </div>
          </section>

          <!-- 08 ------------------ Not sure which specialist --------------->
          <section v-if="recommended.length" class="bg-neutral-100 px-5 py-24 md:px-20">
            <div class="mx-auto flex w-full max-w-[1280px] flex-col items-center gap-8">
              <div class="flex max-w-[672px] flex-col items-center gap-3 text-center">
                <p class="text-xs font-semibold uppercase leading-4 tracking-[4.80px] text-red-600">GUIDED DISCOVERY</p>
                <h2 class="text-4xl font-semibold leading-10 text-neutral-950 md:text-5xl md:leading-[48px]">
                  Not Sure Which Specialist to Choose?
                </h2>
                <p class="pt-1 text-lg leading-8 text-neutral-500">
                  Tell us what you need and we will suggest a specialist.
                </p>
                <div class="flex flex-wrap justify-center gap-2 pt-5">
                  <button type="button" class="h-9 rounded-md bg-neutral-900 px-4 text-sm font-medium leading-5 text-neutral-50" @click="scrollTo('#conditions')">
                    By Condition
                  </button>
                  <Link href="/find-doctor" class="inline-flex h-9 items-center rounded-md bg-neutral-900 px-4 text-sm font-medium leading-5 text-neutral-50">
                    By Specialty
                  </Link>
                  <a href="#specialists" class="inline-flex h-9 items-center rounded-md bg-neutral-900 px-4 text-sm font-medium leading-5 text-neutral-50">
                    By Doctor
                  </a>
                </div>
              </div>

              <div class="grid w-full grid-cols-1 gap-4 pt-4 md:grid-cols-3">
                <article
                  v-for="doctor in recommended"
                  :key="doctor.id"
                  class="flex flex-col gap-4 rounded-2xl bg-white p-6 outline outline-1 outline-offset-[-1px] outline-neutral-200"
                >
                  <p class="text-xs font-semibold uppercase leading-4 tracking-[3.20px] text-red-600">RECOMMENDED SPECIALIST</p>
                  <h3 class="pt-2 text-xl font-semibold leading-7 text-neutral-950">{{ doctor.name }}</h3>
                  <p class="text-sm leading-5 text-neutral-500">
                    {{ department.name }}<span v-if="doctor.specialty"> · {{ doctor.specialty }}</span>
                  </p>
                  <Link :href="doctor.url" class="mt-auto inline-flex items-center justify-center gap-3 pt-4 text-sm font-medium leading-5 text-red-600">
                    View Profile
                    <UiIcon name="arrow-right" class="size-4" />
                  </Link>
                </article>
              </div>

              <p class="text-center text-sm leading-5 text-neutral-500">
                This is a navigation tool only and does not constitute medical advice.
              </p>
            </div>
          </section>

          <!-- 09 ---------------------------------- What to Expect ---------->
          <section class="px-5 py-24 md:px-20">
            <div class="mx-auto w-full max-w-[1280px]">
              <p class="text-xs font-semibold uppercase leading-4 tracking-[4.80px] text-red-600">YOUR VISIT, SIMPLIFIED</p>
              <h2 class="mt-3 text-4xl font-semibold leading-10 text-neutral-950 md:text-5xl md:leading-[48px]">What to Expect</h2>
              <p class="mt-4 text-lg leading-7 text-neutral-500">A calm, clear journey so you feel prepared for your next step.</p>

              <div class="mt-16 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4">
                <article
                  v-for="(step, index) in expectations"
                  :key="step.title"
                  class="flex flex-col gap-2 border-t border-neutral-200 pt-8"
                  :class="index === 0 ? '' : 'lg:pl-8'"
                >
                  <UiIcon :name="step.icon" class="size-6 text-red-600" />
                  <h3 class="pt-3 text-xl font-semibold leading-7 text-neutral-950">{{ step.title }}</h3>
                  <p class="max-w-80 text-base leading-6 text-neutral-500">{{ step.body }}</p>
                </article>
              </div>
            </div>
          </section>

          <!-- 10 --------------------------------- Before You Visit --------->
          <section class="bg-neutral-100 px-5 py-24 md:px-20">
            <div class="mx-auto w-full max-w-[1280px]">
              <p class="text-xs font-semibold uppercase leading-4 tracking-[4.80px] text-red-600">PREPARE WITH CONFIDENCE</p>
              <h2 class="mt-3 text-4xl font-semibold leading-10 text-neutral-950 md:text-5xl md:leading-[48px]">Before You Visit</h2>

              <div class="mt-10 rounded-2xl bg-white p-8 outline outline-1 outline-offset-[-1px] outline-neutral-200">
                <div class="grid grid-cols-1 md:grid-cols-2 md:gap-x-12">
                  <div
                    v-for="item in checklist"
                    :key="item"
                    class="flex h-16 items-center gap-4 border-b border-neutral-200"
                  >
                    <UiIcon name="check-circle" class="size-5 shrink-0 text-red-600" />
                    <span class="text-base font-medium leading-6 text-neutral-950">{{ item }}</span>
                  </div>
                </div>
                <div class="flex justify-center pt-8">
                  <Link href="/appointments/guide" class="inline-flex h-9 items-center gap-4 text-sm font-medium leading-5 text-red-600">
                    Appointment Guide
                    <UiIcon name="arrow-right" class="size-4" />
                  </Link>
                </div>
              </div>
            </div>
          </section>

          <!-- 11 ---------------------------- Where You'll Receive Care ----->
          <section class="px-5 py-24 md:px-20">
            <div class="mx-auto w-full max-w-[1280px]">
              <p class="text-xs font-semibold uppercase leading-4 tracking-[4.80px] text-red-600">PLAN YOUR VISIT</p>
              <h2 class="mt-3 text-4xl font-semibold leading-10 text-neutral-950 md:text-5xl md:leading-[48px]">
                Where You'll Receive Care
              </h2>

              <div class="mt-10 grid grid-cols-1 gap-6 lg:grid-cols-2">
                <div class="overflow-hidden rounded-2xl bg-white outline outline-1 outline-offset-[-1px] outline-neutral-200 shadow-[0px_1px_3px_0px_rgba(0,0,0,0.10)]">
                  <div class="flex h-64 items-center justify-center bg-neutral-100">
                    <iframe
                      v-if="mapEmbed"
                      :src="mapEmbed"
                      :title="`${hospital} map`"
                      class="h-full w-full border-0"
                      loading="lazy"
                      referrerpolicy="no-referrer-when-downgrade"
                    />
                    <span v-else class="inline-flex items-center gap-3 text-base leading-6 text-neutral-500">
                      <UiIcon name="map-pin" class="size-14" />
                      {{ hospital }}
                    </span>
                  </div>
                  <div class="flex flex-col gap-4 p-8">
                    <div>
                      <p class="text-xl font-semibold leading-7 text-neutral-950">{{ hospital }}</p>
                      <p class="mt-1 text-sm leading-5 text-neutral-500">
                        {{ department.name }} Department, {{ address }}
                      </p>
                      <p v-if="hotline" class="mt-2 text-sm leading-5 text-neutral-500">{{ hotline }}</p>
                    </div>
                    <div class="flex flex-wrap gap-3">
                      <a
                        :href="directionsUrl"
                        target="_blank"
                        rel="noreferrer"
                        class="inline-flex h-9 flex-1 items-center justify-center rounded-md bg-neutral-950 px-4 text-sm font-medium leading-5 text-white hover:bg-neutral-800"
                      >
                        Get Directions
                      </a>
                      <a
                        :href="`tel:${hotline}`"
                        class="inline-flex h-9 flex-1 items-center justify-center rounded-md bg-white px-4 text-sm font-medium leading-5 text-neutral-950 outline outline-1 outline-offset-[-1px] outline-neutral-200 hover:bg-gray-50"
                      >
                        Call Hospital
                      </a>
                    </div>
                  </div>
                </div>

                <aside class="rounded-2xl bg-neutral-100 px-8 py-8 outline outline-1 outline-offset-[-1px] outline-neutral-200">
                  <p class="text-xs font-normal uppercase leading-4 tracking-[4px] text-neutral-500">CARE LOCATION</p>
                  <dl class="mt-8">
                    <div
                      v-for="(row, index) in locationRows"
                      :key="row.label"
                      class="flex items-start justify-between gap-4 py-4"
                      :class="index < locationRows.length - 1 ? 'border-b border-neutral-200' : ''"
                    >
                      <dt class="text-base leading-6 text-neutral-500">{{ row.label }}</dt>
                      <dd class="max-w-80 text-right text-base font-medium leading-6 text-neutral-950">{{ row.value }}</dd>
                    </div>
                  </dl>
                </aside>
              </div>
            </div>
          </section>

          <!-- 12 ----------------------------- Patient education ------------>
          <section v-if="articles.length" class="bg-neutral-100 px-5 py-24 md:px-20">
            <div class="mx-auto w-full max-w-[1280px]">
              <p class="text-xs font-semibold uppercase leading-4 tracking-[4.80px] text-red-600">PATIENT EDUCATION</p>
              <h2 class="mt-3 text-4xl font-semibold leading-10 text-neutral-950 md:text-5xl md:leading-[48px]">
                Learn More About Your Health
              </h2>

              <div class="mt-10 grid grid-cols-1 gap-4 md:grid-cols-3">
                <article
                  v-for="article in articles"
                  :key="article.id"
                  class="flex flex-col gap-4 rounded-2xl bg-white p-4 outline outline-1 outline-offset-[-1px] outline-neutral-200"
                >
                  <div class="h-48 overflow-hidden rounded-xl bg-neutral-100">
                    <img v-if="article.image" :src="article.image" :alt="article.title" loading="lazy" class="h-full w-full object-cover" />
                  </div>
                  <span
                    v-if="article.category"
                    class="inline-flex self-stretch rounded-full bg-red-600/10 px-3 py-1 text-xs font-semibold leading-4 text-red-600"
                  >
                    {{ article.category }}
                  </span>
                  <h3 class="text-xl font-semibold leading-7 text-neutral-950">{{ article.title }}</h3>
                  <p v-if="article.excerpt" class="text-sm leading-6 text-neutral-500">{{ article.excerpt }}</p>
                  <p class="text-sm leading-5 text-neutral-500">{{ article.read_minutes }} min read</p>
                  <Link :href="article.url" class="mt-auto inline-flex items-center justify-center gap-3 pt-2 text-sm font-medium leading-5 text-red-600">
                    Read Article
                    <UiIcon name="arrow-right" class="size-4" />
                  </Link>
                </article>
              </div>
            </div>
          </section>

          <!-- 13 ------------------------------------------ FAQ ------------->
          <section class="px-5 pb-32 pt-24 md:px-20">
            <div class="mx-auto w-full max-w-[896px]">
              <p class="text-center text-xs font-semibold uppercase leading-4 tracking-[4.80px] text-red-600">HELPFUL ANSWERS</p>
              <h2 class="mt-3 text-center text-4xl font-semibold leading-10 text-neutral-950 md:text-5xl md:leading-[48px]">
                Frequently Asked Questions
              </h2>

              <div class="mt-10 rounded-2xl bg-white p-2 outline outline-1 outline-offset-[-1px] outline-neutral-200">
                <div
                  v-for="(faq, index) in questions"
                  :key="faq.title"
                  class="p-6"
                  :class="index < questions.length - 1 ? 'border-b border-neutral-200' : ''"
                >
                  <button
                    type="button"
                    class="flex min-h-11 w-full items-center justify-between gap-4 py-2 text-left"
                    :aria-expanded="openFaq === index"
                    @click="toggleFaq(index)"
                  >
                    <span class="text-lg font-semibold leading-7 text-neutral-950">{{ faq.title }}</span>
                    <UiIcon
                      :name="openFaq === index ? 'minus' : 'chevron-down'"
                      class="size-5 shrink-0"
                    />
                  </button>
                  <p v-if="faq.body && openFaq === index" class="max-w-[768px] pt-4 text-base leading-7 text-neutral-500">
                    {{ faq.body }}
                  </p>
                </div>
              </div>
            </div>
          </section>

          <!-- 14 --------------------------------------- Urgent bar --------->
          <section class="px-5 pb-10 md:px-20">
            <div class="mx-auto flex w-full max-w-[1280px] flex-col justify-between gap-6 rounded-3xl bg-neutral-950 px-8 py-10 md:flex-row md:items-center md:px-12">
              <div>
                <p class="text-xs font-semibold uppercase leading-4 tracking-[4.80px] text-red-600">URGENT CARE</p>
                <p class="mt-3 text-4xl font-semibold leading-10 text-white">Need Urgent Medical Care?</p>
                <p class="mt-3 text-base leading-6 text-white/70">
                  For severe or sudden symptoms, seek immediate emergency medical care.
                </p>
              </div>
              <div class="flex flex-wrap items-center gap-3">
                <a
                  :href="`tel:${hotline}`"
                  class="inline-flex h-9 items-center gap-4 rounded-full bg-red-600 px-3 text-sm font-medium leading-5 text-white hover:bg-red-700"
                >
                  Call Emergency
                  <UiIcon name="phone" class="size-4" />
                </a>
                <a
                  :href="directionsUrl"
                  target="_blank"
                  rel="noreferrer"
                  class="inline-flex h-9 items-center gap-4 rounded-full px-3 text-sm font-medium leading-5 text-white hover:bg-white/10"
                >
                  Get Directions
                  <UiIcon name="navigation" class="size-4" />
                </a>
              </div>
            </div>
          </section>

          <!-- 15 ------------------------------------- Final CTA ------------>
          <section class="px-5 py-10 md:px-20">
            <div class="mx-auto flex w-full max-w-[1280px] flex-col items-center rounded-3xl bg-neutral-100 px-8 py-20 text-center">
              <p class="text-xs font-semibold uppercase leading-4 tracking-[4.80px] text-red-600">YOUR NEXT STEP</p>
              <h2 class="mt-4 text-4xl font-semibold leading-10 text-neutral-950 md:text-6xl md:leading-[60px]">
                Ready to Find the Right Care?
              </h2>
              <p class="mt-5 max-w-[672px] text-lg leading-7 text-neutral-500">
                Connect with an AMZ specialist and take the next step with confidence.
              </p>
              <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
                <Link
                  href="/find-doctor"
                  class="inline-flex h-9 items-center gap-4 rounded-full bg-red-600 px-3 text-sm font-medium leading-5 text-neutral-950 hover:bg-red-700 hover:text-white"
                >
                  Find a Specialist
                  <UiIcon name="arrow-up-right" class="size-4" />
                </Link>
                <Link
                  href="/appointments/book"
                  class="inline-flex h-9 items-center rounded-full bg-white px-7 text-sm font-medium leading-5 text-neutral-950 outline outline-1 outline-offset-[-1px] outline-neutral-200 hover:bg-gray-50"
                >
                  Book Appointment
                </Link>
              </div>
            </div>
          </section>

          <!-- 16 ------------------------------- Related departments -------->
          <section v-if="related.length" class="px-5 pb-8 pt-16 md:px-20">
            <div class="mx-auto w-full max-w-[1280px]">
              <p class="text-xs font-semibold uppercase leading-4 tracking-[4.80px] text-red-600">EXPLORE FURTHER</p>
              <h2 class="mt-3 text-4xl font-semibold leading-10 text-neutral-950 md:text-5xl md:leading-[48px]">
                Related Departments
              </h2>

              <div class="mt-8 grid grid-cols-1 gap-4 md:grid-cols-3">
                <article
                  v-for="(item, index) in related"
                  :key="item.id"
                  class="flex flex-col gap-4 rounded-2xl bg-white p-6 outline outline-1 outline-offset-[-1px] outline-neutral-200"
                >
                  <UiIcon :name="CONDITION_ICONS[index % CONDITION_ICONS.length]" class="size-6 text-red-600" />
                  <h3 class="pt-6 text-xl font-semibold leading-7 text-neutral-950">{{ item.name }}</h3>
                  <p v-if="item.description" class="text-base leading-6 text-neutral-500">{{ item.description }}</p>
                  <Link :href="item.url" class="mt-auto inline-flex items-center justify-center gap-3 pt-4 text-sm font-medium leading-5 text-red-600">
                    Explore
                    <UiIcon name="arrow-right" class="size-4" />
                  </Link>
                </article>
              </div>
            </div>
          </section>

          <!-- 17 ----------------------- Related centres of excellence ------>
          <section v-if="relatedCentres.length" class="px-5 pb-24 pt-12 md:px-20">
            <div class="mx-auto w-full max-w-[1280px]">
              <p class="text-xs font-semibold uppercase leading-4 tracking-[4.80px] text-red-600">FOCUSED EXPERTISE</p>
              <h2 class="mt-3 text-4xl font-semibold leading-10 text-neutral-950 md:text-5xl md:leading-[48px]">
                Related Centers of Excellence
              </h2>

              <div class="mt-8 grid grid-cols-1 gap-4 md:grid-cols-2">
                <article
                  v-for="centre in relatedCentres"
                  :key="centre.id"
                  class="flex flex-col gap-4 rounded-2xl bg-white p-4 outline outline-1 outline-offset-[-1px] outline-neutral-200"
                >
                  <img
                    v-if="centre.image"
                    :src="centre.image"
                    :alt="centre.title"
                    loading="lazy"
                    class="h-56 w-full rounded-xl object-cover"
                    :style="{ objectPosition: bannerFocus(centre.image, 'wide') }"
                  />
                  <h3 class="pt-2 text-2xl font-semibold leading-8 text-neutral-950">{{ centre.title }}</h3>
                  <p v-if="centre.description" class="text-base leading-6 text-neutral-500">{{ centre.description }}</p>
                  <a
                    v-if="centre.link_url"
                    :href="centre.link_url"
                    class="inline-flex items-center gap-3 pt-2 text-sm font-medium leading-5 text-red-600"
                  >
                    Explore
                    <UiIcon name="arrow-right" class="size-4" />
                  </a>
                </article>
              </div>
            </div>
          </section>
        </template>
      </div>
    </div>
  </FrontendLayout>
</template>
