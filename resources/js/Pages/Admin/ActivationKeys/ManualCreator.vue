<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, useForm, Link } from '@inertiajs/vue3';
import { ref, computed, watch } from 'vue';

const props = defineProps({
  publications: Array // [{id, name}]
});

const userQuery = ref('');
const userResults = ref([]);
const selectedUser = ref(null);

const selectedPublication = ref('');
const flipbookQuery = ref('');
const flipbookResults = ref([]);
const selectedFlipbooks = ref([]);
const userNotFoundError = ref('');

const createKeysForm = useForm({
  user_id: null,
  flipbook_ids: [],
  publication_id: null, // Nuevo campo
});

const showUserDropdown = ref(false);
const showFlipbookDropdown = ref(false);

// Buscar usuario por email
async function searchUser() {
  if (!userQuery.value.trim()) {
    userResults.value = [];
    userNotFoundError.value = '';
    showUserDropdown.value = false;
    return;
  }
  showUserDropdown.value = true;
  try {
    const res = await fetch(`/admin/manual-keys/search-user?email=${encodeURIComponent(userQuery.value)}`);
    const data = await res.json();

    if (data.length === 0) {
      userNotFoundError.value = 'No se encontró un usuario con ese correo.';
      userResults.value = [];
    } else {
      userNotFoundError.value = '';
      userResults.value = data;
    }
  } catch (err) {
    console.error('Error searching user:', err);
    userNotFoundError.value = 'Error al buscar usuario.';
  }
}


function selectUser(user) {
  selectedUser.value = user;
  userQuery.value = user.email;
  createKeysForm.user_id = user.id;
  showUserDropdown.value = false;
}

// Buscar flipbooks por título y publicación
async function searchFlipbook() {
  if (!flipbookQuery.value.trim() || !selectedPublication.value) {
    flipbookResults.value = [];
    showFlipbookDropdown.value = false;
    return;
  }
  showFlipbookDropdown.value = true;
  try {
    const url = `/admin/manual-keys/search-flipbooks?title=${encodeURIComponent(flipbookQuery.value)}&publication_id=${selectedPublication.value}`;
    const res = await fetch(url);
    flipbookResults.value = await res.json();
  } catch (err) {
    console.error('Error searching flipbooks:', err);
  }
}

function addFlipbook(flip) {
  if (!selectedFlipbooks.value.some(f => f.id === flip.id)) {
    selectedFlipbooks.value.push(flip);
  }
  flipbookQuery.value = '';
  showFlipbookDropdown.value = false;
  flipbookResults.value = [];
}

// Reset flipbooks seleccionados al cambiar publicación
watch(selectedPublication, (newVal, oldVal) => {
  selectedFlipbooks.value = [];
  flipbookQuery.value = '';
  flipbookResults.value = [];
  createKeysForm.publication_id = newVal;
});

// Crear claves
function submitCreate() {
  createKeysForm.flipbook_ids = selectedFlipbooks.value.map(f => f.id);
  createKeysForm.publication_id = selectedPublication.value; // Set explícito

  createKeysForm.post('/admin/manual-keys', {
    onSuccess: () => {
      selectedUser.value = null;
      userQuery.value = '';
      selectedFlipbooks.value = [];
      flipbookQuery.value = '';
      selectedPublication.value = '';
    }
  });
}
</script>

