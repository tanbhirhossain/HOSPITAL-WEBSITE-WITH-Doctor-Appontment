<script setup>
import { computed, ref, watch } from 'vue'
import { Head } from '@inertiajs/vue3'
import ArticleCard from '../Components/ArticleCard.vue'
import CentreCard from '../Components/CentreCard.vue'
import StatCounter from '../Components/StatCounter.vue'
import CtaButton from '../Components/CtaButton.vue'
import DepartmentCard from '../Components/DepartmentCard.vue'
import EmptyState from '../Components/EmptyState.vue'
import PackageCard from '../Components/PackageCard.vue'
import SectionHeading from '../Components/SectionHeading.vue'
import TestimonialCard from '../Components/TestimonialCard.vue'
import { useCarousel, useRotation } from '../Composables/useCarousel'
import FrontendLayout from '../Layouts/FrontendLayout.vue'
const props = defineProps({
  sections: { type: Object, default: () => ({}) },
  heroSlides: { type: Array, default: () => [] },
  quickActions: { type: Array, default: () => [] },
  departments: { type: Array, default: () => [] },
  centres: { type: Array, default: () => [] },
  packages: { type: Array, default: () => [] },

  news: { type: Array, default: () => [] },
  blogs: { type: Array, default: () => [] },
  partners: { type: Array, default: () => [] },
  testimonials: { type: Array, default: () => [] },
  stats: { type: Array, default: () => [] },
  mapEmbedUrl: { type: String, default: null },
  hotline: { type: String, default: '10699' },
})
/*
 * Weekly / Monthly / Yearly switch - restored at the client's request.
 * The same four packages are re-priced per period instead of showing a
 * single figure, which is how the site looked before the content pass.
 */
const period = ref('monthly')
const periods = [
  { key: 'monthly', label: 'Monthly' },
  { key: 'weekly', label: 'Weekly' },
  { key: 'yearly', label: 'Yearly' },
]
const periodPrices = computed(() =>
  props.packages.map((item) => ({
    ...item,
    activePrice: item.prices?.[period.value] ?? null,
  })),
)


const { handleClick } = useCarousel()

const hero = computed(() => props.sections.hero ?? {})
const heroParts = computed(() => hero.value.title_parts ?? { before: '', highlight: null, after: '' })

/**
 * Splits a slide's heading around its highlight phrase, mirroring
 * PageSectionPresenter::splitHighlight() on the PHP side so a per-slide
 * heading renders exactly like a page-section one.
 */
function splitHighlight(title, highlight) {
  const text = typeof title === 'string' ? title : ''

  // A phrase wrapped in **double asterisks** inside the heading is rendered in
  // brand red and the markers are stripped, so the whole headline is authored
  // in one field: "Advanced care, delivered with **a steady hand.**"
  const marked = text.match(/\*\*([^*]+)\*\*/)

  if (marked && marked.index !== undefined) {
    return {
      before: text.slice(0, marked.index).replace(/\*\*/g, ''),
      highlight: marked[1].trim(),
      after: text.slice(marked.index + marked[0].length).replace(/\*\*/g, ''),
    }
  }

  // No inline markup: fall back to the separate highlight phrase field.
  const phrase = typeof highlight === 'string' ? highlight.trim() : ''

  if (!phrase || !text) {
    return { before: text, highlight: null, after: '' }
  }

  // Matched case-insensitively, so an editor does not have to reproduce the
  // heading's capitalisation. The phrase is highlighted using the heading's
  // own casing, and a phrase that is not part of the heading highlights
  // nothing rather than being invented into the markup.
  const at = text.toLowerCase().indexOf(phrase.toLowerCase())

  if (at === -1) {
    return { before: text, highlight: null, after: '' }
  }

  return {
    before: text.slice(0, at),
    highlight: text.slice(at, at + phrase.length),
    after: text.slice(at + phrase.length),
  }
}

/**
 * The heading for the slide currently on screen. A slide that carries its
 * own `heading_title` overrides the global hero copy; one that does not
 * (and the no-slides fallback) keeps the site-wide heading untouched.
 */
const activeHeroParts = computed(() => {
  const slide = props.heroSlides[heroIndex.value] ?? {}
  const heading = typeof slide.heading_title === 'string' ? slide.heading_title.trim() : ''

  if (!heading) return heroParts.value

  return splitHighlight(heading, slide.highlight_text)
})

