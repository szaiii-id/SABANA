<template>
  <div class="animate-fade-in">
    <div class="mb-10 text-center md:text-left flex items-center gap-4">
      <div class="w-12 h-12 bg-sand-soft rounded-2xl flex items-center justify-center text-primary-light">
        <PhotoIcon class="w-6 h-6" />
      </div>
      <div>
        <h3 class="text-2xl font-black text-[#4A3728] tracking-tight leading-none uppercase">Verifikasi Berkas</h3>
        <p class="text-primary-light text-xs font-black uppercase tracking-[0.2em] mt-1 italic">Langkah 3: Unggah Bukti Digital</p>
      </div>
    </div>

    <form @submit.prevent="validateAndSubmit" class="space-y-8" novalidate>
      <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
        <div v-for="doc in selectedProgram.documents" :key="getDocKey(doc)" class="space-y-3">
          
          <div class="flex justify-between items-center px-4">
            <div class="flex items-center gap-2">
              <label class="text-xs font-black text-brown uppercase tracking-widest">
                {{ getDocLabel(doc) }}
              </label>
              <span
                v-if="revisionItems?.includes(getDocKey(doc))"
                class="inline-flex items-center gap-1 px-2 py-0.5 bg-amber-100 text-amber-700 rounded-md text-xs font-bold"
              >
                <ExclamationTriangleIcon class="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
                Wajib Upload Ulang
              </span>
            </div>
            <span v-if="!getDocRequired(doc)" class="text-xs font-black text-gold-text uppercase tracking-widest bg-[#Fdf8f1] px-2 py-0.5 rounded border border-sand-soft">
              Boleh Kosong
            </span>
          </div>
          
          <div :class="['group relative h-48 sm:h-56 lg:h-72 border-4 border-dashed rounded-[2.5rem] lg:rounded-[3.5rem] flex flex-col items-center justify-center overflow-hidden transition-all duration-500',
            previewUrls[getDocKey(doc)] ? 'border-primary-light bg-white shadow-xl shadow-green-900/5' : (fieldErrors[getDocKey(doc)] ? 'border-red-300 bg-red-50' : 'border-sand-soft bg-[#FEF9F3] hover:bg-white hover:border-primary-light')]">
            
            <input type="file" accept="image/*" :aria-label="`Upload ${getDocLabel(doc)}`" @change="(e) => handleFileUpload(e, getDocKey(doc))" class="absolute inset-0 opacity-0 z-30 cursor-pointer" />

            <div v-if="previewUrls[getDocKey(doc)]" class="absolute inset-0 w-full h-full p-4">
                <img :src="previewUrls[getDocKey(doc)]" loading="lazy" :alt="`Preview ${getDocLabel(doc)}`" class="w-full h-full object-cover rounded-[2rem] lg:rounded-[2.5rem]" />
                <div class="absolute inset-0 bg-primary-light/50 backdrop-blur-sm flex flex-col items-center justify-center transition-opacity duration-300 rounded-[2rem] lg:rounded-[2.5rem] lg:bg-primary-light/80 lg:opacity-0 lg:group-hover:opacity-100">
                    <CheckCircleIcon class="w-10 h-10 text-white mb-1" />
                    <p class="text-white font-black text-xs uppercase tracking-widest">Ganti Berkas</p>
                </div>
            </div>
            
            <div v-else class="text-center">
              <div class="w-20 h-20 bg-white rounded-[1.8rem] flex items-center justify-center mx-auto mb-4 shadow-sm text-sand-soft">
                <CloudArrowUpIcon class="w-10 h-10" />
              </div>
              <p class="text-xs font-black text-brown uppercase tracking-widest">Pilih Gambar</p>
              <p class="text-xs text-gold-text font-bold mt-2 tracking-widest uppercase">Maks. 2MB</p>
            </div>
          </div>
          
          <p v-if="fieldErrors[getDocKey(doc)]" class="flex items-center justify-center gap-1.5 text-xs font-black text-red-600 text-center mt-3 tracking-wide uppercase" role="alert">
            <ExclamationTriangleIcon class="h-4 w-4 shrink-0" aria-hidden="true" />
            <span>{{ fieldErrors[getDocKey(doc)] }}</span>
          </p>
        </div>
      </div>

      <div class="flex flex-col-reverse gap-2 pt-8 sm:flex-row sm:items-center sm:justify-between sm:gap-4 sm:pt-12 border-t-2 border-sand-soft">
        <button type="button" @click="emit('prev')" :disabled="isLoading" class="min-h-11 px-4 text-brown font-black text-xs tracking-widest uppercase hover:text-primary-light">Kembali</button>
        <button type="submit" :disabled="isLoading"
          class="flex w-full min-w-0 items-center justify-center gap-3 rounded-[2rem] bg-primary-light px-6 py-4 text-xs font-black uppercase tracking-[0.15em] text-white shadow-2xl transition-all hover:scale-[1.02] active:scale-95 sm:w-auto sm:px-12 sm:py-6 sm:tracking-[0.25em] lg:rounded-[2.5rem]">
          <div v-if="isLoading" class="w-4 h-4 border-4 border-white/20 border-t-white rounded-full animate-spin"></div>
          {{ isLoading ? 'MENGIRIM...' : 'KIRIM PENGAJUAN' }}
        </button>
      </div>
    </form>
  </div>
