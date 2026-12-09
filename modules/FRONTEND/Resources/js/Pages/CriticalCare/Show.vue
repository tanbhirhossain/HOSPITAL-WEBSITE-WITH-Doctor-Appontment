
<script setup>
import { computed, ref } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import UiIcon from '../../Components/UiIcon.vue'
import FrontendLayout from '../../Layouts/FrontendLayout.vue'

/**
 * One critical-care unit page. Layout follows the attached single PDF
 * (stacked hero, 2×2 feature strip, centered understanding, full-width
 * environment photo, stacked journey cards, premium team cards, bento
 * gallery, stacked family + FAQ, closing CTA). Copy, images and FAQs
 * come from the unit row's meta JSON — dump ICU names, AMZ Critical
 * Care Team cards and placehold.co art are not frozen.
 */
const props = defineProps({
  unit: { type: Object, default: null },
  hotline: { type: String, default: '10699' },
  copy: { type: Object, default: () => ({}) },
  seo: { type: Object, default: () => ({}) },
  navigation: { type: Object, default: () => ({ previous: null, next: null }) },
})

const name = computed(() => props.unit?.title ?? 'Unit')
const heroTitle = computed(() => props.unit?.hero_title || props.unit?.lead || name.value)
const heroLead = computed(() => props.unit?.hero_lead || props.unit?.body || '')
const pills = computed(() => props.unit?.pills ?? [])
const overlay = computed(() => props.unit?.overlay ?? {})
const features = computed(() => props.unit?.features ?? [])
const understanding = computed(() => props.unit?.understanding ?? null)
const environment = computed(() => props.unit?.environment ?? null)
const journey = computed(() => props.unit?.journey ?? null)
const team = computed(() => props.unit?.team ?? null)
const gallery = computed(() => (props.unit?.gallery ?? []).filter((item) => item?.image))
const showGallery = computed(() => Boolean(props.unit?.gallery_visible) && gallery.value.length > 0)
const family = computed(() => props.unit?.family ?? null)
const faqs = computed(() => props.unit?.faqs ?? [])
const combinedFaqs = computed(() => {
  const familyItems = (family.value?.items ?? []).map((item) => ({ title: item.title, body: item.body }))
  return [...familyItems, ...faqs.value]
})
const cta = computed(() => props.unit?.cta ?? null)
const heroImage = computed(() => props.unit?.image || '/assets/images/pages/facility-icu.jpg')

const openFaq = ref(0)

const tel = () => `tel:${props.hotline}`

const specialistLabel = computed(() => {
  if (cta.value?.secondary_text) return cta.value.secondary_text
  const labels = {
    ccu: 'Find a Cardiologist',
    nicu: 'Find a Pediatrician',
    'post-operative-care': 'Find a Surgeon',
  }
  return labels[props.unit?.slug] || 'Find a Specialist'
})

const toggleFaq = (index) => {
  openFaq.value = openFaq.value === index ? null : index
}
</script>

