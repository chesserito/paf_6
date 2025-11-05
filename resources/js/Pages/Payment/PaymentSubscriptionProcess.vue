<template>
  <div class="flex items-center justify-center min-h-screen bg-gray-100">
    <div class="text-center">
      <h1 class="text-2xl font-bold">Procesando tu suscripción...</h1>
      <p class="text-gray-600">Por favor, espera mientras te redirigimos a PayPal para completar el pago.</p>
    </div>
  </div>
</template>

<script>
import { Inertia } from '@inertiajs/inertia';

export default {
  props: {
    planId: {
      type: Number,
      required: true,
    }
  },
  created() {
    this.processPayment();
  },
  methods: {
    async processPayment() {
      try {
        // Redirigir a la API para iniciar el proceso de pago
        const response = await Inertia.post('/process-subscription-payment', {
          plan_id: this.planId
        });
        // Si la API responde con la URL de PayPal, redirige al usuario
        if (response.props.paypal_url) {
          window.location.href = response.props.paypal_url;
        }
      } catch (error) {
        console.error('Error al iniciar el proceso de pago:', error);
        Inertia.visit('/suscripciones', { preserveState: true });
      }
    }
  }
}
</script>

<style scoped>
/* Estilos específicos para el procesamiento de pago */
</style>
