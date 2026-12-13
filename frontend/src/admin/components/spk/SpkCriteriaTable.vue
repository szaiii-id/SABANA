<template>
  <div class="bg-white border border-sand rounded-2xl overflow-hidden shadow-sm mb-5">
    <div class="px-6 py-4 bg-cream border-b border-sand">
      <h3 class="text-sm font-black text-primary uppercase tracking-wider">1. Kriteria dan Bobot (Sub Alternatif)</h3>
    </div>
    <!-- Mobile: one row card per criterion (table is desktop-only) -->
    <div class="md:hidden">
      <ul class="divide-y divide-sand/40">
        <li v-for="(c, index) in criteria" :key="`m-${c.key}`" class="flex items-center gap-3 px-4 py-3">
          <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-primary text-xs font-black text-white">C{{ index + 1 }}</span>
          <span class="min-w-0 flex-1">
            <span class="block truncate text-sm font-bold text-primary">{{ c.label }}</span>
            <span class="mt-0.5 block text-xs text-sage tabular-nums">Bobot {{ c.weight }}% · Ideal {{ formatIdeal(c) }}</span>
          </span>
          <span v-if="c.sifat === 'benefit'" class="shrink-0 rounded-full bg-green-100 px-2 py-1 text-xs font-bold uppercase text-green-700">Benefit</span>
          <span v-else class="shrink-0 rounded-full bg-red-100 px-2 py-1 text-xs font-bold uppercase text-red-700">Cost</span>
        </li>
      </ul>
      <p class="flex items-center justify-between border-t border-sand bg-cream/70 px-4 py-3 text-xs font-black uppercase tracking-wide text-primary">
        <span>Total bobot</span><span class="tabular-nums">{{ totalWeight }}%</span>
      </p>
    </div>

    <div class="hidden overflow-x-auto md:block">
      <table class="w-full text-left border-collapse">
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