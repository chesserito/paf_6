<script setup>
import MainLayout from '@/Layouts/MainLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
</script>

<template>

    <!-- SEO del Aviso de Privacidad -->
  <Head>
    <!-- Title & Description -->
    <title>Aviso de Privacidad | Revista PAF</title>
    <meta
      name="description"
      content="Consulta el Aviso de Privacidad de CASIA CREACIONES, S.A. de C.V., responsable del tratamiento de tus datos conforme a la Ley Federal de Protección de Datos Personales."
    />

    <!-- Canonical -->
    <link
      rel="canonical"
      :href="`${window.location.protocol}//${window.location.host}/aviso-privacidad`"
    />

    <!-- Robots: index, follow (es legal indexarla) -->
    <meta name="robots" content="index, follow" />

    <!-- Open Graph -->
    <meta property="og:type"        content="article" />
    <meta property="og:title"       content="Aviso de Privacidad | Revista PAF" />
    <meta property="og:description" content="Información sobre el tratamiento de tus datos personales por CASIA CREACIONES." />
    <meta property="og:url"         :content="`${window.location.protocol}//${window.location.host}/aviso-privacidad`" />
    <meta property="og:image"       content="https://revistapaf.com/assets/img/og-default.jpg" />

    <!-- Twitter Card -->
    <meta name="twitter:card"        content="summary_large_image" />
    <meta name="twitter:title"       content="Aviso de Privacidad | Revista PAF" />
    <meta name="twitter:description" content="Lee nuestro Aviso de Privacidad y conoce cómo protegemos tus datos." />
    <meta name="twitter:image"       content="https://revistapaf.com/assets/img/og-default.jpg" />

    <!-- Datos estructurados: WebPage -->
    <script type="application/ld+json">
    {{
      JSON.stringify({
        "@context": "https://schema.org",
        "@type": "WebPage",
        "name": "Aviso de Privacidad",
        "description": "Aviso de Privacidad de CASIA CREACIONES, S.A. DE C.V.",
        "url": `${window.location.protocol}//${window.location.host}/aviso-privacidad`,
        "dateModified": "2025-02-14",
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
      <h2 class="text-xl font-semibold leading-tight text-gray-800">Aviso de Privacidad</h2>
    </template>

    <div class="py-5">
      <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
        <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
          <div class="p-6 text-gray-900">
            <h1 class="text-4xl font-bold mb-6">Aviso de Privacidad</h1>

            <h2 class="text-2xl font-semibold mt-6">Identidad y Domicilio del Responsable</h2>
            <p>
              CASIA CREACIONES, S.A. DE C.V. (“Casia Creaciones”) se compromete a proteger la privacidad de sus datos
              personales en cumplimiento con la Ley Federal de Protección de Datos Personales en Posesión de los
              Particulares. Este Aviso de Privacidad explica cómo recabamos, utilizamos y protegemos su información
              personal.
            </p>

            <h2 class="text-2xl font-semibold mt-6">1. Datos Personales Recabados</h2>
            <p>Los datos personales que podríamos recabar incluyen:</p>
            <ul class="list-disc ml-6">
              <li>Nombre completo, RFC, CURP, lugar y fecha de nacimiento.</li>
              <li>Nacionalidad, edad, fotografía, historial laboral.</li>
              <li>Domicilios (personal, fiscal, entrega), teléfonos, correos electrónicos.</li>
              <li>Firma autógrafa y otros datos relacionados con su relación comercial con Casia Creaciones.</li>
            </ul>
            <p class="mt-2"><strong>Datos Personales Patrimoniales o Financieros:</strong> Se recabarán cuentas
              bancarias,
              historial crediticio, referencias comerciales e información fiscal para fines de facturación, pago y
              evaluación de calidad de servicios.</p>

            <h2 class="text-2xl font-semibold mt-6">2. Finalidades del Tratamiento de Datos</h2>
            <p>Los datos personales serán utilizados para:</p>
            <ul class="list-disc ml-6">
              <li>Evaluar productos y servicios.</li>
              <li>Realizar facturación y cotizaciones.</li>
              <li>Contacto y pago de servicios.</li>
              <li>Seguridad y actualización de datos.</li>
              <li>Fines mercadotécnicos y publicitarios.</li>
            </ul>

            <h2 class="text-2xl font-semibold mt-6">3. Opciones para Limitar el Uso de Datos</h2>
            <p>
              Si desea limitar el uso de sus datos para las finalidades secundarias, puede hacerlo enviando un correo
              electrónico a <strong>avisodeprivacidad@casiacreaciones.com.mx</strong> con el asunto “Limitación de Uso o
              Divulgación”.
            </p>

            <h2 class="text-2xl font-semibold mt-6">4. Ejercicio de Derechos ARCO (Acceso, Rectificación, Cancelación y
              Oposición)</h2>
            <p>
              Puede ejercer sus derechos de acceso, rectificación, cancelación y oposición enviando un correo a
              <strong>avisodeprivacidad@casiacreaciones.com.mx</strong> con el asunto “ARCO”, incluyendo su nombre,
              domicilio, y número de contacto.
            </p>

            <h2 class="text-2xl font-semibold mt-6">5. Revocación del Consentimiento</h2>
            <p>
              En cualquier momento, puede revocar su consentimiento para el tratamiento de sus datos personales enviando
              una
              solicitud a <strong>avisodeprivacidad@casiacreaciones.com.mx</strong> con la información requerida.
            </p>

            <h2 class="text-2xl font-semibold mt-6">6. Uso de Cookies y Web Beacons</h2>
            <p>
              Este sitio utiliza cookies y web beacons para recopilar datos de navegación como tipo de navegador,
              páginas
              visitadas y dirección IP. Puede deshabilitar estas tecnologías siguiendo las instrucciones de su
              navegador.
            </p>

            <h2 class="text-2xl font-semibold mt-6">7. Cambios al Aviso de Privacidad</h2>
            <p>
              Cualquier cambio a este Aviso de Privacidad será publicado en este mismo sitio.
            </p>

            <p class="mt-4">Fecha de última actualización: 14 de febrero de 2025.</p>
          </div>
        </div>
      </div>
    </div>

  </MainLayout>

</template>
