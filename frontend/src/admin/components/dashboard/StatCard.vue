<script setup lang="ts">
defineProps<{
  title: string
  value: string | number
  subtitle: string
  icon: string
  variant: 'primary' | 'white'
}>()
</script>

<template>
  <div
    :class="[
      'rounded-3xl p-4 sm:p-7 shadow-sm hover:scale-[1.02] transition-all duration-300 group',
      variant === 'primary'
        ? 'bg-gradient-to-br from-primary to-primary-light text-white shadow-xl shadow-primary/15'
        : 'bg-white border-2 border-sand'
    ]"
  >
    <p
      :class="[
        'font-bold text-xs uppercase tracking-widest mb-2',
        variant === 'primary' ? 'text-gold-text' : 'text-gold-text'
      ]"
    >
      {{ title }}
    </p>
    <h3 class="text-3xl font-black tracking-tight tabular-nums lg:text-5xl">{{ value }}</h3>
    <p
      :class="[
        'text-xs mt-2 font-medium',
        variant === 'primary' ? 'text-white/60' : 'text-sage'
      ]"
    >
      {{ subtitle }}
    </p>
  </div>
</template>