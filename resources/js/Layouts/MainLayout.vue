<script setup>
import { Link, usePage } from '@inertiajs/vue3'
import { ref, onMounted, onBeforeUnmount } from 'vue'
import Footer from '@/Components/Footer.vue'; 

const { publications, baseUrl } = usePage().props

const desktopDropdownOpen = ref(false)
const mobileMenuOpen = ref(false)
const mobileDropdownOpen = ref(false) // Estado independiente para dropdown móvil
const dropdownRef = ref(null)

function toggleDesktopDropdown() {
  desktopDropdownOpen.value = !desktopDropdownOpen.value
}

function toggleMobileDropdown() {
  mobileDropdownOpen.value = !mobileDropdownOpen.value
}

function toggleMobileMenu() {
  mobileMenuOpen.value = !mobileMenuOpen.value
}

// Cerrar dropdown de escritorio si clicas fuera
function handleClickOutside(e) {
  if (dropdownRef.value && !dropdownRef.value.contains(e.target)) {
    desktopDropdownOpen.value = false
  }
}

onMounted(() => {
  document.addEventListener('click', handleClickOutside)
})
onBeforeUnmount(() => {
  document.removeEventListener('click', handleClickOutside)
})

function buildPublicationUrl(pub) {
  if (pub.subdomain) {
    // Construye la URL reemplazando subdominio en baseUrl
    const url = new URL(baseUrl)
    const domainParts = url.hostname.split('.')
    if (domainParts.length > 2) {
      domainParts[0] = pub.subdomain
    } else {
      domainParts.unshift(pub.subdomain)
    }
    url.hostname = domainParts.join('.')
    return url.toString()
  } else {
    // Solo dominio base sin subdominio
    const url = new URL(baseUrl)
    const domainParts = url.hostname.split('.')
    if (domainParts.length > 2) {
      domainParts.shift()
    }
    url.hostname = domainParts.join('.')
    return url.toString()
  }
}
</script>

