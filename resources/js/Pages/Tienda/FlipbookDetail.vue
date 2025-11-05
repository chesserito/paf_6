<template>
    <!-- SEO para página de producto -->
  <Head>
    <!-- Title y Description -->
    <title>{{ flipbook.title }} | Tienda Revista PAF</title>
    <meta
      name="description"
      :content="flipbook.description?.substring(0, 155)"
    />

    <!-- Canonical -->
    <link
      rel="canonical"
      :href="`${window.location.protocol}//${window.location.host}/tiendahome/${flipbook.slug}`"
    />

    <!-- Open Graph -->
    <meta property="og:type"        content="product" />
    <meta property="og:title"       :content="flipbook.title" />
    <meta property="og:description" :content="flipbook.description?.substring(0, 200)" />
    <meta property="og:url"         :content="`${window.location.protocol}//${window.location.host}/tiendahome/${flipbook.slug}`" />
    <meta property="og:image"       :content="getCoverImageUrl(flipbook.cover_image)" />

    <!-- Twitter Card -->
    <meta name="twitter:card"        content="summary_large_image" />
    <meta name="twitter:title"       :content="flipbook.title" />
    <meta name="twitter:description" :content="flipbook.description?.substring(0, 200)" />
    <meta name="twitter:image"       :content="getCoverImageUrl(flipbook.cover_image)" />

    <!-- Datos estructurados: Book + Offer -->
    <script type="application/ld+json">
    {{
      JSON.stringify({
        "@context": "https://schema.org",
        "@type": "Book",
        "name": flipbook.title,
        "description": flipbook.description,
        "image": getCoverImageUrl(flipbook.cover_image),
        "offers": {
          "@type": "Offer",
          "price": flipbook.price,
          "priceCurrency": "MXN",
          "availability": "https://schema.org/InStock",
          "url": `${window.location.protocol}//${window.location.host}/tiendahome/${flipbook.slug}`
        }
      })
    }}
    </script>
  </Head>

  <!-- ⬇️ CAMBIO → MainLayout en vez de AuthenticatedLayout -->
  <MainLayout>

    <template #header>
      <h2 class="text-xl font-semibold leading-tight text-gray-800">Tienda</h2>
    </template>

    <div class="py-5">
      <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">

        <!-- Barra superior -->
        <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
          <div class="grid grid-cols-2">
            <div class="flex p-3 text-gray-900">
              <h2 class="text-xl font-bold mb-1 text-gray-700">Detalle del Producto</h2>
            </div>
            <div class="flex justify-end mr-4">
              <Link
                href="/tiendahome"
                class="bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-4 rounded m-2"
              >
                Volver a la Tienda
              </Link>
            </div>
          </div>
        </div>

        <!-- Tarjeta principal -->
        <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg mt-5">
          <div class="p-6 text-gray-900">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">

              <!-- Columna izquierda -->
              <div class="flex flex-col items-center">
                <img
                  v-if="flipbook.cover_image"
                  :src="getCoverImageUrl(flipbook.cover_image)"
                  alt="Portada del Flipbook"
                  class="w-3/4 h-auto mx-auto cursor-pointer rounded shadow mb-4"
                  @click="togglePdfPreview"
                />
                <p v-else>No hay imagen disponible</p>

                <div class="border border-gray-300 bg-white p-4 text-center mb-6 w-3/4">
                  <h1 class="text-2xl font-bold mb-2">{{ flipbook.title }}</h1>
                  <p class="text-gray-700 mb-2 whitespace-pre-line">{{ flipbook.description }}</p>
                  <p class="text-blue-600 font-bold">{{ flipbook.price }} MXN</p>
                </div>

                <Link
                  href="/register"
                  class="block bg-blue-600 hover:bg-blue-500 text-white font-semibold py-2 px-4 rounded w-3/4 text-center"
                >
                  Suscríbete para comprar
                </Link>
              </div>

              <!-- Columna derecha -->
              <div class="flex flex-col items-center">
                <div class="w-full border border-gray-300 p-2 text-center">
                  <p class="text-gray-700 mb-2" v-if="!showPdf">
                    Haga clic sobre la portada para ver una vista previa
                  </p>
                  <div v-if="showPdf">
                    <iframe
                      :src="getPdfUrl(flipbook.demo_path)"
                      width="100%"
                      height="600"
                      frameborder="0"
                    ></iframe>
                  </div>
                </div>
              </div>

            </div>
          </div>
        </div>

      </div>
    </div>
  </MainLayout>
</template>

<script setup>
import MainLayout from '@/Layouts/MainLayout.vue'
import { Head, Link, usePage } from '@inertiajs/vue3'
import { ref } from 'vue'

const { flipbook } = usePage().props
const showPdf = ref(false)

function getCoverImageUrl(path) {
  return `/storage/${path}`
}
function getPdfUrl(demoPath) {
  const viewer = '/pdfjs/web/viewer.html'
  const file   = `/storage/${demoPath}`
  return `${viewer}?file=${encodeURIComponent(file)}&toolbar=0&navpanes=0&zoom=page-width`
}
function togglePdfPreview() {
  showPdf.value = !showPdf.value
}
</script>

<style scoped>
iframe{border-radius:4px}
</style>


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
