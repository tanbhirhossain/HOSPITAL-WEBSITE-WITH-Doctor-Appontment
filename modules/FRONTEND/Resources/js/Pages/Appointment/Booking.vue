<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import UiIcon from '../../Components/UiIcon.vue'
import FrontendLayout from '../../Layouts/FrontendLayout.vue'
import { useDoctorAvailability } from '../../Composables/useDoctorAvailability'

const { loadMonth, loadSlots } = useDoctorAvailability()

const props = defineProps({
  departments: { type: Array, default: () => [] },
  available: { type: Boolean, default: false },
  reference: { type: String, default: null },
})

const STEPS = ['Choose Department', 'Select Doctor', 'Date & Time', 'Your Details']
const WEEKDAYS = ['SUN', 'MON', 'TUE', 'WED', 'THU', 'FRI', 'SAT']
const TRUST = [
  ['shield', 'Secure Booking'],
  ['clock', 'Fast Confirmation'],
  ['users', 'Expert Specialists'],
  ['phone', '24/7 Support'],
]
const GENDERS = [
  ['any', 'Any'],
  ['male', 'Male'],
  ['female', 'Female'],
]
const PATIENT_GENDERS = ['male', 'female', 'other']
const VISIT_TYPES = [
  ['in-person', 'In-Person'],
  ['video-call', 'Video Call'],
]

const step = ref(1)
const doctors = ref([])
const doctorsLoading = ref(false)
const slots = ref([])
const slotsLoading = ref(false)

/**
 * date => { available, free, total } for the month on screen.
 *
 * Without this the calendar enabled every date that was not in the past,
 * so a visitor could pick a weekday the doctor does not work and only
 * then be told there were no slots.
 */
const availability = ref({})
const availabilityLoading = ref(false)
const search = ref('')
const booking = ref(false)

// Sidebar filters. Applied on top of the doctors already loaded for the
// chosen department, so narrowing is instant and needs no round trip.
const pickedSpecialties = ref([])
const availableOnly = ref(false)
const pickedLocation = ref('any')
const minExperience = ref('any')

// doctor_gender is the sidebar filter; gender is the patient's own answer
// on step 4. They were both called `gender`, and in an object literal the
// last key wins - so the filter silently read as '' and the endpoint,
// which only accepts any|male|female, rejected every doctor lookup.
const form = useForm({
  department_id: null,
  doctor_gender: 'any',
  doctor_id: null,
  date: '',
  time: '',
  name: '',
  phone: '+880',
  email: '',
  age: '',
  gender: '',
  visit_type: 'in-person',
  notes: '',
  special_assistance: false,
  report: null,
})

const month = ref(new Date())

const department = computed(() =>
  props.departments.find((d) => d.id === form.department_id) ?? null,
)
const doctor = computed(() => doctors.value.find((d) => d.id === form.doctor_id) ?? null)

const filteredDoctors = computed(() => {
  const q = search.value.trim().toLowerCase()

  return doctors.value.filter((d) => {
    if (q && !(d.name ?? '').toLowerCase().includes(q)) return false
    if (pickedSpecialties.value.length && !pickedSpecialties.value.includes(d.specialty ?? '')) return false
    if (availableOnly.value && !d.available) return false
    if (pickedLocation.value !== 'any' && (d.location ?? '') !== pickedLocation.value) return false

    if (minExperience.value !== 'any') {
      const years = Number(d.experience ?? 0)
      if (minExperience.value === '20plus' && years < 20) return false
      if (minExperience.value === '10plus' && years < 10) return false
    }

    return true
  })
})

/* Sidebar options are drawn from the doctors actually on offer, so a
   group never lists a value that would return nothing. */
const specialtyOptions = computed(() =>
  [...new Set(doctors.value.map((d) => d.specialty).filter(Boolean))].sort(),
)
const locationOptions = computed(() =>
  [...new Set(doctors.value.map((d) => d.location).filter(Boolean))].sort(),
)

const filtersActive = computed(
  () =>
    pickedSpecialties.value.length > 0 ||
    availableOnly.value ||
    pickedLocation.value !== 'any' ||
    minExperience.value !== 'any' ||
    form.doctor_gender !== 'any',
)

function resetFilters() {
  pickedSpecialties.value = []
  availableOnly.value = false
  pickedLocation.value = 'any'
  minExperience.value = 'any'
  form.doctor_gender = 'any'
  if (form.department_id) loadDoctors(form.department_id, 'any')
}

function chooseDepartment(dept) {
  form.department_id = dept.id
  form.doctor_id = null
  form.date = ''
  form.time = ''
  doctors.value = []
  slots.value = []
  loadDoctors(dept.id)
  step.value = 2
  window.scrollTo({ top: 0, behavior: 'smooth' })
}

async function loadDoctors(id, gender = form.doctor_gender) {
  doctorsLoading.value = true

  try {
    const params = new URLSearchParams({
      department_id: String(id),
      gender: String(gender),
    })
    const res = await fetch(`/appointments/doctors?${params}`, {
      headers: { Accept: 'application/json' },
    })
    const json = await res.json()

    doctors.value = json.doctors ?? []
  } catch {
    doctors.value = []
  } finally {
    doctorsLoading.value = false
  }
}

function chooseDoctor(doc) {
  form.doctor_id = doc.id
  form.date = ''
  form.time = ''
  slots.value = []
  step.value = 3
  window.scrollTo({ top: 0, behavior: 'smooth' })
}

function resetDepartment() {
  form.department_id = null
  form.doctor_id = null
  form.date = ''
  form.time = ''
  doctors.value = []
  slots.value = []
}

/* --------------------------- Arriving deep-linked ----------------------- */
/**
 * Jump straight to Step 3 when the visitor already picked a doctor.
 *
 * Every "Book" button on Find Doctor, the department pages and the centre
 * pages links to /appointments/book?doctor=<id>. Steps 1 and 2 asked the
 * visitor to choose a department and a consultant they had just chosen, so
 * the link carries the answer instead.
 *
 * The department is derived from the doctor rather than passed alongside it,
 * so the two can never disagree. It is filled in only after the doctor list
 * for that department has loaded, which is what lets Step 2 and the header
 * summary show the right department if the visitor steps back.
 *
 * The query string is read here rather than through Inertia props on
 * purpose: the URL stays honest and shareable, and no server round trip is
 * needed to honour it.
 */
