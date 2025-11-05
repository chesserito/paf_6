<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { useForm } from '@inertiajs/vue3';
import { ref, onMounted, watch } from 'vue';
import { Inertia } from '@inertiajs/inertia';

// 1️⃣ Ver props al inicio
const { props } = usePage();
console.log('[Create.vue] props:', props);

const publications = props.publications || [];
const activePublication = props.publication || null;
console.log('[Create.vue] publications:', publications);
console.log('[Create.vue] activePublication:', activePublication);

// 2️⃣ Inicializar formulario con plan_type
const form = useForm({
  name: '',
  tier: 'basic', 
  includes_print: false,
  includes_activation_keys: false,
  duration: 1,
  price: 0,
  description: '',
  publication_id: ''
});
console.log('[Create.vue] initial form:', JSON.parse(JSON.stringify(form)));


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

// 3️⃣ onMounted: auto-asignar publicación si aplica
onMounted(() => {
  console.log('[Create.vue] onMounted');
  if (activePublication && publications.length > 0) {
    const found = publications.find(pub => pub.id === activePublication.id);
    console.log('[Create.vue] found publication in list:', found);
    if (found) {
      form.publication_id = activePublication.id;
      console.log('[Create.vue] form.publication_id set to:', form.publication_id);
    }
  }
});

// 4️⃣ Watcher para ver cada cambio en el form (útil para debug)
watch(
  () => ({
    name: form.name,
    plan_type: form.plan_type,
    duration: form.duration,
    price: form.price,
    publication_id: form.publication_id,
  }),
  (newVal) => {
    console.log('[Create.vue] form changed:', newVal);
  }
);




// 5️⃣ Función de envío con logs en cada callback
const createSubscriptionPlan = () => {
  console.log('[Create.vue] createSubscriptionPlan ▶ payload before submit:', {
    name: form.name,
    plan_type: form.plan_type,
    duration: form.duration,
    price: form.price,
    description: form.description,
    publication_id: form.publication_id,
  });

  if ((!form.publication_id || form.publication_id === '') && activePublication) {
    form.publication_id = activePublication.id;
    console.log('[Create.vue] auto-set form.publication_id to activePublication:', form.publication_id);
  }

  form.post('/admin/subscriptions', {
    onStart: () => {
      console.log('[Create.vue] Inertia.onStart ▶ sending request...');
    },
    onSuccess: (page) => {
      console.log('[Create.vue] Inertia.onSuccess ▶ page object:', page);
      Inertia.visit('/admin/subscriptions');
    },
    onError: (errors) => {
      console.error('[Create.vue] Inertia.onError ▶ validation/server errors:', errors);
    },
    onFinish: () => {
      console.log('[Create.vue] Inertia.onFinish ▶ request completed');
    },
  });
};
</script>


<template>
  <Head title="Crear Plan de Suscripción" />

  <AdminLayout>
    <template #header>
      <h1 class="text-2xl font-bold mb-4">Crear Plan de Suscripción</h1>
    </template>

    <div class="py-5">
      <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
        <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
          <div class="grid grid-cols-2">
            <div class="flex p-3 text-gray-900">
              <h2 class="text-xl font-bold mb-1 text-gray-700">Crear Suscripción</h2>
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
            <form @submit.prevent="createSubscriptionPlan" class="bg-white p-6 rounded-lg shadow">
              
              <!-- Tipo de Plan -->
              <div class="mb-4">
                <label class="block text-gray-700">Tipo de Plan</label>
                  <select v-model="form.tier" required class="w-full px-4 py-2 border rounded-md focus:outline-none">
                    <option value="basic">Básica</option>
                    <option value="plus">Plus</option>
                  </select>

              </div>

              <!-- Nombre del Plan -->
              <div class="mb-4">
                <label class="block text-gray-700">Nombre del Plan</label>
                <input
                  v-model="form.name"
                  type="text"
                  required
                  class="w-full px-4 py-2 border rounded-md focus:outline-none"
                />
                <div v-if="form.errors.name" class="text-red-500 text-sm mt-2">{{ form.errors.name }}</div>
              </div>

              <!-- Duración (meses) -->
              <div class="mb-4">
                <label class="block text-gray-700">Duración (meses)</label>
                <input
                  v-model="form.duration"
                  type="number"
                  min="1"
                  required
                  class="w-full px-4 py-2 border rounded-md focus:outline-none"
                />
                <div v-if="form.errors.duration" class="text-red-500 text-sm mt-2">{{ form.errors.duration }}</div>
              </div>

              <!-- Precio -->
              <div class="mb-4">
                <label class="block text-gray-700">Precio</label>
                <input
                  v-model="form.price"
                  type="number"
                  step="0.01"
                  min="0"
                  required
                  class="w-full px-4 py-2 border rounded-md focus:outline-none"
                />
                <div v-if="form.errors.price" class="text-red-500 text-sm mt-2">{{ form.errors.price }}</div>
              </div>

              <!-- Descripción -->
              <div class="mb-4">
                <label class="block text-gray-700">Descripción</label>
                <textarea
                  v-model="form.description"
                  class="w-full px-4 py-2 border rounded-md focus:outline-none"
                ></textarea>
                <div v-if="form.errors.description" class="text-red-500 text-sm mt-2">{{ form.errors.description }}</div>
              </div>

              <!-- Publicación -->
              <div class="mb-4" v-if="publications.length > 1">
                <label class="block text-gray-700">Asignar a publicación</label>
                <select
                  v-model="form.publication_id"
                  class="w-full px-4 py-2 border rounded-md focus:outline-none"
                >
                  <option value="">Selecciona una publicación...</option>
                  <option v-for="pub in publications" :key="pub.id" :value="pub.id">
                    {{ pub.name }}
                  </option>
                </select>
                <div v-if="form.errors.publication_id" class="text-red-500 text-sm mt-2">{{ form.errors.publication_id }}</div>
              </div>
              <input v-else type="hidden" v-model="form.publication_id" />

              <!-- Botón de envío -->
              <button
                type="submit"
                class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-700"
                :disabled="form.processing"
              >
                Crear Plan de Suscripción
              </button>
            </form>
          </div>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>

<style scoped>
form {
  max-width: 600px;
  margin: 0 auto;
}
.mb-4 {
  margin-bottom: 1rem;
}
</style>
