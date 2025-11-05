<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';
import { format, differenceInCalendarDays } from 'date-fns';


const fileUrl = '/storage/downloads/ImpresoraPAF.exe';


const props = defineProps({
  auth: Object,
  subscriptions: Array, // ✅ nuevo: lista de suscripciones activas
  isSubscribed: Boolean
});

// Formatea una fecha para mostrarla como "dd/MM/yyyy"
function formatDate(dateStr) {
  return format(new Date(dateStr), 'dd/MM/yyyy');
}

// Calcula los días hasta vencimiento
function daysUntil(dateStr) {
  return differenceInCalendarDays(new Date(dateStr), new Date());
}
</script>


<template>

  <Head title="Panel de Control - Usuario" />

  <AuthenticatedLayout>
    <template #header>
      <h2 class="text-xl font-semibold leading-tight text-gray-800">Panel de Usuario</h2>
    </template>

    <div class="py-5">
      <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">

        <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
          <div class="p-3 text-gray-900">
            <h2 class="text-xl font-bold mb-1 text-gray-700">¡Bienvenido {{ auth.user.name }}!</h2>
          </div>
        </div>

        <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg p-6 mt-5">

          <!-- Mostrar el estado de las suscripciones -->
          <div class="bg-gray-50 p-5 rounded-lg border border-gray-200">
            <div v-if="isSubscribed">
              <h3 class="text-lg font-semibold text-gray-700 mb-2">Suscripciones activas:</h3>
              
              <div
                v-for="sub in subscriptions"
                :key="sub.id"
                class="mb-4 p-4 border rounded bg-white shadow-sm"
              >
                <p>
                  <strong>{{ sub.subscription_plan?.name || 'Plan desconocido' }}</strong>
                  &mdash; activa hasta el <strong>{{ formatDate(sub.end_date) }}</strong>
                </p>

                <p class="text-sm text-gray-600 mt-1">
                  Inicio: {{ formatDate(sub.start_date) }} &middot;
                  Total pagado: ${{ Number(sub.total_cost || 0).toFixed(2) }}

                </p>

                <div v-if="daysUntil(sub.end_date) <= 30" class="mt-2">
                  <p class="text-red-500 text-sm">
                    Tu suscripción vence en {{ daysUntil(sub.end_date) }} días.
                  </p>
                  <a
                    href="/producto/renovacion"
                    class="transition-colors duration-300 bg-blue-600 text-white py-2 px-4 rounded mt-2 inline-block hover:bg-blue-500 hover:text-white"
                  >
                    ¡Renueva ahora con 20% de descuento!
                  </a>
                </div>
              </div>
            </div>

            <div v-else>
              <p class="text-gray-600">No tienes suscripciones activas en este momento.</p>
              <a
                href="/suscripciones"
                class="transition-colors duration-300 bg-blue-600 text-white py-2 px-4 rounded mt-2 inline-block hover:bg-blue-500 hover:text-white"
              >
                🎉 Usa el cupón <strong>REN2025</strong> ¡y obtén un descuento especial! 🎉
              </a>
            </div>
          </div>


          <!-- Botón para descargar el archivo ejecutable -->
          <div class="bg-gray-50 p-5 rounded-lg border border-gray-200 mt-6">
            <h3 class="text-lg font-semibold text-gray-700">Descargar ImpresoraPAF</h3>
            <p class="text-sm text-gray-600 mt-2">
              Descargue la aplicación para imprimir sus revistas.
            </p>
            <a :href="fileUrl" download
              class="transition-colors duration-300 bg-blue-600 text-white py-2 px-4 rounded mt-2 inline-block hover:bg-blue-500 hover:text-white"
              style="text-decoration: none;">
              Descargar ImpresoraPAF.exe
            </a>
            <p class="text-sm text-gray-600 mt-2">
              *Corregimos algunos errores de la aplicación, si tuviera problemas con algún número avísenos y con gusto le ayudaremos.
            </p>
          </div>

          <!-- Sección de Descarga de la Aplicación Móvil -->
          <div class="bg-gray-50 p-5 rounded-lg border border-gray-200 mt-6 flex items-center">
            <!-- Icono de Android -->
            <div class="flex-shrink-0">
              <img src="../../../assets/img/smartphone.png" alt="Disponible en Android"
                class="w-24 h-auto md:w-32 drop-shadow-lg">
            </div>

            <!-- Información y Botón -->
            <div class="ml-4">
              <h3 class="text-lg font-semibold text-gray-700">Descarga Nuestra Aplicación</h3>
              <p class="text-sm text-gray-600 mt-2">
                Accede a tus revistas fiscales desde cualquier lugar con nuestra app oficial.
              </p>
              <a href="https://play.google.com/store/apps/details?id=com.flutterpaf.application" target="_blank"
                class="transition-colors duration-300 bg-green-600 text-white py-2 px-4 rounded-lg mt-2 inline-block hover:bg-green-500 hover:text-white flex items-center">
                <i class="bi bi-google-play text-xl mr-2"></i>
                Descargar en Google Play
              </a>
            </div>
          </div>

          <!-- Herramientas Gratuitas para Suscriptores -->
          <div
            class="bg-gray-50 p-5 rounded-lg border border-gray-200 mt-6 flex flex-col md:flex-row items-center"
          >
            <!-- Ilustración -->
            <div class="w-full md:w-1/3 flex justify-center mb-4 md:mb-0">
              <!-- Usa tu SVG propio -->
              <img
                src="../../../assets/img/tools.svg"
                alt="Herramientas Gratuitas"
                class="w-40 h-auto drop-shadow-lg"
              />
              <!-- ▸ Si prefieres el componente:
                  <ToolsIcon :size="160" class="drop-shadow-lg" /> -->
            </div>

            <!-- Texto y CTA -->
            <div class="w-full md:w-2/3 md:pl-6">
              <h3 class="text-lg font-semibold text-gray-700">
                Herramientas disponibles para ti
              </h3>

              <p class="text-sm text-gray-600 mt-2">
                Como suscriptor activo de <strong>Revista PAF</strong> accedes sin costo a:
              </p>

              <ul class="mt-4 space-y-2 text-sm text-gray-600">
                <li class="flex items-start">
                  <i class="bi bi-calculator text-blue-600 text-base mr-3"></i>
                  +20&nbsp;calculadoras fiscales interactivas
                </li>

                <li class="flex items-start">
                  <i class="bi bi-book text-blue-600 text-base mr-3"></i>
                  Manuales descargables en PDF
                </li>

                <li class="flex items-start">
                  <i class="bi bi-play-btn text-blue-600 text-base mr-3"></i>
                  Videoteca temática actualizada
                </li>

                <li class="flex items-start">
                  <i class="bi bi-chat-dots text-blue-600 text-base mr-3"></i>
                  Webinars y foros de consulta en vivo
                </li>
              </ul>

              <a
                href="https://portaldeactualizacionfiscal.com"
                target="_blank"
                rel="noopener noreferrer"
                class="transition-colors duration-300 bg-blue-600 text-white py-2 px-4 rounded inline-block mt-4 hover:bg-blue-500"
              >
                Ir a portaldeactualizacionfiscal.com
              </a>

              <p class="text-xs text-gray-500 mt-2">
                Inicia sesión con las <strong>mismas credenciales</strong> de tu cuenta
                en Revista PAF.
              </p>
            </div>
          </div>



        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>
