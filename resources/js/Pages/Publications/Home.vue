<script setup>
import MainLayout            from '@/Layouts/MainLayout.vue'
import { Head, Link }        from '@inertiajs/vue3'
import { computed }          from 'vue'

import smartphoneImg from '../../../assets/img/smartphone.png'


/* ===== 1. props ===== */
const props = defineProps({
  /* datos globales */
  canLogin:               Boolean,
  canRegister:            Boolean,
  otherPublications: Array,
  demosByPublication: Object,
  promoCoupon: Object,

  /* flipbooks y planes */
  latestDemoFlipbooks:    { type: Array, default: () => [] },
  recentFlipbooks:        { type: Array, default: () => [] },
  subscriptionPlans:      { type: Array, default: () => [] },

  /* publicación activa (puede venir null) */
  activePublication: { type: Object, default: () => null },
})

/* ===== 2. nombre dinámico de la publicación ===== */
const pubName = computed(() =>
  props.activePublication?.name ?? 'Revisa PAF Default'
)

// Función para construir URL dinámica usando subdominio
function publicationUrl(pub) {
  if (!pub.subdomain) {
    // Publicación principal, ir al dominio raíz (sin subdominio)
    const host = window.location.hostname
    const parts = host.split('.')
    // Si hay subdominio, quítalo para ir al dominio principal
    if (parts.length > 2) {
      parts.shift() // elimina el subdominio actual
    }
    return window.location.protocol + '//' + parts.join('.')
  } else {
    // Publicación con subdominio, reemplaza o agrega
    const host = window.location.hostname
    const parts = host.split('.')
    if (parts.length > 2) {
      parts[0] = pub.subdomain // reemplaza subdominio actual
    } else {
      parts.unshift(pub.subdomain) // agrega subdominio
    }
    return window.location.protocol + '//' + parts.join('.')
  }
}

// Título dinámico optimizado
const pageTitle = computed(() => {
  // nombre limpio (p.ej. “ECHO” o “PAF 852”)
  const name = props.activePublication?.name ?? 'Revista PAF';
  // Formato SEO-friendly:
  return `${name} | Tienda en línea`;
});

// Datos JSON-LD para ItemList (ejemplo acortado)
const itemListJson = computed(() => ({
  "@context": "https://schema.org",
  "@type": "ItemList",
  "name": `Listado de ${pubName}`,
  "itemListElement": props.recentFlipbooks.slice(0, 6).map((f, i) => ({
    "@type": "ListItem",
    "position": i + 1,
    "url": `${window.location.origin}/public-flipbooks/${f.id}`,
    "name": f.title
  }))
}));


function latestDemo(pub) {
  const demos = props.demosByPublication[pub.id]
  if (!demos || demos.length === 0) return null
  // Asume que están ordenados, o toma el último
  return demos[0] // o demos[demos.length-1]
}

function calcularPrecioConDescuento(precio) {
  if (!props.promoCoupon) return precio;

  const { discount_type, discount_amount } = props.promoCoupon;

  if (discount_type === 'fixed') {
    return Math.max(precio - discount_amount, 0);
  } else if (discount_type === 'percentage') {
    return Math.round(precio * (1 - discount_amount / 100));
  }

  return precio;
}


</script>


<style scoped>
.flip-horizontal {
  transition: transform 0.5s ease;
}

.flip-horizontal:hover {
  transform: rotateY(180deg);
}

.cover-image {
  max-width: 150px;
  /* Ajusta el ancho máximo según tus necesidades */
  height: 300px;
  /* Mantiene la proporción de la imagen */
  margin: 0 auto;
  /* Centrar la imagen horizontalmente */
  border-radius: 10px;
  /* Bordes redondeados */
  box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
  /* Sombra suave */
  transition: transform 0.3s ease, box-shadow 0.3s ease;
  /* Transiciones suaves */
}

