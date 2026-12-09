/** Shared mark for department tiles and the header mega. */

export function isImageIcon(value) {
  if (!value) return false
  const raw = String(value)
  return raw.startsWith('/') || raw.startsWith('http') || /\.(png|jpe?g|gif|webp|svg)(\?|$)/i.test(raw)
}

export function isSvgMarkup(value) {
  return String(value || '').trim().startsWith('<svg')
}

export function iconName(value) {
  const raw = String(value || '').trim()
  if (!raw) return 'stethoscope'
  return raw.includes(':') ? raw.split(':').pop() : raw
}

export function departmentIcon(row) {
  if (row?.icon) return row.icon
  const title = String(row?.title || row?.name || '').toLowerCase()
  if (title.includes('heart') || title.includes('cardio')) return 'heart'
  if (title.includes('brain') || title.includes('neuro')) return 'brain'
  if (title.includes('bone') || title.includes('ortho')) return 'bone'
  if (title.includes('child') || title.includes('paed') || title.includes('pediatr')) return 'baby'
  if (title.includes('women') || title.includes('gyna') || title.includes('gyne') || title.includes('obstet')) return 'flower'
  if (title.includes('skin') || title.includes('derma')) return 'sparkles'
  if (title.includes('ent') || title.includes('ear') || title.includes('throat')) return 'ear'
  if (title.includes('oncol') || title.includes('cancer')) return 'shield'
  if (title.includes('emerg') || title.includes('critical') || title.includes('icu')) return 'activity'
  return 'stethoscope'
}
