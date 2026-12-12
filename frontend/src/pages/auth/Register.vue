<template>
  <AuthLayout maxWidth="xl" :extraPadding="true">
    
    <!-- Header -->
    <header class="text-center mb-10">
      <router-link to="/" class="inline-block mb-4" aria-label="SABANA — Kembali ke halaman utama">
        <span class="text-3xl font-black italic tracking-tighter text-primary-light">SABANA</span>
      </router-link>
      <h1 id="form-heading" class="text-2xl font-[1000] text-gray-800 uppercase tracking-tight mb-2">
        {{ isEditMode ? 'Perbaiki Nomor WhatsApp' : 'Registrasi Warga' }}
      </h1>
      <p class="text-sm font-bold text-gray-500">
        {{ isEditMode ? 'Perbaiki nomor WhatsApp yang salah.' : 'Gunakan data kependudukan yang valid.' }}
      </p>
    </header>

    <!-- Edit Mode Alert -->
    <Transition 
      enter-active-class="transition duration-300 ease-out" 
      enter-from-class="transform -translate-y-2 opacity-0" 
      enter-to-class="transform translate-y-0 opacity-100"
    >
      <aside v-if="isEditMode" class="mb-6 p-4 bg-amber-50 border border-amber-200 rounded-2xl flex items-start gap-3" role="alert" aria-labelledby="edit-alert-heading">
        <PencilSquareIcon class="mt-0.5 h-5 w-5 shrink-0 text-amber-600" aria-hidden="true" />
        <div>
          <h3 id="edit-alert-heading" class="text-xs font-black text-amber-800 uppercase tracking-widest mb-1">Perbaiki Nomor WhatsApp</h3>
          <p class="text-xs font-bold text-amber-700 leading-relaxed">
            Masukkan kembali Nama Lengkap dan Nomor KK untuk memverifikasi identitas. Hanya nomor WhatsApp dan PIN yang akan diperbarui.
            <span v-if="oldWhatsappMasked" class="block mt-1">Nomor terdaftar saat ini: <strong>{{ oldWhatsappMasked }}</strong></span>
          </p>
        </div>
      </aside>
    </Transition>

    <!-- Loading Prefill -->
    <Transition 
      enter-active-class="transition duration-300 ease-out" 
      enter-from-class="transform -translate-y-2 opacity-0" 
      enter-to-class="transform translate-y-0 opacity-100"
    >
      <aside v-if="isLoadingPrefill" class="mb-6 p-4 bg-gray-50 border border-gray-200 rounded-2xl flex items-center justify-center gap-3" role="status" aria-label="Memuat data pendaftaran">
        <svg class="animate-spin h-5 w-5 text-primary-light" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true">
          <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
          <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
        </svg>
        <span class="text-xs font-bold text-gray-500">Memuat data pendaftaran...</span>
      </aside>
    </Transition>

    <!-- Server Error Alert -->
    <Transition 
      enter-active-class="transition duration-300 ease-out" 
      enter-from-class="transform -translate-y-2 opacity-0" 
      enter-to-class="transform translate-y-0 opacity-100"
    >
      <aside v-if="safeAuthError" class="mb-6 p-4 bg-red-50 border border-red-200 rounded-2xl flex items-start gap-3" role="alert" aria-labelledby="error-alert-heading">
        <ExclamationTriangleIcon class="mt-0.5 h-5 w-5 shrink-0 text-red-500" aria-hidden="true" />
        <div>
          <h3 id="error-alert-heading" class="text-xs font-black text-red-800 uppercase tracking-widest mb-1">Gagal Registrasi</h3>
          <p class="text-xs font-bold text-red-600 leading-relaxed">{{ safeAuthError }}</p>
        </div>
      </aside>
    </Transition>

    <form @submit.prevent="onSubmit" class="space-y-2" novalidate aria-labelledby="form-heading">
      
      <!-- NIK & No. KK -->
      <div class="grid grid-cols-1 md:grid-cols-2 gap-x-6">
        <FormField 
          v-model="formData.nik"
          label="NIK (16 Digit)"
          type="numeric"
          :maxlength="16"
          :disabled="isEditMode"
          :error="errors.nik.isError"
          :error-message="errors.nik.message"
          @update:model-value="(val: string) => formatNumeric('nik', 16, val)"
          @blur="v$.nik.$touch()"
        />
        <FormField 
          v-model="formData.family_card_number"
          label="Nomor KK"
          type="numeric"
          :maxlength="16"
          :error="errors.family_card_number.isError"
          :error-message="errors.family_card_number.message"
          @update:model-value="(val: string) => formatNumeric('family_card_number', 16, val)"
          @blur="v$.family_card_number.$touch()"
        />
      </div>

      <!-- Nama Lengkap -->
      <FormField 
        v-model="formData.full_name"
        label="Nama Lengkap (Sesuai KTP)"
        :error="errors.full_name.isError"
        :error-message="errors.full_name.message"
        @blur="v$.full_name.$touch()"
      />

      <!-- Nomor WhatsApp -->
      <FormField 
        v-model="formData.whatsapp_number"
        label="Nomor WhatsApp Aktif"
        type="tel"
        :maxlength="15"
        :error="errors.whatsapp_number.isError"
        :error-message="errors.whatsapp_number.message"
        @update:model-value="(val: string) => formatNumeric('whatsapp_number', 15, val)"
        @blur="v$.whatsapp_number.$touch()"
      />

      <!-- PIN & Konfirmasi -->
      <div class="grid grid-cols-1 md:grid-cols-2 gap-x-6 pb-2">
        <FormField 
          v-model="formData.pin"
          label="Buat PIN (6 Digit)"
          type="password"
          :maxlength="6"
          input-class="text-center tracking-[0.5em] text-xl"
          label-color="text-gold-text"
          focus-color="focus:border-gold"
          :error="errors.pin.isError"
          :error-message="errors.pin.message"
          @update:model-value="(val: string) => formatNumeric('pin', 6, val)"
          @blur="v$.pin.$touch()"
        />
        <FormField 
          v-model="formData.pin_confirmation"
          label="Konfirmasi PIN"
          type="password"
          :maxlength="6"
          input-class="text-center tracking-[0.5em] text-xl"
          label-color="text-gold-text"
          focus-color="focus:border-gold"
          :error="errors.pin_confirmation.isError"
          :error-message="errors.pin_confirmation.message"
          @update:model-value="(val: string) => formatNumeric('pin_confirmation', 6, val)"
          @blur="v$.pin_confirmation.$touch()"
        />
      </div>

      <!-- Agreement Checkbox (hanya saat registrasi baru) -->
      <div 
        v-if="!isEditMode"
        :class="[
          'mb-6 rounded-2xl p-4 flex items-start gap-4 transition-all duration-300 cursor-pointer hover:shadow-md active:scale-[0.98]',
          v$.agree_terms.$error 
            ? 'bg-red-50/50 border-2 border-red-200' 
            : 'bg-gray-50/50 border border-gray-100 hover:border-gray-200'
        ]"
        @click="handleAgreementClick"
      >
        <div class="relative flex items-center justify-center mt-0.5 shrink-0">
          <input 
            id="agree-terms"
            type="checkbox" 
            v-model="formData.agree_terms" 
            @change="v$.agree_terms.$touch()"
            class="peer appearance-none w-5 h-5 border-2 border-gray-300 rounded-lg checked:bg-primary-light checked:border-primary-light transition-all duration-200 cursor-pointer hover:border-primary-light/50 focus-visible:ring-2 focus-visible:ring-primary-light focus-visible:ring-offset-2 focus:outline-none"
            aria-describedby="agree-terms-error"
          />
          <svg class="absolute w-3.5 h-3.5 text-white opacity-0 peer-checked:opacity-100 transition-opacity duration-200 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="4" aria-hidden="true">
            <path d="M5 13l4 4L19 7"></path>
          </svg>
        </div>
        <div class="flex-1">
          <label 
            for="agree-terms"
            class="text-xs sm:text-xs font-medium text-gray-500 leading-relaxed cursor-pointer select-none block active:scale-[0.99] transition-transform duration-200" 
          >
            Saya menyatakan bahwa data kependudukan (NIK & No. KK) yang saya masukkan adalah <strong class="text-gray-700">benar dan milik saya pribadi</strong>. Saya mengizinkan SABANA untuk memprosesnya sesuai dengan 
            <a href="#" class="text-primary-light hover:underline font-black whitespace-nowrap focus-visible:ring-2 focus-visible:ring-primary-light focus-visible:ring-offset-1 rounded" @click.stop>Kebijakan Privasi</a>.
          </label>
          <Transition enter-active-class="transition-all duration-200 ease-out" enter-from-class="transform -translate-y-1 opacity-0" enter-to-class="transform translate-y-0 opacity-100">
            <p v-if="v$.agree_terms.$error" id="agree-terms-error" class="text-xs font-bold text-red-500 mt-2" role="alert">
              Anda harus menyetujui syarat & ketentuan untuk melanjutkan.
            </p>
          </Transition>
        </div>
      </div>

      <!-- Submit Button -->
      <SubmitButton 
        :is-submitting="isSubmitting || isLoadingPrefill"
        :label="isEditMode ? 'SIMPAN & KIRIM OTP BARU' : 'DAFTAR SEKARANG'"
        loading-label="MEMPROSES..." 
      />
    </form>

    <div v-if="isEditMode" class="mt-6 text-center">
      <button 
        type="button"
        @click="goBackToVerify"
        class="text-xs font-bold text-gray-600 hover:text-gold-text transition-colors uppercase tracking-wider focus-visible:ring-2 focus-visible:ring-gold-text focus-visible:ring-offset-2 rounded"
      >
        Kembali ke Verifikasi
      </button>
    </div>

    <!-- Login Link (hanya saat registrasi baru) -->
    <footer v-if="!isEditMode" class="mt-8 text-center">
      <p class="text-xs font-bold text-gray-500">
        Sudah terdaftar di SABANA? 
        <router-link 
          :to="{ name: 'login' }" 
          class="text-gold-text hover:text-primary-light transition-colors ml-1 uppercase tracking-wider font-black focus-visible:ring-2 focus-visible:ring-gold-text focus-visible:ring-offset-1 rounded"
        >
          Masuk di sini
        </router-link>
      </p>
    </footer>

  </AuthLayout>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { ExclamationTriangleIcon, PencilSquareIcon } from '@heroicons/vue/24/outline';
