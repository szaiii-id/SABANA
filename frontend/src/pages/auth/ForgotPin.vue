<template>
  <AuthLayout maxWidth="md">
    
    <!-- Header -->
    <header class="text-center mb-10">
      <router-link :to="{ name: 'login' }" class="inline-block mb-4 transform hover:scale-105 transition-transform focus-visible:ring-2 focus-visible:ring-[#2D6A4F] focus-visible:ring-offset-2 rounded" aria-label="Kembali ke halaman utama">
        <span class="text-3xl font-[1000] italic tracking-tighter text-[#2D6A4F]">SABANA</span>
      </router-link>
      <h1 id="forgot-pin-heading" class="text-2xl font-[1000] text-gray-800 uppercase tracking-tight mb-2">Lupa PIN</h1>
      <p class="text-[10px] font-semibold text-gray-500 uppercase tracking-widest leading-relaxed">
        Kami akan mengirimkan PIN sementara ke WhatsApp Anda
      </p>
    </header>

    <form @submit.prevent="handleRequestOtp" class="space-y-6" novalidate aria-labelledby="forgot-pin-heading">
      
      <!-- Error Alert -->
      <Transition 
        enter-active-class="transition duration-200 ease-out" 
        enter-from-class="transform -translate-y-2 opacity-0" 
        enter-to-class="transform translate-y-0 opacity-100"
      >
        <aside v-if="safeError" class="p-4 rounded-2xl bg-red-50 text-red-700 text-[10px] font-black border border-red-100 uppercase tracking-wider leading-relaxed text-center" role="alert">
          {{ safeError }}
        </aside>
      </Transition>

      <!-- NIK Field -->
      <FormField 
        v-model="form.nik"
        label="NIK Terdaftar"
        type="numeric"
        :maxlength="16"
        :error="v$.nik.$error"
        :error-message="v$.nik.$errors[0]?.$message?.toString() || ''"
        @update:model-value="(val: string) => formatNumeric('nik', 16)"
        @blur="v$.nik.$touch()"
      />

      <!-- WhatsApp Field -->
      <FormField 
        v-model="form.whatsapp_number"
        label="No WhatsApp (Aktif)"
        type="tel"
        :maxlength="15"
        :error="v$.whatsapp_number.$error"
        :error-message="v$.whatsapp_number.$errors[0]?.$message?.toString() || ''"
        @update:model-value="(val: string) => formatNumeric('whatsapp_number', 15)"
        @blur="v$.whatsapp_number.$touch()"
      />

      <!-- Submit Button -->
      <button 
        :disabled="isSubmitting" 
        type="submit" 
        :class="[
          'w-full py-5 bg-[#2D6A4F] text-white rounded-2xl font-black uppercase tracking-widest text-xs transition-all duration-300 flex items-center justify-center',
          'hover:bg-[#1b4332] hover:shadow-lg hover:shadow-[#2D6A4F]/20 hover:-translate-y-0.5',
          'active:scale-[0.98] active:shadow-md active:translate-y-0',
          'focus-visible:ring-2 focus-visible:ring-[#2D6A4F] focus-visible:ring-offset-2 focus:outline-none',
          isSubmitting ? 'opacity-70 cursor-not-allowed' : 'opacity-100 cursor-pointer'
        ]"
      >
        <svg 
          v-if="isSubmitting" 
          class="animate-spin -ml-1 mr-3 h-5 w-5 text-white" 
          xmlns="http://www.w3.org/2000/svg" 
          fill="none" 
          viewBox="0 0 24 24"
          aria-hidden="true"
        >
          <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
          <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
        </svg>
        {{ isSubmitting ? 'MENGIRIM...' : 'KIRIM PIN SEMENTARA' }}
      </button>
    </form>

    <!-- Footer Link -->
    <footer class="mt-8 text-center pt-6 border-t border-gray-100">
      <router-link 
        :to="{ name: 'login' }" 
        class="text-[10px] font-bold text-gray-400 hover:text-[#D4A373] uppercase tracking-widest transition-colors focus-visible:ring-2 focus-visible:ring-[#D4A373] focus-visible:ring-offset-2 rounded"
      >
        Kembali ke Login
      </router-link>
    </footer>

  </AuthLayout>
</template>

<script setup lang="ts">
import { ref, computed } from 'vue';
import { useRouter } from 'vue-router';
import { useVuelidate } from '@vuelidate/core';
import { required, helpers } from '@vuelidate/validators';
import { useForgotPin } from '../../composables/useForgotPin';
import { getSafeErrorMessage } from '../../utils/errorHandler';
import AuthLayout from '../../layouts/AuthLayout.vue';
import FormField from '../../components/auth/FormField.vue';

const router = useRouter();
const { isSubmitting, errorMessage, sendOtp } = useForgotPin();
const form = ref({ nik: '', whatsapp_number: '' });

const safeError = computed(() => getSafeErrorMessage(errorMessage.value));
const rules = {
  nik: { required: helpers.withMessage('NIK wajib diisi', required), length: helpers.withMessage('Harus 16 digit', (val: string) => val.length === 16) },
  whatsapp_number: { required: helpers.withMessage('No WhatsApp wajib diisi', required) }
};
const v$ = useVuelidate(rules, form);

const formatNumeric = (field: 'nik' | 'whatsapp_number', maxLength: number) => {
  form.value[field] = form.value[field].replace(/\D/g, '').substring(0, maxLength);
  if (errorMessage.value) errorMessage.value = ''; 
};

const handleRequestOtp = async () => {
  if (!(await v$.value.$validate())) return;
  const result = await sendOtp(form.value);
  if (result.success) {
    router.push({ name: 'reset-pin', query: { nik: form.value.nik, wa: form.value.whatsapp_number } });
  }
};
</script>