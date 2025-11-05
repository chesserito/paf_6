<script setup>
import { ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import axios from 'axios';

const props = defineProps({
  // Supongamos que recibes la lista de flipbooks en "flipbooks"
  flipbooks: {
    type: Array,
    default: () => []
  }
});

const selectedFlipbook = ref(null);
const deviceId = ref('');
const resultKey = ref('');
const resultUsername = ref('');
const errorMessage = ref('');

// Función para generar la clave offline
async function generateOfflineKey() {
  // Validaciones
  if (!selectedFlipbook.value) {
    errorMessage.value = 'Debes seleccionar un flipbook.';
    return;
  }
  if (!deviceId.value) {
    errorMessage.value = 'Ingresa el ID del equipo.';
    return;
  }
  errorMessage.value = '';

  try {
    const response = await axios.post('/activation/offline', {
      flipbook_id: selectedFlipbook.value,
      device_id: deviceId.value
    });
    // Asignar valores a resultKey, etc.
    resultKey.value = response.data.offline_key;
    resultUsername.value = response.data.username;
  } catch (error) {
    errorMessage.value = 'Error al generar la clave. ' + (error.response?.data?.message || '');
  }
}
</script>

<template>
  <Head title="Activación Offline" />
  <AuthenticatedLayout>
    <template #header>
      <h2 class="text-xl font-semibold leading-tight text-gray-800">
        Activación Offline
      </h2>
    </template>

    <div class="py-5">
      <div class="mx-auto max-w-3xl">
        <div class="bg-white p-6 shadow-sm rounded">
          <p class="mb-4 text-gray-700">
            Selecciona el flipbook, ingresa el ID del equipo y genera la clave para activar offline.
          </p>

          <div v-if="errorMessage" class="text-red-500">{{ errorMessage }}</div>

          <div class="mb-4">
            <label for="flipbook" class="block font-semibold mb-1">Flipbook:</label>
            <select
              id="flipbook"
              v-model="selectedFlipbook"
              class="border rounded px-2 py-1"
            >
              <option disabled value="">-- Selecciona --</option>
              <option
                v-for="flip in flipbooks"
                :key="flip.id"
                :value="flip.id"
              >
                {{ flip.title }}
              </option>
            </select>
          </div>

          <div class="mb-4">
            <label for="device" class="block font-semibold mb-1">ID del equipo (device_id):</label>
            <input
              id="device"
              v-model="deviceId"
              type="text"
              class="border rounded px-2 py-1 w-full"
              placeholder="Ej: AB19-C12"
            />
          </div>

          <button
            class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-700"
            @click="generateOfflineKey"
          >
            Generar Clave
          </button>

          <div v-if="resultKey" class="mt-6 p-4 border border-green-300 rounded">
            <h3 class="font-bold">Datos para Activación Offline:</h3>
            <ul class="mt-2">
              <li><strong>Nombre:</strong> {{ resultUsername }}</li>
              <li><strong>Empresa:</strong> (dejar en blanco)</li>
              <li><strong>Clave de registro:</strong> {{ resultKey }}</li>
            </ul>
            <p class="mt-2 text-sm text-gray-600">
              Copia estos datos en tu EXE y presiona "Registro" para completar la activación offline.
            </p>
          </div>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>
