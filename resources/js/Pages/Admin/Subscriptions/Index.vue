<script setup>
import { ref, computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Inertia } from '@inertiajs/inertia';

// Extraemos los props que nos envía el servidor
const { props } = usePage();

// Lista original de planes y de publicaciones
const plans = ref(props.plans);
const publications = ref(props.publications);

// Estado del filtro: null = todas, o el id de la publicación seleccionada
const selectedPublicationId = ref(null);

// Computed que devuelve sólo los planes cuya publication.id coincida,
// o todos si selectedPublicationId es null
const filteredPlans = computed(() => {
  if (!selectedPublicationId.value) {
    return plans.value;
  }
  return plans.value.filter(
    plan => plan.publication && plan.publication.id === selectedPublicationId.value
  );
});

// Eliminar un plan
function deletePlan(id) {
  if (!confirm('¿Estás seguro de que deseas eliminar este plan de suscripción?')) return;
  Inertia.delete(`/admin/subscriptions/${id}`, {
    onFinish: () => Inertia.reload(),
    onError: () => alert('Error al eliminar el plan. Inténtalo de nuevo más tarde.'),
  });
}
</script>

<template>
  <Head title="Planes de Suscripción" />

  <AdminLayout>
    <template #header>
      <h1 class="text-2xl font-bold mb-4">Planes de Suscripción</h1>
    </template>

    

    <div class="p-6 space-y-6">
      <!-- Filtro de publicación -->
        <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
          <div class="grid grid-cols-2">
            <div class="flex p-3 text-gray-900">
              <h2 class="text-xl font-bold mb-1 text-gray-700">Gestión de Planes de Suscripción</h2>
            </div>
            <div class="flex justify-end">
              <Link
                href="/admin/subscriptions/create"
                class="bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-4 rounded m-2"
              >
                Crear Nuevo Plan de Suscripción
              </Link>
            </div>
          </div>
        </div>
      
      <div class="flex items-center space-x-2">
        <label class="font-medium">Filtrar por publicación:</label>
        <select
          v-model="selectedPublicationId"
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

      <!-- Tabla de planes -->
      <div class="overflow-x-auto bg-white rounded shadow">
        <table class="min-w-full">
          <thead>
            <tr class="bg-gray-200 text-gray-700">
              <th class="px-4 py-2 text-left">ID</th>
              <th class="px-4 py-2 text-left">Nombre</th>
              <th class="px-4 py-2 text-left">Duración (meses)</th>
              <th class="px-4 py-2 text-left">Precio</th>
              <th class="px-4 py-2 text-left">Publicación</th>
              <th class="px-4 py-2 text-left">Acciones</th>
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="plan in filteredPlans"
              :key="plan.id"
              class="border-t hover:bg-gray-50"
            >
              <td class="px-4 py-2">{{ plan.id }}</td>
              <td class="px-4 py-2">{{ plan.name }}</td>
              <td class="px-4 py-2">{{ plan.duration }}</td>
              <td class="px-4 py-2">{{ plan.price }}</td>
              <td class="px-4 py-2">
                <span v-if="plan.publication?.name">
                  {{ plan.publication.name }}
                </span>
                <span v-else class="text-gray-400">—</span>
              </td>
              <td class="px-4 py-2 space-x-2">
                <Link
                  :href="`/admin/subscriptions/${plan.id}/edit`"
                  class="bg-yellow-500 hover:bg-yellow-600 text-white px-3 py-1 rounded"
                >
                  Editar
                </Link>
                <button
                  @click="deletePlan(plan.id)"
                  class="bg-red-500 hover:bg-red-600 text-white px-3 py-1 rounded"
                >
                  Eliminar
                </button>
              </td>
            </tr>
            <tr v-if="filteredPlans.length === 0">
              <td colspan="6" class="py-4 text-center text-gray-600">
                No hay planes que mostrar.
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </AdminLayout>
</template>

<style scoped>
/* Aquí puedes añadir estilos adicionales si lo deseas */
</style>
