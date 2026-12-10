<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import EmptyState from '../../Components/EmptyState.vue'
import UiIcon from '../../Components/UiIcon.vue'
import FrontendLayout from '../../Layouts/FrontendLayout.vue'
import { useDoctorAvailability } from '../../Composables/useDoctorAvailability'

const { loadUpcoming, loadSlots } = useDoctorAvailability()

/**
 * A doctor's public profile.
 *
 * Layout matches the Figma doctor-profile frame. Everything shown comes
 * from the DOCTOR module and the availability API — names, dates and
 * slots are not frozen to the mock.
 */
const props = defineProps({
  doctor: { type: Object, default: null },
  colleagues: { type: Array, default: () => [] },
})

const booked = ref(false)
const shared = ref(false)
const consultationType = ref('In-Person')
const patientType = ref('New Patient')

const form = useForm({
  doctor_id: null,
  name: '',
  phone: '',
  email: '',
  consultation_type: consultationType.value,
  date: '',
  time: '',
  patient_type: patientType.value,
})

const schedules = computed(() => props.doctor?.schedules ?? [])
const expertises = computed(() => props.doctor?.expertises ?? [])

/**
 * The four brand tiles from the Figma/PDF hero. Always shown in this
 * order; a CMS url makes the tile a link, otherwise it stays visual.
 */
const SOCIALS = [
  { network: 'facebook', label: 'Facebook', icon: '/assets/icons/social-facebook.png' },
  { network: 'linkedin', label: 'LinkedIn', icon: '/assets/icons/social-linkedin.png' },
  { network: 'twitter', label: 'Twitter', icon: '/assets/icons/social-twitter.png' },
  { network: 'youtube', label: 'YouTube', icon: '/assets/icons/social-youtube.png' },
]

const socials = computed(() => {
  const raw = props.doctor?.social_links ?? {}
  const map = {}

  if (Array.isArray(raw)) {
    raw.forEach((entry) => {
      const network = String(entry?.network ?? '').toLowerCase()
      if (network) map[network] = entry.url || null
    })
  } else {
    Object.entries(raw).forEach(([network, url]) => {
      map[String(network).toLowerCase()] = url || null
    })
  }

  if (map.x && !map.twitter) map.twitter = map.x

  return SOCIALS.map((item) => ({
    ...item,
    url: map[item.network] || null,
  }))
})

const CHECKLIST = [
  { text: 'Bring previous medical reports', icon: 'clipboard' },
  { text: 'Bring your current medication list', icon: 'pill' },
  { text: 'Arrive a little early', icon: 'clock' },
  { text: 'Bring identification / documents required by AMZ', icon: 'id-card' },
]

const experienceLabel = computed(() => {
  const years = Number(props.doctor?.experience ?? 0)

  if (years > 0) {
    return `${years} years`
  }

  const label = String(props.doctor?.experience_label ?? '').trim()

  // Doc 9.1 item 9: hide the field rather than printing "Not recorded".
  return label || ''
})

function formatClock(value) {
  const match = String(value ?? '').match(/^(\d{1,2}):(\d{2})/)

  if (!match) {
    return String(value ?? '')
  }

  const hours = Number(match[1])
  const minutes = match[2]
  const suffix = hours >= 12 ? 'PM' : 'AM'
  const hour12 = hours % 12 || 12

  return `${hour12}:${minutes} ${suffix}`
}

const upcomingDates = ref([])
const slots = ref([])
const slotsLoading = ref(false)
const selectedIso = ref('')
const selectedTime = ref('')
const nextSlotLabel = ref('')

async function refreshUpcoming() {
  if (!props.doctor?.id) {
    upcomingDates.value = []
    nextSlotLabel.value = ''
    return
  }

  upcomingDates.value = await loadUpcoming(props.doctor.id, 5)

  if (!selectedIso.value && upcomingDates.value.length) {
    selectedIso.value = upcomingDates.value[0].date
  }

  if (upcomingDates.value.length) {
    const firstSlots = await loadSlots(props.doctor.id, upcomingDates.value[0].date)
    nextSlotLabel.value = firstSlots.find((slot) => slot.status === 'free')?.label ?? ''
  }
}

