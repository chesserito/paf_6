<script setup>
import { defineProps, onMounted } from 'vue';

// Definimos las props que vienen desde el backend a través de Inertia
const props = defineProps({
  cartItems: { 
    type: Array, 
    default: () => [] // Aseguramos que cartItems sea un array por defecto 
  },
  totalPrice: { 
    type: Number, 
    default: 0 // Valor por defecto en caso de que no llegue totalPrice
  }
});

// Logs adicionales para verificar los datos al montar el componente
onMounted(() => {
  console.log('Cart/Index.vue montado.');
  console.log('Items en el carrito:', props.cartItems); // Usar props.cartItems
  console.log('Precio total recibido:', props.totalPrice); // Usar props.totalPrice
});

// Funciones utilitarias
function getCoverImageUrl(coverImage) {
  console.log('Generando URL de la portada:', coverImage); // Log adicional
  return `/storage/${coverImage}`;
}

function formatCurrency(amount) {
  const formatted = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN' }).format(amount);
  console.log('Formateando monto:', amount, ' Formateado como:', formatted); // Log adicional
  return formatted;
}

// Función para proceder al pago con la creación del formulario dinámico
function proceedToPayment() {
  console.log('Intentando proceder al pago con el totalPrice:', props.totalPrice); // Log adicional

  if (typeof props.totalPrice !== 'number' || props.totalPrice <= 0) {
    alert('El precio total no está disponible o es incorrecto.');
    console.error('Error: totalPrice no es un número válido:', props.totalPrice); // Log adicional en caso de error
    return;
  }

  // Crear un formulario dinámico para hacer un POST hacia Laravel
  const form = document.createElement('form');
  form.method = 'POST';
  form.action = '/process-payment';  // Ruta de Laravel para procesar el pago

  // Obtener el token CSRF de la página
  const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
  
  // Añadir el token CSRF al formulario
  const csrfInput = document.createElement('input');
  csrfInput.type = 'hidden';
  csrfInput.name = '_token';
  csrfInput.value = csrfToken;
  form.appendChild(csrfInput);

  // Añadir el precio total como un input oculto
  const totalInput = document.createElement('input');
  totalInput.type = 'hidden';
  totalInput.name = 'total_price';
  totalInput.value = props.totalPrice;
  form.appendChild(totalInput);

  // Añadir el formulario al DOM y enviarlo
  document.body.appendChild(form);
  form.submit();
}
</script>

<template>
  <div class="cart-page">

    
    <main class="container mx-auto py-10">
      <h1 class="text-4xl font-bold mb-6 text-center text-gray-900">Carrito de compras</h1>

      <!-- Mostrar mensaje si el carrito está vacío -->
      <div v-if="props.cartItems.length === 0" class="text-center">
        <p class="text-gray-900">Tu carrito está vacío. xxxxxxx</p>
      </div>

      <!-- Mostrar los productos del carrito si existen -->
      <div v-else>
        <div v-for="item in props.cartItems" :key="item.id" class="cart-item flex items-center">
          <img
            v-if="item.purchasable?.cover_image"
            :src="getCoverImageUrl(item.purchasable.cover_image)"
            alt="Portada del Flipbook"
            class="w-24 h-32 object-cover rounded-lg"
          />
          <h3 class="ml-4">{{ item.purchasable?.title || 'Nombre no disponible' }}</h3>
          <p class="ml-auto">{{ formatCurrency(item.purchasable?.price || 0) }} MXN</p>
        </div>

        <!-- Sección de pago -->
        <div class="checkout mt-6">
          <p>Total: {{ formatCurrency(props.totalPrice) }} MXN</p>

          <!-- Botón de pago -->
          <button @click="proceedToPayment" class="bg-green-500 text-white rounded py-2 px-4 mt-4">
            Proceder al pago
          </button>
        </div>
      </div>
    </main>


  </div>
</template>

<style scoped>
.cart-page {
  background-color: white;
}

.cart-item {
  display: flex;
  align-items: center;
  padding: 1rem 0;
  border-bottom: 1px solid #e5e5e5;
}

.cart-item img {
  margin-right: 1rem;
}

.checkout {
  margin-top: 2rem;
}
</style>
