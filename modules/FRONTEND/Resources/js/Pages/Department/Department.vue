<script setup>
import { computed, ref } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import EmptyState from '../../Components/EmptyState.vue'
import UiIcon from '../../Components/UiIcon.vue'
import FrontendLayout from '../../Layouts/FrontendLayout.vue'
import { isImageIcon, isSvgMarkup, iconName, departmentIcon } from '../../Utils/departmentIcon'

/**
 * Department listing.
 *
 * Layout matches the Figma departments frame. Symptom tiles, department
 * rows, category tabs and centres come from CMS — dump names (Cardiology,
 * ENT, Women's Health…) are not frozen here.
 */
const props = defineProps({
  sections: { type: Object, default: () => ({}) },
  symptoms: { type: Array, default: () => [] },
  categories: { type: Array, default: () => [] },
  departments: { type: Array, default: () => [] },
  popular: { type: Array, default: () => [] },
  centres: { type: Array, default: () => [] },
  contact: { type: Object, default: () => ({}) },
})

const hero = computed(() => props.sections.hero ?? {})
const needs = computed(() => props.sections.what_brings_you_here ?? {})
const search = computed(() => props.sections.department_search ?? {})
const listing = computed(() => props.sections.all_departments ?? {})
const urgent = computed(() => props.sections.urgent_care ?? {})
const cta = computed(() => props.sections.bottom_cta ?? {})
const centresSection = computed(() => props.sections.centres ?? {})

const searchQuery = ref('')
const activeCategory = ref('All')

const hotline = computed(() => props.contact?.hotline || '10699')
const directionsUrl = computed(
  () => props.contact?.map_embed || 'https://maps.google.com/?q=AMZ+Hospital+Dhaka',
)

/** Categories that actually have departments behind them. */
const tabs = computed(() => ['All', ...props.categories.map((category) => category.name)])

const visibleDepartments = computed(() => {
  const query = searchQuery.value.trim().toLowerCase()

  return props.departments.filter((department) => {
    const categoryName = department.category ? department.category.name : 'Uncategorised'
    const categoryMatches = activeCategory.value === 'All' || categoryName === activeCategory.value
    const queryMatches =
      !query ||
      [department.name, department.description, categoryName].join(' ').toLowerCase().includes(query)

    return categoryMatches && queryMatches
  })
})

const listingCentres = computed(() => props.centres.slice(0, 3))

function selectSymptom(symptom) {
  if (symptom.url) {
    window.location.href = symptom.url
    return
  }

  searchQuery.value = symptom.title
  document.querySelector('#department-search')?.scrollIntoView({ behavior: 'smooth', block: 'center' })
}

function setSearchTerm(term) {
  searchQuery.value = term
  document.querySelector('#all-departments')?.scrollIntoView({ behavior: 'smooth', block: 'start' })
}

function symptomIcon(symptom) {
  const named = String(symptom.icon || '').trim()
  if (named && named !== 'stethoscope') return named

  const title = String(symptom.title || '').toLowerCase()
  if (title.includes('heart') || title.includes('chest')) return 'heart'
  if (title.includes('brain') || title.includes('nerve')) return 'brain'
  if (title.includes('bone') || title.includes('joint')) return 'bone'
  if (title.includes('women') || title.includes('pregnan') || title.includes('gyna') || title.includes('gyne')) return 'flower'
  if (title.includes('child') || title.includes('baby') || title.includes('paed') || title.includes('pediatr')) return 'baby'
  if (title.includes('skin') || title.includes('hair')) return 'sparkles'
  if (title.includes('ear') || title.includes('throat') || title.includes('ent') || title.includes('nose')) return 'ear'
  if (title.includes('digest') || title.includes('stomach') || title.includes('gut')) return 'drops'
  if (title.includes('urin') || title.includes('kidney')) return 'drops'
  if (title.includes('burn') || title.includes('reconstr')) return 'sparkles'
  return named || 'stethoscope'
}
</script>

