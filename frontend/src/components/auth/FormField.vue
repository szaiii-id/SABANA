<template>
  <div class="relative mb-5">
    <input
      :id="inputId"
      :value="modelValue"
      @input="handleInput"
      @keydown="handleKeydown"
      @paste="handlePaste"
      @blur="handleBlur"
      :type="type === 'numeric' ? 'text' : type"
      :inputmode="inputmode"
      :maxlength="maxlength"
      :disabled="disabled"
      :readonly="disabled"
      :placeholder="' '"
      :class="[
        'peer w-full border-2 rounded-2xl px-5 py-4 outline-none transition-all duration-300 font-bold text-base',
        disabled 
          ? 'bg-gray-200/60 text-gray-400 cursor-not-allowed border-gray-300 opacity-60' 
          : 'bg-gray-50 text-gray-800 hover:shadow-sm',
        inputClass,
        !disabled && error 
          ? 'border-red-500 bg-red-50 animate-shake' 
          : !disabled 
            ? `border-gray-200 ${focusColor || 'focus:border-[#2D6A4F]'} focus:bg-white focus:shadow-md focus:scale-[1.01]` 
            : ''
      ]"
    />
    <label
      :for="inputId"
      :class="[
        'absolute left-5 top-4 text-xs font-black uppercase tracking-widest transition-all duration-300 ease-out origin-left pointer-events-none',
        'peer-placeholder-shown:top-4 peer-placeholder-shown:text-xs peer-placeholder-shown:text-gray-400 peer-placeholder-shown:scale-100',
        'peer-focus:-top-2.5 peer-focus:text-[10px] peer-focus:bg-white peer-focus:px-1 peer-focus:scale-90',
        'peer-valid:-top-2.5 peer-valid:text-[10px] peer-valid:bg-white peer-valid:px-1 peer-valid:scale-90',
        'peer-disabled:-top-2.5 peer-disabled:text-[10px] peer-disabled:bg-gray-200/60 peer-disabled:px-1 peer-disabled:scale-90 peer-disabled:text-gray-400',
        error ? 'text-red-500' : labelColor || 'text-[#2D6A4F]'
      ]"
    >
      {{ label }}
    </label>
    <Transition 
      enter-active-class="transition-all duration-200 ease-out" 
      enter-from-class="transform -translate-y-1 opacity-0" 
      enter-to-class="transform translate-y-0 opacity-100"
    >
      <p v-if="error && errorMessage" class="text-[10px] font-bold text-red-500 mt-1.5 ml-2 text-left" role="alert">
        {{ errorMessage }}
      </p>
    </Transition>
    <slot name="hint"></slot>
  </div>
</template>

<script setup lang="ts">
import { computed, useId } from 'vue';

const props = defineProps<{
  modelValue: string;
  label: string;
  type?: string;
  disabled?: boolean;
  error?: boolean;
  errorMessage?: string;
  inputClass?: string;
  labelColor?: string;
  focusColor?: string;
  maxlength?: string | number;
}>();

const emit = defineEmits<{
  (e: 'update:modelValue', value: string): void;
  (e: 'blur'): void;
}>();

const inputId = useId();

const inputmode = computed(() => 
  props.type === 'tel' || props.type === 'numeric' ? 'numeric' : 'text'
);

const isNumericType = computed(() => 
  props.type === 'numeric' || props.type === 'tel'
);

const handleKeydown = (event: KeyboardEvent): void => {
  if (!isNumericType.value) return;
  
  const allowedKeys = [
    'Backspace', 'Delete', 'Tab', 'Escape', 'Enter',
    'ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown',
    'Home', 'End'
  ];
  
  if (allowedKeys.includes(event.key)) return;
  if (event.ctrlKey || event.metaKey) return;
  
  if (!/^[0-9]$/.test(event.key)) {
    event.preventDefault();
  }
};

const handlePaste = (event: ClipboardEvent): void => {
  if (!isNumericType.value) return;
  
  const pastedData = event.clipboardData?.getData('text/plain') || '';
  
  if (!/^\d*$/.test(pastedData)) {
    event.preventDefault();
  }
};

const handleInput = (event: Event) => {
  const target = event.target as HTMLInputElement;
  emit('update:modelValue', target.value);
};

const handleBlur = () => {
  emit('blur');
};
</script>

<style scoped>
@keyframes shake {
  0%, 100% { transform: translateX(0); }
  10%, 30%, 50%, 70%, 90% { transform: translateX(-2px); }
  20%, 40%, 60%, 80% { transform: translateX(2px); }
}
.animate-shake {
  animation: shake 0.4s ease-in-out;
}
</style>