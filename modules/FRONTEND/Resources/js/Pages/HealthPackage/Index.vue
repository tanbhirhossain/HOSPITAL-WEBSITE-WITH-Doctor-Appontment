<script setup>
import { Head, Link } from '@inertiajs/vue3'
import PackageCard from '../../Components/PackageCard.vue'
import UiIcon from '../../Components/UiIcon.vue'
import FrontendLayout from '../../Layouts/FrontendLayout.vue'
defineProps({
  packages: { type: Array, default: () => [] },
})

</script>

<template>
  <Head title="Health Packages | AMZ Hospital" />

  <FrontendLayout>
    <div class="bg-white text-neutral-950 antialiased">
      <div class="mx-auto w-full max-w-[1216px] px-5 py-10 sm:px-8">
        <nav class="flex items-center gap-2 text-xs leading-4 text-neutral-500" aria-label="Breadcrumb">
          <Link href="/" class="hover:text-neutral-950">Home</Link>
          <UiIcon name="chevron-right" class="size-3" />
          <span class="font-medium text-neutral-950">Health packages</span>
        </nav>

        <header class="mt-8 max-w-[640px]">
          <p class="text-xs font-semibold uppercase tracking-[4px] text-amz-red">AMZ HEALTH PACKAGES</p>
          <h1 class="mt-3 text-4xl font-semibold leading-tight text-neutral-950 sm:text-5xl">Choose the Check-up That Fits You.</h1>
          <p class="mt-4 text-lg leading-7 text-neutral-500">
            Find problems early, before they become serious. Simple check-ups, clear reports and a doctor's review, mostly in one visit.
          </p>
        </header>

        <p class="mt-6 max-w-[760px] text-sm leading-6 text-neutral-600">
          How it works: choose a package · book or call 10699 · come fasting (8–12 hours) in the morning · tests in one visit · a doctor reviews your reports.
        </p>
        <div v-if="packages.length" class="mt-8 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
          <PackageCard v-for="item in packages" :key="item.id" :package="item"  />
        </div>
        <p v-else class="mt-10 text-sm text-neutral-500">Packages will appear here once they are published.</p>

        <p class="mt-8 text-sm leading-6 text-neutral-500">
          Prices are in Taka (BDT) and may change. Please confirm at the counter or call 10699 before your visit.
        </p>
      </div>
    </div>
  </FrontendLayout>
</template>