<template>
  <div class="min-h-screen flex flex-col">
    <!-- Header -->
    <header class="bg-gray-800 shadow">
      <div
        class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex items-center justify-between h-16"
      >
        <!-- Logo -->
        <div class="flex-shrink-0">
          <Link href="/">
            <img src="../../assets/img/logo.svg" alt="Revistas" class="w-32" />
          </Link>
        </div>

        <!-- Desktop Menu -->
        <nav class="hidden md:flex md:items-center md:space-x-6">

          <!-- Dropdown Publicaciones -->
          <div ref="dropdownRef" class="relative">
            <button
              @click="toggleDesktopDropdown"
              class="flex flex-col items-center justify-center px-3 py-1 rounded hover:bg-gray-700 transition text-white"
              aria-haspopup="true"
              :aria-expanded="desktopDropdownOpen"
              title="Publicaciones"
            >
              <!-- Ícono -->
              <svg
                xmlns="http://www.w3.org/2000/svg"
                class="w-11 h-11 mb-1"
                fill="none"
                viewBox="0 0 24 24"
                stroke="currentColor"
                stroke-width="2"
                stroke-linecap="round"
                stroke-linejoin="round"
                aria-hidden="true"
              >
                <path d="M4 19.5A2.5 2.5 0 016.5 17H20" />
                <path d="M6.5 2H20v19H6.5A2.5 2.5 0 014 19.5v-15A2.5 2.5 0 016.5 2z" />
              </svg>
              <span class="text-xs select-none">Publicaciones</span>
            </button>

  <ul
    v-if="desktopDropdownOpen"
    class="absolute right-0 mt-2 w-48 bg-white text-gray-800 rounded shadow-lg z-50"
  >
    <li v-for="pub in publications" :key="pub.id">
      <a
        :href="buildPublicationUrl(pub)"
        class="block px-4 py-2 hover:bg-gray-100"
      >
        {{ pub.name }}
      </a>
    </li>
  </ul>


            
          </div>



          <!-- Iconos -->
          <Link
            href="/login"
            class="hover:opacity-80 transition-opacity duration-300"
            title="Mi cuenta"
          >
            <img
              src="../../assets/img/avatar_w.png"
              alt="Mi cuenta"
              class="w-11 h-12"
              loading="lazy"
            />
          </Link>
          <Link
            href="/register"
            class="hover:opacity-80 transition-opacity duration-300"
            title="Registrarse"
          >
            <img
              src="../../assets/img/nueva_cuenta_w.png"
              alt="Registrarse"
              class="w-11 h-12"
              loading="lazy"
            />
          </Link>
          <Link
            href="/tiendahome"
            class="hover:opacity-80 transition-opacity duration-300"
            title="Tienda"
          >
            <img
              src="../../assets/img/tienda_w.png"
              alt="Tienda"
              class="w-11 h-12"
              loading="lazy"
            />
          </Link>
          <Link
            href="/consultas"
            class="hover:opacity-80 transition-opacity duration-300"
            title="Consultor"
          >
            <img
              src="../../assets/img/consultor_w.png"
              alt="Consultor"
              class="w-11 h-12"
              loading="lazy"
            />
          </Link>
          <Link
            href="/flipbooks-demo"
            class="hover:opacity-80 transition-opacity duration-300"
            title="Revista"
          >
            <img
              src="../../assets/img/revista_w.png"
              alt="Revista"
              class="w-11 h-12"
              loading="lazy"
            />
          </Link>
        </nav>

        <!-- Mobile Hamburger -->
        <button
          @click="toggleMobileMenu"

          class="md:hidden inline-flex items-center justify-center p-2 rounded-md text-white hover:text-gray-300 hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-white"
          aria-label="Menú"
          :aria-expanded="mobileMenuOpen"
        >
          <svg
            v-if="!mobileMenuOpen"
            class="block h-6 w-6"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
            viewBox="0 0 24 24"
          >
            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
          </svg>
          <svg
            v-else
            class="block h-6 w-6"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
            viewBox="0 0 24 24"
          >
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
          </svg>
        </button>
      </div>

      <!-- Mobile Menu -->
      <nav
        v-show="mobileMenuOpen"
        class="md:hidden bg-gray-800 text-white"
        @click.self="mobileMenuOpen = false"
      >
        <ul class="space-y-1 px-4 pt-2 pb-4">
          <!-- Publicaciones dropdown para mobile -->
          <li>
            <button
              @click="toggleMobileDropdown"
              class="w-full text-left px-3 py-2 rounded hover:bg-gray-700 flex items-center justify-between"
            >
              Publicaciones
              <svg
                class="w-4 h-4"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                viewBox="0 0 24 24"
              >
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
              </svg>
            </button>
            <ul
              v-if="mobileDropdownOpen"
              class="pl-4 mt-1 space-y-1 border-l border-gray-600"
            >
              <li v-for="pub in publications" :key="pub.id">
                <a
                  :href="pub.subdomain ? `https://${pub.subdomain}.revistapaf.com` : `https://revistapaf.com`"
                  class="block px-3 py-1 hover:bg-gray-700 rounded"
                >
                  {{ pub.name }}
                </a>
              </li>
            </ul>
          </li>

          <!-- Menú iconos como enlaces de texto -->
          <li>
            <Link
              href="/login"
              class="block px-3 py-2 rounded hover:bg-gray-700"
              @click="mobileMenuOpen = false"
            >
              Mi Cuenta
            </Link>
          </li>
          <li>
            <Link
              href="/register"
              class="block px-3 py-2 rounded hover:bg-gray-700"
              @click="mobileMenuOpen = false"
            >
              Registrarse
            </Link>
          </li>
          <li>
            <Link
              href="/tiendahome"
              class="block px-3 py-2 rounded hover:bg-gray-700"
              @click="mobileMenuOpen = false"
            >
              Tienda
            </Link>
          </li>
          <li>
            <Link
              href="/consultas"
              class="block px-3 py-2 rounded hover:bg-gray-700"
              @click="mobileMenuOpen = false"
            >
              Consultor
            </Link>
          </li>
          <li>
            <Link
              href="/flipbooks-demo"
              class="block px-3 py-2 rounded hover:bg-gray-700"
              @click="mobileMenuOpen = false"
            >
              Revista Demo
            </Link>
          </li>
        </ul>
      </nav>
    </header>

    <!-- Main content -->
    <main class="flex-grow">
      <slot />
    </main>

    <Footer />
  </div>
</template>
