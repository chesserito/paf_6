<template>

  <Head title="Suscripciones" />

  <AuthenticatedLayout>
    <template #header>
      <h2 class="text-xl font-semibold leading-tight text-gray-800">Suscripciones</h2>
    </template>

    <div class="py-5">
      <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">

        <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
          <div class="grid grid-cols-2">
            <div class="flex p-3 text-gray-900">
              <h2 class="text-xl font-bold mb-1 text-gray-700">Detalle de la Suscripción</h2>
            </div>
            <div class="flex justify-end mr-4">
              <Link href="/suscripciones"
                class="custom-button-back">
              Volver a la Tienda
              </Link>
            </div>
          </div>
        </div>

        <!-- Detalle de la suscripción -->
        <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg mt-5">
          <div class="p-6 text-gray-900">
            <div class="flex flex-col items-center text-center">

              <!-- Título de la suscripción -->
              <h1 class="text-3xl font-bold text-gray-800 mb-4">{{ suscripcion.title }}</h1>

              <!-- Descripción de la suscripción -->
              <p class="text-lg text-gray-700 mb-4">{{ suscripcion.description }}</p>

              <!-- Precio de la suscripción -->
              <p class="text-xl text-blue-500 font-bold mb-6">{{ suscripcion.price }} MXN</p>

              <!-- Botones de acción -->
              <div class="w-full md:w-1/3">
                <!-- Botón "Agregar al carrito" -->
                <form :action="`/suscripciones/${suscripcion.id}/add-to-cart`" method="post" class="mb-4">
                  <input type="hidden" name="_token" :value="csrfToken">
                  <button type="submit"
                  class="w-full text-center transition-colors duration-300 bg-green-600 text-white py-2 px-4 rounded mt-2 inline-block hover:bg-green-500 hover:text-white" style="text-decoration: none;">
                    Agregar al carrito
                  </button>
                </form>

                <!-- Botón "Ir al carrito" -->
                <Link href="/cart"
                class="w-full text-center transition-colors duration-300 bg-blue-600 text-white py-2 px-4 rounded mt-2 inline-block hover:bg-blue-500 hover:text-white" style="text-decoration: none;">
                Ir al carrito
                </Link>
              </div>

            </div>
          </div>
        </div>

      </div>
    </div>

  </AuthenticatedLayout>
</template>

<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { usePage, Link } from '@inertiajs/vue3';
import { ref } from 'vue';

const { suscripcion, csrf_token } = usePage().props;
const csrfToken = csrf_token;
</script>

<style scoped>
/* Estilos personalizados */
h1 {
  font-size: 2.5rem;
  color: #2d3748;
  /* Color oscuro */
}

p {
  font-size: 1.125rem;
  color: #4a5568;
  /* Texto gris */
}

button,
a {
  font-size: 1.125rem;
  font-weight: bold;
}

button:hover,
a:hover {
  cursor: pointer;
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
