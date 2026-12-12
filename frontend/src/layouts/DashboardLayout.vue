<template>
  <div class="min-h-screen bg-[#fdfaf5] relative overflow-hidden font-sans">
    
    <div class="fixed inset-0 z-0 overflow-hidden pointer-events-none">
      <div class="absolute top-[-10%] left-[-10%] w-[70%] h-[70%] bg-primary-light/10 rounded-full blur-[120px] animate-blob"></div>
      <div class="absolute bottom-[-10%] right-[-10%] w-[60%] h-[60%] bg-gold/10 rounded-full blur-[120px] animate-blob animation-delay-2000"></div>
    </div>

    <div class="relative z-10 grid grid-cols-1 lg:grid-cols-[260px_1fr] grid-rows-[auto_1fr] min-h-screen p-4 pb-24 md:p-6 md:pb-24 lg:pb-6 gap-x-6 gap-y-4">
      
      <div class="grid grid-cols-[44px_1fr_44px] items-center py-2 lg:flex lg:justify-center">
        <router-link to="/dashboard" class="order-2 justify-self-center text-3xl font-[1000] italic tracking-tighter text-primary-light text-center lg:order-none">
          SABANA
        </router-link>
        <button
          type="button"
          class="order-1 justify-self-start lg:hidden w-11 h-11 flex items-center justify-center rounded-xl border-2 border-gold text-primary-light"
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

      <DashboardNavbar 
        ref="navbarRef"
        :loading="isSubmitting" 
        @logout="isLogoutModalOpen = true" 
      />

      <button
        v-if="sidebarOpen"
        type="button"
        aria-label="Tutup menu navigasi"
        class="fixed inset-0 z-40 bg-primary/40 backdrop-blur-sm lg:hidden"
        @click="toggleSidebar"
      />

      <div
        :class="[
          'fixed inset-y-0 left-0 z-50 w-80 max-w-[85vw] overflow-y-auto overscroll-contain bg-[#fdfaf5] p-4 shadow-2xl transition-transform duration-300 lg:static lg:z-auto lg:w-auto lg:max-w-none lg:overflow-visible lg:bg-transparent lg:p-0 lg:shadow-none lg:transition-none',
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
        <DashboardSidebar />
      </div>

      <main class="flex min-w-0 flex-col gap-4">
        <div class="flex-grow overflow-y-auto border-transparent p-3 sm:p-4 lg:rounded-[2.5rem] lg:border-white lg:bg-white/90 lg:p-8 lg:shadow-[0_20px_50px_rgba(45,106,79,0.08)] lg:backdrop-blur-2xl">
          <router-view />
        </div>
        
        <DashboardFooter />
      </main>

    </div>

    <MobileBottomNav />

    <IdleWarningToast :isWarning="isWarning" :remainingSeconds="remainingSeconds" />
    
    <LogoutModal 
      :show="isLogoutModalOpen" 
      @close="isLogoutModalOpen = false" 
      @confirm="onConfirmLogout" 
    />
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, provide } from 'vue';
import { XMarkIcon } from '@heroicons/vue/24/outline';
import DashboardNavbar from '../components/layout/DashboardNavbar.vue';
import DashboardSidebar from '../components/layout/DashboardSidebar.vue';
import MobileBottomNav from '../components/layout/MobileBottomNav.vue';
import DashboardFooter from '../components/layout/DashboardFooter.vue';
import LogoutModal from '../components/layout/LogoutModal.vue';
import IdleWarningToast from '../components/layout/IdleWarningToast.vue';
import { useAuth } from '../composables/useAuth';
import { useIdleTimeout } from '../composables/useIdleTimeout';
import { useSidebarState } from '../composables/useSidebarState';
import api from '../api/axios';

// ===== COMPOSABLES =====
const isLogoutModalOpen = ref(false);
const { sidebarOpen, toggleSidebar } = useSidebarState();
const { isSubmitting, handleLogout } = useAuth();
const navbarRef = ref<InstanceType<typeof DashboardNavbar>>();

// Idle timeout 30 menit + warning 60 detik
const { isWarning, remainingSeconds } = useIdleTimeout(async () => {
  await handleLogout();
}, {
  timeoutMinutes: 30,
  enableWarning: true,
  debug: import.meta.env.DEV,
});

// ===== FETCH PROFILE =====
onMounted(async () => {
  try {
    const response = await api.get('/citizen/profile');
    const fullName = response.data?.data?.full_name || 'Warga';
    navbarRef.value?.setFirstName(fullName.split(' ')[0]);
  } catch {
    // Biarkan default 'Warga'
  }
});

// ===== PROVIDE: Update nama di header =====
const updateFirstName = (name: string): void => {
  navbarRef.value?.setFirstName(name.split(' ')[0]);
};
provide('updateFirstName', updateFirstName);

// ===== LOGOUT =====
const onConfirmLogout = async (): Promise<void> => {
  isLogoutModalOpen.value = false;
  await handleLogout();
};
</script>

<style scoped>
@keyframes blob {
  0% { transform: translate(0px, 0px) scale(1); }
  33% { transform: translate(30px, -50px) scale(1.1); }
  66% { transform: translate(-20px, 20px) scale(0.9); }
  100% { transform: translate(0px, 0px) scale(1); }
}
.animate-blob { animation: blob 15s infinite alternate ease-in-out; }
.animation-delay-2000 { animation-delay: 2s; }
</style>