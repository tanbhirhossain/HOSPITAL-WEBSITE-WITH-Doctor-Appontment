<script setup>
import { computed } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import UiIcon from '../../Components/UiIcon.vue'
import FrontendLayout from '../../Layouts/FrontendLayout.vue'

const props = defineProps({
  package: { type: Object, required: true },
})

// Doc 7.2: one price per package. Weekly / Monthly / Yearly is gone.
const price = computed(() => {
  const prices = props.package.prices || {}
  return prices.monthly || prices.yearly || prices.weekly || null
})

function formatPrice(value) {
  return `BDT ${Number(value).toLocaleString('en-US')}`
}
</script>

<template>
  <Head :title="`${package.title} | AMZ Hospital`" />

  <FrontendLayout>
    <div class="bg-white text-neutral-950 antialiased">
      <div class="mx-auto w-full max-w-[800px] px-5 py-10 sm:px-8">
        <nav class="flex items-center gap-2 text-xs leading-4 text-neutral-500" aria-label="Breadcrumb">
          <Link href="/" class="hover:text-neutral-950">Home</Link>
          <UiIcon name="chevron-right" class="size-3" />
          <Link href="/health-packages" class="hover:text-neutral-950">Health packages</Link>
          <UiIcon name="chevron-right" class="size-3" />
          <span class="font-medium text-neutral-950">{{ package.title }}</span>
        </nav>

        <div class="mt-10 flex items-start gap-5">
          <span class="flex size-16 shrink-0 items-center justify-center rounded-2xl bg-neutral-100 text-amz-red">
            <UiIcon :name="package.icon || 'stethoscope'" class="size-8" />
          </span>
          <div>
            <p class="text-xs font-semibold uppercase tracking-[3px] text-amz-red">Health package</p>
            <h1 class="mt-2 text-4xl font-semibold leading-tight text-neutral-950">{{ package.title }}</h1>
            <p v-if="package.summary" class="mt-4 text-lg leading-7 text-neutral-500">{{ package.summary }}</p>
          </div>
        </div>

        <dl class="mt-10 divide-y divide-neutral-100 overflow-hidden rounded-2xl border border-neutral-200">
          <div class="flex items-center justify-between gap-4 px-5 py-4">
            <dt class="text-sm font-medium text-neutral-600">Price</dt>
            <dd class="text-lg font-semibold tabular-nums text-neutral-950">
              {{ price ? formatPrice(price) : 'On request' }}
            </dd>
          </div>
          <div class="flex items-center justify-between gap-4 px-5 py-4">
            <dt class="text-sm font-medium text-neutral-600">Preparation</dt>
            <dd class="text-right text-sm text-neutral-600">Come fasting for 8–12 hours. Water is allowed. Bring old reports.</dd>
          </div>
        </dl>
        <p class="mt-3 text-sm leading-6 text-neutral-500">
          Prices are in Taka (BDT) and may change. Please confirm at the counter or call 10699 before your visit.
        </p>

        <div class="mt-10 flex flex-wrap gap-3">
          <Link
            href="/appointments/book"
            class="inline-flex h-12 items-center rounded-full bg-amz-red px-6 text-sm font-semibold text-white hover:bg-[#c8102e]"
          >
            Book this package
          </Link>
          <Link
            href="/health-packages"
            class="inline-flex h-12 items-center rounded-full bg-white px-6 text-sm font-semibold text-neutral-950 outline outline-1 outline-neutral-200 hover:bg-neutral-50"
          >
            All packages
          </Link>
        </div>
      </div>
    </div>
  </FrontendLayout>
</template>