import { useRoute, useRouter } from 'vue-router';
import { useVuelidate } from '@vuelidate/core';
import { required, sameAs, helpers } from '@vuelidate/validators';
import type { RegisterPayload } from '../../types/auth';
import { useAuth } from '../../composables/useAuth';
import { getSafeErrorMessage } from '../../utils/errorHandler';
import AuthLayout from '../../layouts/AuthLayout.vue';
import FormField from '../../components/auth/FormField.vue';
import SubmitButton from '../../components/auth/SubmitButton.vue';
import api from '../../api/axios';

// ===== TYPES =====
type NumericFields = 'nik' | 'family_card_number' | 'whatsapp_number' | 'pin' | 'pin_confirmation';

interface ErrorState {
  isError: boolean;
  message: string;
}

interface FormErrors {
  nik: ErrorState;
  family_card_number: ErrorState;
  full_name: ErrorState;
  whatsapp_number: ErrorState;
  pin: ErrorState;
  pin_confirmation: ErrorState;
}

// ===== COMPOSABLES =====
const route = useRoute();
const router = useRouter();
const { isSubmitting, authError, submitRegistration } = useAuth();

// ===== STATE =====
const isEditMode = computed<boolean>(() => route.query.edit === 'true');
const isLoadingPrefill = ref<boolean>(false);
const oldWhatsappMasked = ref<string>('');
const abortController = ref<AbortController | null>(null);