<template>
  <Head title="Crear Claves Manualmente" />
  <AdminLayout>
    <template #header>
      <!-- Header opcional -->
    </template>

    <div class="py-5">
      <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">

        <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
          <div class="grid grid-cols-2">
            <div class="flex p-3 text-gray-900">
              <h2 class="text-xl font-bold mb-1 text-gray-700">Asignar Claves de Activación</h2>
            </div>
            <div class="flex justify-end">
              <Link href="/admin/activation-keys/view" class="custom-button-back">
                Ver Claves de Usuario
              </Link>
            </div>
          </div>
        </div>

        <!-- Mensajes Flash -->
        <div class="overflow-x-auto bg-white shadow-sm sm:rounded-lg mt-5">
          <div class="p-6 text-gray-900">
            <div v-if="$page.props.flash?.success" class="bg-green-100 text-green-800 p-2 mb-2 rounded">
              {{ $page.props.flash.success }}
            </div>
            <div v-if="$page.props.flash?.error" class="bg-red-100 text-red-800 p-2 mb-2 rounded">
              {{ $page.props.flash.error }}
            </div>

            <div class="bg-white p-4 rounded shadow space-y-4">
              <h2 class="text-xl font-bold">Datos:</h2>

              <!-- Selección de publicación -->
              <div>
                <label class="block font-semibold mb-1">Selecciona Publicación:</label>
                <select v-model="selectedPublication" class="border rounded p-2 w-full">
                  <option value="">-- Selecciona --</option>
                  <option v-for="p in props.publications" :key="p.id" :value="p.id">{{ p.name }}</option>
                </select>
                <div v-if="!selectedPublication" class="text-xs text-gray-500">Selecciona una publicación para buscar flipbooks.</div>
              </div>

              <!-- 1) Buscar Usuario por Correo -->
              <div>
                <label class="block font-semibold mb-1">Buscar Usuario (Email):</label>
                <input type="text" v-model="userQuery" @input="searchUser" class="border rounded p-2 w-full"
                  placeholder="ej. user@example.com" />
                <div v-if="showUserDropdown && userResults.length"
                  class="bg-white border rounded mt-1 max-h-48 overflow-auto">
                  <div v-for="u in userResults" :key="u.id" class="px-2 py-1 hover:bg-gray-200 cursor-pointer"
                    @click="selectUser(u)">
                    {{ u.name }} ({{ u.email }})
                  </div>
                </div>
                <div v-if="userNotFoundError" class="text-red-600 text-sm mt-1">
                  {{ userNotFoundError }}
                </div>
                <div v-if="selectedUser" class="mt-2 text-sm text-gray-600">
                  Usuario seleccionado: {{ selectedUser.name }} (ID: {{ selectedUser.id }})
                </div>
                <div v-if="createKeysForm.errors.user_id" class="text-red-600 text-sm mt-1">
                  {{ createKeysForm.errors.user_id }}
                </div>
              </div>

              <!-- 2) Buscar Flipbooks -->
              <div>
                <label class="block font-semibold mb-1">Buscar Flipbook (Título):</label>
                <input type="text" v-model="flipbookQuery" @input="searchFlipbook" :disabled="!selectedPublication"
                  class="border rounded p-2 w-full"
                  placeholder="ej. PAF 850" />
                <div v-if="showFlipbookDropdown && flipbookResults.length"
                  class="bg-white border rounded mt-1 max-h-48 overflow-auto">
                  <div v-for="f in flipbookResults" :key="f.id" class="px-2 py-1 hover:bg-gray-200 cursor-pointer"
                    @click="addFlipbook(f)">
                    {{ f.title }} (ID: {{ f.id }})
                  </div>
                </div>
              </div>

              <!-- Lista de flipbooks seleccionados -->
              <div v-if="selectedFlipbooks.length" class="p-2 bg-gray-50 border rounded">
                <h3 class="font-bold mb-1">Flipbooks seleccionados:</h3>
                <ul>
                  <li v-for="f in selectedFlipbooks" :key="f.id" class="py-1 flex items-center justify-between">
                    <div>
                      {{ f.title }} <small>(ID: {{ f.id }})</small>
                    </div>
                    <button @click="selectedFlipbooks = selectedFlipbooks.filter(fl => fl.id !== f.id)"
                      class="bg-red-500 text-white px-2 py-1 rounded hover:bg-red-600">
                      Quitar
                    </button>
                  </li>
                </ul>
              </div>

              <!-- Botón para crear claves -->
              <div>
                <button @click="submitCreate" class="custom-button-crud" style="cursor: pointer;"
                  :disabled="createKeysForm.processing || !selectedUser || !selectedFlipbooks.length || !selectedPublication">
                  Crear Claves
                </button>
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
