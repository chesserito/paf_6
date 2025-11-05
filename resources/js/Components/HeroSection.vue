<template>
  <section id="hero" class="hero bg-gray-200 py-20">
    <div class="container mx-auto flex flex-col md:flex-row items-center justify-between">
      <!-- Texto y botones del Hero -->
      <div class="hero-text md:w-1/2 text-center md:text-left">
        <h1 class="text-4xl md:text-5xl font-bold text-gray-900">
          Portal de Actualización Fiscal
        </h1>
        <p class="mt-4 text-lg text-gray-600">
          Las mejores revistas en el ámbito fiscal.
        </p>
        <div class="mt-6 flex justify-center md:justify-start space-x-4">
          <a href="#about" class="bg-blue-500 text-white px-6 py-2 rounded-full hover:bg-blue-600">
            Inicie hoy
          </a>
          <a href="https://www.youtube.com/watch?v=dnr77fPOBZQ" class="flex items-center space-x-2 text-blue-500 hover:text-blue-600">
            <i class="bi bi-play-circle"></i>
            <span>Vea el Video</span>
          </a>
        </div>
      </div>
      
      <!-- Imagen del lado derecho -->
      <div class="hero-image md:w-1/2 mt-10 md:mt-0">
        <img src="@assets/img/hero-img.png" alt="Revistas" class="w-full h-auto">
      </div>
    </div>

    <!-- Sección de Icon Boxes (Tarjetas) -->
    <div class="icon-boxes mt-12">
      <div class="container mx-auto px-4">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">
          <!-- Tarjeta 1 -->
          <div class="bg-white shadow-lg rounded-lg p-6 text-center hover:shadow-xl transition-shadow duration-300">
            <div class="icon text-blue-500 text-4xl mb-4">
              <i class="bi bi-easel"></i>
            </div>
            <h4 class="text-xl font-bold mb-2">Compra Individual</h4>
            <p class="text-gray-600">
              Explora nuestra amplia colección de revistas y compra las ediciones que más te interesen. Disfruta de contenido de calidad en la palma de tu mano.
            </p>
          </div>
          
          <!-- Tarjeta 2 -->
          <div class="bg-white shadow-lg rounded-lg p-6 text-center hover:shadow-xl transition-shadow duration-300">
            <div class="icon text-blue-500 text-4xl mb-4">
              <i class="bi bi-gem"></i>
            </div>
            <h4 class="text-xl font-bold mb-2">Suscripción Editorial</h4>
            <p class="text-gray-600">
              ¿Tienes una editorial favorita? Suscríbete a una editorial en particular y obtén acceso a todas sus publicaciones. Mantente actualizado con las últimas tendencias y noticias.
            </p>
          </div>

          <!-- Tarjeta 3 -->
          <div class="bg-white shadow-lg rounded-lg p-6 text-center hover:shadow-xl transition-shadow duration-300">
            <div class="icon text-blue-500 text-4xl mb-4">
              <i class="bi bi-geo-alt"></i>
            </div>
            <h4 class="text-xl font-bold mb-2">Suscripción Plus</h4>
            <p class="text-gray-600">
              Con nuestra Suscripción Plus, obtén acceso ilimitado a todas las revistas disponibles en nuestra plataforma. Descubre, lee y disfruta sin límites.
            </p>
          </div>

          <!-- Tarjeta 4 -->
          <div class="bg-white shadow-lg rounded-lg p-6 text-center hover:shadow-xl transition-shadow duration-300">
            <div class="icon text-blue-500 text-4xl mb-4">
              <i class="bi bi-command"></i>
            </div>
            <h4 class="text-xl font-bold mb-2">Soporte y Atención al Cliente</h4>
            <p class="text-gray-600">
              ¿Necesitas ayuda? Nuestro equipo de soporte está aquí para asistirte. Contáctanos en cualquier momento y resolveremos tus dudas y problemas.
            </p>
          </div>
        </div>
      </div>
    </div>
  </section>
</template>

<style scoped>
.hero {
  background-color: #e6f0e6; /* Tono suave para evitar fatiga visual */
}

.hero-text h1 {
  color: #2d3748; /* Texto oscuro para buen contraste */
}

.hero-text p {
  color: #4a5568; /* Subtítulo en gris suave */
}

.icon-boxes {
  margin-top: 3rem;
}

.icon-boxes .icon {
  font-size: 2.5rem;
}

.icon-boxes h4 {
  color: #2d3748;
}

.icon-boxes p {
  color: #4a5568;
}
</style>
