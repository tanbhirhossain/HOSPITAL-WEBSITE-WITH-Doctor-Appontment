<script setup>
import { Head, Link } from '@inertiajs/vue3'
import { computed } from 'vue'
import UiIcon from '../Components/UiIcon.vue'
import FrontendLayout from '../Layouts/FrontendLayout.vue'
import { usePageCopy } from '../Composables/usePageCopy'

/**
 * One renderer for the §8.2–§8.10 service pages.
 *
 * Every page is a hero plus an ordered list of `blocks` from
 * `service.{key}.hero.payload.blocks`. Block kinds: list, steps, prose,
 * note, faq — plus an optional `form` payload for §8.4 Online Report.
 */
const props = defineProps({
  copy: { type: Object, default: () => ({}) },
  page: { type: Object, default: () => ({}) },
  contact: { type: Object, default: () => ({}) },
})

const { section } = usePageCopy(() => props.copy)
const hero = computed(() => section('hero', {
  badge: props.page?.label || '',
  title: props.page?.label || '',
  subtitle: '',
  payload: { blocks: [], form: null },
}))

const blocks = computed(() => hero.value?.payload?.blocks || [])
const form = computed(() => hero.value?.payload?.form || null)
const help = computed(() => hero.value?.payload?.help)
const note = computed(() => hero.value?.payload?.note)
const pageLabel = computed(() => props.page?.label || '')

const report = { patient: '', mobile: '' }
function fetchReport() {
  // There is no public report API on this site; the ERP holds the reports.
  window.open('http://erp.amzhospitalbd.com/online-report/find', '_blank', 'noopener')
}
</script>

