<template>
    <div class="error-page">
      <h1>Error</h1>
      <p>{{ message }}</p>
  
      <!-- Mostrar detalles adicionales del error si están disponibles -->
      <div v-if="error" class="error-details">
        <h2>Detalles del error:</h2>
        <p>{{ error }}</p>
  
        <!-- Mostrar el rastreo de la pila si está disponible -->
        <h3>Rastreo de la pila:</h3>
        <pre>{{ trace }}</pre>
      </div>
    </div>
  </template>
  
  <script setup>
  const props = defineProps(['message', 'error', 'trace']);
  </script>
  
  <style scoped>
  .error-page {
    text-align: center;
    padding: 20px;
  }
  
  .error-details {
    margin-top: 20px;
    text-align: left;
  }
  
  pre {
    background-color: #f5f5f5;
    padding: 10px;
    border-radius: 5px;
    overflow-x: auto;
    white-space: pre-wrap;
    word-wrap: break-word;
  }
  </style>
  