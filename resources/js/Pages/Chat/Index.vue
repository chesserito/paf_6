<template>
  <div class="user-dashboard">
    <div class="main-content">
      <!-- Asegúrate de pasar isSubscribed a UserSidebar -->
      <UserSidebar :auth="auth" :isSubscribed="isSubscribed" />

      <div class="content p-6 bg-gray-100">
        <h1 class="text-2xl font-bold mb-4">Consultor Casia</h1>

        <!-- Verificación de suscripción -->
        <div v-if="!isSubscribed">
          <p class="text-gray-500">
            No tienes una suscripción activa.
          </p>
          <Link href="/subscriptions" class="text-blue-500 hover:underline">
            Suscríbete ahora
          </Link>
        </div>

        <!-- Si el usuario tiene suscripción activa -->
        <div v-else>
          <p class="text-gray-600 italic mb-4">
            Para obtener respuestas más precisas, por favor formula tus preguntas de manera clara y específica.
          </p>

          <!-- Botón para eliminar historial -->
          <div class="flex justify-end mb-4">
            <button @click="confirmDeleteHistory" class="bg-red-500 text-white px-4 py-2 rounded-md hover:bg-red-600">
              Eliminar historial
            </button>
          </div>

          <div class="chat-container">
            <!-- Chat Messages -->
            <div ref="chatMessages" class="chat-messages p-4">
              <div
                v-for="(msg, index) in messages"
                :key="index"
                :class="msg.sender === 'user' ? 'message-user' : 'message-assistant'"
                class="my-2 p-3 rounded-lg max-w-xl"
              >
                <p v-html="formattedMessage(msg.text)"></p>
              </div>

              <!-- Typing Indicator -->
              <div v-if="isTyping" class="message-assistant italic text-gray-500">
                Escribiendo...
              </div>
            </div>

            <!-- Chat Input -->
            <div class="chat-input flex items-center p-4 border-t border-gray-300 bg-white">
              <input
                v-model="userMessage"
                @keyup.enter="sendMessage"
                placeholder="Escribe tu mensaje..."
                class="flex-1 p-2 border border-gray-300 rounded-md mr-2 focus:outline-none"
                :disabled="isTyping"
              />
              <button
                @click="sendMessage"
                class="bg-blue-500 text-white px-4 py-2 rounded-md hover:bg-blue-600"
                :disabled="isTyping || userMessage.trim() === ''"
              >
                Enviar
              </button>
            </div>

            <!-- Remaining Questions -->
            <p class="remaining text-right text-gray-500 text-sm p-2">
              Preguntas restantes hoy: {{ remaining }}
            </p>
          </div>

          
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { Inertia } from '@inertiajs/inertia';

const { props } = usePage(); // Usamos Inertia para obtener las props de la página

const auth = props.auth;
const userMessage = ref('');
const messages = ref([]);
const remaining = ref(30);
const isTyping = ref(false);
const isSubscribed = ref(false); // Verificación de suscripción

// Comprobar si el usuario está suscrito
onMounted(() => {
  checkSubscription(); 
  if (isSubscribed.value) {
    loadChatHistory();
    loadRemainingQuestions();
  }
});

// Verificar suscripción
function checkSubscription() {
  isSubscribed.value = props.auth.user.is_subscribed;
}

// Cargar historial del chat
function loadChatHistory() {
  messages.value = props.chatHistory || [];
  scrollToBottom();
}

// Cargar preguntas restantes
function loadRemainingQuestions() {
  remaining.value = props.remainingQuestions || 30;
}

// Enviar mensaje
function sendMessage() {
  if (userMessage.value.trim() === '') return;

  messages.value.push({
    sender: 'user',
    text: userMessage.value,
  });

  scrollToBottom();

  isTyping.value = true;

  Inertia.post('/chat', { message: userMessage.value }, {
    onSuccess: (page) => {
      messages.value.push({
        sender: 'assistant',
        text: page.props.assistantMessage,
      });
      remaining.value = page.props.remaining;
      scrollToBottom();
      isTyping.value = false;
      userMessage.value = ''; 
    },
    onError: (error) => {
      console.error('Error al enviar el mensaje:', error);
      alert('Ocurrió un error al comunicarse con el asistente.');
      isTyping.value = false;
    }
  });
}

// Desplazar hacia abajo
function scrollToBottom() {
  nextTick(() => {
    const chatMessages = document.querySelector('.chat-messages');
    chatMessages.scrollTop = chatMessages.scrollHeight;
  });
}

// Confirmar eliminación del historial
function confirmDeleteHistory() {
  if (confirm('Esta acción no puede deshacerse. ¿Estás seguro de que deseas eliminar el historial?')) {
    deleteHistory();
  }
}

// Eliminar historial del chat
function deleteHistory() {
  Inertia.delete('/chat/history', {
    onSuccess: () => {
      messages.value = []; // Limpiar el historial
      alert('Historial eliminado correctamente.');
    },
    onError: (error) => {
      console.error('Error eliminando el historial:', error);
      alert('Ocurrió un error al intentar eliminar el historial.');
    }
  });
}

// Formatear mensaje
function formattedMessage(text) {
  return text; // Puedes agregar más lógica de formateo aquí si es necesario
}

</script>

<style scoped>
/* Aquí van los estilos */
</style>