<template>
  <Head :title="`${pageLabel} | AMZ Hospital`" />

  <FrontendLayout>
    <div class="bg-white text-neutral-950 antialiased" style="font-family: Inter, ui-sans-serif, system-ui, sans-serif">
      <nav class="mx-auto flex w-full max-w-[1216px] items-center gap-2 px-4 pt-8 text-xs leading-4 text-neutral-500 sm:px-8" aria-label="Breadcrumb">
        <Link href="/" class="hover:text-neutral-950">Home</Link>
        <UiIcon name="chevron-right" class="size-3" />
        <Link href="/services" class="hover:text-neutral-950">Our Services</Link>
        <UiIcon name="chevron-right" class="size-3" />
        <span class="font-medium text-neutral-950">{{ pageLabel }}</span>
      </nav>

      <section class="mx-auto w-full max-w-[1216px] px-4 pt-8 sm:px-8">
        <div class="flex items-center gap-3">
          <span class="h-px w-8 bg-neutral-900"></span>
          <p class="text-xs font-semibold uppercase leading-4 tracking-[4.48px] text-neutral-900">{{ hero.badge }}</p>
        </div>
        <h1 class="mt-4 max-w-[820px] text-4xl font-semibold leading-10 text-neutral-950 sm:text-5xl sm:leading-[52px]">
          {{ hero.title }}
        </h1>
        <p v-if="hero.subtitle" class="mt-4 max-w-[760px] text-lg leading-8 text-neutral-500">{{ hero.subtitle }}</p>

        <div class="mt-8 flex flex-wrap gap-3">
          <a v-if="hero.primary_button" :href="hero.primary_button.url" class="inline-flex h-12 items-center gap-2 rounded-xl bg-red-600 px-6 text-sm font-semibold text-white transition hover:bg-red-700">
            {{ hero.primary_button.text }}
            <UiIcon name="arrow-up-right" class="size-4" />
          </a>
          <a v-if="hero.secondary_button" :href="hero.secondary_button.url" class="inline-flex h-12 items-center gap-2 rounded-xl bg-neutral-100 px-6 text-sm font-semibold text-neutral-950 transition hover:bg-neutral-200">
            {{ hero.secondary_button.text }}
          </a>
        </div>
      </section>

      <!-- Report lookup (§8.4) -->
      <section v-if="form" class="mx-auto w-full max-w-[1216px] px-4 py-12 sm:px-8">
        <div class="max-w-[640px] rounded-3xl bg-neutral-50 p-6 outline outline-1 outline-offset-[-1px] outline-neutral-200 sm:p-8">
          <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
              <label for="r-id" class="text-sm font-medium leading-5 text-neutral-950">{{ form.fields[0] }}</label>
              <input id="r-id" v-model="report.patient" type="text" class="mt-2 h-12 w-full rounded-xl bg-white px-4 text-sm outline outline-1 outline-offset-[-1px] outline-neutral-200 focus:outline-red-600" />
            </div>
            <div>
              <label for="r-mobile" class="text-sm font-medium leading-5 text-neutral-950">{{ form.fields[1] }}</label>
              <input id="r-mobile" v-model="report.mobile" type="tel" class="mt-2 h-12 w-full rounded-xl bg-white px-4 text-sm outline outline-1 outline-offset-[-1px] outline-neutral-200 focus:outline-red-600" />
            </div>
          </div>
          <button type="button" class="mt-5 inline-flex h-12 items-center gap-2 rounded-xl bg-red-600 px-6 text-sm font-semibold text-white hover:bg-red-700" @click="fetchReport">
            {{ form.button }}
            <UiIcon name="arrow-up-right" class="size-4" />
          </button>
          <p v-if="help" class="mt-4 flex items-start gap-2 text-sm leading-6 text-neutral-500">
            <UiIcon name="life-buoy" class="mt-0.5 size-4 shrink-0 text-red-600" />
            <span>{{ help }}</span>
          </p>
          <p v-if="note" class="mt-2 flex items-start gap-2 text-sm leading-6 text-neutral-500">
            <UiIcon name="info" class="mt-0.5 size-4 shrink-0 text-neutral-400" />
            <span>{{ note }}</span>
          </p>
        </div>
      </section>

      <section class="mx-auto w-full max-w-[1216px] px-4 pb-16 sm:px-8">
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
          <div
            v-for="(block, i) in blocks"
            :key="i"
            :class="['rounded-3xl p-6 sm:p-8',
                     block.kind === 'note' ? 'bg-amber-50 text-amber-900 outline outline-1 outline-offset-[-1px] outline-amber-200' : 'bg-white outline outline-1 outline-offset-[-1px] outline-neutral-200',
                     block.kind === 'list' && block.items.length > 6 ? 'lg:col-span-2' : '']"
          >
            <h2 v-if="block.heading" class="text-xl font-semibold leading-7" :class="block.kind === 'note' ? '' : 'text-neutral-950'">{{ block.heading }}</h2>

            <!-- list -->
            <ul v-if="block.kind === 'list'" class="mt-4 grid grid-cols-1 gap-x-8 gap-y-2.5 sm:grid-cols-2" :class="block.items.length > 6 ? 'lg:grid-cols-3' : ''">
              <li v-for="item in block.items" :key="item" class="flex items-start gap-2.5 text-base leading-6 text-neutral-700">
                <UiIcon name="check" class="mt-1 size-4 shrink-0 text-red-600" />
                <span>{{ item }}</span>
              </li>
            </ul>

            <!-- numbered steps -->
            <ol v-else-if="block.kind === 'steps'" class="mt-4 space-y-3">
              <li v-for="(item, n) in block.items" :key="item" class="flex items-start gap-3 text-base leading-6 text-neutral-700">
                <span class="grid size-6 shrink-0 place-items-center rounded-full bg-red-600 text-xs font-semibold text-white">{{ n + 1 }}</span>
                <span>{{ item }}</span>
              </li>
            </ol>

            <!-- prose / note -->
            <p v-else-if="block.kind === 'prose' || block.kind === 'note'" class="mt-3 flex items-start gap-2.5 text-base leading-7" :class="block.kind === 'note' ? '' : 'text-neutral-600'">
              <UiIcon v-if="block.kind === 'note'" name="info" class="mt-1.5 size-5 shrink-0 text-amber-600" />
              <span>{{ block.text }}</span>
            </p>

            <!-- faq -->
            <div v-else-if="block.kind === 'faq'" class="mt-4 space-y-4">
              <div v-for="qa in block.items" :key="qa.q">
                <p class="text-base font-semibold leading-6 text-neutral-950">{{ qa.q }}</p>
                <p class="mt-1 text-base leading-6 text-neutral-600">{{ qa.a }}</p>
              </div>
            </div>
          </div>
        </div>

        <div class="mt-8 flex items-start gap-3 rounded-2xl bg-neutral-950 p-6 text-sm leading-6 text-neutral-300">
          <UiIcon name="headphones" class="mt-0.5 size-5 shrink-0 text-red-500" />
          <p>
            Questions? Call <a :href="`tel:${contact?.hotline || '10699'}`" class="font-semibold text-white underline-offset-2 hover:underline">{{ contact?.hotline || '10699' }}</a>
            or email <a :href="`mailto:${contact?.email || 'info@amzhospitalbd.com'}`" class="font-semibold text-white underline-offset-2 hover:underline">{{ contact?.email || 'info@amzhospitalbd.com' }}</a>.
          </p>
        </div>
      </section>
    </div>
  </FrontendLayout>
</template>
