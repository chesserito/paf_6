<script setup>
import { ref, watch } from 'vue'
import { useForm, Head } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

const props = defineProps({
  orders: {
    type: Array,
    default: () => [],
  },
})

const form = useForm({
  order_id: null,
  pdf_constancia: null,
  comprobante_pago: null,
})

const isSubmitting = ref(false)
const comprobanteRequired = ref(false)

function handlePdfChange(e) {
  form.pdf_constancia = e.target.files[0]
}

function handleComprobanteChange(e) {
  form.comprobante_pago = e.target.files[0]
}

// Cuando cambia order_id, se ajusta si comprobante es requerido o no
watch(() => form.order_id, (newVal) => {
  if (newVal) {
    comprobanteRequired.value = false
    form.comprobante_pago = null // limpia comprobante si hay compra
  } else {
    comprobanteRequired.value = true
  }
}, { immediate: true })

const submitForm = () => {
  if (!form.pdf_constancia) {
    alert('Por favor selecciona tu Constancia de Situación Fiscal en formato PDF.')
    return
  }

  if (!form.order_id && !form.comprobante_pago) {
    alert('Como no seleccionaste ninguna compra, es obligatorio adjuntar un comprobante de pago.')
    return
  }

  isSubmitting.value = true

  form.post('/user/facturacion/upload', {
    onFinish: () => {
      isSubmitting.value = false
    },
    onSuccess: () => {
      alert('Documento enviado correctamente. Te contactaremos por correo.')
      form.reset()
    },
    onError: () => {
      alert('Error al enviar el documento. Intenta de nuevo.')
    },
  })
}
</script>

<template>
  <Head title="Facturación" />

  <AuthenticatedLayout>
    <template #header>
      <h2 class="text-xl font-semibold text-gray-800">Facturación</h2>
    </template>

    <div class="max-w-3xl mx-auto bg-white p-8 rounded shadow mt-6 space-y-8">

      <p class="text-gray-700">
        En esta sección puedes enviar tu <strong>Constancia de Situación Fiscal</strong> para solicitar la factura correspondiente a tu compra en el portal.
        Por favor adjunta el documento en formato PDF. Si realizaste el pago por otro medio distinto, puedes agregar también el comprobante de pago correspondiente.
      </p>

      <form @submit.prevent="submitForm" enctype="multipart/form-data" class="space-y-6">

        <!-- Selector de compra -->
        <div>
          <label for="order" class="block font-semibold mb-2 text-gray-800">
            Selecciona la compra para la cual deseas hacer la factura (opcional)
          </label>
          <select v-model="form.order_id" id="order" class="w-full border border-gray-300 rounded p-3 focus:outline-none focus:ring-2 focus:ring-blue-500">
            <option :value="null" disabled>-- No seleccionar --</option>
            <option
              v-for="order in orders"
              :key="order.id"
              :value="order.id"
            >
              Pedido #{{ order.id }} - {{ order.date }} - {{ order.total ? `$${order.total}` : 'Sin total' }}
            </option>
          </select>
          <p class="text-sm text-gray-500 mt-1">Si no seleccionas ninguna compra, la factura será procesada sin relación a una compra específica.</p>
        </div>

        <!-- PDF Constancia -->
        <div>
          <label for="pdf_constancia" class="block font-semibold mb-2 text-gray-800">
            Constancia de Situación Fiscal (PDF) <span class="text-red-500">*</span>
          </label>
          <input
            type="file"
            id="pdf_constancia"
            accept="application/pdf"
            @change="handlePdfChange"
            required
            class="w-full border border-gray-300 rounded p-2 focus:outline-none focus:ring-2 focus:ring-blue-500"
          />
          <p class="text-sm text-gray-500 mt-1">
            Debes adjuntar tu constancia en formato PDF para que podamos generar tu factura correctamente.
          </p>
        </div>

        <!-- Comprobante de pago adicional -->
        <div>
          <label :class="['block font-semibold mb-2 text-gray-800', comprobanteRequired ? 'text-red-600' : '']" for="comprobante_pago">
            Comprobante de pago <span v-if="comprobanteRequired" class="text-red-500">*</span> (opcional)
          </label>
          <input
            type="file"
            id="comprobante_pago"
            accept="image/*,application/pdf"
            @change="handleComprobanteChange"
            :disabled="!!form.order_id"
            :required="comprobanteRequired"
            class="w-full border border-gray-300 rounded p-2 focus:outline-none focus:ring-2 focus:ring-blue-500 disabled:opacity-50"
          />
          <p class="text-sm text-gray-500 mt-1">
            Adjunta aquí un comprobante de pago si realizaste la compra por otro medio o si deseas enviar documentación adicional.
            Este campo es obligatorio si no seleccionaste ninguna compra.
          </p>
        </div>

        <button
          type="submit"
          :disabled="isSubmitting"
          class="w-full bg-blue-600 text-white font-semibold px-6 py-3 rounded hover:bg-blue-500 disabled:opacity-50 transition"
        >
          {{ isSubmitting ? 'Enviando...' : 'Enviar Documentos' }}
        </button>

      </form>
    </div>
  </AuthenticatedLayout>
</template>
