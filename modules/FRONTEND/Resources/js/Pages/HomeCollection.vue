<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3'
import { computed } from 'vue'
import UiIcon from '../Components/UiIcon.vue'
import FrontendLayout from '../Layouts/FrontendLayout.vue'
import { usePageCopy } from '../Composables/usePageCopy'

/**
 * Home sample collection.
 *
 * Same shape as the hospital's live home-collection page: hero, a request
 * form on the left, "how it works" steps under it, then why-choose-us and
 * the practical notes. All copy comes from `home_collection.*` page
 * sections, so nothing here is frozen.
 */
const props = defineProps({
  copy: { type: Object, default: () => ({}) },
  contact: { type: Object, default: () => ({}) },
})

const { section } = usePageCopy(() => props.copy)

const hero = computed(() => section('hero', {
  badge: 'Sample at Home',
  title: 'Home Sample Collections',
  subtitle: 'Schedule your appointment and our trained phlebotomist will come to your home.',
}))

const how = computed(() => section('how', { badge: 'How it works', title: 'How It Works', items: [] }))
const why = computed(() => section('why', { badge: 'Why choose us', title: 'Why Choose Us?', items: [] }))
const notes = computed(() => section('notes', { badge: 'Before you book', title: 'What to Know', items: [] }))

const hotline = computed(() => props.contact?.hotline || '10699')

const form = useForm({
  name: '',
  phone: '',
  address: '',
  preferred_date: '',
  preferred_time: '',
  notes: 'Home sample collection request',
})

const today = new Date().toISOString().slice(0, 10)

function submit() {
  form.post('/appointments/book', {
    preserveScroll: true,
    onSuccess: () => form.reset('name', 'phone', 'address', 'preferred_date', 'preferred_time'),
  })
}
</script>

