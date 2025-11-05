<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import axios from 'axios';

// Extraemos props de Inertia
const page = usePage();
const publications = page.props.publications || [];
const plansFromServer = page.props.plans || [];
const publicationFromServer = page.props.publication || null;
const initialCartCount = page.props.cartItemCount ?? 0;

// refs reactivas
const selectedPublication = ref(publicationFromServer);
const plans = ref(plansFromServer);
const cartItemCount = ref(initialCartCount);

// Si cambian los props en una navegación Inertia, actualizamos nuestras refs
watch(
  () => page.props.publication,
  (newPub) => {
    selectedPublication.value = newPub;
  }
);
watch(
  () => page.props.plans,
  (newPlans) => {
    plans.value = newPlans;
  }
);
watch(
  () => page.props.cartItemCount,
  (newCount) => {
    cartItemCount.value = newCount ?? 0;
  }
);

// Formatea moneda MXN
function formatCurrency(amount) {
  return new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN' }).format(amount);
}

// Navega a planes de una publicación específica
function selectPublication(pubId) {
  window.location.href = `/suscripciones/publicacion/${pubId}`;
}

// Regresa a la lista de publicaciones
function backToPublications() {
  window.location.href = `/suscripciones`;
}

// Agrega un plan al carrito vía AJAX y actualiza contador
async function addToCart(planId) {
  try {
    const { data } = await axios.post(`/suscripciones/${planId}/add-to-cart`);
    if (data.cartItemCount !== undefined) {
      cartItemCount.value = data.cartItemCount;
    }
    console.log(`Plan ${planId} agregado al carrito.`);
  } catch (e) {
    alert('Error al agregar al carrito.');
  }
}
</script>

<template>
  <Head title="Suscripciones" />

  <AuthenticatedLayout>
    <template #header>
      <div class="flex justify-between items-center">
        <h2 class="text-xl font-semibold">Suscripciones</h2>
        <Link href="/cart" class="relative text-2xl">
          🛒
          <span
            v-if="cartItemCount > 0"
            class="absolute -top-2 -right-3 bg-red-600 text-white text-xs font-bold px-2 py-0.5 rounded-full"
          >
            {{ cartItemCount }}
          </span>
        </Link>
      </div>
    </template>

    <div class="py-5 max-w-7xl mx-auto sm:px-6 lg:px-8">
      <!-- Selección de publicación -->
      <div v-if="!selectedPublication">
        <h2 class="mb-6 text-lg font-semibold">Selecciona la publicación</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
          <div
            v-for="pub in publications"
            :key="pub.id"
            class="cursor-pointer bg-white rounded-lg shadow p-4 flex flex-col items-center"
            @click="selectPublication(pub.id)"
          >
            <h3 class="text-lg font-bold mb-2">{{ pub.name }}</h3>
            <img
              v-if="pub.logo"
              :src="pub.logo"
              alt="Logo publicación"
              class="w-full h-32 object-contain rounded"
            />
            <p v-else class="text-gray-500 italic">Sin logo</p>
          </div>
        </div>
      </div>

      <!-- Listado de planes -->
      <div v-else>
        <button
          @click="backToPublications"
          class="mb-6 text-blue-600 underline hover:text-blue-800"
        >
          ← Cambiar publicación
        </button>
        <h2 class="text-xl font-semibold mb-4">Planes para {{ selectedPublication.name }}</h2>

        <div v-if="plans.length === 0" class="text-center text-gray-700">
          No hay planes disponibles.
        </div>

        <div v-else class="grid grid-cols-1 md:grid-cols-3 gap-6">
          <div
            v-for="plan in plans"
            :key="plan.id"
            class="bg-white rounded-lg p-6 shadow hover:shadow-lg transition flex flex-col"
          >
            <h3 class="text-lg font-semibold mb-2">{{ plan.name }}</h3>
            <p class="mb-4 text-gray-700 flex-grow">{{ plan.description }}</p>
            <p class="mb-4 font-bold">{{ formatCurrency(plan.price) }}</p>
            <button
              @click="addToCart(plan.id)"
              class="w-full bg-green-600 text-white py-2 rounded hover:bg-green-500 transition"
            >
              Agregar al carrito
            </button>
          </div>
        </div>

        <!-- Botón ir al carrito -->
        <div v-if="cartItemCount > 0" class="text-right mt-8">
          <Link
            href="/cart"
            class="inline-block bg-blue-600 text-white py-2 px-4 rounded hover:bg-blue-500 transition"
          >
            Ir al carrito ({{ cartItemCount }})
          </Link>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>
