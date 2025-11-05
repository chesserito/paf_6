<template>
  <div class="min-h-screen flex items-center justify-center bg-gray-100">
    <div class="bg-white p-8 rounded-lg shadow-lg w-full max-w-md text-center">
      <h2 class="text-2xl font-bold mb-6 text-green-600">¡Pago Exitoso!</h2>
      <p class="text-gray-700 mb-6">Tu compra ha sido procesada con éxito.</p>

      <div v-if="purchasedItem">
        <h3 class="text-xl font-semibold">Has comprado:</h3>
        <p class="text-lg text-gray-800">{{ purchasedItem.title }}</p>
      </div>

      <button @click="goToDashboard" class="bg-blue-500 text-white py-2 px-4 rounded-lg hover:bg-blue-600">
        Ir al Dashboard
      </button>
    </div>
  </div>
</template>

<script>
import { Inertia } from '@inertiajs/inertia';
import { ref } from 'vue';

export default {
  setup() {
    const purchasedItem = ref(null);

    const fetchPurchasedItem = async () => {
      try {
        const response = await axios.get('/api/user/last-purchase');
        purchasedItem.value = response.data.item;
      } catch (error) {
        console.error('Error obteniendo la compra:', error);
      }
    };

    const goToDashboard = () => {
      Inertia.visit('/dashboard');
    };

    fetchPurchasedItem();

    return {
      purchasedItem,
      goToDashboard,
    };
  },
};
</script>
