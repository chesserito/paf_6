<script setup>
import { ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';

// Props recibidas desde el servidor
const props = defineProps({
  yearsByPublication: Object, // agrupado por publicación_id
});

// Redirige al año seleccionado dentro de una publicación
const goToYear = (publicationId, year) => {
  if (publicationId && year) {
    router.visit(`/hemeroteca/${publicationId}/${year}`);
  }
};
</script>

<template>
  <Head title="Hemeroteca" />

  <AuthenticatedLayout>
    <template #header>
      <h2 class="text-xl font-semibold leading-tight text-gray-800">Hemeroteca</h2>
    </template>

    <div class="py-5">
      <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">

        <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg p-6 mt-5">

          <!-- Mostrar mensaje si no hay publicaciones -->
          <div v-if="!Object.keys(yearsByPublication).length" class="text-center text-gray-500">
            No se encontraron publicaciones con contenido.
          </div>

          <!-- Agrupado por publicación -->
          <div v-else>
            <div
              v-for="(data, pubId) in yearsByPublication"
              :key="pubId"
              class="mb-10 border-b pb-6"
            >
              <h3 class="text-xl font-bold text-gray-700 mb-4">
                {{ data.publication }}
              </h3>

              <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <button
                  v-for="year in data.years"
                  :key="year"
                  @click="goToYear(pubId, year)"
                  class="bg-blue-500 text-white font-semibold py-2 px-4 rounded-md hover:bg-blue-600 transition-colors"
                >
                  {{ year }}
                </button>
              </div>
            </div>
          </div>

        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>