<template>
  <Head title="Home Sample Collection | AMZ Hospital" />

  <FrontendLayout>
    <div class="bg-white text-neutral-950 antialiased" style="font-family: Inter, ui-sans-serif, system-ui, sans-serif">
      <!-- Breadcrumb -->
      <nav class="mx-auto flex w-full max-w-[1280px] items-center gap-2 px-5 pt-8 text-xs leading-4 text-neutral-500 md:px-8" aria-label="Breadcrumb">
        <Link href="/" class="hover:text-neutral-950">Home</Link>
        <UiIcon name="chevron-right" class="size-3" />
        <span class="font-medium text-neutral-950">Home Sample Collections</span>
      </nav>

      <!-- Hero -->
      <section class="mx-auto w-full max-w-[1280px] px-5 pt-8 md:px-8">
        <p class="text-xs font-semibold uppercase leading-4 tracking-[4.80px] text-red-600">{{ hero.badge }}</p>
        <h1 class="mt-3 max-w-[720px] text-4xl font-semibold leading-10 text-neutral-950 md:text-5xl md:leading-[52px]">
          {{ hero.title }}
        </h1>
        <p v-if="hero.subtitle" class="mt-4 max-w-[672px] text-lg leading-8 text-neutral-500">{{ hero.subtitle }}</p>
      </section>

      <!-- Form + how it works -->
      <section class="mx-auto w-full max-w-[1280px] px-5 py-12 md:px-8">
        <div class="grid grid-cols-1 gap-10 lg:grid-cols-[minmax(0,1fr)_minmax(0,0.85fr)]">
          <!-- Request form -->
          <div class="rounded-3xl bg-neutral-50 p-6 outline outline-1 outline-offset-[-1px] outline-neutral-200 md:p-8">
            <h2 class="text-2xl font-semibold leading-8 text-neutral-950">Schedule Your Appointment</h2>

            <form class="mt-6 flex flex-col gap-5" @submit.prevent="submit">
              <div>
                <label for="hc-name" class="text-sm font-medium leading-5 text-neutral-950">Full Name</label>
                <input
                  id="hc-name"
                  v-model="form.name"
                  type="text"
                  required
                  placeholder="Please enter your full name."
                  class="mt-2 h-12 w-full rounded-xl bg-white px-4 text-sm outline outline-1 outline-offset-[-1px] outline-neutral-200 focus:outline-red-600"
                />
                <p v-if="form.errors.name" class="mt-1 text-xs text-red-600">{{ form.errors.name }}</p>
              </div>

              <div>
                <label for="hc-phone" class="text-sm font-medium leading-5 text-neutral-950">Phone Number</label>
                <input
                  id="hc-phone"
                  v-model="form.phone"
                  type="tel"
                  required
                  placeholder="Please enter a valid 11-digit mobile number."
                  class="mt-2 h-12 w-full rounded-xl bg-white px-4 text-sm outline outline-1 outline-offset-[-1px] outline-neutral-200 focus:outline-red-600"
                />
                <p v-if="form.errors.phone" class="mt-1 text-xs text-red-600">{{ form.errors.phone }}</p>
              </div>

              <div>
                <label for="hc-address" class="text-sm font-medium leading-5 text-neutral-950">Full Address</label>
                <textarea
                  id="hc-address"
                  v-model="form.address"
                  rows="3"
                  required
                  placeholder="Please enter your address."
                  class="mt-2 w-full resize-none rounded-xl bg-white p-4 text-sm outline outline-1 outline-offset-[-1px] outline-neutral-200 focus:outline-red-600"
                ></textarea>
                <p v-if="form.errors.address" class="mt-1 text-xs text-red-600">{{ form.errors.address }}</p>
              </div>

              <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div>
                  <label for="hc-date" class="text-sm font-medium leading-5 text-neutral-950">Preferred Date</label>
                  <input
                    id="hc-date"
                    v-model="form.preferred_date"
                    type="date"
                    :min="today"
                    required
                    class="mt-2 h-12 w-full rounded-xl bg-white px-4 text-sm outline outline-1 outline-offset-[-1px] outline-neutral-200 focus:outline-red-600"
                  />
                  <p v-if="form.errors.preferred_date" class="mt-1 text-xs text-red-600">{{ form.errors.preferred_date }}</p>
                </div>
                <div>
                  <label for="hc-time" class="text-sm font-medium leading-5 text-neutral-950">Preferred Time</label>
                  <input
                    id="hc-time"
                    v-model="form.preferred_time"
                    type="time"
                    required
                    class="mt-2 h-12 w-full rounded-xl bg-white px-4 text-sm outline outline-1 outline-offset-[-1px] outline-neutral-200 focus:outline-red-600"
                  />
                  <p v-if="form.errors.preferred_time" class="mt-1 text-xs text-red-600">{{ form.errors.preferred_time }}</p>
                </div>
              </div>

              <button
                type="submit"
                class="inline-flex h-14 items-center justify-center gap-3 rounded-full bg-red-600 px-8 text-base font-semibold text-white hover:bg-red-700 disabled:opacity-50"
                :disabled="form.processing"
              >
                {{ form.processing ? 'Sending…' : 'Confirm Booking' }}
                <UiIcon name="arrow-right" class="size-4" />
              </button>

              <p class="text-xs leading-5 text-neutral-500">
                Prefer to talk? Call <a :href="`tel:${hotline}`" class="font-medium text-red-600">{{ hotline }}</a> and we will take your details.
              </p>
            </form>
          </div>

          <!-- How it works -->
          <div>
            <p class="text-xs font-semibold uppercase leading-4 tracking-[4.80px] text-red-600">{{ how.badge }}</p>
            <h2 class="mt-3 text-3xl font-semibold leading-9 text-neutral-950">{{ how.title }}</h2>
            <div v-if="how.items.length" class="mt-8 flex flex-col gap-6">
              <div v-for="step in how.items" :key="step.title" class="flex items-start gap-4">
                <span class="grid size-11 shrink-0 place-items-center rounded-full bg-red-600/10 text-base font-semibold text-red-600">
                  {{ step.number }}
                </span>
                <div>
                  <p class="text-lg font-semibold leading-7 text-neutral-950">{{ step.title }}</p>
                  <p class="mt-1 text-base leading-6 text-neutral-500">{{ step.body }}</p>
                </div>
              </div>
            </div>

            <!-- Why choose us -->
            <div class="mt-12">
              <p class="text-xs font-semibold uppercase leading-4 tracking-[4.80px] text-red-600">{{ why.badge }}</p>
              <h2 class="mt-3 text-3xl font-semibold leading-9 text-neutral-950">{{ why.title }}</h2>
              <ul class="mt-6 grid grid-cols-1 gap-3 sm:grid-cols-2">
                <li
                  v-for="item in why.items"
                  :key="item.title"
                  class="flex items-center gap-3 rounded-2xl bg-neutral-50 px-4 py-3 outline outline-1 outline-offset-[-1px] outline-neutral-200"
                >
                  <UiIcon :name="item.icon || 'check-circle'" class="size-5 shrink-0 text-red-600" />
                  <span class="text-sm font-medium leading-5 text-neutral-950">{{ item.title }}</span>
                </li>
              </ul>
            </div>
          </div>
        </div>
      </section>

      <!-- Notes -->
      <section v-if="notes.items.length" class="bg-neutral-50 px-5 py-16 md:px-8">
        <div class="mx-auto w-full max-w-[1280px]">
          <p class="text-xs font-semibold uppercase leading-4 tracking-[4.80px] text-red-600">{{ notes.badge }}</p>
          <h2 class="mt-3 text-3xl font-semibold leading-9 text-neutral-950">{{ notes.title }}</h2>
          <div class="mt-8 grid grid-cols-1 gap-4 md:grid-cols-2">
            <article v-for="item in notes.items" :key="item.title" class="rounded-2xl bg-white p-6 outline outline-1 outline-offset-[-1px] outline-neutral-200">
              <h3 class="text-lg font-semibold leading-7 text-neutral-950">{{ item.title }}</h3>
              <p class="mt-2 text-sm leading-6 text-neutral-500">{{ item.body }}</p>
            </article>
          </div>
          <p class="mt-8 flex items-start gap-2 text-sm leading-6 text-neutral-500">
            <UiIcon name="info" class="mt-0.5 size-4 shrink-0" />
            This information is for general awareness only. It does not replace a doctor's advice.
          </p>
        </div>
      </section>
    </div>
  </FrontendLayout>
</template>
