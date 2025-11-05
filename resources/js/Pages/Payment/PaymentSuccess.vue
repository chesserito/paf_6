<template>
  <div class="container mx-auto py-20">
    <div class="bg-white shadow-md rounded-lg p-8">
      <h1 class="text-4xl font-bold text-green-600 text-center">¡Pago Completado con Éxito!</h1>
      <p class="text-xl mt-6 text-center">Gracias por tu compra.</p>

      <!-- Información de la compra -->
      <div class="mt-10">
        <h2 class="text-2xl font-semibold mb-4">Detalles de la Orden</h2>
        <p><strong>Número de Orden:</strong> {{ order.order_id }}</p>
        <p><strong>Total Pagado:</strong> ${{ order.total_paid }}</p>

        <h3 class="text-xl font-semibold mt-6 mb-2">Artículos Comprados:</h3>
        <ul class="list-disc pl-6">
          <li v-for="item in order.items" :key="item.name" class="mb-2">
            <strong>{{ item.name }}</strong> - ${{ item.price }} x {{ item.quantity }}
          </li>
        </ul>
      </div>

      <div class="mt-10 text-center">
        <Link href="/dashboard" class="w-1/3 text-center transition-colors duration-300 bg-blue-600 text-white py-2 px-4 rounded mt-2 inline-block hover:bg-blue-500 hover:text-white" style="text-decoration: none;">
          Ir a Mi Cuenta
        </Link>
      </div> 
    </div>
  </div>
</template>

<script setup>
import { Link, usePage } from '@inertiajs/vue3';

const page = usePage();
const order = page.props.order || {};
</script>

<style scoped>
.container {
  max-width: 800px;
}
</style>
