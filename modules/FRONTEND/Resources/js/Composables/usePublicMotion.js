import { onBeforeUnmount, onMounted } from 'vue'
import { router } from '@inertiajs/vue3'

/**
 * Clean public motion. Rest-state layout stays dump.
 *
 * Wheel scrolling stays native (no Lenis). In-page hash links ease to
 * the target and cancel if the visitor takes the wheel. Content is
 * visible immediately — no reveal-hide, no kenburns.
 */
export function usePublicMotion() {
  let stopStart = null
  let stopFinish = null
  let rafId = 0
  let cancelScroll = null

  function headerOffset() {
    const header = document.querySelector('header')
    return header ? Math.round(header.getBoundingClientRect().height) : 80
  }

  function stopAnimatedScroll() {
    if (rafId) {
      cancelAnimationFrame(rafId)
      rafId = 0
    }
    if (cancelScroll) {
      window.removeEventListener('wheel', cancelScroll)
      window.removeEventListener('touchstart', cancelScroll)
      cancelScroll = null
    }
  }

  function easeOutCubic(t) {
    return 1 - (1 - t) ** 3
  }

  function scrollToEl(el) {
    if (!el) return
    stopAnimatedScroll()

    const target = Math.max(0, window.scrollY + el.getBoundingClientRect().top - headerOffset() - 8)
    const start = window.scrollY
    const distance = target - start
    if (Math.abs(distance) < 2) return

    const duration = Math.min(720, Math.max(380, Math.abs(distance) * 0.42))
    let started = 0

    cancelScroll = () => stopAnimatedScroll()
    window.addEventListener('wheel', cancelScroll, { passive: true })
    window.addEventListener('touchstart', cancelScroll, { passive: true })

    const tick = (now) => {
      if (!started) started = now
      const t = Math.min(1, (now - started) / duration)
      window.scrollTo(0, start + distance * easeOutCubic(t))
      if (t < 1) {
        rafId = requestAnimationFrame(tick)
        return
      }
      stopAnimatedScroll()
    }

    rafId = requestAnimationFrame(tick)
  }

  function scrollToHash() {
    const hash = window.location.hash
    if (!hash || hash.length < 2) return false
    const el = document.getElementById(decodeURIComponent(hash.slice(1)))
    if (!el) return false
    scrollToEl(el)
    return true
  }

  function onDocumentClick(event) {
    if (event.defaultPrevented) return
    if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return
    const link = event.target?.closest?.('a[href]')
    if (!link || link.hasAttribute('download') || link.target === '_blank') return

    let url
    try {
      url = new URL(link.getAttribute('href'), window.location.href)
    } catch {
      return
    }
    if (url.origin !== window.location.origin) return
    if (!url.hash || url.hash === '#') return
    if (url.pathname !== window.location.pathname) return

    const el = document.getElementById(decodeURIComponent(url.hash.slice(1)))
    if (!el) return
    event.preventDefault()
    history.pushState(null, '', url.hash)
    scrollToEl(el)
  }

  onMounted(() => {
    document.documentElement.classList.add('js', 'page-ready', 'amz-motion')
    document.documentElement.classList.remove('lenis', 'lenis-smooth')
    document.addEventListener('click', onDocumentClick, true)
    window.setTimeout(scrollToHash, 60)
    stopStart = router.on('start', () => {
      document.documentElement.classList.remove('inertia-nav')
      stopAnimatedScroll()
    })
    stopFinish = router.on('finish', () => {
      document.documentElement.classList.remove('inertia-nav')
      window.setTimeout(scrollToHash, 60)
    })
  })

  onBeforeUnmount(() => {
    document.removeEventListener('click', onDocumentClick, true)
    stopAnimatedScroll()
    stopStart?.()
    stopFinish?.()
  })
}
