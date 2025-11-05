<script setup>
import MainLayout from '@/Layouts/MainLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
</script>

<template>

  <Head>
  <!-- Title & Description -->
  <title>Términos de Servicio | Revista PAF</title>
  <meta
    name="description"
    content="Lee los Términos de Servicio de Prontuario de Actualización Fiscal y conoce tus derechos y responsabilidades al usar nuestro sitio."
  />

  <!-- Canonical -->
  <link
    rel="canonical"
    :href="`${window.location.protocol}//${window.location.host}/terminos`"
  />

  <!-- Robots -->
  <meta name="robots" content="index, follow" />

  <!-- Open Graph -->
  <meta property="og:type"        content="article" />
  <meta property="og:title"       content="Términos de Servicio | Revista PAF" />
  <meta property="og:description" content="Conoce las condiciones de uso y políticas legales de nuestro sitio web." />
  <meta property="og:url"         :content="`${window.location.protocol}//${window.location.host}/terminos`" />
  <meta property="og:image"       content="https://revistapaf.com/assets/img/og-default.jpg" />

  <!-- Twitter Card -->
  <meta name="twitter:card"        content="summary_large_image" />
  <meta name="twitter:title"       content="Términos de Servicio | Revista PAF" />
  <meta name="twitter:description" content="Consulta los Términos de Servicio y comprende tus derechos y obligaciones." />
  <meta name="twitter:image"       content="https://revistapaf.com/assets/img/og-default.jpg" />

  <!-- Datos estructurados: WebPage -->
  <script type="application/ld+json">
  {{
    JSON.stringify({
      "@context": "https://schema.org",
      "@type": "WebPage",
      "name": "Términos de Servicio",
      "description": "Términos y condiciones del sitio Prontuario de Actualización Fiscal.",
      "url": `${window.location.protocol}//${window.location.host}/terminos`,
      "dateModified": "2024-10-27",
      "publisher": {
        "@type": "Organization",
        "name": "CASIA CREACIONES, S.A. DE C.V.",
        "logo": {
          "@type": "ImageObject",
          "url": "https://revistapaf.com/logo-og.png"
        }
      }
    })
  }}
  </script>
</Head>

  <MainLayout>

    <template #header>
      <h2 class="text-xl font-semibold leading-tight text-gray-800">Términos</h2>
    </template>

    <div class="py-5">
      <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
        <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
          <div class="p-6 text-gray-900">
            <h1 class="text-4xl font-bold mb-6">Términos de Servicio</h1>

            <p>
              Bienvenido a Prontuario de Actualización Fiscal. Estos términos y condiciones describen las reglas y
              regulaciones para el uso de nuestro sitio web.
            </p>

            <h2 class="text-2xl font-semibold mt-6">1. Aceptación de los Términos</h2>
            <p>
              Al acceder a este sitio web, asumimos que aceptas estos términos en su totalidad. No continúes usando el
              sitio
              si no aceptas todos los términos y condiciones mencionados en esta página.
            </p>

            <h2 class="text-2xl font-semibold mt-6">2. Propiedad Intelectual</h2>
            <p>
              El contenido de este sitio web es propiedad de Prontuario de Actualización Fiscal, incluyendo textos,
              gráficos, logotipos y otros elementos, protegidos bajo las leyes de propiedad intelectual.
            </p>

            <h2 class="text-2xl font-semibold mt-6">3. Uso del Sitio</h2>
            <p>No debes usar nuestro sitio de manera ilegal o para fines prohibidos. No debes:</p>
            <ul class="list-disc ml-6">
              <li>Publicar material ilegal, ofensivo o difamatorio.</li>
              <li>Distribuir virus u otros programas maliciosos.</li>
              <li>Violar los derechos de propiedad intelectual de terceros.</li>
            </ul>

            <h2 class="text-2xl font-semibold mt-6">4. Responsabilidad</h2>
            <p>
              Prontuario de Actualización Fiscal no se hace responsable de los daños o pérdidas derivados del uso de
              este
              sitio, incluidos, entre otros, daños directos, indirectos, incidentales o consecuentes.
            </p>
            <p>
              Esto incluye específicamente el uso del chat, a través del cual los usuarios pueden realizar consultas o
              recibir respuestas de manera automatizada o personalizada. La plataforma de chat tiene el propósito de
              proporcionar información general y orientación, y no debe interpretarse como asesoramiento profesional
              específico.
            </p>

            <h2 class="text-2xl font-semibold mt-6">5. Privacidad y Protección de Datos</h2>
            <p>
              Al utilizar nuestro servicio, el usuario acepta que su correo electrónico sea recopilado para recibir
              anuncios
              y ofertas especiales. Si no desea recibir información promocional, puede solicitar la eliminación de sus
              datos
              mediante el envío de un formulario de exclusión.
            </p>
            <p>
              Nos comprometemos a proteger la privacidad de nuestros usuarios y a manejar su información de manera
              segura.
              Consulta nuestra
              <Link href="/privacidad" class="text-blue-500 hover:underline">Política de Privacidad</Link> para más
              detalles.
            </p>

            <h2 class="text-2xl font-semibold mt-6">6. Modificaciones</h2>
            <p>
              Nos reservamos el derecho de modificar estos términos en cualquier momento. Recomendamos que los revises
              periódicamente para estar informado de cualquier cambio.
            </p>

            <h2 class="text-2xl font-semibold mt-6">7. Contacto</h2>
            <p>
              Si tienes alguna pregunta sobre estos Términos de Servicio, puedes contactarnos a través de nuestro número
              telefónico:
            </p>
            <p><strong>Teléfono:</strong> 55-6215-5764</p>

            <p class="mt-4">Última actualización: 27 de octubre de 2024.</p>
          </div>
        </div>
      </div>
    </div>

  </MainLayout>

</template>