const getInitialFormData = (): RegisterPayload & { agree_terms: boolean } => ({
  nik: '',
  family_card_number: '',
  full_name: '',
  whatsapp_number: '',
  pin: '',
  pin_confirmation: '',
  agree_terms: false,
});

const formData = ref<RegisterPayload & { agree_terms: boolean }>(getInitialFormData());

// ===== LIFECYCLE =====
onMounted(() => {
  if (isEditMode.value) {
    loadPrefillData();
  }
});

onUnmounted(() => {
  if (abortController.value) {
    abortController.value.abort();
  }
  
  formData.value = getInitialFormData();
  v$.value.$reset();
});

// ===== PREFILL LOGIC =====
const loadPrefillData = async (): Promise<void> => {
  const nik = route.query.nik as string;
  
  if (!nik) {
    router.replace({ name: 'register' });
    return;
  }

  abortController.value = new AbortController();
  isLoadingPrefill.value = true;

  try {
    const response = await api.get(`auth/prefill-registration?nik=${nik}`, {
      signal: abortController.value.signal,
    });
    
    const data = response.data?.data || response.data;

    // The prefill endpoint no longer returns PII. Only the NIK and a masked
    // WhatsApp number are provided; identity fields must be re-entered.
    formData.value.nik = data.nik || nik;
    formData.value.family_card_number = '';
    formData.value.full_name = '';
    formData.value.whatsapp_number = '';
    formData.value.agree_terms = true;
    oldWhatsappMasked.value = data.whatsapp_number_masked || '';
  } catch (error: unknown) {
    if (error instanceof DOMException && error.name === 'AbortError') {
      return;
    }
    
    const axiosError = error as { response?: { data?: { message?: string } } };
    authError.value = axiosError.response?.data?.message || 'Gagal memuat data pendaftaran.';
  } finally {
    isLoadingPrefill.value = false;
    abortController.value = null;
  }
};