.cover-image:hover {
  transform: scale(1.05);
  /* Efecto de hover para hacerla ligeramente más grande */
  box-shadow: 0 8px 16px rgba(0, 0, 0, 0.2);
  /* Sombra más intensa al hacer hover */
}

img {
  filter: drop-shadow(0px 8px 12px rgba(0, 0, 0, 0.2));
}
</style>

<template>

<Head :title="pageTitle">
  <meta
    name="description"
    :content="`Compra tus revistas fiscales de ${pubName.value}. Accede a demos y suscríbete hoy.`"
  />
  <link rel="canonical" :href="canonicalUrl" />

  <!-- Open Graph -->
  <meta property="og:title"       :content="pageTitle" />
  <meta property="og:description" content="Explora la Tienda en línea de ${pubName.value}." />
  <meta property="og:url"         :content="canonicalUrl" />
  <meta property="og:image"       content="https://revistapaf.com/assets/img/og-default.jpg" />

  <!-- Twitter Card -->
  <meta name="twitter:title"       :content="pageTitle" />
  <meta name="twitter:description" content="Compra tus revistas fiscales de ${pubName.value}." />
  <meta name="twitter:image"       content="https://revistapaf.com/assets/img/og-default.jpg" />
</Head>


  <MainLayout>

    <template #header>
      <h2 class="text-xl font-semibold leading-tight text-gray-800">Home</h2>
    </template>

    <div class="py-12">
      <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
        <div class="overflow-hidden bg-white">
          <div class="p-0 text-gray-900">

            <section id="hero" class="hero bg-gray-100 py-20">

              <div class="container mx-auto flex flex-col md:flex-row items-center justify-between">
                <!-- Texto y botones del Hero -->
                <div class="hero-text md:w-1/2 text-center md:text-left">
                  <h1 class="text-4xl md:text-5xl font-bold text-gray-900">
                    {{ pubName }}
                  </h1>
                  <p class="mt-4 text-lg text-gray-600">
                    Las mejores revistas en el ámbito fiscal
                  </p>
                  <div class="mt-6 flex justify-center md:justify-start space-x-4 text-center">
                    <a href="/register"
                      class="transition-colors duration-300 bg-blue-600 text-white px-6 py-2 rounded-full hover:bg-blue-500 hover:text-white w-40"
                      style="text-decoration: none;">
                      Inicie hoy
                    </a>
                    <a href="https://www.youtube.com/watch?v=TG90AcVyM68" target="_blank" rel="noopener noreferrer"
                      class="transition-colors duration-300 bg-blue-600 text-white px-6 py-2 rounded-full hover:bg-blue-500 hover:text-white w-40"
                      style="text-decoration: none;">
                      <i class="bi bi-play-circle"></i>
                      <span>Vea el Video</span>
                    </a>

                  </div>
                </div>


                <!-- Sección para los 3 flipbooks más recientes -->
                <section class="py-16">
                  <div class="container mx-auto px-4 text-center">
                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-8">
                      <!-- Tarjeta de Flipbook -->
                      <div
                        v-for="flipbook in recentFlipbooks"
                        :key="flipbook.id"
                        class="relative group bg-white shadow-lg rounded-xl overflow-hidden transform transition-transform hover:scale-105"
                      >
                        <!-- Portada del flipbook -->
                        <img
                          :src="`/storage/${flipbook.cover_image}`"
                          :alt="flipbook.title"
                          class="mx-auto h-48 w-auto object-contain md:h-72 md:w-full md:object-cover transition-all duration-300"
                        />

                        <!-- Overlay que aparece al hacer hover -->
                        <div
                          class="absolute inset-0 bg-black bg-opacity-60 opacity-0 group-hover:opacity-100 flex items-center justify-center transition-opacity duration-300"
                        >
                          <Link
                            :href="`/public-flipbooks/${flipbook.id}`"
                            target="_blank"
                            class="bg-blue-600 text-white px-4 py-2 rounded-full text-sm hover:bg-blue-500 transition-all duration-300"
                          >
                            Vea un Avance
                          </Link>
                        </div>
                      </div>
                    </div>
                  </div>
                </section>



              </div>
            </section>



          </div>
        </div>
      </div>
    </div>


    <!-- 🔹 Banner destacado global o por publicación -->
    <div v-if="promoCoupon" 
        class="relative bg-gradient-to-r from-blue-600 via-indigo-600 to-purple-600 text-white py-12 px-8 rounded-2xl shadow-2xl mb-10 text-center overflow-hidden animate-fadeIn">

      <div class="absolute inset-0 bg-black/20"></div>

      <h2 class="text-3xl md:text-4xl font-bold relative z-10">
        {{ promoCoupon.banner_title || '🎁 ¡Oferta especial de lanzamiento!' }}
      </h2>

      <p class="mt-3 text-lg md:text-xl relative z-10">
        {{ promoCoupon.banner_message || 'Aprovecha un descuento especial en tu suscripción.' }}
      </p>

      <div class="mt-5 relative z-10">
        <span class="bg-white text-blue-700 px-5 py-2 rounded-lg font-mono text-lg shadow-md">
          {{ promoCoupon.code }}
        </span>
      </div>

      <a href="/register"
        class="relative z-10 mt-6 inline-block bg-white text-blue-700 font-semibold px-8 py-3 rounded-full hover:bg-gray-100 transition transform hover:scale-105 shadow-md">
        🚀 Usar cupón ahora
      </a>
    </div>



                  <!-- ... sección otras publicaciones ... -->

  <section class="py-16 bg-gray-50">
    <div class="container mx-auto px-4">
      <h2 class="text-3xl font-bold mb-8 text-center">Conozca nuestras otras publicaciones</h2>

      <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-4 gap-8">
        <div
          v-for="pub in otherPublications"
          :key="pub.id"
          class="bg-white rounded-lg shadow-lg p-6 flex flex-col items-center text-center hover:shadow-xl transition"
        >
                  <img
            v-if="pub.logo_path"
            :src="`/storage/${pub.logo_path}`"
            alt="Logo publicación"
            class="w-24 h-24 object-contain mb-4"
          />
          <a
            v-if="pub.latestDemo"
            :href="publicationUrl(pub)"
            target="_blank"
            rel="noopener noreferrer"
            class="block w-full cursor-pointer"
          >
            <img
              :src="`/storage/${pub.latestDemo.cover_image}`"
              :alt="pub.latestDemo.title"
              class="w-full max-h-48 object-contain rounded mb-4"

            />
          </a>
          <h3 class="text-xl font-semibold mb-2">{{ pub.name }}</h3>
        </div>
      </div>
    </div>
  </section>

