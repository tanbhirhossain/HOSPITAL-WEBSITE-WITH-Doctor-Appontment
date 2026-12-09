<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'

const props = defineProps({
  value: { type: [String, Number], required: true },
})

const root = ref(null)
const display = ref(String(props.value ?? ''))
let io = null
let raf = 0
let started = false

function parse(raw) {
  const text = String(raw ?? '')
  const match = text.match(/^([^0-9]*)([0-9]+(?:[.,][0-9]+)?)(.*)$/)
  if (!match) return null
  const number = Number(String(match[2]).replace(',', ''))
  if (Number.isNaN(number)) return null
  const decimals = (String(match[2]).split(/[.,]/)[1] || '').length

  return { prefix: match[1], number, suffix: match[3], decimals }
}

function format(n, parsed) {
  const rounded = parsed.decimals ? n.toFixed(parsed.decimals) : String(Math.round(n))

  return `${parsed.prefix}${rounded}${parsed.suffix}`
}

function animate() {
  if (started) return
  started = true
  const parsed = parse(props.value)
  if (!parsed) {
    display.value = String(props.value ?? '')
    return
  }

  const duration = 1200
  const origin = performance.now()
  const tick = (now) => {
    const t = Math.min(1, (now - origin) / duration)
    const eased = 1 - (1 - t) ** 3
    display.value = format(parsed.number * eased, parsed)
    if (t < 1) raf = requestAnimationFrame(tick)
  }
  raf = requestAnimationFrame(tick)
}

onMounted(() => {
  const parsed = parse(props.value)
  if (parsed) display.value = format(0, parsed)

  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    display.value = String(props.value ?? '')
    return
  }

  io = new IntersectionObserver(
    (entries) => {
      if (!entries.some((entry) => entry.isIntersecting)) return
      animate()
      io?.disconnect()
    },
    { threshold: 0.35 },
  )
  if (root.value) io.observe(root.value)
})

watch(
  () => props.value,
  (value) => {
    if (!started) display.value = String(value ?? '')
  },
)

onBeforeUnmount(() => {
  io?.disconnect()
  if (raf) cancelAnimationFrame(raf)
})
</script>

<template>
  <strong ref="root" class="stat-value">{{ display }}</strong>
</template>
