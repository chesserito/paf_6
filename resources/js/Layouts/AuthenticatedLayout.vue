<script setup>
import { ref, computed } from 'vue'
import ApplicationLogo from '@/Components/ApplicationLogo.vue'
import Dropdown from '@/Components/Dropdown.vue'
import DropdownLink from '@/Components/DropdownLink.vue'
import NavLink from '@/Components/NavLink.vue'
import ResponsiveNavLink from '@/Components/ResponsiveNavLink.vue'
import ChatBot from '@/Components/ChatBot.vue'
import { usePage } from '@inertiajs/vue3'

const showingNavigationDropdown = ref(false)

// Obtenemos isSubscribed desde props globales Inertia
const { props } = usePage()
const isSubscribed = computed(() => props.isSubscribed === true)
</script>

<template>
  <div>
    <div class="min-h-screen bg-gray-100">
      <nav class="border-b border-gray-100 bg-gray-800">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
          <div class="flex h-16 justify-between">
            <div class="flex items-center">
              <!-- Logo -->
              <div class="flex shrink-0 items-center">
                <ApplicationLogo class="block h-9 w-auto fill-current text-gray-800" />
              </div>

              <!-- Desktop Navigation Links -->
              <div class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex">
                <NavLink href="/dashboard" :active="$page.url.startsWith('/dashboard')">Inicio</NavLink>
                <NavLink href="/pedidos" :active="$page.url.startsWith('/pedidos')">Mis Pedidos</NavLink>
                <NavLink href="/flipbooks" :active="$page.url.startsWith('/flipbooks')">Revistas Compradas</NavLink>
                <NavLink href="/claves" :active="$page.url.startsWith('/claves')">Claves</NavLink>
                <NavLink href="/tienda" :active="$page.url.startsWith('/tienda')">Tienda</NavLink>
                <NavLink href="/suscripciones" :active="$page.url.startsWith('/suscripciones')">Suscríbase</NavLink>
                <NavLink href="/consultor" :active="$page.url.startsWith('/consultor')">Consultor Casia</NavLink>
                <NavLink href="/user/facturacion" :active="$page.url.startsWith('/facturacion')">Facturación</NavLink>

                <NavLink v-if="isSubscribed" href="/subscription-flipbooks" :active="$page.url.startsWith('/subscription-flipbooks')">Ver Suscripción</NavLink>
                <NavLink v-if="isSubscribed" href="/hemeroteca" :active="$page.url.startsWith('/hemeroteca')">Hemeroteca</NavLink>
              </div>
            </div>

            <!-- Settings Dropdown -->
            <div class="hidden sm:ms-6 sm:flex sm:items-center">
              <Dropdown align="right" width="48">
                <template #trigger>
                  <button type="button" class="inline-flex items-center rounded-md border border-transparent bg-white px-3 py-2 text-sm font-medium text-gray-500 hover:text-gray-700 focus:outline-none">
                    {{ $page.props.auth.user.name }}
                    <svg class="ml-2 h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 20 20" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" />
                    </svg>
                  </button>
                </template>

                <template #content>
                  <DropdownLink href="/profile">Mi Cuenta</DropdownLink>
                  <DropdownLink href="/logout" method="post" as="button">Cerrar Sesión</DropdownLink>
                </template>
              </Dropdown>
            </div>

            <!-- Hamburger Menu -->
            <div class="-me-2 flex items-center sm:hidden">
              <button @click="showingNavigationDropdown = !showingNavigationDropdown"
                class="inline-flex items-center justify-center rounded-md p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-500 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-blue-500">
                <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                  <path v-if="!showingNavigationDropdown" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                  <path v-else stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
              </button>
            </div>
          </div>
        </div>


        <!-- Responsive Navigation Menu -->
        <div v-show="showingNavigationDropdown" class="sm:hidden bg-gray-800"> <!-- agrega fondo oscuro aquí -->
          <div class="space-y-1 pb-3 pt-2">
            <ResponsiveNavLink href="/dashboard" :active="$page.url.startsWith('/dashboard')" class="text-white">
              Inicio
            </ResponsiveNavLink>
            <ResponsiveNavLink href="/pedidos" :active="$page.url.startsWith('/pedidos')" class="text-white">
              Mis Pedidos
            </ResponsiveNavLink>
            <ResponsiveNavLink href="/flipbooks" :active="$page.url.startsWith('/flipbooks')" class="text-white">
              Revistas Compradas
            </ResponsiveNavLink>
            <ResponsiveNavLink href="/claves" :active="$page.url.startsWith('/claves')" class="text-white">
              Claves
            </ResponsiveNavLink>
            <ResponsiveNavLink href="/tienda" :active="$page.url.startsWith('/tienda')" class="text-white">
              Tienda
            </ResponsiveNavLink>
            <ResponsiveNavLink href="/suscripciones" :active="$page.url.startsWith('/suscripciones')" class="text-white">
              Suscríbase
            </ResponsiveNavLink>
            <ResponsiveNavLink href="/consultor" :active="$page.url.startsWith('/consultor')" class="text-white">
              Consultor Casia
            </ResponsiveNavLink>
            <ResponsiveNavLink href="/user/facturacion" :active="$page.url.startsWith('/facturacion')" class="text-white">
              Facturación
            </ResponsiveNavLink>

            <ResponsiveNavLink v-if="isSubscribed" href="/subscription-flipbooks" :active="$page.url.startsWith('/subscription-flipbooks')" class="text-white">
              Ver Suscripción
            </ResponsiveNavLink>
            <ResponsiveNavLink v-if="isSubscribed" href="/hemeroteca" :active="$page.url.startsWith('/hemeroteca')" class="text-white">
              Hemeroteca
            </ResponsiveNavLink>
          </div>

          <div class="border-t border-gray-700 pb-1 pt-4 px-4 text-white">
            <div class="text-base font-medium">{{ $page.props.auth.user.name }}</div>
            <div class="text-sm font-medium">{{ $page.props.auth.user.email }}</div>

            <div class="mt-3 space-y-1">
              <ResponsiveNavLink href="/profile" class="text-white">Perfil</ResponsiveNavLink>
              <ResponsiveNavLink href="/logout" method="post" as="button" class="text-white">Cerrar Sesión</ResponsiveNavLink>
            </div>
          </div>
        </div>

      </nav>

      <!-- Page Content -->
      <main>
        <slot />
      </main>

      <ChatBot />
    </div>
  </div>
</template>
