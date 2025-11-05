<template>
  <div>
    <div v-if="loading">Cargando visor PDF...</div>
    <div v-else-if="pdfViewerUrl">
      <!-- El visor de PDF se carga directamente desde la URL que proviene del backend -->
      <iframe :src="pdfViewerUrl" width="100%" height="1800px" style="border: none;"></iframe>
    </div>
    <div v-else>
      <p>No se pudo cargar el flipbook.</p>
      <p v-if="errorMessage" class="text-red-500">{{ errorMessage }}</p>
    </div>
  </div>
</template>

<script>
export default {
  props: {
    title: String,
    description: String,
    pdfViewerUrl: String, // Recibe la URL del visor PDF directamente desde el backend
  },
  data() {
    return {
      loading: true,
    };
  },
  mounted() {
    // Dejar de cargar una vez que la vista está montada
    this.loading = false;
  }
};
</script>