<template>
  <Head :title="`${unit ? name : 'Not found'} | AMZ Hospital`" />

  <FrontendLayout>
    <div class="bg-white text-neutral-950 antialiased">
      <template v-if="!unit">
        <section class="mx-auto w-full max-w-[1280px] px-5 py-12 md:px-8">
          <nav class="flex items-center gap-2 text-xs leading-4 text-neutral-500" aria-label="Breadcrumb">
            <Link href="/" class="hover:text-neutral-950">Home</Link>
            <UiIcon name="chevron-right" class="size-3" />
            <Link href="/critical-care" class="hover:text-neutral-950">Critical Care</Link>
          </nav>
          <h1 class="mt-8 text-4xl font-semibold leading-10 text-neutral-950 md:text-5xl md:leading-[48px]">
            We could not find that unit.
          </h1>
          <p class="mt-4 max-w-[576px] text-lg leading-8 text-neutral-500">
            It may have been renamed or unpublished. Browse the critical-care services, or start from the listing.
          </p>
          <Link
            href="/critical-care"
            class="mt-6 inline-flex h-12 items-center justify-center rounded-full bg-rose-700 px-6 text-sm font-semibold text-white hover:bg-rose-800"
          >
            All critical-care units
          </Link>
        </section>
      </template>

      <template v-else>
        <!-- ============================== Hero ============================== -->
        <section class="mx-auto w-full max-w-[1280px] px-5 pb-16 pt-6 md:px-8 md:pt-10">
          <nav class="flex items-center gap-2 text-xs leading-4 text-neutral-500" aria-label="Breadcrumb">
            <Link href="/" class="hover:text-neutral-950">Home</Link>
            <UiIcon name="chevron-right" class="size-3" />
            <Link href="/critical-care" class="hover:text-neutral-950">Critical Care</Link>
            <UiIcon name="chevron-right" class="size-3" />
            <span>{{ name }}</span>
          </nav>

          <div class="mt-10 flex max-w-[720px] flex-col gap-6">
            <div class="flex items-center gap-3">
              <span class="h-px w-8 bg-pink-900" aria-hidden="true"></span>
              <span class="text-xs font-bold uppercase leading-6 tracking-[5.6px] text-pink-900">{{ copy?.hero?.badge || 'Critical Care' }}</span>
            </div>
            <h1 class="text-4xl font-semibold leading-[44px] text-gray-900 md:text-6xl md:leading-[59px] lg:text-7xl lg:leading-[69px]">
              {{ heroTitle }}
            </h1>
            <p v-if="heroLead" class="text-base leading-7 text-neutral-500 md:text-lg md:leading-8">
              {{ heroLead }}
            </p>
            <div v-if="pills.length" class="flex max-w-[548px] flex-wrap gap-2">
              <span
                v-for="label in pills"
                :key="label"
                class="inline-flex h-10 items-center gap-2 rounded-full bg-gray-50 px-3 text-xs text-neutral-950 transition duration-300 hover:bg-white hover:shadow-sm"
              >
                <UiIcon name="check" class="size-3 text-rose-700" />
                {{ label }}
              </span>
            </div>
          </div>

          <div class="group relative mt-10 h-[340px] overflow-hidden rounded-3xl shadow-xl md:h-[510px]">
            <img :src="heroImage" :alt="name" class="h-full w-full object-cover" />
            <!-- <div
              v-if="overlay.title"
              class="absolute bottom-5 left-5 right-5 max-w-[607px] rounded-2xl bg-white/90 p-5 shadow-lg outline outline-1 outline-white/70 backdrop-blur-md"
            >
              <p class="text-[10px] font-bold uppercase leading-6 tracking-[4.8px] text-pink-900">
                {{ overlay.kicker }}
              </p>
              <p class="pt-1 text-base font-semibold leading-6 text-neutral-950">{{ overlay.title }}</p>
              <p v-if="overlay.lead" class="text-sm leading-5 text-neutral-500">{{ overlay.lead }}</p>
              <div v-if="overlay.checks?.length" class="flex flex-wrap gap-x-5 gap-y-2 pt-3 text-xs leading-4 text-neutral-500">
                <span v-for="check in overlay.checks" :key="check" class="inline-flex items-center gap-1.5">
                  <UiIcon name="check" class="size-3 text-rose-700" />
                  {{ check }}
                </span>
              </div>
            </div> -->
          </div>
        </section>

        <!-- =========================== Features ========================== -->
        <section v-if="features.length" class="border-y border-neutral-200 bg-neutral-50">
          <div class="mx-auto grid w-full max-w-[1280px] grid-cols-1 sm:grid-cols-2">
            <article
              v-for="(feature, index) in features"
              :key="feature.title"
              class="flex items-start justify-between gap-4 px-8 py-8 transition-colors duration-200 hover:bg-white"
              :class="[
                index % 2 === 0 ? 'sm:border-r sm:border-neutral-200' : '',
                index < features.length - 2 ? 'border-b border-neutral-200' : '',
              ]"
            >
              <span>
                <span class="block text-[10px] font-bold uppercase tracking-[2px] text-rose-700">{{ feature.number }}</span>
                <span class="mt-1 block text-sm font-semibold leading-5 text-neutral-950">{{ feature.title }}</span>
              </span>
              <UiIcon :name="feature.icon || 'activity'" class="mt-0.5 size-5 shrink-0 text-rose-700" />
            </article>
          </div>
        </section>

        <!-- ======================== Understanding ======================== -->
        <section v-if="understanding" class="mx-auto w-full max-w-[896px] px-5 py-16 md:px-8 md:py-24">
          <p v-if="understanding.kicker" class="text-center text-xs font-bold uppercase leading-6 tracking-[5.6px] text-pink-900">
            {{ understanding.kicker }}
          </p>
          <h2 class="mt-4 text-center text-3xl font-semibold leading-10 text-neutral-950 md:text-5xl md:leading-[60px]">
            {{ understanding.title }}
          </h2>
          <p v-if="understanding.headline" class="mt-6 text-center text-lg font-semibold leading-8 text-neutral-950 md:text-2xl md:leading-8">
            {{ understanding.headline }}
          </p>
          <p
            v-for="paragraph in understanding.paragraphs || []"
            :key="paragraph"
            class="mt-4 text-base leading-7 text-neutral-500"
          >
            {{ paragraph }}
          </p>
          <p
            v-if="understanding.note"
            class="mt-6 border-l-2 border-rose-700 pl-4 text-sm leading-6 text-neutral-500"
          >
            {{ understanding.note }}
          </p>
        </section>

        <!-- ======================== Environment ======================== -->
        <!-- <section v-if="environment" class="bg-gray-50 px-5 py-16 md:px-8 md:py-24">
          <div class="mx-auto w-full max-w-[1280px]">
            <div class="group relative overflow-hidden rounded-3xl">
              <img
                :src="environment.image || heroImage"
                :alt="environment.caption || name"
                class="h-72 w-full object-cover md:h-[420px]"
              />
              <div class="absolute inset-0 bg-gradient-to-t from-black/55 via-black/10 to-transparent"></div>
              <p
                v-if="environment.caption"
                class="absolute bottom-8 left-8 max-w-xl text-2xl font-semibold leading-8 text-white md:text-3xl md:leading-9"
              >
                {{ environment.caption }}
              </p>
            </div>
            <div v-if="environment.points?.length" class="mt-8 flex flex-col gap-6">
              <article v-for="point in environment.points" :key="point.title" class="flex gap-4">
                <UiIcon :name="point.icon || 'activity'" class="mt-0.5 size-6 shrink-0 text-rose-700" />
                <span>
                  <h3 class="text-base font-semibold leading-6 text-neutral-950">{{ point.title }}</h3>
                  <p class="mt-1 text-sm leading-6 text-neutral-500">{{ point.body }}</p>
                </span>
              </article>
            </div>
          </div>
        </section> -->

        <!-- ============================ Journey ========================== -->
        <section v-if="journey" class="mx-auto w-full max-w-[1280px] px-5 py-16 md:px-8 md:py-24">
          <p class="text-center text-xs font-bold uppercase leading-6 tracking-[5.6px] text-pink-900">
            {{ journey.kicker }}
          </p>
          <h2 class="mt-4 text-center text-3xl font-semibold leading-10 text-neutral-950 md:text-5xl md:leading-[48px]">
            {{ journey.title }}
          </h2>
          <div v-if="journey.steps?.length" class="mt-10 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
            <article
              v-for="step in journey.steps"
              :key="step.number"
              class="rounded-2xl bg-white px-6 py-6 shadow-[0px_1px_3px_0px_rgba(0,0,0,0.06)] outline outline-1 outline-neutral-200 transition-shadow duration-200"
            >
              <span class="flex size-10 items-center justify-center rounded-full bg-rose-700 text-xs font-bold text-white">
                {{ step.number }}
              </span>
              <UiIcon :name="step.icon || 'activity'" class="mt-4 size-5 text-rose-700" />
              <h3 class="mt-3 text-base font-semibold leading-6 text-neutral-950">{{ step.title }}</h3>
              <p class="mt-1 text-sm leading-6 text-neutral-500">{{ step.body }}</p>
            </article>
          </div>
        </section>

        <!-- ============================== Team =========================== -->
        <section v-if="team" class="cc-team-section px-5 py-20 md:px-8 md:py-28">
          <span class="cc-team-section__glow cc-team-section__glow--one" aria-hidden="true"></span>
          <span class="cc-team-section__glow cc-team-section__glow--two" aria-hidden="true"></span>
          <div class="cc-team-section__inner mx-auto w-full max-w-[1280px]">
            <div class="cc-team-heading">
              <p class="cc-team-kicker">{{ team.kicker || 'The People Behind the Care' }}</p>
              <h2 class="cc-team-title">{{ team.title }}</h2>
              <p v-if="team.lead" class="cc-team-lead">{{ team.lead }}</p>
            </div>

            <div v-if="team.cards?.length" class="cc-team-grid mt-12">
              <component
                :is="card.url ? Link : 'article'"
                v-for="(card, index) in team.cards"
                :key="card.title"
                :href="card.url || undefined"
                :style="{ animationDelay: (index * 90) + 'ms' }"
                :class="{ 'cc-team-card--linked': card.url }"
                class="cc-team-card group"
              >
                <span class="cc-team-card__orb" aria-hidden="true"></span>
                <span class="cc-team-card__top">
                  <span class="cc-team-card__monogram">{{ card.initials || 'AMZ' }}</span>
                  <span class="cc-team-card__index">CARE TEAM <span>{{ String(index + 1).padStart(2, '0') }}</span></span>
                </span>
                <span class="cc-team-card__copy">
                  <span class="cc-team-card__title">{{ card.title }}</span>
                  <span v-if="card.lead" class="cc-team-card__lead">{{ card.lead }}</span>
                </span>
                <span v-if="card.url" class="cc-team-card__action">
                  <span>{{ card.action || 'Meet the Team' }}</span>
                  <span class="cc-team-card__action-icon"><UiIcon name="arrow-right" class="size-4" /></span>
                </span>
              </component>
            </div>
          </div>
        </section>

        <!-- ============================ Gallery ========================== -->
        <section v-if="showGallery" class="mx-auto w-full max-w-[1280px] px-5 py-16 md:px-8 md:py-24">
          <p class="text-center text-xs font-bold uppercase leading-6 tracking-[5.6px] text-pink-900">{{ copy?.gallery?.badge || 'Inside the Unit' }}</p>
          <h2 class="mt-4 text-center text-3xl font-semibold leading-10 text-neutral-950 md:text-5xl md:leading-[48px]">
            {{ copy?.gallery?.title || 'Inside Our Critical Care Environment' }}
          </h2>
          <div class="mt-8 grid grid-cols-2 gap-3 md:grid-cols-4">
            <figure
              v-for="(item, index) in gallery"
              :key="item.label || item.image"
              class="group relative overflow-hidden rounded-2xl"
              :class="item.featured || index === 0 ? 'col-span-2 row-span-2 min-h-[280px] md:min-h-[420px]' : 'min-h-[140px] md:min-h-[200px]'"
            >
              <img :src="item.image" :alt="item.label || name" class="h-full w-full object-cover" />
              <div class="absolute inset-0 bg-gradient-to-t from-black/50 via-transparent to-transparent"></div>
              <figcaption v-if="item.label" class="absolute bottom-3 left-3 text-xs font-medium text-white">
                {{ item.label }}
              </figcaption>
            </figure>
          </div>
        </section>

        <!-- ============================== FAQ ============================ -->
        <section v-if="combinedFaqs.length" class="mx-auto w-full max-w-[896px] px-5 py-16 md:px-0 md:py-24">
          <p class="text-center text-xs font-bold uppercase leading-6 tracking-[5.6px] text-pink-900">{{ copy?.faq?.badge || 'Frequently Asked Questions' }}</p>
          <h2 class="mt-4 text-center text-3xl font-semibold leading-10 text-neutral-950 md:text-5xl md:leading-[48px]">
            {{ (copy?.faq?.title || 'Common Questions About {name}').replace('{name}', name) }}
          </h2>
          <div class="mt-8 flex flex-col gap-3">
            <div
              v-for="(faq, index) in combinedFaqs"
              :key="faq.title"
              class="rounded-2xl bg-white px-5 py-4 outline outline-1 outline-neutral-200 transition-shadow duration-200"
            >
              <button
                type="button"
                class="flex min-h-11 w-full items-center justify-between gap-4 py-1 text-left"
                :aria-expanded="openFaq === index"
                @click="toggleFaq(index)"
              >
                <span class="text-base font-semibold leading-7 text-neutral-950 md:text-lg">{{ faq.title }}</span>
                <UiIcon
                  :name="openFaq === index ? 'minus' : 'chevron-down'"
                  class="size-5 shrink-0 text-rose-700"
                />
              </button>
              <p v-if="openFaq === index" class="max-w-[768px] pt-3 text-base leading-7 text-neutral-500">
                {{ faq.body }}
              </p>
            </div>
          </div>
        </section>

        <!-- ============================ Final CTA ======================== -->
        <section class="mx-auto w-full max-w-[1280px] px-5 py-16 text-center md:px-8 md:py-24">
          <p class="text-xs font-bold uppercase leading-6 tracking-[5.6px] text-pink-900">
            {{ cta?.kicker || `${name} at AMZ` }}
          </p>
          <h2 class="mx-auto mt-4 max-w-[672px] text-3xl font-semibold leading-10 text-neutral-950 md:text-5xl md:leading-[60px]">
            {{ cta?.title || `Need More Information About ${name}?` }}
          </h2>
          <p class="mt-4 text-base leading-6 text-neutral-500">
            {{ cta?.lead || 'Our team can help you understand the available critical-care services and next steps.' }}
          </p>
          <div class="mt-6 flex flex-wrap justify-center gap-3">
            <a :href="copy?.cta?.primary_button?.url || tel()" class="inline-flex h-12 items-center rounded-full bg-rose-700 px-7 text-sm font-semibold text-white shadow-sm transition-colors duration-200 hover:bg-rose-800">
              {{ copy?.cta?.primary_button?.text || 'Contact AMZ' }}
            </a>
            <Link :href="copy?.cta?.secondary_button?.url || '/find-doctor'" class="inline-flex h-12 items-center gap-2 rounded-full bg-white px-5 text-sm font-semibold text-neutral-950 outline outline-1 outline-neutral-200 transition-colors duration-200 hover:bg-gray-50">
              {{ specialistLabel }}
              <UiIcon name="arrow-right" class="size-4" />
            </Link>
          </div>
        </section>
        <!-- ======================== Unit navigation ======================== -->
        <section class="cc-unit-navigation">
          <div class="cc-unit-navigation__inner mx-auto w-full max-w-[1280px]">
            <div class="cc-unit-navigation__heading">
              <div>
                <p class="cc-unit-navigation__eyebrow">Continue exploring</p>
                <h2>Critical care units</h2>
              </div>
              <Link href="/critical-care" class="cc-unit-navigation__all">
                Browse all units
                <UiIcon name="arrow-right" class="size-4" />
              </Link>
            </div>

            <nav class="cc-unit-navigation__grid" aria-label="Previous and next critical care unit">
              <Link
                v-if="navigation?.previous"
                :href="navigation.previous.url"
                class="cc-unit-navigation__card cc-unit-navigation__card--previous"
              >
                <span class="cc-unit-navigation__icon"><UiIcon name="chevron-left" class="size-5" /></span>
                <span class="cc-unit-navigation__copy">
                  <span class="cc-unit-navigation__label">Previous unit</span>
                  <span class="cc-unit-navigation__title">{{ navigation.previous.title }}</span>
                </span>
              </Link>
              <div v-else class="cc-unit-navigation__card cc-unit-navigation__card--disabled" aria-disabled="true">
                <span class="cc-unit-navigation__icon"><UiIcon name="chevron-left" class="size-5" /></span>
                <span class="cc-unit-navigation__copy">
                  <span class="cc-unit-navigation__label">Previous unit</span>
                  <span class="cc-unit-navigation__title">First in this list</span>
                </span>
              </div>

              <Link
                v-if="navigation?.next"
                :href="navigation.next.url"
                class="cc-unit-navigation__card cc-unit-navigation__card--next"
              >
                <span class="cc-unit-navigation__icon"><UiIcon name="chevron-right" class="size-5" /></span>
                <span class="cc-unit-navigation__copy">
                  <span class="cc-unit-navigation__label">Next unit</span>
                  <span class="cc-unit-navigation__title">{{ navigation.next.title }}</span>
                </span>
              </Link>
              <div v-else class="cc-unit-navigation__card cc-unit-navigation__card--disabled cc-unit-navigation__card--next" aria-disabled="true">
                <span class="cc-unit-navigation__icon"><UiIcon name="chevron-right" class="size-5" /></span>
                <span class="cc-unit-navigation__copy">
                  <span class="cc-unit-navigation__label">Next unit</span>
                  <span class="cc-unit-navigation__title">End of this list</span>
                </span>
              </div>
            </nav>
          </div>
        </section>

      </template>
    </div>
  </FrontendLayout>
