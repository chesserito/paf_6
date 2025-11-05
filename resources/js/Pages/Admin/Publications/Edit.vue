<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Inertia } from '@inertiajs/inertia';


const props = defineProps({
  publication: Object,
});

const form = useForm({
  name: props.publication.name,
  subdomain: props.publication.subdomain,
  home_component: props.publication.home_component,
  active: props.publication.active,
  logo: null,
});

function submit() {
  const formData = new FormData();
  formData.append('name', form.name ?? '');
  formData.append('subdomain', form.subdomain ?? '');
  formData.append('home_component', form.home_component ?? '');
  formData.append('active', form.active ? '1' : '0');
  if (form.logo) {
    formData.append('logo', form.logo);
  }
  formData.append('_method', 'PUT');

  Inertia.visit(`/admin/publications/${props.publication.id}`, {
    method: 'post',
    data: formData,
    headers: {
      'Content-Type': 'multipart/form-data',
    },
    onError: (errors) => {
      console.error(errors);
    },
  });
}





function onFileChange(event) {
  form.logo = event.target.files[0];
}
</script>

<template>
  <Head :title="`Editar - ${props.publication.name}`" />

  <AdminLayout>
    <div class="py-5">
      <div class="mx-auto max-w-xl">
        <div class="bg-white shadow sm:rounded-lg p-6">
          <h2 class="text-xl font-bold mb-4">Editar publicación</h2>

          <!-- Aquí agregamos el formulario para asegurar que el submit funciona -->
          <form @submit.prevent="submit">

            <!-- Nombre -->
            <div class="mb-4">
              <label class="block font-semibold">Nombre</label>
              <input v-model="form.name" class="w-full input" />
              <div v-if="form.errors.name" class="error">{{ form.errors.name }}</div>
            </div>

            <!-- Subdominio -->
            <div class="mb-4">
              <label class="block font-semibold">Subdominio</label>
              <div class="flex">
                <input v-model="form.subdomain" class="flex-1 input rounded-r-none" />
                <span class="px-3 py-2 bg-gray-100 border border-l-0 rounded-r">.revistapaf.com</span>
              </div>
              <div v-if="form.errors.subdomain" class="error">{{ form.errors.subdomain }}</div>
            </div>



            <!-- Logo -->
            <div class="mb-4">
              <label class="block font-semibold">Logo</label>
              <input type="file" @change="onFileChange" accept="image/*" />
              <div v-if="form.errors.logo" class="error">{{ form.errors.logo }}</div>
              <div v-if="props.publication.logo_path" class="mt-2">
                <img :src="`/storage/${props.publication.logo_path}`" alt="Logo actual" class="h-16 object-contain" />
              </div>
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
              <!-- Ahora el botón es tipo submit para disparar el submit del form -->
              <button type="submit" class="custom-button-crud" :disabled="form.processing">
                Actualizar
              </button>
              <Link href="/admin/publications" class="custom-button-back">Volver</Link>
            </div>

          </form>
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
.h-16 {
  height: 4rem;
}
</style>
