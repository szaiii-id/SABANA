<template>
  <AuthLayout maxWidth="md">
    
    <!-- Header -->
    <header class="text-center mb-10">
      <!-- Icon Lock dengan efek glass -->
      <div class="inline-flex items-center justify-center w-20 h-20 rounded-3xl bg-primary-light/10 border border-primary-light/20 backdrop-blur-sm mb-6 shadow-lg shadow-primary-light/5">
        <svg class="w-10 h-10 text-primary-light" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
        </svg>
      </div>
      
      <h1 id="reset-pin-heading" class="text-2xl font-[1000] text-gray-800 uppercase tracking-tight mb-3">Atur PIN Baru</h1>
      <p class="text-xs font-semibold text-gray-500 uppercase tracking-widest">Verifikasi OTP & Ubah PIN Keamanan</p>
    </header>

    <form @submit.prevent="handleReset" class="space-y-6" novalidate aria-labelledby="reset-pin-heading">
      
      <!-- Error Alert -->
      <Transition 
        enter-active-class="transition duration-200 ease-out" 
        enter-from-class="transform -translate-y-2 opacity-0" 
        enter-to-class="transform translate-y-0 opacity-100"
      >
        <aside v-if="safeError" class="p-4 rounded-2xl bg-red-50 text-red-700 text-xs font-black border border-red-100 uppercase text-center backdrop-blur-sm" role="alert">
          <span class="inline-flex items-center gap-2">
            <ExclamationTriangleIcon class="h-4 w-4 shrink-0" aria-hidden="true" /> {{ safeError }}
          </span>
        </aside>
      </Transition>

      <!-- OTP Field -->
      <div class="relative">
        <div class="absolute -top-3 left-4 z-10">
          <span class="px-2 py-0.5 bg-primary-light/10 text-primary-light text-xs font-black uppercase tracking-widest rounded-lg border border-primary-light/20 backdrop-blur-sm">
            Langkah 1
          </span>
        </div>
        <FormField 
          v-model="formData.otp"
          label="Kode OTP"
          type="numeric"
          :maxlength="6"
          input-class="text-center tracking-[1em] text-xl"
          label-color="text-primary-light"
          focus-color="focus:border-primary-light"
          @update:model-value="() => formatNumeric('otp', 6)"
        />
      </div>

      <!-- PIN Fields -->
      <div class="relative">
        <div class="absolute -top-3 left-4 z-10">
          <span class="px-2 py-0.5 bg-gold/10 text-gold-text text-xs font-black uppercase tracking-widest rounded-lg border border-gold/20 backdrop-blur-sm">
            Langkah 2
          </span>
        </div>
        <div class="grid grid-cols-1 gap-6 bg-white/50 backdrop-blur-sm rounded-3xl p-6 border border-gray-100 shadow-sm">
          <FormField 
            v-model="formData.new_pin"
            label="PIN Baru (6 Digit)"
            type="password"
            :maxlength="6"
            input-class="text-center tracking-[1em] text-xl"
            label-color="text-gold-text"
            focus-color="focus:border-gold"
            @update:model-value="() => formatNumeric('new_pin', 6)"
          />

          <div class="border-t border-dashed border-gray-200"></div>

          <FormField 
            v-model="formData.new_pin_confirmation"
            label="Konfirmasi PIN"
            type="password"
            :maxlength="6"
            input-class="text-center tracking-[1em] text-xl"
            label-color="text-gold-text"
            focus-color="focus:border-gold"
            @update:model-value="() => formatNumeric('new_pin_confirmation', 6)"
          />
        </div>
      </div>

      <!-- Submit Button -->
      <button 
        :disabled="isSubmitting" 
        type="submit" 
        :class="[
          'group relative w-full py-5 bg-primary-light text-white rounded-2xl font-black uppercase tracking-widest text-xs transition-all duration-500 flex items-center justify-center overflow-hidden',
          'hover:bg-[#1b4332] hover:shadow-xl hover:shadow-primary-light/30 hover:-translate-y-0.5',
          'active:scale-[0.98] active:shadow-md active:translate-y-0',
          'focus-visible:ring-2 focus-visible:ring-primary-light focus-visible:ring-offset-2 focus:outline-none',
          isSubmitting ? 'opacity-70 cursor-not-allowed' : 'opacity-100 cursor-pointer'
        ]"
      >
        <!-- Shimmer Effect -->
        <div class="absolute inset-0 -translate-x-full group-hover:translate-x-full transition-transform duration-1000 bg-gradient-to-r from-transparent via-white/10 to-transparent" aria-hidden="true"></div>
        
        <svg 
          v-if="isSubmitting" 
          class="animate-spin -ml-1 mr-3 h-5 w-5 text-white relative z-10" 
          xmlns="http://www.w3.org/2000/svg" 
          fill="none" 
          viewBox="0 0 24 24"
          aria-hidden="true"
        >
          <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
          <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
        </svg>
        <span class="relative z-10 flex items-center gap-2">
          {{ isSubmitting ? 'MEMPROSES...' : 'SIMPAN PIN BARU' }}
          <svg v-if="!isSubmitting" class="w-4 h-4 group-hover:translate-x-1 transition-transform duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="3">
            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
          </svg>
        </span>
      </button>

      <!-- Security Notice -->
      <p class="text-center text-xs font-bold text-gray-600 uppercase tracking-wider">
        <span class="inline-flex items-center gap-1">
          <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" /></svg>
          PIN Anda terenkripsi end-to-end
        </span>
      </p>
    </form>
    
    <SuccessModal :show="showSuccessModal" @confirm="handleSuccessConfirm" />
  </AuthLayout>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { ExclamationTriangleIcon } from '@heroicons/vue/24/outline';
import { useRoute, useRouter } from 'vue-router';
import { useForgotPin } from '../../composables/useForgotPin';
import { getSafeErrorMessage } from '../../utils/errorHandler';
import AuthLayout from '../../layouts/AuthLayout.vue';
import FormField from '../../components/auth/FormField.vue';
import SuccessModal from '../../components/auth/SuccessModal.vue';

// ===== TYPES =====
type NumericField = 'otp' | 'new_pin' | 'new_pin_confirmation';

// ===== COMPOSABLES =====
const route = useRoute();
const router = useRouter();
const { isSubmitting, errorMessage, executeReset } = useForgotPin();

// ===== STATE =====
const showSuccessModal = ref(false);
const formData = ref({
  nik: (route.query.nik as string) || '',
  whatsapp_number: (route.query.wa as string) || '',
  otp: '',
  new_pin: '',
  new_pin_confirmation: '',
});

// ===== COMPUTED =====
const safeError = computed(() => getSafeErrorMessage(errorMessage.value));

// ===== LIFECYCLE =====
onMounted(() => {
  if (!formData.value.nik) router.replace({ name: 'login' });
});

// ===== METHODS =====
const formatNumeric = (field: NumericField, maxLength: number): void => {
  formData.value[field] = formData.value[field].replace(/\D/g, '').substring(0, maxLength);
};

const handleReset = async (): Promise<void> => {
  const result = await executeReset(formData.value);
  if (result.success) showSuccessModal.value = true;
};

const handleSuccessConfirm = (): void => {
  showSuccessModal.value = false;
  router.push({ name: 'login' });
};
</script>