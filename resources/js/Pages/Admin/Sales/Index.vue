<template>
  <Head title="Ventas" />

  <AdminLayout>
    <template #header>
      <h1 class="text-2xl font-bold mb-4">Estadísticas de Ventas</h1>
    </template>

    <!-- Buscador -->
    <div class="mb-6 flex justify-between items-center">
      <div class="relative w-full max-w-md">
        <input
          type="text"
          v-model="searchQuery"
          @input="searchOrders"
          placeholder="Buscar por ID, PayPal, producto..."
          class="p-3 pl-10 w-full border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring focus:border-blue-300"
        />
        <svg
          class="w-5 h-5 text-gray-500 absolute left-3 top-1/2 transform -translate-y-1/2"
          fill="currentColor"
          viewBox="0 0 20 20"
        >
          <!-- SVG del icono de búsqueda -->
          <path
            fill-rule="evenodd"
            d="M12.9 14.32a8 8 0 111.414-1.414l5.387 5.387a1 1 0 01-1.414 1.414l-5.387-5.387zM8 14a6 6 0 100-12 6 6 0 000 12z"
            clip-rule="evenodd"
          ></path>
        </svg>
      </div>
    </div>

    <!-- Tabla de ventas -->
    <div class="py-5">
      <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
        <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg p-6">
          <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
              <tr>
                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  ID de Orden
                </th>
                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  ID de PayPal
                </th>
                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Fecha de Compra
                </th>
                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Producto Adquirido
                </th>
                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Total
                </th>
              </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
              <tr v-for="order in orders.data" :key="order.id">
                <!-- ID de la orden -->
                <td class="px-4 py-2 whitespace-nowrap">
                  {{ order.id }}
                </td>

                <!-- ID de PayPal -->
                <td class="px-4 py-2 whitespace-nowrap">
                  {{ order.paypal_order_id }}
                </td>

                <!-- Fecha de compra -->
                <td class="px-4 py-2 whitespace-nowrap">
                  {{ formatDate(order.created_at) }}
                </td>

                <!-- Productos adquiridos -->
                <td class="px-4 py-2 whitespace-nowrap">
                  <div v-if="order.flipbooks && order.flipbooks.length">
                    <div v-for="flipbook in order.flipbooks" :key="flipbook.id">
                      {{ flipbook.title }}
                    </div>
                  </div>
                  <div v-if="order.subscription_plans && order.subscription_plans.length">
                    <div v-for="plan in order.subscription_plans" :key="plan.id">
                      {{ plan.name }}
                    </div>
                  </div>
                  <div
                    v-if="
                      (!order.flipbooks || !order.flipbooks.length) &&
                      (!order.subscription_plans || !order.subscription_plans.length)
                    "
                  >
                    No hay productos
                  </div>
                </td>

                <!-- Total pagado -->
                <td class="px-4 py-2 whitespace-nowrap">
                  ${{ parseFloat(order.total_paid).toFixed(2) }}
                </td>
              </tr>
            </tbody>
          </table>

          <!-- Paginación -->
          <div class="mt-6 flex justify-between items-center">
            <div>
              <ul class="inline-flex items-center">
                <li v-for="(link, index) in orders.links" :key="index">
                  <button
                    v-if="link.url"
                    @click="fetchPage(link.url)"
                    class="px-4 py-2 border text-gray-700 hover:bg-gray-200"
                    :class="{ 'font-bold': link.active }"
                    v-html="link.label"
                  ></button>
                  <span v-else class="px-4 py-2 border text-gray-500" v-html="link.label"></span>
                </li>
              </ul>
            </div>
            <div class="text-sm text-gray-700">
              Página {{ orders.current_page }} de {{ orders.last_page }}
            </div>
          </div>



        </div>
      </div>
    </div>

    <!-- Gráficas de ventas -->
    <div class="my-8 max-w-full">
      <h2 class="text-xl font-bold mb-4">Gráficas de Ventas</h2>
      <div class="overflow-hidden">
        <ChartComponent :chartData="chartData" :chartOptions="chartOptions" />
      </div>
    </div>





  </AdminLayout>
</template>

<script setup>
import { ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { Inertia } from '@inertiajs/inertia';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import ChartComponent from '@/Components/ChartComponent.vue';
import { debounce } from 'lodash-es';

// Definir props
const props = defineProps({
  orders: Object,
  salesByMonth: Object,
  filters: Object,
});

// Variable reactiva para el término de búsqueda
const searchQuery = ref(props.filters.search || '');

// Función para buscar órdenes con debounce
const searchOrders = debounce(() => {
  Inertia.get('/admin/sales', { search: searchQuery.value }, {
    preserveState: true,
    preserveScroll: true,
    replace: true,
    only: ['orders', 'filters', 'salesByMonth'],
  });
}, 500);


// Función para manejar la paginación
const fetchPage = (url) => {
  Inertia.get(url, {}, {
    preserveState: true,
    preserveScroll: true,
    only: ['orders', 'filters', 'salesByMonth'],
  });
};


// Accedemos a orders desde props
const orders = props.orders;

// Función para formatear fechas
const formatDate = (dateString) => {
  if (!dateString) return '';
  const options = { year: 'numeric', month: 'long', day: 'numeric' };
  return new Date(dateString).toLocaleDateString('es-ES', options);
};

// Datos para el gráfico de ventas
const chartData = ref({});

if (props.salesByMonth && Object.keys(props.salesByMonth).length > 0) {
  chartData.value = {
    labels: Object.keys(props.salesByMonth),
    datasets: [
      {
        label: 'Ventas por Mes',
        backgroundColor: '#42A5F5',
        data: Object.values(props.salesByMonth),
      },
    ],
  };
} else {
  console.warn(
    'salesByMonth está vacío o no definido, inicializando chartData con valores por defecto'
  );
  chartData.value = {
    labels: [],
    datasets: [
      {
        label: 'Ventas por Mes',
        backgroundColor: '#42A5F5',
        data: [],
      },
    ],
  };
}

const chartOptions = ref({
  responsive: true,
  maintainAspectRatio: false, // Deshabilitar la relación de aspecto para que se adapte al contenedor
  plugins: {
    legend: {
      display: true,
      position: 'top',
    },
  },
});



</script>

<style scoped>
/* Estilos adicionales para mejorar la UI */
.table-auto {
  width: 100%;
  border-collapse: collapse;
}
th,
td {
  padding: 12px;
}
th {
  background-color: #f9fafb;
  color: #6b7280;
  font-weight: 600;
  text-transform: uppercase;
}
tbody tr:hover {
  background-color: #f1f5f9;
}

/* Estilos adicionales para la gráfica */
.my-8 {
  max-width: 100%;
  overflow-x: auto; /* Permitir que la gráfica se ajuste sin estirarse */
}

canvas {
  display: block;
  width: 100% !important; /* Asegurar que el canvas ocupe el ancho completo */
}


</style>