async function applyDeepLink() {
  const params = new URLSearchParams(window.location.search)
  const doctorId = Number(params.get('doctor'))

  if (!Number.isInteger(doctorId) || doctorId <= 0) return

  // The step 2 list is fetched per department, and the link does not say
  // which one, so ask with no filter and find the doctor among the results.
  doctorsLoading.value = true

  try {
    const res = await fetch('/appointments/doctors?gender=any', {
      headers: { Accept: 'application/json' },
    })
    const json = await res.json()
    doctors.value = json.doctors ?? []
  } catch {
    doctors.value = []
  } finally {
    doctorsLoading.value = false
  }

  const picked = doctors.value.find((d) => d.id === doctorId)

  if (!picked) return

  form.department_id = picked.department?.id ?? null
  form.doctor_id = picked.id
  form.date = ''
  form.time = ''
  slots.value = []
  step.value = 3
}

onMounted(applyDeepLink)

/* ------------------------------ Calendar ------------------------------- */
const monthLabel = computed(() =>
  month.value.toLocaleDateString('en-US', { month: 'long', year: 'numeric' }),
)

const calendarDays = computed(() => {
  const first = new Date(month.value.getFullYear(), month.value.getMonth(), 1)
  const startPad = first.getDay()
  const daysInMonth = new Date(
    month.value.getFullYear(),
    month.value.getMonth() + 1,
    0,
  ).getDate()
  const cells = []

  for (let i = 0; i < startPad; i += 1) cells.push(null)
  for (let d = 1; d <= daysInMonth; d += 1) {
    cells.push(new Date(month.value.getFullYear(), month.value.getMonth(), d))
  }
  return cells
})

const today = new Date()
today.setHours(0, 0, 0, 0)

function isPast(day) {
  return day ? day < today : true
}

function iso(day) {
  if (!day) return ''
  const m = String(day.getMonth() + 1).padStart(2, '0')
  const d = String(day.getDate()).padStart(2, '0')
  return `${day.getFullYear()}-${m}-${d}`
}

/**
 * Days the doctor cannot be booked on: already gone, not a working day,
 * or every slot taken.
 */
function dateState(day) {
  if (!day) return 'empty'
  if (isPast(day)) return 'past'

  const key = iso(day)

  if (availabilityLoading.value) return 'checking'
  if (!Object.prototype.hasOwnProperty.call(availability.value, key)) return 'unavailable'

  return availability.value[key]?.available ? 'available' : 'unavailable'
}

function slotTitle(slot) {
  if (slot.status === 'booked') return `${slot.range} - fully booked`
  if (slot.status === 'expired') return `${slot.range} - already passed`

  return `${slot.range} - ${slot.remaining} of ${slot.capacity} places left`
}

async function loadAvailability() {
  if (!form.doctor_id) {
    availability.value = {}
    return
  }

  const y = month.value.getFullYear()
  const m = String(month.value.getMonth() + 1).padStart(2, '0')
  availabilityLoading.value = true

  try {
    availability.value = await loadMonth(form.doctor_id, y, Number(m))
  } catch {
    // A failed lookup must not silently re-open every date: nothing is
    // known, so nothing is selectable.
    availability.value = {}
  } finally {
    availabilityLoading.value = false
  }
}

async function pickDate(day) {
  if (!day || isPast(day)) return

  form.date = iso(day)
  form.time = ''
  slots.value = []
  slotsLoading.value = true

  try {
    slots.value = await loadSlots(form.doctor_id, form.date)
  } catch {
    slots.value = []
  } finally {
    slotsLoading.value = false
  }
}

function shiftMonth(delta) {
  month.value = new Date(month.value.getFullYear(), month.value.getMonth() + delta, 1)
  loadAvailability()
}

watch(
  () => form.doctor_id,
  (id) => {
    form.date = ''
    slots.value = []
    availability.value = {}

    if (id) {
      loadAvailability()
    }
  },
)

/* ------------------------------- Submit -------------------------------- */
function submit() {
  booking.value = true

  form.post('/appointments/book', {
    preserveScroll: true,
    onSuccess: () => {
      step.value = 5
      booking.value = false
    },
    onError: () => {
      booking.value = false
    },
  })
}

const canContinue = computed(() => {
  if (step.value === 1) return form.department_id !== null
  if (step.value === 2) return form.doctor_id !== null
  if (step.value === 3) return form.date !== '' && form.time !== ''
  return true
})

function next() {
  if (canContinue.value && step.value < 4) step.value += 1
}

function back() {
  if (step.value > 1) step.value -= 1
}

const prettyDate = computed(() => {
  if (!form.date) return ''
  return new Date(`${form.date}T00:00:00`).toLocaleDateString('en-US', {
    month: 'long',
    day: 'numeric',
    year: 'numeric',
  })
})

const selectedSlotLabel = computed(
  () => slots.value.find((s) => s.value === form.time)?.label ?? form.time,
)

const visitLabel = computed(
  () => VISIT_TYPES.find(([value]) => value === form.visit_type)?.[1] ?? '',
)

function downloadSlip() {
  const ref = props.reference
  const lines = [
    'AMZ HOSPITAL - APPOINTMENT SLIP',
    '',
    ref ? `Reference: #${ref}` : 'Reference: pending',
    `Patient: ${form.name}`,
    `Phone: ${form.phone}`,
    form.email ? `Email: ${form.email}` : null,
    `Doctor: ${doctor.value?.name ?? 'To be confirmed'}`,
    `Department: ${department.value?.name ?? '-'}`,
    `Date: ${prettyDate.value}`,
    `Time: ${selectedSlotLabel.value}`,
    `Visit type: ${visitLabel.value}`,
    '',
    'Status: pending confirmation by the hospital.',
    'Please bring any previous reports and your identification.',
    'Need help? Call 10699.',
  ].filter(Boolean)

  const blob = new Blob([lines.join('\n')], { type: 'text/plain' })
  const url = URL.createObjectURL(blob)
  const a = document.createElement('a')

  a.href = url
  a.download = `AMZ-appointment-${(ref || 'draft').replace('#', '')}.txt`
  a.click()
  URL.revokeObjectURL(url)
}

function startOver() {
  form.reset()
  form.phone = '+880'
  form.visit_type = 'in-person'
  form.doctor_gender = 'any'
  doctors.value = []
  slots.value = []
  step.value = 1
}
</script>

