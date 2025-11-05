<script setup>
import { ref, onMounted } from 'vue'
import { useForm, Head, Link } from '@inertiajs/vue3'
import MainLayout from '@/Layouts/MainLayout.vue'

const canonicalUrl = ref('')

const SITE_KEY = import.meta.env.VITE_RECAPTCHA_SITE_KEY

onMounted(() => {
  if (!document.getElementById('recaptcha-script')) {
    const script = document.createElement('script')
    script.id    = 'recaptcha-script'
    script.src   = `https://www.google.com/recaptcha/api.js?render=${SITE_KEY}`
    script.async = script.defer = true
    document.head.appendChild(script)
  }
})

onMounted(() => {
  canonicalUrl.value = `${window.location.protocol}//${window.location.host}/consultas`
})

const form = useForm({
  name: '',
  phone: '',
  email: '',
  subject: '',
  message: '',
  recaptcha_token: ''
})

const isSubmitting = ref(false)
const success       = ref(null)
const error         = ref(null)

const submitForm = async () => {
  isSubmitting.value = true
  success.value      = null
  error.value        = null

  try {
    await new Promise(resolve => window.grecaptcha.ready(resolve))
    form.recaptcha_token = await window.grecaptcha.execute(SITE_KEY, { action: 'submit' })

    form.post('/consultas/enviar', {
      onSuccess: () => {
        success.value = 'Su consulta ha sido enviada con éxito.'
        form.reset()
      },
      onError: () => {
        error.value = 'Hubo un error al enviar el formulario. Inténtelo de nuevo.'
      },
      onFinish: () => {
        isSubmitting.value = false
      },
    })
  } catch {
    error.value        = 'Error al validar reCAPTCHA. Inténtelo de nuevo.'
    isSubmitting.value = false
  }
}
</script>





<template>
 
  <!-- SEO para la página de Consultas -->
  <Head>
    <!-- Title & Description -->
    <title>Consultor Fiscal | Revista PAF</title>
    <meta
      name="description"
      content="Envíe su consulta fiscal a nuestros especialistas. Complete el formulario y reciba respuesta profesional en poco tiempo."
    />

    <!-- Canonical -->
    <link rel="canonical" :href="canonicalUrl" />

    <!-- Robots -->
    <meta name="robots" content="index, follow" />

    <!-- Open Graph -->
    <meta property="og:type"        content="website" />
    <meta property="og:title"       content="Consultor Fiscal | Revista PAF" />
    <meta property="og:description" content="Formulario de consultas fiscales personalizadas para suscriptores y visitantes." />
    <meta property="og:url"         :content="`${window.location.protocol}//${window.location.host}/consultas`" />
    <meta property="og:image"       content="https://revistapaf.com/assets/img/og-default.jpg" />

    <!-- Twitter Card -->
    <meta name="twitter:card"        content="summary_large_image" />
    <meta name="twitter:title"       content="Consultor Fiscal | Revista PAF" />
    <meta name="twitter:description" content="Envía tu pregunta fiscal y recibe asesoría especializada." />
    <meta name="twitter:image"       content="https://revistapaf.com/assets/img/og-default.jpg" />

    <!-- Datos estructurados: ContactPage -->
    <script type="application/ld+json">
    {{
      JSON.stringify({
        "@context": "https://schema.org",
        "@type": "ContactPage",
        "name": "Consultor Fiscal Revista PAF",
        "url": `${window.location.protocol}//${window.location.host}/consultas`,
        "description": "Formulario para enviar consultas fiscales a CASIA CREACIONES, S.A. DE C.V.",
        "publisher": {
          "@type": "Organization",
          "name": "CASIA CREACIONES, S.A. DE C.V.",
          "logo": {
            "@type": "ImageObject",
            "url": "https://revistapaf.com/logo-og.png"
          }
        },
        "contactOption": [{
          "@type": "ContactPoint",
          "contactType": "customer support",
          "email": "avisodeprivacidad@casiacreaciones.com.mx"
        }]
      })
    }}
    </script>
  </Head>


  <MainLayout>

    <template #header>
      <h2 class="text-xl font-semibold leading-tight text-gray-800">Consultor</h2>
    </template>

    <!-- Contenido principal -->
    <div class="py-5">
      <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">

        <!-- Encabezado de la sección -->
        <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
          <div class="grid grid-cols-2">
            <div class="flex p-3 text-gray-900">
              <h2 class="text-xl font-bold mb-1 text-gray-700">Consultor Fiscal</h2>
            </div>
            <div class="flex justify-end mr-4">
              <!--<Link href="/cart" class="cart-icon relative px-2 mt-3 text-center">
              <img src="../../assets/img/cart-icon.png" alt="Carrito" class="w-8 h-8" /> 
              <span v-if="cartItems > 0"
                class="cart-item-count absolute bg-red-500 text-white rounded-full text-xs px-2 py-1">
                {{ cartItems }}
              </span>
              </Link>-->
            </div>
          </div>
        </div>

        <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg p-6 mt-5">

          <div class="mx-auto max-w-3xl bg-white shadow-md rounded-lg p-6">
            <p class="text-gray-700 mb-6">
              Le recomendamos redactar bien su pregunta, mientras mejor redactada esté mejor será la respuesta.
              Su respuesta le será enviada a la brevedad. Al solicitar una consulta acepta nuestros
              <Link href="/terminos" class="text-blue-500 hover:underline">términos de servicio</Link>.
              Si quieres probar el nuevo <strong>Consultor Casia</strong> de respuesta inmediata,
              <Link href="/login" class="text-blue-500 hover:underline">inicia sesión</Link> o
              <Link href="/register" class="text-blue-500 hover:underline">regístrate</Link>.
            </p>

            <!-- Mensajes de estado -->
            <div v-if="successMessage" class="bg-green-100 text-green-700 p-3 rounded mb-4">
              {{ successMessage }}
            </div>
            <div v-if="errorMessage" class="bg-red-100 text-red-700 p-3 rounded mb-4">
              {{ errorMessage }}
            </div>

            <form @submit.prevent="submitForm">
              <!-- Nombre -->
              <div class="mb-4">
                <label class="block text-gray-700">Nombre *</label>
                <input type="text" v-model="form.name" required class="w-full px-4 py-2 border rounded" />
              </div>

              <!-- Teléfono -->
              <div class="mb-4">
                <label class="block text-gray-700">Teléfono *</label>
                <input type="tel" v-model="form.phone" required class="w-full px-4 py-2 border rounded" />
              </div>

              <!-- Email -->
              <div class="mb-4">
                <label class="block text-gray-700">Email *</label>
                <input type="email" v-model="form.email" required class="w-full px-4 py-2 border rounded" />
              </div>

              <!-- Tema -->
              <div class="mb-4">
                <label class="block text-gray-700">Tema *</label>
                <input type="text" v-model="form.subject" required class="w-full px-4 py-2 border rounded" />
              </div>

              <!-- Pregunta -->
              <div class="mb-4">
                <label class="block text-gray-700">Pregunta *</label>
                <textarea v-model="form.message" required rows="4" class="w-full px-4 py-2 border rounded"></textarea>
              </div>

              <!-- Botón de Envío -->
              <button type="submit" :disabled="isSubmitting"
                class="w-1/3 bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-500 transition">
                {{ isSubmitting ? "Enviando..." : "Enviar Consulta" }}
              </button>
            </form>
          </div>


        </div>

      </div>
    </div>



  </MainLayout>

</template>
