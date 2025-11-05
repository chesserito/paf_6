<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { Inertia } from '@inertiajs/inertia';


// Campo de texto para email
const emailQuery = ref('');
// Datos del usuario + claves
const userData = ref(null); // { user_id, user_name, user_email, activation_keys: [...] }
const errorMessage = ref('');
const isLoading = ref(false);

// Paginación local
const pageSize = 10;       // Ítems por página
const currentPage = ref(1); // Página actual

// Computed que regresa la cantidad de páginas
const totalPages = computed(() => {
  if (!userData.value || !userData.value.activation_keys) {
    return 1;
  }
  return Math.ceil(userData.value.activation_keys.length / pageSize);
});

// Computed que regresa los ítems de la página actual
const paginatedKeys = computed(() => {
  if (!userData.value) return [];
  const start = (currentPage.value - 1) * pageSize;
  const end = start + pageSize;
  return userData.value.activation_keys.slice(start, end);
});

/** Función para buscar las claves de un usuario por email */
async function fetchActivations() {
  errorMessage.value = '';
  userData.value = null;
  currentPage.value = 1; // reset de la paginación

  if (!emailQuery.value.trim()) {
    errorMessage.value = 'Ingresa un correo válido.';
    return;
  }

  isLoading.value = true;

  try {
    const res = await fetch(`/admin/activation-keys/get-activations?email=${encodeURIComponent(emailQuery.value)}`);
    const data = await res.json();

    if (res.ok) {
      userData.value = data;
    } else {
      errorMessage.value = data.error || 'Error desconocido al obtener las claves.';
    }
  } catch (err) {
    console.error('Error al obtener activaciones:', err);
    errorMessage.value = 'Error al realizar la solicitud.';
  } finally {
    isLoading.value = false;
  }
}

// Funciones para cambiar de página
function prevPage() {
  if (currentPage.value > 1) {
    currentPage.value--;
  }
}
function nextPage() {
  if (currentPage.value < totalPages.value) {
    currentPage.value++;
  }
}


const isDeleting = ref({})

// Obtener token CSRF del meta
const csrf = document
  .querySelector('meta[name="csrf-token"]')
  .getAttribute('content')


async function removeMagazine(flipbookId) {
  if (!confirm('¿Eliminar esta revista asignada?')) return;

  isDeleting.value = { ...isDeleting.value, [flipbookId]: true };

  Inertia.delete(
    `/admin/users/${userData.value.user_id}/magazines/${flipbookId}`,
    {},
    {
      onSuccess: () => {
        userData.value.activation_keys =
          userData.value.activation_keys.filter(ak => ak.flipbook_id !== flipbookId);
        if (!paginatedKeys.value.length && currentPage.value > 1) currentPage.value--;
      },
      onError: (errors) => {
        alert(errors ? errors.message || 'Error al eliminar' : 'Error de red');
      },
      onFinish: () => {
        isDeleting.value = { ...isDeleting.value, [flipbookId]: false };
      }
    }
  );
}


</script>

<template>

  <Head title="Claves de Activación de un Usuario" />

  <AdminLayout>
    <template #header>
      <!-- Se puede agregar contenido adicional en el header si se requiere -->
    </template>

    <div class="py-5">
      <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">

        <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
          <div class="grid grid-cols-2">
            <div class="flex p-3 text-gray-900">
              <h2 class="text-xl font-bold mb-1 text-gray-700">Buscar Claves de un Usuario</h2>
            </div>
            <div class="flex justify-end">
              <Link href="/admin/manual-keys" class="custom-button-back">
              Volver a Asignar Claves
              </Link>
            </div>
          </div>
        </div>

        <!-- Contenedor con scroll horizontal para la tabla -->
        <div class="overflow-x-auto bg-white shadow-sm sm:rounded-lg mt-5">
          <div class="p-6 text-gray-900">


            <div class="p-4 bg-white rounded shadow">
              <h2 class="text-xl font-bold mb-2">Busqueda:</h2>

              <!-- Formulario simple para ingresar el email -->
              <div class="mb-4">
                <label class="block font-semibold mb-1">Correo del Usuario:</label>
                <input type="text" v-model="emailQuery" class="border rounded p-2 w-full"
                  placeholder="ej. user@example.com" />
              </div>

              <button class="custom-button-crud" @click="fetchActivations"
                :disabled="isLoading">
                Buscar
              </button>

              <!-- Mensaje de error -->
              <div v-if="errorMessage" class="mt-3 text-red-600">
                {{ errorMessage }}
              </div>

              <!-- Spinner / Estado de carga -->
              <div v-if="isLoading" class="mt-3 text-gray-500 italic">
                Buscando claves...
              </div>

              <!-- Resultados -->
              <div v-if="userData && !isLoading" class="mt-4">
                <h3 class="font-bold text-lg mb-1">
                  Usuario: {{ userData.user_name }} (ID: {{ userData.user_id }})
                </h3>
                <p class="text-sm text-gray-600 mb-2">
                  Correo: {{ userData.user_email }}
                </p>

                <div v-if="userData.activation_keys && userData.activation_keys.length">
                  <table class="table-auto w-full mt-2">
                    <thead class="bg-gray-100">
                      <tr>
                        <th class="px-4 py-2 text-left">Flipbook</th>
                        <th class="px-4 py-2 text-left">Clave</th>
                        <th class="px-4 py-2 text-left">Activaciones</th>
                        <th class="px-4 py-2 text-left">Fuente</th>
                        <th class="px-4 py-2 text-left">Acciones</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr v-for="(ak, idx) in paginatedKeys" :key="idx">
                        <td class="px-4 py-2">{{ ak.flipbook_title }}</td>
                        <td class="px-4 py-2">{{ ak.activation_key }}</td>
                        <td class="px-4 py-2">{{ ak.numact }}</td>
                        <td class="px-4 py-2">{{ ak.source }}</td>
                        <td class="px-4 py-2">
                          <button
                            class="text-red-600 hover:underline"
                            :disabled="isDeleting[ak.flipbook_id]"
                            @click="removeMagazine(ak.flipbook_id)"
                          >
                            Eliminar
                          </button>
                        </td>
                      </tr>
                    </tbody>
                  </table>

                  <!-- Paginación local -->
                  <div class="mt-4 flex items-center space-x-2">
                    <button class="bg-gray-300 px-2 py-1 rounded hover:bg-gray-400" @click="prevPage"
                      :disabled="currentPage <= 1">
                      Anterior
                    </button>
                    <span>Página {{ currentPage }} de {{ totalPages }}</span>
                    <button class="bg-gray-300 px-2 py-1 rounded hover:bg-gray-400" @click="nextPage"
                      :disabled="currentPage >= totalPages">
                      Siguiente
                    </button>
                  </div>
                </div>
                <div v-else class="text-gray-600 mt-2">
                  No se encontraron claves de activación para este usuario.
                </div>
              </div>
            </div>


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
