<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

// Props recibidas desde el servidor
const props = defineProps({
  subscriptionFlipbooks: {
    type: Object, // La estructura de los flipbooks que viene paginada
    default: () => ({ data: [], current_page: 1, last_page: 1 }),
  },
});


</script>

<template>
  <Head title="Revistas de Suscripción" />

  <AuthenticatedLayout>
    <template #header>
      <h2 class="text-xl font-semibold leading-tight text-gray-800">Mis Revistas de Suscripción</h2>
    </template>

    <div class="py-5">
      <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
        <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg p-6">
          <h2 class="text-xl font-bold mb-1 text-gray-700">Revistas de Suscripción wew</h2>
          
          <!-- Mostrar mensaje si no se encuentran flipbooks -->
          <div v-if="subscriptionFlipbooks.data.length === 0" class="text-center text-gray-500 mt-8">
            No se encontraron revistas de suscripción.
          </div>

          <!-- Mostrar los flipbooks -->
          <div v-else class="grid grid-cols-1 md:grid-cols-3 gap-8 mt-8">
            <div
              v-for="flipbook in subscriptionFlipbooks.data"
              :key="flipbook.id"
              class="bg-white shadow-lg rounded-lg p-4 transition transform hover:scale-105"
            >
              <img
                :src="`/storage/${flipbook.cover_image}`"
                alt="Imagen de portada"
                class="w-full h-auto object-cover rounded shadow-lg hover:shadow-2xl"
              />
              <h3 class="text-xl font-bold mt-4">{{ flipbook.title }}</h3>
              <p class="mt-2">{{ flipbook.description }}</p>
              <Link 
                :href="`/user-flipbooks/viewer/${flipbook.id}`" 
                target="_blank" 
                class="block mt-4 text-blue-500 hover:underline"
              >
                Visualizar
              </Link>
            </div>
          </div>

          <!-- Paginación -->
          <div v-if="subscriptionFlipbooks.last_page > 1" class="mt-8 flex justify-center">
            <ul class="inline-flex items-center">
              <li v-for="page in subscriptionFlipbooks.last_page" :key="page">
                <Link
                  :href="`/subscription-flipbooks?page=${page}`"
                  :class="{
                    'px-4 py-2 border text-gray-700 hover:bg-gray-200': true,
                    'font-bold bg-gray-300': page === subscriptionFlipbooks.current_page,
                  }"
                >
                  {{ page }}
                </Link>
              </li>
            </ul>
          </div>

        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>
