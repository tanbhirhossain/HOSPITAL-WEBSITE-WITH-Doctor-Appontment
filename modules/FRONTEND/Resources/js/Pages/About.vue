<script setup>
import { computed, ref } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import UiIcon from '../Components/UiIcon.vue'
import FrontendLayout from '../Layouts/FrontendLayout.vue'

/**
 * About AMZ Hospital.
 *
 * Layout follows the attached About PDF (centered hero, 2-col mission,
 * 3×2 values, 2-col why-AMZ, alternating leadership, facilities strip,
 * stacked trust cards, closing CTA). Dump navbar is not copied. The
 * “200,000+ patients” chip is not frozen — a published site stat is
 * used when one exists.
 */
import { usePageCopy } from '../Composables/usePageCopy'

const props = defineProps({
  section: { type: Object, default: () => ({}) },
  copy: { type: Object, default: () => ({}) },
  stats: { type: Array, default: () => [] },
  partners: { type: Array, default: () => [] },
  testimonials: { type: Array, default: () => [] },
  mapEmbedUrl: { type: String, default: null },
  hotline: { type: String, default: '10699' },
})

const { section: chrome } = usePageCopy(() => props.copy)

const isGuide = computed(() => props.section?.key === 'appointments_guide')

// Doc 9.1 item 7: the "Trusted by 300K+" badge must carry a verified
// figure. It is still unconfirmed, so `hide_trust_badge` in the hero
// payload suppresses the badge instead of publishing an unverified count.
const trustBadge = computed(() => {
  if (chrome('hero', {}).payload?.hide_trust_badge) return ''
  const stat = props.stats.find((item) => /patient/i.test(String(item.label || ''))) || props.stats[0]
  if (!stat?.value) return null
  const label = String(stat.label || '').toLowerCase()
  return `Trusted by ${stat.value}${label ? ` ${label}` : ''}`
})

const chairmanExpanded = ref(false)

/**
 * Doc §3.5–§3.7: each leadership message closes with a signature block —
 * name, role and the approved credential lines. These were missing from
 * the page entirely.
 */
const LEADERS = {
  chairman: {
    name: 'Prof. Dr. Ahmedul Kabir',
    role: 'Chairman, AMZ Hospital Ltd.',
    credentials: [
      'MBBS, FCPS, FACP, FRCP (Internal Medicine)',
      'Healthcare Administration & Policy Expert',
      'Academic Clinical Educator & Lead Clinical Researcher',
    ],
  },
  md: {
    name: 'Md. Zulfiquear Ali Babul',
    role: 'Managing Director, AMZ Hospital Ltd.',
    credentials: [
      'Legal Practitioner (LLB, ITP)',
      'General Body Member, FBCCI',
      'Prominent Industrialist & Healthcare Entrepreneur',
    ],
  },
  ceo: {
    name: 'Dr. Lima Rahman',
    role: 'Chief Executive Officer (CEO), AMZ Hospital Ltd.',
    credentials: [
      'MBBS, Masters in Population & Reproductive Health Research',
      'Public Health Specialist, Health Care Management Expert',
      'Development Activist',
    ],
  },
}

const hero = computed(() => chrome('hero', { title: 'About AMZ Hospital', subtitle: 'A calm, premium healthcare experience built around trust, clinical excellence, and human-centered care.' }))
const mission = computed(() => chrome('mission', { badge: 'Mission & Vision', title: 'Guiding principles that shape every patient journey', items: [] }))
const valuesBlock = computed(() => chrome('values', { badge: 'Our values', title: 'What We Stand For', items: [] }))
const why = computed(() => chrome('why', { badge: 'Why AMZ', title: 'Why Patients Choose AMZ', items: [] }))
const chairman = computed(() => chrome('chairman', { badge: 'Message from the Chairman', title: 'Where Clinical Excellence Meets Medical Ethics', subtitle: '', image: '/assets/images/pages/chairman.png', items: [] }))
const md = computed(() => chrome('md', { badge: 'Message from the Managing Director', title: 'A Commitment to Better Care', image: '/assets/images/pages/managing-director.png', items: [] }))
const ceo = computed(() => chrome('ceo', { badge: 'Message from the CEO', title: 'Healthcare Designed Around People.', subtitle: '', image: '/assets/images/pages/ceo.png' }))
const facilitiesBlock = computed(() => chrome('facilities', { badge: 'Our facilities', title: 'A Healing Environment Built for You', items: [] }))
const trust = computed(() => chrome('trust', { badge: 'Trust & Quality', title: 'Our Commitment to Standards', items: [] }))
const cta = computed(() => chrome('cta', { title: 'Your Health Deserves Thoughtful Care.', subtitle: 'Discover trusted medical care designed around you and your family.', primary_button: { text: 'Book Appointment', url: '/appointments/book' }, secondary_button: { text: 'Find a Doctor', url: '/find-doctor' } }))

