<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref } from 'vue';

// Recibimos las consultas desde el controlador
const props = defineProps({
  consultas: {
    type: Array,
    default: () => [],
  },
});
</script>

<template>
  <Head title="Consultas - Administración" />

  <AdminLayout>
    <template #header>
      <div class="bg-gray-900 py-6">
        <h2 class="text-3xl font-bold text-white text-center">Consultas Recibidas</h2>
      </div>
    </template>

    <div class="py-12">
      <div class="mx-auto max-w-5xl bg-white shadow-md rounded-lg p-6">
        <!-- Botón para exportar en CSV -->
        <div class="mb-4 flex justify-end">
          <!-- Usamos un enlace normal para descargar el archivo -->
          <a href="/admin/consultas/export" class="bg-green-500 text-white px-4 py-2 rounded hover:bg-green-700 transition">
            Exportar CSV
          </a>
        </div>

        <!-- Tabla de Consultas -->
        <table class="min-w-full border border-gray-300">
          <thead class="bg-gray-100">
            <tr>
              <th class="py-2 px-4 border text-left">Nombre</th>
              <th class="py-2 px-4 border text-left">Teléfono</th>
              <th class="py-2 px-4 border text-left">Email</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="consulta in consultas" :key="consulta.id" class="border-b">
              <td class="py-2 px-4 border">{{ consulta.name }}</td>
              <td class="py-2 px-4 border">{{ consulta.phone }}</td>
              <td class="py-2 px-4 border">{{ consulta.email }}</td>
            </tr>
          </tbody>
        </table>

        <div v-if="consultas.length === 0" class="text-center text-gray-600 mt-4">
          No hay consultas registradas.
        </div>
      </div>
    </div>
  </AdminLayout>
</template>

<style scoped>
table {
  border-collapse: collapse;
}
th, td {
  border: 1px solid #ddd;
  padding: 0.75rem;
}
</style>
