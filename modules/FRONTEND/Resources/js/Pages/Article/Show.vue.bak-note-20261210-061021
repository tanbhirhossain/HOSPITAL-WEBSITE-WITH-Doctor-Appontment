<script setup>
import { computed } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import UiIcon from '../../Components/UiIcon.vue'
import FrontendLayout from '../../Layouts/FrontendLayout.vue'

/**
 * A single news item or blog post. Layout is the pasted Figma article;
 * title, byline, body and related cards come from the article row.
 */
const props = defineProps({
  article: { type: Object, default: null },
  related: { type: Array, default: () => [] },
  sidebar: { type: Array, default: () => [] },
})

const listingHref = computed(() => (props.article?.kind === 'news' ? '/news' : '/blogs'))
const listingLabel = computed(() => (props.article?.kind === 'news' ? 'News' : 'Health Blogs'))

const initials = computed(() => {
  const name = props.article?.author || ''
  const parts = name.trim().split(/\s+/).filter(Boolean)

  if (!parts.length) return 'AMZ'

  return parts.slice(0, 2).map((part) => part[0]?.toUpperCase() || '').join('')
})

const sidebarItems = computed(() => (props.sidebar.length ? props.sidebar : props.related))

const paragraphs = (text) =>
  String(text || '')
    .split(/\n\s*\n/)
    .map((part) => part.trim())
    .filter(Boolean)
</script>

