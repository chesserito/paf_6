<script setup>
import Chatbot from '@/Components/ChatBot.vue';
</script>

<template>

  <footer class="bg-gray-800 text-white min-h-40">

    <!-- Logo -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
      <div class="flex justify-center mt-2">
        <ul class="space-y-2 text-sm/6">
          <li><a href="/" class="hover:text-gray-300" style="text-decoration: none;">Inicio</a></li>
          <li><a href="/terminos" class="hover:text-gray-300" style="text-decoration: none;">Términos de Servicio</a></li>
          <li><a href="/aviso-de-privacidad" class="hover:text-gray-300" style="text-decoration: none;">Aviso de Privacidad</a></li>
        </ul>
      </div>
      <div>
        <div class="flex justify-center mt-2">
            <img src="../../assets/img/logo.svg" alt="PAF" class="w-32">
          </div>
          <div class="flex justify-center mb-2">
            <p class="text-gray-300 text-center text-sm/6">
              Tu fuente confiable para revistas y <br/> suscripciones en temas fiscales y de derecho.
            </p>
          </div>
      </div>
      <div class="flex justify-center mt-4">
        <a href="https://ianisoft.com" target="_blank" >
          <img src="../../assets/img/logo_iani.png" alt="IANISoft" class="w-16">
        </a>
      </div>
    </div>

    <!-- línea -->
    <hr class="h-px bg-gray-500 border-0 dark:bg-gray-700">

    <!-- Derechos Reservados -->
    <div class="flex justify-center text-sm/6 mt-2">
      &copy; 2025 PAF. Todos los Derechos Reservados.
    </div>

    <Chatbot />

  </footer>

</template>

