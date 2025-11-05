<script setup>
import { computed } from 'vue';
import RegisteredLayout from '@/Layouts/RegisteredLayout.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Inertia } from '@inertiajs/inertia';

const props = defineProps({
    status: {
        type: String,
    },
    verificationSendUrl: {
        type: String,
        required: true,
    },
    logoutUrl: {
        type: String,
        required: true,
    },
});

const form = useForm({});

const submit = () => {
    form.post(props.verificationSendUrl);
};

const verificationLinkSent = computed(
    () => props.status === 'verification-link-sent',
);

const logout = () => {
    Inertia.post(props.logoutUrl);
};

</script>

<template>
    <RegisteredLayout>
        <Head title="Verificación de Correo Electrónico" />

        <div class="mb-4 text-sm text-gray-600">
            ¡Gracias por registrarte! Antes de comenzar, ¿podrías verificar tu
            dirección de correo electrónico haciendo clic en el enlace que te
            acabamos de enviar? Si no recibiste el correo, con gusto te enviaremos otro.
        </div>

        <div
            class="mb-4 text-sm font-medium text-green-600"
            v-if="verificationLinkSent"
        >
            Se ha enviado un nuevo enlace de verificación a la dirección de correo
            que proporcionaste durante el registro.
        </div>

        <form @submit.prevent="submit">
            <div class="mt-4 flex items-center justify-between">
                <PrimaryButton
                    :class="{ 'opacity-25': form.processing }"
                    :disabled="form.processing"
                >
                    Reenviar Correo de Verificación
                </PrimaryButton>

                <PrimaryButton
                    @click.prevent="logout"
                    class="ml-4 text-sm text-gray-600 underline hover:text-gray-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                >
                    Cerrar Sesión
                </PrimaryButton>
            </div>
        </form>
    </RegisteredLayout>
</template>