<!-- Sección de Suscripciones -->
<section class="py-20 bg-gradient-to-b from-white to-gray-100">
  <div class="container mx-auto text-center">

    <!-- Título -->
    <h2 class="text-5xl font-bold text-gray-800 mb-6">💳 Suscríbete a Revista PAF</h2>
    <p class="text-lg text-gray-600 mb-12">Elige entre nuestras opciones Básica o Plus y accede a múltiples beneficios.</p>

    <!-- Tarjetas -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-10">

      <!-- Suscripción Básica -->
      <div class="relative bg-white shadow-lg rounded-xl p-10 transition-transform transform hover:scale-105 hover:shadow-xl">
        <h3 class="text-3xl font-bold text-gray-800 mb-4">📘 Electrónica Básica</h3>

        <!-- Precios -->
        <div class="text-3xl text-red-600 font-bold mb-4">
          <p>
            <span
              v-if="promoCoupon"
              class="line-through text-gray-400 mr-2"
            >
              $280
            </span>
            ${{ calcularPrecioConDescuento(280) }}
            <span class="text-base text-gray-500 font-normal">por mes</span>
          </p>

          <p>
            <span
              v-if="promoCoupon"
              class="line-through text-gray-400 mr-2"
            >
              $3,000
            </span>
            ${{ calcularPrecioConDescuento(3000) }}
            <span class="text-base text-gray-500 font-normal">por año</span>
          </p>
          <p v-if="promoCoupon" class="text-green-600 text-sm font-semibold mb-2">
            🎉 Usando el cupón: {{ promoCoupon.code }}
          </p>
        </div>


        <!-- Beneficios -->
        <ul class="text-left text-gray-700 space-y-3 mb-6 text-lg">
          <li>📚 Acceso a la hemeroteca mensual</li>
          <li>📱 Disponible en web y app</li>
          <li>🤖 Consultor fiscal: 3 consultas al día</li>
        </ul>

        <!-- Botón -->
        <a href="/register" class="block bg-blue-600 text-white py-3 px-6 rounded-lg hover:bg-blue-500 transition">
          🚀 Suscribirse Ahora
        </a>
      </div>

      <!-- Suscripción Plus -->
      <div class="relative bg-white shadow-lg rounded-xl p-10 transition-transform transform hover:scale-105 hover:shadow-xl">
        <h3 class="text-3xl font-bold text-gray-800 mb-4">🌟 Electrónica Plus</h3>

        <!-- Precios -->
        <div class="text-3xl text-red-600 font-bold mb-4">
          <p>
            <span v-if="promoCoupon" class="line-through text-gray-400 mr-2">
              $350
            </span>
            ${{ calcularPrecioConDescuento(350) }}
            <span class="text-base text-gray-500 font-normal">por mes</span>
          </p>
          <p>
            <span v-if="promoCoupon" class="line-through text-gray-400 mr-2">
              $4,056
            </span>
            ${{ calcularPrecioConDescuento(4056) }}
            <span class="text-base text-gray-500 font-normal">por año</span>
          </p>
           <p v-if="promoCoupon" class="text-green-600 text-sm font-semibold mb-2">
            🎉 Usando el cupón: {{ promoCoupon.code }}
          </p>
        </div>


        <!-- Beneficios -->
        <ul class="text-left text-gray-700 space-y-3 mb-6 text-lg">
          <li>📚 Acceso a toda la hemeroteca PAF</li>
          <li>📱 Acceso desde app y web</li>
          <li>🤖 Consultor fiscal: 3 consultas al día</li>
          <li>🖨 Imprime las revistas que necesites</li>
          <li>🔐 Descarga y activa tus ejemplares</li>
        </ul>

        <!-- Botón -->
        <a href="/register" class="block bg-blue-600 text-white py-3 px-6 rounded-lg hover:bg-blue-500 transition">
          🚀 Suscribirse Ahora
        </a>
      </div>

    </div>
  </div>
