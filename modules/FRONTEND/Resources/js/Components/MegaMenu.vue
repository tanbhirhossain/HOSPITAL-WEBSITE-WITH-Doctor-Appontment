<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'
import UiIcon from './UiIcon.vue'
import { isImageIcon, isSvgMarkup, iconName, departmentIcon } from '../Utils/departmentIcon'

const page = usePage()
const locale = computed(() => page.props.locale || 'en')
const nav = computed(() => page.props.nav || { items: [], doctors: [], departments: [], blogs: [] })

const fallbackItems = [
  { id: 'd', label: 'Doctors', url: '/find-doctor', mega_type: 'doctors', per_page: 8, description: 'Browse consultants and book a visit.' },
  { id: 'p', label: 'Departments', url: '/departments', mega_type: 'departments', per_page: 8, description: 'Every specialty, in one place.' },
  { id: 'a', label: 'About', url: '/about', mega_type: null, per_page: 8, description: null },
  { id: 'b', label: 'Blogs', url: '/blogs', mega_type: 'blogs', per_page: 6, description: 'Guides and stories from AMZ clinicians.' },
]

const items = computed(() => (nav.value.items?.length ? nav.value.items : fallbackItems))

const openId = ref(null)
const pageNo = ref(1)
let closeTimer = null
let stopStart = null

const openItem = computed(() => items.value.find((item) => item.id === openId.value) || null)

const catalog = computed(() => {
  const type = openItem.value?.mega_type
  if (type === 'doctors') return nav.value.doctors || []
  if (type === 'departments') return nav.value.departments || []
  if (type === 'blogs') return nav.value.blogs || []
  return []
})

const perPage = computed(() => Math.max(4, Math.min(16, Number(openItem.value?.per_page) || 8)))
const totalPages = computed(() => Math.max(1, Math.ceil(catalog.value.length / perPage.value)))
const pageItems = computed(() => {
  const start = (pageNo.value - 1) * perPage.value
  return catalog.value.slice(start, start + perPage.value)
})

watch(openId, () => {
  pageNo.value = 1
})

function open(id) {
  clearTimeout(closeTimer)
  openId.value = id
}

function scheduleClose() {
  clearTimeout(closeTimer)
  closeTimer = setTimeout(() => {
    openId.value = null
  }, 260)
}

function keepOpen() {
  clearTimeout(closeTimer)
}

function close() {
  clearTimeout(closeTimer)
  openId.value = null
}

function go(delta) {
  pageNo.value = Math.min(totalPages.value, Math.max(1, pageNo.value + delta))
}

function viewAllLabel(type) {
  if (locale.value === 'bn') {
    if (type === 'doctors') return 'সব ডাক্তার'
    if (type === 'departments') return 'সব বিভাগ'
    if (type === 'blogs') return 'সব ব্লগ'
  }
  if (type === 'doctors') return 'View all doctors'
  if (type === 'departments') return 'View all departments'
  if (type === 'blogs') return 'View all blogs'
  return 'View all'
}

function kicker(type) {
  if (type === 'doctors') return 'AMZ CONSULTANTS'
  if (type === 'departments') return 'AMZ DEPARTMENTS'
  if (type === 'blogs') return 'AMZ JOURNAL'
  return 'AMZ HOSPITAL'
}

function emptyCopy(type) {
  if (type === 'doctors') return 'Doctors added in the admin appear here.'
  if (type === 'departments') return 'Departments added in the admin appear here.'
  return 'Stories published in the admin appear here.'
}

function rangeLabel() {
  if (!catalog.value.length) return ''
  const from = (pageNo.value - 1) * perPage.value + 1
  const to = Math.min(catalog.value.length, pageNo.value * perPage.value)
  return `${from}–${to} of ${catalog.value.length}`
}

const path = computed(() => String(page.url || '/').split('?')[0])

function isCurrent(url) {
  if (!url) return false
  if (url === '/') return path.value === '/'
  if (url === '/find-doctor') return path.value === '/find-doctor' || path.value.startsWith('/doctors/')
  if (url === '/blogs') return path.value === '/blogs' || path.value.startsWith('/blog')
  return path.value === url || path.value.startsWith(`${url}/`)
}

function onDocKey(event) {
  if (event.key === 'Escape') close()
}

onMounted(() => {
  window.addEventListener('keydown', onDocKey)
  stopStart = router.on('start', close)
})

onBeforeUnmount(() => {
  window.removeEventListener('keydown', onDocKey)
  stopStart?.()
  clearTimeout(closeTimer)
})
</script>

