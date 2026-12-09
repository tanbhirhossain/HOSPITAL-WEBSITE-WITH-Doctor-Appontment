<script setup>
import UiIcon from './UiIcon.vue'

// Props must be captured into a binding: `<script setup>` only auto-exposes
// them to the template, so a helper down here has to read `props.*`.
const props = defineProps({
  package: { type: Object, required: true },
  period: { type: String, default: 'monthly' },
  currency: { type: String, default: 'BDT' },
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
    <strong v-if="formatPrice(package.prices?.[period])">{{ formatPrice(package.prices?.[period]) }}</strong>
    <a :href="package.link_url || '#'">See Package</a>
  </article>
</template>
