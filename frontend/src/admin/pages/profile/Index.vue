<template>
  <div class="flex flex-col h-full">
    <div class="mb-8">
      <h2 class="text-3xl font-black text-[#1B4332] tracking-tight">Profil Saya</h2>
      <p class="text-[#6B705C] font-medium mt-1 text-sm">Kelola informasi akun dan keamanan Anda.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
      
      <div class="bg-white border border-[#E8D5C4] rounded-3xl p-8 shadow-sm">
        <div class="flex items-center gap-4 mb-6">
          <div class="h-16 w-16 rounded-2xl bg-gradient-to-br from-[#1B4332] to-[#2D6A4F] flex items-center justify-center text-white font-black text-2xl shadow-lg shadow-[#1B4332]/20">
            {{ initial }}
          </div>
          <div>
            <h3 class="text-xl font-black text-[#1B4332]">{{ profile?.name }}</h3>
            <p class="text-sm text-gold-text font-bold uppercase tracking-wider">{{ formatRole(profile?.role) }}</p>
          </div>
        </div>

        <div class="space-y-4">
          <div class="flex justify-between items-center py-3 border-b border-[#E8D5C4]">
            <span class="text-xs font-bold text-[#6B705C] uppercase tracking-wider">NIP</span>
            <span class="text-sm font-bold text-[#1B4332]">{{ profile?.nip }}</span>
          </div>
          <div class="flex justify-between items-center py-3 border-b border-[#E8D5C4]">
            <span class="text-xs font-bold text-[#6B705C] uppercase tracking-wider">Nama</span>
            <span class="text-sm font-bold text-[#1B4332]">{{ profile?.name }}</span>
          </div>
          <div class="flex justify-between items-center py-3 border-b border-[#E8D5C4]">
            <span class="text-xs font-bold text-[#6B705C] uppercase tracking-wider">Level Akses</span>
            <span class="text-sm font-bold text-[#1B4332]">{{ formatRole(profile?.role) }}</span>
          </div>
          <div class="flex justify-between items-center py-3">
            <span class="text-xs font-bold text-[#6B705C] uppercase tracking-wider">Wilayah</span>
            <span class="text-sm font-bold text-[#1B4332] text-right">
              {{ wilayah || 'Seluruh Kalimantan Selatan' }}
            </span>
          </div>
        </div>

        <button @click="isEditModalOpen = true" class="mt-6 w-full px-5 py-3 bg-[#FAF6F0] border border-[#E8D5C4] text-[#1B4332] font-bold rounded-xl hover:bg-[#1B4332] hover:text-white transition-all duration-300">
          Edit Profil
        </button>
      </div>

      <div class="bg-white border border-[#E8D5C4] rounded-3xl p-8 shadow-sm">
        <h3 class="text-xl font-black text-[#1B4332] mb-4">Keamanan</h3>
        <p class="text-sm text-[#6B705C] mb-6">Ganti password secara berkala untuk menjaga keamanan akun Anda.</p>
        
        <div class="flex items-center justify-between py-3 border-b border-[#E8D5C4]">
          <span class="text-xs font-bold text-[#6B705C] uppercase tracking-wider">Password</span>
          <span class="text-sm font-bold text-[#1B4332]">••••••••</span>
        </div>
        <div class="flex items-center justify-between py-3">
          <span class="text-xs font-bold text-[#6B705C] uppercase tracking-wider">Login Terakhir</span>
          <span class="text-sm font-bold text-[#1B4332]">{{ profile?.last_login_at || '-' }}</span>
        </div>

        <button @click="isPasswordModalOpen = true" class="mt-6 w-full px-5 py-3 bg-[#FFF3E0] border border-[#FFB74D] text-[#E65100] font-bold rounded-xl hover:bg-[#FFB74D] hover:text-white transition-all duration-300">
          Ganti Password
        </button>

        <div class="mt-8 pt-6 border-t border-[#E8D5C4]">
          <h4 class="text-sm font-black text-[#1B4332] uppercase tracking-wider mb-2">Autentikasi Dua Faktor</h4>
          <div class="flex items-center justify-between py-3">
            <span class="text-xs font-bold text-[#6B705C] uppercase tracking-wider">Status</span>
            <span class="text-sm font-bold" :class="mfaEnrolled ? 'text-[#1B4332]' : 'text-[#E65100]'">
              {{ mfaEnrolled ? 'Aktif' : 'Belum Aktif' }}
            </span>
          </div>
          <p class="text-sm text-[#6B705C] mb-4">
            {{ mfaEnrolled
              ? 'Login Anda selalu meminta kode dari aplikasi autentikator.'
              : 'Aktifkan untuk menambah lapisan keamanan pada akun admin Anda.' }}
          </p>

          <template v-if="!mfaEnrolled && !enrollmentSecret">
            <button @click="startMfa" :disabled="mfaBusy" class="w-full px-5 py-3 bg-[#FAF6F0] border border-[#E8D5C4] text-[#1B4332] font-bold rounded-xl hover:bg-[#1B4332] hover:text-white transition-all duration-300 disabled:opacity-60">
              Aktifkan MFA
            </button>
          </template>

          <form v-else-if="!mfaEnrolled" @submit.prevent="confirmMfa" class="space-y-3">
            <p class="text-xs font-mono break-all px-3 py-2 rounded-lg bg-[#FAF6F0] border border-[#E8D5C4] select-all">{{ enrollmentSecret }}</p>
            <label class="block text-xs font-bold text-[#6B705C] uppercase tracking-wider" for="profile-mfa-code">Kode Autentikator</label>
            <input id="profile-mfa-code" v-model="mfaCode" autocomplete="one-time-code" placeholder="Kode 6 digit" class="w-full px-4 py-3 border border-[#E8D5C4] rounded-xl font-bold focus:border-[#1B4332] focus:ring-4 focus:ring-[#1B4332]/10 outline-none" />
            <button type="submit" :disabled="mfaBusy || !mfaCode.trim()" class="w-full px-5 py-3 bg-[#1B4332] text-white font-bold rounded-xl hover:bg-[#2D6A4F] transition-all disabled:opacity-60">
              Konfirmasi dan Aktifkan
            </button>
          </form>

          <ul v-if="recoveryCodes.length" class="mt-4 grid grid-cols-2 gap-2" aria-label="Kode pemulihan baru">
            <li v-for="code in recoveryCodes" :key="code" class="px-3 py-2 rounded-lg bg-[#FAF6F0] border border-[#E8D5C4] font-mono text-sm font-bold text-[#1B4332] text-center select-all">{{ code }}</li>
          </ul>
          <p v-if="recoveryCodes.length" class="mt-2 text-xs font-semibold text-[#E65100]">Simpan kode pemulihan ini sekarang — tidak akan ditampilkan lagi.</p>

          <form v-if="mfaEnrolled" @submit.prevent="disableMfa" class="mt-4 space-y-3">
            <label class="block text-xs font-bold text-[#6B705C] uppercase tracking-wider" for="profile-mfa-password">Kata Sandi</label>
            <input id="profile-mfa-password" v-model="disablePassword" type="password" autocomplete="current-password" class="w-full px-4 py-3 border border-[#E8D5C4] rounded-xl font-bold focus:border-[#1B4332] focus:ring-4 focus:ring-[#1B4332]/10 outline-none" />
            <label class="block text-xs font-bold text-[#6B705C] uppercase tracking-wider" for="profile-mfa-disable-code">Kode Autentikator</label>
            <input id="profile-mfa-disable-code" v-model="disableCode" autocomplete="one-time-code" placeholder="Kode 6 digit atau kode pemulihan" class="w-full px-4 py-3 border border-[#E8D5C4] rounded-xl font-bold focus:border-[#1B4332] focus:ring-4 focus:ring-[#1B4332]/10 outline-none" />
            <button type="submit" :disabled="mfaBusy || !disablePassword || !disableCode.trim()" class="w-full px-5 py-3 bg-white border border-red-300 text-red-600 font-bold rounded-xl hover:bg-red-600 hover:text-white transition-all disabled:opacity-60">
              Nonaktifkan MFA
            </button>
          </form>
        </div>
      </div>

    </div>

    <EditProfileModal :open="isEditModalOpen" :nip="profile?.nip || ''" :name="profile?.name || ''" :submitting="isSubmitting" :errorMessage="errorMessage" @close="isEditModalOpen = false" @save="handleUpdateProfile" />
    
    <ChangePasswordModal :open="isPasswordModalOpen" :submitting="isSubmitting" :errorMessage="errorMessage" @close="isPasswordModalOpen = false" @save="handleUpdatePassword" />

    <SuccessModal :show="showSuccessModal" :message="successModalMessage" @close="showSuccessModal = false" />

  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted } from 'vue';
