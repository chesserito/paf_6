<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { Head, Link, usePage } from '@inertiajs/vue3'
import { ref, computed } from 'vue'
import { Inertia } from '@inertiajs/inertia'

const {
  publications = [],
  flipbooks = null,
  cartItemCount = 0,
  selectedPublicationId: initialPublicationId = null,
} = usePage().props

const selectedPublicationId = ref(initialPublicationId)
const searchYear = ref('')
const searchKeyword = ref('')
const searchEdition = ref('')

const hasFlipbooks = computed(() => flipbooks && flipbooks.data && flipbooks.data.length > 0)
const flipbooksList = computed(() => flipbooks?.data ?? [])

function formatCurrency(amount) {
  return new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN' }).format(amount)
}

function getCoverImageUrl(coverImage) {
  return coverImage ? `/storage/${coverImage}` : ''
}

function selectPublication(pubId) {
  if (pubId !== selectedPublicationId.value) {
    selectedPublicationId.value = pubId
    Inertia.get('/tienda', { publication_id: pubId }, {
      preserveState: false,
      preserveScroll: true,
    })
  }
}

function submitSearch() {
  Inertia.get('/tienda', {
    publication_id: selectedPublicationId.value,
    year: searchYear.value,
    keyword: searchKeyword.value,
    edition: searchEdition.value,
  }, {
    preserveState: false,
    preserveScroll: true,
  })
}
</script>

<template>
  <Head title="Tienda" />
  <AuthenticatedLayout>
    <template #header>
      <h2 class="text-xl font-semibold leading-tight text-gray-800">Tienda de Flipbooks</h2>
    </template>

    <div class="py-5 max-w-7xl mx-auto sm:px-6 lg:px-8">

      <!-- Mostrar título solo si NO hay publicación seleccionada -->
      <div v-if="!selectedPublicationId" class="mb-6 text-center">
        <h3 class="text-2xl font-semibold text-gray-900">Da clic en la publicación que deseas adquirir</h3>
      </div>

      <!-- Mostrar selección de publicaciones solo si no hay publicación seleccionada -->
      <div v-if="!selectedPublicationId" class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div
          v-for="pub in publications"
          :key="pub.id"
          class="cursor-pointer bg-white rounded-lg shadow p-4 flex flex-col items-center"
          @click="selectPublication(pub.id)"
        >
          <h3 class="text-lg font-bold mb-2">{{ pub.name }}</h3>
          <img
            v-if="pub.latest_flipbook?.cover_image"
            :src="getCoverImageUrl(pub.latest_flipbook.cover_image)"
            alt="Portada más reciente"
            class="w-full h-48 object-contain rounded"
          />
          <p v-else class="text-gray-500 italic">Sin flipbooks disponibles</p>
        </div>
      </div>

      <!-- Mostrar filtro y flipbooks si hay publicación seleccionada -->
      <div v-else>


  <!-- Botón para cambiar la publicación -->
  <div class="mb-4">
    <button
      type="button"
      class="bg-red-500 text-white px-4 py-2 rounded hover:bg-red-600 transition"
      @click="selectedPublicationId = null"
    >
      Selecciona otra publicación
    </button>
  </div>


        <div class="bg-white shadow-sm sm:rounded-lg p-6 mb-5">
          <form @submit.prevent="submitSearch" class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
              <label for="year" class="block text-gray-700">Año</label>
              <input
                type="number"
                v-model="searchYear"
                id="year"
                class="mt-1 block w-full border-gray-300 rounded-md"
                placeholder="Ej. 2022"
              />
            </div>
            <div>
              <label for="keyword" class="block text-gray-700">Palabra clave</label>
              <input
                type="text"
                v-model="searchKeyword"
                id="keyword"
                class="mt-1 block w-full border-gray-300 rounded-md"
                placeholder="Ej. ISR"
              />
            </div>
            <div>
              <label for="edition" class="block text-gray-700">Número de edición</label>
              <input
                type="text"
                v-model="searchEdition"
                id="edition"
                class="mt-1 block w-full border-gray-300 rounded-md"
                placeholder="Ej. PAF 640"
              />
            </div>
            <div class="flex items-end">
              <button
                type="submit"
                class="w-full bg-blue-600 text-white py-2 px-4 rounded hover:bg-blue-500 transition"
              >
                Buscar
              </button>
            </div>
          </form>
        </div>

        <div class="bg-white shadow-sm sm:rounded-lg p-6">
          <div v-if="!hasFlipbooks" class="text-center text-gray-900">
            No hay flipbooks disponibles para esta publicación.
          </div>

          <div v-else class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div
              v-for="flipbook in flipbooksList"
              :key="flipbook.id"
              class="flipbook-item bg-white rounded-lg p-6 shadow hover:shadow-lg transition"
            >
              <img
                v-if="flipbook.cover_image"
                :src="getCoverImageUrl(flipbook.cover_image)"
                alt="Portada"
                class="w-full h-auto max-h-64 object-contain rounded-lg shadow-lg"
              />
              <h2 class="text-xl font-semibold text-gray-900 mt-4">{{ flipbook.title }}</h2>
              <p class="text-gray-700 mb-2">{{ flipbook.description }}</p>
              <p class="text-gray-700 font-bold">{{ formatCurrency(flipbook.price) }} MXN</p>
              <Link
                :href="`/tienda/${flipbook.id}`"
                class="w-full text-center bg-blue-600 text-white py-2 px-4 rounded mt-2 hover:bg-blue-500 transition"
              >
                Ver detalles
              </Link>
            </div>
          </div>

          <div v-if="flipbooks?.last_page > 1" class="mt-8 flex justify-center space-x-4">
            <Link
              v-if="flipbooks.prev_page_url"
              :href="flipbooks.prev_page_url"
              class="bg-gray-300 text-gray-700 px-3 py-1 rounded hover:bg-gray-400"
            >
              &larr; Anterior
            </Link>
            <Link
              v-if="flipbooks.next_page_url"
              :href="flipbooks.next_page_url"
              class="bg-gray-300 text-gray-700 px-3 py-1 rounded hover:bg-gray-400"
            >
              Siguiente &rarr;
            </Link>
          </div>
        </div>
      </div>

    </div>
  </AuthenticatedLayout>
</template>

<style scoped>
.flipbook-item {
  max-width: 250px;
}

.flipbook-image {
  width: 100%;
  height: auto;
  object-fit: cover;
  border-radius: 8px;
}

.loading-spinner {
  text-align: center;
  font-size: 18px;
  padding: 20px;
}

.cart-icon {
  position: relative;
  display: inline-block;
}

.cart-icon img {
  width: 32px;
  height: 32px;
}

.cart-item-count {
  position: absolute;
  top: -8px;
  right: -8px;
  background-color: red;
  color: white;
  border-radius: 50%;
  padding: 2px 6px;
  font-size: 12px;
  font-weight: bold;
  display: flex;
  align-items: center;
  justify-content: center;
}
</style>
