<template>
  <div class="bg-white border border-sand rounded-2xl overflow-hidden shadow-sm mb-5">
    <div class="px-6 py-4 bg-cream border-b border-sand">
      <h3 class="text-sm font-black text-primary uppercase tracking-wider">1. Kriteria dan Bobot (Sub Alternatif)</h3>
    </div>
    <p class="px-4 pt-3 text-xs font-bold text-sage md:hidden">Geser tabel untuk melihat semua kolom.</p>
    <div class="overflow-x-auto">
      <table class="w-full min-w-[640px] text-left border-collapse">
        <thead>
          <tr class="bg-cream/50 text-[#8B7355] text-xs uppercase tracking-wider font-black border-b border-sand">
            <th class="px-5 py-3">Kode</th>
            <th class="px-5 py-3">Kriteria</th>
            <th class="px-5 py-3 text-center">Sifat</th>
            <th class="px-5 py-3 text-center">Bobot</th>
            <th class="px-5 py-3 text-center">Nilai Ideal</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-sand/30">
          <tr v-for="(c, index) in criteria" :key="c.key" class="hover:bg-cream/30">
            <td class="px-5 py-3 text-sm font-bold text-primary">C{{ index + 1 }}</td>
            <td class="px-5 py-3 text-sm font-bold text-primary">{{ c.label }}</td>
            <td class="px-5 py-3 text-center">
              <span v-if="c.sifat === 'benefit'" class="px-2 py-1 bg-green-100 text-green-700 rounded-full text-xs font-bold uppercase">Benefit</span>
              <span v-else class="px-2 py-1 bg-red-100 text-red-700 rounded-full text-xs font-bold uppercase">Cost</span>
            </td>
            <td class="px-5 py-3 text-center text-sm font-bold text-primary">{{ c.weight }}%</td>
            <td class="px-5 py-3 text-center text-sm font-bold text-primary">{{ formatIdeal(c) }}</td>
          </tr>
          <tr class="bg-cream/80 font-black">
            <td colspan="3" class="px-5 py-3 text-right text-xs text-primary uppercase">Total Bobot</td>
            <td class="px-5 py-3 text-center text-sm font-black text-primary">{{ totalWeight }}%</td>
            <td class="px-5 py-3"></td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import type { SpkCriteria } from '../../types/spk'

const props = defineProps<{
  criteria: SpkCriteria[]
}>()

const totalWeight = computed<number>(() => {
  return props.criteria.reduce((sum: number, c: SpkCriteria) => sum + c.weight, 0)
})

const formatIdeal = (c: SpkCriteria): string => {
  if (c.type === 'select' && c.options?.length) {
    const max = Math.max(...c.options.map(o => o.score))
    return new Intl.NumberFormat('id-ID').format(max)
  }
  
  if (c.type === 'currency') {
    return 'Rp ' + new Intl.NumberFormat('id-ID').format(c.ideal_value || 0)
  }
  
  return new Intl.NumberFormat('id-ID').format(c.ideal_value || 0)
}
</script>