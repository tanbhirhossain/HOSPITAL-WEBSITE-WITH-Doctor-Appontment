<script setup>
import { computed } from 'vue'

const props = defineProps({
  testimonial: { type: Object, required: true },
  index: { type: Number, default: 0 },
})

const rating = computed(() => {
  const n = Number(props.testimonial.rating)

  if (Number.isFinite(n) && n > 0) {
    return Math.min(5, Math.round(n))
  }

  return Array.isArray(props.testimonial.stars) ? props.testimonial.stars.length : 0
})
</script>

<template>
  <article
    class="testimonial-card lg:min-h-[174px]"
    :class="[
      index % 2 === 0 ? 'border-b border-[#d8d8d8] pb-9 md:border-b-0 md:border-r md:pr-10' : 'pt-9 md:pl-10 md:pt-0',
    ]"
  >
    <p v-if="rating" class="stars" :aria-label="`${rating} out of 5`">
      <span v-for="n in rating" :key="n" class="star" aria-hidden="true">*</span>
    </p>
    <blockquote>&ldquo;{{ testimonial.quote }}&rdquo;</blockquote>
    <div class="mt-6 flex items-center gap-3">
      <img v-if="testimonial.photo" :src="testimonial.photo" :alt="testimonial.patient_name" loading="lazy" decoding="async" />
      <div>
        <strong>{{ testimonial.patient_name }}</strong>
        <span>{{ testimonial.role }}</span>
      </div>
    </div>
  </article>
</template>