const fallbackValues = [
  { icon: 'heart', title: 'Patient First', body: "Every decision begins with the patient's comfort, safety, and dignity." },
  { icon: 'sparkles', title: 'Clinical Excellence', body: 'We uphold rigorous standards in diagnosis, treatment, and care delivery.' },
  { icon: 'hand-heart', title: 'Compassion', body: 'We care with empathy, respect, and a deeply human touch.' },
  { icon: 'shield', title: 'Integrity', body: 'We act transparently, ethically, and responsibly in every interaction.' },
  { icon: 'bolt', title: 'Innovation', body: 'We embrace modern tools and ideas to improve outcomes and experience.' },
  { icon: 'users', title: 'Teamwork', body: 'Our teams collaborate seamlessly to deliver coordinated care.' },
]

const reasons = [
  { icon: 'users', title: 'Experienced Specialists', body: 'Patients are guided by skilled clinicians with broad expertise across key specialties.' },
  { icon: 'scan', title: 'Advanced Medical Technology', body: 'Modern systems support accurate diagnosis, efficient workflows, and safer care.' },
  { icon: 'heart', title: 'Patient-Centered Care', body: 'Care plans are shaped around individual needs, preferences, and comfort.' },
  { icon: 'hospital', title: 'Modern Facilities', body: 'Comfortable, well-designed spaces support a calm and reassuring experience.' },
  { icon: 'activity', title: 'Emergency Support', body: 'Responsive emergency care is available when urgent attention is needed.' },
  { icon: 'layers', title: 'Comprehensive Healthcare', body: 'From consultation to follow-up, patients receive coordinated support throughout care.' },
]

const facilities = [
  { title: 'Hospital Exterior', image: '/assets/images/pages/facility-exterior.jpg' },
  { title: 'Reception', image: '/assets/images/pages/facility-reception.jpg' },
  { title: 'Consultation Rooms', image: '/assets/images/pages/facility-consultation.jpg' },
  { title: 'Operation Theatre', image: '/assets/images/pages/facility-theatre.jpg' },
  { title: 'ICU', image: '/assets/images/pages/facility-icu.jpg' },
  { title: 'Patient Rooms', image: '/assets/images/pages/facility-room.jpg' },
  { title: 'Diagnostic Facilities', image: '/assets/images/pages/facility-lab.jpg' },
]

const fallbackStandards = [
  { icon: 'file-check', title: 'Accreditations', body: 'Recognized standards that reflect our commitment to safe, reliable hospital care.' },
  { icon: 'clipboard-check', title: 'Certifications', body: 'Verified processes and clinical practices that support consistent quality across services.' },
  { icon: 'users', title: 'Medical Expertise', body: 'Experienced clinicians and multidisciplinary teams working together for patient-centered care.' },
  { icon: 'scan', title: 'Advanced Technology', body: 'Modern diagnostic and treatment capabilities supporting precise, efficient care delivery.' },
  { icon: 'heart', title: 'Patient Experience', body: 'A calm, supportive environment designed to make every step of care feel clear and reassuring.' },
]

