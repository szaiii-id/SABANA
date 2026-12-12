<template>
  <header class="bg-white/95 backdrop-blur-xl border border-sand rounded-[3rem] shadow-[0_10px_30px_rgba(27,67,50,0.04)] px-4 py-3 sm:px-8 sm:py-4 flex justify-between items-center gap-3">
    
    <div class="flex min-w-0 items-center gap-3">
      <div class="w-1 h-8 shrink-0 bg-gradient-to-b from-primary to-gold rounded-full"></div>
      <div class="min-w-0">
        <p class="text-xs font-black text-gold-text uppercase tracking-[0.2em]">Workspace</p>
        <p class="truncate text-sm font-bold text-primary">{{ currentRouteName }}</p>
      </div>
    </div>

    <div class="flex min-w-0 items-center gap-3 sm:gap-6">
      <div class="hidden min-w-0 text-right min-[520px]:block">
        <p class="truncate text-sm font-bold text-primary leading-tight">{{ adminInfo.name }}</p>
        <p class="truncate text-xs font-bold text-gold-text uppercase tracking-wider">{{ adminInfo.roleLabel }}</p>
      </div>
      
      <div class="relative">
        <div class="h-11 w-11 rounded-2xl bg-gradient-to-br from-primary to-primary-light flex items-center justify-center text-white font-black text-lg shadow-lg shadow-primary/20 border-2 border-white">
          {{ adminInfo.initial }}
        </div>
        <div class="absolute -bottom-0.5 -right-0.5 w-3.5 h-3.5 bg-green-500 border-2 border-white rounded-full"></div>
      </div>

      <div class="hidden h-10 w-px bg-gradient-to-b from-transparent via-sand to-transparent sm:block"></div>

      <button
        type="button"
        aria-label="Keluar"
        title="Keluar"
        @click="$emit('logout')"
        :disabled="loading"
        class="flex min-h-11 items-center gap-3 px-3 py-2.5 sm:px-5 text-sm font-bold text-sage bg-cream rounded-2xl hover:bg-red-50 hover:text-red-600 transition-all duration-300 disabled:opacity-50 border border-sand hover:border-red-200 group"
      >
        <svg class="w-4 h-4 group-hover:scale-110 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
        </svg>
        <span class="hidden sm:inline">{{ loading ? 'Keluar…' : 'Keluar' }}</span>
      </button>
    </div>
  </header>
</template>

<script setup lang="ts">
import { session } from '../../../lib/session';
import { ref, onMounted, onUnmounted, computed } from 'vue';
import { useRoute } from 'vue-router';

defineProps<{
  loading?: boolean;
}>();

defineEmits(['logout']);

const route = useRoute();

const adminInfo = ref<{ name: string; initial: string; roleLabel: string }>({
  name: 'Administrator',
  initial: 'A',
  roleLabel: 'Pegawai',
});

const parseAdminInfo = () => {
  try {
    const data = session.getAdminUser();
    
    const name = data?.name || 'Administrator';
    const role = data?.role || 'village_officer';
    
    const roleMap: Record<string, string> = {
      'super_admin': 'Super Admin',
      'regency_admin': 'Admin Kabupaten',
      'district_admin': 'Admin Kecamatan',
      'village_officer': 'Petugas Desa'
    };
    
    adminInfo.value = {
      name,
      initial: name.charAt(0).toUpperCase(),
      roleLabel: roleMap[role] || 'Pegawai',
    };
  } catch {
    adminInfo.value = { name: 'Administrator', initial: 'A', roleLabel: 'Pegawai' };
  }
};

const handleStorageChange = (e: StorageEvent) => {
  if (e.key === 'admin_user') {
    parseAdminInfo();
  }
};

const handleProfileUpdated = () => {
  parseAdminInfo();
};

onMounted(() => {
  parseAdminInfo();
  window.addEventListener('storage', handleStorageChange);
  window.addEventListener('admin-profile-updated', handleProfileUpdated);
});

onUnmounted(() => {
  window.removeEventListener('storage', handleStorageChange);
  window.removeEventListener('admin-profile-updated', handleProfileUpdated);
});

const ROUTE_LABELS: Record<string, string> = {
  'admin.dashboard': 'Dashboard',
  'admin.spk': 'SPK',
  'admin.programs': 'Program',
  'admin.verifications': 'Verifikasi',
  'admin.verifications.detail': 'Detail Verifikasi',
  'admin.citizen-registration': 'Pendaftaran Warga',
  'admin.citizen-registration.detail': 'Detail Warga',
  'admin.citizen-assistance': 'Ajukan Bantuan',
  'admin.disbursements': 'Penyaluran',
  'admin.evaluations': 'Evaluasi',
  'admin.activity-logs': 'Log Aktivitas',
  'admin.reports': 'Laporan',
  'admin.accounts': 'Kelola Akun',
  'admin.profile': 'Profil',
  'admin.login': 'Login',
};

const currentRouteName = computed(() => {
  if (typeof route.name !== 'string') return 'Dashboard';
  return ROUTE_LABELS[route.name] ?? route.name.split('.').pop()?.toUpperCase() ?? 'Dashboard';
});
</script>