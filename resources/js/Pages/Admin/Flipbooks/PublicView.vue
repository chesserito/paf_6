<template>
  <div>
    <div v-if="loading">Cargando visor PDF...</div>
    <div v-else>
      <iframe :src="pdfViewerUrl" width="100%" height="2000px" style="border: none;"></iframe>
    </div>
  </div>
</template>

<script>
export default {
  props: {
    title: String,
    description: String,
    pdfViewerUrl: String,
  },
  data() {
    return {
      loading: true,
    };
  },
  mounted() {
    this.loading = false;
  },
};
</script>
