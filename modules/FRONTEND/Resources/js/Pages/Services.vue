<script setup>
import { Head, Link } from '@inertiajs/vue3'
import { computed } from 'vue'
import UiIcon from '../Components/UiIcon.vue'
import FrontendLayout from '../Layouts/FrontendLayout.vue'
import { usePageCopy } from '../Composables/usePageCopy'

/**
 * Services hub (content doc §8.1).
 *
 * One card per service, each linking to its own page. Cards come from
 * `services.grid.payload.items`.
 */
const props = defineProps({ copy: { type: Object, default: () => ({}) } })
const { section } = usePageCopy(() => props.copy)

const hero = computed(() => section('hero', { badge: 'Our Services', title: 'Our Services', subtitle: '' }))
const grid = computed(() => section('grid', { badge: '', title: 'All services', payload: { items: [] } }))
const cta = computed(() => section('cta', { title: '', subtitle: '', primary_button: null, secondary_button: null }))
const items = computed(() => grid.value?.payload?.items || [])
</script>

<template>
  <Head title="Our Services | AMZ Hospital" />

  <FrontendLayout>
    <div class="bg-white text-neutral-950 antialiased" style="font-family: Inter, ui-sans-serif, system-ui, sans-serif">
      <nav class="mx-auto flex w-full max-w-[1216px] items-center gap-2 px-4 pt-8 text-xs leading-4 text-neutral-500 sm:px-8" aria-label="Breadcrumb">
        <Link href="/" class="hover:text-neutral-950">Home</Link>
        <UiIcon name="chevron-right" class="size-3" />
        <span class="font-medium text-neutral-950">Our Services</span>
      </nav>

      <section class="mx-auto w-full max-w-[1216px] px-4 pt-8 sm:px-8">
        <div class="flex items-center gap-3">
          <span class="h-px w-8 bg-neutral-900"></span>
          <p class="text-xs font-semibold uppercase leading-4 tracking-[4.48px] text-neutral-900">{{ hero.badge }}</p>
        </div>
        <h1 class="mt-4 max-w-[820px] text-4xl font-semibold leading-10 text-neutral-950 sm:text-5xl sm:leading-[52px]">
          Everything you need for diagnosis, treatment and recovery, in one building.
        </h1>
        <p v-if="hero.subtitle" class="mt-4 max-w-[672px] text-lg leading-8 text-neutral-500">{{ hero.subtitle }}</p>
      </section>

      <section class="mx-auto w-full max-w-[1216px] px-4 py-12 sm:px-8" aria-labelledby="services-title">
        <h2 id="services-title" class="text-2xl font-semibold leading-8 text-neutral-950 sm:text-3xl">{{ grid.title }}</h2>
        <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
          <Link
            v-for="item in items"
            :key="item.title"
            :href="item.url"
            class="group flex flex-col gap-3 rounded-2xl bg-white p-6 outline outline-1 outline-offset-[-1px] outline-neutral-200 transition hover:shadow-[0px_12px_30px_0px_rgba(2,6,5,0.08)]"
          >
            <span class="grid size-11 place-items-center rounded-xl bg-neutral-100 text-red-600 transition group-hover:bg-red-600 group-hover:text-white">
              <UiIcon :name="item.icon || 'sparkles'" class="size-5" />
            </span>
            <h3 class="text-lg font-semibold leading-6 text-neutral-950">{{ item.title }}</h3>
            <p class="flex-1 text-sm leading-6 text-neutral-500">{{ item.line }}</p>
            <span class="inline-flex items-center gap-1.5 text-sm font-semibold text-red-600">
              Explore
              <UiIcon name="arrow-right" class="size-4 transition group-hover:translate-x-0.5" />
            </span>
          </Link>
        </div>
      </section>

      <section v-if="cta.title" class="mx-auto w-full max-w-[1216px] px-4 pb-20 sm:px-8">
        <div class="flex flex-col items-start gap-5 rounded-3xl bg-neutral-950 p-8 sm:p-12 lg:flex-row lg:items-center lg:justify-between">
          <div>
            <h2 class="text-2xl font-semibold leading-8 text-white sm:text-3xl">{{ cta.title }}</h2>
            <p v-if="cta.subtitle" class="mt-2 text-base leading-6 text-neutral-300">{{ cta.subtitle }}</p>
          </div>
          <div class="flex flex-wrap gap-3">
            <a v-if="cta.primary_button" :href="cta.primary_button.url" class="inline-flex h-12 items-center gap-2 rounded-xl bg-red-600 px-6 text-sm font-semibold text-white hover:bg-red-700">
              {{ cta.primary_button.text }}
              <UiIcon name="arrow-up-right" class="size-4" />
            </a>
            <Link v-if="cta.secondary_button" :href="cta.secondary_button.url" class="inline-flex h-12 items-center gap-2 rounded-xl bg-white/10 px-6 text-sm font-semibold text-white hover:bg-white/20">
              {{ cta.secondary_button.text }}
            </Link>
          </div>
        </div>
      </section>
    </div>
  </FrontendLayout>
</template>
