<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import { Inertia } from '@inertiajs/inertia';

// Acceder a las props de la página
const { props } = usePage();
const users = ref(props.users.data);
const pagination = ref(props.users);
const filters = ref({
  search: props.filters.search || '',
  subscription_status: props.filters.subscription_status || '',
  start_date: props.filters.start_date || '',
  end_date: props.filters.end_date || '',
});

//reenviar credenciales
const resendCredentials = (userId) => {
  if (confirm('¿Deseas regenerar la contraseña y reenviar las claves de activación?')) {
    axios.post(`/admin/users/${userId}/resend-credentials`)
      .then(() => alert('Correo enviado con éxito'))
      .catch(() => alert('Error al enviar el correo'));
  }
};

const copyCredentials = (userId) => {
  if (confirm('¿Deseas marcar al usuario con email verificado y contraseña cambiada, y copiar las credenciales?')) {
    axios.post(`/admin/users/${userId}/copy-credentials`)
      .then((res) => {
        if (res.data.credentials) {
          // Copiar el texto recibido (correo y contraseña) al portapapeles
          navigator.clipboard.writeText(res.data.credentials)
            .then(() => {
              alert('Correo y contraseña copiados al portapapeles. ¡Ahora puedes pegarlos en WhatsApp!');
            })
            .catch(() => {
              alert('Error al copiar al portapapeles');
            });
        }
      })
      .catch(() => {
        alert('Error al realizar la acción de Copiar');
      });
  }
};




// Variables reactivas adicionales
const isLoading = ref(false);
const error = ref(null);

// Función para obtener usuarios con filtros
const getUsers = () => {
  isLoading.value = true;
  Inertia.get('/admin/users', filters.value, {
    preserveState: true,
    preserveScroll: true,
    replace: true,
    onSuccess: (page) => {
      users.value = page.props.users.data;
      pagination.value = page.props.users;
      isLoading.value = false;
    },
    onError: () => {
      error.value = 'Error al cargar los usuarios.';
      isLoading.value = false;
    },
  });
};

// Observa cambios en los filtros para actualizar la búsqueda automáticamente
watch(filters, () => {
  getUsers();
});

// Función para cambiar de página
const changePage = (page) => {
  filters.value.page = page;
  getUsers();
};

// Función para formatear la fecha
const formatDate = (date) => {
  const options = { year: 'numeric', month: 'long', day: 'numeric' };
  return new Date(date).toLocaleDateString(undefined, options);
};

// Función para eliminar un usuario
const deleteUser = (userId) => {
  if (confirm('¿Estás seguro de que deseas eliminar este usuario?')) {
    isLoading.value = true;
    Inertia.delete(`/admin/users/${userId}`, {
      preserveState: true,
      preserveScroll: true,
      onSuccess: () => {
        getUsers();
      },
      onError: () => {
        error.value = 'Error al eliminar el usuario.';
        isLoading.value = false;
      },
    });
  }
};

// Función para extraer el número de página de la URL
const getPageNumber = (url) => {
  const params = new URLSearchParams(url.split('?')[1]);
  return params.get('page');
};
</script>

