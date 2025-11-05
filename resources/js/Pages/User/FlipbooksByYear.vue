<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

const props = defineProps({
  flipbooks: {
    type: Object,
    default: () => ({ data: [], current_page: 1, last_page: 1 }),
  },
  year: [Number, String],
  publicationName: String,
});
</script>

<template>
  <Head :title="`${publicationName} – Ediciones del año ${year}`" />

  <AuthenticatedLayout>
    <template #header>
      <h2 class="text-xl font-semibold leading-tight text-gray-800">
        {{ publicationName }} – Ediciones del año {{ year }}
      </h2>
    </template>

    <div class="py-5">
      <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">

        <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
          <div class="flex p-3 text-gray-900">
            <h2 class="text-xl font-bold mb-1 text-gray-700">
              {{ publicationName }} – Año {{ year }}
            </h2>
          </div>
        </div>

        <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg p-6 mt-5">

          <div v-if="flipbooks.data.length === 0" class="text-center text-gray-500">
            No se encontraron flipbooks para este año.
          </div>

          <div v-else class="grid grid-cols-1 md:grid-cols-3 gap-8">
            <div
              v-for="flipbook in flipbooks.data"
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

          <div v-if="flipbooks.last_page > 1" class="mt-8 flex justify-center">
            <ul class="inline-flex items-center">
              <li v-for="page in flipbooks.last_page" :key="page">
                <Link
                  :href="`/hemeroteca/${flipbooks.data[0]?.publication_id}/${year}?page=${page}`"
                  :class="{
                    'px-4 py-2 border text-gray-700 hover:bg-gray-200': true,
                    'font-bold bg-gray-300': page === flipbooks.current_page,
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
