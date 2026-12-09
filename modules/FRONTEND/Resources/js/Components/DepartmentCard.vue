<script setup>
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import UiIcon from './UiIcon.vue'
import { isImageIcon, isSvgMarkup, iconName, departmentIcon } from '../Utils/departmentIcon'

/**
 * A department tile. The homepage grid filters these by category, so the
 * category is carried as a data attribute the parent's filter reads.
 */
const props = defineProps({
  department: { type: Object, required: true },
  hidden: { type: Boolean, default: false },
})

defineEmits(['select'])

const LIMIT = 105

const title = computed(() => {
  const name = String(props.department.name ?? '').trim()
  const match = name.match(/^(.*?)\s+(\([^)]+\))$/)

  if (match) {
    return { lead: match[1], trail: match[2] }
  }

  return { lead: name, trail: '' }
})

const description = computed(() => {
  const text = String(props.department.description ?? '').trim()

  if (text.length <= LIMIT) {
    return text
  }

  return `${text.slice(0, LIMIT).trimEnd()}…`
})

const mark = computed(() => departmentIcon(props.department))
</script>

<template>
  <Link
    class="department-card"
    :data-category="department.category ? department.category.slug : 'uncategorised'"
    :data-filter-hidden="hidden ? 'true' : 'false'"
    :href="department.url"
  >
    <img
      v-if="isImageIcon(mark)"
      class="department-icon"
      :src="mark"
      alt=""
      loading="lazy"
      decoding="async"
    />
    <span
      v-else-if="isSvgMarkup(mark)"
      class="department-icon department-icon--mark"
      v-html="mark"
    />
    <span v-else class="department-icon department-icon--mark" aria-hidden="true">
      <UiIcon :name="iconName(mark)" class="size-12" />
    </span>
    <div class="min-w-0 overflow-hidden">
      <h3>
        {{ title.lead }}<span v-if="title.trail"> {{ title.trail }}</span>
      </h3>
      <p v-if="description">{{ description }}</p>
    </div>
  </Link>
</template>
