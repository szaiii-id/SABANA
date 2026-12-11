<template>
  <footer class="bg-[#F1F8F5] border-t border-primary-light/10 py-4 mt-auto">
    <div class="container mx-auto px-6 flex flex-col md:flex-row items-center justify-between gap-4">
      
      <div class="flex items-center gap-3">
        <span class="text-lg font-black italic tracking-tighter text-primary-light">
          SABANA
        </span>
        <span class="text-xs font-bold text-gold-text uppercase tracking-widest border-l border-gold/30 pl-3">
          Kalimantan Selatan
        </span>
      </div>

      <div class="text-right">
        <p class="text-xs text-gray-600 font-medium">
          &copy; {{ currentYear }} Pemerintah Kota Banjarmasin. All Rights Reserved.
        </p>
      </div>
      
    </div>
  </footer>
</template>

<script setup lang="ts">
const currentYear = new Date().getFullYear();
</script>