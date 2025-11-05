<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

// Referencias para los inputs de contraseña
const passwordInput = ref(null);
const currentPasswordInput = ref(null);

// Estado del formulario
const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

// Estado para mostrar/ocultar contraseña
const showPassword = ref(false);
const showCurrentPassword = ref(false);

// Función para alternar visibilidad de la contraseña
const togglePasswordVisibility = (field) => {
    if (field === 'current') {
        showCurrentPassword.value = !showCurrentPassword.value;
    } else {
        showPassword.value = !showPassword.value;
    }
};

// Generador de contraseñas aleatorias
const generatePassword = () => {
    const characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
    let newPassword = '';
    const length = Math.floor(Math.random() * (12 - 8 + 1)) + 8; // Genera entre 8 y 12 caracteres

    for (let i = 0; i < length; i++) {
        newPassword += characters.charAt(Math.floor(Math.random() * characters.length));
    }

    form.password = newPassword;
    form.password_confirmation = newPassword;
};

// Función para actualizar la contraseña
const updatePassword = () => {
    form.patch('/profile/password', {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
        },
        onError: (errors) => {
            if (errors.password) {
                form.reset('password', 'password_confirmation');
                passwordInput.value.focus();
            }
            if (errors.current_password) {
                form.reset('current_password');
                currentPasswordInput.value.focus();
            }
        },
        onFinish: () => {
            // Evita errores al intentar leer 'status' en respuestas incorrectas
            if (form.hasErrors) {
                console.error("Error de validación:", form.errors);
            }
        }
    });
};

</script>

<template>
    <section>
        <header>
            <h2 class="text-lg font-medium text-gray-900">
                Actualizar contraseña
            </h2>
            <p class="mt-1 text-sm text-gray-600">
                Se recomienda utilizar una contraseña segura.
            </p>
        </header>

        <!-- Formulario de cambio de contraseña -->
        <form @submit.prevent="updatePassword" class="mt-6 space-y-6">
            
            <!-- Contraseña Actual -->
            <div class="relative">
                <InputLabel for="current_password" value="Contraseña Actual" />
                <TextInput
                    id="current_password"
                    ref="currentPasswordInput"
                    v-model="form.current_password"
                    :type="showCurrentPassword ? 'text' : 'password'"
                    class="mt-1 block w-full pr-10"
                    autocomplete="current-password"
                />
                <!-- Botón para mostrar/ocultar contraseña -->
                <button type="button" @click="togglePasswordVisibility('current')" class="absolute right-2 top-9 text-gray-500">
                    {{ showCurrentPassword ? '👁️' : '🔒' }}
                </button>
                <InputError :message="form.errors.current_password" class="mt-2" />
            </div>

            <!-- Nueva Contraseña -->
            <div class="relative">
                <InputLabel for="password" value="Nueva Contraseña" />
                <TextInput
                    id="password"
                    ref="passwordInput"
                    v-model="form.password"
                    :type="showPassword ? 'text' : 'password'"
                    class="mt-1 block w-full pr-10"
                    autocomplete="new-password"
                />
                <!-- Botón para mostrar/ocultar contraseña -->
                <button type="button" @click="togglePasswordVisibility('new')" class="absolute right-2 top-9 text-gray-500">
                    {{ showPassword ? '👁️' : '🔒' }}
                </button>
                <InputError :message="form.errors.password" class="mt-2" />
            </div>

            <!-- Confirmar Contraseña -->
            <div>
                <InputLabel for="password_confirmation" value="Confirmar Contraseña" />
                <TextInput
                    id="password_confirmation"
                    v-model="form.password_confirmation"
                    :type="showPassword ? 'text' : 'password'"
                    class="mt-1 block w-full"
                    autocomplete="new-password"
                />
                <InputError :message="form.errors.password_confirmation" class="mt-2" />
            </div>

            <!-- Botón Generar Contraseña -->
            <div class="flex items-center gap-4">
                <SecondaryButton type="button" @click="generatePassword">
                    Generar contraseña aleatoria
                </SecondaryButton>
            </div>

            <!-- Botón Guardar -->
            <div class="flex items-center gap-4">
                <PrimaryButton :disabled="form.processing">Guardar</PrimaryButton>
                <Transition enter-active-class="transition ease-in-out" enter-from-class="opacity-0" leave-active-class="transition ease-in-out" leave-to-class="opacity-0">
                    <p v-if="form.recentlySuccessful" class="text-sm text-gray-600">Guardado.</p>
                </Transition>
            </div>
        </form>
    </section>
</template>
