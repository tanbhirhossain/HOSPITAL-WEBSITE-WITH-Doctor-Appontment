<script setup>
import CtaButton from './CtaButton.vue'
/**
 * Renders an editable section heading (badge / title / subtitle / buttons).
 *
 * `title_parts` is produced server side and splits the heading around the
 * phrase that must appear in brand red, so an editor can change either
 * half without touching the template.
 */
defineProps({
  section: { type: Object, default: () => ({}) },
  align: {
    type: String,
    default: 'center',
    validator: (value) => ['center', 'left'].includes(value),
  },
  titleClass: { type: String, default: 'section-title mt-[11px]' },
  as: { type: String, default: 'h2' },
  showCta: { type: Boolean, default: true },
})
</script>

<template>
  <div v-if="section && (section.badge || section.title || section.subtitle)" :class="align === 'center' ? 'text-center' : 'text-left'">
    <p v-if="section.badge" class="eyebrow">{{ section.badge }}</p>

    <component :is="as" :class="titleClass">
      <template v-if="section.title_parts && section.title_parts.highlight">
        {{ section.title_parts.before }}<em class="font-semibold not-italic text-amz-red">{{ section.title_parts.highlight }}</em>{{ section.title_parts.after }}
      </template>
      <template v-else>{{ section.title }}</template>
    </component>

    <p v-if="section.subtitle" class="section-subtitle mt-[11px]">{{ section.subtitle }}</p>

    <div
      v-if="showCta && (section.primary_button || section.secondary_button)"
      class="mt-7 flex flex-wrap items-center justify-center gap-3"
      :class="align === 'left' ? 'lg:justify-start' : ''"
    >
      <CtaButton v-if="section.primary_button" :button="section.primary_button" variant="quiet" />
      <CtaButton v-if="section.secondary_button" :button="section.secondary_button" variant="quiet" />
    </div>
  </div>
</template>