<template>
  <Head title="Departments | AMZ Hospital" />

  <FrontendLayout>
    <div class="bg-white text-neutral-950 antialiased" style="font-family: Inter, ui-sans-serif, system-ui, sans-serif">
      <div>
        <div class="mx-auto w-full max-w-[1216px] px-4 sm:px-8">
          <nav class="flex items-center gap-2 py-6 text-xs leading-4 text-neutral-500" aria-label="Breadcrumb">
            <Link href="/" class="hover:text-neutral-950">Home</Link>
            <UiIcon name="chevron-right" class="size-3" />
            <span class="font-medium text-neutral-950">Departments</span>
          </nav>
        </div>

        <!-- ============================== Hero ============================= -->
        <section class="mx-auto w-full max-w-[1216px] px-4 py-10 sm:px-8" aria-labelledby="departments-page-title">
          <div class="grid grid-cols-1 items-start gap-8 lg:grid-cols-2 lg:gap-10">
            <div class="flex flex-col gap-6">
              <div class="flex items-center gap-3">
                <span class="h-px w-8 bg-neutral-900"></span>
                <p class="text-xs font-semibold uppercase leading-4 tracking-[4.48px] text-neutral-900">
                  {{ hero.badge || 'AMZ MEDICAL DEPARTMENTS' }}
                </p>
              </div>
              <h1
                id="departments-page-title"
                class="max-w-[650px] text-4xl font-semibold leading-10 text-neutral-950 sm:text-6xl sm:leading-[60px] lg:text-7xl lg:leading-[69px]"
              >
                {{ hero.title || 'Find the Right Department for Your Care.' }}
              </h1>
              <p v-if="hero.subtitle" class="max-w-[510px] pt-1 text-lg font-normal leading-8 text-neutral-500">
                {{ hero.subtitle }}
              </p>
              <div class="flex flex-wrap items-center gap-6 pt-6">
                <span class="inline-flex items-center gap-2 text-xs leading-4 text-neutral-500">
                  <UiIcon name="shield" class="size-4 text-neutral-900" />
                  Patient-first guidance
                </span>
                <span class="inline-flex items-center gap-2 text-xs leading-4 text-neutral-500">
                  <UiIcon name="map-pin" class="size-4 text-neutral-900" />
                  {{ props.contact?.address || 'Cha-80/3, Shadhinota Sarani, Progati Sarani Road, Uttar Badda, Dhaka-1212' }}
                </span>
              </div>
            </div>
            <div class="h-80 overflow-hidden rounded-3xl bg-neutral-100 shadow-[0px_1px_3px_0px_rgba(0,0,0,0.10)] lg:h-[430px]">
              <img
                :src="hero.image || '/assets/images/pages/department-consultation.jpg'"
                alt=""
                class="h-full w-full object-cover"
              />
            </div>
          </div>
        </section>

        <!-- ====================== What brings you here ==================== -->
        <section v-if="symptoms.length" class="mx-auto w-full max-w-[1216px] px-4 py-20 sm:px-8" aria-labelledby="needs-heading">
          <div class="flex max-w-[680px] flex-col gap-4">
            <h2 id="needs-heading" class="text-4xl font-semibold leading-10 text-neutral-950 lg:text-5xl lg:leading-[48px]">
              {{ needs.title || 'What Brings You Here?' }}
            </h2>
            <p v-if="needs.subtitle" class="text-lg leading-7 text-neutral-500">{{ needs.subtitle }}</p>
          </div>

          <div class="grid grid-cols-1 gap-4 pt-8 sm:grid-cols-2 lg:grid-cols-5">
            <button
              v-for="symptom in symptoms"
              :key="symptom.id"
              type="button"
              class="flex flex-col items-start gap-8 rounded-2xl bg-white p-5 text-left outline outline-1 outline-offset-[-1px] outline-neutral-200/70 hover:shadow-[0px_1px_3px_0px_rgba(0,0,0,0.10)]"
              @click="selectSymptom(symptom)"
            >
              <UiIcon :name="symptomIcon(symptom)" class="size-6 text-red-600" />
              <span class="flex w-full items-center justify-between gap-3">
                <strong class="text-base font-semibold leading-6 text-neutral-950">{{ symptom.title }}</strong>
                <UiIcon name="arrow-up-right" class="size-4 shrink-0 text-neutral-500" />
              </span>
            </button>
          </div>

          <p class="mt-6 flex items-center gap-2 text-xs leading-4 text-neutral-500">
            <UiIcon name="info" class="size-3.5" />
            Information provided here is for navigation and education, not medical diagnosis.
          </p>
        </section>

        <!-- ========================= Search panel ========================= -->
        <section
          id="department-search"
          class="mx-auto w-full max-w-[1216px] px-4 sm:px-8"
          aria-labelledby="specialty-search-title"
        >
          <div class="flex flex-col gap-5 rounded-3xl bg-neutral-100 p-6 md:p-10">
            <div class="flex flex-col justify-between gap-4 md:flex-row md:items-end">
              <div class="flex flex-col gap-3">
                <p class="text-xs font-semibold uppercase leading-4 tracking-[3.20px] text-neutral-900">
                  {{ search.badge || 'START YOUR SEARCH' }}
                </p>
                <h2 id="specialty-search-title" class="text-4xl font-semibold leading-10 text-neutral-950">
                  {{ search.title || 'Or Search by Specialty' }}
                </h2>
              </div>
              <p v-if="search.subtitle" class="max-w-80 text-sm leading-6 text-neutral-500">{{ search.subtitle }}</p>
            </div>

            <label class="relative block pt-3">
              <span class="sr-only">Search departments</span>
              <UiIcon name="search" class="pointer-events-none absolute left-5 top-1/2 size-5 -translate-y-1/2 text-neutral-500" />
              <input
                v-model="searchQuery"
                type="search"
                placeholder="Search departments, specialties or doctors…"
                class="h-16 w-full rounded-2xl bg-white pl-14 pr-5 text-sm text-neutral-950 shadow-[0px_1px_3px_0px_rgba(0,0,0,0.10)] outline-none placeholder:text-neutral-500"
              />
            </label>

            <div v-if="popular.length" class="flex flex-wrap items-center gap-3">
              <span class="text-xs leading-4 text-neutral-500">Popular:</span>
              <button
                v-for="term in popular"
                :key="term"
                type="button"
                class="inline-flex h-9 items-center rounded-full bg-white px-4 text-xs font-medium leading-4 text-neutral-950 shadow-[0px_1px_2px_0px_rgba(0,0,0,0.05)] outline outline-1 outline-offset-[-1px] outline-neutral-200 hover:bg-gray-50"
                @click="setSearchTerm(term)"
              >
                {{ term }}
              </button>
            </div>
          </div>
        </section>

        <!-- ======================== All departments ======================= -->
        <section
          id="all-departments"
          class="mx-auto w-full max-w-[1216px] px-4 py-20 sm:px-8"
          aria-labelledby="all-departments-title"
        >
          <div class="flex flex-col justify-between gap-4 pb-1 md:flex-row md:items-end">
            <div class="flex flex-col gap-3">
              <p class="text-xs font-semibold uppercase leading-4 tracking-[3.20px] text-neutral-900">
                {{ listing.badge || 'EXPLORE CARE' }}
              </p>
              <h2 id="all-departments-title" class="text-4xl font-semibold leading-10 text-neutral-950 lg:text-5xl lg:leading-[48px]">
                {{ listing.title || 'All Departments' }}
              </h2>
            </div>
            <p v-if="listing.subtitle" class="text-sm leading-5 text-neutral-500">{{ listing.subtitle }}</p>
          </div>

          <div
            v-if="departments.length && tabs.length > 1"
            class="mt-8 flex gap-4 overflow-x-auto border-b border-neutral-200 md:gap-8"
            role="tablist"
            aria-label="Department categories"
          >
            <button
              v-for="tab in tabs"
              :key="tab"
              type="button"
              role="tab"
              :aria-selected="activeCategory === tab"
              class="relative h-10 min-w-28 shrink-0 px-2 pb-4 text-center text-sm font-medium leading-5 text-neutral-950 md:min-w-36"
              :class="activeCategory === tab ? 'border-b-2 border-neutral-950' : 'border-b-2 border-transparent'"
              @click="activeCategory = tab"
            >
              {{ tab }}
            </button>
          </div>

          <div v-if="visibleDepartments.length" class="mt-8 grid grid-cols-1 gap-4 md:grid-cols-2">
            <Link
              v-for="department in visibleDepartments"
              :key="department.id"
              :href="department.url"
              class="flex items-center gap-6 rounded-2xl bg-neutral-100 p-4 hover:bg-neutral-200/60 md:gap-8"
            >
              <img
                v-if="isImageIcon(departmentIcon(department))"
                :src="departmentIcon(department)"
                alt=""
                class="size-24 shrink-0 object-contain"
                loading="lazy"
                decoding="async"
              />
              <span
                v-else-if="isSvgMarkup(departmentIcon(department))"
                class="flex size-24 shrink-0 items-center justify-center text-red-600"
                v-html="departmentIcon(department)"
              />
              <span v-else class="flex size-24 shrink-0 items-center justify-center text-red-600" aria-hidden="true">
                <UiIcon :name="iconName(departmentIcon(department))" class="size-10" />
              </span>
              <span class="flex min-w-0 flex-col gap-1">
                <span class="text-2xl font-semibold leading-9 text-black md:text-4xl">{{ department.name }}</span>
                <span v-if="department.description" class="text-base font-normal leading-7 text-black">
                  {{ department.description }}
                </span>
              </span>
            </Link>
          </div>

          <EmptyState
            v-else-if="departments.length"
            class="mt-8"
            title="No departments match your current search"
            description="Try clearing the search box or choosing a different category."
            compact
          />

          <EmptyState
            v-else
            class="mt-8"
            title="No departments published yet"
            description="Departments added in the admin panel appear here automatically."
          />
        </section>

        <!-- ===================== Centres of excellence ==================== -->
        <section
          v-if="listingCentres.length"
          class="mx-auto w-full max-w-[1216px] border-t border-neutral-200 px-4 py-20 sm:px-8"
          aria-labelledby="centers-title"
        >
          <div class="flex flex-col justify-between gap-6 md:flex-row md:items-end">
            <div class="flex flex-col gap-3">
              <p class="text-xs font-semibold uppercase leading-4 tracking-[3.20px] text-neutral-900">
                {{ centresSection.badge || 'FOCUSED EXPERTISE' }}
              </p>
              <h2 id="centers-title" class="text-4xl font-semibold leading-10 text-neutral-950 lg:text-5xl lg:leading-[48px]">
                Centers of Excellence
              </h2>
              <p class="pt-1 text-lg leading-7 text-neutral-500">
                {{ centresSection.subtitle || 'Focused expertise for specialized healthcare needs.' }}
              </p>
            </div>
            <Link
              :href="centresSection.primary_button?.url || '/centers-of-excellence'"
              class="inline-flex items-center gap-2 text-sm font-semibold leading-5 text-neutral-900 hover:text-red-600"
            >
                Explore all centers
              <UiIcon name="arrow-up-right" class="size-4" />
            </Link>
          </div>

          <div class="mt-10 grid grid-cols-1 gap-5 md:grid-cols-3">
            <article
              v-for="centre in listingCentres"
              :key="centre.id"
              class="flex flex-col overflow-hidden rounded-3xl outline outline-1 outline-offset-[-1px] outline-neutral-200/70"
              :class="centre.image ? 'bg-white shadow-[0px_1px_3px_0px_rgba(0,0,0,0.10)]' : 'bg-neutral-100'"
            >
              <div v-if="centre.image" class="h-48 overflow-hidden bg-neutral-100">
                <img :src="centre.image" :alt="centre.title" loading="lazy" class="h-full w-full object-cover" />
              </div>
              <div class="flex flex-1 flex-col gap-2 p-6">
                <UiIcon v-if="!centre.image" name="sparkles" class="size-7 text-neutral-900" />
                <h3
                  class="text-2xl font-semibold leading-8 text-neutral-950"
                  :class="centre.image ? '' : 'pt-20'"
                >
                  {{ centre.title }}
                </h3>
                <p v-if="centre.description" class="text-sm leading-6 text-neutral-500">{{ centre.description }}</p>
                <Link
                  v-if="centre.link_url"
                  :href="centre.link_url"
                  class="inline-flex items-center gap-2 pt-3 text-sm font-semibold leading-5 text-neutral-900 hover:text-red-600"
                >
                  {{ centre.link_label || 'Explore' }}
                  <UiIcon name="arrow-up-right" class="size-4" />
                </Link>
              </div>
            </article>
          </div>
        </section>

        <!-- ========================== Urgent care ========================= -->
        <aside class="mx-auto w-full max-w-[1216px] px-4 sm:px-8">
          <div class="flex flex-col justify-between gap-6 rounded-3xl bg-neutral-900/5 p-8 outline outline-1 outline-offset-[-1px] outline-neutral-900/20 md:flex-row md:items-center">
            <div class="flex items-start gap-4">
              <UiIcon name="activity" class="mt-1 size-6 shrink-0 text-neutral-900" />
              <div>
                <p class="text-2xl font-semibold leading-8 text-neutral-950">
                  {{ urgent.title || 'Need Urgent Medical Care?' }}
                </p>
                <p class="mt-2 text-sm leading-5 text-neutral-500">
                  {{ urgent.subtitle || "For emergencies, contact AMZ Hospital's emergency service immediately." }}
                </p>
              </div>
            </div>
            <div class="flex flex-wrap items-center gap-3">
              <a
                :href="`tel:${hotline}`"
                class="inline-flex h-11 items-center gap-4 rounded-full bg-red-600 px-4 text-sm font-semibold leading-5 text-neutral-50 shadow-[0px_1px_2px_0px_rgba(0,0,0,0.05)] hover:bg-red-700"
              >
                <UiIcon name="phone" class="size-4" />
                Call Emergency
              </a>
              <a
                :href="directionsUrl"
                target="_blank"
                rel="noreferrer"
                class="inline-flex h-11 items-center gap-4 rounded-full bg-white px-3 text-sm font-semibold leading-5 text-neutral-950 shadow-[0px_1px_2px_0px_rgba(0,0,0,0.05)] outline outline-1 outline-offset-[-1px] outline-neutral-200 hover:bg-gray-50"
              >
                <UiIcon name="navigation" class="size-4" />
                Get Directions
              </a>
            </div>
          </div>
        </aside>

        <!-- ========================== Closing CTA ========================= -->
        <section class="mx-auto w-full max-w-[1216px] px-4 py-16 sm:px-8">
          <div class="flex flex-col items-center gap-5 rounded-3xl bg-neutral-100 px-6 py-16 text-center md:px-12">
            <h2 class="text-4xl font-semibold leading-10 text-neutral-950 lg:text-5xl lg:leading-[48px]">
              Your Care Starts With the Right Specialist.
            </h2>
            <p class="max-w-[560px] text-lg leading-7 text-neutral-500">
              Find the department and doctor that best match your healthcare needs.
            </p>
            <div class="flex flex-wrap items-center justify-center gap-3 pt-3">
              <Link
                href="/find-doctor"
                class="inline-flex h-12 items-center gap-4 rounded-full bg-neutral-900 px-5 text-sm font-semibold leading-5 text-neutral-50 shadow-[0px_1px_2px_0px_rgba(0,0,0,0.05)] hover:bg-neutral-800"
              >
                Find a Doctor
                <UiIcon name="arrow-up-right" class="size-4" />
              </Link>
              <Link
                href="/appointments/book"
                class="inline-flex h-12 items-center rounded-full bg-white px-7 text-sm font-semibold leading-5 text-neutral-950 shadow-[0px_1px_2px_0px_rgba(0,0,0,0.05)] outline outline-1 outline-offset-[-1px] outline-neutral-200 hover:bg-gray-50"
              >
                Book Appointment
              </Link>
            </div>
          </div>
        </section>
      </div>
    </div>
  </FrontendLayout>
</template>
