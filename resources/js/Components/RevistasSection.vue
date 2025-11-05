<template>
    <section id="revistas-demo" class="revistas">
      <div class="container">
        <div class="row">
          <div class="col-12 text-center">
            <h2>Revistas demo</h2>
            <p>Visualice un ejemplo de la Editorial de su preferencia</p>
            <br>
          </div>
  
          <div v-for="flipbook in latestDemoFlipbooks" :key="flipbook.id" class="col-md-4">
            <div class="card shadow-sm">
              <div class="card-header">
                <h1>{{ flipbook.editorial_name }}</h1>
              </div>
              <a :href="`/publicFlipbooks/view/${flipbook.id}`">
                <img :src="`/${flipbook.cover_image}`" class="card-img-top" :alt="flipbook.title">
              </a>
            </div>
          </div>
  
        </div>
      </div>
    </section>
  </template>
  
  <script>
  export default {
    name: 'RevistasSection',
    props: {
      latestDemoFlipbooks: {
        type: Array,
        required: true
      }
    }
  };
  </script>
  
  <style scoped>
  /* Estilos específicos para la sección de revistas */
  </style>
  