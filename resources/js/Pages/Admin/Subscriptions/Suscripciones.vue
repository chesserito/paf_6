<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref } from 'vue';
import { Inertia } from '@inertiajs/inertia';

const props = defineProps({
  plans: Array,
});

// Función para eliminar un plan de suscripción
const deleteSubscription = (planId) => {
  if (confirm('¿Estás seguro de que quieres eliminar esta suscripción?')) {
    Inertia.delete(route('admin.subscriptions.destroy', planId), {
      onSuccess: () => {
        console.log('Suscripción eliminada correctamente');
      },
      onError: (error) => {
        console.error('Error al eliminar la suscripción:', error);
      }
    });
  }
};
</script>

<template>
  <Head title="Gestión de Suscripciones" />

  <AdminLayout>
    <template #header>
      <h1 class="text-2xl font-bold mb-4">Gestión de Suscripciones</h1>
    </template>

    <div class="py-5">
      <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
        <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
          <div class="p-6 text-gray-900">

            <!-- Botón para crear una nueva suscripción -->
            <Link
              :href="route('admin.subscriptions.create')"
              class="bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-4 rounded mt-6"
            >
              Crear Suscripción
            </Link>

            <!-- Listado de planes de suscripción -->
            <div v-if="plans.length > 0" class="mt-6">
              <table class="min-w-full bg-white mt-4">
                <thead>
                  <tr>
                    <th class="py-2">Nombre</th>
                    <th class="py-2">Precio</th>
                    <th class="py-2">Duración</th>
                    <th class="py-2">Acciones</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="plan in plans" :key="plan.id">
                    <td>{{ plan.name }}</td>
                    <td>${{ plan.price }}</td>
                    <td>{{ plan.duration }} meses</td>
                    <td>
                      <Link :href="`/admin/subscriptions/${plan.id}/edit`" class="text-blue-500 hover:underline">
                        Editar
                      </Link>
                      <button @click="deleteSubscription(plan.id)" class="ml-4 text-red-500 hover:underline">Eliminar</button>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>

            <!-- Mensaje cuando no hay planes disponibles -->
            <div v-else class="py-4 text-center">
              <p>No hay planes de suscripción disponibles.</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>

<style scoped>
/* Estilos personalizados */
</style>
