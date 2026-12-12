<template>
  <nav
    aria-label="Navigasi utama mobile"
    class="fixed inset-x-0 bottom-0 z-40 grid grid-cols-5 border-t border-sand bg-white/95 px-2 pt-2 pb-[max(0.5rem,env(safe-area-inset-bottom))] shadow-[0_-8px_24px_rgba(27,67,50,0.08)] backdrop-blur-xl lg:hidden"
  >
    <router-link
      v-for="item in items"
      :key="item.path"
      :to="item.path"
      :aria-current="isActive(item.path) ? 'page' : undefined"
      :class="itemClass(item.path)"
    >
      <component :is="item.icon" class="h-6 w-6" aria-hidden="true" />
      <span>{{ item.label }}</span>
    </router-link>
    <button
      type="button"
      :aria-expanded="sidebarOpen"
      aria-label="Lainnya: buka atau tutup menu navigasi"
      :class="itemClass('')"
      @click="toggleSidebar"
    >
      <Bars3Icon class="h-6 w-6" aria-hidden="true" />
      <span>Lainnya</span>
    </button>
  </nav>
</template>

<script setup lang="ts">
import { useRoute } from 'vue-router'
import {
  Bars3Icon,
  ChatBubbleBottomCenterTextIcon,
  ClipboardDocumentListIcon,
  DocumentPlusIcon,
  Squares2X2Icon,
} from '@heroicons/vue/24/outline'
import { useSidebarState } from '../../composables/useSidebarState'

const route = useRoute()
const { sidebarOpen, toggleSidebar } = useSidebarState()

const items = [
  { label: 'Beranda', path: '/dashboard', icon: Squares2X2Icon },
  { label: 'Ajukan', path: '/assistance', icon: DocumentPlusIcon },
  { label: 'Riwayat', path: '/history', icon: ClipboardDocumentListIcon },
  { label: 'Lapor', path: '/report', icon: ChatBubbleBottomCenterTextIcon },
]

const isActive = (path: string): boolean =>
  path !== '' && (route.path === path || (path !== '/dashboard' && route.path.startsWith(`${path}/`)))

const itemClass = (path: string): string[] => [
  'flex min-h-11 flex-col items-center justify-center gap-1 rounded-2xl px-1 py-1.5 text-xs font-bold transition-colors',
  isActive(path) ? 'bg-primary/10 text-primary' : 'text-sage hover:text-primary',
]
</script>