const values = computed(() => valuesBlock.value.items.length ? valuesBlock.value.items : fallbackValues)
const reasonsList = computed(() => why.value.items.length ? why.value.items : reasons)
const facilityList = computed(() => facilitiesBlock.value.items.length ? facilitiesBlock.value.items : facilities)
const standards = computed(() => trust.value.items.length ? trust.value.items : fallbackStandards)
// ISO certificates: standard, number, scope and a scan of each certificate.
// Written to the trust payload by the content migration.
const isoCerts = computed(() => trust.value.payload?.iso || [])
const isoBody = computed(() => trust.value.payload?.iso_body || '')
const isoValid = computed(() => trust.value.payload?.iso_valid || '')
const chairmanMore = computed(() => chairman.value.items?.[0]?.body || '')
const mdParagraphs = computed(() => (md.value.items || []).map((item) => item.body).filter(Boolean))
</script>

<template>
  <Head :title="isGuide ? `${section.title || 'Appointment guide'} | AMZ Hospital` : 'About | AMZ Hospital'">
    <link rel="preconnect" href="https://fonts.bunny.net" />
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600" rel="stylesheet" />
  </Head>

  <FrontendLayout>
    <div class="bg-white text-neutral-950 antialiased" style="font-family: Inter, ui-sans-serif, system-ui, sans-serif">
      <!-- Appointment guide still shares this component; keep its own layout. -->
      <template v-if="isGuide">
        <section class="mx-auto w-full max-w-[896px] px-4 py-20 text-center sm:px-8">
          <h1 class="text-4xl font-semibold leading-10 text-neutral-950 md:text-5xl md:leading-[48px]">
            {{ section.title || 'How to book your appointment' }}
          </h1>
          <p v-if="section.subtitle" class="mt-6 text-lg leading-8 text-neutral-500">{{ section.subtitle }}</p>
          <Link
            :href="section.primary_button?.url || '/find-doctor'"
            class="mt-8 inline-flex h-12 items-center rounded-full bg-red-600 px-6 text-sm font-semibold text-white hover:bg-red-700"
          >
            {{ section.primary_button?.text || 'Find a Doctor' }}
          </Link>
        </section>
      </template>

      <template v-else>
        <!-- ============================== Hero =========================== -->
        <section class="mx-auto w-full max-w-[980px] px-4 py-16 text-center sm:px-8 sm:py-20" aria-labelledby="about-page-title">
          <p
            v-if="trustBadge"
            class="mx-auto inline-flex items-center gap-2 rounded-full bg-white px-4 py-2 text-sm leading-5 text-neutral-500 outline outline-1 outline-offset-[-1px] outline-neutral-200 shadow-[0px_1px_3px_0px_rgba(0,0,0,0.08)]"
          >
            <UiIcon name="map-pin" class="size-4 text-neutral-900" />
            {{ trustBadge }}
          </p>
          <h1 id="about-page-title" class="mt-8 text-4xl font-semibold leading-10 text-neutral-950 sm:text-6xl sm:leading-[59px]">
            {{ hero.title }}
          </h1>
          <p class="mx-auto mt-5 max-w-[760px] text-lg leading-8 text-neutral-500 sm:text-xl">
            {{ hero.subtitle }}
          </p>
        </section>

        <!-- ======================== Mission & vision ===================== -->
        <section class="mx-auto w-full max-w-[1216px] px-4 pb-16 sm:px-8" aria-labelledby="mission-heading">
          <p class="text-sm font-semibold uppercase leading-5 tracking-[3.52px] text-neutral-900">{{ mission.badge }}</p>
          <h2 id="mission-heading" class="mt-3 text-3xl font-semibold leading-9 text-neutral-950 sm:text-4xl">
            {{ mission.title }}
          </h2>
          <div class="mt-8 grid grid-cols-1 gap-6 lg:grid-cols-2">
            <article
              v-for="item in (mission.items.length ? mission.items : [{ icon: 'target', title: 'Our Mission', body: 'Provide compassionate, accessible, and high-quality healthcare centered around every patient\'s needs.' }, { icon: 'eye', title: 'Our Vision', body: 'Build a trusted healthcare institution recognized for clinical excellence, innovation, technology, and human-centered care.' }])"
              :key="item.title"
              class="flex flex-col gap-4 rounded-3xl bg-white p-8 shadow-[0px_18px_50px_0px_rgba(15,23,42,0.06)]"
            >
              <span class="grid size-12 place-items-center rounded-2xl bg-red-600/10">
                <UiIcon :name="item.icon || 'target'" class="size-6 text-red-600" />
              </span>
              <h3 class="text-3xl font-semibold leading-9 text-neutral-950">{{ item.title }}</h3>
              <p class="max-w-[520px] text-lg leading-8 text-neutral-500">{{ item.body }}</p>
            </article>
          </div>
        </section>

        <!-- ======================== Values =============================== -->
        <section v-if="values.length" class="bg-neutral-100/40 py-16" aria-labelledby="values-heading">
          <div class="mx-auto w-full max-w-[1216px] px-4 sm:px-8">
            <p class="text-sm font-semibold uppercase leading-5 tracking-[3.52px] text-neutral-900">{{ valuesBlock.badge }}</p>
            <h2 id="values-heading" class="mt-3 text-3xl font-semibold leading-9 text-neutral-950 sm:text-4xl">
              {{ valuesBlock.title }}
            </h2>
            <div class="mt-8 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
              <article
                v-for="item in values"
                :key="item.title"
                class="flex flex-col gap-3 rounded-3xl bg-white p-6 shadow-[0px_14px_40px_0px_rgba(15,23,42,0.05)]"
              >
                <span class="grid size-11 place-items-center rounded-2xl bg-neutral-900/10">
                  <UiIcon :name="item.icon" class="size-5 text-red-600" />
                </span>
                <h3 class="text-xl font-semibold leading-7 text-neutral-950">{{ item.title }}</h3>
                <p class="text-base leading-7 text-neutral-500">{{ item.body }}</p>
              </article>
            </div>
          </div>
        </section>

        <!-- ======================== Why patients choose ================== -->
        <section v-if="reasonsList.length" class="mx-auto w-full max-w-[1216px] px-4 py-16 sm:px-8" aria-labelledby="why-heading">
          <p class="text-sm font-semibold uppercase leading-5 tracking-[3.52px] text-neutral-900">{{ why.badge }}</p>
          <h2 id="why-heading" class="mt-3 text-3xl font-semibold leading-9 text-neutral-950 sm:text-4xl">
            {{ why.title }}
          </h2>
          <div class="mt-8 grid grid-cols-1 gap-4 lg:grid-cols-2">
            <article
              v-for="item in reasonsList"
              :key="item.title"
              class="flex items-start gap-4 rounded-[20px] border-l-4 border-neutral-900 bg-white p-5 shadow-[0px_10px_30px_0px_rgba(15,23,42,0.04)]"
            >
              <UiIcon :name="item.icon" class="mt-1 size-5 shrink-0 text-red-600" />
              <div>
                <h3 class="text-xl font-semibold leading-7 text-neutral-950">{{ item.title }}</h3>
                <p class="mt-2 text-base leading-7 text-neutral-500">{{ item.body }}</p>
              </div>
            </article>
          </div>
        </section>

        <!-- ======================== Chairman ============================= -->
        <section class="mx-auto w-full max-w-[1216px] px-4 py-16 sm:px-8">
          <div class="grid grid-cols-1 items-center gap-10 lg:grid-cols-2">
            <div>
              <p class="inline-flex items-center gap-2 rounded-full bg-white px-4 py-2 text-xs font-medium leading-6 text-neutral-500 outline outline-1 outline-offset-[-1px] outline-neutral-200">
                <UiIcon name="map-pin" class="size-4 text-red-600" />
                {{ chairman.badge }}
              </p>
              <h2 class="mt-8 max-w-[560px] text-4xl font-semibold leading-10 text-neutral-950 sm:text-6xl sm:leading-[57px]">
                {{ chairman.title }}
              </h2>
              <p class="mt-6 max-w-[560px] text-base leading-8 text-neutral-500">
                {{ chairman.subtitle }}
              </p>
              <p v-if="chairmanMore" class="mt-6 max-w-[560px] text-base leading-8 text-neutral-500">
                <template v-if="!chairmanExpanded">{{ chairmanMore.slice(0, 160) }}…</template>
                <template v-else>{{ chairmanMore }}</template>
                <button type="button" class="ml-1 text-red-600 underline" @click="chairmanExpanded = !chairmanExpanded">
                  {{ chairmanExpanded ? 'read less' : 'read more' }}
                </button>
              </p>

              <div class="mt-8 border-t border-neutral-200 pt-6">
                <p class="text-lg font-semibold leading-7 text-neutral-950">{{ LEADERS.chairman.name }}</p>
                <p class="mt-0.5 text-sm font-medium leading-5 text-red-600">{{ LEADERS.chairman.role }}</p>
                <ul class="mt-3 flex flex-col gap-1">
                  <li
                    v-for="line in LEADERS.chairman.credentials"
                    :key="line"
                    class="flex items-start gap-2 text-sm leading-6 text-neutral-600"
                  >
                    <UiIcon name="check" class="mt-1 size-3.5 shrink-0 text-red-600" />
                    <span>{{ line }}</span>
                  </li>
                </ul>
              </div>
            </div>
            <div class="overflow-hidden rounded-3xl bg-neutral-100 shadow-[0px_24px_60px_0px_rgba(17,24,39,0.08)]">
              <img
                src="/assets/images/pages/chairman.png"
                alt="Chairman of AMZ Hospital"
                class="h-[420px] w-full object-cover object-top lg:h-[560px]"
              />
            </div>
          </div>
        </section>

        <!-- ======================== Managing director ==================== -->
        <section class="bg-neutral-100/40 py-16">
          <div class="mx-auto grid w-full max-w-[1216px] grid-cols-1 items-center gap-10 px-4 sm:px-8 lg:grid-cols-2">
            <div class="overflow-hidden rounded-3xl bg-white shadow-[0px_20px_50px_0px_rgba(17,24,39,0.08)]">
              <img
                :src="md.image || '/assets/images/pages/managing-director.png'"
                alt="Managing Director of AMZ Hospital"
                class="h-[480px] w-full object-cover object-top lg:h-[588px]"
              />
            </div>
            <div>
              <p class="inline-flex items-center gap-2 rounded-full bg-white px-4 py-2 text-xs font-semibold uppercase leading-6 tracking-[2.88px] text-neutral-900">
                <UiIcon name="map-pin" class="size-4 text-red-600" />
                {{ md.badge }}
              </p>
              <h2 class="mt-6 text-4xl font-semibold leading-10 text-neutral-950 sm:text-5xl">
                {{ md.title }}
              </h2>
              <div class="mt-6 flex max-w-[640px] flex-col gap-5 text-base leading-8 text-neutral-500">
                <p v-for="paragraph in mdParagraphs" :key="paragraph">{{ paragraph }}</p>
              </div>

              <div class="mt-8 border-t border-neutral-200 pt-6">
                <p class="text-lg font-semibold leading-7 text-neutral-950">{{ LEADERS.md.name }}</p>
                <p class="mt-0.5 text-sm font-medium leading-5 text-red-600">{{ LEADERS.md.role }}</p>
                <ul class="mt-3 flex flex-col gap-1">
                  <li
                    v-for="line in LEADERS.md.credentials"
                    :key="line"
                    class="flex items-start gap-2 text-sm leading-6 text-neutral-600"
                  >
                    <UiIcon name="check" class="mt-1 size-3.5 shrink-0 text-red-600" />
                    <span>{{ line }}</span>
                  </li>
                </ul>
              </div>
            </div>
          </div>
        </section>

        <!-- ======================== CEO ================================== -->
        <section class="mx-auto w-full max-w-[1216px] px-4 py-16 sm:px-8">
          <div class="grid grid-cols-1 items-center gap-10 lg:grid-cols-2">
            <div>
              <p class="inline-flex items-center gap-2 rounded-full bg-white px-4 py-2 text-xs font-medium leading-6 text-neutral-500 outline outline-1 outline-offset-[-1px] outline-neutral-200">
                <UiIcon name="map-pin" class="size-4 text-red-600" />
                {{ ceo.badge }}
              </p>
              <h2 class="mt-8 max-w-[560px] text-4xl font-semibold leading-10 text-neutral-950 sm:text-6xl sm:leading-[57px]">
                {{ ceo.title }}
              </h2>
              <p class="mt-6 max-w-[560px] text-lg leading-8 text-neutral-500">
                {{ ceo.subtitle }}
              </p>

              <div class="mt-8 border-t border-neutral-200 pt-6">
                <p class="text-lg font-semibold leading-7 text-neutral-950">{{ LEADERS.ceo.name }}</p>
                <p class="mt-0.5 text-sm font-medium leading-5 text-red-600">{{ LEADERS.ceo.role }}</p>
                <ul class="mt-3 flex flex-col gap-1">
                  <li
                    v-for="line in LEADERS.ceo.credentials"
                    :key="line"
                    class="flex items-start gap-2 text-sm leading-6 text-neutral-600"
                  >
                    <UiIcon name="check" class="mt-1 size-3.5 shrink-0 text-red-600" />
                    <span>{{ line }}</span>
                  </li>
                </ul>
              </div>
            </div>
            <div class="overflow-hidden rounded-3xl bg-neutral-100 shadow-[0px_24px_60px_0px_rgba(17,24,39,0.08)]">
              <img
                :src="ceo.image || '/assets/images/pages/ceo.png'"
                alt="CEO of AMZ Hospital"
                class="h-[420px] w-full object-cover object-top lg:h-[560px]"
              />
            </div>
          </div>
        </section>

        <!-- ======================== Facilities =========================== -->
        <section v-if="facilityList.length" class="bg-neutral-100/40 py-16" aria-labelledby="facilities-heading">
          <div class="mx-auto w-full max-w-[1216px] px-4 sm:px-8">
            <p class="text-sm font-semibold uppercase leading-5 tracking-[2.88px] text-neutral-900">{{ facilitiesBlock.badge }}</p>
            <h2 id="facilities-heading" class="mt-3 text-3xl font-semibold leading-9 text-neutral-950 sm:text-5xl">
              {{ facilitiesBlock.title }}
            </h2>
            <div class="mt-8 flex gap-5 overflow-x-auto pb-4">
              <article
                v-for="facility in facilityList"
                :key="facility.title"
                class="w-80 shrink-0 overflow-hidden rounded-3xl bg-white shadow-[0px_18px_50px_0px_rgba(15,23,42,0.06)] outline outline-1 outline-offset-[-1px] outline-neutral-200"
              >
                <img :src="facility.image" :alt="facility.title" loading="lazy" class="h-60 w-full object-cover" />
                <p class="px-4 py-4 text-sm font-medium leading-5 text-neutral-500">{{ facility.title }}</p>
              </article>
            </div>
          </div>
        </section>

        <!-- ======================== Trust & quality ====================== -->
        <section v-if="standards.length" class="bg-neutral-100/40 py-16" aria-labelledby="trust-heading">
          <div class="mx-auto w-full max-w-[1180px] px-4 sm:px-8">
            <div class="flex flex-col items-center gap-4 text-center">
              <p class="inline-flex items-center gap-2 rounded-full bg-white px-4 py-2 text-sm font-medium leading-5 text-neutral-900 outline outline-1 outline-offset-[-1px] outline-neutral-200">
                <UiIcon name="shield" class="size-4 text-neutral-900" />
                {{ trust.badge }}
              </p>
              <h2 id="trust-heading" class="text-4xl font-semibold leading-10 text-neutral-950 sm:text-5xl">
                {{ trust.title }}
              </h2>
            </div>
            <div class="mt-10 flex flex-col gap-4">
              <article
                v-for="item in standards"
                :key="item.title"
                class="flex items-start gap-5 rounded-3xl bg-white p-6 shadow-[0px_10px_30px_0px_rgba(15,23,42,0.04)] outline outline-1 outline-offset-[-1px] outline-neutral-200"
              >
                <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-neutral-900/10">
                  <UiIcon :name="item.icon" class="size-5 text-red-600" />
                </span>
                <div>
                  <h3 class="text-xl font-semibold leading-7 text-neutral-950">{{ item.title }}</h3>
                  <p class="mt-1 text-base leading-6 text-neutral-500">{{ item.body }}</p>
                </div>
              </article>
            </div>
            <div v-if="isoCerts.length" class="mt-8 rounded-3xl bg-white p-6 shadow-[0px_10px_30px_0px_rgba(15,23,42,0.04)] outline outline-1 outline-offset-[-1px] outline-neutral-200 sm:p-8">
              <h3 class="text-xl font-semibold leading-7 text-neutral-950">Our ISO Certificates</h3>
              <p v-if="isoBody" class="mt-2 max-w-[820px] text-base leading-6 text-neutral-500">{{ isoBody }}</p>

              <div class="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-3">
                <a
                  v-for="cert in isoCerts"
                  :key="cert.standard"
                  :href="cert.image"
                  target="_blank"
                  rel="noopener noreferrer"
                  class="group overflow-hidden rounded-2xl outline outline-1 outline-offset-[-1px] outline-neutral-200"
                >
                  <img :src="cert.image" :alt="`${cert.standard} certificate`" loading="lazy" class="w-full bg-white object-contain" />
                  <div class="p-4">
                    <p class="text-base font-semibold leading-6 text-neutral-950">{{ cert.standard }}</p>
                    <p class="mt-1 text-sm leading-5 text-neutral-500">Certificate No: {{ cert.certificate_no }}</p>
                    <p class="mt-1 text-sm leading-5 text-neutral-500">{{ cert.scope }}</p>
                  </div>
                </a>
              </div>

              <p v-if="isoValid" class="mt-4 flex items-center gap-2 text-sm leading-5 text-neutral-500">
                <UiIcon name="check-circle" class="size-4 shrink-0 text-red-600" />
                {{ isoValid }}. Tap a certificate to view it in full.
              </p>
            </div>
          </div>
        </section>

        <!-- ======================== Closing CTA ========================== -->
        <section class="bg-neutral-100/40 px-4 py-16 sm:px-8">
          <div class="mx-auto flex w-full max-w-[1180px] flex-col items-center gap-6 rounded-3xl bg-white px-6 py-16 text-center shadow-[0px_16px_40px_0px_rgba(15,23,42,0.05)] outline outline-1 outline-offset-[-1px] outline-neutral-200 sm:px-10">
            <h2 class="max-w-[820px] text-4xl font-semibold leading-10 text-neutral-950 sm:text-5xl sm:leading-[48px]">
              Your Health Deserves Thoughtful Care.
            </h2>
            <p class="max-w-[760px] text-xl leading-8 text-neutral-500">
              Discover trusted medical care designed around you and your family.
            </p>
            <div class="flex flex-wrap items-center justify-center gap-4 pt-4">
              <Link
                href="/appointments/book"
                class="inline-flex h-12 items-center gap-4 rounded-full bg-red-600 px-5 text-base font-semibold leading-6 text-neutral-50 shadow-[0px_12px_30px_0px_rgba(220,38,38,0.28)] hover:bg-red-700"
              >
                <UiIcon name="calendar" class="size-4" />
                Book Appointment
              </Link>
              <Link
                href="/find-doctor"
                class="inline-flex h-12 items-center rounded-full bg-white px-7 text-base font-semibold leading-6 text-neutral-950 shadow-[0px_1px_2px_0px_rgba(0,0,0,0.05)] outline outline-1 outline-offset-[-1px] outline-neutral-200 hover:bg-gray-50"
              >
                Find a Doctor
              </Link>
            </div>
          </div>
        </section>
      </template>
    </div>
  </FrontendLayout>
</template>
