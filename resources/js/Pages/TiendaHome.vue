Descarga nuestra app en Andr<script setup>
import MainLayout from '@/Layouts/MainLayout.vue'
import { Head, Link, usePage, useForm } from '@inertiajs/vue3'
import { computed } from 'vue'

/* ───── props globales ───── */
const { flipbooks, publication } = usePage().props   // ← paginador y publicación

/* ───── formulario de búsqueda ───── */
const form = useForm({ year: '', keyword: '', edition: '' })
function submitSearch () { form.get('/tiendahome') }

/* ───── helpers ───── */
const pubName = computed(() =>
  publication?.name ? `Revista ${publication.name}` : 'Revista PAF'
)

const pageTitle       = computed(() => `${pubName.value} | Tienda de Revistas`)
const pageDescription = computed(
  () => `Compra, filtra y explora la edición demo de ${pubName.value}.`
)
const canonicalUrl = computed(() =>
  `${window.location.protocol}//${window.location.host}/tiendahome`
)
const listJson = computed(() => ({
  '@context': 'https://schema.org',
  '@type'   : 'ItemList',
  name      : `Listado de ${pubName.value}`,
  itemListElement: flipbooks.data.slice(0, 6).map((f, i) => ({
    '@type'  : 'ListItem',
    position : i + 1,
    url      : `${canonicalUrl.value}/${f.slug}`,
    name     : f.title
  }))
}))

function getCoverImageUrl (src) { return `/storage/${src}` }
function formatCurrency   (amt) { return new Intl.NumberFormat('es-MX',
  { style: 'currency', currency: 'MXN' }).format(amt) }
</script>

<template>
  <!-- ─────────────── SEO dinámico ─────────────── -->
  <Head :title="pageTitle">
    <meta name="description" :content="pageDescription" />
    <link rel="canonical" :href="canonicalUrl" />

    <!-- Open Graph / Twitter -->
    <meta property="og:type"         content="website" />
    <meta property="og:title"        :content="pageTitle" />
    <meta property="og:description"  :content="pageDescription" />
    <meta property="og:url"          :content="canonicalUrl" />
    <meta property="og:image"        content="https://revistapaf.com/assets/img/og-default.jpg" />
    <meta name="twitter:card"        content="summary_large_image" />
    <meta name="twitter:title"       :content="pageTitle" />
    <meta name="twitter:description" :content="pageDescription" />
    <meta name="twitter:image"       content="https://revistapaf.com/assets/img/og-default.jpg" />

    <!-- ItemList solo si hay datos -->
    <script v-if="flipbooks.data.length" type="application/ld+json">
      {{ JSON.stringify(listJson) }}
    </script>

    <!-- prev / next para SEO de paginación -->
    <link v-if="flipbooks.prev_page_url" rel="prev" :href="flipbooks.prev_page_url" />
    <link v-if="flipbooks.next_page_url" rel="next" :href="flipbooks.next_page_url" />
  </Head>

  <!-- ─────────────── UI ─────────────── -->
  <MainLayout>
    <template #header>
      <h2 class="text-xl font-semibold text-gray-800">Tienda</h2>
    </template>

    <section class="py-6">
      <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
        <!-- Filtros -->
        <form
          @submit.prevent="submitSearch"
          class="bg-white shadow rounded-lg p-6 grid gap-4 md:grid-cols-4 mb-6"
        >
          <div>
            <label class="block text-gray-700">Año</label>
            <input v-model="form.year" type="number" placeholder="2024"
              class="w-full border-gray-300 rounded-md mt-1" />
          </div>
          <div>
            <label class="block text-gray-700">Palabra clave</label>
            <input v-model="form.keyword" type="text" placeholder="ISR"
              class="w-full border-gray-300 rounded-md mt-1" />
          </div>
          <div>
            <label class="block text-gray-700">Edición</label>
            <input v-model="form.edition" type="text" placeholder="PAF 853"
              class="w-full border-gray-300 rounded-md mt-1" />
          </div>
          <div class="flex items-end">
            <button class="w-full bg-blue-600 hover:bg-blue-500 text-white py-2 rounded">
              Buscar
            </button>
          </div>
        </form>

        <!-- Listado -->
        <div class="grid gap-6 md:grid-cols-3">
          <div
            v-for="fb in flipbooks.data"
            :key="fb.id"
            class="bg-white rounded-lg shadow p-4 flex flex-col"
          >
            <img
              v-if="fb.cover_image"
              :src="getCoverImageUrl(fb.cover_image)"
              :alt="fb.title"
              class="h-60 w-full object-contain mb-4"
            />
            <h3 class="text-lg font-semibold mb-1">{{ fb.title }}</h3>
            <p class="text-sm text-gray-600 flex-grow">{{ fb.description }}</p>
            <p class="mt-2 font-bold">{{ formatCurrency(fb.price) }}</p>

            <Link
              :href="`/tiendahome/${fb.slug}`"
              class="mt-4 bg-green-600 hover:bg-green-500 text-white text-center py-2 rounded transition-colors"
            >
              Ver detalles
            </Link>
          </div>
        </div>

        <!-- Paginación -->
        <nav
          v-if="flipbooks.last_page > 1"
          class="mt-8 flex justify-center gap-4"
        >
          <Link
            v-if="flipbooks.prev_page_url"
            :href="flipbooks.prev_page_url"
            class="px-4 py-2 bg-gray-200 rounded hover:bg-gray-300"
          >&larr; Anterior</Link>

          <Link
            v-if="flipbooks.next_page_url"
            :href="flipbooks.next_page_url"
            class="px-4 py-2 bg-gray-200 rounded hover:bg-gray-300"
          >Siguiente &rarr;</Link>
        </nav>
      </div>
    </section>
  </MainLayout>
</template>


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

.loading-spinner {
  text-align: center;
  font-size: 18px;
  padding: 20px;
}

.cart-icon {
  position: relative;
  display: inline-block;
}

.cart-icon img {
  width: 32px;
  height: 32px;
}

.cart-item-count {
  position: absolute;
  top: -8px;
  right: -8px;
  background-color: red;
  color: white;
  border-radius: 50%;
  padding: 2px 6px;
  font-size: 12px;
  font-weight: bold;
  display: flex;
  align-items: center;
  justify-content: center;
}
</style>