<template>
  <div class="min-h-screen bg-cream relative overflow-hidden font-sans">
    
    <div class="fixed inset-0 z-0 overflow-hidden pointer-events-none">
      <div class="absolute top-[-5%] right-[-5%] w-[50%] h-[60%] bg-primary/5 rounded-full blur-[150px] animate-blob"></div>
      <div class="absolute bottom-[-10%] left-[-5%] w-[45%] h-[55%] bg-gold/8 rounded-full blur-[130px] animate-blob animation-delay-2000"></div>
      <div class="absolute top-[40%] left-[30%] w-[40%] h-[40%] bg-primary-light/4 rounded-full blur-[100px] animate-blob animation-delay-4000"></div>
    </div>

    <div class="relative z-10 min-h-screen p-2 pb-24 md:p-3 md:pb-24 lg:pb-3 flex flex-col gap-3">

      <!-- Top Row: Logo + Navbar -->
      <div class="grid grid-cols-1 lg:grid-cols-[260px_1fr] gap-3 flex-shrink-0">
        <div class="grid grid-cols-[44px_1fr_44px] items-center lg:flex lg:justify-center">
        <router-link :to="{ name: 'admin.dashboard' }" class="order-2 flex items-center justify-center justify-self-center lg:order-none">
          <div class="text-center leading-none">
            <h1 class="text-3xl font-black italic tracking-tight text-primary">SABANA</h1>
            <span class="block text-xs font-bold not-italic tracking-[0.2em] text-gold-text mt-1 uppercase">Center</span>
            <div class="mt-2 w-10 h-1 bg-gradient-to-r from-primary to-gold rounded-full mx-auto"></div>
          </div>
        </router-link>
        <button
          type="button"
          class="order-1 justify-self-start lg:hidden w-11 h-11 flex items-center justify-center rounded-xl border-2 border-gold text-primary"
          :aria-expanded="sidebarOpen"
          aria-label="Buka atau tutup menu navigasi"
          @click="toggleSidebar"
        >
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
          </svg>
        </button>
        <span class="order-3 w-11 justify-self-end lg:hidden" aria-hidden="true" />
        </div>
        <AdminNavbar :loading="isSubmitting" @logout="isLogoutModalOpen = true" />
      </div>

      <!-- Bottom Row: Sidebar + Content -->
      <div class="grid grid-cols-1 lg:grid-cols-[260px_1fr] gap-3 flex-1 min-h-0">
        <button
          v-if="sidebarOpen"
          type="button"
          aria-label="Tutup menu navigasi"
          class="fixed inset-0 z-40 bg-primary/40 backdrop-blur-sm lg:hidden"
          @click="toggleSidebar"
        />

        <div
          :class="[
            'fixed inset-y-0 left-0 z-50 w-80 max-w-[85vw] overflow-y-auto overscroll-contain bg-cream p-3 shadow-2xl transition-transform duration-300 lg:static lg:z-auto lg:w-auto lg:max-w-none lg:overflow-visible lg:bg-transparent lg:p-0 lg:shadow-none lg:transition-none',
            sidebarOpen ? 'translate-x-0' : '-translate-x-full invisible lg:visible lg:translate-x-0',
          ]"
        >
          <div class="flex items-center justify-between pb-2 lg:hidden">
            <span class="text-xs font-black uppercase tracking-widest text-primary">Menu</span>
            <button
              type="button"
              aria-label="Tutup menu navigasi"
              class="flex min-h-11 min-w-11 items-center justify-center rounded-xl border-2 border-gold text-primary"
              @click="toggleSidebar"
            >
              <XMarkIcon class="h-6 w-6" aria-hidden="true" />
            </button>
          </div>
          <AdminSidebar />
        </div>
        <main class="flex min-w-0 flex-col gap-3 min-h-0">
          <div class="flex-1 overflow-y-auto border-transparent p-2 sm:p-3 lg:rounded-[2rem] lg:border-sand lg:bg-white/95 lg:shadow-[0_20px_50px_rgba(27,67,50,0.05)] lg:backdrop-blur-xl">
            <router-view />
          </div>
          <AdminFooter class="flex-shrink-0" />
        </main>
      </div>

    </div>

    <AdminMobileBottomNav />

    <IdleWarningToast :isWarning="isWarning" :remainingSeconds="remainingSeconds" />
    <LogoutModal :show="isLogoutModalOpen" @close="isLogoutModalOpen = false" @confirm="onConfirmLogout" />

  </div>
</template>

<script setup lang="ts">
import { ref } from 'vue';
import { XMarkIcon } from '@heroicons/vue/24/outline';
import AdminNavbar from '../components/layout/AdminNavbar.vue';
import AdminSidebar from '../components/layout/AdminSidebar.vue';
import AdminMobileBottomNav from '../components/layout/AdminMobileBottomNav.vue';
import AdminFooter from '../components/layout/AdminFooter.vue';
import LogoutModal from '../components/layout/LogoutModal.vue';
import IdleWarningToast from '../components/layout/IdleWarningToast.vue';
import { useAuth } from '../composables/useAuth';
import { useIdleTimeout } from '../composables/useIdleTimeout';
import { useSidebarState } from '../../composables/useSidebarState';

const { isSubmitting, handleLogout } = useAuth();
const isLogoutModalOpen = ref(false);
const { sidebarOpen, toggleSidebar } = useSidebarState();

const { isWarning, remainingSeconds } = useIdleTimeout(async () => {
  await handleLogout();
}, {
  timeoutMinutes: 30,
  enableWarning: true,
  debug: import.meta.env.DEV
});

const onConfirmLogout = async () => {
  isLogoutModalOpen.value = false;
  isSubmitting.value = true;
  try {
    await handleLogout();
  } catch (error) {
    console.error('Logout failed:', error);
  } finally {
    isSubmitting.value = false;
  }
};
</script>

<style scoped>
@keyframes blob {
  0% { transform: translate(0px, 0px) scale(1); }
  33% { transform: translate(30px, -50px) scale(1.08); }
  66% { transform: translate(-20px, 20px) scale(0.95); }
  100% { transform: translate(0px, 0px) scale(1); }
}
.animate-blob { animation: blob 18s infinite alternate cubic-bezier(0.4, 0, 0.2, 1); }
.animation-delay-2000 { animation-delay: 2s; }
.animation-delay-4000 { animation-delay: 4s; }
</style>