import { ref, watch } from 'vue'
import { useRoute } from 'vue-router'

/**
 * Shared open/closed state for the responsive dashboard sidebar.
 * Both citizen and admin layouts use the same behaviour: toggle manually,
 * close automatically whenever the route changes.
 *
 * The ref lives at module scope so every consumer (layout, drawer close
 * button, mobile bottom nav) observes the same state.
 */
const sidebarOpen = ref(false)

export function useSidebarState() {
  const route = useRoute()

  watch(() => route.fullPath, () => {
    sidebarOpen.value = false
  })

  const toggleSidebar = (): void => {
    sidebarOpen.value = !sidebarOpen.value
  }

  return { sidebarOpen, toggleSidebar }
}
