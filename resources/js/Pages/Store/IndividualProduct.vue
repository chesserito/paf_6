<script setup>
import { ref, onMounted } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { Inertia } from '@inertiajs/inertia';

// Props que vienen desde el backend via Inertia
const props = defineProps({
  flipbook: {
    type: Object,
    default: () => ({}),
  },
});

const loading = ref(false);
const flipbook = ref(props.flipbook || {});
const { url } = usePage();

async function fetchFlipbookDetails(id) {
  loading.value = true;
  try {
    const response = await fetch(`/api/store/flipbooks/${id}`);
    if (!response.ok) throw new Error('Error al cargar detalles');
    flipbook.value = await response.json();
  } catch (error) {
    console.error(error);
  } finally {
    loading.value = false;
  }
}

// Si no tienes los datos iniciales, puedes cargar por ID
onMounted(() => {
  if (!flipbook.value.id) {
    const id = url.split('/').pop(); 
    fetchFlipbookDetails(id);
  }
});

function formatCurrency(amount) {
  return new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN' }).format(amount);
}

function addToCart(flipbookId) {
  Inertia.post(`/tienda/${flipbookId}/add-to-cart`, {}, {
    onSuccess: () => {
      alert(`Flipbook agregado al carrito.`);
    },
    onError: (error) => {
      console.error('Error al agregar al carrito:', error);
      alert('No se pudo agregar al carrito.');
    }
  });
}
</script>

<template>
  <div class="product-details-container max-w-3xl mx-auto p-6 bg-white rounded shadow">
    <h1 class="text-3xl font-bold mb-6">{{ flipbook.title || "Cargando título..." }}</h1>
    
    <div v-if="loading" class="loading-spinner">Cargando detalles del flipbook...</div>
    
    <div v-else>
      <img v-if="flipbook.cover_image" :src="`/storage/${flipbook.cover_image}`" alt="Cover Image" class="flipbook-image rounded" />
      <p class="text-lg mt-4">{{ flipbook.description }}</p>
      <p class="text-2xl font-semibold mt-4">Precio: {{ formatCurrency(flipbook.price) }}</p>
      
      <button
        v-if="flipbook.id"
        @click="addToCart(flipbook.id)"
        class="btn btn-primary mt-6 px-6 py-3 bg-blue-600 text-white rounded hover:bg-blue-500 transition"
      >
        Comprar
      </button>
    </div>
  </div>
</template>

<style scoped>
.product-details-container {
  padding: 20px;
}

.flipbook-image {
  width: 100%;
  max-height: 400px;
  object-fit: contain;
  border-radius: 8px;
}

.loading-spinner {
  text-align: center;
  font-size: 18px;
  padding: 20px;
}
</style>