async function refreshSlots() {
  selectedTime.value = ''
  slots.value = []

  if (!props.doctor?.id || !selectedIso.value) {
    return
  }

  slotsLoading.value = true

  try {
    slots.value = await loadSlots(props.doctor.id, selectedIso.value)
    const firstFree = slots.value.find((slot) => slot.status === 'free')
    selectedTime.value = firstFree?.value ?? ''
  } finally {
    slotsLoading.value = false
  }
}

watch(selectedIso, () => {
  void refreshSlots()
})

onMounted(() => {
  void refreshUpcoming()
})

const nextAvailable = computed(() => {
  const first = upcomingDates.value[0]

  if (!first) return 'Not published'

  const day = `${first.weekday}, ${first.day}`

  return nextSlotLabel.value ? `${day} — ${nextSlotLabel.value}` : day
})

function statusLabel(status) {
  return status === 'available' ? 'Available' : 'Limited'
}

function scrollToBooking() {
  document.querySelector('#doctor-booking')?.scrollIntoView({ behavior: 'smooth', block: 'start' })
}

function scrollToSchedule() {
  document.querySelector('#consultation-schedule')?.scrollIntoView({ behavior: 'smooth', block: 'center' })
}

async function shareProfile() {
  const url = typeof window === 'undefined' ? '' : window.location.href
  const title = props.doctor?.name ?? 'AMZ Hospital'

  try {
    if (navigator.share) {
      await navigator.share({ title, url })
      shared.value = true
      return
    }
  } catch {
    // User cancelled the native share sheet.
  }

  try {
    await navigator.clipboard.writeText(url)
    shared.value = true
  } catch {
    shared.value = false
  }
}

function chooseSchedule(schedule) {
  const weekday = String(schedule.day ?? '').toUpperCase()
  const match = upcomingDates.value.find(
    (entry) => String(entry.weekday).toUpperCase() === weekday,
  )

  if (match) {
    selectedIso.value = match.date
  }

  scrollToBooking()
}

function confirmAppointment() {
  booked.value = false

  form.doctor_id = props.doctor?.id ?? null
  form.consultation_type = consultationType.value
  form.date = selectedIso.value
  form.time = selectedTime.value
  form.patient_type = patientType.value

  form.post('/appointments', {
    preserveScroll: true,
    onSuccess: () => {
      form.reset()
      booked.value = true
      void refreshUpcoming()
      void refreshSlots()
    },
    onError: () => {
      booked.value = false
    },
  })
}
</script>

<template>
  <Head :title="doctor ? `${doctor.name} | AMZ Hospital` : 'Doctor not found | AMZ Hospital'">
    <link rel="preconnect" href="https://fonts.bunny.net" />
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600" rel="stylesheet" />
  </Head>

  <FrontendLayout>
    <div class="bg-white text-neutral-950 antialiased" style="font-family: Inter, ui-sans-serif, system-ui, sans-serif">
      <div>
        <section v-if="!doctor" class="mx-auto max-w-3xl px-4 py-20 text-center">
          <h1 class="text-2xl font-bold text-neutral-950">We could not find that doctor.</h1>
          <p class="mt-2 text-sm text-gray-500">
            The profile may have been unpublished. Browse our consultants to find the right specialist.
          </p>
          <Link
            href="/find-doctor"
            class="mt-6 inline-flex items-center gap-2 rounded-full bg-red-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-red-700"
          >
            Find a doctor <UiIcon name="arrow-right" class="size-3.5" />
          </Link>
        </section>

        <template v-else>
          <!-- ========================= Breadcrumb ======================== -->
          <div class="mx-auto w-full max-w-[1216px] px-4 pt-4 sm:px-6">
            <nav class="flex items-center gap-2 py-4 text-sm leading-5 text-neutral-500" aria-label="Breadcrumb">
              <Link href="/" class="hover:text-neutral-950">Home</Link>
              <UiIcon name="chevron-right" class="size-3.5" />
              <Link href="/find-doctor" class="hover:text-neutral-950">Doctors</Link>
              <UiIcon name="chevron-right" class="size-3.5" />
              <span class="font-medium text-neutral-950">{{ doctor.name }}</span>
            </nav>
          </div>

          <!-- =========================== Hero ============================ -->
