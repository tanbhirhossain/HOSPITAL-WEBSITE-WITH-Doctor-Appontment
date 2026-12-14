<script setup>
import { computed, reactive, ref, watch } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import EmptyState from '../../Components/EmptyState.vue'
import FrontendLayout from '../../Layouts/FrontendLayout.vue'

/**
 * Find a doctor.
 *
 * Filtering is server side: every change issues an Inertia visit carrying
 * the current filters, so a result set stays linkable and reloadable and
 * the browser never has to hold the whole directory in memory.
 *
 * Only filter groups that have options are rendered — a hospital that has
 * not recorded specialties or genders does not get empty filter groups.
 * That is why the design's Location / Language / Gender chips may be absent:
 * showing an empty dropdown would be pixel-perfect and useless.
 */
const props = defineProps({
  sections: { type: Object, default: () => ({}) },
  doctors: { type: Array, default: () => [] },
  filters: { type: Object, default: () => ({}) },
  filter_options: { type: Object, default: () => ({}) },
  total: { type: Number, default: 0 },
})

const hero = computed(() => props.sections.hero ?? {})

const query = ref(props.filters.q ?? '')
const selectedDepartments = ref([...(props.filters.department ?? [])])
const selectedSpecialties = ref([...(props.filters.specialty ?? [])])
const experienceRange = ref(props.filters.experience ?? 'any')
const genderRange = ref(props.filters.gender ?? 'any')
const availableOnly = ref(Boolean(props.filters.available))

const viewMode = ref('grid')
const savedDoctors = ref([])
const toast = ref('')
let toastTimer = null

const groups = reactive({
  department: true,
  specialty: true,
  availability: true,
  experience: true,
  gender: true,
})

/**
 * `DoctorPresenter` builds tags as [department, specialty]. The department
 * seeder sets specialty to the department title, so the two are frequently
 * identical and the card would otherwise print the same pill twice.
 */
function pillsFor(doctor) {
  return [...new Set([...(doctor.tags ?? []), doctor.department?.name].filter(Boolean))]
}

let debounceTimer = null

/** Push the current filter state to the server as a query string. */
function applyFilters() {
  window.clearTimeout(debounceTimer)

  debounceTimer = window.setTimeout(() => {
    router.get(
      '/find-doctor',
      {
        q: query.value || undefined,
        department: selectedDepartments.value.length ? selectedDepartments.value.join(',') : undefined,
        specialty: selectedSpecialties.value.length ? selectedSpecialties.value.join(',') : undefined,
        experience: experienceRange.value !== 'any' ? experienceRange.value : undefined,
        gender: genderRange.value !== 'any' ? genderRange.value : undefined,
        available: availableOnly.value ? 1 : undefined,
      },
      { preserveState: true, preserveScroll: true, replace: true },
    )
  }, 300)
}

watch(
  [query, selectedDepartments, selectedSpecialties, experienceRange, genderRange, availableOnly],
  applyFilters,
  { deep: true },
)

function resetFilters() {
  query.value = ''
  selectedDepartments.value = []
  selectedSpecialties.value = []
  experienceRange.value = 'any'
  genderRange.value = 'any'
  availableOnly.value = false
}

function hasActiveFilters() {
  return (
    query.value.trim() !== '' ||
    selectedDepartments.value.length > 0 ||
    selectedSpecialties.value.length > 0 ||
    experienceRange.value !== 'any' ||
    genderRange.value !== 'any' ||
    availableOnly.value
  )
}

function toggleSaved(id) {
  savedDoctors.value = savedDoctors.value.includes(id)
    ? savedDoctors.value.filter((doctorId) => doctorId !== id)
    : [...savedDoctors.value, id]

  toast.value = savedDoctors.value.includes(id) ? 'Doctor saved' : 'Doctor removed'

  window.clearTimeout(toastTimer)
  toastTimer = window.setTimeout(() => { toast.value = '' }, 2800)
}

