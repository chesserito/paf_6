<template>
  <div class="chatbot-container" :class="{ open: isOpen }">
    <!-- Mensaje emergente al cargar la página -->
    <div v-if="showTooltip" class="chatbot-tooltip">
      ¿En qué puedo ayudarte?
    </div>

    <div class="chatbot-toggle" @click="toggleChat">
      <img src="../../assets/img/chat_bot_1.png" alt="Chatbot" class="chatbot-icon" />
    </div>

    <div class="chatbot-window" v-if="isOpen">
      <div class="chatbot-header">
        <h3>Asesor Casia</h3>
        <button @click="toggleChat" class="close-btn">✖</button>
      </div>

      <div class="chatbot-messages">
        <div
          v-for="(message, index) in messages"
          :key="index"
          :class="['message', message.sender]"
          v-html="message.text"
        ></div>

        <!-- Opciones de botones predefinidas (solo si NO estamos en flujo de recuperación) -->
        <div v-if="!recoveryFlow && options.length > 0" class="chatbot-options">
          <button
            v-for="(option, index) in options"
            :key="index"
            @click="handleOptionClick(option)"
            class="option-button"
          >
            {{ option }}
          </button>
        </div>

        <!-- Flujo de recuperación de claves -->
        <div v-if="recoveryFlow" class="chatbot-recovery">
          <!-- Paso 1: Pedir Email -->
          <div v-if="recoveryStep === 'askEmail'" class="chatbot-input">
            <input
              v-model="recoveryEmail"
              placeholder="Ingresa tu correo electrónico"
              class="flex-1 p-2 border border-gray-300 rounded-md mr-2 focus:outline-none"
            />
            <button @click="sendRecoveryEmail" class="bg-blue-500 text-white px-4 py-2 rounded-md hover:bg-blue-600">
              Enviar
            </button>
          </div>
          <!-- Paso 2: Pedir el Código -->
          <div v-else-if="recoveryStep === 'askCode'" class="chatbot-input">
            <input
              v-model="recoveryCode"
              placeholder="Escribe el código que recibiste por correo"
              class="flex-1 p-2 border border-gray-300 rounded-md mr-2 focus:outline-none"
            />
            <button @click="sendRecoveryCode" class="bg-blue-500 text-white px-4 py-2 rounded-md hover:bg-blue-600">
              Enviar
            </button>
          </div>
          <!-- Paso 3: Pedir Nueva Contraseña con botón para mostrar/ocultar -->
          <div v-else-if="recoveryStep === 'askNewPassword'" class="chatbot-input">
            <input
              v-model="recoveryNewPassword"
              :type="showPassword ? 'text' : 'password'"
              placeholder="Escribe tu nueva contraseña"
              class="flex-1 p-2 border border-gray-300 rounded-md mr-2 focus:outline-none"
            />
            <button @click="toggleShowPassword" class="bg-gray-300 text-black px-2 py-2 rounded-md hover:bg-gray-400">
              {{ showPassword ? 'Ocultar' : 'Mostrar' }}
            </button>
            <button @click="sendNewPassword" class="bg-blue-500 text-white px-4 py-2 rounded-md hover:bg-blue-600">
              Enviar
            </button>
          </div>
          <!-- Vista de confirmación: contraseña restablecida -->
          <div v-else-if="recoveryCompleted" class="chatbot-recovery">
            <div class="chatbot-message bot">
              ¡Tu contraseña ha sido restablecida correctamente! Guárdala en un lugar seguro.
            </div>
            <div class="chatbot-options">
              <button @click="resetToMainOptions" class="option-button">
                Regresar al menú principal
              </button>
            </div>
          </div>
        </div>

        <!-- Entrada de pregunta abierta (para otros casos) -->
        <div v-if="showOpenQuestion && !recoveryFlow" class="chatbot-input">
          <input
            v-model="userMessage"
            placeholder="Escribe tu pregunta..."
            class="flex-1 p-2 border border-gray-300 rounded-md mr-2 focus:outline-none"
          />
          <button @click="sendOpenQuestion" class="bg-blue-500 text-white px-4 py-2 rounded-md hover:bg-blue-600">
            Enviar
          </button>
        </div>

        <!-- Botón de regresar (para flujos no de recuperación) -->
        <div v-if="showBackButton" class="chatbot-options">
          <button @click="goBack" class="back-button">🔙 Regresar</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import { ref, onMounted } from "vue";

