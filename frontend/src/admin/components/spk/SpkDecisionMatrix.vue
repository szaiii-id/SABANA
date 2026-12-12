<!-- src/admin/components/spk/SpkDecisionMatrix.vue -->
<template>
  <div>
    <!-- Mobile: one card per alternative (table is desktop-only) -->
    <div class="divide-y divide-sand/40 md:hidden">
      <article v-for="(row, index) in data" :key="`m-${row.id}`" class="space-y-2 p-4">
        <div class="flex items-start justify-between gap-3">
          <div class="min-w-0">
            <p class="truncate text-sm font-bold text-primary"><span class="font-black">A{{ index + 1 }}</span> · {{ row.name }}</p>
            <p class="mt-0.5 font-mono text-xs text-sage tabular-nums">{{ row.nik }}</p>
          </div>
          <span :class="statusBadge(row.status)" class="shrink-0 rounded-full px-2 py-1 text-xs font-bold uppercase">{{ statusLabel(row.status) }}</span>
        </div>
        <dl class="grid grid-cols-2 gap-1.5">
          <div v-for="c in criteria" :key="c.key" class="rounded-lg bg-cream px-2.5 py-1.5">
            <dt class="truncate text-xs font-bold uppercase tracking-wide text-sage">{{ c.label }}</dt>
            <dd class="mt-0.5 text-xs font-bold text-primary">{{ getDisplay(row, c.key) }}</dd>
          </div>
        </dl>
      </article>
    </div>

    <div class="hidden overflow-x-auto md:block">
      <table class="w-full text-left border-collapse">
        <thead>
          <tr class="bg-cream/50 text-[#8B7355] text-xs uppercase tracking-wider font-black border-b border-sand">
            <th class="px-4 py-3">No</th>
            <th class="px-4 py-3">NIK</th>
            <th class="px-4 py-3">Nama Alternatif</th>
            <th v-for="c in criteria" :key="c.key" class="px-4 py-3 text-center">{{ c.label }}</th>
            <th class="px-4 py-3 text-center">Status</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-sand/30">
          <tr v-for="(row, index) in data" :key="row.id" class="hover:bg-cream/30">
            <td class="px-4 py-3 text-sm font-bold text-primary">A{{ index + 1 }}</td>
            <td class="px-4 py-3 text-xs text-sage font-mono">{{ row.nik }}</td>
            <td class="px-4 py-3 text-sm font-bold text-primary">{{ row.name }}</td>
            <td v-for="c in criteria" :key="c.key" class="px-4 py-3 text-center text-sm text-primary font-bold">
              {{ getDisplay(row, c.key) }}
            </td>
            <td class="px-4 py-3 text-center">
              <span :class="statusBadge(row.status)" class="px-2 py-1 rounded-full text-xs font-bold uppercase">
                {{ statusLabel(row.status) }}
              </span>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<script setup lang="ts">
import type { SpkCriteria, SpkDecisionRow } from '../../types/spk'

defineProps<{
  data: SpkDecisionRow[]
  criteria: SpkCriteria[]
}>()

const getDisplay = (row: SpkDecisionRow, key: string): string => {
  const val = row[key]
  if (val && typeof val === 'object' && 'display' in val) {
    return (val as { display: string }).display
  }
  return String(val ?? '-')
}

const statusLabel = (status: string): string => {
  const labels: Record<string, string> = {
    pending: 'Pending', validated: 'Disetujui', rejected: 'Ditolak',
    completed: 'Selesai', needs_revision: 'Revisi',
  }
  return labels[status] || status
}

const statusBadge = (status: string): string => {
  const badges: Record<string, string> = {
    pending: 'bg-yellow-100 text-yellow-700', validated: 'bg-green-100 text-green-700',
    rejected: 'bg-red-100 text-red-700', completed: 'bg-gray-100 text-gray-700',
    needs_revision: 'bg-blue-100 text-blue-700',
  }
  return badges[status] || 'bg-gray-100 text-gray-700'
}
</script>