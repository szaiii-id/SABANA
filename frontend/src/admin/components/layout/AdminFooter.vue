<template>
  <footer class="text-center py-4">
    <div class="flex items-center justify-center gap-2">
      <span class="text-xs font-medium text-sage">&copy; {{ currentYear }}</span>
      <span class="text-xs font-bold text-primary">SABANA Center</span>
      <span class="w-1 h-1 bg-gold rounded-full"></span>
      <span class="text-xs text-sage">Hak Cipta Dilindungi</span>
    </div>
  </footer>
</template>

<script setup lang="ts">
import { computed } from 'vue';
const currentYear = computed(() => new Date().getFullYear());
</script>