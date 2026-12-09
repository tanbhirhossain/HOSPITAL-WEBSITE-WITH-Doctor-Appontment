<script setup>
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'

const props = defineProps({
  centre: { type: Object, required: true },
})

const href = computed(() => props.centre.link_url || '#')
const isExternal = computed(() => /^(https?:|mailto:|tel:|#)/.test(href.value))
</script>

<template>
  <article class="centre-card">
    <img
      v-if="centre.image"
      :src="centre.image"
      :alt="centre.title"
      loading="lazy"
      decoding="async"
    />
    <div class="centre-card-content">
      <h3>{{ centre.title }}</h3>
      <p>{{ centre.description }}</p>
      <a v-if="isExternal" :href="href">{{ centre.link_label || 'Explore Center' }} →</a>
      <Link v-else :href="href">{{ centre.link_label || 'Explore Center' }} →</Link>
    </div>
  </article>
</template>
