<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Inertia } from '@inertiajs/inertia';

const props = defineProps({
  publications: Array
});

const form = useForm({
  name: '', 
  publication_id: '',
});

const createCategory = () => {
  form.post('/admin/categories', {
    onSuccess: () => {
      form.reset();
      Inertia.visit('/admin/categories');
    },
    onError: (errors) => {
      console.error('Errores al crear la categoría:', errors);
    },
  });
};
</script>


<template>

  <Head title="Crear Categoría" />

  <AdminLayout>
    <template #header>
      <h1 class="text-2xl font-bold mb-4">Crear Categoría</h1>
    </template>

    <div class="py-5">
      <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">

        <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
          <div class="grid grid-cols-2">
            <div class="flex p-3 text-gray-900">
              <h2 class="text-xl font-bold mb-1 text-gray-700">Crear Categoría</h2>
            </div>
            <div class="flex justify-end">
              <Link href="/admin/categories" class="custom-button-back">
              Volver a Categorías
              </Link>
            </div>
          </div>
        </div>

        <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg mt-5">
          <div class="p-6 text-gray-900">
            <form @submit.prevent="createCategory" class="bg-white p-6 rounded-lg shadow">
              <div class="mb-4">
                <label class="block text-gray-700">Nombre</label>
                <input v-model="form.name" type="text" required
                  class="w-full px-4 py-2 border rounded-md focus:outline-none" />
                <span v-if="form.errors.name" class="text-red-500 text-sm">{{ form.errors.name }}</span>
              </div>

              <div class="mb-4">
                <label class="block text-gray-700">Publicación</label>
                <select v-model.number="form.publication_id" class="w-full px-4 py-2 border rounded-md">
                  <option :value="null">— Selecciona una publicación —</option>
                  <option
                    v-for="pub in publications"
                    :key="pub.id"
                    :value="pub.id"
                  >
                    {{ pub.name }}
                  </option>
                </select>

                <span v-if="form.errors.publication_id" class="text-red-500 text-sm">{{ form.errors.publication_id }}</span>
              </div>


              <button type="submit" class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-700">
                Crear Categoría
              </button>
            </form>
          </div>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>

<style scoped>
.admin-dashboard {
  background-color: #f4f4f4;
}

form {
  max-width: 600px;
  margin: 0 auto;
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
</style>
