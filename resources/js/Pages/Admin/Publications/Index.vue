<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref } from 'vue';
import { Inertia } from '@inertiajs/inertia';

defineProps({
  publications: {
    type: Object, // viene paginado
    default: () => ({ data: [] })
  }
});

const isDeleting = ref(null); // id en curso

const deletePub = async (id) => {
  if (!confirm('¿Eliminar esta publicación?')) return;
  isDeleting.value = id;
  await Inertia.delete(`/admin/publications/${id}`);
  isDeleting.value = null;
};
</script>

<template>
  <Head title="Publicaciones" />

  <AdminLayout>
    <div class="py-5">
      <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
        <div class="bg-white shadow-sm sm:rounded-lg">
          <div class="grid grid-cols-2 p-3">
            <h2 class="text-xl font-bold text-gray-700">Publicaciones</h2>
            <div class="flex justify-end">
              <Link href="/admin/publications/create" class="custom-button-crud">
                Nueva publicación
              </Link>
            </div>
          </div>
        </div>

        <div class="bg-white shadow-sm sm:rounded-lg mt-5 p-6">
          <table class="table-auto w-full">
            <thead>
              <tr>
                <th class="px-4 py-2 text-left">Nombre</th>
                <th class="px-4 py-2 text-left">Subdominio</th>
                <th class="px-4 py-2 text-left">Activa</th>
                <th class="px-4 py-2 text-left">Acciones</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="pub in publications.data" :key="pub.id">
                <td>{{ pub.name }}</td>
                <td>{{ pub.subdomain }}.revistapaf.com</td>
                <td>
                  <span
                    :class="pub.active ? 'text-green-600' : 'text-red-600'"
                  >
                    {{ pub.active ? 'Sí' : 'No' }}
                  </span>
                </td>
                <td class="whitespace-nowrap">
                  <Link
                    :href="`/admin/publications/${pub.id}/edit`"
                    class="text-blue-500 hover:underline"
                  >
                    Editar
                  </Link>
                  <button
                    class="ml-4 text-red-500 hover:underline disabled:opacity-50"
                    :disabled="isDeleting === pub.id"
                    @click="deletePub(pub.id)"
                  >
                    Eliminar
                  </button>
                </td>
              </tr>
            </tbody>
          </table>

          <!-- paginación sencilla -->
          <div v-if="publications.links" class="mt-4 flex space-x-2">
            <Link
              v-for="l in publications.links"
              :key="l.url"
              :href="l.url || '#'"
              v-html="l.label"
              class="px-3 py-1 border rounded"
              :class="{
                'bg-gray-200': l.active,
                'text-gray-400 pointer-events-none': !l.url
              }"
            />
          </div>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>
