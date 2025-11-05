<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ref, computed, watch } from 'vue';

const props = defineProps({
  activations: {
    type: Array,
    default: () => [],
  },
});

const pageSize = 10;
const selectedPublication = ref('');
const currentPage = ref(1);

const publicationOptions = computed(() => {
  const allNames = props.activations.map(act => act.publication_name).filter(Boolean);
  return [...new Set(allNames)].sort();
});

function parseFlipbookNumber(title) {
  const match = title.match(/(\d+)/);
  return match ? parseInt(match[1]) : 0;
}

const sortedActivations = computed(() =>
  [...props.activations].sort(
    (a, b) => parseFlipbookNumber(b.product_name) - parseFlipbookNumber(a.product_name)
  )
);

const filteredActivations = computed(() =>
  sortedActivations.value.filter(act =>
    !selectedPublication.value || act.publication_name === selectedPublication.value
  )
);

const paginatedItems = computed(() => {
  const start = (currentPage.value - 1) * pageSize;
  return filteredActivations.value.slice(start, start + pageSize);
});

const totalPages = computed(() => Math.ceil(filteredActivations.value.length / pageSize));

watch(selectedPublication, () => {
  currentPage.value = 1;
});

const nextPage = () => {
  if (currentPage.value < totalPages.value) currentPage.value++;
};
const prevPage = () => {
  if (currentPage.value > 1) currentPage.value--;
};
</script>

<template>
  <Head title="Claves de Activación" />

  <AuthenticatedLayout>
    <template #header>
      <h2 class="text-xl font-semibold leading-tight text-gray-800">
        Mis Claves de Activación
      </h2>
    </template>

    <div class="py-5 max-w-7xl mx-auto sm:px-6 lg:px-8">
      <div class="mb-6">
        <label class="block text-gray-700 mb-1">Filtrar por publicación:</label>
        <select v-model="selectedPublication" class="border rounded px-3 py-2">
          <option value="">Todas las publicaciones</option>
          <option v-for="name in publicationOptions" :key="name" :value="name">{{ name }}</option>
        </select>
      </div>

      <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg p-4 mb-4 mt-5">
        <div v-if="paginatedItems.length > 0">
          <table class="table-auto w-full">
            <thead>
              <tr>
                <th class="px-4 py-2 text-left">Título</th>
                <th class="px-4 py-2 text-left">Clave de Activación</th>
                <th class="px-4 py-2 text-left">Activaciones Restantes</th>
                <th class="px-4 py-2 text-left">Descarga PC</th>
                <th class="px-4 py-2 text-left">Descarga USB</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(act, idx) in paginatedItems" :key="act.id">
                <td class="px-4 py-2">{{ act.product_name }}</td>
                <td class="px-4 py-2">{{ act.activation_key }}</td>
                <td class="px-4 py-2">{{ act.numact }}</td>
                <td class="px-4 py-2">
                  <a v-if="act.pc_download_url" :href="act.pc_download_url" target="_blank" class="text-blue-500 underline">
                    Descargar PC
                  </a>
                </td>
                <td class="px-4 py-2">
                  <a v-if="act.usb_download_url" :href="act.usb_download_url" target="_blank" class="text-blue-500 underline">
                    Descargar USB
                  </a>
                </td>
              </tr>
            </tbody>
          </table>

          <div class="mt-4 flex items-center space-x-2">
            <button class="bg-gray-300 px-3 py-1 rounded hover:bg-gray-400" @click="prevPage" :disabled="currentPage <= 1">
              Anterior
            </button>
            <span>Página {{ currentPage }} de {{ totalPages }}</span>
            <button class="bg-gray-300 px-3 py-1 rounded hover:bg-gray-400" @click="nextPage" :disabled="currentPage >= totalPages">
              Siguiente
            </button>
          </div>
        </div>
        <div v-else class="text-gray-700">
          <p>No tienes claves de activación disponibles.</p>
        </div>
      </div>

      <div class="mt-6 p-4 bg-blue-50 border border-blue-200 rounded">
        <h3 class="text-lg font-bold mb-2 text-blue-800">¿No puedes activar en línea?</h3>
        <p class="text-blue-700">
          Si tienes problemas con la activación en línea, puedes generar tu clave de activación <strong>Offline</strong>.
        </p>
        <p class="mt-2">
          <Link
            href="/offline-activation"
            class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-500 hover:text-white"
            style="text-decoration: none;"
          >
            Ir a Activación Offline
          </Link>
        </p>
      </div>
    </div>
  </AuthenticatedLayout>
</template>

<style scoped>
.table-auto {
  width: 100%;
  border-collapse: collapse;
}
th,
td {
  border: 1px solid #ddd;
  padding: 8px;
}
th {
  background-color: #f3f3f3;
}
tbody tr:hover {
  background-color: #f1f5f9;
}
</style>
