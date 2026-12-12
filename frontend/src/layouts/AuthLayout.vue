<template>
  <div class="min-h-screen bg-[#fdfaf5] flex items-center justify-center p-4 md:p-6 relative overflow-hidden">
    
    <!-- Skip to Content (Accessibility) -->
    <a 
      href="#main-content" 
      class="sr-only focus:not-sr-only focus:absolute focus:top-4 focus:left-4 focus:z-50 focus:bg-primary-light focus:text-white focus:px-6 focus:py-3 focus:rounded-2xl focus:font-black focus:uppercase focus:tracking-widest focus:text-sm focus:shadow-lg focus:outline-none focus:ring-2 focus:ring-primary-light focus:ring-offset-2 transition-all"
    >
      Lewati ke konten utama
    </a>

    <!-- Background Decorations -->
    <div class="absolute inset-0 z-0 overflow-hidden pointer-events-none" aria-hidden="true">
      <div class="absolute top-[-10%] left-[-10%] w-[70%] h-[70%] bg-primary-light/15 rounded-full blur-[120px] animate-blob"></div>
      <div class="absolute bottom-[-10%] right-[-10%] w-[60%] h-[60%] bg-gold/15 rounded-full blur-[120px] animate-blob animation-delay-2000"></div>
      <div class="absolute top-[30%] right-[5%] w-[50%] h-[50%] bg-primary-light/10 rounded-full blur-[110px] animate-blob animation-delay-4000"></div>
      <div class="absolute inset-0 opacity-10 bg-[url('https://www.transparenttextures.com/patterns/cubes.png')]"></div>
    </div>

    <!-- Main Content Card -->
    <div 
      id="main-content"
      :class="[
        'w-full bg-white/70 backdrop-blur-2xl rounded-3xl md:rounded-[2.5rem] shadow-[0_20px_50px_rgba(45,106,79,0.08)] border border-white relative z-10 transition-all duration-300',
        maxWidthClass,
        extraPadding ? 'p-5 md:p-12 mt-6 md:mt-10 mb-6 md:mb-10' : 'p-5 md:p-12'
      ]"
    >
      <slot></slot> 
    </div>

  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps({
  maxWidth: { type: String, default: 'md' },
  extraPadding: { type: Boolean, default: false }
});

const maxWidthClass = computed(() => {
  if (props.maxWidth === 'xl') return 'max-w-xl';
  if (props.maxWidth === 'lg') return 'max-w-lg';
  return 'max-w-md';
});
</script>

<style scoped>
/* Blob Animation */
@keyframes blob {
  0% { transform: translate(0px, 0px) scale(1); }
  33% { transform: translate(30px, -50px) scale(1.1); }
  66% { transform: translate(-20px, 20px) scale(0.9); }
  100% { transform: translate(0px, 0px) scale(1); }
}
.animate-blob { animation: blob 15s infinite alternate ease-in-out; }
.animation-delay-2000 { animation-delay: 2s; }
.animation-delay-4000 { animation-delay: 4s; }

/* Global Focus Visible */
:deep(a:focus-visible),
:deep(button:focus-visible),
:deep(input:focus-visible),
:deep(textarea:focus-visible),
:deep(select:focus-visible),
:deep([tabindex]:focus-visible) {
  outline: none;
  ring: 2px solid #2D6A4F;
  ring-offset: 2px;
}
</style>