const STALE_CENTRES_TITLES = [
  'Different Needs. Different Levels of Care.',
  'Center of Excellence',
]

const centresHeading = computed(() => {
  const section = props.sections.centres ?? {}
  const stale = STALE_CENTRES_TITLES.includes(String(section.title ?? ''))

  const title = stale || !section.title ? 'Centres of excellence' : section.title

  return {
    ...section,
    badge: null,
    title,
    title_parts: stale ? { before: '', highlight: null, after: '' } : section.title_parts,
    subtitle: stale || !section.subtitle
      ? 'Precision medicine delivered with an unwavering commitment to craft.'
      : section.subtitle,
  }
})

/** Hero background slides, cycled every 6.5s. */
const { index: heroIndex } = useRotation(computed(() => props.heroSlides.length))

/** Department grid filter, built from the categories actually in use. */
const activeFilter = ref('all')

const categories = computed(() => {
  const names = new Map()

  props.departments.forEach((department) => {
    if (department.category) names.set(department.category.slug, department.category.name)
  })

  return [{ slug: 'all', name: 'All' }, ...[...names].map(([slug, name]) => ({ slug, name }))]
})

function isHidden(department) {
  if (activeFilter.value === 'all') return false

  return (department.category ? department.category.slug : 'uncategorised') !== activeFilter.value
}

const DEPT_PAGE = 6
const deptPage = ref(0)

const filteredDepartments = computed(() =>
  props.departments.filter((department) => !isHidden(department)),
)

const deptPageCount = computed(() =>
  Math.max(1, Math.ceil(filteredDepartments.value.length / DEPT_PAGE)),
)

const visibleDepartments = computed(() => {
  const start = deptPage.value * DEPT_PAGE
  return filteredDepartments.value.slice(start, start + DEPT_PAGE)
})

watch(activeFilter, () => {
  deptPage.value = 0
})

watch(deptPageCount, (count) => {
  if (deptPage.value > count - 1) deptPage.value = Math.max(0, count - 1)
})

function scrollDepartments(direction) {
  if (direction === 'left') {
    deptPage.value = Math.max(0, deptPage.value - 1)
    return
  }
  deptPage.value = Math.min(deptPageCount.value - 1, deptPage.value + 1)
}

/**
 * Doc 7.1 removed the weekly / monthly / yearly switch: a check-up is
 * priced once, so the carousel renders a single price per card.
 */
</script>