</section>



  <!-- Sección Herramientas Gratuitas -->
  <section class="py-16 bg-gradient-to-r from-gray-100 to-gray-200">
    <div
      class="container mx-auto flex flex-col md:flex-row items-center justify-center px-6"
    >
      <!-- Icono / Ilustración -->
      <div class="mb-6 md:mb-0 md:w-1/2 flex justify-center">
        <img
          src="../../../assets/img/tools.svg"

          alt="Herramientas Gratuitas"
          class="w-64 h-auto drop-shadow-lg"
        />
      </div>

      <!-- Contenido -->
      <div class="md:w-1/2 text-center md:text-left">
        <h2 class="text-4xl font-bold text-gray-800">
          ¡Herramientas para suscriptores!
        </h2>

        <p class="mt-4 text-lg text-gray-600">
          Tu suscripción a <strong>{{ pubName }}</strong> desbloquea una
          colección de utilidades prácticas sin costo adicional:
        </p>

        <ul class="mt-6 space-y-3 text-left text-gray-600">
          <li class="flex items-start">
            <i class="bi bi-calculator text-blue-600 text-xl mr-3"></i>
            <span>+20&nbsp;calculadoras fiscales, descarga tus operaciones en pdf</span>
          </li>
          <li class="flex items-start">
            <i class="bi bi-book text-blue-600 text-xl mr-3"></i>
            <span>Manuales en línea y descargables en PDF</span>
          </li>
          <li class="flex items-start">
            <i class="bi bi-play-btn text-blue-600 text-xl mr-3"></i>
            <span>Videoteca temática actualizada cada mes</span>
          </li>
          <li class="flex items-start">
            <i class="bi bi-chat-dots text-blue-600 text-xl mr-3"></i>
            <span>Acceso preferente a webinars y foros en vivo</span>
          </li>
        </ul>

        <div class="mt-8 flex justify-center md:justify-start">
          <a
            href="https://portaldeactualizacionfiscal.com"
            target="_blank"
            rel="noopener noreferrer"
            class="flex items-center bg-blue-600 text-white px-6 py-3 rounded-lg shadow-lg hover:bg-blue-500 transition transform hover:scale-105"
          >
            <i class="bi bi-box-arrow-up-right text-2xl mr-3"></i>
            <span>Visitar portaldeactualizacionfiscal.com</span>
          </a>
        </div>

        <p class="mt-4 text-sm text-gray-500">
          Inicia sesión con las <strong>mismas credenciales</strong> de tu
          cuenta en Revista PAF.
        </p>
      </div>
    </div>
  </section>


    <!-- Sección de Revistas Electrónicas -->
    <section id="revistas-demo" class="py-20 bg-gradient-to-b from-gray-50 to-white">
      <div class="container mx-auto flex flex-col md:flex-row items-center justify-between px-6">

        <!-- Ventajas de visualizar flipbooks (Texto - Izquierda) -->
        <div class="w-full md:w-1/2 md:pr-12">
          <h2 class="text-4xl font-bold text-gray-800 mb-6">📖 Ventajas de nuestras revistas electrónicas</h2>
          <ul class="space-y-6">
            <li class="flex items-start">
              <i class="bi bi-cloud-arrow-down-fill text-4xl text-purple-500 mr-4"></i>
              <div>
                <h3 class="text-xl font-semibold text-gray-700">📥 archivo descargable</h3>
                <p class="text-gray-600">Descarga tu revista PAF y consúltala en PC o en USB para llevarla contigo.</p>
              </div>
            </li>
            <li class="flex items-start">
              <i class="bi bi-device-mobile text-4xl text-blue-500 mr-4"></i>
              <div>
                <h3 class="text-xl font-semibold text-gray-700">📱 disponible en cualquier dispositivo</h3>
                <p class="text-gray-600">Accede a tus revistas desde tu móvil, tablet o computadora.</p>
              </div>
            </li>
            <li class="flex items-start">
              <i class="bi bi-calendar-check-fill text-4xl text-green-500 mr-4"></i>
              <div>
                <h3 class="text-xl font-semibold text-gray-700">📅 acceso permanente</h3>
                <p class="text-gray-600">Una vez comprada, tu revista estará disponible para siempre sin caducidad.</p>
              </div>
            </li>
            <li class="flex items-start">
              <i class="bi bi-stars text-4xl text-yellow-500 mr-4"></i>
              <div>
                <h3 class="text-xl font-semibold text-gray-700">🌟 la mejor calidad visual</h3>
                <p class="text-gray-600">Disfruta de una experiencia de lectura nítida y agradable.</p>
              </div>
            </li>
            <li class="flex items-start">
              <i class="bi bi-printer text-4xl text-red-500 mr-4"></i>
              <div>
                <h3 class="text-xl font-semibold text-gray-700">🖨 impresora PAF</h3>
                <p class="text-gray-600">Si lo necesitas, imprime tu revista con la impresora PAF. <a
                    href="https://revistapaf.com/storage/downloads/ImpresoraPAF.exe"
                    class="text-blue-500 underline">Descárgala aquí.</a></p>
              </div>
            </li>
            <li class="flex items-start">
              <i class="bi bi-chat-dots text-4xl text-teal-500 mr-4"></i>
              <div>
                <h3 class="text-xl font-semibold text-gray-700">🤖 consultor fiscal</h3>
                <p class="text-gray-600">Consultor en línea de respuesta inmediata, disponible en tu cuenta.</p>
              </div>
            </li>
            <li class="flex items-start">
              <i class="bi bi-envelope-paper text-4xl text-orange-500 mr-4"></i>
              <div>
                <h3 class="text-xl font-semibold text-gray-700">📧 consultas ilimitadas vía correo</h3>
                <p class="text-gray-600">Realiza las consultas que necesites de manera ilimitada vía correo electrónico.
                </p>
              </div>
            </li>
          </ul>
          <div class="mt-10">
            <Link href="/register"
              class="transition-transform transform hover:scale-105 bg-blue-600 text-white py-3 px-6 rounded-lg inline-block hover:bg-blue-500">
            🚀 ¡suscríbete ahora!
            </Link>
          </div>
        </div>

        <!-- Flipbook demo más reciente (Imagen - Derecha) -->
        <div class="w-full md:w-1/2 mb-8 md:mb-0 flex justify-center">
          <div v-if="latestDemoFlipbooks.length > 0" class="rounded-lg transition transform hover:scale-105">
            <div v-for="flipbook in latestDemoFlipbooks" :key="flipbook.id" class="text-center">

              <!-- Hacer que la imagen sea un enlace -->
              <a :href="`/public-flipbooks/${flipbook.id}`" target="_blank" rel="noopener noreferrer">
                <img :src="`/storage/${flipbook.cover_image}`" alt="Portada de revista"
                  class="w-full max-w-[280px] h-auto object-cover mx-auto rounded-lg shadow-lg hover:shadow-xl transition" />
              </a>

              <!-- Información del flipbook -->
              <h3 class="text-xl font-bold mt-4">{{ flipbook.title }}</h3>
              <p class="mt-2 text-gray-600">{{ flipbook.description }}</p>

              <!-- Botón de "Ver un avance" -->
              <a :href="`/public-flipbooks/${flipbook.id}`" target="_blank" rel="noopener noreferrer"
                class="transition-transform transform hover:scale-105 bg-blue-600 text-white py-2 px-4 rounded-lg mt-4 inline-block hover:bg-blue-500">
                🔍 vea un avance
              </a>
            </div>
          </div>
          <div v-else>
            <p class="text-gray-700">No hay revistas demo disponibles en este momento.</p>
          </div>
        </div>

      </div>
    </section>

    <!---Sección de la app-->
    <section class="bg-gradient-to-r from-gray-100 to-gray-200 py-12">
      <div class="container mx-auto flex flex-col md:flex-row items-center justify-center px-6">
        <!-- Imagen del smartphone -->

  <div class="mb-6 md:mb-0 md:w-1/2 flex justify-center">
    <img :src="smartphoneImg" alt="App disponible en Android" class="w-80 h-auto drop-shadow-lg" />
  </div>

        <!-- Texto y botón -->
        <div class="md:w-1/2 text-center md:text-left">
          <h2 class="text-4xl font-bold text-gray-800">
            ¡Descarga nuestra app en Android!
          </h2>
          <p class="mt-4 text-lg text-gray-600">
            Si ya eres suscriptor accede a tus revistas fiscales favoritas desde cualquier lugar con nuestra aplicación
            oficial.
          </p>
          <div class="mt-6 flex justify-center md:justify-start">
            <a href="https://play.google.com/store/apps/details?id=com.flutterpaf.application" target="_blank"
              class="flex items-center bg-green-600 text-white px-6 py-3 rounded-lg shadow-lg hover:bg-green-500 transition transform hover:scale-105">
              <i class="bi bi-google-play text-2xl mr-3"></i>
              <span class="text-lg">Descargar en Google Play</span>
            </a>
          </div>
        </div>
      </div>
    </section>

  </MainLayout>

</template>
