<template>
  <nav
    aria-label="Navigasi utama mobile admin"
    class="fixed inset-x-0 bottom-0 z-40 grid grid-cols-5 border-t border-sand bg-white/95 px-2 pt-2 pb-[max(0.5rem,env(safe-area-inset-bottom))] shadow-[0_-8px_24px_rgba(27,67,50,0.08)] backdrop-blur-xl lg:hidden"
  >
    <router-link
      v-for="item in items"
      :key="item.name"
      :to="{ name: item.name }"
      :aria-current="isActive(item.name) ? 'page' : undefined"
      :class="itemClass(item.name)"
    >
      <component :is="item.icon" class="h-6 w-6" aria-hidden="true" />
      <span>{{ item.label }}</span>
    </router-link>
    <button
      type="button"
      :aria-expanded="sidebarOpen"
      aria-label="Menu: buka atau tutup menu navigasi"
      :class="itemClass('')"
      @click="toggleSidebar"
    >
      <Bars3Icon class="h-6 w-6" aria-hidden="true" />
      <span>Menu</span>
    </button>
  </nav>
</template>

<script setup lang="ts">
import { useRoute } from 'vue-router'
import {
  BanknotesIcon,
  Bars3Icon,
  ClipboardDocumentCheckIcon,
  DocumentChartBarIcon,
  Squares2X2Icon,
} from '@heroicons/vue/24/outline'
import { useSidebarState } from '../../../composables/useSidebarState'

const route = useRoute()
const { sidebarOpen, toggleSidebar } = useSidebarState()

const items = [
  { label: 'Beranda', name: 'admin.dashboard', icon: Squares2X2Icon },
  { label: 'Verifikasi', name: 'admin.verifications', icon: ClipboardDocumentCheckIcon },
  { label: 'Penyaluran', name: 'admin.disbursements', icon: BanknotesIcon },
  { label: 'Laporan', name: 'admin.reports', icon: DocumentChartBarIcon },
]

const isActive = (name: string): boolean =>
  name !== '' && typeof route.name === 'string' && route.name.startsWith(name)

const itemClass = (name: string): string[] => [
  'flex min-h-11 flex-col items-center justify-center gap-1 rounded-2xl px-1 py-1.5 text-xs font-bold transition-colors',
  isActive(name) ? 'bg-primary/10 text-primary' : 'text-sage hover:text-primary',
]
</script>