export default {
  setup() {
    const isOpen = ref(false);
    const messages = ref([{ sender: "bot", text: "¡Hola! ¿En qué puedo ayudarte?" }]);
    const mainOptions = [
      "Claves de acceso",
      "Realizar una compra",
      "Realizar un pago",
      "Conocer promociones",
      "Conozca las suscripciones",
      "Realice una pregunta"
    ];
    const options = ref([...mainOptions]);
    const showBackButton = ref(false);
    const showOpenQuestion = ref(false);
    const userMessage = ref("");
    const historyStack = ref([]);

    // Variables para el flujo de recuperación
    const recoveryFlow = ref(false);
    const recoveryStep = ref(""); // 'askEmail', 'askCode', 'askNewPassword'
    const recoveryEmail = ref("");
    const recoveryCode = ref("");
    const recoveryNewPassword = ref("");
    const showPassword = ref(false);
    const recoveryCompleted = ref(false);

    const toggleChat = () => {
      isOpen.value = !isOpen.value;
    };

    const handleOptionClick = (option) => {
      historyStack.value.push({ messages: [...messages.value], options: [...options.value] });
      messages.value.push({ sender: "user", text: option });

      if (option === "Claves de acceso") {
        recoveryFlow.value = true;
        recoveryStep.value = "askEmail";
        recoveryCompleted.value = false;
        messages.value.push({
          sender: "bot",
          text: "Si te registraste con nosotros, usaremos tu correo electrónico para generar una contraseña nueva. Por favor, ingresa tu correo."
        });
        options.value = [];
      } else if (option === "Realice una pregunta") {
        showOpenQuestion.value = true;
        options.value = [];
      } else {
        fetchMessage(option);
      }
      showBackButton.value = true;
    };

    const sendOpenQuestion = async () => {
      if (!userMessage.value.trim()) return;
      messages.value.push({ sender: "user", text: userMessage.value });
      fetchMessage(userMessage.value, true);
      userMessage.value = "";
      showOpenQuestion.value = false;
    };

    const fetchMessage = async (message, isOpenQuestion = false) => {
      try {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute("content");
        const response = await fetch("/api/openai-chatbot", {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
            "X-CSRF-TOKEN": csrfToken
          },
          body: JSON.stringify({
            message,
            isOpenQuestion
          }),
        });
        const data = await response.json();
        messages.value.push({ sender: "bot", text: data.reply });
        options.value = data.options || [];
        showBackButton.value = true;
        // if (isOpenQuestion) {
        //   options.value = [];
        //   showBackButton.value = true;
        // } else {
        //   options.value = data.options || [];
        // }
      } catch (error) {
        console.error("Error:", error);
        messages.value.push({ sender: "bot", text: "Ocurrió un error. Intente más tarde." });
      }
    };

    // Funciones para el flujo de recuperación
    const sendRecoveryEmail = async () => {
      if (!recoveryEmail.value.trim()) return;
      messages.value.push({ sender: "user", text: recoveryEmail.value });
      try {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute("content");
        const response = await fetch("/recovery/start", {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
            "X-CSRF-TOKEN": csrfToken
          },
          body: JSON.stringify({ email: recoveryEmail.value })
        });
        const data = await response.json();
        if (response.ok) {
          messages.value.push({ sender: "bot", text: data.message || "Te envié un código a tu correo. Ahora, ingresa el código que recibiste." });
          recoveryStep.value = "askCode";
        } else {
          messages.value.push({ sender: "bot", text: data.error || "Ocurrió un error al enviar el código." });
        }
      } catch (error) {
        console.error("Error:", error);
        messages.value.push({ sender: "bot", text: "Ocurrió un error. Intente más tarde." });
      }
    };

    const sendRecoveryCode = async () => {
      if (!recoveryCode.value.trim()) return;
      messages.value.push({ sender: "user", text: recoveryCode.value });
      try {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute("content");
        const response = await fetch("/recovery/verify", {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
            "X-CSRF-TOKEN": csrfToken
          },
          body: JSON.stringify({ email: recoveryEmail.value, code: recoveryCode.value })
        });
        const data = await response.json();
        if (response.ok) {
          messages.value.push({ sender: "bot", text: data.message || "Código verificado. Ahora ingresa tu nueva contraseña." });
          recoveryStep.value = "askNewPassword";
        } else {
          messages.value.push({ sender: "bot", text: data.error || "El código es inválido o ha expirado." });
        }
      } catch (error) {
        console.error("Error:", error);
        messages.value.push({ sender: "bot", text: "Ocurrió un error. Intente más tarde." });
      }
    };

    const sendNewPassword = async () => {
      if (!recoveryNewPassword.value.trim()) return;
      messages.value.push({ sender: "user", text: "********" });
      try {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute("content");
        const response = await fetch("/recovery/update", {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
            "X-CSRF-TOKEN": csrfToken
          },
          body: JSON.stringify({ email: recoveryEmail.value, newPassword: recoveryNewPassword.value })
        });
        const data = await response.json();
        if (response.ok) {
          // En lugar de reiniciar inmediatamente, mostramos un mensaje de confirmación y un botón para regresar.
          messages.value.push({ sender: "bot", text: data.message || "¡Tu contraseña ha sido restablecida correctamente! Guárdala en un lugar seguro." });
          recoveryCompleted.value = true;
          // Dejamos intactos los valores para que, si el usuario decide regresar, se reinicie el flujo.
        } else {
          messages.value.push({ sender: "bot", text: data.error || "Ocurrió un error al actualizar la contraseña." });
        }
      } catch (error) {
        console.error("Error:", error);
        messages.value.push({ sender: "bot", text: "Ocurrió un error. Intente más tarde." });
      }
    };

    const toggleShowPassword = () => {
      showPassword.value = !showPassword.value;
    };

    const goBack = () => {
      if (historyStack.value.length > 0) {
        const previousState = historyStack.value.pop();
        messages.value = previousState.messages;
        options.value = previousState.options;
        showOpenQuestion.value = false;
        showBackButton.value = historyStack.value.length > 0;
        if (recoveryFlow.value) {
          recoveryFlow.value = false;
          recoveryStep.value = "";
          recoveryEmail.value = "";
          recoveryCode.value = "";
          recoveryNewPassword.value = "";
          showPassword.value = false;
          recoveryCompleted.value = false;
        }
      } else {
        resetToMainOptions();
      }
    };

    const resetToMainOptions = () => {
      messages.value = [{ sender: "bot", text: "¡Hola! ¿En qué puedo ayudarte?" }];
      options.value = [...mainOptions];
      showBackButton.value = false;
      showOpenQuestion.value = false;
      historyStack.value = [];
      recoveryFlow.value = false;
      recoveryStep.value = "";
      recoveryEmail.value = "";
      recoveryCode.value = "";
      recoveryNewPassword.value = "";
      showPassword.value = false;
      recoveryCompleted.value = false;
    };

    const showTooltip = ref(true);
    onMounted(() => {
      setTimeout(() => {
        showTooltip.value = false;
      }, 4000);
    });

    return {
      isOpen,
      messages,
      options,
      showBackButton,
      showOpenQuestion,
      userMessage,
      showTooltip,
      toggleChat,
      handleOptionClick,
      sendOpenQuestion,
      goBack,
      resetToMainOptions,
      // Variables y funciones para recuperación
      recoveryFlow,
      recoveryStep,
      recoveryEmail,
      recoveryCode,
      recoveryNewPassword,
      sendRecoveryEmail,
      sendRecoveryCode,
      sendNewPassword,
      showPassword,
      toggleShowPassword,
      recoveryCompleted,
    };
  },
};
</script>

