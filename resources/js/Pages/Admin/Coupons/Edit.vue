<template>
  <Head title="Editar Cupón" />

  <AdminLayout>
    <template #header>
      <h2 class="font-semibold text-xl text-gray-800 leading-tight">Editar Cupón</h2>
    </template>

    <div class="py-5">
      <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">

        <!-- Encabezado -->
        <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
          <div class="grid grid-cols-2">
            <div class="flex p-3 text-gray-900">
              <h2 class="text-xl font-bold mb-1 text-gray-700">Editar Cupón</h2>
            </div>
            <div class="flex justify-end">
              <Link href="/admin/coupons" class="custom-button-back">
                Regresar a cupones
              </Link>
            </div>
          </div>
        </div>

        <!-- Formulario -->
        <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg p-6 mt-5">
          <form @submit.prevent="submit">

            <!-- Código -->
            <div class="mb-4">
              <label class="block text-gray-700">Código</label>
              <input v-model="form.code" type="text" class="w-full mt-1 p-2 border rounded" />
              <span v-if="form.errors.code" class="text-red-500 text-sm">{{ form.errors.code }}</span>
            </div>

            <!-- Publicación (solo lectura) -->
            <div class="mb-4">
              <label class="block text-gray-700">Publicación</label>
              <input
                type="text"
                :value="props.coupon.publication?.name ?? '—'"
                disabled
                class="w-full mt-1 p-2 border rounded bg-gray-100 text-gray-600"
              />
            </div>

            <!-- Tipo de Descuento -->
            <div class="mb-4">
              <label class="block text-gray-700">Tipo de Descuento</label>
              <select v-model="form.discount_type" class="w-full mt-1 p-2 border rounded">
                <option value="fixed">Fijo</option>
                <option value="percentage">Porcentaje</option>
              </select>
              <span v-if="form.errors.discount_type" class="text-red-500 text-sm">{{ form.errors.discount_type }}</span>
            </div>

            <!-- Monto de Descuento -->
            <div class="mb-4">
              <label class="block text-gray-700">Monto de Descuento</label>
              <input v-model="form.discount_amount" type="number" step="0.01" class="w-full mt-1 p-2 border rounded" />
              <span v-if="form.errors.discount_amount" class="text-red-500 text-sm">{{ form.errors.discount_amount }}</span>
            </div>

            <!-- Fecha de Expiración -->
            <div class="mb-4">
              <label class="block text-gray-700">Fecha de Expiración</label>
              <input v-model="form.expires_at" type="date" class="w-full mt-1 p-2 border rounded" />
              <span v-if="form.errors.expires_at" class="text-red-500 text-sm">{{ form.errors.expires_at }}</span>
            </div>

            <!-- Límite de Uso -->
            <div class="mb-4">
              <label class="block text-gray-700">Límite de Uso</label>
              <input v-model="form.usage_limit" type="number" class="w-full mt-1 p-2 border rounded" />
              <span v-if="form.errors.usage_limit" class="text-red-500 text-sm">{{ form.errors.usage_limit }}</span>
            </div>

            <!-- Activo -->
            <div class="mb-4">
              <label class="block text-gray-700">Activo</label>
              <select v-model="form.active" class="w-full mt-1 p-2 border rounded">
                <option :value="true">Sí</option>
                <option :value="false">No</option>
              </select>
              <span v-if="form.errors.active" class="text-red-500 text-sm">{{ form.errors.active }}</span>
            </div>

            <!-- Vendedor -->
            <div class="mb-4">
              <label class="block text-gray-700">Vendedor</label>
              <input v-model="form.salesman" type="text" class="w-full mt-1 p-2 border rounded" />
              <span v-if="form.errors.salesman" class="text-red-500 text-sm">{{ form.errors.salesman }}</span>
            </div>

            <!-- 🟡 Destacado -->
            <div class="mb-4 flex items-center">
              <input
                id="featured"
                type="checkbox"
                v-model="form.featured"
                class="h-5 w-5 text-yellow-500 border-gray-300 rounded focus:ring-yellow-400"
              />
              <label for="featured" class="ml-2 text-gray-700 cursor-pointer font-semibold">
                Mostrar este cupón en la página principal (Destacado)
              </label>
            </div>

            <!-- 🔵 Global -->
            <div class="mb-6 flex items-center">
              <input
                id="show_globally"
                type="checkbox"
                v-model="form.show_globally"
                class="h-5 w-5 text-blue-600 border-gray-300 rounded focus:ring-blue-400"
              />
              <label for="show_globally" class="ml-2 text-gray-700 cursor-pointer font-semibold">
                Mostrar en todas las publicaciones
              </label>
            </div>

            <!-- 🎨 Personalización del banner -->
            <div class="mb-6 border-t pt-6">
              <h3 class="text-lg font-semibold text-gray-800 mb-2">Personalización del banner</h3>

              <div class="mb-4">
                <label class="block text-gray-700 font-semibold">Título del Banner</label>
                <input
                  v-model="form.banner_title"
                  type="text"
                  placeholder="🎁 ¡Oferta especial de lanzamiento!"
                  class="w-full mt-1 p-2 border rounded"
                />
                <span v-if="form.errors.banner_title" class="text-red-500 text-sm">
                  {{ form.errors.banner_title }}
                </span>
              </div>

              <div>
                <label class="block text-gray-700 font-semibold">Mensaje del Banner</label>
                <textarea
                  v-model="form.banner_message"
                  placeholder="Aprovecha el 20% de descuento en tu suscripción..."
                  rows="3"
                  class="w-full mt-1 p-2 border rounded"
                ></textarea>
                <span v-if="form.errors.banner_message" class="text-red-500 text-sm">
                  {{ form.errors.banner_message }}
                </span>
              </div>
            </div>

            <!-- Flipbooks -->
            <div class="mb-4">
              <label class="block text-gray-700 font-semibold">Flipbooks Aplicados</label>
              <div v-for="flip in flipbooks" :key="flip.id" class="flex items-center">
                <input type="checkbox" :value="flip.id" v-model="form.flipbook_ids" class="mr-2" />
                <span>{{ flip.title }}</span>
              </div>
              <span v-if="form.errors.flipbook_ids" class="text-red-500 text-sm">
                {{ form.errors.flipbook_ids }}
              </span>
            </div>

            <!-- Planes -->
            <div class="mb-4">
              <label class="block text-gray-700 font-semibold">Planes de Suscripción Aplicados</label>
              <div v-for="plan in subscriptionPlans" :key="plan.id" class="flex items-center">
                <input type="checkbox" :value="plan.id" v-model="form.subscription_plan_ids" class="mr-2" />
                <span>{{ plan.name }}</span>
              </div>
              <span v-if="form.errors.subscription_plan_ids" class="text-red-500 text-sm">
                {{ form.errors.subscription_plan_ids }}
              </span>
            </div>

            <!-- Botones -->
            <div class="flex justify-end mt-6">
              <Link
                href="/admin/coupons"
                class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded mr-2"
              >
                Cancelar
              </Link>
              <button
                type="submit"
                class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded"
              >
                Actualizar
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>

