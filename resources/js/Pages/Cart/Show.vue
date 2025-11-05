<template>

  <Head title="Carrito" />

  <AuthenticatedLayout>
    <template #header>
      <h2 class="text-xl font-semibold leading-tight text-gray-800">Tienda</h2>
    </template>

    <div class="py-5">
      <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">

        <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
          <div class="grid grid-cols-2">
            <div class="flex p-3 text-gray-900">
              <h2 class="text-xl font-bold mb-1 text-gray-700">Carrito</h2>
            </div>
            <div class="flex justify-end">
              <Link href="/tienda" class="custom-button-back">
                Volver a la Tienda
              </Link>
            </div>
          </div>
        </div>

        <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg mt-5">
          <div class="p-6 text-gray-900">

            <div v-if="carrito.length > 0" class="space-y-6">
              
              <div v-for="item in carrito" :key="item.id" class="flex justify-between items-center border-b pb-4">
                <div>
                  <h3 class="text-lg font-bold">{{ item.title }}</h3>
                  <p>{{ item.description }}</p>
                  <p class="text-blue-500">{{ formatCurrency(item.price) }} MXN</p>

                  <p v-if="getDiscountForItem(item) > 0" class="text-green-600 text-sm">
                    Descuento aplicado: -{{ formatCurrency(getDiscountForItem(item)) }} MXN
                  </p>
                </div>

                <div>
                  <form :action="`/cart/${item.id}`" method="post">
                    <input type="hidden" name="_method" value="DELETE" />
                    <input type="hidden" name="_token" :value="csrfToken" />
                    <button
                      type="submit"
                      class="w-full text-center transition-colors duration-300 bg-red-600 text-white py-2 px-4 rounded mt-2 inline-block hover:bg-red-500 hover:text-white"
                      style="text-decoration: none;"
                    >
                      Eliminar
                    </button>
                  </form>
                </div>
              </div>

              <!-- Mostrar subtotal, descuento y total -->
              <div class="flex justify-between items-center mt-6">
                <div class="coupon-message">
                  🎉 ¡Últimos días! Usa el cupón <strong>REN2026</strong> en tu suscripción anual y obtén 50% de descuento 🎉
                </div>

                <div class="text-right">
                  <p>Subtotal: {{ formatCurrency(subtotal) }} MXN</p>
                  <p v-if="discountAmount > 0">
                    Descuento ({{ couponCode }}): -{{ formatCurrency(discountAmount) }} MXN
                  </p>

                  <!-- NUEVO: aviso del 10 % de recargo -->
                  <p class="text-red-600 text-sm font-semibold">
                    Se aplicará un cargo adicional del 10 % por procesamiento de pago.
                  </p>

                  <p class="font-bold text-lg">
                    Total estimado a pagar: {{ formatCurrency(totalWithSurcharge) }} MXN
                  </p>

                  <p v-if="discountedItems.length > 0" class="text-sm text-gray-600 mt-4">
                    El cupón se aplicó a {{ discountedItems.length }} producto(s) del carrito.
                  </p>
                </div>
              </div>

              <!-- Cupón y checkout -->
              <div class="flex justify-between items-center mt-6">
                <div class="flex items-center space-x-2">
                  <input
                    v-model="couponCode"
                    type="text"
                    placeholder="Código de cupón"
                    class="w-full px-4 py-2 border rounded-md focus:outline-none"
                  />
                  <button
                    @click.prevent="applyCoupon"
                    class="w-full text-center transition-colors duration-300 bg-blue-600 text-white py-2 px-4 rounded inline-block hover:bg-blue-500 hover:text-white"
                    style="text-decoration: none;"
                  >
                    Agregar cupón
                  </button>
                  <p v-if="couponError" class="text-red-500 ml-4">{{ couponError }}</p>
                </div>

                <div>
                  <form action="/cart/checkout" method="post">
                    <input type="hidden" name="_token" :value="csrfToken" />
                    <input type="hidden" name="discount_amount" :value="discountAmount" />
                    <input type="hidden" name="coupon_code" :value="couponCode" />
                    <button
                      type="submit"
                      class="w-full text-center transition-colors duration-300 bg-green-600 text-white py-2 px-4 rounded inline-block hover:bg-green-500 hover:text-white"
                      style="text-decoration: none;"
                    >
                      Finalizar compra
                    </button>
                  </form>
                </div>
              </div>
            </div>

            <div v-else>
              <p class="text-lg text-gray-500">Tu carrito está vacío.</p>
            </div>

          </div>
        </div>

      </div>
    </div>

  </AuthenticatedLayout>
</template>

<script setup>
import { ref, computed } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, usePage, Link } from '@inertiajs/vue3';

const discountedItems = ref([]);
const { carrito, csrfToken } = usePage().props;

const couponCode = ref('');
const couponError = ref('');
const discountAmount = ref(0);

const subtotal = carrito.reduce((sum, item) => sum + item.price * item.quantity, 0);
const totalWithDiscount = ref(subtotal);

// Cálculo del total con recargo adicional del 10 %
const surchargeRate = 0.10;
const totalWithSurcharge = computed(() => (totalWithDiscount.value * (1 + surchargeRate)));

function formatCurrency(value) {
  return new Intl.NumberFormat('es-MX', {
    style: 'currency',
    currency: 'MXN',
  }).format(value);
}

function getDiscountForItem(item) {
  const match = discountedItems.value.find(i => i.purchasable_id === item.purchasable_id);
  return match ? match.discount : 0;
}

// Aplicar cupón
function applyCoupon() {
  couponError.value = '';
  discountAmount.value = 0;

  const items = getCartItemsForCoupon();

  fetch('/coupons/validate', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'X-CSRF-Token': csrfToken,
    },
    body: JSON.stringify({ code: couponCode.value, total_amount: subtotal, items })
  })
    .then(response => {
      if (!response.ok) return response.json().then(error => { throw error; });
      return response.json();
    })
    .then(data => {
      discountAmount.value = data.discount_amount;
      totalWithDiscount.value = data.new_total;
      discountedItems.value = data.discounted_items || [];
    })
    .catch(error => {
      console.error("Error validating coupon:", error);
      couponError.value = error.message || 'El cupón no es válido.';
    });
}

function getCartItemsForCoupon() {
  return carrito.map(item => ({
    purchasable_id: item.purchasable_id,
    purchasable_type: item.purchasable_type,
    price: item.price * item.quantity,
  }));
}
</script>

<style scoped>
.flipbook-item {
  max-width: 250px;
}

.flipbook-image {
  width: 100%;
  height: auto;
  object-fit: cover;
  border-radius: 8px;
}

.custom-button-back {
  display: block;
  width: auto;
  background-color: #1d4ed8;
  color: #ffffff;
  font-weight: bold;
  text-align: center;
  padding: 0.5rem 1rem;
  border-radius: 0.5rem;
  margin: 0.5rem;
  text-decoration: none;
  transition: background-color 0.3s ease;
}
.custom-button-back:hover {
  background-color: #3b82f6;
  color: #ffffff;
}

.coupon-message {
  width: 400px;
  text-align: center;
  background-color: #1d4ed8;
  color: white;
  padding: 10px 15px;
  border-radius: 10px;
  font-size: 14px;
  font-weight: bold;
  margin-bottom: 10px;
}
</style>