<style scoped>
/* Contenedor del chatbot */
.chatbot-container {
  position: fixed;
  bottom: 20px;
  left: 20px;
  z-index: 1000;
}

/* Botón del chatbot */
.chatbot-toggle {
  width: 60px;
  height: 60px;
  cursor: pointer;
  transition: transform 0.3s ease;
}

.chatbot-toggle:hover {
  transform: scale(1.1);
}

.chatbot-icon {
  width: 100%;
  height: auto;
  border-radius: 10px;
}

/* Ventana del chatbot */
.chatbot-window {
  position: absolute;
  bottom: 80px;
  left: 0;
  width: 320px;
  height: 420px;
  background-color: white;
  border-radius: 10px;
  box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
  display: flex;
  flex-direction: column;
}

.chatbot-header {
  background-color: #1F2937;
  color: white;
  padding: 10px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  border-radius: 10px 10px 0 0;
}

.chatbot-messages {
  flex: 1;
  padding: 10px;
  overflow-y: auto;
  max-height: 320px;
}

.chatbot-input input {
  flex: 1;
  padding: 8px;
  border: 1px solid #ddd;
  border-radius: 5px;
  color: #333;
  background-color: white;
}

.message {
  margin-bottom: 10px;
  padding: 8px 12px;
  border-radius: 10px;
}

.message.bot {
  background-color: #1F2937;
  align-self: flex-start;
  color: white;
}

.message.user {
  background-color: #007bff;
  color: white;
  align-self: flex-end;
}

/* Botones de opciones */
.option-button,
.back-button,
.clear-history-button {
  width: 100%;
  padding: 10px;
  border: none;
  margin: 5px 0;
  border-radius: 5px;
  cursor: pointer;
}

.option-button {
  background-color: #007bff;
  color: white;
}
.back-button {
  background-color: #28a745;
  color: white;
  border-radius: 10px;
}
.clear-history-button {
  background-color: #dc3545;
  color: white;
}

.option-button:hover {
  background-color: #0056b3;
}
.back-button:hover {
  background-color: #218838;
}
.clear-history-button:hover {
  background-color: #c82333;
}

/* Tooltip de mensaje emergente */
.chatbot-tooltip {
  position: fixed;
  bottom: 90px;
  left: 30px;
  background-color: #007bff;
  color: white;
  padding: 10px 15px;
  border-radius: 10px;
  box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
  font-size: 14px;
  white-space: nowrap;
  animation: fadeIn 0.5s ease-in-out, fadeOut 0.5s ease-in-out 3.5s forwards;
}

@keyframes fadeIn {
  from { opacity: 0; transform: translateY(10px); }
  to { opacity: 1; transform: translateY(0); }
}

@keyframes fadeOut {
  from { opacity: 1; transform: translateY(0); }
  to { opacity: 0; transform: translateY(10px); }
}

/* Estilos para la sección de recuperación */
.chatbot-recovery {
  margin-top: 10px;
}
</style>