<template>
  <FrontendLayout>
    <Head title="AMZ Hospital Ltd. — Advanced care, delivered with a steady hand">
      <link v-if="heroSlides[0]?.image" rel="preload" as="image" :href="heroSlides[0].image" />
    </Head>

    <div @click="handleClick">

      <!-- ============================== Hero ============================== -->
      <section
        id="home"
        class="hero-section relative isolate min-h-[760px] overflow-hidden lg:h-[852px] lg:min-h-0"
        aria-labelledby="hero-title"
        data-hero-carousel
      >
        <div class="hero-slides absolute inset-0 -z-20" aria-hidden="true">
          <div
            v-for="(slide, slideIndex) in heroSlides"
            :key="slide.id ?? slideIndex"
            class="hero-slide"
            :class="{ 'is-active': heroIndex === slideIndex }"
            :style="{ backgroundImage: `url('${slide.image}')` }"
            data-hero-slide
          ></div>
          <!-- Fallback artwork when no slide has been uploaded yet. -->
          <div
            v-if="heroSlides.length === 0"
            class="hero-slide hero-slide--hospital is-active"
            data-hero-slide
          ></div>
        </div>
        <div class="hero-scrim absolute inset-0 -z-10 bg-gradient-to-r from-white/20 via-transparent to-transparent" aria-hidden="true"></div>

        <div class="hero-content mx-auto max-w-[1280px] px-5 sm:px-10">
          <div class="pt-32 sm:pt-48 lg:pt-[316px]">
            <h1
              id="hero-title"
              class="max-w-[820px] font-sans text-[42px] font-normal leading-[1.18] tracking-[-0.035em] sm:text-[52px] lg:text-[64px]"
            >
              <template v-if="activeHeroParts.highlight">
                {{ activeHeroParts.before }}<em class="font-semibold not-italic text-amz-red">{{ activeHeroParts.highlight }}</em>{{ activeHeroParts.after }}
              </template>
              <template v-else>{{ activeHeroParts.before || hero.title }}</template>
            </h1>

            <div v-if="hero.primary_button || hero.secondary_button" class="hero-actions mt-9 flex flex-col gap-3 sm:flex-row sm:gap-10 lg:mt-10">
              <CtaButton v-if="hero.primary_button" :button="hero.primary_button" variant="primary" />
              <CtaButton v-if="hero.secondary_button" :button="hero.secondary_button" variant="secondary" />
            </div>
          </div>
        </div>

        <div
          v-if="quickActions.length"
          class="quick-actions mt-16 grid grid-cols-2 gap-3 px-5 pb-8 sm:px-8 lg:absolute lg:bottom-[100px] lg:mt-0 lg:grid-cols-4 lg:gap-6 lg:px-0 lg:pb-0"
        >
          <a
                v-for="action in quickActions"
                :key="action.id"
                class="quick-action-card min-w-0"
                :href="action.url"
                :target="/^https?:/i.test(action.url) ? '_blank' : null"
                :rel="/^https?:/i.test(action.url) ? 'noopener noreferrer' : null"
              >
            <span class="max-w-[150px] text-[18px] leading-[1.35]">
              <template v-for="(line, lineIndex) in action.label_lines" :key="lineIndex">
                <br v-if="lineIndex > 0" />{{ line }}
              </template>
            </span>
            <img v-if="action.icon" class="h-11 w-11 shrink-0 object-contain" :src="action.icon" alt="" />
          </a>
        </div>
      </section>

      <!-- ========================== Departments =========================== -->
      <section
        id="departments"
        class="relative bg-white py-16 lg:py-16"
        aria-labelledby="departments-title"
        data-reveal
      >
        <div class="relative mx-auto w-full max-w-[1440px] px-5 sm:px-10 lg:px-16">
          <div class="mx-auto flex w-full max-w-[1217px] flex-col items-center gap-11">
            <div class="flex w-full max-w-[601px] flex-col items-center gap-8">
              <SectionHeading
                :section="sections.departments"
                :show-cta="false"
                title-class="section-title mt-4"
              />

              <div
                v-if="departments.length"
                class="flex w-full flex-wrap justify-center gap-2 overflow-hidden pb-1"
                role="group"
                aria-label="Filter departments"
              >
                <button
                  v-for="category in categories"
                  :key="category.slug"
                  class="filter-button"
                  type="button"
                  :data-active="activeFilter === category.slug"
                  :aria-pressed="activeFilter === category.slug"
                  @click="activeFilter = category.slug"
                >
                  {{ category.name }}
                </button>
              </div>
            </div>

            <div v-if="departments.length" class="relative w-full">
              <button
                class="carousel-arrow carousel-arrow-left hidden lg:flex"
                type="button"
                data-scroll-target="department-grid"
                data-scroll-direction="left"
                aria-label="Previous departments"
                :disabled="deptPage <= 0"
                @click.stop="scrollDepartments('left')"
              >
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M19 12H5M11 6l-6 6 6 6" /></svg>
              </button>

              <div
                id="department-grid"
                class="department-grid hide-scrollbar w-full"
              >
                <DepartmentCard
                  v-for="department in visibleDepartments"
                  :key="department.id"
                  :department="department"
                />
              </div>

              <button
                class="carousel-arrow carousel-arrow-right hidden lg:flex"
                type="button"
                data-scroll-target="department-grid"
                data-scroll-direction="right"
                aria-label="Next departments"
                :disabled="deptPage >= deptPageCount - 1"
                @click.stop="scrollDepartments('right')"
              >
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" /></svg>
              </button>
            </div>

            <EmptyState
              v-else
              title="No departments published yet"
              description="Departments are managed from the admin panel and appear here as soon as they are published."
            />

            <CtaButton
              v-if="sections.departments?.primary_button"
              :button="sections.departments.primary_button"
              variant="quiet"
            />
          </div>
        </div>
      </section>

      <!-- ====================== Centres of excellence ===================== -->
      <section id="centres" class="bg-white py-16 lg:py-[74px]" aria-labelledby="centres-title" data-reveal>
        <div class="mx-auto flex w-full max-w-[1255px] flex-col items-center gap-11 px-5 sm:px-8">
          <SectionHeading
            :section="centresHeading"
            :show-cta="false"
            title-class="section-title"
          />

          <div v-if="centres.length" class="grid w-full grid-cols-1 gap-5 md:grid-cols-2 md:gap-x-8">
            <CentreCard v-for="centre in centres" :key="centre.id" :centre="centre" />
          </div>

          <EmptyState v-else title="No centres published yet" />

          <CtaButton
            v-if="sections.centres?.primary_button"
            :button="sections.centres.primary_button"
            variant="quiet"
          />
        </div>
      </section>

      <!-- ========================= Health packages ======================== -->
      <section id="packages" class="relative bg-[#f5f5f5] py-20 lg:py-[74px]" aria-labelledby="packages-title" data-reveal>
        <div class="mx-auto max-w-[1280px] px-5 lg:px-0">
          <div class="text-center">
            <SectionHeading :section="sections.packages" />

            <div class="package-period" role="group" aria-label="Billing period">
              <button
                v-for="option in periods"
                :key="option.key"
                type="button"
                class="package-period__btn"
                :class="{ 'is-active': period === option.key }"
                :aria-pressed="period === option.key"
                @click="period = option.key"
              >
                {{ option.label }}
              </button>
            </div>
          </div>

          <div v-if="packages.length" class="relative mt-7 lg:mt-[28px]">
            <div class="absolute right-0 top-[-38px] hidden gap-3 lg:flex">
              <button class="slider-control" type="button" data-scroll-target="package-carousel" data-scroll-direction="left" aria-label="Previous health packages">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M19 12H5m6-6-6 6 6 6" /></svg>
              </button>
              <button class="slider-control" type="button" data-scroll-target="package-carousel" data-scroll-direction="right" aria-label="Next health packages">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6" /></svg>
              </button>
            </div>

            <div id="package-carousel" class="hide-scrollbar carousel-track flex snap-x gap-5 overflow-x-auto pb-3 sm:gap-8 lg:gap-10 lg:pb-0">
              <PackageCard
                v-for="item in periodPrices"
                :key="item.id + '-' + period"
                :package="item"
              />
            </div>
          </div>

          <EmptyState v-else class="mt-7" title="No health packages published yet" />
        </div>
      </section>

      <div class="hidden h-[111px] bg-white lg:block" aria-hidden="true"></div>

      <!-- ============================== News ============================= -->
      <section id="news" class="bg-white py-20 lg:py-0" aria-labelledby="news-title" data-reveal>
        <div class="mx-auto max-w-[1356px] px-5 lg:px-0">
          <h2 v-if="sections.news?.title" id="news-title" class="news-title">{{ sections.news.title }}</h2>

          <div v-if="news.length" class="mt-12 grid gap-8 md:grid-cols-3 lg:mt-[52px] lg:gap-6">
            <ArticleCard v-for="article in news" :key="article.id" :article="article" />
          </div>
          <EmptyState v-else class="mt-12" title="No news published yet" />

          <div v-if="sections.news?.primary_button" class="mt-7 text-center lg:mt-6">
            <CtaButton :button="sections.news.primary_button" variant="quiet" />
          </div>
        </div>
      </section>

      <!-- ============================== Blogs ============================ -->
      <section id="blogs" class="bg-white py-20 lg:py-[80px]" aria-labelledby="blogs-title" data-reveal>
        <div class="mx-auto max-w-[1356px] px-5 lg:px-0">
          <h2 v-if="sections.blogs?.title" id="blogs-title" class="news-title">{{ sections.blogs.title }}</h2>

          <div v-if="blogs.length" class="mt-12 grid gap-8 md:grid-cols-3 lg:mt-[52px] lg:gap-6">
            <ArticleCard v-for="article in blogs" :key="article.id" :article="article" />
          </div>
          <EmptyState v-else class="mt-12" title="No blog posts published yet" />

          <div v-if="sections.blogs?.primary_button" class="mt-7 text-center lg:mt-6">
            <CtaButton :button="sections.blogs.primary_button" variant="quiet" />
          </div>
        </div>
      </section>

      <!-- ======================= Corporate services ====================== -->
      <section id="about" class="relative bg-[#f5f5f5] py-20 lg:py-[70px]" aria-labelledby="corporate-title" data-reveal>
        <div class="mx-auto max-w-[1344px] px-5 lg:px-0">
          <div class="mx-auto max-w-[1195px] text-center">
            <h2 v-if="sections.corporate?.title" id="corporate-title" class="corporate-title">
              {{ sections.corporate.title }}
            </h2>
            <p v-if="sections.corporate?.subtitle" class="corporate-copy mt-6">{{ sections.corporate.subtitle }}</p>
          </div>

          <div v-if="partners.length" class="relative mt-10 lg:mt-[35px]">
            <button class="brand-arrow left-0 hidden lg:flex" type="button" data-scroll-target="partner-carousel" data-scroll-direction="left" aria-label="Previous partners">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M19 12H5m6-6-6 6 6 6" /></svg>
            </button>

            <div id="partner-carousel" class="hide-scrollbar carousel-track mx-auto flex max-w-[1194px] snap-x justify-start gap-5 overflow-x-auto pb-2 sm:gap-7 lg:gap-[46px] lg:pb-0">
              <div v-for="partner in partners" :key="partner.id" class="partner-card snap-start">
                <img v-if="partner.logo" :src="partner.logo" :alt="partner.name" loading="lazy" decoding="async" />
              </div>
            </div>

            <button class="brand-arrow right-0 hidden lg:flex" type="button" data-scroll-target="partner-carousel" data-scroll-direction="right" aria-label="Next partners">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6" /></svg>
            </button>
          </div>
        </div>
      </section>

      <!-- ========================= Patient stories ======================= -->
      <section id="stories" class="bg-white py-20 lg:py-[80px]" aria-labelledby="stories-title" data-reveal>
        <div class="mx-auto max-w-[1280px] px-5 lg:px-0">
          <div class="relative text-center">
            <h2 id="stories-title" class="section-title text-[38px] sm:text-[42px]">
              <template v-if="sections.stories?.title_parts?.highlight">
                {{ sections.stories.title_parts.before }}<em class="font-semibold not-italic text-amz-red">{{ sections.stories.title_parts.highlight }}</em>{{ sections.stories.title_parts.after }}
              </template>
              <template v-else>{{ sections.stories?.title }}</template>
            </h2>
            <p v-if="sections.stories?.subtitle" class="mt-1 text-[13px]">{{ sections.stories.subtitle }}</p>

            <div v-if="testimonials.length" class="absolute right-0 top-[46px] hidden gap-3 lg:flex">
              <button class="slider-control" type="button" data-scroll-target="testimonial-carousel" data-scroll-direction="left" aria-label="Previous patient stories">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M19 12H5m6-6-6 6 6 6" /></svg>
              </button>
              <button class="slider-control" type="button" data-scroll-target="testimonial-carousel" data-scroll-direction="right" aria-label="Next patient stories">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6" /></svg>
              </button>
            </div>
          </div>

          <div
            v-if="testimonials.length"
            id="testimonial-carousel"
            class="testimonial-carousel hide-scrollbar mt-10 snap-x gap-0 overflow-x-auto lg:mt-[76px]"
          >
            <TestimonialCard
              v-for="(testimonial, index) in testimonials"
              :key="testimonial.id"
              :testimonial="testimonial"
              :index="index"
            />
          </div>

          <EmptyState v-else class="mt-10" title="No patient stories published yet" />
        </div>
      </section>

      <!-- =========================== Statistics ========================== -->
      <section v-if="stats.length" class="bg-black py-20 text-white lg:py-[121px]" aria-label="AMZ Hospital statistics" data-reveal>
        <div class="mx-auto grid max-w-[1271px] grid-cols-2 gap-y-10 px-5 text-center sm:grid-cols-4 lg:px-0">
          <div v-for="stat in stats" :key="stat.id" class="stat">
            <StatCounter :value="stat.value" />
            <span>{{ stat.label }}</span>
          </div>
        </div>
      </section>

      <!-- ============================= Map =============================== -->
      <section v-if="mapEmbedUrl" class="h-[340px] overflow-hidden sm:h-[420px] lg:h-[533px]" aria-label="AMZ Hospital location map">
        <iframe
          class="h-full w-full object-cover object-center"
          :src="mapEmbedUrl"
          title="AMZ Hospital Ltd"
          loading="lazy"
          referrerpolicy="no-referrer-when-downgrade"
        ></iframe>
      </section>

    </div>
  </FrontendLayout>
</template>
