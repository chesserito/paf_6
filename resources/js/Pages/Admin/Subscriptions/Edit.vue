<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { useForm } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import { Inertia } from '@inertiajs/inertia';

const props = defineProps({
  plan: Object,
  publications: Array,
});

const publication = usePage().props.publication ?? null;

const form = useForm({
  name: props.plan.name || '',
  tier: props.plan.tier || 'basic',
  includes_print: props.plan.includes_print ?? false,
  includes_activation_keys: props.plan.includes_activation_keys ?? false,
  duration: props.plan.duration || 1,
  price: props.plan.price || '',
  description: props.plan.description || '',
  publication_id: props.plan.publication_id || (publication ? publication.id : ''),
});

// Watch para ajustar automáticamente según el tipo de plan
watch(
  () => form.tier,
  (value) => {
    if (value === 'plus') {
      form.includes_print = true;
      form.includes_activation_keys = true;
    } else {
      form.includes_print = false;
      form.includes_activation_keys = false;
    }
  },
  { immediate: true }
);

const updateSubscription = () => {
  if (!form.publication_id && publication) {
    form.publication_id = publication.id;
  }

  form.put(`/admin/subscriptions/${props.plan.id}`, {
    onSuccess: () => {
      Inertia.visit('/admin/subscriptions');
    },
    onError: (errors) => {
      console.error('Error al actualizar el plan de suscripción:', errors);
    },
  });
};
</script>

<template>
  <Head title="Editar Plan de Suscripción" />

  <AdminLayout>
    <template #header>
      <h1 class="text-2xl font-bold mb-4">Editar Plan de Suscripción</h1>
    </template>

    <div class="py-5">
      <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
        <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
          <div class="grid grid-cols-2">
            <div class="flex p-3 text-gray-900">
              <h2 class="text-xl font-bold mb-1 text-gray-700">Editar Suscripción</h2>
            </div>
            <div class="flex justify-end">
              <Link
                href="/admin/subscriptions"
                class="bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-4 rounded m-2"
              >
                Regresar a Suscripciones
              </Link>
            </div>
          </div>
        </div>

        <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg mt-5">
          <div class="p-6 text-gray-900">
            <form @submit.prevent="updateSubscription" class="bg-white p-6 rounded-lg shadow">

              <!-- Tipo de Plan -->
              <div class="mb-4">
                <label class="block text-gray-700">Tipo de Plan</label>
                <select v-model="form.tier" required class="w-full px-4 py-2 border rounded-md focus:outline-none">
                  <option value="basic">Básica</option>
                  <option value="plus">Plus</option>
                </select>
                <div v-if="form.errors.tier" class="text-red-500 text-sm mt-2">{{ form.errors.tier }}</div>
              </div>

              <!-- Nombre del Plan -->
              <div class="mb-4">
                <label class="block text-gray-700">Nombre del Plan</label>
                <input v-model="form.name" type="text" required class="w-full px-4 py-2 border rounded-md focus:outline-none" />
                <div v-if="form.errors.name" class="text-red-500 text-sm mt-2">{{ form.errors.name }}</div>
              </div>

              <!-- Duración -->
              <div class="mb-4">
                <label class="block text-gray-700">Duración (meses)</label>
                <input v-model="form.duration" type="number" min="1" required class="w-full px-4 py-2 border rounded-md focus:outline-none" />
                <div v-if="form.errors.duration" class="text-red-500 text-sm mt-2">{{ form.errors.duration }}</div>
              </div>

              <!-- Precio -->
              <div class="mb-4">
                <label class="block text-gray-700">Precio</label>
                <input v-model="form.price" type="number" step="0.01" min="0" required class="w-full px-4 py-2 border rounded-md focus:outline-none" />
                <div v-if="form.errors.price" class="text-red-500 text-sm mt-2">{{ form.errors.price }}</div>
              </div>

              <!-- Descripción -->
              <div class="mb-4">
                <label class="block text-gray-700">Descripción</label>
                <textarea v-model="form.description" class="w-full px-4 py-2 border rounded-md focus:outline-none"></textarea>
                <div v-if="form.errors.description" class="text-red-500 text-sm mt-2">{{ form.errors.description }}</div>
              </div>

              <!-- Publicación -->
              <div class="mb-4" v-if="publications.length > 1">
                <label class="block text-gray-700">Publicación</label>
                <select v-model="form.publication_id" class="w-full px-4 py-2 border rounded-md focus:outline-none">
                  <option v-for="pub in publications" :key="pub.id" :value="pub.id">
                    {{ pub.name }} ({{ pub.subdomain ?? '—' }})
                  </option>
                </select>
                <div v-if="form.errors.publication_id" class="text-red-500 text-sm mt-2">{{ form.errors.publication_id }}</div>
              </div>
              <input v-else type="hidden" v-model="form.publication_id" />

              <button type="submit" class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-700" :disabled="form.processing">
                Actualizar Plan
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

.mb-4 {
  margin-bottom: 1rem;
}
</style>