<!-- =========================== Hero ============================ -->
<section class="mx-auto w-full max-w-[1216px] px-4 sm:px-6">
  <div class="grid grid-cols-1 items-start gap-8 lg:grid-cols-[350px_minmax(0,1fr)] lg:gap-10">
    <!-- Left Column: Crisp 350x300 Native Aspect Ratio Card -->
    <div class="mx-auto w-full max-w-[350px] overflow-hidden rounded-3xl bg-gray-100 shadow-[0px_1px_3px_0px_rgba(0,0,0,0.10)] outline outline-1 outline-neutral-200 lg:mx-0">
      <img
        :src="doctor.image || '/assets/images/default-doctor.png'"
        :alt="doctor.name"
        class="aspect-[7/6] w-full object-cover object-top"
      />
    </div>

    <!-- Right Column: Polished Top Alignment & Hierarchy -->
    <div class="relative flex flex-col gap-5 pt-2 lg:pt-[32px]">
      <div
        class="mb-2 flex items-center gap-3 lg:absolute lg:right-0 lg:top-0 lg:mb-0 lg:gap-4"
        aria-label="Social media"
      >
        <component
          :is="social.url ? 'a' : 'span'"
          v-for="social in socials"
          :key="social.network"
          v-bind="social.url ? { href: social.url, target: '_blank', rel: 'noreferrer' } : {}"
          class="block size-10 shrink-0 transition-opacity hover:opacity-85"
          :aria-label="social.label"
        >
          <img :src="social.icon" :alt="social.label" class="size-10" width="40" height="40" />
        </component>
      </div>

      <div class="flex flex-col">
        <p class="text-[12px] font-semibold uppercase leading-4 tracking-[3.2px] text-[#171717]">
          {{ doctor.hospital || 'AMZ HOSPITAL' }}
        </p>
        <h1 class="mt-2.5 text-[30px] font-semibold leading-[34px] tracking-[-0.045em] text-[#0a0a0a] lg:text-[48px] lg:leading-[52px] lg:tracking-[-1.2px]">
          {{ doctor.name }}
        </h1>
        <div class="mt-2.5 flex flex-col gap-0.5">
          <p class="text-lg font-medium leading-7 text-[#0a0a0a]">
            {{ doctor.designation }}<span v-if="doctor.specialty"> — {{ doctor.specialty }}</span>
          </p>
          <p v-if="doctor.department" class="text-base leading-6 text-[#737373]">
            Department of {{ doctor.department.name }}, {{ doctor.hospital || 'AMZ Hospital Ltd.' }}
          </p>
        </div>
      </div>

      <p v-if="doctor.bio" class="max-w-[640px] text-base leading-[26px] text-neutral-500">
        {{ doctor.bio }}
      </p>

      <div class="flex items-center gap-3">
        <div class="flex items-center gap-0.5" aria-hidden="true">
          <svg
            v-for="star in 5"
            :key="star"
            class="size-4"
            :class="doctor.rating && star <= Math.round(doctor.rating) ? 'text-rose-400' : 'text-neutral-400'"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="1.33"
            stroke-linecap="round"
            stroke-linejoin="round"
          >
            <path d="M12 2.7l2.9 6 6.6.8-4.8 4.5 1.2 6.5L12 17.4l-5.9 3.1 1.2-6.5L2.5 9.5l6.6-.8z" />
          </svg>
        </div>
        <p class="text-sm leading-5 text-neutral-500">Patient feedback is collected after a confirmed visit.</p>
      </div>

      <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div
          v-for="card in [
            { label: 'Specialty', value: doctor.specialty || '', icon: 'stethoscope' },
            { label: 'Department', value: doctor.department?.name || '', icon: 'hospital' },
            { label: 'Experience', value: experienceLabel, icon: 'clock' },
          ].filter((card) => card.value)"
          :key="card.label"
          class="flex flex-col gap-1 rounded-2xl bg-gray-50 p-4 outline outline-1 outline-neutral-200"
        >
          <div class="flex items-center gap-1.5">
            <UiIcon :name="card.icon" class="size-4 text-rose-400" />
            <span class="text-xs font-medium uppercase leading-4 tracking-tight text-neutral-500">
              {{ card.label }}
            </span>
          </div>
          <p class="text-sm font-medium leading-5 text-neutral-950">{{ card.value }}</p>
        </div>
      </div>

      <div class="flex flex-wrap items-center gap-3 pt-1">
        <button
          type="button"
          class="inline-flex h-12 items-center justify-center gap-2 rounded-full bg-red-600 px-5 text-sm font-semibold uppercase tracking-[0.35px] text-neutral-50 shadow-[0px_1px_3px_0px_rgba(0,0,0,0.10)] transition-colors hover:bg-red-700"
          @click="scrollToBooking"
        >
          <UiIcon name="calendar-add" class="size-4" />
          Book Appointment
        </button>

        <button
          type="button"
          class="inline-flex h-12 items-center justify-center gap-2 rounded-full px-5 text-sm font-semibold uppercase tracking-[0.35px] text-neutral-950 outline outline-1 outline-neutral-200 transition-colors hover:bg-gray-50"
          @click="scrollToSchedule"
        >
          <UiIcon name="calendar" class="size-4 text-red-600" />
          View Schedule
        </button>

        <button
          type="button"
          class="flex size-12 shrink-0 items-center justify-center rounded-full bg-white text-red-600 outline outline-1 outline-neutral-200 transition-colors hover:bg-gray-50"
          :aria-label="shared ? 'Profile link copied' : `Share ${doctor.name}'s profile`"
          @click="shareProfile"
        >
          <UiIcon name="heart" class="size-4" />
        </button>
      </div>
    </div>
  </div>
