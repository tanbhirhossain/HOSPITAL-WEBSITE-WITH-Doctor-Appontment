import { unref } from 'vue'

/**
 * Merge CMS chrome with the layout fallbacks so an unpublished section
 * still renders, and a published one replaces every string.
 */
export function usePageCopy(copy) {
  function bag() {
    const value = typeof copy === 'function' ? copy() : unref(copy)
    return value && typeof value === 'object' ? value : {}
  }

  function section(key, fallback = {}) {
    const row = bag()[key]
    if (!row) return fallback

    const items = Array.isArray(row.items) && row.items.length ? row.items : fallback.items || []
    const images = Array.isArray(row.images) && row.images.length ? row.images : fallback.images || []
    const payload = { ...(fallback.payload || {}), ...(row.payload || {}) }

    return {
      ...fallback,
      ...row,
      items,
      images,
      payload,
      badge: row.badge || fallback.badge || '',
      title: row.title || fallback.title || '',
      subtitle: row.subtitle || fallback.subtitle || '',
      image: row.image || fallback.image || '',
    }
  }

  function lines(text) {
    return String(text || '')
      .split('\n')
      .map((line) => line.trim())
      .filter(Boolean)
  }

  return { section, lines }
}
