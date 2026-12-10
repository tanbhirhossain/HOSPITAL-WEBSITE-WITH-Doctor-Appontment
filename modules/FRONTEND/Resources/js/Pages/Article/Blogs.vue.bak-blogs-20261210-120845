<script setup>
import { Head, Link } from '@inertiajs/vue3'
import UiIcon from '../../Components/UiIcon.vue'
import FrontendLayout from '../../Layouts/FrontendLayout.vue'

/**
 * Health-library hub. Layout is the pasted Figma listing; guides, videos
 * and news cards come from articles (meta.format + kind).
 */
defineProps({
  guides: { type: Array, default: () => [] },
  videos: { type: Array, default: () => [] },
  news: { type: Array, default: () => [] },
})
</script>

<template>
  <Head title="Health Blogs | AMZ Hospital" />

  <FrontendLayout>
    <div class="bg-white text-neutral-950 antialiased">
      <div>
        <div class="mx-auto flex w-full max-w-[1376px] flex-col gap-12 px-5 py-10 md:px-8">
          <!-- ======================== Health resources ======================== -->
          <section>
            <div class="flex flex-col gap-3">
              <span class="inline-flex self-start rounded-full bg-white px-4 py-2 text-xs font-semibold uppercase leading-4 tracking-[4.48px] text-neutral-900 outline outline-1 outline-neutral-200">
                Health Resources
              </span>
              <h1 class="max-w-[672px] text-4xl font-semibold leading-10 text-neutral-950 md:text-5xl">
                Essential Health Blogs
              </h1>
              <p class="max-w-[576px] text-base leading-7 text-neutral-500">
                Explore practical, easy-to-understand guides designed to help patients and families make informed health decisions.
              </p>
            </div>

            <div v-if="guides.length" class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
              <article
                v-for="guide in guides"
                :key="guide.id"
                class="flex flex-col gap-4 rounded-3xl bg-neutral-100/40 p-5 shadow-[0px_1px_3px_0px_rgba(0,0,0,0.08)]"
              >
                <span class="flex size-12 items-center justify-center rounded-2xl bg-white shadow-[0px_1px_3px_0px_rgba(0,0,0,0.08)]">
                  <UiIcon :name="guide.icon || 'book'" class="size-5 text-red-600" />
                </span>
                <div class="flex flex-col gap-2">
                  <h2 class="text-lg font-semibold leading-7 text-neutral-950">{{ guide.title }}</h2>
                  <p class="text-sm leading-6 text-neutral-500">{{ guide.excerpt }}</p>
                </div>
                <Link :href="guide.url" class="mt-auto text-sm font-semibold leading-5 text-neutral-900 hover:text-red-700">
                  Explore Guide →
                </Link>
              </article>
            </div>
            <p v-else class="mt-6 text-sm text-neutral-500">Guides will appear here once they are published.</p>
          </section>

          <!-- ============================ Video blogs ========================= -->
          <section>
            <div class="flex flex-col gap-3">
              <span class="inline-flex self-start rounded-full bg-white px-4 py-2 text-xs font-semibold uppercase leading-4 tracking-[4.48px] text-neutral-900 outline outline-1 outline-neutral-200">
                Video Blogs
              </span>
              <h2 class="max-w-[672px] text-3xl font-semibold leading-10 text-neutral-950 md:text-4xl">
                Watch &amp; Learn
              </h2>
              <p class="max-w-[576px] text-base leading-7 text-neutral-500">
                Short, clear videos that help patients understand conditions, treatments, and hospital services.
              </p>
            </div>

            <div v-if="videos.length" class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
              <Link
                v-for="video in videos"
                :key="video.id"
                :href="video.url"
                class="flex flex-col overflow-hidden rounded-3xl bg-neutral-100/40 py-6 shadow-[0px_1px_3px_0px_rgba(0,0,0,0.08)]"
              >
                <div class="relative flex h-52 items-center justify-center overflow-hidden">
                  <img
                    v-if="video.image"
                    :src="video.image"
                    :alt="video.title"
                    class="absolute inset-0 h-full w-full object-cover"
                  />
                  <div class="absolute inset-0 bg-gradient-to-r from-white/20 via-white/0 to-white/0"></div>
                  <span class="relative flex size-14 items-center justify-center rounded-full bg-white/80 shadow-lg backdrop-blur-sm">
                    <UiIcon name="play" class="size-5 text-neutral-950" />
                  </span>
                </div>
                <div class="flex flex-col gap-2 px-5 pb-5 pt-4">
                  <p class="text-xs font-semibold uppercase leading-4 tracking-[2.88px] text-neutral-900">
                    {{ video.kicker || video.category }}
                  </p>
                  <h3 class="text-lg font-semibold leading-6 text-neutral-950">{{ video.title }}</h3>
                  <p v-if="video.duration" class="text-sm leading-5 text-neutral-500">{{ video.duration }}</p>
                </div>
              </Link>
            </div>
            <p v-else class="mt-6 text-sm text-neutral-500">Videos will appear here once they are published.</p>
          </section>

          <!-- ============================ Trust band ========================== -->
          <section class="rounded-3xl bg-neutral-100/40 px-6 py-8 outline outline-1 outline-neutral-200/70 md:px-16">
            <div class="mx-auto flex w-full max-w-[1024px] flex-col items-center gap-6">
              <div class="text-center">
                <h2 class="text-3xl font-semibold leading-9 text-neutral-950 md:text-4xl">
                  Your Health. Reliable Information.
                </h2>
                <p class="mt-3 max-w-[768px] text-base leading-7 text-neutral-500">
                  All health library content is reviewed by qualified healthcare professionals to help you learn with confidence and clarity.
                </p>
              </div>
              <div class="grid w-full grid-cols-1 gap-4 md:grid-cols-3">
                <div class="flex items-center justify-center gap-3 rounded-2xl bg-white px-5 py-4 outline outline-1 outline-neutral-200">
                  <UiIcon name="check-circle" class="size-5 text-red-600" />
                  <span class="text-base font-medium text-neutral-950">Medically Reviewed</span>
                </div>
                <div class="flex items-center justify-center gap-3 rounded-2xl bg-white px-5 py-4 outline outline-1 outline-neutral-200">
                  <UiIcon name="users" class="size-5 text-red-600" />
                  <span class="text-base font-medium text-neutral-950">Expert Contributors</span>
                </div>
                <div class="flex items-center justify-center gap-3 rounded-2xl bg-white px-5 py-4 outline outline-1 outline-neutral-200">
                  <UiIcon name="book" class="size-5 text-red-600" />
                  <span class="text-base font-medium text-neutral-950">Patient-Focused Information</span>
                </div>
              </div>
              <div class="flex w-full items-start gap-3 rounded-2xl bg-white px-5 py-4 outline outline-1 outline-neutral-900/30">
                <UiIcon name="info" class="mt-0.5 size-5 shrink-0 text-neutral-900" />
                <p class="text-sm leading-6 text-neutral-500">
                  This content is for educational purposes and should not replace professional medical advice.
                </p>
              </div>
            </div>
          </section>

          <!-- =========================== News & media ========================= -->
          <section>
            <div class="flex flex-col gap-3">
              <span class="inline-flex self-start rounded-full bg-white px-4 py-2 text-xs font-semibold uppercase leading-4 tracking-[4.48px] text-neutral-900 outline outline-1 outline-neutral-200">
                AMZ Hospital Updates
              </span>
              <h2 class="text-3xl font-semibold leading-10 text-neutral-950 md:text-4xl">News &amp; Media</h2>
            </div>

            <div v-if="news.length" class="mt-6 grid grid-cols-1 gap-4 md:grid-cols-3">
              <article
                v-for="item in news"
                :key="item.id"
                class="flex flex-col overflow-hidden rounded-3xl bg-neutral-100/40 py-6 shadow-[0px_1px_3px_0px_rgba(0,0,0,0.08)]"
              >
                <img
                  v-if="item.image"
                  :src="item.image"
                  :alt="item.title"
                  class="h-56 w-full object-cover"
                />
                <div class="flex flex-1 flex-col gap-3 px-5 pb-5 pt-4">
                  <p class="text-xs font-semibold uppercase leading-4 tracking-[2.88px] text-neutral-900">
                    {{ item.category || 'Hospital News' }}
                  </p>
                  <h3 class="text-lg font-semibold leading-6 text-neutral-950">{{ item.title }}</h3>
                  <p class="text-sm leading-5 text-neutral-500">{{ item.published_month || item.published_label }}</p>
                  <Link :href="item.url" class="mt-auto text-sm font-semibold leading-5 text-neutral-900 hover:text-red-700">
                    Read More →
                  </Link>
                </div>
              </article>
            </div>
            <p v-else class="mt-6 text-sm text-neutral-500">News will appear here once it is published.</p>
          </section>
        </div>
      </div>
    </div>
  </FrontendLayout>
</template>
