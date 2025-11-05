<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

// Props recibidas desde el servidor
const props = defineProps({
  orders: {
    type: Array,
    default: () => [] // Asegura que orders siempre sea un array
  },
});

// Log para verificar los datos recibidos
console.log('Orders:', props.orders);

// Función para convertir la fecha de DD/MM/YYYY a un formato que pueda ser interpretado por new Date()
const parseDate = (dateString) => {
  const [day, month, year] = dateString.split('/');
  return new Date(`${year}-${month}-${day}`);
};

// Función para formatear fechas
const formatDate = (dateString) => {
  if (!dateString) return 'Fecha no disponible';
  
  // Asume que la fecha está en formato DD/MM/YYYY
  const [day, month, year] = dateString.split('/');
  const date = new Date(`${year}-${month}-${day}`);
  
  if (isNaN(date.getTime())) return 'Fecha no disponible'; // Verifica si la fecha es válida

  const options = { year: 'numeric', month: 'long', day: '2-digit' };
  return date.toLocaleDateString('es-ES', options);
};
</script>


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
tbody tr:hover {
  background-color: #f1f5f9;
}
</style>


<template>
  <Head title="Pedidos" />

  <AuthenticatedLayout>
    <template #header>
      <!-- Encabezado opcional si lo necesitas -->
    </template>

    <div class="py-5">
      <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
        
        <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
          <div class="p-3 text-gray-900">
            <h2 class="text-xl font-bold mb-1 text-gray-700">Mis Pedidos</h2>
          </div>
        </div>

        <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg mt-5">
          <div v-if="orders.length > 0">
            <div class="p-4 text-gray-900">
              <table class="table-auto w-full bg-white shadow-lg rounded-lg">
                <thead>
                  <tr>
                    <th class="py-2 px-4 text-left">Pedido</th>
                    <th class="py-2 px-4 text-left">Fecha</th>
                    <th class="py-2 px-4 text-left">Método de pago</th>
                    <th class="py-2 px-4 text-left">Producto(s)</th>
                    <th class="py-2 px-4 text-left">Total</th>
                  </tr>
                </thead>
                <tbody>
                  <tr
                    v-for="order in orders"
                    :key="order.id"
                    class="hover:bg-gray-100 transition"
                  >
                    <!-- Pedido (ID de la compra) -->
                    <td class="py-2 px-4">#{{ order.id }}</td>

                    <!-- Fecha de Compra -->
                    <td class="py-2 px-4">{{ formatDate(order.date) }}</td>

                    <!-- Método de pago -->
                    <td class="py-2 px-4">
                      {{ order.paypal_order_id ? `PayPal, ID ${order.paypal_order_id}` : 'Método de pago no disponible' }}
                    </td>

                    <!-- Productos adquiridos (flipbooks y/o suscripciones) -->
                    <td class="py-2 px-4">
                      <ul>
                        <li v-for="item in order.items" :key="item.product_name">
                          {{ item.product_name }} ({{ item.quantity }})
                        </li>
                      </ul>
                    </td>

                    <!-- Total Pagado -->
                    <td class="py-2 px-4">
                      {{ order.total ? `$${parseFloat(order.total).toFixed(2)}` : '$0.00' }}
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

          <!-- Mensaje si no hay compras -->
          <div v-else>
            <div class="p-4 text-gray-900">
              <p class="text-gray-700">Aún no has realizado ninguna compra.</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>
