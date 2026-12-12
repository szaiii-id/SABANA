<template>
  <div class="bg-white rounded-2xl p-4 sm:p-6 shadow-sm ring-1 ring-slate-200/60 hover:shadow-md transition-shadow">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:gap-4">
      <div class="flex items-center gap-3 sm:contents">
      <!-- Custom Checkbox -->
      <label class="relative flex min-h-11 min-w-11 cursor-pointer items-center justify-center sm:min-h-0 sm:min-w-0" :aria-label="`Pilih ${submission.citizen.full_name}`">
        <input 
          type="checkbox" 
          :checked="isSelected"
          @change="$emit('toggle')"
          class="sr-only"
        />
        <div :class="[
          'w-5 h-5 rounded-md border-2 flex items-center justify-center transition-all',
          isSelected 
            ? 'bg-primary border-primary' 
            : 'border-sand bg-white hover:border-gold'
        ]">
          <svg v-if="isSelected" class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" />
          </svg>
        </div>
      </label>

      <!-- Avatar -->
      <div class="w-12 h-12 bg-gradient-to-br from-primary to-primary-light rounded-xl flex items-center justify-center text-white font-bold text-lg flex-shrink-0 shadow-sm">
        {{ submission.citizen.full_name?.charAt(0) }}
      </div>

      <!-- Info -->
      <div class="flex-1 min-w-0">
        <h3 class="font-bold text-slate-800 text-[15px] truncate">{{ submission.citizen.full_name }}</h3>
        <p class="text-[13px] text-slate-500">{{ submission.citizen.nik }}</p>
        <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 mt-1">
          <span class="text-xs text-slate-400">{{ submission.program.name }}</span>
          <span class="text-slate-300" aria-hidden="true">·</span>
          <span class="whitespace-nowrap text-xs font-bold text-primary tabular-nums">Rp {{ formatCurrency(submission.program.benefit_amount) }}</span>
          <span class="text-slate-300" aria-hidden="true">·</span>
          <span class="text-xs text-slate-400">{{ formatMethod(submission.disbursement_method) }}</span>
        </div>
      </div>
      </div>

      <!-- Action -->
      <button
        @click="$emit('disburse')"
        :disabled="isSubmitting"
        class="min-h-11 w-full shrink-0 bg-primary px-4 py-2.5 text-sm font-bold text-white rounded-xl hover:bg-primary-light disabled:opacity-50 transition-colors sm:min-h-0 sm:w-auto sm:py-2 sm:text-[12px]"
      >
        <svg v-if="isSubmitting" class="w-3.5 h-3.5 animate-spin inline" fill="none" viewBox="0 0 24 24">
          <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
          <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
        </svg>
        {{ isSubmitting ? '...' : 'Salurkan' }}
      </button>
    </div>
  </div>
</template>

<script setup lang="ts">
import type { DisbursementSubmission } from '../../types/disbursement';

defineProps<{
  submission: DisbursementSubmission;
  isSelected: boolean;
  isSubmitting: boolean;
}>();

defineEmits<{
  toggle: [];
  disburse: [];
}>();

const formatCurrency = (num: number | null | undefined): string => {
  if (num == null) return '0';
  return new Intl.NumberFormat('id-ID').format(num);
};

const formatMethod = (method?: string): string => {
  return method === 'village_cash' ? 'Tunai' : 'Transfer BPD';
};
</script>