<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'
import MegaMenu from '../Components/MegaMenu.vue'

const page = usePage()
const i18n = computed(() => page.props.i18n || {})
const currentLang = computed(() => page.props.locale || 'en')
const nav = computed(() => page.props.nav || { items: [], doctors: [], departments: [], blogs: [] })
const mobileMega = ref(null)

const headerItems = computed(() => {
  if (nav.value.items?.length) return nav.value.items
  return [
    { id: 'd', label: i18n.value.nav?.doctors || 'Doctors', url: '/find-doctor', mega_type: 'doctors' },
    { id: 'p', label: i18n.value.nav?.departments || 'Departments', url: '/departments', mega_type: 'departments' },
    { id: 'a', label: i18n.value.nav?.about || 'About', url: '/about', mega_type: null },
    { id: 'b', label: i18n.value.nav?.blogs || 'Blogs', url: '/blogs', mega_type: 'blogs' },
  ]
})

function mobileCatalog(type) {
  if (type === 'doctors') return (nav.value.doctors || []).slice(0, 8)
  if (type === 'departments') return (nav.value.departments || []).slice(0, 8)
  if (type === 'blogs') return (nav.value.blogs || []).slice(0, 6)
  return []
}

function mobileTitle(row, type) {
  return type === 'departments' ? row.title : row.name || row.title
}

const isMobileMenuOpen = ref(false)
const searchOpen = ref(false)
const searchTerm = ref('')
const searchInput = ref(null)
const scrolled = ref(false)
const results = ref([])
let searchTimer = null

function toggleMobileMenu() {
  isMobileMenuOpen.value = !isMobileMenuOpen.value
}

function openSearch() {
  isMobileMenuOpen.value = false
  searchOpen.value = true
}

function closeSearch() {
  searchOpen.value = false
}

function setLang(locale) {
  if (locale === currentLang.value) return
  router.post('/locale', { locale }, { preserveScroll: true })
}

function submitSearch() {
  const term = searchTerm.value.trim()

  if (!term) {
    searchInput.value?.focus()
    return
  }

  closeSearch()
  router.get('/search', { q: term })
}

watch(searchOpen, async (open) => {
  document.body.style.overflow = open ? 'hidden' : ''

  if (open) {
    await nextTick()
    searchInput.value?.focus()
  }
})

watch(searchTerm, (value) => {
  clearTimeout(searchTimer)
  const q = value.trim()
  if (q.length < 2) {
    results.value = []
    return
  }
  searchTimer = setTimeout(async () => {
    try {
      const response = await fetch(`/search?q=${encodeURIComponent(q)}`, {
        headers: { Accept: 'application/json' },
      })
      if (!response.ok) return
      const data = await response.json()
      results.value = data.results || []
    } catch {
      results.value = []
    }
  }, 220)
})

function onKeydown(event) {
  if (event.key === 'Escape') {
    closeSearch()
    return
  }

  if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
    event.preventDefault()
    openSearch()
  }
}

function onScroll() {
  scrolled.value = window.scrollY > 8
}

let stopStart = null

onMounted(() => {
  window.addEventListener('keydown', onKeydown)
  window.addEventListener('scroll', onScroll, { passive: true })
  onScroll()
  stopStart = router.on('start', () => {
    isMobileMenuOpen.value = false
    mobileMega.value = null
    closeSearch()
  })
})

onBeforeUnmount(() => {
  window.removeEventListener('keydown', onKeydown)
  window.removeEventListener('scroll', onScroll)
  document.body.style.overflow = ''
  clearTimeout(searchTimer)
  stopStart?.()
})
</script>

