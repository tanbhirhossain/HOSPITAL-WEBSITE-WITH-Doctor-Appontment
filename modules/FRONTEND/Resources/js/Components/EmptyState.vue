<script setup>
/**
 * Shown where a list has no records yet. The public pages are dynamic, so
 * a section with nothing behind it must explain itself rather than render
 * an empty grid.
 */
defineProps({
  title: { type: String, default: 'Nothing published yet' },
  description: { type: String, default: '' },
  compact: { type: Boolean, default: false },
})
</script>

<template>
  <div
    class="rounded-xl border border-dashed border-[#e3e3e3] bg-[#fafafa] text-center"
    :class="compact ? 'px-5 py-6' : 'px-6 py-12'"
  >
    <slot name="icon">
      <svg class="mx-auto h-8 w-8 text-[#c9c9c9]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
        <path d="M4 7h16M4 12h10M4 17h7" />
      </svg>
    </slot>
    <p class="mt-3 text-[15px] font-medium text-[#17191e]">{{ title }}</p>
    <p v-if="description" class="mt-1 text-[13px] text-[#777]">{{ description }}</p>
    <slot />
  </div>
</template>