import EditProfileModal from '../../components/profile/EditProfileModal.vue';
import ChangePasswordModal from '../../components/profile/ChangePasswordModal.vue';
import SuccessModal from '../../components/common/SuccessModal.vue';
import { useProfile } from '../../composables/useProfile';
import AuthService from '../../services/AuthService';
import type { AdminUser } from '../../types/auth';

const { isSubmitting, errorMessage, updateProfile, updatePassword } = useProfile();

const profile = ref<AdminUser | null>(null);
const isEditModalOpen = ref(false);
const isPasswordModalOpen = ref(false);
const showSuccessModal = ref(false);
const successModalMessage = ref('');

const initial = computed(() => profile.value?.name?.charAt(0).toUpperCase() || 'A');

// MFA state comes from the stored session admin (AdminResource now carries
// mfa_enrolled); no extra request is needed just to render the profile.
const mfaEnrolled = ref(false);
const mfaBusy = ref(false);
const mfaCode = ref('');
const enrollmentSecret = ref('');
const recoveryCodes = ref<string[]>([]);
const disablePassword = ref('');
const disableCode = ref('');

const mfaError = (error: unknown): string => {
  const err = error as { response?: { data?: { message?: string; errors?: Record<string, string[]> } }; message?: string };
  const fieldError = err.response?.data?.errors ? Object.values(err.response.data.errors).flat()[0] : undefined;
  return fieldError || err.response?.data?.message || err.message || 'Terjadi kesalahan. Coba lagi.';
};

