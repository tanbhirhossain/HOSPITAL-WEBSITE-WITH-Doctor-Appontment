<script setup>
import { Link, router } from '@inertiajs/vue3'
import { computed } from 'vue'

const props = defineProps({
  doctor: { type: Object, required: true },
})

const initials = computed(() =>
  (props.doctor.name || '')
    .split(' ')
    .filter(Boolean)
    .slice(0, 2)
    .map((part) => part[0].toUpperCase())
    .join(''),
)

/**
 * Step 3 of the booking journey for this doctor.
 *
 * Was /appointments/create, the authenticated admin form, so the button did
 * nothing a visitor could see.
 */
function book() {
  router.visit(`/appointments/book?doctor=${props.doctor.id}`)
}
</script>

<template>
  <article class="doctor-card">
    <img v-if="doctor.image" :src="doctor.image" :alt="doctor.name" />
    <div v-else class="grid h-14 w-14 place-items-center rounded-full bg-[#f1f1f1] text-[15px] font-semibold text-[#777]">
      {{ initials }}
    </div>

    <div class="min-w-0">
      <h3>
        <Link :href="doctor.url">{{ doctor.name }}</Link>
      </h3>
      <p class="text-[13px] text-[#777]">{{ doctor.degree }}</p>
      <p class="mt-1 text-[13px] text-[#17191e]">
        {{ doctor.designation }}<span v-if="doctor.department"> &middot; {{ doctor.department.name }}</span>
      </p>

      <div class="mt-2 flex items-center gap-2 text-[12px] text-[#777]">
        <span v-if="doctor.rating" class="font-semibold text-[#17191e]">{{ doctor.rating.toFixed(1) }}</span>
        <span v-if="doctor.reviews">({{ doctor.reviews }} reviews)</span>
        <span v-if="doctor.experience">{{ doctor.experience }} yrs experience</span>
      </div>

      <p v-if="doctor.bio" class="mt-2 line-clamp-2 text-[13px] text-[#555]">{{ doctor.bio }}</p>

      <div class="doctor-card__actions mt-3 flex flex-wrap items-center gap-2">
        <span v-if="doctor.available" class="rounded-full bg-[#e8f6f1] px-2.5 py-1 text-[11px] font-semibold text-[#0f766e]">Available today</span>
        <button type="button" class="rounded-md bg-amz-red px-3 py-1.5 text-[12px] font-medium text-white hover:bg-[#c8102e]" @click="book">
          Book
        </button>
        <Link :href="doctor.url" class="rounded-md border border-[#e3e3e3] px-3 py-1.5 text-[12px] font-medium text-[#17191e] hover:bg-[#f7f7f7]">
          View profile
        </Link>
      </div>
    </div>
  </article>
</template>
