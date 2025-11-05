<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import Modal from '@/Components/Modal.vue'; // tu componente de modal
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

defineProps({
  mustVerifyEmail: Boolean,
  status: String,
});

// Datos del usuario (props.auth.user viene por Inertia)
const user = usePage().props.auth.user;

// Estado del formulario
const form = useForm({
  name: user.name,
  email: user.email,
});

// Guardamos el email original para detectar cambios
const originalEmail = user.email;

// Estado para controlar el modal
const showEmailChangeModal = ref(false);

// Función que se llama al hacer submit
const submitForm = () => {
  // 1. Si el email cambió respecto al original, mostrar el modal
  if (form.email !== originalEmail) {
    showEmailChangeModal.value = true;
  } else {
    // 2. Si NO cambió, podemos hacer el PATCH directo
    form.patch('/profile');

  }
};

// Función que se llama si el usuario confirma cambiar el correo
const confirmEmailChange = () => {
  showEmailChangeModal.value = false;
  form.patch('/profile');
};

// Función para cancelar el cambio de correo
const cancelEmailChange = () => {
  // Puedes decidir revertir el email al original o simplemente cerrar el modal
  form.email = originalEmail;
  showEmailChangeModal.value = false;
};
</script>

<template>
  <section>
    <header>
      <h2 class="text-lg font-medium text-gray-900">
        Información de la cuenta.
      </h2>
      <p class="mt-1 text-sm text-gray-600">
        Actualice la información de su cuenta.
      </p>
    </header>

    <!-- Formulario -->
    <form @submit.prevent="submitForm" class="mt-6 space-y-6">
      <!-- Nombre -->
      <div>
        <InputLabel for="name" value="Nombre" />
        <TextInput
          id="name"
          type="text"
          class="mt-1 block w-full"
          v-model="form.name"
          required
          autofocus
          autocomplete="name"
        />
        <InputError class="mt-2" :message="form.errors.name" />
      </div>

      <!-- Email -->
      <div>
        <InputLabel for="email" value="*Email" />
        <TextInput
          id="email"
          type="email"
          class="mt-1 block w-full"
          v-model="form.email"
          required
          autocomplete="username"
        />
        <InputError class="mt-2" :message="form.errors.email" />

        <!-- Aviso con el asterisco -->
        <p class="text-sm text-red-600 mt-1">
          * Actualice este campo sólo si es indispensable.
        </p>
      </div>

      <!-- Verificar email (si aplica) -->
      <div v-if="mustVerifyEmail && user.email_verified_at === null">
        <p class="mt-2 text-sm text-gray-800">
          Su cuenta de correo electrónico no está verificada.
          <Link
            :href="route('verification.send')"
            method="post"
            as="button"
            class="rounded-md text-sm text-gray-600 underline hover:text-gray-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
          >
            Haga clic aquí para volver a enviar el correo de verificación.
          </Link>
        </p>

        <div
          v-show="status === 'verification-link-sent'"
          class="mt-2 text-sm font-medium text-green-600"
        >
          Se ha enviado un nuevo enlace de verificación a su correo.
        </div>
      </div>

      <!-- Botón Guardar -->
      <div class="flex items-center gap-4">
        <PrimaryButton :disabled="form.processing">Guardar</PrimaryButton>

        <!-- Mensaje de éxito -->
        <Transition
          enter-active-class="transition ease-in-out"
          enter-from-class="opacity-0"
          leave-active-class="transition ease-in-out"
          leave-to-class="opacity-0"
        >
          <p
            v-if="form.recentlySuccessful"
            class="text-sm text-gray-600"
          >
            Guardado.
          </p>
        </Transition>
      </div>
    </form>

    <!-- Modal de confirmación de cambio de email -->
    <Modal :show="showEmailChangeModal" @close="cancelEmailChange">
      <div class="p-6">
        <h2 class="text-lg font-medium text-gray-900">
          Cambiar correo electrónico
        </h2>
        <p class="mt-2 text-sm text-gray-600">
          Si cambias el correo electrónico verifica que sea el que quieres.
          ¿Deseas continuar?
        </p>

        <div class="mt-6 flex justify-end">
          <SecondaryButton @click="cancelEmailChange">
            No, cancelar
          </SecondaryButton>

          <PrimaryButton
            class="ms-3"
            :disabled="form.processing"
            @click="confirmEmailChange"
          >
            Sí, actualizar
          </PrimaryButton>
        </div>
      </div>
    </Modal>
  </section>
</template>
