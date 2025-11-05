<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const form = useForm({
  name: '',
  subdomain: '',
  active: true,
  logo: null,
});

const submit = () => {
  form.post('/admin/publications', {
    onSuccess: () => form.reset(),
  });
};

function onFileChange(event) {
  form.logo = event.target.files[0];
}
</script>

<template>
  <Head title="Nueva publicación" />

  <AdminLayout>
    <div class="py-5">
      <div class="mx-auto max-w-xl">
        <div class="bg-white shadow sm:rounded-lg p-6">
          <h2 class="text-xl font-bold mb-4">Crear publicación</h2>

          <!-- Nombre -->
          <div class="mb-4">
            <label class="block font-semibold">Nombre</label>
            <input v-model="form.name" class="w-full input" placeholder="Revista Al Paso" />
            <div v-if="form.errors.name" class="error">{{ form.errors.name }}</div>
          </div>

          <!-- Subdominio -->
          <div class="mb-4">
            <label class="block font-semibold">Subdominio</label>
            <div class="flex">
              <input
                v-model="form.subdomain"
                class="flex-1 input rounded-r-none"
                placeholder="Ej: talleres (dejar vacío para principal)"
              />
              <span class="px-3 py-2 bg-gray-100 border border-l-0 rounded-r">.revistapaf.com</span>
            </div>
            <small class="text-gray-500 block mt-1">
              Deja este campo vacío si la publicación es la principal (dominio raíz).
            </small>
            <div v-if="form.errors.subdomain" class="error">{{ form.errors.subdomain }}</div>
          </div>

          <!-- Logo -->
          <div class="mb-4">
            <label class="block font-semibold">Logo</label>
            <input type="file" @change="onFileChange" accept="image/*" />
            <div v-if="form.errors.logo" class="error">{{ form.errors.logo }}</div>
          </div>

          <!-- Selector para activar/desactivar publicación -->
          <div class="mb-4">
            <label class="block font-semibold mb-1">Estado</label>
            <select v-model="form.active" class="w-full border rounded px-3 py-2">
              <option :value="true">Activada</option>
              <option :value="false">Desactivada</option>
            </select>
          </div>


          <div class="flex space-x-2">
            <button @click="submit" class="custom-button-crud" :disabled="form.processing">Guardar</button>
            <Link href="/admin/publications" class="custom-button-back">Volver</Link>
          </div>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>

<style scoped>
.input {
  @apply border rounded w-full px-3 py-2;
}
.error {
  @apply text-red-600 text-sm;
}
</style>

