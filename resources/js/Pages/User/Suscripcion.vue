<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { Head, Link, usePage } from '@inertiajs/vue3'
import { ref, watch } from 'vue'
import { Inertia } from '@inertiajs/inertia'

const { subscriptions, selectedId, subscription, subscriptionFlipbooks } = usePage().props

const selectedSubscriptionId = ref(selectedId || null)
const flipbooks = ref([])

// Actualiza flipbooks cuando cambian los datos
watch(
  () => subscriptionFlipbooks,
  (newVal) => {
    flipbooks.value = newVal.data.map(flip => ({
      ...flip,
      showKey: false,
      showDownload: false,
    }))
  },
  { immediate: true, deep: true }
)

// Nueva función para cargar suscripción con botón
function loadSubscription() {
  if (!selectedSubscriptionId.value) return
  Inertia.get('/suscripciones/seleccionar', { subscription_id: selectedSubscriptionId.value }, {
    preserveState: false,
    preserveScroll: true,
  })
}
</script>

<template>
  <Head :title="subscription.subscription_plan.name ?? 'Suscripción'" />

  <AuthenticatedLayout>
    <template #header>
      <h2 class="text-xl font-semibold">
        Revistas de {{ subscription.subscription_plan.name }}
      </h2>
    </template>

    <div class="py-5 max-w-7xl mx-auto">
      <div v-if="subscriptions.length > 1" class="mb-6 bg-white p-4 rounded shadow max-w-md">
        <label class="block mb-2 text-gray-700 font-semibold">Elige tu suscripción:</label>
        <select
          v-model="selectedSubscriptionId"
          class="w-full border rounded px-3 py-2 mb-3"
        >
          <option disabled value="">-- Selecciona una suscripción --</option>
          <option v-for="sub in subscriptions" :key="sub.id" :value="sub.id">
            {{ sub.name }} – {{ sub.publication }} (hasta {{ sub.end_date }})
          </option>
        </select>
        <button
          @click="loadSubscription"
          class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-500"
          :disabled="!selectedSubscriptionId"
        >
          Cargar suscripción
        </button>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div v-for="flip in flipbooks" :key="flip.id" class="bg-white p-4 rounded shadow hover:shadow-lg transition">
          <img :src="`/storage/${flip.cover_image}`" class="w-full rounded mb-4" />
          <h3 class="font-bold">{{ flip.title }}</h3>
          <p class="text-sm mb-4">{{ flip.description }}</p>
          <Link :href="`/user-flipbooks/viewer/${flip.id}`" class="block text-center bg-blue-600 text-white py-2 rounded">
            Visualizar
          </Link>

          <div v-if="flip.has_activation_key" class="mt-2 space-y-2">
            <div class="relative">
              <button
                class="w-full bg-gray-700 text-white py-1 rounded hover:bg-gray-800"
                @click="flip.showDownload = !flip.showDownload"
              >
                Descargar ▼
              </button>
              <div v-if="flip.showDownload" class="absolute bg-white border mt-1 rounded shadow z-10">
                <a
                  v-if="flip.exe_pc_url"
                  :href="flip.exe_pc_url"
                  class="block px-4 py-2 hover:bg-gray-100"
                  target="_blank"
                >PC</a>
                <a
                  v-if="flip.exe_usb_url"
                  :href="flip.exe_usb_url"
                  class="block px-4 py-2 hover:bg-gray-100"
                  target="_blank"
                >USB</a>
              </div>
            </div>

            <button
              class="w-full bg-green-600 text-white py-1 rounded hover:bg-green-700"
              @click="flip.showKey = !flip.showKey"
            >
              Clave de activación
            </button>
            <p v-if="flip.showKey" class="text-sm text-gray-800 break-words mt-1">{{ flip.activation_key }}</p>
          </div>
        </div>
      </div>

      <div v-if="subscriptionFlipbooks.last_page > 1" class="mt-8 flex justify-center">
        <nav class="inline-flex shadow-sm rounded-md" aria-label="Pagination">
          <Link
            v-if="subscriptionFlipbooks.current_page > 1"
            :href="`/suscripciones/seleccionar?subscription_id=${selectedSubscriptionId}&page=${subscriptionFlipbooks.current_page - 1}`"
            class="px-4 py-2 border border-gray-300 text-sm font-medium rounded-l-md text-gray-700 bg-white hover:bg-gray-100"
          >
            ← Anterior
          </Link>
          <span
            class="px-4 py-2 border-t border-b border-gray-300 text-sm font-bold text-blue-700 bg-blue-50"
          >
            Página {{ subscriptionFlipbooks.current_page }} de {{ subscriptionFlipbooks.last_page }}
          </span>
          <Link
            v-if="subscriptionFlipbooks.current_page < subscriptionFlipbooks.last_page"
            :href="`/suscripciones/seleccionar?subscription_id=${selectedSubscriptionId}&page=${subscriptionFlipbooks.current_page + 1}`"
            class="px-4 py-2 border border-gray-300 text-sm font-medium rounded-r-md text-gray-700 bg-white hover:bg-gray-100"
          >
            Siguiente →
          </Link>
        </nav>
      </div>
    </div>
  </AuthenticatedLayout>
</template>
