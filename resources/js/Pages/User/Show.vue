
<template>
    <Head title="Tienda" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">Tienda</h2>
        </template>

        <div class="py-5">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">

                <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                    <div class="grid grid-cols-2">
                        <div class="flex p-3 text-gray-900">
                            <h2 class="text-xl font-bold mb-1 text-gray-700">Detalle del Producto</h2>
                        </div>
                        <div class="flex justify-end mr-4">
                          <Link
                                href="/tienda"
                                class="bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-4 rounded m-2"
                            >
                                Volver a la Tienda
                            </Link>
                        </div>
                    </div>
                </div>


                <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg mt-5">
                  <div class="p-6 text-gray-900">


                    <div class="grid grid-cols-2">

                      <!-- Columna izquierda con la información y botones -->
                      <div class="flex flex-col items-center">
                        <!-- Imagen de portada del flipbook -->
                        <div class="mb-4">
                          <img
                            v-if="flipbook.cover_image"
                            :src="getCoverImageUrl(flipbook.cover_image)"
                            alt="Portada del Flipbook"
                            class="w-1/2 h-auto mx-auto cursor-pointer"
                            @click="togglePdfPreview"
                          />
                          <p v-else>No hay imagen disponible</p>
                        </div>

                        <!-- Recuadro con información del flipbook -->
                        <div class="border border-black bg-white p-4 text-gray-800 mb-6 w-1/2 text-center">
                          <h1 class="text-2xl font-bold mb-2 text-gray-800">{{ flipbook.title }}</h1>
                          <p class="mb-2 text-gray-700">{{ flipbook.description }}</p>
                          <p class="text-blue-500 font-bold">{{ flipbook.price }} MXN</p>
                        </div>

                        <!-- Botones de acción -->
                        <div class="w-1/2">
                          <!-- Botón "Agregar al carrito" -->
                          <form :action="`/tienda/${flipbook.id}/add-to-cart`" method="post" class="flex justify-center">
                            <!-- Token CSRF -->
                            <input type="hidden" name="_token" :value="csrfToken">
                            <button type="submit" class="w-full bg-green-500 text-white px-4 py-2 mb-4">Agregar al carrito</button>
                          </form>

                          <!-- Botón "Ir al carrito" -->
                          <Link href="/cart" class="w-full bg-blue-500 text-white px-4 py-2 inline-block text-center">
                            Ir al carrito
                          </Link>
                        </div>
                      </div>



                      <!-- Columna derecha con la vista previa del PDF -->
                      <div class="flex flex-col items-center">
                        <div class="w-2/3 border border-gray-400 p-2 text-center mb-2">
                          <p class="text-gray-700 mb-2" v-if="!showPdf">Haga clic sobre la portada para ver una vista previa</p>
                          <div v-if="showPdf" class="pdf-viewer border border-gray-400">
                            <iframe
                              :src="getPdfUrl(flipbook.demo_path)"
                              width="100%"
                              height="600px"
                              frameborder="0"
                            >
                              Este navegador no soporta la vista previa de PDF.
                            </iframe>
                          </div>
                        </div>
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
import { usePage, Link } from '@inertiajs/vue3'
import { ref } from 'vue';

const { flipbook, csrf_token } = usePage().props; 
const showPdf = ref(false);
const csrfToken = csrf_token; 

function getCoverImageUrl(coverImage) {
  return `/storage/${coverImage}`;
}

function getPdfUrl(demoPath) {
  // Ajustar la URL del visor de PDF.js para deshabilitar las opciones de descarga e impresión
  const pdfViewerBaseUrl = '/pdfjs/web/viewer.html';
  const pdfFileUrl = `/storage/${demoPath}`;
  
  // Deshabilitar opciones usando las configuraciones de PDF.js (download=false, print=false, zoom ajustado)
  return `${pdfViewerBaseUrl}?file=${encodeURIComponent(pdfFileUrl)}&toolbar=0&navpanes=0&zoom=page-width&print=false&download=false`;
  //return demoPath ? `/storage/${demoPath}` : null;
}

function togglePdfPreview() {
  showPdf.value = !showPdf.value;
}

</script>

<style scoped>
.flipbook-item {
  max-width: 250px;
}

.flipbook-image {
  width: 100%;
  height: auto;
  object-fit: cover;
  border-radius: 8px;
}

.pdf-viewer-container {
  width: 100%;
  height: 500px; /* Tamaño fijo para el visor PDF */
  border: 1px solid black;
  display: flex;
  justify-content: center;
  align-items: center;
}

.loading-spinner {
  text-align: center;
  font-size: 18px;
  padding: 20px;
}

.cart-icon {
  position: relative;
}

.cart-icon img {
  width: 32px;
  height: 32px;
}

.cart-item-count {
  position: absolute;
  top: -10px;
  right: -10px;
  background-color: red;
  color: white;
  border-radius: 50%;
  padding: 5px;
  font-size: 12px;
  font-weight: bold;
  display: flex;
  align-items: center;
  justify-content: center;
}
</style>