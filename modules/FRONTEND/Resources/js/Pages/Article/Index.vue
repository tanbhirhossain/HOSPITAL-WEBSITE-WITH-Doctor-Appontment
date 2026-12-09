<script setup>
import { Head, Link } from '@inertiajs/vue3'
import ArticleCard from '../../Components/ArticleCard.vue'
import EmptyState from '../../Components/EmptyState.vue'
import FrontendLayout from '../../Layouts/FrontendLayout.vue'

/**
 * News / blog listing. Both lists share this page; `kind` decides which
 * rows ArticleService returns and `heading` carries the page title.
 */
defineProps({
  heading: { type: String, default: 'Latest' },
  kind: { type: String, default: 'news' },
  articles: { type: Array, default: () => [] },
  pagination: { type: Object, default: () => ({}) },
})
</script>

<template>
  <Head :title="`${heading} | AMZ Hospital`" />

  <FrontendLayout>
    <div>
      <section class="bg-white py-16 lg:py-20">
        <div class="mx-auto max-w-[1356px] px-5 lg:px-0">
          <nav class="mb-8 flex items-center gap-1.5 text-xs text-gray-500" aria-label="Breadcrumb">
            <Link href="/" class="hover:text-[#f80d1b]">Home</Link>
            <span aria-hidden="true">/</span>
            <span class="font-medium text-gray-900">{{ heading }}</span>
          </nav>

          <h1 class="news-title">{{ heading }}</h1>

          <div v-if="articles.length" class="mt-10 grid gap-8 md:grid-cols-3 lg:gap-6">
            <ArticleCard v-for="article in articles" :key="article.id" :article="article" />
          </div>

          <EmptyState v-else class="mt-10" :title="`No ${kind} published yet`" />

          <!-- Pagination -->
          <div v-if="pagination.last_page > 1" class="mt-12 flex items-center justify-center gap-3">
            <Link
              v-if="pagination.current_page > 1"
              class="quiet-button"
              :href="`?page=${pagination.current_page - 1}`"
              preserve-scroll
            >
              Previous
            </Link>
            <span class="text-[13px] text-[#777]">
              Page {{ pagination.current_page }} of {{ pagination.last_page }}
            </span>
            <Link
              v-if="pagination.has_more"
              class="quiet-button"
              :href="`?page=${pagination.current_page + 1}`"
              preserve-scroll
            >
              Next
            </Link>
          </div>
        </div>
      </section>
    </div>
  </FrontendLayout>
</template>
