<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3'
import { ref, onMounted, onBeforeUnmount, computed } from 'vue'
import GuestLayout from '@/Layouts/GuestLayout.vue'
import Checkbox from '@/Components/Checkbox.vue'
import InputError from '@/Components/InputError.vue'
import InputLabel from '@/Components/InputLabel.vue'
import PrimaryButton from '@/Components/PrimaryButton.vue'
import TextInput from '@/Components/TextInput.vue'

const props = defineProps({
  canResetPassword: Boolean,
  status: String,
  canRegister: Boolean,
})

const form = useForm({
  email: '',
  password: '',
  remember: false,
})

const showPassword = ref(false)
const canonicalUrl = ref('')

onMounted(() => {
  canonicalUrl.value = `${window.location.protocol}//${window.location.host}/login`

  // Inyectar JSON-LD en <head> sin usar <script> en el template (evita warning de Vite)
  const id = 'ldjson-login'
  const prev = document.getElementById(id)
  if (prev) prev.remove()
  const s = document.createElement('script')
  s.type = 'application/ld+json'
  s.id = id
  s.text = JSON.stringify(jsonLd.value)
  document.head.appendChild(s)
})

onBeforeUnmount(() => {
  const s = document.getElementById('ldjson-login')
  if (s) s.remove()
})

const togglePasswordVisibility = () => {
  showPassword.value = !showPassword.value
}

// 🎯 SEO estructurado (JSON-LD generado e inyectado en <head>)
const jsonLd = computed(() => ({
  "@context": "https://schema.org",
  "@type": "WebPage",
  "name": "Login Revista PAF",
  "url": canonicalUrl.value,
  "description": "Página de inicio de sesión para acceder a contenido exclusivo de Revista PAF.",
  "publisher": {
    "@type": "Organization",
    "name": "CASIA CREACIONES, S.A. DE C.V.",
    "logo": {
      "@type": "ImageObject",
      "url": "https://revistapaf.com/logo-og.png"
    }
  }
}))

const submit = () => {
  form.post('/login', {
    onFinish: () => form.reset('password'),
  })
}
</script>

<template>
  <GuestLayout>
    <!-- SEO -->
    <Head
      title="Iniciar sesión | Revista PAF"
      :meta="[
        { name: 'description', content: 'Accede a tu cuenta de Revista PAF para consultar tus suscripciones, flipbooks y beneficios como suscriptor.' },
        { name: 'robots', content: 'index, follow' },
        { property: 'og:type', content: 'website' },
        { property: 'og:title', content: 'Iniciar sesión | Revista PAF' },
        { property: 'og:description', content: 'Ingresa a tu cuenta de Revista PAF para acceder a contenido exclusivo y herramientas fiscales digitales.' },
        { property: 'og:url', content: canonicalUrl },
        { property: 'og:image', content: 'https://revistapaf.com/assets/img/og-default.jpg' },
        { name: 'twitter:card', content: 'summary_large_image' },
        { name: 'twitter:title', content: 'Iniciar sesión | Revista PAF' },
        { name: 'twitter:description', content: 'Accede a tu cuenta para consultar flipbooks y herramientas fiscales.' },
        { name: 'twitter:image', content: 'https://revistapaf.com/assets/img/og-default.jpg' }
      ]"
    />

    <!-- Estado -->
    <div v-if="props.status" class="mb-4 text-sm font-medium text-green-600">
      {{ props.status }}
    </div>

    <!-- ===== Google Sign-In ===== -->
    <div class="space-y-2">
      <a
        href="/auth/google/redirect"
        class="w-full inline-flex items-center justify-center gap-3 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 shadow-sm transition hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
        aria-label="Iniciar sesión con Google"
      >
        <!-- Ícono Google -->
        <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 24 24">
          <path fill="#EA4335" d="M12 10.2v3.9h5.5c-.2 1.3-1.7 3.8-5.5 3.8-3.3 0-6-2.7-6-6s2.7-6 6-6c1.9 0 3.2.8 4 1.5l2.7-2.6C16.8 3.1 14.6 2 12 2 6.9 2 2.8 6.1 2.8 11.2S6.9 20.4 12 20.4c6.9 0 9.2-4.8 9.2-7.4 0-.5 0-.9-.1-1.2H12z"/>
          <path fill="#34A853" d="M3.7 7.3l3.2 2.4C7.5 8 9.6 6.2 12 6.2c1.9 0 3.2.8 4 1.5l2.7-2.6C16.8 3.1 14.6 2 12 2 8.3 2 5.1 4.1 3.7 7.3z" opacity=".9"/>
          <path fill="#FBBC05" d="M12 20.4c3.8 0 6.9-2.5 7.5-5.9H12v-3.9h9.1c.1.3.1.7.1 1.2 0 2.6-2.3 7.4-9.2 7.4-3.5 0-6.5-2-7.8-4.9l3.2-2.5c.8 2 2.7 3.6 4.7 3.6z" opacity=".9"/>
          <path fill="#4285F4" d="M4.2 15.5C5.5 18.4 8.5 20.4 12 20.4c6.9 0 9.2-4.8 9.2-7.4 0-.5 0-.9-.1-1.2H12" opacity=".9"/>
        </svg>
        <span>Iniciar sesión con Google</span>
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

    <!-- ===== Formulario de inicio de sesión ===== -->
    <form @submit.prevent="submit">
      <div>
        <InputLabel for="email" value="Correo Electrónico" />
        <TextInput
          id="email"
          type="email"
          class="mt-1 block w-full"
          v-model="form.email"
          required
          autofocus
          autocomplete="username"
        />
        <InputError class="mt-2" :message="form.errors.email" />
      </div>

      <div class="mt-4">
        <InputLabel for="password" value="Contraseña" />
        <div class="relative">
          <TextInput
            id="password"
            :type="showPassword ? 'text' : 'password'"
            class="mt-1 block w-full pr-16"
            v-model="form.password"
            required
            autocomplete="current-password"
          />
          <button
            type="button"
            @click="togglePasswordVisibility"
            class="absolute inset-y-0 right-0 flex items-center pr-3 text-sm text-gray-500 hover:text-gray-700 focus:outline-none"
          >
            {{ showPassword ? 'Ocultar' : 'Mostrar' }}
          </button>
        </div>
        <InputError class="mt-2" :message="form.errors.password" />
      </div>

      <div class="mt-4 block">
        <label class="flex items-center">
          <Checkbox name="remember" v-model:checked="form.remember" />
          <span class="ms-2 text-sm text-gray-600">Recordarme</span>
        </label>
      </div>

      <div class="mt-4">
        <PrimaryButton
          type="submit"
          class="w-full justify-center"
          :class="{ 'opacity-25': form.processing }"
          :disabled="form.processing"
        >
          Iniciar Sesión
        </PrimaryButton>
      </div>

      <div class="mt-4 flex items-center justify-center">
        <Link
          v-if="props.canResetPassword"
          href="/forgot-password"
          class="text-sm text-gray-600 underline hover:text-gray-900"
        >
          ¿Olvidaste tu contraseña?
        </Link>
      </div>

      <div class="mt-4 flex items-center justify-center">
        <Link
          href="/register"
          class="text-sm text-gray-600 underline hover:text-gray-900"
        >
          ¿No te has registrado?
        </Link>
      </div>
    </form>
  </GuestLayout>
</template>