</section>



          <!-- ================ Is this the right doctor? ================== -->
          <section class="mx-auto mt-16 w-full max-w-[1216px] px-4 sm:px-6 lg:mt-20">
            <div class="grid grid-cols-1 items-start gap-8 lg:grid-cols-[minmax(0,1fr)_384px]">
              <div>
                <h2 class="text-4xl font-semibold leading-10 tracking-tight text-neutral-950">
                  Is This the Right Doctor for You?
                </h2>
                <p class="mt-2 text-base leading-6 text-neutral-500">
                  Conditions and concerns this specialist commonly helps patients with.
                </p>

                <div v-if="expertises.length" class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2">
                  <article
                    v-for="item in expertises"
                    :key="item.title"
                    class="flex min-h-[116px] items-start gap-4 rounded-2xl bg-white p-6 outline outline-1 outline-neutral-200"
                  >
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-gray-50">
                      <UiIcon :name="item.icon || 'check-circle'" class="size-5 text-neutral-900" />
                    </span>
                    <div>
                      <h3 class="text-base font-medium leading-6 text-neutral-950">{{ item.title }}</h3>
                      <p class="mt-0.5 text-sm leading-5 text-neutral-500">{{ item.description }}</p>
                    </div>
                  </article>
                </div>

                <!-- Doc 9.1 item 9: admin-facing text is not shown to patients. -->
                <EmptyState
                  v-else
                  class="mt-6"
                  title="Focus areas are being updated"
                  description="Please call 10699 and our team will help you with this consultant's areas of expertise."
                  compact
                />

                <Link
                  v-if="doctor.department"
                  :href="doctor.department.url"
                  class="mt-4 inline-flex items-center gap-1.5 text-sm font-semibold text-neutral-900 hover:text-red-600"
                >
                  View Full Expertise
                  <UiIcon name="arrow-right" class="size-4" />
                </Link>
              </div>

              <aside class="rounded-3xl bg-white p-6 outline outline-1 outline-neutral-200">
                <h3 class="text-xl font-semibold leading-7 text-neutral-950">Before You Book</h3>
                <div class="mt-4 flex flex-col gap-2">
                  <div
                    v-for="row in [
                      { label: 'Specialty', value: doctor.specialty || '', icon: 'stethoscope' },
                      { label: 'Consultation', value: 'In-person', icon: 'users' },
                      { label: 'Location', value: doctor.location || doctor.hospital || '', icon: 'map-pin' },
                      { label: 'Next available', value: nextAvailable, icon: 'clock' },
                    ].filter((row) => row.value)"
                    :key="row.label"
                    class="flex items-center gap-3 rounded-xl bg-gray-50 p-3"
                  >
                    <UiIcon :name="row.icon" class="size-5 shrink-0 text-neutral-900" />
                    <div class="min-w-0">
                      <p class="text-xs font-normal uppercase leading-4 tracking-tight text-neutral-500">
                        {{ row.label }}
                      </p>
                      <p class="truncate text-sm font-medium leading-5 text-neutral-950">{{ row.value }}</p>
                    </div>
                  </div>
                </div>
                <button
                  type="button"
                  class="mt-4 flex h-12 w-full items-center justify-center rounded-full bg-red-600 px-4 text-sm font-semibold uppercase tracking-[0.35px] text-white hover:bg-red-700"
                  @click="scrollToBooking"
                >
                  Book Appointment
                </button>
              </aside>
            </div>
          </section>

          <!-- ==================== Choose a convenient time =============== -->
          <section id="doctor-booking" class="mt-16 bg-gray-50 px-4 py-16 sm:px-6 lg:px-20">
            <div class="mx-auto w-full max-w-[1280px]">
              <h2 class="text-4xl font-semibold leading-10 tracking-tight text-neutral-950">
                Choose a Convenient Time
              </h2>
              <p class="mt-2 text-base leading-6 text-neutral-500">
                A calm, four-step booking experience — only the essentials.
              </p>

              <div class="mt-8 rounded-3xl bg-white p-6 outline outline-1 outline-neutral-200 lg:p-8">
                <div class="flex flex-col gap-8">
                  <!-- 01 -->
                  <div class="flex flex-col gap-4">
                    <div class="flex items-center gap-3">
                      <span class="flex size-7 items-center justify-center rounded-full bg-neutral-900 text-xs font-semibold leading-4 text-neutral-50">
                        01
                      </span>
                      <p class="text-lg font-medium leading-7 text-neutral-950">Select Consultation Type</p>
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                      <button
                        v-for="type in [
                          { value: 'In-Person', caption: 'Visit AMZ Hospital', icon: 'hospital' },
                          { value: 'Online', caption: 'Available if verified', icon: 'video' },
                        ]"
                        :key="type.value"
                        type="button"
                        class="flex items-center gap-3 rounded-2xl bg-white p-5 outline outline-1 outline-neutral-200"
                        :class="consultationType === type.value ? 'shadow-[0px_1px_3px_0px_rgba(0,0,0,0.10)]' : ''"
                        @click="consultationType = type.value"
                      >
                        <span
                          class="flex size-4 shrink-0 items-center justify-center rounded-full border"
                          :class="consultationType === type.value ? 'border-neutral-900' : 'border-neutral-200'"
                        >
                          <span v-if="consultationType === type.value" class="size-1.5 rounded-full bg-neutral-900"></span>
                        </span>
                        <UiIcon :name="type.icon" class="size-5 shrink-0 text-neutral-900" />
                        <span class="text-left">
                          <span class="block text-base font-medium leading-6 text-neutral-950">{{ type.value }}</span>
                          <span class="block text-sm leading-5 text-neutral-500">{{ type.caption }}</span>
                        </span>
                      </button>
                    </div>
                  </div>

                  <!-- 02 -->
                  <div class="flex flex-col gap-4">
                    <div class="flex items-center gap-3">
                      <span class="flex size-7 items-center justify-center rounded-full bg-neutral-900 text-xs font-semibold leading-4 text-neutral-50">
                        02
                      </span>
                      <p class="text-lg font-medium leading-7 text-neutral-950">Choose Date</p>
                    </div>
                    <div v-if="upcomingDates.length" class="grid grid-cols-3 gap-2 sm:grid-cols-5">
                      <button
                        v-for="entry in upcomingDates"
                        :key="entry.date"
                        type="button"
                        class="flex h-16 flex-col items-center justify-center gap-1.5 rounded-2xl bg-white py-3 text-neutral-950 outline outline-1 outline-neutral-200"
                        :class="selectedIso === entry.date ? 'shadow-[0px_1px_3px_0px_rgba(0,0,0,0.10)] ring-1 ring-neutral-900' : ''"
                        @click="selectedIso = entry.date"
                      >
                        <span class="text-xs font-medium leading-4">{{ String(entry.weekday).toUpperCase() }}</span>
                        <span class="text-base font-semibold leading-6">{{ entry.day }}</span>
                      </button>
                    </div>
                    <p v-else class="text-sm text-neutral-500">
                      No consultation days have been published for this doctor yet.
                    </p>
                  </div>

                  <!-- 03 -->
                  <div class="flex flex-col gap-4">
                    <div class="flex items-center gap-3">
                      <span class="flex size-7 items-center justify-center rounded-full bg-neutral-900 text-xs font-semibold leading-4 text-neutral-50">
                        03
                      </span>
                      <p class="text-lg font-medium leading-7 text-neutral-950">Available Time</p>
                    </div>
                    <p v-if="slotsLoading" class="text-sm text-neutral-500">Loading slots…</p>
                    <div v-else-if="slots.length" class="flex flex-wrap gap-3">
                      <button
                        v-for="slot in slots"
                        :key="slot.value"
                        type="button"
                        class="rounded-full px-5 py-2.5 text-sm font-medium leading-5 disabled:cursor-not-allowed"
                        :class="{
                          'bg-neutral-900 text-neutral-50': slot.status === 'free' && selectedTime === slot.value,
                          'text-neutral-950 outline outline-1 outline-neutral-200': slot.status === 'free' && selectedTime !== slot.value,
                          'bg-neutral-100 text-neutral-400 line-through': slot.status === 'booked',
                          'bg-neutral-100 text-neutral-400': slot.status === 'expired',
                        }"
                        :disabled="slot.status !== 'free'"
                        :title="slot.status === 'booked' ? 'Already booked' : (slot.status === 'expired' ? 'Already passed' : slot.range)"
                        @click="selectedTime = slot.value"
                      >
                        {{ slot.label }}
                      </button>
                    </div>
                    <p v-else class="text-sm text-neutral-500">
                      {{ selectedIso ? 'No free slots on this day.' : 'Select a date to see available times.' }}
                    </p>
                  </div>

                  <!-- 04 -->
                  <div class="flex flex-col gap-4">
                    <div class="flex items-center gap-3">
                      <span class="flex size-7 items-center justify-center rounded-full bg-neutral-900 text-xs font-semibold leading-4 text-neutral-50">
                        04
                      </span>
                      <p class="text-lg font-medium leading-7 text-neutral-950">Patient Information</p>
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                      <label class="flex flex-col gap-1.5">
                        <span class="text-sm font-medium leading-5 text-neutral-950">Name</span>
                        <input
                          v-model="form.name"
                          type="text"
                          placeholder="Full name"
                          class="h-9 rounded-xl bg-white px-3 text-sm outline outline-1 outline-neutral-200 placeholder:text-neutral-500"
                        />
                      </label>
                      <label class="flex flex-col gap-1.5">
                        <span class="text-sm font-medium leading-5 text-neutral-950">Phone</span>
                        <input
                          v-model="form.phone"
                          type="tel"
                          placeholder="+880"
                          class="h-9 rounded-xl bg-white px-3 text-sm outline outline-1 outline-neutral-200 placeholder:text-neutral-500"
                        />
                      </label>
                      <label class="flex flex-col gap-1.5">
                        <span class="text-sm font-medium leading-5 text-neutral-950">Email</span>
                        <input
                          v-model="form.email"
                          type="email"
                          placeholder="you@email.com"
                          class="h-9 rounded-xl bg-white px-3 text-sm outline outline-1 outline-neutral-200 placeholder:text-neutral-500"
                        />
                      </label>
                      <label class="flex flex-col gap-1.5">
                        <span class="text-sm font-medium leading-5 text-neutral-950">Patient Type</span>
                        <select
                          v-model="patientType"
                          class="h-9 w-full rounded-xl bg-white px-3 text-sm text-neutral-950 shadow-[0px_1px_2px_0px_rgba(0,0,0,0.05)] outline outline-1 outline-neutral-200"
                        >
                          <option>New Patient</option>
                          <option>Returning Patient</option>
                        </select>
                      </label>
                    </div>
                  </div>
                </div>

                <button
                  type="button"
                  class="mt-8 flex h-12 w-full items-center justify-center rounded-full bg-red-600 px-4 text-sm font-semibold uppercase tracking-[0.35px] text-white hover:bg-red-700 disabled:opacity-50"
                  :disabled="form.processing || !selectedIso || !selectedTime"
                  @click="confirmAppointment"
                >
                  {{ form.processing ? 'Sending…' : 'Confirm Appointment' }}
                </button>

                <p v-if="booked" class="mt-3 rounded-xl bg-emerald-50 p-3 text-sm text-emerald-800" role="status">
                  Request received. Our team will confirm your appointment by phone.
                </p>
                <p
                  v-else-if="form.errors.appointment || Object.keys(form.errors).length"
                  class="mt-3 rounded-xl bg-rose-50 p-3 text-sm text-rose-800"
                  role="alert"
                >
                  {{ form.errors.appointment || 'Please check the details above and try again.' }}
                </p>
              </div>
            </div>
          </section>

          <!-- ============ Before you visit + Consultation schedule ======== -->
          <section class="mx-auto w-full max-w-[1216px] px-4 py-16 sm:px-6">
            <div class="grid grid-cols-1 gap-8 lg:grid-cols-2">
              <div>
                <h2 class="text-4xl font-semibold leading-10 tracking-tight text-neutral-950">Before You Visit</h2>
                <p class="mt-2 text-base leading-6 text-neutral-500">
                  A short checklist to make your appointment smooth.
                </p>
                <div class="mt-6 rounded-3xl bg-white p-6 outline outline-1 outline-neutral-200">
                  <div class="flex flex-col gap-1">
                    <div v-for="item in CHECKLIST" :key="item.text" class="flex items-center gap-3 py-1">
                      <UiIcon :name="item.icon" class="size-5 shrink-0 text-neutral-900" />
                      <span class="text-sm leading-5 text-neutral-950">{{ item.text }}</span>
                    </div>
                  </div>
                  <Link
                    href="/appointments/guide"
                    class="mt-3 inline-flex items-center gap-1.5 text-sm font-semibold text-neutral-900 hover:text-red-600"
                  >
                    View Appointment Guide
                    <UiIcon name="arrow-right" class="size-4" />
                  </Link>
                </div>
              </div>

              <div id="consultation-schedule">
                <h2 class="text-4xl font-semibold leading-10 tracking-tight text-neutral-950">Consultation Schedule</h2>
                <p class="mt-2 text-base leading-6 text-neutral-500">Verified weekly availability.</p>
                <div class="mt-6 flex flex-col gap-3">
                  <div
                    v-for="schedule in schedules"
                    :key="`${schedule.day}-${schedule.start_time}`"
                    class="flex items-center justify-between gap-3 rounded-2xl bg-white p-5 outline outline-1 outline-neutral-200"
                  >
                    <div class="min-w-0">
                      <p class="text-sm font-semibold uppercase leading-5 text-neutral-950">{{ schedule.day }}</p>
                      <p class="text-sm leading-5 text-neutral-500">
                        {{ formatClock(schedule.start_time) }} – {{ formatClock(schedule.end_time) }}
                      </p>
                    </div>
                    <div class="flex shrink-0 items-center gap-3">
                      <span class="rounded-full bg-neutral-100 px-2 py-0.5 text-xs font-medium leading-4 text-neutral-900 outline outline-1 outline-neutral-200">
                        {{ statusLabel(schedule.availability_status) }}
                      </span>
                      <button
                        type="button"
                        class="inline-flex h-8 items-center rounded-full bg-red-600 px-3 text-sm font-medium text-white hover:bg-red-700"
                        @click="chooseSchedule(schedule)"
                      >
                        Book This Time
                      </button>
                    </div>
                  </div>
                  <p v-if="!schedules.length" class="text-sm text-neutral-500">
                    No weekly schedule has been published yet.
                  </p>
                </div>
              </div>
            </div>
          </section>
        </template>
      </div>
    </div>
  </FrontendLayout>
</template>
