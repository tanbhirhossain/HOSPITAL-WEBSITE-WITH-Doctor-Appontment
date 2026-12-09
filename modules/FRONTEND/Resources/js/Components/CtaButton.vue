<script setup>
import { Link } from '@inertiajs/vue3'
import { computed } from 'vue'

/**
 * One place that decides how a page-level call to action is rendered.
 *
 * Internal URLs go through Inertia's <Link> so navigation stays client
 * side; external links, anchors and `tel:` / `mailto:` targets fall back to
 * a plain anchor so the browser handles them.
 */
const props = defineProps({
  button: { type: Object, default: null },
  variant: {
    type: String,
    default: 'primary',
    validator: (value) => ['primary', 'secondary', 'quiet'].includes(value),
  },
})

const isExternal = computed(() => {
  if (!props.button?.url) return true

  return /^(https?:|mailto:|tel:|#)/.test(props.button.url)
})

const classes = computed(() => {
  switch (props.variant) {
    case 'secondary':
      return 'hero-button bg-[#494949] hover:bg-[#2f2f2f]'
    case 'quiet':
      return 'quiet-button'
    default:
      return 'hero-button bg-amz-red hover:bg-[#c8102e]'
  }
})
</script>

<template>
  <a
    v-if="button && isExternal"
    :class="classes"
    :href="button.url"
  >{{ button.text }}</a>

  <Link
    v-else-if="button"
    :class="classes"
    :href="button.url"
  >{{ button.text }}</Link>
</template>
