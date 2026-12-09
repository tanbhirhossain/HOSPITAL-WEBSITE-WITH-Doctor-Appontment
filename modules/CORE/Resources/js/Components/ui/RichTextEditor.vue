<script setup>
import { onMounted, ref, watch } from 'vue'

const props = defineProps({
  modelValue: { type: String, default: '' },
  placeholder: { type: String, default: 'Write here…' },
})

const emit = defineEmits(['update:modelValue'])
const editor = ref(null)

function run(command, value = null) {
  editor.value?.focus()
  document.execCommand(command, false, value)
  sync()
}

function sync() {
  emit('update:modelValue', editor.value?.innerHTML || '')
}

function addLink() {
  const url = window.prompt('Link URL')
  if (url) run('createLink', url)
}

watch(
  () => props.modelValue,
  (value) => {
    if (editor.value && editor.value.innerHTML !== (value || '')) {
      editor.value.innerHTML = value || ''
    }
  },
)

onMounted(() => {
  if (editor.value) {
    editor.value.innerHTML = props.modelValue || ''
  }
})
</script>

<template>
  <div class="overflow-hidden rounded-md border border-input bg-background">
    <div class="flex flex-wrap gap-1 border-b border-input bg-muted/40 p-2">
      <button type="button" class="rounded px-2 py-1 text-xs font-semibold hover:bg-white" @click="run('bold')"><strong>B</strong></button>
      <button type="button" class="rounded px-2 py-1 text-xs italic hover:bg-white" @click="run('italic')">I</button>
      <button type="button" class="rounded px-2 py-1 text-xs underline hover:bg-white" @click="run('underline')">U</button>
      <button type="button" class="rounded px-2 py-1 text-xs hover:bg-white" @click="run('formatBlock', 'h2')">H2</button>
      <button type="button" class="rounded px-2 py-1 text-xs hover:bg-white" @click="run('formatBlock', 'h3')">H3</button>
      <button type="button" class="rounded px-2 py-1 text-xs hover:bg-white" @click="run('insertUnorderedList')">• List</button>
      <button type="button" class="rounded px-2 py-1 text-xs hover:bg-white" @click="run('insertOrderedList')">1. List</button>
      <button type="button" class="rounded px-2 py-1 text-xs hover:bg-white" @click="run('formatBlock', 'blockquote')">Quote</button>
      <button type="button" class="rounded px-2 py-1 text-xs hover:bg-white" @click="addLink">Link</button>
      <button type="button" class="rounded px-2 py-1 text-xs hover:bg-white" @click="run('removeFormat')">Clear</button>
    </div>
    <div
      ref="editor"
      class="article-body min-h-[220px] px-3 py-2 text-sm leading-7 outline-none"
      contenteditable="true"
      :data-placeholder="placeholder"
      @input="sync"
      @blur="sync"
    />
  </div>
</template>

<style scoped>
.article-body:empty:before {
  content: attr(data-placeholder);
  color: #9ca3af;
}
</style>
