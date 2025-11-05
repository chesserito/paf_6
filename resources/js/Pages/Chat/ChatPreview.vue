<template>
  <div class="user-dashboard">
    <div class="main-content">
      <UserSidebar />

      <div class="content p-6 bg-gray-100">
        <h1 class="text-2xl font-bold mb-4">Consultor Casia (Muestra)</h1>

        <p class="text-gray-600 mb-4">
          ¡Obtén acceso al Consultor Casia con nuestra suscripción! Podrás realizar consultas ilimitadas y obtener respuestas precisas y rápidas.
        </p>

        <p class="text-gray-500">
          Suscríbete ahora para disfrutar de todas las funciones.
        </p>

        <!-- Redirección a la página de suscripciones con Inertia -->
        <Link href="/subscriptions" class="text-blue-500 hover:underline">
          Suscríbete ahora
        </Link>
      </div>
    </div>
  </div>
</template>

<script setup>
// Importar el componente de enlace de Inertia.js
//import { Inertia } from '@inertiajs/inertia'; // Importa Inertia
</script>

<style scoped>
.main-content {
  display: flex;
}

/* Área de contenido */
.content {
  margin-top: 64px; /* Altura del encabezado fijo */
  margin-left: 250px; /* Ancho de la barra lateral fija */
  padding: 20px;
  background-color: #f4f4f4; /* Fondo claro */
  min-height: calc(100vh - 64px); /* Asegura que el contenido llene el espacio restante */
  flex: 1;
}
</style>
