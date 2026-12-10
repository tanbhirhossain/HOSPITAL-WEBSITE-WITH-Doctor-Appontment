<script setup>
import { computed } from 'vue'
import UiIcon from './UiIcon.vue'

// Props must be captured into a binding: `<script setup>` only auto-exposes
// them to the template, so a helper down here has to read `props.*`.
const props = defineProps({
  package: { type: Object, required: true },
  currency: { type: String, default: 'BDT' },
})

// One price per package now: the doc removed the weekly / monthly / yearly
// switch, and prices are pending confirmation, so an empty price falls back
// to a plain note instead of a made-up figure.
const price = computed(() => {
  if (props.package.activePrice !== undefined && props.package.activePrice !== null) {
    return props.package.activePrice
  }

  return props.package.prices?.monthly || props.package.prices?.yearly || props.package.prices?.weekly || null
})

function formatPrice(value) {
  if (value === null || value === undefined || value === '') return null

  return `${props.currency} ${Number(value).toLocaleString('en-US')}`
}
</script>

<template>
  <article class="package-card snap-start" :class="{ 'is-featured': package.is_featured }">
    <div class="package-icon" aria-hidden="true">
      <UiIcon :name="package.icon || 'stethoscope'" />
    </div>
    <h3>{{ package.title }}</h3>
    <p>{{ package.summary }}</p>
    <strong v-if="formatPrice(price)">{{ formatPrice(price) }}</strong>
    <!-- Doc standard note: never publish a placeholder price silently. -->
    <small v-else class="package-price-note">
      Prices are in Taka (BDT) and may change. Please confirm at the counter or call 10699 before your visit.
    </small>
    <a :href="package.link_url || '#'">See Package</a>
  </article>
</template>