<template>

  <Head title="Gestión de Usuarios" />

  <AdminLayout>
    <template #header>
      <h1 class="text-2xl font-bold mb-4">Gestión de Usuarios</h1>
    </template>

    <div class="py-5">
      <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">

        <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
          <div class="grid grid-cols-2">
            <div class="flex p-3 text-gray-900">
              <h2 class="text-xl font-bold mb-1 text-gray-700">Gestión de Usuarios</h2>
            </div>
            <div class="flex justify-end">
              <Link href="/admin/users/create"
                class="custom-button-crud">
                Crear Usuario
              </Link>
            </div>
          </div>
        </div>

      <div class="bg-white shadow-md rounded-lg mt-6 p-6">
        <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center gap-2">
          <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="M4 4v16h16V4M4 10h16M10 4v16" />
          </svg>
          Exportar Listas de Usuarios
        </h3>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
          <a href="/admin/export/users/active"
            class="flex items-center justify-center gap-2 bg-green-600 hover:bg-green-500 text-white font-semibold py-3 rounded-lg shadow transition transform hover:-translate-y-1 hover:shadow-lg">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M5 13l4 4L19 7" />
            </svg>
            Activas
          </a>

          <a href="/admin/export/users/expiring"
            class="flex items-center justify-center gap-2 bg-yellow-500 hover:bg-yellow-400 text-white font-semibold py-3 rounded-lg shadow transition transform hover:-translate-y-1 hover:shadow-lg">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            Por vencer
          </a>

          <a href="/admin/export/users/without"
            class="flex items-center justify-center gap-2 bg-gray-600 hover:bg-gray-500 text-white font-semibold py-3 rounded-lg shadow transition transform hover:-translate-y-1 hover:shadow-lg">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M15 12H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            Sin suscripción
          </a>
        </div>
      </div>


        <!-- Barra de Búsqueda y Filtros -->
        <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg p-4 mb-5 mt-5">
          <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-4">
            <div>
              <label class="block text-gray-700">Buscar:</label>
              <input v-model="filters.search" type="text" placeholder="Nombre, Email o ID"
                class="w-full mt-1 p-2 border rounded" />
            </div>
            <div>
              <label class="block text-gray-700">Suscripción:</label>
              <select v-model="filters.subscription_status" class="w-full mt-1 p-2 border rounded">
                <option value="">Todos</option>
                <option value="subscribed">Con suscripción</option>
                <option value="unsubscribed">Sin suscripción</option>
              </select>
            </div>
            <div>
              <label class="block text-gray-700">Fecha Inicio:</label>
              <input v-model="filters.start_date" type="date" class="w-full mt-1 p-2 border rounded" />
            </div>
            <div>
              <label class="block text-gray-700">Fecha Fin:</label>
              <input v-model="filters.end_date" type="date" class="w-full mt-1 p-2 border rounded" />
            </div>
          </div>
          <button @click.prevent="getUsers" class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-700">
            Buscar
          </button>
        </div>

        <!-- Mostrar estado de carga -->
        <div v-if="isLoading" class="text-center py-4">
          <p>Cargando usuarios...</p>
        </div>

        <!-- Mostrar error si existe -->
        <div v-if="error" class="text-red-500 text-center py-4">
          <p>{{ error }}</p>
        </div>

        <!-- Tabla de usuarios -->
        <table v-if="!isLoading && users.length > 0" class="table-auto w-full bg-white shadow-lg rounded-lg">
          <thead>
            <tr>
              <th class="px-4 py-2 text-left">ID</th>
              <th class="px-4 py-2 text-left">Nombre</th>
              <th class="px-4 py-2 text-left">Email</th>
              <th class="px-4 py-2 text-left">Teléfono</th>
              <th class="px-4 py-2 text-left">Suscripción</th>
              <th class="px-4 py-2 text-left">Publicación</th> 
              <th class="px-4 py-2 text-left">Vigencia</th>
              <th class="px-4 py-2 text-left">Acciones</th>
              <th class="px-4 py-2 text-left">Claves</th>

            </tr>
          </thead>
          <tbody>
            <tr v-for="user in users" :key="user.id">
              <td>{{ user.id }}</td>
              <td>{{ user.name }}</td>
              <td>{{ user.email }}</td>
              <td>{{ user.phone || 'No disponible' }}</td>

            <td>
              <div v-if="user.subscriptions && user.subscriptions.length > 0">
                <div v-for="(sub, i) in user.subscriptions" :key="sub.id" class="text-sm">
                  {{ sub.subscription_plan.name }} ({{ sub.subscription_plan.duration }} meses)
                  <span v-if="i < user.subscriptions.length - 1" class="text-gray-400"> | </span>
                </div>
              </div>
              <div v-else class="italic text-gray-500">Sin suscripción</div>
            </td>

              
            <td>
              <div v-if="user.subscriptions && user.subscriptions.length > 0">
                <div v-for="(sub, i) in user.subscriptions" :key="`pub-${sub.id}`" class="text-sm">
                  {{ sub.subscription_plan.publication?.name || 'Sin publicación' }}
                  <span v-if="i < user.subscriptions.length - 1" class="text-gray-400"> | </span>
                </div>
              </div>
              <div v-else class="italic text-gray-500">Sin publicación</div>
            </td>



            <td>
              <div v-if="user.subscriptions && user.subscriptions.length > 0">
                <div v-for="(sub, i) in user.subscriptions" :key="`vig-${sub.id}`" class="text-sm">
                  {{ formatDate(sub.end_date) }}
                  <span v-if="i < user.subscriptions.length - 1" class="text-gray-400"> | </span>
                </div>
              </div>
              <div v-else class="italic text-gray-500">No aplica</div>
            </td>




              <td>
                <Link :href="`/admin/users/${user.id}/edit`" class="text-blue-500 hover:underline">Editar</Link>
                <button @click="deleteUser(user.id)" class="ml-4 text-red-500 hover:underline">Eliminar</button>
              </td>
              
              <td>
                  <button @click="resendCredentials(user.id)" class="bg-green-500 text-white px-3 py-1 rounded hover:bg-green-700">
                      Reenviar
                  </button>
                  <button
                    @click="copyCredentials(user.id)"
                    class="bg-gray-500 text-white px-3 py-1 rounded hover:bg-gray-700"
                  >
                    Copiar
                  </button>


              </td>
            </tr>
          </tbody>
        </table>

        <!-- Paginación -->
        <div v-if="pagination.total > pagination.per_page" class="mt-4">
          <ul class="flex justify-center">
            <li v-for="link in pagination.links" :key="link.label"
              :class="{ 'mx-1': true, 'text-gray-500': !link.url, 'font-bold': link.active }">
              <button v-if="link.url" @click.prevent="changePage(getPageNumber(link.url))" v-html="link.label"
                class="px-3 py-1 rounded hover:bg-gray-200"></button>
              <span v-else v-html="link.label" class="px-3 py-1"></span>
            </li>
          </ul>
        </div>

        <!-- Mensaje cuando no hay usuarios disponibles -->
        <div v-if="!isLoading && users.length === 0" class="py-4 text-center">
          <p>No hay usuarios disponibles.</p>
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
