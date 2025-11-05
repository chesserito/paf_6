<script setup>
import { ref } from 'vue';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import ResponsiveNavLink from '@/Components/ResponsiveNavLink.vue';
import { Link } from '@inertiajs/vue3';

const showingNavigationDropdown = ref(false);
</script>

<template>
  <div class="min-h-screen bg-gray-100">
    <nav class="border-b border-gray-100 bg-gray-800">
      <!-- Barra de Navegación -->
      <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex h-16 justify-between items-center">
          <div class="flex">
            <!-- Logo -->
            <Link href="/" class="flex items-center">
              <ApplicationLogo class="h-9 w-auto" />
            </Link>

            <!-- Navegación en Escritorio -->
            <div class="hidden lg:flex lg:space-x-6 ml-10">

              <!-- Publicaciones (nueva sección) -->
              <Dropdown>
                <template #trigger>
                  <button class="nav-button">Publicaciones</button>
                </template>
                <template #content>
                  <DropdownLink href="/admin/publications" :active="$page.url.startsWith('/admin/publications')">
                    Listar Publicaciones
                  </DropdownLink>
                  <DropdownLink href="/admin/publications/create" :active="$page.url === '/admin/publications/create'">
                    Nueva Publicación
                  </DropdownLink>
                </template>
              </Dropdown>

              <!-- Usuarios -->
              <Dropdown>
                <template #trigger>
                  <button class="nav-button">Usuarios</button>
                </template>
                <template #content>
                  <DropdownLink href="/admin/users" :active="$page.url.startsWith('/admin/users')">
                    Gestión de Usuarios
                  </DropdownLink>
                  <DropdownLink href="/admin/subscriptions" :active="$page.url.startsWith('/admin/subscriptions')">
                    Suscripciones
                  </DropdownLink>
                  <DropdownLink href="/admin/consultas" :active="$page.url.startsWith('/admin/consultas')">
                    Registro de Consultas
                  </DropdownLink>
                </template>
              </Dropdown>

              <!-- Contenido -->
              <Dropdown>
                <template #trigger>
                  <button class="nav-button">Contenido</button>
                </template>
                <template #content>
                  <DropdownLink href="/admin/categories" :active="$page.url.startsWith('/admin/categories')">
                    Categorías
                  </DropdownLink>
                  <DropdownLink href="/admin/flipbooks" :active="$page.url.startsWith('/admin/flipbooks')">
                    Flipbooks
                  </DropdownLink>
                  <DropdownLink href="/admin/manual-keys" :active="$page.url.startsWith('/admin/manual-keys')">
                    Crear Claves
                  </DropdownLink>
                  <DropdownLink href="/admin/mails" :active="$page.url.startsWith('/admin/mails')">
                    Correos Enviados
                  </DropdownLink>
                </template>
              </Dropdown>

              <!-- Ventas -->
              <Dropdown>
                <template #trigger>
                  <button class="nav-button">Ventas</button>
                </template>
                <template #content>
                  <DropdownLink href="/admin/sales" :active="$page.url.startsWith('/admin/sales')">
                    Ventas
                  </DropdownLink>
                  <DropdownLink href="/admin/coupons" :active="$page.url.startsWith('/admin/coupons')">
                    Cupones
                  </DropdownLink>
                </template>
              </Dropdown>

              <!-- Marketing -->
              <Dropdown>
                <template #trigger>
                  <button class="nav-button">Marketing</button>
                </template>
                <template #content>
                  <DropdownLink href="/admin/publicidad" :active="$page.url.startsWith('/admin/publicidad')">
                    Publicidad
                  </DropdownLink>
                </template>
              </Dropdown>

              <!-- Opción para ir al Frontend -->
              <Dropdown>
                <template #trigger>
                  <button class="nav-button">Más Opciones</button>
                </template>
                <template #content>
                  <DropdownLink href="/" :active="$page.url === '/'">
                    Ir al Frontend
                  </DropdownLink>
                </template>
              </Dropdown>
            </div>
          </div>

          <!-- Configuración de Usuario -->
          <div class="hidden lg:flex items-center">
            <Dropdown align="right" width="48">
              <template #trigger>
                <span class="inline-flex rounded-md">
                  <button type="button"
                    class="inline-flex items-center px-3 py-2 text-sm font-medium text-white hover:text-gray-300 focus:outline-none">
                    {{ $page.props.auth.user.name }}
                    <svg class="ml-2 h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"
                      fill="currentColor">
                      <path fill-rule="evenodd"
                        d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 011.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                        clip-rule="evenodd" />
                    </svg>
                  </button>
                </span>
              </template>
              <template #content>
                <DropdownLink href="/profile"> Mi Cuenta </DropdownLink>
                <DropdownLink href="/logout" method="post" as="button"> Cerrar Sesión </DropdownLink>
              </template>
            </Dropdown>
          </div>

          <!-- Botón de menú responsive -->
          <div class="-mr-2 flex items-center lg:hidden">
            <button @click="showingNavigationDropdown = !showingNavigationDropdown"
              class="inline-flex items-center justify-center p-2 text-white hover:text-gray-300 focus:outline-none">
              <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                <path :class="{ hidden: showingNavigationDropdown, 'inline-flex': !showingNavigationDropdown }"
                  stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                <path :class="{ hidden: !showingNavigationDropdown, 'inline-flex': showingNavigationDropdown }"
                  stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
              </svg>
            </button>
          </div>
        </div>
      </div>

      <!-- Menú Responsive -->
      <div :class="{ block: showingNavigationDropdown, hidden: !showingNavigationDropdown }"
        class="lg:hidden bg-gray-900 text-white">
        <div class="space-y-1 py-3">
          <ResponsiveNavLink href="/dashboard"> Dashboard </ResponsiveNavLink>
          <ResponsiveNavLink href="/tienda"> Tienda </ResponsiveNavLink>
          <ResponsiveNavLink href="/consultor"> Consultor </ResponsiveNavLink>
        </div>
        <!-- Agrega aquí enlaces rápidos si lo deseas -->
        <ResponsiveNavLink href="/admin/publications"> Publicaciones </ResponsiveNavLink>
      </div>
    </nav>

    <!-- Contenido de la Página -->
    <main>
      <slot />
    </main>
  </div>
</template>

<style scoped>
.nav-button {
  background: transparent;
  padding: 8px 12px;
  font-weight: 500;
  color: #fff;
  transition: color 0.3s;
}

.nav-button:hover {
  color: #d1d5db;
}
</style>