<template>
  <header
    class="sticky top-0 z-40 bg-white/95 backdrop-blur-md transition-shadow duration-300"
    :class="scrolled ? 'shadow-[0_8px_24px_rgba(2,6,5,0.08)]' : 'shadow-[0_1px_0_rgba(0,0,0,0.05)]'"
  >
    <nav
      class="mx-auto flex h-[72px] max-w-[1312px] items-center justify-between gap-5 px-5 lg:px-0"
      aria-label="Primary navigation"
    >
      <Link class="shrink-0" href="/" aria-label="AMZ Hospital home">
        <img
          class="h-auto w-[205px] sm:w-[230px] lg:w-[244px]"
          src="/assets/images/amz-logo.png"
          width="244"
          height="68"
          alt="AMZ Hospital Ltd."
        />
      </Link>

      <MegaMenu />

      <div class="ml-auto hidden items-center gap-7 lg:flex">
        <button
          class="inline-flex items-center gap-2 text-[20px] font-normal transition-colors hover:text-amz-red"
          type="button"
          aria-label="Open site search"
          :aria-expanded="searchOpen"
          @click="openSearch"
        >
          <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <circle cx="11" cy="11" r="6.2" />
            <path d="m16 16 4.2 4.2" />
          </svg>
          <span>{{ i18n.nav?.search || 'Search' }}</span>
        </button>

        <div class="inline-flex h-[42px] items-center rounded-full bg-[#fafafa] p-1 text-[13px] shadow-[0_2px_8px_rgba(0,0,0,0.08)]" aria-label="Language">
          <button
            class="font-bengali rounded-full px-3 py-2 transition"
            :class="currentLang === 'bn' ? 'bg-white font-semibold text-[#020605] shadow-sm' : 'text-[#868686]'"
            type="button"
            @click="setLang('bn')"
          >
            বাংলা
          </button>
          <button
            class="rounded-full px-3 py-2 transition"
            :class="currentLang === 'en' ? 'bg-white font-semibold text-[#020605] shadow-sm' : 'text-[#868686]'"
            type="button"
            @click="setLang('en')"
          >
            English
          </button>
        </div>
      </div>

      <a
        class="amz-shine hidden h-[46px] shrink-0 items-center justify-center gap-2 rounded-[10px] bg-amz-red px-5 text-[16px] font-medium text-white transition hover:-translate-y-0.5 hover:bg-[#c8102e] lg:inline-flex"
        href="tel:10699"
      >
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
          <path d="M21 16.9v2.6a1.8 1.8 0 0 1-2 1.8A17.8 17.8 0 0 1 2.7 5a1.8 1.8 0 0 1 1.8-2H7a1.8 1.8 0 0 1 1.8 1.5c.1 1 .4 2 .8 2.9a1.8 1.8 0 0 1-.4 1.9L8.1 10.4a14.4 14.4 0 0 0 5.5 5.5l1.1-1.1a1.8 1.8 0 0 1 1.9-.4c.9.4 1.9.7 2.9.8a1.8 1.8 0 0 1 1.5 1.7Z" />
        </svg>
        {{ i18n.nav?.hotline || 'Hot Line-10699' }}
      </a>

      <button
        id="menu-toggle"
        class="inline-flex h-11 w-11 items-center justify-center rounded-lg border border-[#e5e5e5] text-[#1e1e1e] lg:hidden"
        type="button"
        :aria-expanded="isMobileMenuOpen"
        aria-controls="mobile-menu"
        :aria-label="i18n.nav?.menu || 'Open navigation menu'"
        @click="toggleMobileMenu"
      >
        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
          <path v-if="!isMobileMenuOpen" d="M4 7h16M4 12h16M4 17h16" />
          <path v-else d="M6 6l12 12M18 6 6 18" />
        </svg>
      </button>
    </nav>

    <div
      v-show="isMobileMenuOpen"
      id="mobile-menu"
      class="border-t border-[#eeeeee] bg-white px-5 pb-5 pt-3 lg:hidden"
    >
      <div class="mx-auto flex max-w-[520px] flex-col gap-1">
        <div v-for="item in headerItems" :key="item.id" class="mega-mobile-group">
          <Link v-if="!item.mega_type" class="mobile-nav-link" :href="item.url">{{ item.label }}</Link>
          <template v-else>
            <button
              class="mobile-nav-link mega-mobile-toggle"
              type="button"
              :aria-expanded="mobileMega === item.id"
              @click="mobileMega = mobileMega === item.id ? null : item.id"
            >
              <span>{{ item.label }}</span>
              <svg class="h-4 w-4" viewBox="0 0 12 12" aria-hidden="true">
                <path d="M2.5 4.5 6 8l3.5-3.5" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" />
              </svg>
            </button>
            <div v-if="mobileMega === item.id" class="mega-mobile-list">
              <Link v-for="row in mobileCatalog(item.mega_type)" :key="row.id" :href="row.url">{{ mobileTitle(row, item.mega_type) }}</Link>
              <Link :href="item.url" class="font-medium text-amz-red">View all</Link>
            </div>
          </template>
        </div>
        <div class="mt-3 flex items-center justify-between gap-3">
          <button class="rounded-lg border border-[#e6e6e6] px-4 py-3 text-left" type="button" @click="openSearch">
            {{ i18n.nav?.search || 'Search' }}
          </button>
          <a class="rounded-lg bg-amz-red px-4 py-3 font-medium text-white" href="tel:10699">{{ i18n.nav?.hotline || 'Hot Line-10699' }}</a>
        </div>
        <div class="mt-3 inline-flex h-[42px] items-center self-start rounded-full bg-[#fafafa] p-1 text-[13px]">
          <button class="font-bengali rounded-full px-3 py-2" :class="currentLang === 'bn' ? 'bg-white font-semibold shadow-sm' : 'text-[#868686]'" type="button" @click="setLang('bn')">বাংলা</button>
          <button class="rounded-full px-3 py-2" :class="currentLang === 'en' ? 'bg-white font-semibold shadow-sm' : 'text-[#868686]'" type="button" @click="setLang('en')">English</button>
        </div>
      </div>
    </div>
  </header>

  <Teleport to="body">
    <Transition
      enter-active-class="transition duration-200 ease-out"
      enter-from-class="opacity-0"
      leave-active-class="transition duration-150 ease-in"
      leave-to-class="opacity-0"
    >
      <div v-if="searchOpen" class="fixed inset-0 z-[90]" role="dialog" aria-modal="true" aria-labelledby="site-search-title">
        <div class="absolute inset-0 bg-black/45 backdrop-blur-[2px]" @click="closeSearch"></div>
        <div class="home-search-panel relative mx-auto mt-[12vh] w-[calc(100%-2.5rem)] max-w-[640px]">
          <form
            class="rounded-2xl bg-white p-6 shadow-[0_24px_80px_rgba(0,0,0,0.22)] sm:p-8"
            role="search"
            @submit.prevent="submitSearch"
          >
            <div class="flex items-start justify-between gap-4">
              <div>
                <p class="text-[11px] font-semibold tracking-[0.16em] text-amz-red uppercase">{{ i18n.search?.kicker || 'AMZ Hospital' }}</p>
                <h2 id="site-search-title" class="mt-1 text-2xl font-semibold tracking-tight">{{ i18n.search?.title || 'Find care' }}</h2>
              </div>
              <button
                type="button"
                class="flex size-9 items-center justify-center rounded-full bg-[#f5f5f5] text-[#333] transition hover:bg-[#ececec]"
                :aria-label="i18n.search?.close || 'Close search'"
                @click="closeSearch"
              >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                  <path d="M6 6l12 12M18 6 6 18" />
                </svg>
              </button>
            </div>

            <label class="mt-5 flex items-center gap-3 rounded-xl border border-[#ddd] px-4 py-2 focus-within:border-amz-red focus-within:shadow-[0_0_0_3px_rgba(224,31,41,0.12)]">
              <svg class="h-5 w-5 shrink-0 text-amz-red" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <circle cx="11" cy="11" r="6.2" />
                <path d="m16 16 4.2 4.2" />
              </svg>
              <span class="sr-only">{{ i18n.search?.placeholder }}</span>
              <input
                ref="searchInput"
                v-model="searchTerm"
                type="search"
                class="h-11 w-full border-0 bg-transparent text-[15px] outline-none"
                :placeholder="i18n.search?.placeholder || 'Search doctors, specialties or departments'"
                autocomplete="off"
              />
              <button type="submit" class="rounded-lg bg-amz-red px-4 py-2 text-sm font-semibold text-white transition hover:bg-[#c8102e]">
                {{ i18n.search?.button || 'Search' }}
              </button>
            </label>

            <ul v-if="results.length" class="mt-4 max-h-64 divide-y divide-neutral-100 overflow-y-auto rounded-xl border border-neutral-100">
              <li v-for="item in results" :key="item.type + item.url">
                <Link :href="item.url" class="flex items-start justify-between gap-3 px-4 py-3 hover:bg-gray-50" @click="closeSearch">
                  <span>
                    <span class="text-[10px] font-semibold uppercase tracking-[1.5px] text-amz-red">{{ i18n.search?.type?.[item.type] || item.type }}</span>
                    <span class="mt-0.5 block text-sm font-semibold text-neutral-950">{{ item.title }}</span>
                    <span v-if="item.subtitle" class="mt-0.5 block text-xs text-neutral-500">{{ item.subtitle }}</span>
                  </span>
                </Link>
              </li>
            </ul>

            <p class="mt-4 text-xs text-[#777]">{{ i18n.search?.popular || 'Popular' }}</p>
            <div class="mt-2 flex flex-wrap gap-2">
              <Link class="rounded-full bg-[#f8f8f8] px-3 py-1.5 text-xs text-[#555] transition hover:bg-[#f1f1f1] hover:text-amz-red" href="/find-doctor">{{ i18n.nav?.doctors || 'Doctors' }}</Link>
              <Link class="rounded-full bg-[#f8f8f8] px-3 py-1.5 text-xs text-[#555] transition hover:bg-[#f1f1f1] hover:text-amz-red" href="/departments">{{ i18n.nav?.departments || 'Departments' }}</Link>
              <Link class="rounded-full bg-[#f8f8f8] px-3 py-1.5 text-xs text-[#555] transition hover:bg-[#f1f1f1] hover:text-amz-red" href="/centers-of-excellence">Centres</Link>
              <Link class="rounded-full bg-[#f8f8f8] px-3 py-1.5 text-xs text-[#555] transition hover:bg-[#f1f1f1] hover:text-amz-red" href="/appointments/book">Book appointment</Link>
            </div>
          </form>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>
