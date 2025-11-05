<template>
  <div class="mb-4">
    <label v-if="label" :for="id" class="block text-gray-700 mb-1">
      {{ label }}
    </label>
    <textarea
      :id="id"
      :name="name"
      :rows="rows"
      :placeholder="placeholder"
      :disabled="disabled"
      v-model="innerValue"
      class="w-full px-4 py-2 border rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
    ></textarea> 
    <p v-if="error" class="mt-1 text-sm text-red-600">{{ error }}</p>
  </div>
</template>

<script setup>
import { ref, watch } from 'vue';

const props = defineProps({
  modelValue: {
    type: String,
    default: ''
  },
  name: {
    type: String,
    required: true         // ahora obligatorio para que siempre se envíe
  },
  label: {
    type: String,
    default: ''
  },
  placeholder: {
    type: String,
    default: ''
  },
  rows: {
    type: [String, Number],
    default: 4
  },
  disabled: {
    type: Boolean,
    default: false
  },
  error: {
    type: String,
    default: ''
  },
  id: {
    type: String,
    default: () => `textarea-${Math.random().toString(36).substr(2, 9)}`
  }
});

const emit = defineEmits(['update:modelValue']);

// Valor interno para manejar v-model
const innerValue = ref(props.modelValue);

// Sincronizar cambios desde afuera
watch(() => props.modelValue, val => {
  innerValue.value = val;
});

// Emitir hacia el padre
watch(innerValue, val => {
  emit('update:modelValue', val);
});
</script>
