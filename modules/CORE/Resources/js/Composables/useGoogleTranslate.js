import { ref } from 'vue'

function csrfToken() {
  const match = document.cookie.match(/XSRF-TOKEN=([^;]+)/)
  return match ? decodeURIComponent(match[1]) : ''
}

/**
 * English → Bangla via the admin translate endpoint (Google).
 */
export function useGoogleTranslate() {
  const busy = ref(false)

  async function translateMany(texts) {
    const list = Array.isArray(texts) ? texts.map((item) => String(item ?? '')) : []
    if (!list.length) return []

    busy.value = true
    try {
      const chunks = []
      for (let i = 0; i < list.length; i += 20) {
        chunks.push(list.slice(i, i + 20))
      }

      const out = []
      for (const chunk of chunks) {
        const response = await fetch('/admin/translate', {
          method: 'POST',
          headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-XSRF-TOKEN': csrfToken(),
          },
          body: JSON.stringify({ texts: chunk }),
        })

        const data = await response.json().catch(() => ({}))
        if (!response.ok) {
          const message =
            (typeof data.message === 'string' && data.message) ||
            'Translation failed. Please try again.'
          throw new Error(message)
        }

        const rows = Array.isArray(data.translations) ? data.translations : chunk
        out.push(...rows)
      }

      return out
    } finally {
      busy.value = false
    }
  }

  async function translate(text) {
    const [result] = await translateMany([text])
    return result ?? ''
  }

  /**
   * Copy every English string onto the matching Bangla bag.
   * Walks `bangla`'s keys only, so extra English fields are ignored.
   */
  async function fillFromEnglish(english, bangla) {
    const jobs = []
    collect(english, bangla, jobs)
    if (!jobs.length) return 0

    const results = await translateMany(jobs.map((job) => job.source))
    jobs.forEach((job, index) => {
      const value = results[index]
      if (typeof value === 'string' && value !== '') {
        job.set(value)
      }
    })

    return jobs.length
  }

  return { busy, translate, translateMany, fillFromEnglish }
}

function collect(english, bangla, jobs) {
  if (bangla == null || english == null) return

  if (typeof bangla === 'string') {
    return
  }

  if (Array.isArray(bangla) && Array.isArray(english)) {
    bangla.forEach((item, index) => collect(english[index], item, jobs))
    return
  }

  if (typeof bangla !== 'object' || typeof english !== 'object') {
    return
  }

  Object.keys(bangla).forEach((key) => {
    const bn = bangla[key]
    const en = english[key]

    if (typeof bn === 'string' && typeof en === 'string' && en.trim() !== '') {
      jobs.push({
        source: en,
        set: (value) => {
          bangla[key] = value
        },
      })
      return
    }

    if (bn && en && typeof bn === 'object' && typeof en === 'object') {
      collect(en, bn, jobs)
    }
  })
}
