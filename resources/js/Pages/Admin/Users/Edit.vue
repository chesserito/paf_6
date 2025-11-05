<script setup>
import { ref } from 'vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Inertia } from '@inertiajs/inertia';

// Props
const props = defineProps({
  user: Object,
  subscriptionPlans: Array,
});

const errorMessage = ref(null);

// Suscripciones actuales del usuario
const subscriptions = ref(
  props.user.subscriptions?.map(s => ({
    plan_id: s.subscription_plan_id,
    end_date: s.end_date,
  })) || []
);

// Opciones del formulario
const form = useForm({
  name: props.user.name || '',
  email: props.user.email || '',
  phone: props.user.phone || '',
  password: '',
  password_confirmation: '',
  subscriptions: subscriptions.value, // array de objetos { plan_id, end_date }
  remove_all_subscriptions: false,
});

// Calcular fecha según duración del plan
function calculateEndDate(planId) {
  const plan = props.subscriptionPlans.find(p => p.id === planId);
  if (!plan) return null;
  const date = new Date();
  date.setMonth(date.getMonth() + plan.duration);
  return date.toISOString().split('T')[0];
}

// Agregar nueva suscripción
function addSubscription() {
  form.subscriptions.push({
    plan_id: '',
    end_date: '',
  });
}

// Quitar una suscripción
function removeSubscription(index) {
  form.subscriptions.splice(index, 1);
}

// Actualizar usuario
function updateUser() {
  if (!form.password_confirmation) {
    delete form.password;
    delete form.password_confirmation;
  }

  Inertia.patch(`/admin/users/${props.user.id}`, form, {
    onSuccess: () => Inertia.visit('/admin/users'),
    onError: (errors) => {
      console.error("Error al actualizar el usuario:", errors);
    },
  });
}

function availablePlansForIndex(currentIndex) {
  const selectedIds = form.subscriptions
    .map((s, i) => i !== currentIndex ? s.plan_id : null)
    .filter(id => id); // excluir el actual y nulos

  return props.subscriptionPlans.filter(plan => !selectedIds.includes(plan.id));
}


// Si se selecciona "sin suscripción"
function clearAllSubscriptions() {
  form.subscriptions = [];
  form.remove_all_subscriptions = true;
}
</script>

<template>
  <Head title="Editar Usuario" />

  <AdminLayout>
    <template #header>
      <h1 class="text-2xl font-bold mb-4">Editar Usuario</h1>
    </template>

    <div class="py-5 max-w-7xl mx-auto sm:px-6 lg:px-8">
      <div class="bg-white shadow-sm sm:rounded-lg mt-5 p-6">
        <form @submit.prevent="updateUser" class="space-y-5">

          <div>
            <label class="block text-gray-700">Nombre</label>
            <input v-model="form.name" type="text" required class="w-full px-4 py-2 border rounded-md" />
          </div>

          <div>
            <label class="block text-gray-700">Email</label>
            <input v-model="form.email" type="email" required class="w-full px-4 py-2 border rounded-md" />
          </div>

          <div>
            <label class="block text-gray-700">Teléfono</label>
            <input v-model="form.phone" type="text" required class="w-full px-4 py-2 border rounded-md" />
          </div>

          <!-- Password -->
          <div>
            <label class="block text-gray-700">Contraseña</label>
            <input v-model="form.password" type="password" placeholder="Dejar en blanco para no cambiar"
                   class="w-full px-4 py-2 border rounded-md" autocomplete="new-password" />
          </div>

          <div>
            <label class="block text-gray-700">Confirmar Contraseña</label>
            <input v-model="form.password_confirmation" type="password"
                   class="w-full px-4 py-2 border rounded-md" autocomplete="new-password" />
          </div>

          <!-- Lista de suscripciones -->
          <div>
            <label class="block text-gray-700 mb-2">Suscripciones</label>

            <div v-if="form.subscriptions.length === 0" class="text-sm text-gray-500 italic mb-2">
              No tiene suscripciones asignadas.
            </div>

            <div
              v-for="(sub, index) in form.subscriptions"
              :key="index"
              class="grid grid-cols-1 md:grid-cols-2 gap-2 items-center mb-3"
            >
            <select
              v-model="sub.plan_id"
              @change="sub.end_date = calculateEndDate(sub.plan_id)"
              class="w-full px-4 py-2 border rounded-md"
            >
              <option value="">Selecciona un plan</option>
              <option
                v-for="plan in availablePlansForIndex(index)"
                :key="plan.id"
                :value="plan.id"
              >
                {{ plan.name }} – ${{ plan.price }} / {{ plan.duration }} meses
              </option>
            </select>


              <input type="date" v-model="sub.end_date"
                     class="w-full px-4 py-2 border rounded-md" />

              <button type="button" @click="removeSubscription(index)"
                      class="text-red-600 hover:text-red-800 text-sm">
                Eliminar
              </button>
            </div>

            <!-- Agregar suscripción -->
            <button type="button" @click="addSubscription"
                    class="bg-green-500 text-white px-3 py-1 rounded hover:bg-green-700 text-sm">
              + Agregar otra suscripción
            </button>

            <!-- Opción de eliminar todas -->
            <div class="mt-4">
              <button type="button" @click="clearAllSubscriptions"
                      class="text-red-600 hover:text-red-800 text-sm underline">
                Sin suscripción (eliminar todas)
              </button>
            </div>
          </div>

          <!-- Botón enviar -->
          <div>
            <button type="submit" class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-700">
              Guardar cambios
            </button>
          </div>
        </form>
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