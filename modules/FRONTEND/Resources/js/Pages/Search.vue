<script setup>
import { Head, Link } from '@inertiajs/vue3'
import FrontendLayout from '../Layouts/FrontendLayout.vue'
import UiIcon from '../Components/UiIcon.vue'
import { usePage } from '@inertiajs/vue3'
import { computed } from 'vue'

const props = defineProps({
  q: { type: String, default: '' },
  results: { type: Array, default: () => [] },
})

const i18n = computed(() => usePage().props.i18n || {})
const typeLabel = (type) => i18n.value.search?.type?.[type] || type
</script>

<template>
  <Head :title="`${i18n.search?.results || 'Search'} | AMZ Hospital`" />
  <FrontendLayout>
    <div class="mx-auto w-full max-w-[896px] px-5 py-16">
      <p class="text-xs font-bold uppercase tracking-[4px] text-pink-900">{{ i18n.search?.kicker || 'AMZ Hospital' }}</p>
      <h1 class="mt-3 text-4xl font-semibold text-neutral-950">{{ i18n.search?.results || 'Search results' }}</h1>
      <p v-if="q" class="mt-2 text-neutral-500">“{{ q }}”</p>

      <ul v-if="results.length" class="mt-8 divide-y divide-neutral-200 rounded-2xl outline outline-1 outline-neutral-200">
        <li v-for="item in results" :key="item.url + item.title">
          <Link :href="item.url" class="flex items-start justify-between gap-4 px-5 py-4 hover:bg-gray-50">
            <span>
              <span class="text-xs font-semibold uppercase tracking-[2px] text-rose-700">{{ typeLabel(item.type) }}</span>
              <span class="mt-1 block text-base font-semibold text-neutral-950">{{ item.title }}</span>
              <span v-if="item.subtitle" class="mt-1 block text-sm text-neutral-500">{{ item.subtitle }}</span>
            </span>
            <UiIcon name="arrow-right" class="mt-1 size-4 shrink-0 text-rose-700" />
          </Link>
        </li>
      </ul>
      <p v-else class="mt-8 text-neutral-500">{{ i18n.search?.empty }}</p>
    </div>
  </FrontendLayout>
</template>