/**
 * Straight to Step 3 - Date & Time of the booking journey, for this doctor.
 *
 * This used to navigate to /appointments/create, which is the admin create
 * form behind auth. A visitor clicking Book was sent to a route they cannot
 * reach, so the button appeared to do nothing at all.
 *
 * The doctor travels in the query string rather than in browser storage so
 * the link keeps working when shared, opened in a new tab, or bookmarked.
 * Booking.vue reads ?doctor and jumps over department and doctor selection,
 * because the visitor has already made both choices here.
 */
function bookDoctor(doctor) {
  router.visit(`/appointments/book?doctor=${doctor.id}`)
}
</script>

<template>
  <Head title="Find a Doctor | AMZ Hospital" />

  <FrontendLayout>
    <div class="bg-neutral-50">
      <!-- ============================== Hero ============================= -->
      <section class="px-4 pb-16 pt-12 sm:px-6 lg:px-8">
        <div class="mx-auto flex w-full max-w-[1440px] flex-col items-center">
          <!-- Trust badge -->
          <div
            class="inline-flex items-center gap-2 rounded-full border border-gray-200 bg-gray-50 px-4 py-2 shadow-[0px_1px_2px_-1px_rgba(0,0,0,0.05)] lg:bg-white lg:py-1.5 lg:shadow-[0px_1px_2px_-1px_rgba(0,0,0,0.10)]"
          >
            <svg class="size-4 text-red-600 lg:text-rose-700" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
              <path
                d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"
              />
            </svg>
            <span class="text-xs font-normal leading-4 text-neutral-500 lg:text-sm lg:leading-5 lg:text-gray-500">
              Trusted by 40,000+ patients every year
            </span>
          </div>

          <h1
            class="mt-6 max-w-80 px-1 text-center text-4xl font-semibold leading-9 text-gray-900 lg:max-w-[768px] lg:px-20 lg:text-5xl lg:font-bold lg:leading-[53px]"
          >
            {{ hero.title || 'Find the Right Doctor for Your Healthcare Journey.' }}
          </h1>

          <p
            v-if="hero.subtitle"
            class="mt-4 max-w-80 px-px text-center text-base leading-7 text-neutral-500 lg:mt-6 lg:max-w-[576px] lg:text-lg lg:text-gray-500"
          >
            {{ hero.subtitle }}
          </p>

          <!-- Search -->
          <form class="mt-8 w-full max-w-[690px] lg:mt-12" role="search" @submit.prevent>
            <div
              class="flex items-center gap-2 rounded-full bg-gray-50 p-2 shadow-[0px_8px_30px_0px_rgba(17,24,39,0.06)] outline outline-1 outline-offset-[-1px] outline-gray-100"
            >
              <div class="flex flex-1 items-center gap-3 pl-4">
                <svg
                  class="size-5 shrink-0 text-gray-400"
                  viewBox="0 0 24 24"
                  fill="none"
                  stroke="currentColor"
                  stroke-width="1.67"
                  aria-hidden="true"
                >
                  <circle cx="10.5" cy="10.5" r="7" />
                  <path d="m16 16 5 5" />
                </svg>
                <input
                  v-model="query"
                  type="search"
                  class="w-full bg-transparent py-3.5 text-base text-gray-900 placeholder:text-gray-900/50 focus:outline-none"
                  placeholder="Search by doctor name, department or problem"
                  aria-label="Search doctors"
                />
              </div>

              <button
                type="submit"
                class="flex h-12 items-center gap-2 rounded-full bg-rose-700 px-3 py-2 text-base font-medium leading-6 text-white transition-colors hover:bg-rose-800"
              >
                <svg
                  class="size-4"
                  viewBox="0 0 24 24"
                  fill="none"
                  stroke="currentColor"
                  stroke-width="1.33"
                  aria-hidden="true"
                >
                  <circle cx="10.5" cy="10.5" r="7" />
                  <path d="m16 16 5 5" />
                </svg>
                Search
              </button>
            </div>
          </form>
        </div>
      </section>

      <!-- ============================= Body ============================= -->
      <section class="border-t border-neutral-200">
        <div class="mx-auto flex w-full max-w-[1440px] flex-col lg:flex-row">
          <!-- ======================= Filter sidebar ====================== -->
          <aside
            class="mb-4 flex w-full shrink-0 flex-col gap-4 rounded-2xl bg-white p-4 outline outline-1 outline-offset-[-1px] outline-neutral-200 lg:mb-0 lg:w-[469px] lg:gap-6 lg:rounded-none lg:bg-stone-50 lg:px-24 lg:py-6 lg:outline-none"
            aria-label="Doctor filters"
          >
            <div class="flex items-center justify-between">
              <span class="flex items-center gap-2">
                <svg class="size-4 text-red-600 lg:text-rose-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.33" aria-hidden="true">
                  <path d="M3 6h18M6 12h12M9 18h6" />
                </svg>
                <span class="text-sm font-semibold leading-5 text-gray-900">Filters</span>
              </span>
              <button
                type="button"
                class="text-xs font-medium leading-4 text-red-600 hover:opacity-80 lg:font-normal lg:text-gray-500 lg:hover:text-gray-900"
                @click="resetFilters"
              >
                Reset
              </button>
            </div>

            <!-- Department -->
            <div v-if="filter_options.departments?.length" id="filter-group-department" class="flex flex-col gap-3 self-stretch rounded-xl bg-gray-50 p-3 lg:gap-2 lg:rounded-none lg:bg-transparent lg:p-0 lg:pb-4 lg:border-b lg:border-neutral-200">
              <button
                type="button"
                class="flex items-center justify-between"
                :aria-expanded="groups.department"
                @click="groups.department = !groups.department"
              >
                <span class="text-xs font-semibold uppercase leading-4 tracking-widest text-neutral-500 lg:text-sm lg:normal-case lg:tracking-normal lg:text-gray-900">Department</span>
                <svg
                  class="size-4 text-neutral-500 transition-transform lg:text-gray-500"
                  :class="groups.department ? '' : 'rotate-180'"
                  viewBox="0 0 24 24"
                  fill="none"
                  stroke="currentColor"
                  stroke-width="1.33"
                  aria-hidden="true"
                >
                  <path d="M6 9l6 6 6-6" />
                </svg>
              </button>

              <div v-show="groups.department" class="flex flex-col gap-2 pt-1 lg:gap-3">
                <label
                  v-for="option in filter_options.departments"
                  :key="option"
                  class="flex cursor-pointer items-center gap-2"
                >
                  <input v-model="selectedDepartments" type="checkbox" :value="option" class="peer sr-only" />
                  <span
                    class="flex size-4 shrink-0 items-center justify-center rounded-sm border border-neutral-200 shadow-[0px_1px_2px_0px_rgba(0,0,0,0.05)] transition-colors peer-focus-visible:ring-2 peer-focus-visible:ring-rose-700"
                    :class="selectedDepartments.includes(option) ? 'bg-neutral-900' : 'bg-white/0'"
                  >
                    <svg
                      class="size-3.5 text-white"
                      :class="selectedDepartments.includes(option) ? 'block' : 'hidden'"
                      viewBox="0 0 24 24"
                      fill="none"
                      stroke="currentColor"
                      stroke-width="3"
                      aria-hidden="true"
                    >
                      <path d="M5 13l4 4L19 7" />
                    </svg>
                  </span>
                  <span class="text-xs font-normal leading-6 text-gray-900 lg:text-sm lg:leading-5">{{ option }}</span>
                </label>
              </div>
            </div>

            <!-- Specialty -->
            <div v-if="filter_options.specialties?.length" id="filter-group-specialty" class="flex flex-col gap-3 self-stretch rounded-xl bg-gray-50 p-3 lg:gap-2 lg:rounded-none lg:bg-transparent lg:p-0 lg:pb-4 lg:border-b lg:border-neutral-200">
              <button
                type="button"
                class="flex items-center justify-between"
                :aria-expanded="groups.specialty"
                @click="groups.specialty = !groups.specialty"
              >
                <span class="text-xs font-semibold uppercase leading-4 tracking-widest text-neutral-500 lg:text-sm lg:normal-case lg:tracking-normal lg:text-gray-900">Specialty</span>
                <svg
                  class="size-4 text-neutral-500 transition-transform lg:text-gray-500"
                  :class="groups.specialty ? '' : 'rotate-180'"
                  viewBox="0 0 24 24"
                  fill="none"
                  stroke="currentColor"
                  stroke-width="1.33"
                  aria-hidden="true"
                >
                  <path d="M6 9l6 6 6-6" />
                </svg>
              </button>

              <div v-show="groups.specialty" class="flex flex-col gap-2 pt-1 lg:gap-3">
                <label
                  v-for="option in filter_options.specialties"
                  :key="option"
                  class="flex cursor-pointer items-center gap-2"
                >
                  <input v-model="selectedSpecialties" type="checkbox" :value="option" class="peer sr-only" />
                  <span
                    class="flex size-4 shrink-0 items-center justify-center rounded-sm border border-neutral-200 shadow-[0px_1px_2px_0px_rgba(0,0,0,0.05)] transition-colors"
                    :class="selectedSpecialties.includes(option) ? 'bg-neutral-900' : 'bg-white/0'"
                  >
                    <svg
                      class="size-3.5 text-white"
                      :class="selectedSpecialties.includes(option) ? 'block' : 'hidden'"
                      viewBox="0 0 24 24"
                      fill="none"
                      stroke="currentColor"
                      stroke-width="3"
                      aria-hidden="true"
                    >
                      <path d="M5 13l4 4L19 7" />
                    </svg>
                  </span>
                  <span class="text-xs font-normal leading-6 text-gray-900 lg:text-sm lg:leading-5">{{ option }}</span>
                </label>
              </div>
            </div>

            <!-- Gender -->
            <div
              v-if="filter_options.genders?.length"
              id="filter-group-gender"
              class="flex flex-col gap-3 self-stretch rounded-xl bg-gray-50 p-3 lg:gap-2 lg:rounded-none lg:bg-transparent lg:p-0 lg:pb-4 lg:border-b lg:border-neutral-200"
            >
              <button
                type="button"
                class="flex items-center justify-between"
                :aria-expanded="groups.gender"
                @click="groups.gender = !groups.gender"
              >
                <span class="text-xs font-semibold uppercase leading-4 tracking-widest text-neutral-500 lg:text-sm lg:normal-case lg:tracking-normal lg:text-gray-900">Gender</span>
                <svg
                  class="size-4 text-neutral-500 transition-transform lg:text-gray-500"
                  :class="groups.gender ? '' : 'rotate-180'"
                  viewBox="0 0 24 24"
                  fill="none"
                  stroke="currentColor"
                  stroke-width="1.33"
                  aria-hidden="true"
                >
                  <path d="M6 9l6 6 6-6" />
                </svg>
              </button>

              <div v-show="groups.gender" class="flex flex-col gap-2 pt-1 lg:gap-3">
                <label
                  v-for="option in filter_options.genders"
                  :key="option.value"
                  class="flex cursor-pointer items-center gap-2"
                >
                  <input v-model="genderRange" type="radio" name="gender" :value="option.value" class="peer sr-only" />
                  <span
                    class="flex size-4 shrink-0 items-center justify-center rounded-full border border-neutral-200 shadow-[0px_1px_2px_0px_rgba(0,0,0,0.05)] transition-colors"
                    :class="genderRange === option.value ? 'bg-neutral-900' : 'bg-white/0'"
                  >
                    <span
                      class="size-1.5 rounded-full bg-white"
                      :class="genderRange === option.value ? 'block' : 'hidden'"
                    ></span>
                  </span>
                  <span class="text-xs font-normal leading-6 text-gray-900 lg:text-sm lg:leading-5">{{ option.label }}</span>
                </label>
              </div>
            </div>

            <!-- Availability -->
            <div id="filter-group-availability" class="flex flex-col gap-3 self-stretch rounded-xl bg-gray-50 p-3 lg:gap-2 lg:rounded-none lg:bg-transparent lg:p-0 lg:pb-4 lg:border-b lg:border-neutral-200">
              <button
                type="button"
                class="flex items-center justify-between"
                :aria-expanded="groups.availability"
                @click="groups.availability = !groups.availability"
              >
                <span class="text-xs font-semibold uppercase leading-4 tracking-widest text-neutral-500 lg:text-sm lg:normal-case lg:tracking-normal lg:text-gray-900">Availability Today</span>
                <svg
                  class="size-4 text-neutral-500 transition-transform lg:text-gray-500"
                  :class="groups.availability ? '' : 'rotate-180'"
                  viewBox="0 0 24 24"
                  fill="none"
                  stroke="currentColor"
                  stroke-width="1.33"
                  aria-hidden="true"
                >
                  <path d="M6 9l6 6 6-6" />
                </svg>
              </button>

              <div v-show="groups.availability" class="flex items-center justify-between rounded-full bg-white px-3 py-2 outline outline-1 outline-offset-[-1px] outline-neutral-200 lg:rounded-none lg:bg-transparent lg:px-0 lg:py-0 lg:pt-1 lg:outline-none">
                <span class="text-xs font-normal leading-6 text-gray-900 lg:text-sm lg:leading-5">Available today only</span>
                <button
                  type="button"
                  role="switch"
                  :aria-checked="availableOnly"
                  aria-label="Available today only"
                  class="inline-flex h-5 w-8 shrink-0 items-center rounded-full outline outline-1 outline-offset-[-1px] outline-neutral-200 transition-colors"
                  :class="availableOnly ? 'bg-neutral-900 pl-3.5' : 'bg-neutral-200 pl-0'"
                  @click="availableOnly = !availableOnly"
                >
                  <span class="size-4 rounded-full bg-white"></span>
                </button>
              </div>
            </div>

            <!-- Experience -->
            <div v-if="filter_options.experience?.length" id="filter-group-experience" class="flex flex-col gap-3 self-stretch rounded-xl bg-gray-50 p-3 lg:gap-2 lg:rounded-none lg:bg-transparent lg:p-0 lg:pb-4 lg:border-b lg:border-neutral-200">
              <button
                type="button"
                class="flex items-center justify-between"
                :aria-expanded="groups.experience"
                @click="groups.experience = !groups.experience"
              >
                <span class="text-xs font-semibold uppercase leading-4 tracking-widest text-neutral-500 lg:text-sm lg:normal-case lg:tracking-normal lg:text-gray-900">Experience</span>
                <svg
                  class="size-4 text-neutral-500 transition-transform lg:text-gray-500"
                  :class="groups.experience ? '' : 'rotate-180'"
                  viewBox="0 0 24 24"
                  fill="none"
                  stroke="currentColor"
                  stroke-width="1.33"
                  aria-hidden="true"
                >
                  <path d="M6 9l6 6 6-6" />
                </svg>
              </button>

              <div v-show="groups.experience" class="flex flex-col gap-2 pt-1 lg:gap-3">
                <label
                  v-for="option in filter_options.experience"
                  :key="option.value"
                  class="flex cursor-pointer items-center gap-2"
                >
                  <input v-model="experienceRange" type="radio" name="experience" :value="option.value" class="peer sr-only" />
                  <span
                    class="flex size-4 shrink-0 items-center justify-center rounded-full border border-neutral-200 shadow-[0px_1px_2px_0px_rgba(0,0,0,0.05)] transition-colors"
                    :class="experienceRange === option.value ? 'bg-neutral-900' : 'bg-white/0'"
                  >
                    <span
                      class="size-1.5 rounded-full bg-white"
                      :class="experienceRange === option.value ? 'block' : 'hidden'"
                    ></span>
                  </span>
                  <span class="text-xs font-normal leading-6 text-gray-900 lg:text-sm lg:leading-5">{{ option.label }}</span>
                </label>
              </div>
            </div>
          </aside>

          <!-- ========================= Results ========================== -->
          <section class="flex w-full flex-col gap-6 p-4 sm:p-6 lg:p-8" aria-label="Doctor listings">
            <div class="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
              <div class="flex flex-col gap-1">
                <div class="text-xs font-semibold uppercase leading-4 tracking-tight text-rose-700">AMZ HOSPITAL LTD.</div>
                <div class="text-2xl font-bold leading-8 text-gray-900">Featured Specialists</div>
                <div class="text-sm font-normal leading-5 text-gray-500">
                  Showing {{ doctors.length }} {{ doctors.length === 1 ? 'doctor' : 'doctors' }} matching your filters
                </div>
              </div>

              <!-- Grid / List toggle -->
              <div class="inline-flex shrink-0 items-center gap-1 self-start rounded-full bg-gray-50 p-1 outline outline-1 outline-offset-[-1px] outline-neutral-200 sm:self-auto">
                <button
                  type="button"
                  class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-sm font-medium leading-5 transition-colors"
                  :class="viewMode === 'grid' ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-900'"
                  :aria-pressed="viewMode === 'grid'"
                  @click="viewMode = 'grid'"
                >
                  <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.33" aria-hidden="true">
                    <rect x="3" y="3" width="7" height="7" rx="1" />
                    <rect x="14" y="3" width="7" height="7" rx="1" />
                    <rect x="3" y="14" width="7" height="7" rx="1" />
                    <rect x="14" y="14" width="7" height="7" rx="1" />
                  </svg>
                  Grid
                </button>

                <button
                  type="button"
                  class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-sm font-medium leading-5 transition-colors"
                  :class="viewMode === 'list' ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-900'"
                  :aria-pressed="viewMode === 'list'"
                  @click="viewMode = 'list'"
                >
                  <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.33" aria-hidden="true">
                    <path d="M4 6h16M4 12h16M4 18h16" />
                  </svg>
                  List
                </button>
              </div>
            </div>

            <!-- Cards -->
            <div v-if="doctors.length" class="flex flex-col gap-4">
              <article
                v-for="doctor in doctors"
                :key="doctor.id"
                class="flex flex-col gap-3 rounded-3xl bg-gray-50 p-4 shadow-[0px_10px_30px_0px_rgba(17,24,39,0.04)] lg:gap-4 lg:rounded-2xl lg:p-6 lg:shadow-[0px_4px_20px_0px_rgba(17,24,39,0.06)]"
                :class="viewMode === 'list' ? 'sm:flex-row sm:items-center' : ''"
              >
                <div class="flex items-start gap-3" :class="viewMode === 'list' ? 'sm:w-[280px] sm:shrink-0' : ''">
                  <img
                    class="size-20 shrink-0 rounded-2xl object-cover lg:size-16 lg:rounded-xl"
                    :src="doctor.image"
                    :alt="doctor.name"
                    loading="lazy"
                  />

                  <div class="flex min-w-0 flex-1 flex-col gap-0.5">
                    <div class="flex items-start justify-between gap-2">
                      <h3 class="truncate text-base font-semibold leading-6 text-gray-900 lg:font-bold">{{ doctor.name }}</h3>
                      <button
                        type="button"
                        class="shrink-0 rounded-md p-0.5 transition-colors"
                        :class="savedDoctors.includes(doctor.id) ? 'text-rose-700' : 'text-gray-900'"
                        :aria-label="savedDoctors.includes(doctor.id) ? `Remove ${doctor.name} from saved doctors` : `Save ${doctor.name}`"
                        :aria-pressed="savedDoctors.includes(doctor.id)"
                        @click="toggleSaved(doctor.id)"
                      >
                        <svg
                          class="size-6"
                          viewBox="0 0 24 24"
                          :fill="savedDoctors.includes(doctor.id) ? 'currentColor' : 'none'"
                          stroke="currentColor"
                          stroke-width="2"
                          aria-hidden="true"
                        >
                          <path d="M19 21l-7-4-7 4V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z" />
                        </svg>
                      </button>
                    </div>

                    <div class="truncate text-xs font-normal leading-4 text-neutral-500 lg:text-gray-500">{{ doctor.degree }}</div>

                    <div v-if="doctor.rating" class="flex items-center gap-1 pt-1">
                      <svg class="size-4 text-red-600 lg:size-3.5 lg:text-rose-700" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path
                          d="M12 2l2.9 6.3 6.9.8-5 4.7 1.3 6.8L12 17.3 5.9 20.6 7.2 13.8l-5-4.7 6.9-.8z"
                        />
                      </svg>
                      <span class="text-xs font-medium leading-4 text-gray-900 lg:font-semibold">{{ doctor.rating.toFixed(1) }}</span>
                      <span class="text-xs font-normal leading-4 text-neutral-500 lg:text-gray-400">
                        <span class="lg:hidden">({{ doctor.reviews }} reviews)</span>
                        <span class="hidden lg:inline">({{ doctor.reviews }})</span>
                      </span>
                    </div>
                  </div>
                </div>

                <div class="flex flex-1 flex-col" :class="viewMode === 'list' ? 'gap-3 sm:gap-2' : 'gap-4'">
                  <!-- Pills -->
                  <div v-if="pillsFor(doctor).length || doctor.available" class="flex flex-wrap items-start gap-2">
                  <span
                    v-for="tag in pillsFor(doctor)"
                    :key="tag"
                    class="rounded-full bg-white px-2.5 py-1 text-xs font-normal leading-6 text-gray-900 outline outline-1 outline-offset-[-1px] outline-neutral-200 lg:bg-gray-100 lg:font-medium lg:text-gray-700 lg:outline-none"
                  >
                    {{ tag }}
                  </span>
                  <span
                    v-if="doctor.available"
                    class="rounded-full bg-red-600 px-2.5 py-1 text-xs font-medium leading-6 text-white lg:bg-rose-700"
                  >
                    Available Today
                  </span>
                </div>

                <p
                  v-if="doctor.bio"
                  class="line-clamp-3 text-xs font-normal leading-5 text-neutral-500 lg:text-gray-500"
                  :class="viewMode === 'list' ? 'hidden sm:line-clamp-2' : ''"
                >
                  {{ doctor.bio }}
                </p>

                <div class="flex flex-wrap items-center gap-2 lg:gap-3">
                  <span
                    v-if="doctor.experience"
                    class="flex items-center gap-1 rounded-full bg-white px-2.5 py-1 outline outline-1 outline-offset-[-1px] outline-neutral-200 lg:rounded-none lg:bg-transparent lg:px-0 lg:py-0 lg:outline-none"
                  >
                    <svg class="size-3.5 text-gray-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.17" aria-hidden="true">
                      <rect x="2" y="7" width="20" height="14" rx="2" />
                      <path d="M8 7V4h8v3" />
                    </svg>
                    <span class="text-xs font-normal leading-4 text-neutral-500 lg:text-gray-500">
                      <span class="lg:hidden">{{ doctor.experience }} yrs exp</span>
                      <span class="hidden lg:inline">{{ doctor.experience }} yrs</span>
                    </span>
                  </span>

                  <span
                    v-if="doctor.hospital"
                    class="flex items-center gap-1 rounded-full bg-white px-2.5 py-1 outline outline-1 outline-offset-[-1px] outline-neutral-200 lg:rounded-none lg:bg-transparent lg:px-0 lg:py-0 lg:outline-none"
                  >
                    <svg class="size-3.5 text-gray-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.17" aria-hidden="true">
                      <path d="M12 21s7-5.5 7-11a7 7 0 1 0-14 0c0 5.5 7 11 7 11z" />
                      <circle cx="12" cy="10" r="2.5" />
                    </svg>
                    <span class="truncate text-xs font-normal leading-4 text-neutral-500 lg:text-gray-500">{{ doctor.hospital }}</span>
                  </span>
                </div>

                </div>

                <div
                  class="flex flex-col gap-2 pt-1"
                  :class="viewMode === 'list' ? 'sm:w-[200px] sm:shrink-0' : 'lg:flex-row lg:items-center'"
                >
                  <button
                    type="button"
                    class="flex h-11 w-full items-center justify-center rounded-2xl bg-red-600 px-4 py-3 text-sm font-medium leading-5 text-white transition-colors hover:bg-red-700 lg:h-9 lg:flex-1 lg:rounded-lg lg:bg-rose-700 lg:py-2 lg:hover:bg-rose-800"
                    @click="bookDoctor(doctor)"
                  >
                    Book Appointment
                  </button>
                  <Link
                    :href="doctor.url"
                    class="flex h-11 w-full items-center justify-center rounded-2xl bg-white px-4 py-3 text-sm font-medium leading-5 text-gray-900 shadow-[0px_1px_2px_0px_rgba(0,0,0,0.05)] transition-colors hover:bg-gray-50 lg:h-9 lg:flex-1 lg:rounded-lg lg:py-2"
                  >
                    View Profile
                  </Link>
                </div>
              </article>
            </div>

            <EmptyState
              v-else-if="hasActiveFilters()"
              title="No doctors found"
              description="Try changing or resetting your filters."
              compact
            >
              <button
                type="button"
                class="mt-3 rounded-md border border-[#e3e3e3] px-4 py-2 text-[13px]"
                @click="resetFilters"
              >
                Reset filters
              </button>
            </EmptyState>

            <div
              v-if="doctors.length"
              class="mt-4 flex flex-col items-center rounded-3xl bg-gray-50 px-4 py-8 text-center shadow-[0px_10px_30px_0px_rgba(17,24,39,0.04)] lg:hidden"
            >
              <span class="flex size-10 items-center justify-center rounded-full bg-red-600/10">
                <svg class="size-5 text-red-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.67" aria-hidden="true">
                  <path d="M12 21s-7-4.6-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 11c0 5.4-7 10-7 10z" />
                </svg>
              </span>
              <p class="mt-4 text-lg font-semibold leading-7 text-gray-900">Need help choosing a doctor?</p>
              <p class="mt-1 text-xs font-normal leading-6 text-neutral-500">Talk to our Patient Care Team.</p>
              <Link
                href="/contact"
                class="mt-4 inline-flex h-11 items-center justify-center rounded-full bg-red-600 px-5 py-3 text-sm font-medium leading-5 text-white"
              >
                Contact Patient Care
              </Link>
            </div>

            <EmptyState
              v-else
              title="No doctors published yet"
              description="Consultants added in the admin panel appear here automatically."
            />
          </section>
        </div>
      </section>
    </div>

    <Transition
      enter-active-class="transition duration-200 ease-out"
      enter-from-class="translate-y-2 opacity-0"
      leave-active-class="transition duration-150 ease-in"
      leave-to-class="translate-y-2 opacity-0"
    >
      <div
        v-if="toast"
        role="status"
        class="fixed bottom-6 left-1/2 z-50 -translate-x-1/2 rounded-full bg-neutral-900 px-4 py-2 text-sm text-white shadow-lg"
      >
        {{ toast }}
      </div>
    </Transition>
  </FrontendLayout>
</template>
