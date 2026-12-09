<script setup>
import { Languages, Loader2 } from 'lucide-vue-next'
import { useAttrs } from 'vue'
import { useGoogleTranslate } from '../../Composables/useGoogleTranslate'
import { toast } from '../../Composables/useToast'
import Input from './Input.vue'

defineOptions({ inheritAttrs: false })

const model = defineModel({ type: String, default: '' })

const props = defineProps({
  source: { type: String, default: '' },
  rows: { type: Number, default: 0 },
  placeholder: { type: String, default: '' },
  invalid: { type: Boolean, default: false },
  id: { type: String, default: undefined },
})

const attrs = useAttrs()
const { busy, translate } = useGoogleTranslate()

async function run() {
  const source = String(props.source || '').trim()
  if (!source) {
    toast.error({ title: 'Write the English text first, then translate.' })
    return
  }

  try {
    model.value = await translate(source)
  } catch (error) {
    toast.error({ title: error instanceof Error ? error.message : 'Translation failed.' })
  }
}
</script>

<template>
  <div class="relative" :class="attrs.class">
    <textarea
      v-if="rows > 0"
      :id="id"
      v-model="model"
      :rows="rows"
      :placeholder="placeholder"
      :aria-invalid="invalid"
      v-bind="{ ...attrs, class: undefined }"
      class="font-hind w-full rounded-md border border-input bg-background px-3 py-2 pr-10 text-sm"
      :class="invalid ? 'border-red-400' : ''"
    />
    <Input
      v-else
      :id="id"
      v-model="model"
      :placeholder="placeholder"
      :invalid="invalid"
      v-bind="{ ...attrs, class: undefined }"
      class="font-hind pr-10"
    />
    <button
      type="button"
      class="absolute right-1.5 inline-flex size-7 items-center justify-center rounded-md text-neutral-500 hover:bg-neutral-100 hover:text-neutral-950 disabled:opacity-50"
      :class="rows > 0 ? 'top-1.5' : 'top-1/2 -translate-y-1/2'"
      :disabled="busy"
      title="Google Translate from English"
      @click="run"
    >
      <Loader2 v-if="busy" class="size-3.5 animate-spin" />
      <Languages v-else class="size-3.5" />
    </button>
  </div>
</template>
