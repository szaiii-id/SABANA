<!-- src/admin/components/spk/SpkWeightedMatrix.vue -->
<template>
  <div>
    <!-- Mobile: one card per alternative (table is desktop-only) -->
    <div class="divide-y divide-sand/40 md:hidden">
      <article v-for="(row, index) in data" :key="`m-${row.id}`" class="space-y-2 p-4">
        <div class="flex items-start justify-between gap-3">
          <p class="min-w-0 truncate text-sm font-bold text-primary"><span class="font-black">A{{ index + 1 }}</span> · {{ row.name }}</p>
          <span :class="statusBadge(row.status)" class="shrink-0 rounded-full px-2 py-1 text-xs font-bold uppercase">{{ statusLabel(row.status) }}</span>
        </div>
        <dl class="grid grid-cols-2 gap-1.5">
          <div v-for="c in criteria" :key="c.key" class="rounded-lg bg-cream px-2.5 py-1.5">
            <dt class="truncate text-xs font-bold uppercase tracking-wide text-sage">{{ c.label }} <span class="normal-case">x {{ c.weight }}%</span></dt>
            <dd class="mt-0.5 text-xs text-sage tabular-nums">{{ getFormulaText(row, c) }}</dd>
            <dd class="text-sm font-bold text-primary tabular-nums">{{ formatValue(row[c.key + '_weighted']) }}</dd>
          </div>
        </dl>
        <div class="flex items-center justify-between gap-3 rounded-xl bg-primary/5 px-3 py-2">
          <span class="text-xs font-black uppercase tracking-wide text-primary">Total</span>
          <span class="text-right">
            <span class="block text-xs text-sage tabular-nums">{{ getTotalFormula(row) }}</span>
            <span class="text-base font-black text-primary tabular-nums">{{ formatValue(row.total) }}</span>
          </span>
        </div>
      </article>
    </div>

    <div class="hidden overflow-x-auto md:block">
      <table class="w-full text-left border-collapse">
        <thead>
          <tr class="bg-cream/50 text-[#8B7355] text-xs uppercase tracking-wider font-black border-b border-sand">
            <th class="px-4 py-3">No</th>
            <th class="px-4 py-3">Nama Alternatif</th>
            <th v-for="c in criteria" :key="c.key" class="px-4 py-3 text-center">{{ c.label }}<br><span class="font-normal text-xs text-sage">x {{ c.weight }}%</span></th>
            <th class="px-4 py-3 text-center">TOTAL</th>
            <th class="px-4 py-3 text-center">Status</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-sand/30">
          <tr v-for="(row, index) in data" :key="row.id" class="hover:bg-cream/30">
            <td class="px-4 py-3 text-sm font-bold text-primary">A{{ index + 1 }}</td>
            <td class="px-4 py-3 text-sm font-bold text-primary">{{ row.name }}</td>
            <td v-for="c in criteria" :key="c.key" class="px-4 py-3 text-center">
              <span class="text-xs text-sage leading-relaxed">{{ getFormulaText(row, c) }}</span><br>
              <span class="text-sm font-bold text-primary">{{ formatValue(row[c.key + '_weighted']) }}</span>
            </td>
            <td class="px-4 py-3 text-center">
              <span class="text-xs text-sage leading-relaxed">{{ getTotalFormula(row) }}</span><br>
              <span class="text-sm font-black text-primary">{{ formatValue(row.total) }}</span>
            </td>
            <td class="px-4 py-3 text-center">
              <span :class="statusBadge(row.status)" class="px-2 py-1 rounded-full text-xs font-bold uppercase">{{ statusLabel(row.status) }}</span>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<script setup lang="ts">
import type { SpkCriteria, SpkWeightedRow } from '../../types/spk'

const props = defineProps<{ data: SpkWeightedRow[]; criteria: SpkCriteria[] }>()

const formatValue = (val: number | string | undefined): string => typeof val === 'number' ? val.toFixed(4) : String(val ?? '-')

const getFormulaText = (row: SpkWeightedRow, c: SpkCriteria): string => {
  const norm = row[c.key + '_norm']; const weight = row[c.key + '_weight']
  return typeof norm === 'number' && typeof weight === 'number' ? `${norm.toFixed(4)} x ${weight.toFixed(4)}` : '-'
}

const getTotalFormula = (row: SpkWeightedRow): string => {
  const parts: string[] = []
  for (const c of props.criteria) {
    const w = row[c.key + '_weighted']
    if (typeof w === 'number') parts.push(w.toFixed(4))
  }
  return parts.length ? parts.join(' + ') : '-'
}

const statusLabel = (s: string): string => ({ pending: 'Pending', validated: 'Disetujui', rejected: 'Ditolak', completed: 'Selesai', needs_revision: 'Revisi' }[s] || s)
const statusBadge = (s: string): string => ({ pending: 'bg-yellow-100 text-yellow-700', validated: 'bg-green-100 text-green-700', rejected: 'bg-red-100 text-red-700', completed: 'bg-gray-100 text-gray-700', needs_revision: 'bg-blue-100 text-blue-700' }[s] || 'bg-gray-100 text-gray-700')
</script>