<template>
  <Head :title="article ? `${article.title} | AMZ Hospital` : 'Not found | AMZ Hospital'" />

  <FrontendLayout>
    <div class="bg-white text-neutral-950 antialiased">
      <div>
        <div class="mx-auto w-full max-w-[1376px] px-5 py-8 md:px-8">
          <nav class="flex flex-wrap items-center gap-2 text-sm leading-5 text-neutral-500" aria-label="Breadcrumb">
            <Link href="/" class="hover:text-neutral-950">Home</Link>
            <UiIcon name="chevron-right" class="size-4" />
            <Link :href="listingHref" class="hover:text-neutral-950">{{ listingLabel }}</Link>
            <template v-if="article">
              <UiIcon name="chevron-right" class="size-4" />
              <span class="text-neutral-950">{{ article.title }}</span>
            </template>
          </nav>

          <template v-if="!article">
            <h1 class="mt-8 text-4xl font-semibold leading-10 text-neutral-950">This article is no longer available.</h1>
            <p class="mt-4 max-w-[576px] text-lg leading-8 text-neutral-500">
              It may have been unpublished. Browse the health library, or start from the listing.
            </p>
            <Link
              href="/blogs"
              class="mt-6 inline-flex h-12 items-center justify-center rounded-full bg-red-600 px-6 text-sm font-semibold text-white hover:bg-red-700"
            >
              Health Blogs
            </Link>
          </template>

          <div v-else class="mt-8 grid grid-cols-1 items-start gap-8 lg:grid-cols-[minmax(0,1fr)_320px]">
            <div class="flex min-w-0 flex-col gap-6">
              <span
                v-if="article.category"
                class="inline-flex self-start rounded-full bg-neutral-900/5 px-4 py-2 text-sm font-semibold text-neutral-900 outline outline-1 outline-neutral-900/20"
              >
                {{ article.category }}
              </span>

              <h1 class="max-w-[896px] text-4xl font-semibold leading-[44px] text-neutral-950 md:text-5xl md:leading-[48px]">
                {{ article.title }}
              </h1>

              <div class="flex flex-wrap items-center gap-4 text-sm leading-5 text-neutral-500">
                <div class="flex items-center gap-3">
                  <span class="flex size-10 items-center justify-center overflow-hidden rounded-full bg-neutral-100 text-xs font-semibold text-neutral-950">
                    <img v-if="article.author_image" :src="article.author_image" :alt="article.author" class="size-full object-cover" />
                    <template v-else>{{ initials }}</template>
                  </span>
                  <span>
                    <span class="block font-semibold text-neutral-950">{{ article.author || 'AMZ Hospital' }}</span>
                    <span v-if="article.reviewer" class="block">Medically Reviewed by {{ article.reviewer.name }}</span>
                  </span>
                </div>
                <span v-if="article.published_label">Published {{ article.published_label }}</span>
                <span v-if="article.updated_label">Updated {{ article.updated_label }}</span>
                <span>{{ article.read_minutes }} min read</span>
              </div>

              <div v-if="article.image" class="h-96 overflow-hidden rounded-3xl bg-neutral-100 outline outline-1 outline-neutral-200">
                <img :src="article.image" :alt="article.title" class="h-full w-full object-cover" />
              </div>

              <div class="flex flex-col gap-6 rounded-3xl bg-white p-6 outline outline-1 outline-neutral-200 md:p-8">
                <div v-if="article.is_html" class="article-body text-base leading-8 text-neutral-950" v-html="article.body" />
                <template v-for="(section, index) in article.sections" v-else :key="section.id || index">
                  <h2
                    v-if="section.title"
                    :id="section.id"
                    class="scroll-mt-28 text-2xl font-semibold leading-8 text-neutral-950"
                  >
                    {{ section.title }}
                  </h2>
                  <p
                    v-for="(paragraph, pIndex) in paragraphs(section.body)"
                    :key="`${index}-${pIndex}`"
                    class="text-base leading-8 text-neutral-950"
                  >
                    {{ paragraph }}
                  </p>
                </template>

                <div class="flex items-start gap-3 rounded-2xl bg-neutral-100/60 p-5 outline outline-1 outline-neutral-200">
                  <UiIcon name="info" class="mt-0.5 size-5 shrink-0 text-neutral-900" />
                  <p class="text-base leading-7 text-neutral-950">
                    This content is for educational purposes and should not replace professional medical advice.
                  </p>
                </div>
              </div>

              <section v-if="related.length" class="flex flex-col gap-5">
                <div class="flex items-center justify-between gap-4">
                  <h2 class="text-2xl font-semibold leading-8 text-neutral-950">Related Blogs</h2>
                  <Link :href="listingHref" class="inline-flex h-9 items-center rounded-full px-4 text-sm font-medium text-neutral-500 hover:text-neutral-950">
                    View all
                  </Link>
                </div>
                <div class="grid grid-cols-1 gap-6 sm:grid-cols-3">
                  <Link
                    v-for="item in related"
                    :key="item.id"
                    :href="item.url"
                    class="flex flex-col overflow-hidden rounded-3xl bg-white shadow-[0px_1px_3px_0px_rgba(0,0,0,0.10)]"
                  >
                    <div class="h-44 overflow-hidden bg-neutral-100">
                      <img v-if="item.image" :src="item.image" :alt="item.title" class="h-full w-full object-cover" />
                    </div>
                    <div class="flex flex-col gap-1 p-5">
                      <p class="text-sm leading-5 text-neutral-500">{{ item.published_label }}</p>
                      <h3 class="text-lg font-semibold leading-7 text-neutral-950">{{ item.title }}</h3>
                    </div>
                  </Link>
                </div>
              </section>
            </div>

            <aside class="flex flex-col gap-6 lg:sticky lg:top-24">
              <div v-if="article.toc?.length" class="rounded-3xl bg-white p-6 shadow-[0px_1px_3px_0px_rgba(0,0,0,0.08)]">
                <p class="text-sm font-semibold uppercase leading-5 tracking-[3.2px] text-neutral-900">Table of Contents</p>
                <nav class="mt-4 flex flex-col" aria-label="Table of contents">
                  <a
                    v-for="(item, index) in article.toc"
                    :key="item.id"
                    :href="`#${item.id}`"
                    class="rounded-2xl px-4 py-3 text-sm leading-5"
                    :class="index === 0 ? 'bg-neutral-100 font-medium text-neutral-950' : 'text-neutral-500 hover:text-neutral-950'"
                  >
                    <span v-if="index === 0" class="mr-3 inline-block size-2 rounded-full bg-neutral-900"></span>
                    {{ item.title }}
                  </a>
                </nav>
              </div>

              <div class="rounded-3xl bg-white p-6 shadow-[0px_1px_3px_0px_rgba(0,0,0,0.08)]">
                <div class="flex items-center gap-3">
                  <span class="flex size-14 items-center justify-center overflow-hidden rounded-full bg-neutral-100 text-sm font-semibold text-neutral-950">
                    <img
                      v-if="article.reviewer?.image"
                      :src="article.reviewer.image"
                      :alt="article.reviewer.name"
                      class="size-full object-cover"
                    />
                    <template v-else>{{ article.reviewer ? article.reviewer.name.slice(0, 2).toUpperCase() : 'AMZ' }}</template>
                  </span>
                  <span>
                    <span class="block text-base font-semibold leading-6 text-neutral-950">
                      {{ article.reviewer?.name || 'AMZ Specialists' }}
                    </span>
                    <span class="block text-sm leading-5 text-neutral-500">
                      {{ article.reviewer?.specialty || article.category || 'Find a specialist' }}
                    </span>
                  </span>
                </div>
                <Link
                  :href="article.reviewer?.url || '/find-doctor'"
                  class="mt-4 inline-flex h-9 w-full items-center justify-center rounded-full bg-red-600 px-5 text-sm font-semibold text-neutral-50 shadow-sm hover:bg-red-700"
                >
                  Book Appointment
                </Link>
              </div>

              <div v-if="sidebarItems.length" class="rounded-3xl bg-white p-6 shadow-[0px_1px_3px_0px_rgba(0,0,0,0.08)]">
                <p class="text-sm font-semibold uppercase leading-5 tracking-[3.2px] text-neutral-900">Related Articles</p>
                <div class="mt-4 flex flex-col gap-3">
                  <Link
                    v-for="item in sidebarItems"
                    :key="item.id"
                    :href="item.url"
                    class="flex items-start gap-3 rounded-2xl p-3 outline outline-1 outline-neutral-200"
                  >
                    <span class="size-16 shrink-0 overflow-hidden rounded-xl bg-neutral-100">
                      <img v-if="item.image" :src="item.image" :alt="item.title" class="size-full object-cover" />
                    </span>
                    <span class="min-w-0">
                      <span class="block text-sm font-semibold leading-5 text-neutral-950">{{ item.title }}</span>
                      <span class="mt-1 block text-xs leading-4 text-neutral-500">{{ item.published_label }}</span>
                    </span>
                  </Link>
                </div>
              </div>
            </aside>
          </div>
        </div>
      </div>
    </div>
  </FrontendLayout>
</template>
