<script setup>
import { Head, Link, router } from '@inertiajs/vue3'
import { ref, onMounted } from 'vue'
import MainLayout from '@/Layouts/MainLayout.vue'

const props = defineProps({
  demoFlipbooks: Object,
  publications: Array,
  selectedPublicationId: Number,
})

const publicationId = ref(props.selectedPublicationId ?? null)
const canonicalUrl = ref('')

onMounted(() => {
  canonicalUrl.value = `${window.location.protocol}//${window.location.host}/flipbooks-demo`
})

function changePublication() {
  router.get('/flipbooks-demo', {
    publication_id: publicationId.value,
  }, {
    preserveState: false,
    replace: true,
  })
}

function loadMore() {
  if (props.demoFlipbooks.next_page_url) {
    router.get(props.demoFlipbooks.next_page_url, {}, {
      preserveScroll: true,
      preserveState: true,
    })
  }
}
</script>

<style scoped>
.flip-card {
  transition: transform 0.3s ease;
}
.flip-card:hover {
  transform: scale(1.05);
}
</style>

<template>
  <Head>
    <title>Revistas Demo | Revista PAF</title>
    <meta
      name="description"
      content="Visualiza un avance gratuito de las revistas electrónicas PAF. Explora nuestras ediciones demo antes de suscribirte."
    />
    <link rel="canonical" :href="canonicalUrl" />
    <meta name="robots" content="index, follow" />
    <meta property="og:type" content="website" />
    <meta property="og:title" content="Revistas Demo | Revista PAF" />
    <meta property="og:description" content="Explora nuestras revistas electrónicas demo y disfruta de un avance gratuito." />
    <meta property="og:url" :content="canonicalUrl" />
    <meta property="og:image" content="https://revistapaf.com/assets/img/og-default.jpg" />
    <meta name="twitter:card" content="summary_large_image" />
    <meta name="twitter:title" content="Revistas Demo | Revista PAF" />
    <meta name="twitter:description" content="Disfruta de un adelanto gratuito de nuestras revistas fiscales en formato digital." />
    <meta name="twitter:image" content="https://revistapaf.com/assets/img/og-default.jpg" />

    <script type="application/ld+json">
    {{
      JSON.stringify({
        "@context": "https://schema.org",
        "@type": "ItemList",
        "name": "Revistas Demo PAF",
        "itemListElement": demoFlipbooks.data.slice(0, 6).map((f, idx) => ({
          "@type": "ListItem",
          "position": idx + 1,
          "url": `${canonicalUrl.value}/public-flipbooks/${f.id}`,
          "name": f.title
        }))
      })
    }}
    </script>
  </Head>

  <MainLayout>
    <template #header>
      <h2 class="text-xl font-semibold leading-tight text-gray-800">Revistas Demo</h2>
    </template>

    <div class="py-5">
      <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
        <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
          <div class="grid grid-cols-2">
            <div class="flex p-3 text-gray-900">
              <h2 class="text-xl font-bold mb-1 text-gray-700">Revistas Electrónicas Demo</h2>
            </div>
          </div>
        </div>

        <!-- Selector de publicación -->
        <div class="mt-6">
          <label for="publication" class="block mb-2 text-sm font-medium text-gray-700">Filtrar por publicación:</label>
          <select id="publication" v-model="publicationId" @change="changePublication"
                  class="w-full md:w-1/3 border border-gray-300 rounded px-3 py-2">
            <option :value="null">Todas las publicaciones</option>
            <option v-for="pub in publications" :key="pub.id" :value="pub.id">
              {{ pub.name }}
            </option>
          </select>
        </div>

        <!-- Grid de demos -->
        <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg p-6 mt-5">
          <p class="text-gray-600 mb-5">
            Explora nuestras revistas de demostración y visualiza un avance de cada una.
          </p>

          <div v-if="demoFlipbooks.data.length" class="grid grid-cols-1 md:grid-cols-3 gap-8">
            <div v-for="flipbook in demoFlipbooks.data" :key="flipbook.id"
              class="relative group bg-white shadow-md rounded-lg overflow-hidden flip-card">
              <div class="w-full h-auto md:h-[520px] flex justify-center bg-gray-100">
                <img :src="`/storage/${flipbook.cover_image}`" :alt="flipbook.title"
                  class="max-h-full w-auto object-contain rounded" />
              </div>
              <div class="absolute inset-0 bg-black bg-opacity-50 opacity-0 group-hover:opacity-100 flex items-center justify-center transition-opacity">
                <Link :href="`/public-flipbooks/${flipbook.id}`" target="_blank"
                      class="transition-colors duration-300 bg-blue-600 text-white px-4 py-2 rounded-full text-sm hover:bg-blue-500 hover:text-white"
                      style="text-decoration: none;">
                  Ver Demo
                </Link>
              </div>
            </div>
          </div>

          <!-- Si no hay resultados -->
          <div v-else class="mt-8 text-center">
            <p class="text-gray-700">No hay flipbooks demo disponibles en este momento.</p>
          </div>

          <!-- Cargar más -->
          <div v-if="demoFlipbooks.next_page_url" class="text-center mt-8">
            <button @click="loadMore"
                    class="px-6 py-2 bg-blue-600 text-white rounded hover:bg-blue-500 transition">
              Cargar más
            </button>
          </div>
        </div>
      </div>
    </div>
  </MainLayout>
</template>
