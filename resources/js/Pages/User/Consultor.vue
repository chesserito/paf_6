<script setup>
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
  auth: Object,
});

const isAuthenticated = props.auth?.user !== null;

const form = useForm({
  name: props.auth?.user?.name || '',
  phone: props.auth?.user?.phone || '',
  email: props.auth?.user?.email || '',
  subject: '',
  message: '',
  recaptcha_token: '',
});

const isSubmitting = ref(false);
const successMessage = ref(null);
const errorMessage = ref(null);

const submitForm = async () => {
  isSubmitting.value = true;
  successMessage.value = null;
  errorMessage.value = null;

  try {
    if (!isAuthenticated) {
      form.recaptcha_token = await grecaptcha.execute('tu_clave_publica_recaptcha', { action: 'submit' });
    }

    form.post('/consultas/enviar', {
      onSuccess: () => {
        successMessage.value = 'Su consulta ha sido enviada con éxito.';
        form.reset('subject', 'message');
      },
      onError: () => {
        errorMessage.value = 'Hubo un error al enviar el formulario. Inténtelo de nuevo.';
      },
      onFinish: () => {
        isSubmitting.value = false;
      },
    });
  } catch (error) {
    errorMessage.value = 'Error al validar reCAPTCHA.';
    isSubmitting.value = false;
  }
};
</script>

<template>
  <Head title="Consultor Fiscal" />

  <AuthenticatedLayout>
    <template #header>
      <h2 class="text-xl font-semibold text-gray-800">Consultor Fiscal</h2>
    </template>

    <div class="py-6">
      <div class="max-w-3xl mx-auto bg-white p-6 rounded shadow">

        <p class="text-gray-600 mb-4 text-sm">
          Su respuesta le será enviada por correo electrónico.
          <Link href="/terminos" class="text-blue-500 hover:underline">Ver términos de servicio</Link>.
        </p>

        <div v-if="successMessage" class="bg-green-100 text-green-700 p-3 rounded mb-4">{{ successMessage }}</div>
        <div v-if="errorMessage" class="bg-red-100 text-red-700 p-3 rounded mb-4">{{ errorMessage }}</div>

        <form @submit.prevent="submitForm">
          <div v-if="!isAuthenticated">
            <label class="block text-gray-700 mb-1">Nombre *</label>
            <input v-model="form.name" required class="w-full mb-4 p-2 border rounded" />

            <label class="block text-gray-700 mb-1">Teléfono *</label>
            <input v-model="form.phone" required class="w-full mb-4 p-2 border rounded" />

            <label class="block text-gray-700 mb-1">Email *</label>
            <input v-model="form.email" type="email" required class="w-full mb-4 p-2 border rounded" />
          </div>

          <label class="block text-gray-700 mb-1">Tema *</label>
          <input v-model="form.subject" required class="w-full mb-4 p-2 border rounded" />

          <label class="block text-gray-700 mb-1">Pregunta *</label>
          <textarea v-model="form.message" required class="w-full mb-4 p-2 border rounded" rows="4"></textarea>

          <button type="submit" :disabled="isSubmitting" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-500">
            {{ isSubmitting ? "Enviando..." : "Enviar consulta" }}
          </button>
        </form>
      </div>

      <!-- Nuevo div informativo -->
      <div class="max-w-3xl mx-auto mt-6 bg-yellow-50 border-l-4 border-yellow-400 p-4 rounded shadow text-sm text-gray-800">
        ¿Desea una <strong>respuesta inmediata</strong> del asistente virtual?  
        <a href="https://casiacreaciones.com.mx" target="_blank" class="text-blue-600 font-semibold underline hover:text-blue-800">
          Ingrese a casiacreaciones.com.mx
        </a> y utilice el Consultor Casia.
      </div>
    </div>
  </AuthenticatedLayout>
</template>
