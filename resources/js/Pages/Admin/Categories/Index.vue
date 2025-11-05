<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link, usePage, router } from '@inertiajs/vue3';
import { ref } from 'vue';

// 1️⃣ Definir los props que enviaremos desde el controller
const props = defineProps({
  publications:        Array,
  initialCategories:   Array,
  selectedPublicationId: { type: [Number, null], default: null },
});

const publications = props.publications;
const categories   = ref(props.initialCategories);
const selectedPublication = ref(props.selectedPublicationId);

// 2️⃣ Cuando cambie el select, recargamos con el filtro
function changePublication() {
  router.get(
    '/admin/categories',
    { publication_id: selectedPublication.value },
    { preserveState: true, preserveScroll: true }
  );
}

// 3️⃣ Borrar categoría
async function deleteCategory(id) {
  if (!confirm('¿Seguro que quieres eliminar esta categoría?')) return;
  await router.delete(`/admin/categories/${id}`);
  categories.value = categories.value.filter(c => c.id !== id);
}
</script>

<template>
  <Head title="Gestión de Categorías" />

  <AdminLayout>
    <template #header>
      <h2 class="text-2xl font-bold">Categorías</h2>
    </template>

    <div class="p-6 space-y-6 max-w-7xl mx-auto">
      <!-- Filtro de publicación -->
      <div class="flex items-center space-x-2">
        <label class="font-medium">Filtrar por publicación:</label>
        <select
          v-model="selectedPublication"
          @change="changePublication"
          class="border rounded px-2 py-1"
        >
          <option :value="null">— Todas —</option>
          <option
            v-for="pub in publications"
            :key="pub.id"
            :value="pub.id"
          >
            {{ pub.name }}
          </option>
        </select>
      </div>

      <!-- Botón crear -->
      <div class="flex justify-end">
        <Link
          href="/admin/categories/create"
          class="bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-4 rounded"
        >Crear Categoría</Link>
      </div>

      <!-- Tabla -->
      <div class="overflow-x-auto bg-white rounded shadow">
        <table class="min-w-full">
          <thead class="bg-gray-200 text-gray-700">
            <tr>
              <th class="px-4 py-2 text-left">Nombre</th>
              <th class="px-4 py-2 text-left">Publicación</th>
              <th class="px-4 py-2 text-left">Acciones</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="cat in categories" :key="cat.id" class="border-t hover:bg-gray-50">
              <td class="px-4 py-2">{{ cat.name }}</td>
              <td class="px-4 py-2">
                {{ cat.publication?.name ?? '—' }}
              </td>
              <td class="px-4 py-2 space-x-2">
                <Link
                  :href="`/admin/categories/${cat.id}/edit`"
                  class="text-blue-600 hover:underline"
                >Editar</Link>
                <button
                  @click="deleteCategory(cat.id)"
                  class="text-red-600 hover:underline"
                >Eliminar</button>
              </td>
            </tr>
            <tr v-if="categories.length === 0">
              <td colspan="3" class="text-center py-8 text-gray-500">
                No hay categorías para mostrar.
              </td>
            </tr>
          </tbody>
        </table>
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

.custom-button-back {
  display: block;
  width: 300px;
  /* Ancho fijo */
  background-color: #1d4ed8;
  /* azul oscuro */
  color: #ffffff;
  /* Texto blanco */
  font-weight: bold;
  text-align: center;
  padding: 0.5rem 1rem;
  /* Equivalente a py-2 px-4 */
  border-radius: 0.5rem;
  /* Equivalente a rounded */
  margin: 0.5rem;
  /* Equivalente a m-2 */
  text-decoration: none;
  /* Quitar subrayado */
  transition: background-color 0.3s ease;
  /* Transición suave */
  width: auto;
  /* El ancho será flexible */
}

.custom-button-back:hover {
  background-color: #3b82f6;
  /* azul más claro al pasar el mouse */
  text-decoration: none;
  /* Asegurar que no aparezca subrayado */
  color: #ffffff;
  /* Mantener texto blanco */
}

.custom-button-crud {
  display: block;
  width: 300px;
  /* Ancho fijo */
  background-color: #15803d;
  /* azul oscuro */
  color: #ffffff;
  /* Texto blanco */
  font-weight: bold;
  text-align: center;
  padding: 0.5rem 1rem;
  /* Equivalente a py-2 px-4 */
  border-radius: 0.5rem;
  /* Equivalente a rounded */
  margin: 0.5rem;
  /* Equivalente a m-2 */
  text-decoration: none;
  /* Quitar subrayado */
  transition: background-color 0.3s ease;
  /* Transición suave */
  width: auto;
  /* El ancho será flexible */
}

.custom-button-crud:hover {
  background-color: #22c55e;
  /* azul más claro al pasar el mouse */
  text-decoration: none;
  /* Asegurar que no aparezca subrayado */
  color: #ffffff;
  /* Mantener texto blanco */
}
</style>
