<template>
  <div class="store-page bg-white">

    <main class="container mx-auto py-10">
      <h1 class="text-4xl font-bold mb-6 text-center text-gray-900">Tienda</h1>

      <!-- Mostrar mensaje de carga -->
      <div v-if="loading" class="text-center">
        <p class="text-gray-900">Cargando flipbooks...</p>
      </div>

      <!-- Mostrar mensaje si no hay flipbooks disponibles -->
      <div v-else-if="!flipbooks || flipbooks.length === 0" class="text-center">
        <p class="text-gray-900">No hay flipbooks disponibles en este momento.</p>
      </div>

      <!-- Mostrar los flipbooks disponibles -->
      <div v-else class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div
          v-for="flipbook in flipbooks"
          :key="flipbook.id"
          class="flipbook-item bg-white rounded-lg p-6 relative overflow-visible"
        >
          <!-- Imagen de la portada -->
          <div class="relative overflow-visible -mt-8 mb-4">
            <img
              v-if="flipbook.cover_image"
              :src="getCoverImageUrl(flipbook.cover_image)"
              alt="Portada del Flipbook"
              class="w-full h-auto max-h-64 object-contain rounded-lg shadow-lg"
            />
            <p v-else>No hay imagen disponible</p>
          </div>

          <!-- Título y descripción del Flipbook -->
          <h2 class="text-xl font-semibold text-gray-900">{{ flipbook.title }}</h2>
          <p class="text-gray-700 mb-4">{{ flipbook.description }}</p>
          <p class="text-gray-700 mb-4">{{ formatCurrency(flipbook.price) }}</p>

          <!-- Botón para agregar al carrito o ir al carrito -->
          <div class="flex flex-col space-y-2">
            <button
              v-if="!inCart.includes(flipbook.id)"
              @click="addToCart(flipbook.id)"
              class="bg-blue-500 text-white rounded py-2 px-4 w-full hover:bg-blue-600 transition"
            >
              Agregar al carrito
            </button>
            <button
              v-else
              @click="goToCart"
              class="bg-blue-500 text-white rounded py-2 px-4 w-full hover:bg-blue-600 transition"
            >
              Ir al carrito
            </button>
          </div>
        </div>
      </div>
    </main>

  </div>
</template>

<script setup>
import { ref, defineProps, onMounted } from 'vue';
import { Inertia } from '@inertiajs/inertia';
import axios from 'axios';

// Recibe las props compartidas desde Inertia.js
defineProps({
  flipbooks: Array, // Flipbooks recibidos desde el servidor
});

const loading = ref(true);
const inCart = ref([]); // Arreglo de flipbooks que ya están en el carrito

// Al montar el componente, verifica los ítems en el carrito
onMounted(() => {
  console.log('Inicializando Store/Index.vue...');
  loading.value = false;
  checkCartItems();
});

// Función para verificar los ítems que ya están en el carrito
async function checkCartItems() {
  try {
    const response = await axios.get('/carrito/items');
    
    // Asegurarse de que 'cartItems' exista y sea un arreglo antes de mapearlo
    if (response.data && Array.isArray(response.data.cartItems)) {
      inCart.value = response.data.cartItems.map((item) => item.purchasable_id);
      console.log('Ítems en el carrito:', inCart.value);
    } else {
      console.warn('No se encontraron ítems en el carrito:', response.data);
      inCart.value = [];
    }
  } catch (error) {
    console.error('Error al verificar los ítems del carrito:', error.response?.data || error.message);
  }
}



// Función para obtener la URL de la imagen de portada
function getCoverImageUrl(coverImage) {
  return `/storage/${coverImage}`;
}

// Función para formatear el precio
function formatCurrency(amount) {
  return new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN' }).format(amount);
}

// Función para agregar un flipbook al carrito
async function addToCart(flipbookId) {
  try {
    const response = await axios.post(`/carrito/add/${flipbookId}`);
    if (response.data.message === 'Ítem agregado al carrito') {
      inCart.value.push(flipbookId);
      console.log('Flipbook agregado al carrito:', flipbookId);
    } else {
      console.log('El ítem ya está en el carrito:', flipbookId);
    }
  } catch (error) {
    console.error('Error al agregar al carrito:', error.response?.data || error.message);
    alert('Error al agregar al carrito.');
  }
}

// Función para redirigir al carrito
function goToCart() {
  Inertia.visit('/carrito');
}
</script>
