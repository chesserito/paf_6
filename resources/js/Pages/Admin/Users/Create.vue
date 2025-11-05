<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';
import { Inertia } from '@inertiajs/inertia';

const form = useForm({
  name: '',
  email: '',
  phone: '',
  password: '',
  password_confirmation: '',
  subscription_plan_ids: [], // ahora es arreglo
});

const showPassword = ref(false);

const { props } = usePage();
const subscriptionPlans = props.subscriptionPlans;

const createUser = () => {
  form.post('/admin/users', {
    onSuccess: () => {
      form.reset();
      Inertia.visit('/admin/users');
    },
    onError: (errors) => {
      console.error("Error al crear el usuario:", errors);
    }
  });
};

const generatePassword = () => {
  const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789@#$!';
  let password = '';
  for (let i = 0; i < 12; i++) {
    password += chars.charAt(Math.floor(Math.random() * chars.length));
  }
  form.password = password;
  form.password_confirmation = password;
};

const toggleShowPassword = () => {
  showPassword.value = !showPassword.value;
};

generatePassword();
</script>

<template>
  <Head title="Crear Usuario" />

  <AdminLayout>
    <template #header>
      <h1 class="text-2xl font-bold mb-4">Crear Usuario</h1>
    </template>

    <div class="py-5">
      <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
        <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
          <div class="grid grid-cols-2">
            <div class="flex p-3 text-gray-900">
              <h2 class="text-xl font-bold mb-1 text-gray-700">Crear Usuario</h2>
            </div>
            <div class="flex justify-end">
              <Link href="/admin/users" class="custom-button-back">
                Volver a Usuarios
              </Link>
            </div>
          </div>
        </div>

        <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg mt-5">
          <div class="p-6 text-gray-900">
            <form @submit.prevent="createUser" class="bg-white p-6 rounded-lg shadow">
              <!-- Nombre -->
              <div class="mb-4">
                <label class="block text-gray-700">Nombre</label>
                <input v-model="form.name" type="text" required class="w-full px-4 py-2 border rounded-md" />
                <span v-if="form.errors.name" class="text-red-500 text-sm">{{ form.errors.name }}</span>
              </div>

              <!-- Email -->
              <div class="mb-4">
                <label class="block text-gray-700">Email</label>
                <input v-model="form.email" type="email" required class="w-full px-4 py-2 border rounded-md" />
                <span v-if="form.errors.email" class="text-red-500 text-sm">{{ form.errors.email }}</span>
              </div>

              <!-- Teléfono -->
              <div class="mb-4">
                <label class="block text-gray-700">Teléfono</label>
                <input v-model="form.phone" type="text" required class="w-full px-4 py-2 border rounded-md" />
                <span v-if="form.errors.phone" class="text-red-500 text-sm">{{ form.errors.phone }}</span>
              </div>

              <!-- Contraseña -->
              <div class="mb-4">
                <label class="block text-gray-700">Contraseña</label>
                <div class="flex items-center">
                  <input :type="showPassword ? 'text' : 'password'" v-model="form.password" required
                    class="w-full px-4 py-2 border rounded-md" />
                  <button type="button" @click="toggleShowPassword"
                    class="ml-2 bg-gray-500 text-white px-4 py-2 rounded hover:bg-gray-700">
                    {{ showPassword ? 'Ocultar' : 'Mostrar' }}
                  </button>
                  <button type="button" @click="generatePassword"
                    class="ml-2 bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-700">
                    Regenerar
                  </button>
                </div>
                <span v-if="form.errors.password" class="text-red-500 text-sm">{{ form.errors.password }}</span>
              </div>

              <!-- Confirmar contraseña -->
              <div class="mb-4">
                <label class="block text-gray-700">Confirmar Contraseña</label>
                <input :type="showPassword ? 'text' : 'password'" v-model="form.password_confirmation" required
                  class="w-full px-4 py-2 border rounded-md" />
                <span v-if="form.errors.password_confirmation" class="text-red-500 text-sm">{{ form.errors.password_confirmation }}</span>
              </div>

              <!-- Múltiples planes -->
              <div class="mb-4">
                <label class="block text-gray-700">Planes de Suscripción (puedes elegir varios)</label>
                <select v-model="form.subscription_plan_ids" multiple class="w-full px-4 py-2 border rounded-md">
                  <option v-for="plan in subscriptionPlans" :key="plan.id" :value="plan.id">
                    {{ plan.name }} – ${{ plan.price }} / {{ plan.duration }} meses
                  </option>
                </select>
                <span v-if="form.errors.subscription_plan_ids" class="text-red-500 text-sm">{{ form.errors.subscription_plan_ids }}</span>
              </div>

              <!-- Botón -->
              <button type="submit" class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-700">
                Crear Usuario
              </button>
            </form>
          </div>
        </div>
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