</template>

<script setup lang="ts">
import { reactive, watch, onMounted, onUnmounted } from 'vue';
import type { AssistanceProgramSchema, AssistanceSubmissionPayload } from '../../types/assistance';
import { CloudArrowUpIcon, PhotoIcon, CheckCircleIcon, ExclamationTriangleIcon } from '@heroicons/vue/24/outline';

const props = defineProps<{
  formData: AssistanceSubmissionPayload;
  selectedProgram: AssistanceProgramSchema;
  isLoading: boolean;
  existingEvidences?: Record<string, string>;
  revisionItems?: string[];
}>();

const emit = defineEmits<{
  prev: [];
  submit: [];
  errorMsg: [msg: string];
}>();

const previewUrls = reactive<Record<string, string>>({});
const fieldErrors = reactive<Record<string, string>>({});

const presetLabels: Record<string, string> = {
  ktp: 'KTP',
  kk: 'Kartu Keluarga',
  foto_rumah_depan: 'Foto Rumah Depan',
  foto_rumah_dalam: 'Foto Rumah Dalam',
  sktm: 'SKTM',
  slip_gaji: 'Slip Gaji',
  rekening_listrik: 'Rekening Listrik',
  rapor: 'Rapor Sekolah',
  surat_usaha: 'Surat Keterangan Usaha',
  foto_usaha: 'Foto Tempat Usaha',
};

const getDocKey = (doc: unknown): string => {
  return typeof doc === 'string' ? doc : (doc as { key: string }).key;
};

const getDocLabel = (doc: unknown): string => {
  if (typeof doc === 'string') return presetLabels[doc] || doc;
  return (doc as { label?: string; key: string }).label || (doc as { key: string }).key;
};

const getDocRequired = (doc: unknown): boolean => {
  if (typeof doc === 'string') {
    const label = presetLabels[doc] || doc;
    return !label.toLowerCase().includes('(opsional)');
  }
  return (doc as { required?: boolean }).required !== false;
};

watch(() => props.existingEvidences, (newVal) => {
  if (newVal) Object.assign(previewUrls, newVal);
}, { immediate: true });

onMounted(() => {
  if (props.existingEvidences) Object.assign(previewUrls, props.existingEvidences);
});

onUnmounted(() => {
  Object.values(previewUrls).forEach(url => {
    if (url.startsWith('blob:')) URL.revokeObjectURL(url);
  });
});

const handleFileUpload = (event: Event, key: string) => {
  const target = event.target as HTMLInputElement;
  delete fieldErrors[key];

  if (target.files && target.files[0]) {
    const file = target.files[0];
    if (file.size > 2 * 1024 * 1024) {
      fieldErrors[key] = 'Maksimal ukuran file 2MB.';
      target.value = '';
      return;
    }
    
    props.formData.files[key] = file;
    
    if (previewUrls[key]?.startsWith('blob:')) {
      URL.revokeObjectURL(previewUrls[key]); 
    }
    previewUrls[key] = URL.createObjectURL(file);
  }
};

const validateAndSubmit = (): void => {
  Object.keys(fieldErrors).forEach(key => delete fieldErrors[key]);
  let isValid = true;

  props.selectedProgram.documents.forEach(doc => {
    const key = getDocKey(doc);
    const label = getDocLabel(doc);
    const isRequired = getDocRequired(doc);
    const hasExistingFile = previewUrls[key];
    const isRevisionItem = props.revisionItems?.includes(key);

    if (isRequired && (!hasExistingFile || isRevisionItem)) {
      fieldErrors[key] = isRevisionItem 
        ? `${label} wajib diunggah ulang (diminta admin)` 
        : `${label} wajib diunggah`;
      isValid = false;
    }
  });

  if (isValid) {
    emit('submit');
  } else {
    emit('errorMsg', 'Mohon lengkapi berkas wajib sebelum mengirim.');
  }
};
</script>