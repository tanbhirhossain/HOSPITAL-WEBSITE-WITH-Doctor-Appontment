<script setup>
import { Link } from '@inertiajs/vue3'
defineProps({
  article: { type: Object, required: true },
})
</script>

<template>
  <article class="article-card">
    <img
      v-if="article.image"
      :src="article.image"
      :alt="article.title"
      loading="lazy"
      decoding="async"
    />
    <div>
      <time v-if="article.published_at" :datetime="article.published_at">{{ article.published_label }}</time>
      <h3>{{ article.title }}</h3>
      <Link :href="article.url || `/blog/${article.slug}`">Read More</Link>
    </div>
  </article>
</template>
