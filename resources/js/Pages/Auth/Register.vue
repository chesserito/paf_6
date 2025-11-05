<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const form = useForm({
  name: '',
  email: '',
  phone: '',
  password: '',
  password_confirmation: '',
});

const submit = () => {
  form.post('/register', {
    onFinish: () => form.reset('password', 'password_confirmation'),
  });
};
</script>

<template>
  <GuestLayout>
    <Head title="Crear cuenta | Revista PAF" />

    <!-- ===== Registro con Google ===== -->
    <div class="space-y-2">
      <a
        href="/auth/google/redirect"
        class="w-full inline-flex items-center justify-center gap-3 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 shadow-sm transition hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
        aria-label="Registrarse con Google"
      >
        <!-- Ícono Google -->
        <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 24 24">
          <path fill="#EA4335" d="M12 10.2v3.9h5.5c-.2 1.3-1.7 3.8-5.5 3.8-3.3 0-6-2.7-6-6s2.7-6 6-6c1.9 0 3.2.8 4 1.5l2.7-2.6C16.8 3.1 14.6 2 12 2 6.9 2 2.8 6.1 2.8 11.2S6.9 20.4 12 20.4c6.9 0 9.2-4.8 9.2-7.4 0-.5 0-.9-.1-1.2H12z"/>
          <path fill="#34A853" d="M3.7 7.3l3.2 2.4C7.5 8 9.6 6.2 12 6.2c1.9 0 3.2.8 4 1.5l2.7-2.6C16.8 3.1 14.6 2 12 2 8.3 2 5.1 4.1 3.7 7.3z" opacity=".9"/>
          <path fill="#FBBC05" d="M12 20.4c3.8 0 6.9-2.5 7.5-5.9H12v-3.9h9.1c.1.3.1.7.1 1.2 0 2.6-2.3 7.4-9.2 7.4-3.5 0-6.5-2-7.8-4.9l3.2-2.5c.8 2 2.7 3.6 4.7 3.6z" opacity=".9"/>
          <path fill="#4285F4" d="M4.2 15.5C5.5 18.4 8.5 20.4 12 20.4c6.9 0 9.2-4.8 9.2-7.4 0-.5 0-.9-.1-1.2H12" opacity=".9"/>
        </svg>
        <span>Registrarse con Google</span>
      </a>
      <p class="text-center text-xs text-gray-500">
        Al continuar aceptas los Términos y el Aviso de Privacidad.
      </p>
    </div>

    <!-- Divisor -->
    <div class="relative my-6">
      <div class="absolute inset-0 flex items-center">
        <div class="w-full border-t border-gray-200"></div>
      </div>
      <div class="relative flex justify-center">
        <span class="bg-white px-2 text-xs text-gray-500">o con tu correo</span>
      </div>
    </div>

    <!-- ===== Registro con correo ===== -->
    <form @submit.prevent="submit">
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

      <div class="mt-4">
        <InputLabel for="email" value="Correo Electrónico" />
        <TextInput
          id="email"
          type="email"
          class="mt-1 block w-full"
          v-model="form.email"
          required
          autocomplete="username"
        />
        <InputError class="mt-2" :message="form.errors.email" />
      </div>

      <div class="mt-4">
        <InputLabel for="phone" value="Teléfono" />
        <TextInput
          id="phone"
          type="text"
          class="mt-1 block w-full"
          v-model="form.phone"
          required
        />
        <InputError class="mt-2" :message="form.errors.phone" />
      </div>

      <div class="mt-4">
        <InputLabel for="password" value="Contraseña" />
        <TextInput
          id="password"
          type="password"
          class="mt-1 block w-full"
          v-model="form.password"
          required
          autocomplete="new-password"
        />
        <InputError class="mt-2" :message="form.errors.password" />
      </div>

      <div class="mt-4">
        <InputLabel for="password_confirmation" value="Confirmar Contraseña" />
        <TextInput
          id="password_confirmation"
          type="password"
          class="mt-1 block w-full"
          v-model="form.password_confirmation"
          required
          autocomplete="new-password"
        />
        <InputError class="mt-2" :message="form.errors.password_confirmation" />
      </div>

      <div class="mt-4">
        <button
          type="submit"
          class="w-full bg-blue-500 text-white py-2 px-4 rounded-lg hover:bg-blue-600 disabled:opacity-25"
          :disabled="form.processing"
        >
          Registrarse
        </button>
      </div>

      <div class="mt-4 flex items-center justify-center">
        <Link
          href="/login"
          class="rounded-md text-sm text-gray-600 underline hover:text-gray-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
        >
          ¿Ya estás registrado?
        </Link>
      </div>
    </form>
  </GuestLayout>
</template>