</template>
<style scoped>
.cc-team-section {
  position: relative;
  isolation: isolate;
  overflow: hidden;
  background:
    radial-gradient(ellipse at 12% 8%, rgba(255, 255, 255, 0.94), transparent 34%),
    radial-gradient(ellipse at 92% 88%, rgba(251, 207, 232, 0.42), transparent 34%),
    linear-gradient(135deg, #fbf8fa 0%, #fff 52%, #faf5f7 100%);
}
.cc-team-section__glow {
  position: absolute;
  z-index: 0;
  width: 360px;
  height: 360px;
  border-radius: 50%;
  filter: blur(54px);
  opacity: 0.35;
  pointer-events: none;
}
.cc-team-section__glow--one { top: -190px; left: -110px; background: #fbcfe8; }
.cc-team-section__glow--two { right: -150px; bottom: -230px; background: #fecdd3; }
.cc-team-section__inner { position: relative; z-index: 1; }
.cc-team-heading { max-width: 800px; margin: 0 auto; text-align: center; }
.cc-team-kicker,
.cc-unit-navigation__eyebrow {
  margin: 0;
  color: #9f1239;
  font-size: 0.69rem;
  font-weight: 800;
  letter-spacing: 0.32em;
  line-height: 1.6;
  text-transform: uppercase;
}
.cc-team-title {
  margin: 1rem 0 0;
  color: #16151a;
  font-size: clamp(2.1rem, 4.2vw, 3.65rem);
  font-weight: 650;
  letter-spacing: -0.055em;
  line-height: 1.08;
  text-wrap: balance;
}
.cc-team-lead {
  max-width: 680px;
  margin: 1.15rem auto 0;
  color: #66616b;
  font-size: 1rem;
  line-height: 1.8;
}
.cc-team-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(min(100%, 340px), 1fr));
  gap: 1.1rem;
}
.cc-team-card {
  position: relative;
  display: flex;
  min-height: 255px;
  flex-direction: column;
  overflow: hidden;
  border: 1px solid rgba(81, 31, 48, 0.11);
  border-radius: 26px;
  padding: clamp(1.35rem, 2.5vw, 2rem);
  background: linear-gradient(145deg, rgba(255, 255, 255, 0.98), rgba(255, 250, 252, 0.96));
  box-shadow: 0 14px 40px rgba(61, 26, 42, 0.07), 0 2px 8px rgba(61, 26, 42, 0.035);
  color: inherit;
  text-align: left;
  text-decoration: none;
  animation: cc-team-rise 650ms cubic-bezier(0.2, 0.75, 0.25, 1) backwards;
  animation-delay: 0ms;
  transition: border-color 260ms ease, box-shadow 300ms ease, transform 300ms ease;
}
.cc-team-card::before {
  position: absolute;
  inset: 0;
  border-radius: inherit;
  background: linear-gradient(120deg, rgba(190, 18, 60, 0.045), transparent 44%, rgba(244, 114, 182, 0.07));
  content: "";
  opacity: 0;
  transition: opacity 300ms ease;
}
.cc-team-card__orb {
  position: absolute;
  top: -76px;
  right: -58px;
  width: 190px;
  height: 190px;
  border: 1px solid rgba(190, 18, 60, 0.07);
  border-radius: 50%;
  background: radial-gradient(circle, rgba(251, 207, 232, 0.32), rgba(255, 255, 255, 0) 68%);
  transition: transform 500ms ease, opacity 300ms ease;
}
.cc-team-card__top,
.cc-team-card__copy,
.cc-team-card__action { position: relative; z-index: 1; }
.cc-team-card__top { display: flex; align-items: center; justify-content: space-between; gap: 1rem; }
.cc-team-card__monogram {
  display: grid;
  width: 58px;
  height: 58px;
  flex: 0 0 auto;
  place-items: center;
  border: 1px solid rgba(255, 255, 255, 0.48);
  border-radius: 19px;
  background: linear-gradient(145deg, #be123c, #881337);
  box-shadow: 0 10px 22px rgba(159, 18, 57, 0.23);
  color: white;
  font-size: 0.9rem;
  font-weight: 800;
  letter-spacing: 0.05em;
  transition: border-radius 280ms ease, transform 280ms ease, box-shadow 280ms ease;
}
.cc-team-card__index {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  color: #92838a;
  font-size: 0.61rem;
  font-weight: 800;
  letter-spacing: 0.16em;
}
.cc-team-card__index span { color: #9f1239; font-variant-numeric: tabular-nums; }
.cc-team-card__copy { display: flex; flex-direction: column; margin-top: 1.45rem; }
.cc-team-card__title { color: #211d22; font-size: 1.24rem; font-weight: 700; letter-spacing: -0.025em; line-height: 1.35; }
.cc-team-card__lead { max-width: 44ch; margin-top: 0.5rem; color: #716b73; font-size: 0.91rem; line-height: 1.65; }
.cc-team-card__action {
  display: inline-flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  margin-top: auto;
  padding-top: 1.4rem;
  color: #9f1239;
  font-size: 0.86rem;
  font-weight: 750;
}
.cc-team-card__action-icon {
  display: grid;
  width: 36px;
  height: 36px;
  place-items: center;
  border: 1px solid rgba(190, 18, 60, 0.13);
  border-radius: 50%;
  background: rgba(255, 255, 255, 0.9);
  transition: color 240ms ease, background 240ms ease, transform 240ms ease, border-color 240ms ease;
}
.cc-team-card--linked { cursor: pointer; }
.cc-team-card--linked:hover,
.cc-team-card--linked:focus-visible {
  border-color: rgba(190, 18, 60, 0.3);
  box-shadow: 0 24px 58px rgba(112, 24, 54, 0.14), 0 5px 16px rgba(61, 26, 42, 0.06);
  transform: translateY(-7px);
}
.cc-team-card--linked:hover::before,
.cc-team-card--linked:focus-visible::before { opacity: 1; }
.cc-team-card--linked:hover .cc-team-card__orb,
.cc-team-card--linked:focus-visible .cc-team-card__orb { transform: scale(1.2) translate(-8px, 7px); }
.cc-team-card--linked:hover .cc-team-card__monogram,
.cc-team-card--linked:focus-visible .cc-team-card__monogram { border-radius: 50%; box-shadow: 0 14px 28px rgba(159, 18, 57, 0.3); transform: translateY(-2px) rotate(-4deg); }
.cc-team-card--linked:hover .cc-team-card__action-icon,
.cc-team-card--linked:focus-visible .cc-team-card__action-icon { border-color: #be123c; background: #be123c; color: white; transform: translateX(3px); }
.cc-team-card:focus-visible,
.cc-unit-navigation__card:focus-visible,
.cc-unit-navigation__all:focus-visible { outline: 3px solid rgba(190, 18, 60, 0.4); outline-offset: 4px; }
@keyframes cc-team-rise {
  from { opacity: 0; transform: translateY(18px) scale(0.985); }
  to { opacity: 1; transform: translateY(0) scale(1); }
}
.cc-unit-navigation { padding: 0 1.25rem 4.5rem; background: #fff; }
.cc-unit-navigation__inner { border-top: 1px solid #eee7ea; padding-top: 2.2rem; }
.cc-unit-navigation__heading { display: flex; align-items: end; justify-content: space-between; gap: 1rem; margin-bottom: 1.25rem; }
.cc-unit-navigation__heading h2 { margin: 0.3rem 0 0; color: #201b20; font-size: 1.35rem; font-weight: 700; letter-spacing: -0.03em; }
.cc-unit-navigation__all { display: inline-flex; align-items: center; gap: 0.55rem; color: #9f1239; font-size: 0.86rem; font-weight: 700; text-decoration: none; transition: gap 200ms ease, color 200ms ease; }
.cc-unit-navigation__all:hover { gap: 0.8rem; color: #881337; }
.cc-unit-navigation__grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1rem; }
.cc-unit-navigation__card {
  display: flex;
  min-height: 104px;
  align-items: center;
  gap: 1rem;
  border: 1px solid #eee7ea;
  border-radius: 20px;
  padding: 1.15rem 1.3rem;
  background: linear-gradient(135deg, #fff, #fdf9fb);
  color: inherit;
  text-decoration: none;
  transition: border-color 220ms ease, box-shadow 220ms ease, transform 220ms ease;
}
.cc-unit-navigation__card:hover { border-color: rgba(190, 18, 60, 0.28); box-shadow: 0 12px 28px rgba(68, 26, 43, 0.08); transform: translateY(-3px); }
.cc-unit-navigation__card--next { flex-direction: row-reverse; text-align: right; }
.cc-unit-navigation__card--disabled { background: #faf9fa; color: #a59ea3; opacity: 0.78; }
.cc-unit-navigation__icon { display: grid; width: 42px; height: 42px; flex: 0 0 auto; place-items: center; border-radius: 14px; background: #fbedf1; color: #9f1239; }
.cc-unit-navigation__card--disabled .cc-unit-navigation__icon { background: #f0eef0; color: #aaa3a8; }
.cc-unit-navigation__copy { display: flex; min-width: 0; flex-direction: column; gap: 0.22rem; }
.cc-unit-navigation__label { color: #8b7e85; font-size: 0.65rem; font-weight: 800; letter-spacing: 0.15em; text-transform: uppercase; }
.cc-unit-navigation__title { overflow: hidden; color: #252027; font-size: 1rem; font-weight: 700; text-overflow: ellipsis; white-space: nowrap; }
.cc-unit-navigation__card--disabled .cc-unit-navigation__title { color: #938b91; }
@media (max-width: 640px) {
  .cc-team-section { padding-top: 4rem; padding-bottom: 4rem; }
  .cc-team-grid { grid-template-columns: 1fr; }
  .cc-team-card { min-height: 235px; }
  .cc-unit-navigation { padding-right: 1rem; padding-left: 1rem; }
  .cc-unit-navigation__heading { align-items: flex-start; flex-direction: column; }
  .cc-unit-navigation__grid { grid-template-columns: 1fr; }
}
@media (prefers-reduced-motion: reduce) {
  .cc-team-card { animation: none; transform: none; transition: none; }
  .cc-team-card--linked:hover,
  .cc-team-card--linked:focus-visible,
  .cc-unit-navigation__card:hover { transform: none; }
  .cc-team-card__orb,
  .cc-team-card__monogram,
  .cc-team-card__action-icon,
  .cc-unit-navigation__card,
  .cc-unit-navigation__all { transition: none; }
}
</style>

