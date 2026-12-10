<script setup>
import { Head, Link } from '@inertiajs/vue3'
import PackageCard from '../../Components/PackageCard.vue'
import UiIcon from '../../Components/UiIcon.vue'
import FrontendLayout from '../../Layouts/FrontendLayout.vue'
import { ref } from 'vue'

defineProps({
  packages: { type: Array, default: () => [] },
})

const period = ref('monthly')
const periods = ['weekly', 'monthly', 'yearly']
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
          <h1 class="mt-3 text-4xl font-semibold leading-tight text-neutral-950 sm:text-5xl">Choose the checkup that fits your year.</h1>
          <p class="mt-4 text-lg leading-7 text-neutral-500">
            Screening packages assembled by AMZ clinicians. Switch the billing period, then open a package for the full price list.
          </p>
        </header>

        <div v-if="packages.length" class="mt-8 inline-flex overflow-hidden" role="tablist" aria-label="Health package schedule">
          <button
            v-for="item in periods"
            :key="item"
            class="package-tab capitalize"
            type="button"
            :data-active="period === item"
            role="tab"
            :aria-selected="period === item"
            @click="period = item"
          >
            {{ item }}
          </button>
        </div>

        <div v-if="packages.length" class="mt-8 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
          <PackageCard v-for="item in packages" :key="item.id" :package="item" :period="period" />
        </div>
        <p v-else class="mt-10 text-sm text-neutral-500">Packages will appear here once they are published.</p>
      </div>
    </div>
  </FrontendLayout>
</template>