<template>
  <Head title="Book an Appointment | AMZ Hospital" />

  <FrontendLayout>
    <div class="bg-neutral-50 text-neutral-950 antialiased">
      <div>
        <!-- =========================== Intro ============================ -->
        <section class="mx-auto w-full max-w-[1280px] px-5 pt-10 md:px-16 md:pt-12">
          <div class="rounded-3xl bg-gray-50 p-6 shadow-[0px_10px_30px_0px_rgba(17,24,39,0.04)] md:p-8">
            <span class="inline-flex items-center gap-2 rounded-full bg-red-600/10 px-4 py-2 text-sm font-medium leading-5 text-red-600">
              <UiIcon name="calendar-add" class="size-4" />Book an Appointment
            </span>
            <h1 class="mt-6 text-4xl font-semibold leading-[45px] text-gray-900 md:text-5xl md:leading-[52px]">
              {{ step === 5 ? 'Appointment Confirmed!' : 'Book Your Appointment' }}
            </h1>
            <p class="mt-4 max-w-[672px] text-base leading-7 text-neutral-500 md:text-lg md:leading-8">
              {{ step === 5
                ? "Thank you. Your appointment request is received. You will get an SMS with your serial. For changes, call 10699."
                : 'Choose your department, doctor and time, and get your serial in a few simple steps.' }}
            </p>
          </div>

          <!-- Step rail -->
          <div v-if="step < 5" class="mt-8 rounded-3xl bg-gray-50 p-6 shadow-[0px_10px_30px_0px_rgba(17,24,39,0.04)]">
            <div class="flex flex-wrap items-center gap-4">
              <template v-for="(label, index) in STEPS" :key="label">
                <div
                  class="flex items-center gap-3 rounded-full px-5 py-3 text-sm"
                  :class="index + 1 <= step
                    ? 'bg-red-600 font-semibold text-white'
                    : 'bg-neutral-100 font-medium text-neutral-500'"
                >
                  <span
                    class="grid size-4 place-items-center rounded-full"
                    :class="index + 1 <= step ? 'text-white' : ''"
                  >
                    <UiIcon v-if="index + 1 < step" name="check" class="size-4" />
                    <span v-else class="text-xs font-semibold">{{ index + 1 }}</span>
                  </span>
                  {{ label }}
                </div>
                <div
                  v-if="index < STEPS.length - 1"
                  class="hidden h-px flex-1 bg-neutral-200 md:block"
                ></div>
              </template>
            </div>
          </div>
        </section>

        <!-- ====================== Step 1 — Department ===================== -->
        <section v-if="step === 1" class="mx-auto w-full max-w-[1280px] px-5 py-10 md:px-16">
          <h2 class="text-3xl font-semibold leading-9 text-gray-900">Choose a Department</h2>
          <p class="mt-2 text-base leading-6 text-neutral-500">
            Select the medical department that best matches your needs.
          </p>

          <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <button
              v-for="dept in departments"
              :key="dept.id"
              type="button"
              class="relative rounded-3xl bg-gray-50 p-6 text-left shadow-[0px_10px_30px_0px_rgba(17,24,39,0.05)] outline outline-1 outline-offset-[-1px] transition"
              :class="form.department_id === dept.id
                ? 'outline-red-600/20'
                : 'outline-neutral-200 hover:outline-neutral-300'"
              @click="chooseDepartment(dept)"
            >
              <span
                v-if="form.department_id === dept.id"
                class="absolute right-4 top-4 grid size-8 place-items-center rounded-full bg-red-600 text-white"
              >
                <UiIcon name="check" class="size-4" />
              </span>
              <span class="grid size-12 place-items-center rounded-2xl bg-white">
                <UiIcon name="hospital" class="size-6 text-red-600" />
              </span>
              <h3 class="mt-4 text-xl font-semibold leading-7 text-gray-900">{{ dept.name }}</h3>
              <p
                v-if="dept.description"
                class="mt-2 line-clamp-1 text-sm leading-6 text-neutral-500"
                :title="dept.description"
              >{{ dept.description }}</p>
              <span class="mt-3 block text-xs text-neutral-400">
                {{ dept.doctors_count === 1 ? '1 consultant' : `${dept.doctors_count ?? 0} consultants` }}
              </span>
            </button>
          </div>

          <div class="mt-8">
            <button
              type="button"
              class="h-16 w-full rounded-full bg-red-600 text-lg font-semibold leading-7 text-neutral-50 shadow-[0px_18px_40px_0px_rgba(227,6,19,0.22)] disabled:opacity-40"
              :disabled="!canContinue"
              @click="next"
            >
              Next: Select Doctor →
            </button>
          </div>

          <div class="mt-8 grid grid-cols-2 gap-4 md:grid-cols-4">
            <div
              v-for="t in TRUST"
              :key="t[1]"
              class="flex flex-col items-center gap-3 rounded-3xl bg-gray-50 p-5 text-center shadow-[0px_10px_30px_0px_rgba(17,24,39,0.04)]"
            >
              <UiIcon :name="t[0]" class="size-5 text-neutral-500" />
              <span class="text-sm font-medium leading-5 text-neutral-500">{{ t[1] }}</span>
            </div>
          </div>
        </section>

        <!-- ======================= Step 2 — Doctor ======================= -->
        <section v-if="step === 2" class="mx-auto w-full max-w-[1280px] px-5 py-10 md:px-16">
          <div class="flex flex-wrap items-center gap-3">
            <span class="inline-flex items-center gap-3 rounded-full bg-red-600 px-5 py-3 text-sm font-semibold text-white">
              {{ department?.name ?? 'Department' }} ×
            </span>
            <button type="button" class="text-sm font-medium text-red-600" @click="resetDepartment">
              Reset
            </button>
          </div>

          <div class="mt-8 flex flex-col gap-6 lg:flex-row">
            <!-- Main column -->
            <div class="min-w-0 flex-1">
              <h2 class="text-4xl font-semibold leading-6 text-neutral-950">Select Your Doctor</h2>
              <p class="mt-2 text-base leading-7 text-neutral-500">
                Choose from our board-certified {{ department?.name ?? '' }} specialists.
              </p>

              <div class="mt-6 flex items-center gap-3 rounded-2xl bg-white px-5 py-4 outline outline-1 outline-offset-[-1px] outline-neutral-200">
                <UiIcon name="search" class="size-5 text-neutral-500" />
                <input
                  v-model="search"
                  type="search"
                  placeholder="Search doctors by name..."
                  class="w-full bg-transparent text-base leading-6 text-neutral-500 outline-none"
                />
              </div>

              <div class="mt-5 flex flex-col gap-5">
                <p v-if="doctorsLoading" class="text-sm text-neutral-500">Loading doctors…</p>
                <p v-else-if="!filteredDoctors.length" class="text-sm text-neutral-500">
                  No doctors match this search.
                </p>

                <button
                  v-for="doc in filteredDoctors"
                  :key="doc.id"
                  type="button"
                  class="rounded-3xl bg-gray-50 p-5 text-left shadow-[0px_10px_30px_0px_rgba(17,24,39,0.04)] outline outline-1 outline-offset-[-1px] transition"
                  :class="form.doctor_id === doc.id
                    ? 'outline-red-600/20'
                    : 'outline-neutral-200 hover:outline-neutral-300'"
                  @click="chooseDoctor(doc)"
                >
                  <div class="flex items-start justify-between gap-4">
                    <div class="flex items-start gap-4">
                      <img
                        :src="doc.image"
                        :alt="doc.name"
                        class="size-24 rounded-2xl object-cover"
                      />
                      <div class="min-w-0">
                        <p class="text-xl font-semibold leading-6 text-neutral-950">{{ doc.name }}</p>
                        <p class="text-sm leading-5 text-neutral-500">
                          {{ doc.degree || doc.designation }}
                        </p>
                        <div class="mt-2 flex flex-wrap gap-2">
                          <span
                            v-for="tag in doc.tags ?? []"
                            :key="tag"
                            class="rounded-full bg-white px-3 py-1 text-sm font-medium leading-5 text-neutral-950 outline outline-1 outline-offset-[-1px] outline-neutral-200"
                          >{{ tag }}</span>
                        </div>
                      </div>
                    </div>
                    <span
                      class="grid size-9 shrink-0 place-items-center rounded-full"
                      :class="form.doctor_id === doc.id
                        ? 'bg-red-600 text-white outline outline-2 outline-offset-[-2px] outline-red-600'
                        : 'bg-white text-neutral-500 outline outline-2 outline-offset-[-2px] outline-neutral-200'"
                    >
                      <UiIcon :name="form.doctor_id === doc.id ? 'check' : 'plus'" class="size-4" />
                    </span>
                  </div>

                  <div class="mt-4 flex flex-wrap items-center gap-3">
                    <span
                      v-if="doc.available"
                      class="rounded-full bg-red-600 px-3 py-1 text-sm font-medium leading-5 text-white"
                    >Available Today</span>
                    <span v-if="doc.rating" class="flex items-center gap-1 text-sm">
                      <UiIcon name="heart" class="size-4 text-red-600" />
                      <strong class="font-semibold text-neutral-950">{{ doc.rating }}</strong>
                      <span v-if="doc.experience" class="text-neutral-500">{{ doc.experience }} yrs exp</span>
                    </span>
                  </div>

                  <p v-if="doc.bio" class="mt-4 text-base leading-7 text-neutral-500">
                    {{ doc.bio }}
                  </p>

                  <div class="mt-2 flex items-center justify-between pt-1">
                    <span class="text-sm font-medium" :class="form.doctor_id === doc.id ? 'text-red-600' : 'text-neutral-500'">
                      {{ form.doctor_id === doc.id ? 'Selected' : 'Select' }}
                    </span>
                  </div>
                </button>
              </div>

              <a
                v-if="department"
                :href="`/find-doctor?department=${department.id}`"
                class="mt-6 block text-base font-semibold leading-6 text-red-600"
              >View All {{ department.name }} Doctors →</a>

              <div class="mt-8 flex flex-col items-center rounded-3xl bg-gray-50 p-8 text-center shadow-[0px_10px_30px_0px_rgba(17,24,39,0.04)]">
                <span class="grid size-14 place-items-center rounded-full bg-white">
                  <UiIcon name="headphones" class="size-6 text-red-600" />
                </span>
                <p class="mt-4 text-3xl font-semibold leading-6 text-neutral-950">
                  Need help choosing a doctor?
                </p>
                <p class="mt-4 text-base leading-6 text-neutral-500">Talk to our Patient Care Team.</p>
                <a
                  href="tel:10699"
                  class="mt-6 inline-flex h-12 items-center justify-center gap-4 rounded-full bg-red-600 px-6 text-base font-semibold leading-6 text-white"
                >
                  <UiIcon name="phone" class="size-4" />Contact Patient Care
                </a>
              </div>
            </div>

            <!-- Filters -->
            <aside class="w-full shrink-0 rounded-3xl bg-gray-50 p-6 shadow-[0px_10px_30px_0px_rgba(17,24,39,0.04)] lg:w-96">
              <div class="flex items-center justify-between">
                <span class="flex items-center gap-2 text-lg font-semibold leading-7 text-neutral-950">
                  <UiIcon name="filter" class="size-4 text-red-600" />Filters
                </span>
                <button
                  type="button"
                  class="text-sm font-medium text-red-600 disabled:opacity-40"
                  :disabled="!filtersActive"
                  @click="resetFilters"
                >Reset</button>
              </div>

              <div class="mt-5 flex flex-col gap-4">
                <!-- Specialty -->
                <div v-if="specialtyOptions.length" class="rounded-2xl bg-white p-4 shadow-[0px_1px_3px_0px_rgba(0,0,0,0.10)]">
                  <p class="text-xs font-semibold uppercase leading-4 tracking-[4.48px] text-neutral-500">
                    Specialty
                  </p>
                  <div class="mt-4 flex flex-col gap-3">
                    <label
                      v-for="spec in specialtyOptions"
                      :key="spec"
                      class="flex cursor-pointer items-center gap-3 text-sm leading-5 text-neutral-950"
                    >
                      <input
                        v-model="pickedSpecialties"
                        type="checkbox"
                        :value="spec"
                        class="size-4 accent-red-600"
                      />{{ spec }}
                    </label>
                  </div>
                </div>

                <!-- Gender -->
                <div class="rounded-2xl bg-white p-4 shadow-[0px_1px_3px_0px_rgba(0,0,0,0.10)]">
                  <p class="text-xs font-semibold uppercase leading-4 tracking-[4.48px] text-neutral-500">
                    Gender
                  </p>
                  <div class="mt-4 flex flex-col gap-3">
                    <label
                      v-for="g in GENDERS"
                      :key="g[0]"
                      class="flex cursor-pointer items-center gap-3 text-sm leading-5 text-neutral-950"
                    >
                      <input
                        v-model="form.doctor_gender"
                        type="radio"
                        :value="g[0]"
                        class="size-4 accent-red-600"
                        @change="loadDoctors(form.department_id, g[0])"
                      />{{ g[1] }}
                    </label>
                  </div>
                </div>

                <!-- Availability -->
                <div class="rounded-2xl bg-white p-4 shadow-[0px_1px_3px_0px_rgba(0,0,0,0.10)]">
                  <p class="text-xs font-semibold uppercase leading-4 tracking-[4.48px] text-neutral-500">
                    Availability today
                  </p>
                  <div class="mt-4 flex items-center justify-between rounded-full bg-neutral-50 px-4 py-3 outline outline-1 outline-offset-[-1px] outline-neutral-200">
                    <span class="text-sm leading-5 text-neutral-500">Available today only</span>
                    <button
                      type="button"
                      class="flex h-5 w-8 shrink-0 items-center rounded-full p-0.5"
                      :class="availableOnly ? 'justify-end bg-red-600' : 'justify-start bg-neutral-200'"
                      @click="availableOnly = !availableOnly"
                    >
                      <span class="size-4 rounded-full bg-white"></span>
                    </button>
                  </div>
                </div>

                <!-- Location -->
                <div v-if="locationOptions.length" class="rounded-2xl bg-white p-4 shadow-[0px_1px_3px_0px_rgba(0,0,0,0.10)]">
                  <p class="text-xs font-semibold uppercase leading-4 tracking-[4.48px] text-neutral-500">
                    Location
                  </p>
                  <select
                    v-model="pickedLocation"
                    class="mt-4 h-10 w-full rounded-full bg-neutral-50 px-4 text-sm text-neutral-500 outline outline-1 outline-offset-[-1px] outline-neutral-200"
                  >
                    <option value="any">Any location</option>
                    <option v-for="loc in locationOptions" :key="loc" :value="loc">{{ loc }}</option>
                  </select>
                </div>

                <!-- Experience -->
                <div class="rounded-2xl bg-white p-4 shadow-[0px_1px_3px_0px_rgba(0,0,0,0.10)]">
                  <p class="text-xs font-semibold uppercase leading-4 tracking-[4.48px] text-neutral-500">
                    Experience
                  </p>
                  <select
                    v-model="minExperience"
                    class="mt-4 h-10 w-full rounded-full bg-neutral-50 px-4 text-sm text-neutral-500 outline outline-1 outline-offset-[-1px] outline-neutral-200"
                  >
                    <option value="any">Any experience</option>
                    <option value="10plus">10 years or more</option>
                    <option value="20plus">20 years or more</option>
                  </select>
                </div>
              </div>

              <p v-if="filtersActive && !filteredDoctors.length" class="mt-4 text-sm text-neutral-500">
                No doctor matches these filters.
              </p>
            </aside>
          </div>

          <div class="mt-8 flex flex-col gap-4 md:flex-row">
            <button
              type="button"
              class="h-14 flex-1 rounded-full bg-red-600 px-8 text-base font-semibold leading-6 text-neutral-50 shadow-[0px_12px_30px_0px_rgba(227,6,19,0.22)] disabled:opacity-40"
              :disabled="!canContinue"
              @click="next"
            >Next: Choose Date &amp; Time →</button>
            <button
              type="button"
              class="h-14 rounded-full bg-white px-8 text-base font-medium leading-6 text-neutral-950 shadow-[0px_1px_2px_0px_rgba(0,0,0,0.05)]"
              @click="back"
            >Back</button>
          </div>
        </section>

        <!-- ===================== Step 3 — Date & Time ==================== -->
        <section v-if="step === 3" class="mx-auto w-full max-w-[1280px] px-5 py-10 md:px-16">
          <div class="mx-auto w-full max-w-[502px]">
            <div class="rounded-3xl bg-gray-50 p-6 shadow-[0px_10px_30px_0px_rgba(17,24,39,0.04)]">
              <div class="flex items-center gap-4">
                <img :src="doctor?.image" :alt="doctor?.name" class="size-16 rounded-2xl object-cover" />
                <div class="min-w-0 flex-1">
                  <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                      <p class="text-lg font-semibold leading-7 text-neutral-950">{{ doctor?.name }}</p>
                      <p class="text-sm leading-5 text-neutral-500">
                        {{ doctor?.specialty ?? department?.name }} · {{ doctor?.degree || doctor?.designation }}
                      </p>
                    </div>
                    <button
                      type="button"
                      class="grid size-10 shrink-0 place-items-center rounded-full bg-white outline outline-1 outline-offset-[-1px] outline-neutral-200"
                      title="Change doctor"
                      @click="back"
                    >
                      <UiIcon name="refresh" class="size-4 text-neutral-950" />
                    </button>
                  </div>
                  <div class="mt-3 flex flex-wrap gap-2">
                    <span
                      v-if="doctor?.available"
                      class="rounded-full bg-red-600 px-3 py-1 text-xs font-medium leading-4 text-neutral-50"
                    >Available Today</span>
                    <span class="rounded-full bg-neutral-100 px-3 py-1 text-xs font-medium leading-4 text-neutral-950 outline outline-1 outline-offset-[-1px] outline-neutral-200">
                      {{ department?.name ?? 'Department' }}
                    </span>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <h2 class="mt-8 text-5xl font-semibold leading-10 text-neutral-950">Pick a Date</h2>
          <p class="mt-3 max-w-[672px] text-base leading-7 text-neutral-500">
            Choose a convenient appointment date from the calendar below.
          </p>

          <div class="mt-8 flex flex-col gap-6 lg:flex-row">
            <!-- Calendar -->
            <div class="flex-1 rounded-3xl bg-white p-6 shadow-[0px_10px_30px_0px_rgba(17,24,39,0.04)]">
              <div class="flex items-center justify-between">
                <button
                  type="button"
                  class="grid size-10 place-items-center rounded-full bg-white outline outline-1 outline-offset-[-1px] outline-neutral-200"
                  @click="shiftMonth(-1)"
                >
                  <UiIcon name="chevron-left" class="size-4 text-neutral-950" />
                </button>
                <p class="whitespace-pre-line text-center text-lg font-semibold leading-7 text-neutral-950">
                  {{ monthLabel.replace(' ', '\n') }}
                </p>
                <button
                  type="button"
                  class="grid size-10 place-items-center rounded-full bg-white outline outline-1 outline-offset-[-1px] outline-neutral-200"
                  @click="shiftMonth(1)"
                >
                  <UiIcon name="chevron-right" class="size-4 text-neutral-950" />
                </button>
              </div>

              <div class="mt-6 grid grid-cols-7 gap-3">
                <div
                  v-for="w in WEEKDAYS"
                  :key="w"
                  class="text-center text-xs font-medium uppercase leading-4 tracking-[4.48px] text-neutral-500"
                >{{ w.slice(0, 3) }}</div>
              </div>

              <div class="mt-5 grid grid-cols-7 gap-3">
                <template v-for="(day, i) in calendarDays" :key="i">
                  <div v-if="!day" class="py-3"></div>
                  <button
                    v-else
                    type="button"
                    class="rounded-full py-3 text-sm disabled:cursor-not-allowed"
                    :class="{
                      'bg-red-600 font-semibold text-neutral-50': dateState(day) === 'available' && form.date === iso(day),
                      'font-normal text-neutral-950 hover:bg-red-50': dateState(day) === 'available' && form.date !== iso(day),
                      'font-normal text-neutral-500/50': dateState(day) === 'past',
                      'font-normal text-neutral-300 line-through': dateState(day) === 'unavailable',
                      'font-normal text-neutral-400': dateState(day) === 'checking',
                    }"
                    :disabled="dateState(day) !== 'available'"
                    :title="dateState(day) === 'unavailable'
                      ? 'No availability on this day'
                      : (dateState(day) === 'past' ? 'Already passed' : '')"
                    @click="pickDate(day)"
                  >{{ day.getDate() }}</button>
                </template>
              </div>
            </div>

            <!-- Slots -->
            <div class="flex-1 rounded-3xl bg-white p-6 shadow-[0px_10px_30px_0px_rgba(17,24,39,0.04)]">
              <p class="text-lg font-semibold leading-7 text-neutral-950">Available Time Slots</p>

              <div class="mt-5">
                <p v-if="!form.date" class="text-sm text-neutral-500">
                  Pick a date to see available times.
                </p>
                <p v-else-if="slotsLoading" class="text-sm text-neutral-500">Loading slots…</p>
                <p v-else-if="!slots.length" class="text-sm text-neutral-500">
                  No published slots for this day. Please choose another date.
                </p>
                <p
                  v-else-if="!slots.some((s) => s.status === 'free')"
                  class="text-sm text-amber-700"
                >
                  Every slot on this day is taken or has passed. Please choose another date.
                </p>

                <template v-else>
                  <div class="flex flex-wrap gap-3">
                    <button
                      v-for="slot in slots"
                      :key="slot.value"
                      type="button"
                      class="h-9 rounded-full px-5 py-2 text-sm font-medium leading-5 shadow-[0px_1px_2px_0px_rgba(0,0,0,0.05)] disabled:cursor-not-allowed"
                      :class="{
                        'bg-red-600 text-neutral-50': slot.status === 'free' && form.time === slot.value,
                        'bg-white text-neutral-950': slot.status === 'free' && form.time !== slot.value,
                        'bg-neutral-100 text-neutral-400 line-through': slot.status === 'booked',
                        'bg-neutral-100 text-neutral-400': slot.status === 'expired',
                      }"
                      :disabled="slot.status !== 'free'"
                      :title="slotTitle(slot)"
                      @click="form.time = slot.value"
                    >{{ slot.label }}</button>
                  </div>

                  <div class="mt-4 flex flex-wrap items-center gap-x-4 gap-y-2 text-xs text-neutral-500">
                    <span class="inline-flex items-center gap-1.5">
                      <span class="size-2.5 rounded-full bg-red-600"></span>Available
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                      <span class="size-2.5 rounded-full bg-neutral-300"></span>Booked
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                      <span class="size-2.5 rounded-full bg-neutral-200"></span>Passed
                    </span>
                  </div>
                </template>

                <p v-if="form.date && slots.length" class="mt-4 flex items-center gap-2 text-sm text-neutral-500">
                  <UiIcon name="clock" class="size-4" />Estimated waiting time: ~15 mins
                </p>
              </div>
            </div>
          </div>

          <div class="mt-8 flex flex-col gap-4 md:flex-row">
            <button
              type="button"
              class="h-14 flex-1 rounded-full bg-red-600 px-8 text-base font-semibold leading-6 text-neutral-50 shadow-[0px_12px_30px_0px_rgba(227,6,19,0.22)] disabled:opacity-40"
              :disabled="!canContinue"
              @click="next"
            >Next: Your Details →</button>
            <button
              type="button"
              class="h-14 rounded-full bg-white px-8 text-base font-medium leading-6 text-neutral-950 shadow-[0px_1px_2px_0px_rgba(0,0,0,0.05)]"
              @click="back"
            >Back</button>
          </div>
        </section>

        <!-- ==================== Step 4 — Patient info ==================== -->
        <section v-if="step === 4" class="mx-auto w-full max-w-[1280px] px-5 py-10 md:px-16">
          <div class="rounded-3xl bg-gray-50 p-6 shadow-[0px_10px_30px_0px_rgba(17,24,39,0.04)]">
            <div class="flex items-center gap-4">
              <img :src="doctor?.image" :alt="doctor?.name" class="size-16 rounded-2xl object-cover" />
              <div class="min-w-0 flex-1">
                <p class="text-xl font-semibold leading-7 text-neutral-950">{{ doctor?.name }}</p>
                <p class="text-sm leading-5 text-neutral-500">
                  {{ department?.name ?? '' }} · {{ prettyDate }} · {{ selectedSlotLabel }}
                </p>
              </div>
            </div>
            <div class="mt-6 grid grid-cols-2 gap-4">
              <div class="rounded-2xl bg-neutral-100/40 p-4">
                <p class="text-xs font-semibold uppercase leading-4 tracking-[4px] text-neutral-500">Visit type</p>
                <p class="mt-2 text-lg font-semibold leading-7 text-neutral-950">{{ visitLabel }}</p>
              </div>
              <div class="rounded-2xl bg-neutral-100/40 p-4">
                <p class="text-xs font-semibold uppercase leading-4 tracking-[4px] text-neutral-500">Est. wait</p>
                <p class="mt-2 text-lg font-semibold leading-7 text-neutral-950">~15 mins</p>
              </div>
            </div>
          </div>

          <h2 class="mt-8 text-3xl font-semibold leading-9 text-neutral-950">Your Details</h2>
          <p class="mt-2 text-sm leading-5 text-neutral-500">
            Please fill in your details to confirm the appointment.
          </p>

          <div class="mt-4 flex flex-col gap-4">
            <div class="rounded-3xl bg-white p-5 shadow-[0px_10px_30px_0px_rgba(17,24,39,0.04)]">
              <label for="p-name" class="text-base font-medium leading-6 text-neutral-950">Full Name</label>
              <div class="mt-4 flex items-center gap-3 rounded-2xl bg-white px-4 py-3 outline outline-1 outline-offset-[-1px] outline-neutral-200">
                <UiIcon name="user" class="size-4 text-neutral-500" />
                <input
                  id="p-name"
                  v-model="form.name"
                  type="text"
                  placeholder="Enter your full name"
                  class="w-full bg-transparent text-sm leading-5 outline-none"
                />
              </div>
              <p v-if="form.errors.name" class="mt-2 text-xs text-red-600">{{ form.errors.name }}</p>
            </div>

            <div class="rounded-3xl bg-white p-5 shadow-[0px_10px_30px_0px_rgba(17,24,39,0.04)]">
              <label for="p-phone" class="text-base font-medium leading-6 text-neutral-950">Phone Number</label>
              <div class="mt-4 flex items-center gap-3 rounded-2xl bg-white px-4 py-3 outline outline-1 outline-offset-[-1px] outline-neutral-200">
                <span class="pr-6 text-sm leading-5 text-neutral-950">+880</span>
                <span class="h-5 w-px bg-neutral-200"></span>
                <UiIcon name="phone" class="size-4 text-neutral-500" />
                <input
                  id="p-phone"
                  v-model="form.phone"
                  type="tel"
                  placeholder="1XXX XXXXXX"
                  class="w-full bg-transparent text-sm leading-5 outline-none"
                />
              </div>
              <p v-if="form.errors.phone" class="mt-2 text-xs text-red-600">{{ form.errors.phone }}</p>
            </div>

            <div class="rounded-3xl bg-white p-5 shadow-[0px_10px_30px_0px_rgba(17,24,39,0.04)]">
              <label for="p-email" class="text-base font-medium leading-6 text-neutral-950">Email Address</label>
              <div class="mt-4 flex items-center gap-3 rounded-2xl bg-white px-4 py-3 outline outline-1 outline-offset-[-1px] outline-neutral-200">
                <UiIcon name="mail" class="size-4 text-neutral-500" />
                <input
                  id="p-email"
                  v-model="form.email"
                  type="email"
                  placeholder="name@example.com"
                  class="w-full bg-transparent text-sm leading-5 outline-none"
                />
              </div>
              <p v-if="form.errors.email" class="mt-2 text-xs text-red-600">{{ form.errors.email }}</p>
            </div>

            <div class="rounded-3xl bg-white p-5 shadow-[0px_10px_30px_0px_rgba(17,24,39,0.04)]">
              <label for="p-age" class="text-base font-medium leading-6 text-neutral-950">Age</label>
              <div class="mt-4 flex items-center gap-3 rounded-2xl bg-white px-4 py-3 outline outline-1 outline-offset-[-1px] outline-neutral-200">
                <UiIcon name="hash" class="size-4 text-neutral-500" />
                <input
                  id="p-age"
                  v-model="form.age"
                  type="number"
                  min="0"
                  max="120"
                  placeholder="Enter age"
                  class="w-full bg-transparent text-sm leading-5 outline-none"
                />
              </div>
              <p v-if="form.errors.age" class="mt-2 text-xs text-red-600">{{ form.errors.age }}</p>
            </div>

            <div class="rounded-3xl bg-white p-5 shadow-[0px_10px_30px_0px_rgba(17,24,39,0.04)]">
              <p class="text-base font-medium leading-6 text-neutral-950">Gender</p>
              <div class="mt-4 inline-flex w-full justify-center rounded-full bg-neutral-100 p-1">
                <button
                  v-for="g in PATIENT_GENDERS"
                  :key="g"
                  type="button"
                  class="h-9 flex-1 rounded-full text-sm font-medium capitalize leading-5 outline outline-1 outline-offset-[-1px]"
                  :class="form.gender === g
                    ? 'bg-white text-neutral-950 outline-neutral-200'
                    : 'text-neutral-950 outline-transparent'"
                  @click="form.gender = g"
                >{{ g }}</button>
              </div>
            </div>

            <div class="rounded-3xl bg-white p-5 shadow-[0px_10px_30px_0px_rgba(17,24,39,0.04)]">
              <p class="text-base font-medium leading-6 text-neutral-950">Preferred Visit Type</p>
              <div class="mt-4 inline-flex w-full justify-center rounded-full bg-neutral-100 p-1">
                <button
                  v-for="vt in VISIT_TYPES"
                  :key="vt[0]"
                  type="button"
                  class="h-9 flex-1 rounded-full text-sm font-medium leading-5 outline outline-1 outline-offset-[-1px]"
                  :class="form.visit_type === vt[0]
                    ? 'bg-white text-neutral-950 outline-neutral-200'
                    : 'text-neutral-950 outline-transparent'"
                  @click="form.visit_type = vt[0]"
                >{{ vt[1] }}</button>
              </div>
            </div>

            <div class="rounded-3xl bg-white p-5 shadow-[0px_10px_30px_0px_rgba(17,24,39,0.04)]">
              <label for="p-notes" class="text-base font-medium leading-6 text-neutral-950">
                Symptoms / Reason for Visit
              </label>
              <div class="mt-4 rounded-2xl bg-white p-4 outline outline-1 outline-offset-[-1px] outline-neutral-200">
                <textarea
                  id="p-notes"
                  v-model="form.notes"
                  rows="5"
                  maxlength="500"
                  placeholder="Briefly describe your symptoms or reason for this consultation..."
                  class="h-36 w-full resize-none bg-transparent text-sm leading-5 outline-none"
                ></textarea>
                <p class="text-right text-xs leading-4 text-neutral-500">
                  {{ (form.notes ?? '').length }} / 500
                </p>
              </div>
            </div>

            <div class="rounded-3xl bg-white p-5 shadow-[0px_10px_30px_0px_rgba(17,24,39,0.04)]">
              <span class="text-base font-medium leading-6 text-neutral-950">
                Upload Medical Report (Optional)
              </span>
              <label
                for="p-report"
                class="mt-4 flex min-h-40 cursor-pointer flex-col items-center justify-center rounded-2xl bg-white px-6 py-8 outline outline-1 outline-offset-[-1px] outline-neutral-200"
              >
                <span class="grid size-12 place-items-center rounded-full bg-neutral-900/10">
                  <UiIcon name="upload" class="size-5 text-neutral-900" />
                </span>
                <span class="mt-4 text-center text-sm font-medium leading-5 text-neutral-950">
                  {{ form.report ? form.report.name : 'Upload Medical Report (Optional)' }}
                </span>
                <span class="mt-2 text-center text-xs leading-4 text-neutral-500">
                  PDF, JPG, PNG up to 10MB
                </span>
                <input
                  id="p-report"
                  type="file"
                  accept=".pdf,.jpg,.jpeg,.png"
                  class="hidden"
                  @change="form.report = $event.target.files[0] ?? null"
                />
              </label>
            </div>

            <div class="rounded-3xl bg-white p-5 shadow-[0px_10px_30px_0px_rgba(17,24,39,0.04)]">
              <p class="text-base font-medium leading-6 text-neutral-950">Special Assistance</p>
              <div class="mt-4 flex items-center justify-between rounded-2xl bg-white p-4">
                <div>
                  <p class="text-sm font-medium leading-5 text-neutral-950">
                    Do you require special assistance?
                  </p>
                  <p class="text-sm leading-5 text-neutral-500">
                    Let us know if you need support during your visit.
                  </p>
                </div>
                <button
                  type="button"
                  class="flex h-5 w-8 shrink-0 items-center rounded-full p-0.5 shadow-[0px_1px_2px_0px_rgba(0,0,0,0.05)] outline outline-1 outline-offset-[-1px] outline-neutral-200"
                  :class="form.special_assistance ? 'justify-end bg-red-600' : 'justify-start bg-neutral-200'"
                  @click="form.special_assistance = !form.special_assistance"
                >
                  <span class="size-4 rounded-full bg-white"></span>
                </button>
              </div>
            </div>
          </div>

          <p v-if="!props.available" class="mt-6 text-sm text-amber-700">
            Booking is not available yet. Please call our hotline.
          </p>
          <p v-if="form.errors.appointment" class="mt-4 text-sm text-red-600">
            {{ form.errors.appointment }}
          </p>

          <div class="mt-6 flex flex-col items-center gap-3">
            <button
              type="button"
              class="inline-flex h-14 w-full items-center justify-center gap-4 rounded-full bg-red-600 text-base font-semibold leading-6 text-neutral-50 shadow-[0px_12px_30px_0px_rgba(227,6,19,0.25)] disabled:opacity-40 md:w-auto md:px-24"
              :disabled="booking || !props.available"
              @click="submit"
            >
              <UiIcon name="check" class="size-5" />
              {{ booking ? 'Confirming…' : 'Confirm Appointment' }}
            </button>
            <button
              type="button"
              class="h-14 w-full rounded-full bg-white text-base font-medium leading-6 text-neutral-950 shadow-[0px_1px_2px_0px_rgba(0,0,0,0.05)] md:w-auto md:px-24"
              @click="back"
            >Back</button>
          </div>
        </section>

        <!-- ======================= Step 5 — Done ========================= -->
        <section v-if="step === 5" class="mx-auto w-full max-w-[1280px] px-5 py-16 md:px-10">
          <div class="flex flex-col items-center">
            <span class="grid size-24 place-items-center rounded-full bg-emerald-100">
              <UiIcon name="check" class="size-14 text-emerald-600" />
            </span>
            <p class="mt-8 text-center text-5xl font-semibold leading-6 text-gray-900">
              Appointment Confirmed!
            </p>
            <p class="mt-4 max-w-[672px] px-12 text-center text-lg leading-8 text-neutral-500">
              Thank you. Your appointment request is received. We've sent your confirmation
              details and our team is ready to support you.
            </p>
          </div>

          <div class="mx-auto mt-12 w-full max-w-[1220px]">
            <div class="rounded-3xl bg-gray-50 p-8 shadow-[0px_18px_50px_0px_rgba(17,24,39,0.06)]">
              <div class="flex items-start gap-5">
                <img
                  :src="doctor?.image"
                  :alt="doctor?.name"
                  class="size-20 rounded-full object-cover shadow-[0px_1px_3px_0px_rgba(0,0,0,0.10)]"
                />
                <div class="flex flex-1 flex-wrap items-start justify-between gap-3">
                  <div>
                    <p class="text-2xl font-semibold leading-8 text-gray-900">
                      {{ doctor?.name ?? 'Specialist' }}
                    </p>
                    <p class="text-base leading-6 text-neutral-500">
                      {{ doctor?.specialty ?? department?.name }} ·
                      {{ doctor?.degree || doctor?.designation }}
                    </p>
                  </div>
                  <span
                    v-if="props.reference"
                    class="rounded-full bg-rose-100 px-4 py-1 font-mono text-xs font-semibold tracking-wider text-red-600"
                  >Ref #{{ props.reference }}</span>
                </div>
              </div>

              <div class="mt-6 rounded-2xl bg-white p-5 shadow-[0px_1px_3px_0px_rgba(0,0,0,0.10)]">
                <dl class="grid grid-cols-1 gap-1 sm:grid-cols-2 lg:grid-cols-3">
                  <div>
                    <dt class="text-xs font-medium uppercase leading-4 tracking-[3.52px] text-neutral-500">Date</dt>
                    <dd class="text-base font-semibold leading-6 text-gray-900">{{ prettyDate }}</dd>
                  </div>
                  <div>
                    <dt class="text-xs font-medium uppercase leading-4 tracking-[3.52px] text-neutral-500">Time</dt>
                    <dd class="text-base font-semibold leading-6 text-gray-900">{{ selectedSlotLabel }}</dd>
                  </div>
                  <div>
                    <dt class="text-xs font-medium uppercase leading-4 tracking-[3.52px] text-neutral-500">Department</dt>
                    <dd class="text-base font-semibold leading-6 text-gray-900">
                      {{ department?.name ?? '—' }}
                    </dd>
                  </div>
                  <div>
                    <dt class="text-xs font-medium uppercase leading-4 tracking-[3.52px] text-neutral-500">Visit type</dt>
                    <dd class="text-base font-semibold leading-6 text-gray-900">{{ visitLabel }}</dd>
                  </div>
                  <div>
                    <dt class="text-xs font-medium uppercase leading-4 tracking-[3.52px] text-neutral-500">Estimated wait</dt>
                    <dd class="text-base font-semibold leading-6 text-gray-900">~15 mins</dd>
                  </div>
                </dl>
              </div>

              <div class="mt-6 flex flex-wrap gap-3 text-sm font-medium">
                <span class="rounded-full bg-white px-4 py-2 text-gray-900 shadow-[0px_1px_2px_-1px_rgba(0,0,0,0.10)] outline outline-1 outline-offset-[-1px] outline-neutral-200">
                  Booking recorded
                </span>
                <span class="rounded-full bg-white px-4 py-2 text-gray-900 shadow-[0px_1px_2px_-1px_rgba(0,0,0,0.10)] outline outline-1 outline-offset-[-1px] outline-neutral-200">
                  Confirmation by phone
                </span>
                <span class="rounded-full bg-white px-4 py-2 text-gray-900 shadow-[0px_1px_2px_-1px_rgba(0,0,0,0.10)] outline outline-1 outline-offset-[-1px] outline-neutral-200">
                  Secure
                </span>
              </div>
            </div>
          </div>

          <div class="mt-8 flex flex-col items-center gap-4 sm:flex-row sm:justify-center">
            <button
              type="button"
              class="inline-flex h-14 w-full items-center justify-center gap-4 rounded-full bg-red-600 px-3 text-base font-semibold leading-6 text-white shadow-[0px_14px_30px_0px_rgba(227,6,19,0.22)] sm:w-80"
              @click="downloadSlip"
            >
              <UiIcon name="download" class="size-4" />Download Appointment Slip
            </button>
            <button
              type="button"
              class="h-14 w-full rounded-full bg-white px-3 text-base font-semibold leading-6 text-gray-900 shadow-[0px_1px_2px_-1px_rgba(0,0,0,0.10)] sm:w-72"
              @click="startOver"
            >Book Another Appointment</button>
          </div>

          <p class="mt-6 text-center text-base font-medium leading-6">
            <span class="text-neutral-500">Prefer to talk? Call </span>
            <a href="tel:10699" class="text-red-600">10699 for a serial →</a>
          </p>
        </section>
      </div>
    </div>
  </FrontendLayout>
</template>
