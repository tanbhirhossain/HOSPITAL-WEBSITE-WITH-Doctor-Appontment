import { usePage } from '@inertiajs/vue3'
import { computed, onMounted, watch } from 'vue'

/** Keep <html lang> and Hind Siliguri in sync with the visitor locale. */
export function useDocumentLocale() {
  const page = usePage()
  const locale = computed(() => page.props.locale || 'en')

  function apply(value) {
    if (typeof document === 'undefined') return
    document.documentElement.lang = value === 'bn' ? 'bn' : 'en'
    document.documentElement.classList.toggle('locale-bn', value === 'bn')
  }

  onMounted(() => apply(locale.value))
  watch(locale, apply)

  return { locale }
}
