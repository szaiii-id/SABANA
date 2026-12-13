<template>
  <div class="bg-white border border-sand rounded-2xl overflow-hidden shadow-sm mb-5">
    <div class="px-6 py-4 bg-cream border-b border-sand">
      <h3 class="text-sm font-black text-primary uppercase tracking-wider">6. Ringkasan</h3>
    </div>
    <div class="p-6">
      <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
        <div class="bg-cream rounded-xl p-4 text-center">
          <p class="text-xl font-black tabular-nums lg:text-2xl text-primary">{{ summary.total }}</p>
          <p class="text-xs font-bold text-sage uppercase mt-1">Total Alternatif</p>
        </div>
        <div class="bg-cream rounded-xl p-4 text-center">
          <p class="text-xl font-black tabular-nums lg:text-2xl text-primary">{{ summary.quota || '-' }}</p>
          <p class="text-xs font-bold text-sage uppercase mt-1">Kuota</p>
        </div>
        <div class="bg-green-50 rounded-xl p-4 text-center border border-green-100">
          <p class="text-xl font-black tabular-nums lg:text-2xl text-green-700">{{ formatScore(summary.highest) }}</p>
          <p class="text-xs font-bold text-green-600 uppercase mt-1">Skor Tertinggi</p>
        </div>
        <div class="bg-red-50 rounded-xl p-4 text-center border border-red-100">
          <p class="text-xl font-black tabular-nums lg:text-2xl text-red-700">{{ formatScore(summary.lowest) }}</p>
          <p class="text-xs font-bold text-red-600 uppercase mt-1">Skor Terendah</p>
        </div>
        <div class="bg-blue-50 rounded-xl p-4 text-center border border-blue-100">
          <p class="text-xl font-black tabular-nums lg:text-2xl text-blue-700">{{ formatScore(summary.average) }}</p>
          <p class="text-xs font-bold text-blue-600 uppercase mt-1">Rata-rata</p>
        </div>
        <div class="bg-amber-50 rounded-xl p-4 text-center border border-amber-100">
          <p class="text-xl font-black tabular-nums lg:text-2xl text-amber-700">{{ summary.eligible }}</p>
          <p class="text-xs font-bold text-amber-600 uppercase mt-1">Layak (>=0.50)</p>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import type { SpkSummary } from '../../types/spk'

defineProps<{
  summary: SpkSummary
}>()

const formatScore = (value: number): string => {
  if (value === 0) return '0.0000'
  return value.toFixed(4)
}
</script>