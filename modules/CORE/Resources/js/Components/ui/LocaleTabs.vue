<script setup>
import { Languages, Loader2 } from 'lucide-vue-next'

const lang = defineModel({ type: String, default: 'en' })

defineProps({
  translating: { type: Boolean, default: false },
})

defineEmits(['translate'])
</script>

<template>
  <div class="inline-flex items-center gap-2">
    <div class="inline-flex rounded-full border border-neutral-200 bg-white p-1 text-sm">
      <button
        type="button"
        class="rounded-full px-4 py-1.5 font-medium"
        :class="lang === 'en' ? 'bg-neutral-950 text-white' : 'text-neutral-600 hover:text-neutral-950'"
        @click="lang = 'en'"
      >
        English
      </button>
      <button
        type="button"
        class="rounded-full px-4 py-1.5 font-medium"
        style="font-family: 'Hind Siliguri', sans-serif"
        :class="lang === 'bn' ? 'bg-neutral-950 text-white' : 'text-neutral-600 hover:text-neutral-950'"
        @click="lang = 'bn'"
      >
        বাংলা
      </button>
    </div>
    <button
      v-if="lang === 'bn'"
      type="button"
      class="inline-flex h-9 items-center gap-1.5 rounded-full border border-neutral-200 bg-white px-3 text-xs font-medium text-neutral-700 hover:bg-neutral-50 disabled:opacity-50"
      :disabled="translating"
      title="Fill Bangla from the English fields using Google Translate"
      @click="$emit('translate')"
    >
      <Loader2 v-if="translating" class="size-3.5 animate-spin" />
      <Languages v-else class="size-3.5" />
      Translate
    </button>
  </div>
</template>
