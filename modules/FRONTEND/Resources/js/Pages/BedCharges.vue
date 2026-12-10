<script setup>
import { Head, Link } from '@inertiajs/vue3'
import { computed } from 'vue'
import UiIcon from '../Components/UiIcon.vue'
import FrontendLayout from '../Layouts/FrontendLayout.vue'
import { usePageCopy } from '../Composables/usePageCopy'

/**
 * Bed and Cabin Charges (content doc §8.11).
 *
 * The price table comes from `bedcharges.hero.payload.table`, so the
 * admission desk can be repriced from the admin without a redeploy.
 */
const props = defineProps({
  copy: { type: Object, default: () => ({}) },
  contact: { type: Object, default: () => ({}) },
})

const { section } = usePageCopy(() => props.copy)

const hero = computed(() => section('hero', {
  badge: 'Admission charges',
  title: 'Bed and Cabin Charges',
  subtitle: 'Daily bed charge covers the bed, nursing care and basic room services.',
  payload: { note: 'Charges may change. Please confirm at the admission desk or call 10699.', table: [] },
}))

const rows = computed(() => hero.value?.payload?.table || [])
const groups = computed(() => {
  const out = []
  for (const row of rows.value) {
    const name = row.group || 'Other'
    let bucket = out.find((g) => g.name === name)
    if (!bucket) { bucket = { name, rows: [] }; out.push(bucket) }
    bucket.rows.push(row)
  }
  return out
})
const note = computed(() => hero.value?.payload?.note)
</script>

<template>
  <Head title="Bed and Cabin Charges | AMZ Hospital" />

  <FrontendLayout>
    <div class="bg-white text-neutral-950 antialiased" style="font-family: Inter, ui-sans-serif, system-ui, sans-serif">
      <nav class="mx-auto flex w-full max-w-[1216px] items-center gap-2 px-4 pt-8 text-xs leading-4 text-neutral-500 sm:px-8" aria-label="Breadcrumb">
        <Link href="/" class="hover:text-neutral-950">Home</Link>
        <UiIcon name="chevron-right" class="size-3" />
        <span class="font-medium text-neutral-950">Bed and Cabin Charges</span>
      </nav>

      <section class="mx-auto w-full max-w-[1216px] px-4 pt-8 sm:px-8">
        <div class="flex items-center gap-3">
          <span class="h-px w-8 bg-neutral-900"></span>
          <p class="text-xs font-semibold uppercase leading-4 tracking-[4.48px] text-neutral-900">{{ hero.badge }}</p>
        </div>
        <h1 class="mt-4 max-w-[760px] text-4xl font-semibold leading-10 text-neutral-950 sm:text-5xl sm:leading-[52px]">
          {{ hero.title }}
        </h1>
        <p v-if="hero.subtitle" class="mt-4 max-w-[760px] text-lg leading-8 text-neutral-500">{{ hero.subtitle }}</p>
      </section>

      <section class="mx-auto w-full max-w-[1216px] px-4 py-12 sm:px-8">
        <div v-for="group in groups" :key="group.name" class="mb-8">
          <h2 class="text-xl font-semibold leading-7 text-neutral-950">{{ group.name }}</h2>
          <div class="mt-3 overflow-hidden rounded-2xl outline outline-1 outline-offset-[-1px] outline-neutral-200">
            <table class="w-full border-collapse text-left">
              <thead class="bg-neutral-50">
                <tr>
                  <th scope="col" class="px-5 py-3 text-xs font-semibold uppercase tracking-[1.6px] text-neutral-500">Bed type</th>
                  <th scope="col" class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-[1.6px] text-neutral-500">Charge per day (BDT)</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="row in group.rows" :key="row.type" class="border-t border-neutral-200">
                  <td class="px-5 py-4 text-base leading-6 text-neutral-950">{{ row.type }}</td>
                  <td class="px-5 py-4 text-right text-base font-semibold tabular-nums leading-6 text-neutral-950">{{ row.price }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <div class="flex items-start gap-3 rounded-2xl bg-amber-50 p-5 text-sm leading-6 text-amber-900 outline outline-1 outline-offset-[-1px] outline-amber-200">
          <UiIcon name="info" class="mt-0.5 size-5 shrink-0 text-amber-600" />
          <p>{{ note }}</p>
        </div>

        <div class="mt-8 flex flex-wrap gap-3">
          <a :href="`tel:${contact?.hotline || '10699'}`" class="inline-flex h-12 items-center gap-2 rounded-xl bg-red-600 px-6 text-sm font-semibold text-white transition hover:bg-red-700">
            <UiIcon name="phone" class="size-4" />
            Call {{ contact?.hotline || '10699' }}
          </a>
          <Link href="/appointments/book" class="inline-flex h-12 items-center gap-2 rounded-xl bg-neutral-100 px-6 text-sm font-semibold text-neutral-950 transition hover:bg-neutral-200">
            Book Appointment
            <UiIcon name="arrow-up-right" class="size-4" />
          </Link>
        </div>
      </section>
    </div>
  </FrontendLayout>
</template>