<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/AdminLayout.vue'

// Props desde backend
const props = defineProps({
  coupon: Object,
  flipbooks: Array,
  subscriptionPlans: Array,
  couponFlipbookIds: Array,
  couponSubscriptionIds: Array,
})

// Formulario reactivo
const form = useForm({
  code: props.coupon.code ?? '',
  discount_type: props.coupon.discount_type ?? 'fixed',
  discount_amount: props.coupon.discount_amount ?? 0,
  expires_at: props.coupon.expires_at ?? '',
  usage_limit: props.coupon.usage_limit ?? '',
  active: props.coupon.active ?? true,
  salesman: props.coupon.salesman ?? '',
  featured: props.coupon.featured ?? false,
  show_globally: props.coupon.show_globally ?? false,
  banner_title: props.coupon.banner_title ?? '',
  banner_message: props.coupon.banner_message ?? '',
  flipbook_ids: props.couponFlipbookIds ?? [],
  subscription_plan_ids: props.couponSubscriptionIds ?? [],
})

// Enviar actualización
function submit() {
  form.put(`/admin/coupons/${props.coupon.id}`)
}
</script>

<style scoped>
.custom-button-back {
  background-color: #1d4ed8;
  color: #ffffff;
  font-weight: bold;
  text-align: center;
  padding: 0.5rem 1rem;
  border-radius: 0.5rem;
  transition: background-color 0.3s ease;
}
.custom-button-back:hover {
  background-color: #3b82f6;
}
</style>
