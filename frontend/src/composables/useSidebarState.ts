import { ref, watch } from 'vue'
import { useRoute } from 'vue-router'

/**
 * Shared open/closed state for the responsive dashboard sidebar.
 * Both citizen and admin layouts use the same behaviour: toggle manually,
 * close automatically whenever the route changes.
 */
export function useSidebarState() {
  const sidebarOpen = ref(false)
  const route = useRoute()

  watch(() => route.fullPath, () => {
    sidebarOpen.value = false
  })

  const toggleSidebar = (): void => {
    sidebarOpen.value = !sidebarOpen.value
  }

  return { sidebarOpen, toggleSidebar }
}
