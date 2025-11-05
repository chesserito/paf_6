<template>
  <AdminLayout>
    <Head title="Cupones" />

    <div class="p-6">
      <!-- Encabezado -->
      <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-bold">Cupones</h1>
        <Link
          href="/admin/coupons/create"
          class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded"
        >
          Crear nuevo cupón
        </Link>
      </div>

      <!-- Selector de Publicación -->
      <div class="mb-6">
        <label class="block text-gray-700 mb-1">Publicación</label>
        <select
          v-model="selectedPublication"
          @change="changePublication"
          class="w-64 p-2 border rounded"
        >
          <option
            v-for="pub in publications"
            :key="pub.id"
            :value="pub.id"
          >
            {{ pub.name }}
          </option>
        </select>
      </div>

      <!-- Tabla de Cupones -->
      <div class="overflow-x-auto bg-white rounded shadow">
        <table class="min-w-full">
          <thead class="bg-gray-100 text-gray-700">
            <tr>
              <th class="px-4 py-2 text-left">Código</th>
              <th class="px-4 py-2 text-left">Descuento</th>
              <th class="px-4 py-2 text-left">Publicación</th>
              <th class="px-4 py-2 text-left">Flipbooks</th>
              <th class="px-4 py-2 text-left">Planes</th>
              <th class="px-4 py-2 text-left">Límite / Usados</th>
              <th class="px-4 py-2 text-left">Expira</th>
              <th class="px-4 py-2 text-left">Activo</th>
              <th class="px-4 py-2 text-left">Destacado</th>
              <th class="px-4 py-2 text-left">Global</th>
              <th class="px-4 py-2 text-left">Vendedor</th>
              <th class="px-4 py-2 text-left">Acciones</th>
            </tr>
          </thead>

          <tbody>
            <tr
              v-for="coupon in coupons"
              :key="coupon.id"
              class="hover:bg-gray-50 transition"
            >
              <!-- Código -->
              <td class="border px-4 py-2 font-mono">
                {{ coupon.code }}
              </td>

              <!-- Descuento -->
              <td class="border px-4 py-2">
                <span v-if="coupon.discount_type === 'fixed'">
                  ${{ coupon.discount_amount }}
                </span>
                <span v-else>
                  {{ coupon.discount_amount }}%
                </span>
              </td>

              <!-- Publicación -->
              <td class="border px-4 py-2">
                {{ coupon.publication?.name ?? '—' }}
              </td>

              <!-- Flipbooks asociados -->
              <td class="border px-4 py-2">
                <ul v-if="coupon.flipbooks?.length">
                  <li
                    v-for="f in coupon.flipbooks"
                    :key="f.id"
                    class="text-sm text-gray-700"
                  >
                    {{ f.title }}
                  </li>
                </ul>
                <span v-else class="text-gray-400">—</span>
              </td>

              <!-- Planes asociados -->
              <td class="border px-4 py-2">
                <ul v-if="coupon.subscription_plans?.length">
                  <li
                    v-for="s in coupon.subscription_plans"
                    :key="s.id"
                    class="text-sm text-gray-700"
                  >
                    {{ s.name }}
                  </li>
                </ul>
                <span v-else class="text-gray-400">—</span>
              </td>

              <!-- Límite / usados -->
              <td class="border px-4 py-2">
                {{ coupon.usage_limit || '∞' }} / {{ coupon.used_times || 0 }}
              </td>

              <!-- Expira -->
              <td class="border px-4 py-2">
                <span v-if="coupon.expires_at">{{ coupon.expires_at.substr(0, 10) }}</span>
                <span v-else class="text-gray-400">—</span>
              </td>

              <!-- Activo -->
              <td class="border px-4 py-2 text-center">
                <span
                  :class="coupon.active ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'"
                  class="px-2 py-1 rounded text-sm font-semibold"
                >
                  {{ coupon.active ? 'Sí' : 'No' }}
                </span>
              </td>

              <!-- Destacado -->
              <td class="border px-4 py-2 text-center">
                <span
                  v-if="coupon.featured"
                  class="inline-block bg-yellow-100 text-yellow-800 px-2 py-1 rounded text-sm font-semibold"
                >
                  ⭐ Sí
                </span>
                <span v-else class="text-gray-400">—</span>
              </td>

              <!-- Global -->
              <td class="border px-4 py-2 text-center">
                <span
                  v-if="coupon.show_globally"
                  class="inline-block bg-indigo-100 text-indigo-800 px-2 py-1 rounded text-sm font-semibold"
                >
                  🌍 Sí
                </span>
                <span v-else class="text-gray-400">—</span>
              </td>

              <!-- Vendedor -->
              <td class="border px-4 py-2">{{ coupon.salesman || '—' }}</td>

              <!-- Acciones -->
              <td class="border px-4 py-2">
                <Link
                  :href="`/admin/coupons/${coupon.id}/edit`"
                  class="text-blue-600 hover:underline"
                >
                  Editar
                </Link>
                <button
                  @click="deleteCoupon(coupon.id)"
                  class="text-red-600 ml-2 hover:underline"
                >
                  Eliminar
                </button>
              </td>
            </tr>

            <!-- Sin registros -->
            <tr v-if="!coupons.length">
              <td colspan="12" class="text-center py-8 text-gray-500">
                No hay cupones registrados para esta publicación.
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </AdminLayout>
</template>

<script setup>
import { Head, Link, router } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import { ref } from 'vue'

// Props desde el Controller
const props = defineProps({
  publications: Array,
  initialCoupons: Array,
  selectedPublicationId: Number,
})

// Estado reactivo
const publications = props.publications
const coupons = ref(props.initialCoupons)
const selectedPublication = ref(props.selectedPublicationId)

// Al cambiar la publicación
function changePublication() {
  router.get(
    '/admin/coupons',
    { publication_id: selectedPublication.value },
    { preserveState: true, preserveScroll: true }
  )
}

// Eliminar cupón
function deleteCoupon(id) {
  if (confirm('¿Seguro que quieres eliminar este cupón?')) {
    router.delete(`/admin/coupons/${id}`, {}, {
      onSuccess: () => {
        coupons.value = coupons.value.filter(c => c.id !== id)
      },
    })
  }
}
</script>

<style scoped>
table th, table td {
  border-bottom: 1px solid #e5e7eb;
}
</style>
