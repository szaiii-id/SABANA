<template>
  <div class="bg-white p-4 rounded-3xl border border-sand shadow-sm flex flex-col sm:flex-row gap-4">
    <div class="relative flex-grow">
      <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
        <svg class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
        </svg>
      </div>
      <input 
        :value="modelValue.search"
        @input="$emit('update:modelValue', { ...modelValue, search: ($event.target as HTMLInputElement).value })"
        type="text" 
        placeholder="Cari nama program..." 
        class="w-full pl-11 pr-4 py-3 bg-cream border-transparent focus:border-gold focus:bg-white focus:ring-0 rounded-2xl text-sm font-medium transition-colors"
      />
    </div>
    <div class="relative sm:w-56">
      <select
        :value="modelValue.status"
        @change="$emit('update:modelValue', { ...modelValue, status: ($event.target as HTMLSelectElement).value })"
        class="min-h-11 w-full appearance-none rounded-2xl border border-transparent bg-cream px-4 py-3 pr-10 text-sm font-medium transition-colors focus:border-gold focus:bg-white focus:ring-0"
      >
        <option value="">Semua Status</option>
        <option value="draft">Draft</option>
        <option value="active">Aktif</option>
        <option value="closed">Tertutup</option>
        <option value="completed">Selesai</option>
      </select>
      <svg class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-sage" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
      </svg>
    </div>
  </div>
</template>

<script setup lang="ts">
defineProps<{ modelValue: { search: string; status: string } }>();
defineEmits<{ 'update:modelValue': [value: { search: string; status: string }] }>();
</script>