<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { Inertia } from '@inertiajs/inertia';
import { ref, computed, watch } from 'vue';

const props = defineProps({
  flipbooks: { type: Object, default: () => ({ data: [], links: [] }) },
  publications: { type: Array, default: () => [] },
  selectedPublicationId: { type: [String, Number], default: null },
});

const isLoading = ref(false);
const error = ref(null);

const flipbooksData = computed(() => props.flipbooks?.data ?? []);
const flipbooksLinks = computed(() => props.flipbooks?.links ?? []);
const selectedPublicationId = ref(props.selectedPublicationId || '');

const deleteFlipbook = async (id) => {
  if (confirm('¿Estás seguro de que quieres eliminar este flipbook?')) {
    isLoading.value = true;
    error.value = null;
    try {
      await Inertia.delete(`/admin/flipbooks/${id}`, {
        onSuccess: () => {
          Inertia.reload({ preserveScroll: true });
        }
      });
    } catch (err) {
      console.error('Error al eliminar el flipbook:', err);
      error.value = 'Hubo un error al eliminar el flipbook.';
    } finally {
      isLoading.value = false;
    }
  }
};

const descargarJsonsPublicacion = () => {
  if (!selectedPublicationId.value) {
    alert('Por favor, selecciona una publicación primero.');
    return;
  }

  isLoading.value = true;
  error.value = null;

  // Abrir la URL para descargar el ZIP (que crearemos en backend)
  window.open(`/admin/flipbooks/download-json-all/${selectedPublicationId.value}`, '_blank');

  // Opcional: quitar loading después de un tiempo (no se sabe si terminó)
  setTimeout(() => {
    isLoading.value = false;
  }, 2000);
};


const goToPage = (url) => {
  if (url) {
    Inertia.get(url, { publication_id: selectedPublicationId.value }, { preserveScroll: true });
  }
};

const filtrarPorPublicacion = () => {
  Inertia.get('/admin/flipbooks', { publication_id: selectedPublicationId.value }, { preserveScroll: true });
};
</script>

<template>
  <Head title="Gestión de Flipbooks" />

  <AdminLayout>
    <div class="py-5">
      <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">

        <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg mb-4">
          <div class="grid grid-cols-2">
            <div class="flex items-center p-3 text-gray-900">
              <h2 class="text-xl font-bold text-gray-700">Gestión de Flipbooks</h2>
            </div>
            <div class="flex justify-end items-center space-x-2">

            <button
              @click="descargarJsonsPublicacion"
              class="custom-button-crud"
              :disabled="!selectedPublicationId || isLoading"
              title="Descargar todos los JSON de esta publicación"
            >
              Descargar todos los JSON
            </button>


              <!-- Select para publicaciones -->
              <select v-model="selectedPublicationId" @change="filtrarPorPublicacion"
                class="border px-3 py-2 rounded mr-2 min-w-[200px]">
                <option value="">-- Selecciona publicación --</option>
                <option v-for="pub in publications" :key="pub.id" :value="pub.id">
                  {{ pub.name }}
                </option>
              </select>
              <Link href="/admin/flipbooks/create" class="custom-button-crud">
                Crear Flipbook
              </Link>
            </div>
          </div>
        </div>

        <div class="overflow-x-auto bg-white shadow-sm sm:rounded-lg mt-2">
          <div class="p-6 text-gray-900">
            <div v-if="isLoading" class="text-center py-4">
              <p>Cargando flipbooks...</p>
            </div>
            <div v-if="error" class="text-red-500 text-center py-4">
              <p>{{ error }}</p>
            </div>

            <table v-if="!isLoading && flipbooksData.length > 0" class="table-auto w-full bg-white shadow-lg rounded-lg">
              <thead>
                <tr>
                  <th class="px-4 py-2 text-left">Nombre</th>
                  <th class="px-4 py-2 text-left">Descripción</th>
                  <th class="px-4 py-2 text-left">Precio</th>
                  <th class="px-4 py-2 text-left">Publicación</th>
                  <th class="px-4 py-2 text-left">Categoría</th>
                  <th class="px-4 py-2 text-left">Descargar JSON</th>
                  <th class="px-4 py-2 text-left">EXE PC</th>
                  <th class="px-4 py-2 text-left">EXE USB</th>
                  <th class="px-4 py-2 text-left">Acciones</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="flipbook in flipbooksData" :key="flipbook.id">
                  <td>
                    <Link :href="`/user-flipbooks/viewer/${flipbook.id}`" class="text-blue-500 hover:underline">
                      {{ flipbook.title }}
                    </Link>
                  </td>
                  <td>{{ flipbook.description }}</td>
                  <td>{{ flipbook.price }}</td>
                  <td>
                    <span v-if="flipbook.publication">
                      {{ flipbook.publication.name }}
                    </span>
                    <span v-else class="text-red-500">Sin publicación</span>
                  </td>
                  <td>
                    {{ flipbook.category ? flipbook.category.name : 'Sin categoría' }}
                  </td>
                  <td>
                    <a :href="`/admin/flipbooks/${flipbook.id}/json`"
                      class="bg-blue-500 text-white px-2 py-1 rounded hover:bg-blue-700">
                      Descargar JSON
                    </a>
                  </td>
                  <td>
                    <div class="flex items-center">
                      <template v-if="flipbook.exe_pc_path">
                        <a :href="`/storage/${flipbook.exe_pc_path}`" class="text-blue-500 hover:underline" download>
                          Descargar
                        </a>
                      </template>
                      <template v-else>
                        <span class="text-red-500">Subir archivo</span>
                      </template>
                    </div>
                  </td>
                  <td>
                    <div class="flex items-center">
                      <template v-if="flipbook.exe_usb_path">
                        <a :href="`/storage/${flipbook.exe_usb_path}`" class="text-blue-500 hover:underline" download>
                          Descargar
                        </a>
                      </template>
                      <template v-else>
                        <span class="text-red-500">Subir archivo</span>
                      </template>
                    </div>
                  </td>
                  <td>
                    <Link :href="`/admin/flipbooks/${flipbook.id}/edit`" class="text-blue-500 hover:underline">
                      Editar
                    </Link>
                    <button @click="deleteFlipbook(flipbook.id)" class="ml-4 text-red-500 hover:underline">
                      Eliminar
                    </button>
                  </td>
                </tr>
              </tbody>
            </table>

            <div v-if="!isLoading && flipbooksData.length === 0" class="py-4 text-center">
              <p>No hay flipbooks disponibles para la publicación seleccionada.</p>
            </div>

            <div class="flex justify-center mt-4 space-x-2">
              <template v-for="link in flipbooksLinks" :key="link.url + link.label">
                <button v-if="link.url"
                  :class="['px-3 py-1 rounded border', link.active ? 'bg-blue-500 text-white' : 'bg-white text-gray-700 hover:bg-gray-200']"
                  @click="goToPage(link.url)" v-html="link.label"></button>
                <span v-else class="px-3 py-1 text-gray-500" v-html="link.label"></span>
              </template>
            </div>
          </div>
        </div>

      </div>
    </div>
  </AdminLayout>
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

.custom-button-crud {
  display: block;
  width: 300px;
  background-color: #15803d;
  color: #ffffff;
  font-weight: bold;
  text-align: center;
  padding: 0.5rem 1rem;
  border-radius: 0.5rem;
  margin: 0.5rem;
  text-decoration: none;
  transition: background-color 0.3s ease;
  width: auto;
}

.custom-button-crud:hover {
  background-color: #22c55e;
  text-decoration: none;
  color: #ffffff;
}
</style>