const startMfa = async () => {
  mfaBusy.value = true;
  try {
    const data = await AuthService.startMfaEnrollment(null);
    enrollmentSecret.value = (data?.data || data)?.secret || '';
  } catch (error) {
    showSuccessMessage(mfaError(error));
  } finally {
    mfaBusy.value = false;
  }
};

const confirmMfa = async () => {
  mfaBusy.value = true;
  try {
    const data = await AuthService.confirmMfaEnrollment(null, mfaCode.value.trim());
    const payload = data?.data || data;
    recoveryCodes.value = payload?.recovery_codes || [];
    mfaEnrolled.value = true;
    enrollmentSecret.value = '';
    mfaCode.value = '';
    if (profile.value) profile.value = { ...profile.value, mfa_enrolled: true };
    showSuccessMessage('Autentikasi dua faktor berhasil diaktifkan.');
  } catch (error) {
    showSuccessMessage(mfaError(error));
  } finally {
    mfaBusy.value = false;
  }
};

const disableMfa = async () => {
  mfaBusy.value = true;
  try {
    await AuthService.disableMfa(disablePassword.value, disableCode.value.trim());
    mfaEnrolled.value = false;
    disablePassword.value = '';
    disableCode.value = '';
    recoveryCodes.value = [];
    if (profile.value) profile.value = { ...profile.value, mfa_enrolled: false };
    showSuccessMessage('Autentikasi dua faktor dinonaktifkan.');
  } catch (error) {
    showSuccessMessage(mfaError(error));
  } finally {
    mfaBusy.value = false;
  }
};

const wilayah = computed(() => {
  const r = profile.value?.region;
  if (!r) return null;
  return r.village || r.district || r.regency || null;
});

const formatRole = (role?: string) => {
  const map: Record<string, string> = {
    super_admin: 'Super Admin',
    regency_admin: 'Admin Kabupaten',
    district_admin: 'Admin Kecamatan',
    village_officer: 'Petugas Desa'
  };
  return map[role || ''] || role || '';
};

const loadProfile = () => {
  const data = localStorage.getItem('admin_user');
  if (data) {
    profile.value = JSON.parse(data);
    mfaEnrolled.value = profile.value?.mfa_enrolled ?? false;
  }
};

const handleStorageChange = (e: StorageEvent) => {
  if (e.key === 'admin_user') {
    loadProfile();
  }
};

onMounted(() => {
  loadProfile();
  window.addEventListener('storage', handleStorageChange);
});

onUnmounted(() => {
  window.removeEventListener('storage', handleStorageChange);
});

const handleUpdateProfile = async (name: string) => {
  const result = await updateProfile(name);
  if (result.success) {
    isEditModalOpen.value = false;
    loadProfile();
    showSuccessMessage('Profil berhasil diperbarui.');
  }
};

const handleUpdatePassword = async (currentPassword: string, newPassword: string) => {
  const result = await updatePassword(currentPassword, newPassword);
  if (result.success) {
    isPasswordModalOpen.value = false;
    showSuccessMessage('Password berhasil diubah.');
  }
};

const showSuccessMessage = (message: string) => {
  successModalMessage.value = message;
  showSuccessModal.value = true;
};
</script>