import { onBeforeUnmount, onMounted, ref, unref, watch, type MaybeRef } from 'vue'

/**
 * Horizontal scrolling shared by every carousel on the public site.
 *
 * The markup keeps the `data-scroll-target` / `data-scroll-direction`
 * contract the original static templates used, so one delegated click
 * handler on the page container drives every arrow.
 */
export function useCarousel() {
  function scrollBy(containerId: string, direction: 'left' | 'right'): void {
    const carousel = document.getElementById(containerId)

    if (!carousel) return

    const amount = Math.max(280, Math.round(carousel.clientWidth * 0.78))

    carousel.scrollBy({
      left: direction === 'left' ? -amount : amount,
      behavior: 'smooth',
    })
  }

  /**
   * Click handler for a container: any descendant carrying
   * `data-scroll-target` scrolls the matching carousel.
   */
  function handleClick(event: MouseEvent): void {
    const target = event.target as HTMLElement | null
    const trigger = target?.closest<HTMLElement>('[data-scroll-target]')

    if (!trigger) return

    scrollBy(
      trigger.dataset.scrollTarget ?? '',
      trigger.dataset.scrollDirection === 'left' ? 'left' : 'right',
    )
  }

  return { scrollBy, handleClick }
}

/**
 * Cycles an index on an interval — used by the hero to fade between
 * slides. The timer is cleared when the component unmounts.
 *
 * Watches `count` so a late-arriving slide list still starts rotating.
 * Pauses while the tab is hidden so returning to the page does not skip.
 */
export function useRotation(count: MaybeRef<number>, intervalMs = 6500) {
  const index = ref(0)

  let timer: number | undefined

  const total = (): number => {
    const value = Number(unref(count))

    return Number.isFinite(value) && value > 0 ? Math.floor(value) : 0
  }

  function stop(): void {
    if (timer !== undefined) {
      window.clearInterval(timer)
      timer = undefined
    }
  }

  function tick(): void {
    const n = total()

    if (n <= 1) {
      index.value = 0
      return
    }

    index.value = (index.value + 1) % n
  }

  function start(): void {
    stop()

    const n = total()

    if (n <= 1) {
      index.value = 0
      return
    }

    if (index.value >= n) {
      index.value = 0
    }

    timer = window.setInterval(() => {
      if (typeof document !== 'undefined' && document.hidden) {
        return
      }

      tick()
    }, intervalMs)
  }

  onMounted(start)
  watch(() => total(), start)
  onBeforeUnmount(stop)

  return { index }
}