// ===== COMPUTED =====
const safeAuthError = computed<string>(() => getSafeErrorMessage(authError.value));

const createErrorState = (fieldName: keyof typeof v$.value): ErrorState => {
  const field = v$.value[fieldName] as { $error: boolean; $errors: Array<{ $message?: string | { toString(): string } }> } | undefined;
  
  if (!field) {
    return { isError: false, message: '' };
  }
  
  const firstError = field.$errors[0];
  let message = '';
  
  if (firstError?.$message) {
    message = typeof firstError.$message === 'string' 
      ? firstError.$message 
      : firstError.$message.toString();
  }
  
  return {
    isError: field.$error,
    message,
  };
};

const errors = computed<FormErrors>(() => ({
  nik: createErrorState('nik'),
  family_card_number: createErrorState('family_card_number'),
  full_name: createErrorState('full_name'),
  whatsapp_number: createErrorState('whatsapp_number'),
  pin: createErrorState('pin'),
  pin_confirmation: createErrorState('pin_confirmation'),
}));

// ===== FIELD HELPERS =====
const formatNumeric = (field: NumericFields, maxLength: number, value: string): void => {
  const cleaned = value.replace(/\D/g, '').substring(0, maxLength);
  formData.value[field] = cleaned;
};

// ===== CHECKBOX HELPER =====
const handleAgreementClick = (event: MouseEvent): void => {
  // Prevent double-toggle when clicking label
  const target = event.target as HTMLElement;
  if (target.tagName === 'A') return; // Don't toggle when clicking privacy link
  
  const checkbox = document.getElementById('agree-terms') as HTMLInputElement;
  if (checkbox && target !== checkbox) {
    checkbox.click();
  }
};

// ===== VALIDATION RULES =====
const rules = computed(() => ({
  nik: { 
    required: helpers.withMessage('Wajib diisi', required), 
    length: helpers.withMessage('Harus tepat 16 digit', (val: string) => val.length === 16),
  },
  family_card_number: { 
    required: helpers.withMessage('Wajib diisi', required), 
    length: helpers.withMessage('Harus tepat 16 digit', (val: string) => val.length === 16),
  },
  full_name: { 
    required: helpers.withMessage('Wajib diisi', required),
  },
  whatsapp_number: { 
    required: helpers.withMessage('Wajib diisi', required), 
    minLength: helpers.withMessage('Minimal 10 digit', (val: string) => val.length >= 10),
  },
  pin: { 
    required: helpers.withMessage('Wajib diisi', required), 
    length: helpers.withMessage('Harus tepat 6 digit', (val: string) => val.length === 6),
  },
  pin_confirmation: { 
    required: helpers.withMessage('Wajib diisi', required), 
    sameAs: helpers.withMessage('PIN tidak cocok', sameAs(formData.value.pin)),
  },
  agree_terms: isEditMode.value 
    ? {} 
    : { 
        sameAs: helpers.withMessage('Anda harus menyetujui syarat & ketentuan', sameAs(true)),
      },
}));

const v$ = useVuelidate(rules, formData);

// ===== NAVIGATION =====
const goBackToVerify = (): void => {
  router.push({ 
    name: 'verify-otp', 
    query: { 
      nik: formData.value.nik, 
      wa: formData.value.whatsapp_number,
    },
  });
};

// ===== SUBMIT =====
const onSubmit = async (): Promise<void> => {
  const isFormValid = await v$.value.$validate();
  if (!isFormValid) return;

  const { agree_terms, ...payloadToSend } = formData.value;
  const result = await submitRegistration(payloadToSend as RegisterPayload);
  
  if (result.success) {
    await router.replace({ 
      name: 'verify-otp', 
      query: { 
        nik: formData.value.nik, 
        wa: formData.value.whatsapp_number,
      },
    });
  }
};
</script>