<template>
  <div class="mega-root">
    <div class="hidden items-center gap-9 xl:flex" aria-label="Main menu">
      <div
        v-for="item in items"
        :key="item.id"
        class="mega-trigger"
        @mouseenter="item.mega_type ? open(item.id) : close()"
        @mouseleave="scheduleClose"
        @focusin="item.mega_type ? open(item.id) : null"
      >
        <Link
          class="nav-link mega-link"
          :href="item.url"
          :data-current="isCurrent(item.url) ? 'true' : null"
          :aria-current="isCurrent(item.url) ? 'page' : null"
          :aria-expanded="openId === item.id"
          :aria-haspopup="item.mega_type ? 'true' : undefined"
          @click="close"
        >
          {{ item.label }}
          <svg v-if="item.mega_type" class="mega-caret" viewBox="0 0 12 12" aria-hidden="true">
            <path d="M2.5 4.5 6 8l3.5-3.5" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" />
          </svg>
        </Link>
      </div>
    </div>

    <Teleport to="body">
      <Transition name="mega">
        <div
          v-if="openItem && openItem.mega_type"
          class="mega-layer"
          @mouseenter="keepOpen"
          @mouseleave="scheduleClose"
        >
          <div class="mega-veil" aria-hidden="true" @click="close" />
          <div
            class="mega-panel"
            role="region"
            :aria-label="openItem.label"
          >
        <div class="mega-inner">
          <aside class="mega-intro">
            <p class="mega-kicker">{{ kicker(openItem.mega_type) }}</p>
            <h2>{{ openItem.label }}</h2>
            <p v-if="openItem.description">{{ openItem.description }}</p>
            <Link class="mega-cta" :href="openItem.url" @click="close">
              {{ viewAllLabel(openItem.mega_type) }}
              <svg viewBox="0 0 16 16" aria-hidden="true"><path d="M3 8h10M9 4l4 4-4 4" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" /></svg>
            </Link>
          </aside>

          <div class="mega-body">
            <p v-if="!pageItems.length" class="mega-empty">{{ emptyCopy(openItem.mega_type) }}</p>

            <div v-else-if="openItem.mega_type === 'doctors'" class="mega-grid mega-grid-doctors">
              <Link v-for="row in pageItems" :key="row.id" class="mega-doctor" :href="row.url" @click="close">
                <span class="mega-avatar">
                  <img v-if="row.photo" :src="row.photo" :alt="row.name" />
                  <span v-else>{{ row.name.slice(0, 1) }}</span>
                </span>
                <span class="mega-copy">
                  <strong>{{ row.name }}</strong>
                  <em>{{ row.specialty || 'Consultant' }}</em>
                </span>
              </Link>
            </div>

            <div v-else-if="openItem.mega_type === 'departments'" class="mega-grid mega-grid-depts">
              <Link v-for="row in pageItems" :key="row.id" class="mega-dept" :href="row.url" @click="close">
                <span class="mega-dept-mark">
                  <img v-if="isImageIcon(departmentIcon(row))" :src="departmentIcon(row)" :alt="row.title" />
                  <span v-else-if="isSvgMarkup(departmentIcon(row))" class="mega-dept-svg" v-html="departmentIcon(row)"></span>
                  <UiIcon v-else :name="iconName(departmentIcon(row))" class="size-6" />
                </span>
                <strong>{{ row.title }}</strong>
              </Link>
            </div>

            <div v-else class="mega-grid mega-grid-blogs">
              <Link v-for="row in pageItems" :key="row.id" class="mega-blog" :href="row.url" @click="close">
                <span class="mega-blog-media">
                  <img v-if="row.image" :src="row.image" :alt="row.title" />
                  <span v-else class="mega-blog-fallback">AMZ</span>
                </span>
                <span class="mega-copy">
                  <small v-if="row.date">{{ row.date }}</small>
                  <strong>{{ row.title }}</strong>
                </span>
              </Link>
            </div>

            <div v-if="catalog.length > perPage" class="mega-pager">
              <span>{{ rangeLabel() }}</span>
              <div class="mega-pager-btns">
                <button type="button" :disabled="pageNo <= 1" aria-label="Previous page" @click="go(-1)">
                  <svg viewBox="0 0 16 16" aria-hidden="true"><path d="M10 3 5 8l5 5" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" /></svg>
                </button>
                <button type="button" :disabled="pageNo >= totalPages" aria-label="Next page" @click="go(1)">
                  <svg viewBox="0 0 16 16" aria-hidden="true"><path d="M6 3l5 5-5 5" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" /></svg>
                </button>
              </div>
            </div>
          </div>
        </div>
          </div>
        </div>
      </Transition>
    </Teleport>
  </div>
</template>
