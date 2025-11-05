<template>
    <AdminLayout>
      <Head title="Correos Enviados" />
      
      <div class="container mx-auto p-4">
        <h2 class="text-2xl font-bold mb-4">Correos Enviados</h2>
  
        <!-- Barra de Búsqueda -->
        <div class="mb-4 flex flex-col md:flex-row gap-2 items-center">
          <input
            v-model="searchTerm"
            type="text"
            placeholder="Buscar por email o tipo de correo..."
            class="border border-gray-300 rounded px-3 py-2 w-full md:w-1/3"
          />
          <button
            @click="fetchEmails(1)"
            class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700"
          >
            Buscar
          </button>
        </div>
  
        <!-- Tabla de correos -->
        <div class="overflow-x-auto bg-white shadow-md rounded-lg p-4">
          <table class="w-full border-collapse">
            <thead class="bg-gray-100">
              <tr>
                <th class="py-2 px-4 text-left">Email</th>
                <th class="py-2 px-4 text-left">Tipo de Correo</th>
                <th class="py-2 px-4 text-left">Enviado</th>
                <th class="py-2 px-4 text-center">Estado</th>
                <th class="py-2 px-4 text-center">Acciones</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="email in emails.data" :key="email.id">
                <td class="py-2 px-4 border">{{ email.email }}</td>
                <td class="py-2 px-4 border">
                  <!-- Ejemplo: blade_name = 'subscription_assigned' -->
                  {{ email.blade_name || 'Desconocido' }}
                </td>
                <td class="py-2 px-4 border">
                  <!-- Ejemplo: email.sent_at -->
                  {{ formatDate(email.sent_at) }}
                </td>
                <td class="py-2 px-4 border text-center">
                  <button
                    class="px-4 py-2 rounded text-white"
                    :class="email.opened_at ? 'bg-green-500' : 'bg-red-500'"
                  >
                    {{ email.opened_at ? 'Visto' : 'No visto' }}
                  </button>
                </td>
                <td class="py-2 px-4 border text-center">
                  <button
                    @click="resendEmail(email.id)"
                    class="bg-blue-500 text-white px-3 py-1 rounded hover:bg-blue-700"
                  >
                    Reenviar
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
  
          <!-- Mensaje si no hay correos -->
          <div v-if="emails.data.length === 0" class="text-center text-gray-500 mt-4">
            No hay correos registrados.
          </div>
        </div>
  
        <!-- Paginación Manual (Siguiente / Anterior) -->
        <div class="mt-4 flex justify-between items-center">
          <div>
            Mostrando {{ emails.data.length }} de {{ emails.total }} correos.
          </div>
          <div class="space-x-2">
            <button
              @click="prevPage"
              :disabled="emails.page <= 1"
              class="bg-gray-300 text-black px-3 py-1 rounded disabled:opacity-50"
            >
              Anterior
            </button>
            <button
              @click="nextPage"
              :disabled="emails.page * limit >= emails.total"
              class="bg-gray-300 text-black px-3 py-1 rounded disabled:opacity-50"
            >
              Siguiente
            </button>
          </div>
        </div>
  
      </div>
    </AdminLayout>
  </template>
  
  <script setup>
  import { ref, onMounted } from "vue";
  import axios from "axios";
  import AdminLayout from "@/Layouts/AdminLayout.vue";
  import { Head } from "@inertiajs/vue3";
  
  // Objeto principal para almacenar correos y metadatos
  const emails = ref({
    data: [],
    total: 0,
    page: 1,
    limit: 10,
  });
  
  // Campos para la búsqueda y la paginación
  const searchTerm = ref("");
  const limit = ref(10); // 10 correos
  const isLoading = ref(false);
  
  function formatDate(dateString) {
    if (!dateString) return "—";
    const date = new Date(dateString);
    return date.toLocaleString(); // Ajusta el formato según prefieras
  }
  
  // Función para obtener correos del servidor
  const fetchEmails = async (page = 1) => {
    try {
      isLoading.value = true;
      const response = await axios.get("/admin/emails", {
        params: {
          search: searchTerm.value,
          limit: limit.value,
          page: page,
        },
      });
      emails.value = {
        data: response.data.data,
        total: response.data.total,
        page: response.data.page,
        limit: response.data.limit,
      };
    } catch (error) {
      console.error("Error al obtener los correos:", error);
    } finally {
      isLoading.value = false;
    }
  };
  
  // Función para reenviar correo
  const resendEmail = async (emailId) => {
    if (confirm("¿Deseas reenviar este correo?")) {
      try {
        // Ajusta la ruta según tu configuración (ver web.php)
        // Ej: /admin/resend/{id}
        await axios.post(`/admin/resend/${emailId}`);
        alert("Correo reenviado con éxito.");
      } catch (error) {
        alert("Error al reenviar el correo.");
        console.error(error);
      }
    }
  };
  
  // Navegación en la paginación
  const nextPage = () => {
    fetchEmails(emails.value.page + 1);
  };
  const prevPage = () => {
    if (emails.value.page > 1) {
      fetchEmails(emails.value.page - 1);
    }
  };
  
  // Al montar el componente, cargamos los datos
  onMounted(() => fetchEmails(1));
  </script>
  
  <style scoped>
  table {
    width: 100%;
    border-collapse: collapse;
  }
  th,
  td {
    border: 1px solid #ddd;
    padding: 8px;
    text-align: left;
  }
  th {
    background-color: #f3f3f3;
  }
  .disabled\:opacity-50:disabled {
    opacity: 0.5;
  }
  </style>
  