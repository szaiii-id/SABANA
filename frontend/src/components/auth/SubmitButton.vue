<template>
  <button 
    :disabled="isSubmitting" 
    type="submit" 
    :class="[
      'w-full py-4 bg-primary-light text-white rounded-2xl font-black uppercase tracking-widest text-sm transition-all duration-300 flex items-center justify-center mt-2',
      'hover:bg-[#1b4332] hover:shadow-[0_10px_20px_rgba(45,106,79,0.3)] hover:-translate-y-0.5',
      'active:scale-[0.98] active:shadow-[0_5px_10px_rgba(45,106,79,0.2)] active:translate-y-0',
      'focus-visible:ring-2 focus-visible:ring-primary-light focus-visible:ring-offset-2 focus:outline-none',
      isSubmitting 
        ? 'opacity-70 cursor-not-allowed animate-pulse-subtle' 
        : 'opacity-100 cursor-pointer'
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
    <span :class="isSubmitting ? 'animate-pulse-text' : ''">
      {{ isSubmitting ? loadingLabel : label }}
    </span>
  </button>
</template>

<script setup lang="ts">
defineProps<{
  isSubmitting: boolean;
  label: string;
  loadingLabel?: string;
}>();
</script>

<style scoped>
@keyframes pulse-subtle {
  0%, 100% { opacity: 0.7; }
  50% { opacity: 0.85; }
}
.animate-pulse-subtle {
  animation: pulse-subtle 2s ease-in-out infinite;
}

@keyframes pulse-text {
  0%, 100% { opacity: 1; }
  50% { opacity: 0.8; }
}
.animate-pulse-text {
  animation: pulse-text 1.5s ease-in-out infinite;
}
</style>