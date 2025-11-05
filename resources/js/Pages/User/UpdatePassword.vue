<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, useForm } from '@inertiajs/vue3';

const form = useForm({
    phone: '', // Campo para el teléfono
    password: '',
    password_confirmation: '',
});

const updatePassword = () => {
    form.post('/password/update', {
        onFinish: () => form.reset('password', 'password_confirmation', 'phone'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Actualizar Información" />

        <form @submit.prevent="updatePassword">
            <h2 class="text-lg font-bold mb-4">Actualización de Información</h2>

            <div class="mt-4">
                <InputLabel for="phone" value="Teléfono" />

                <TextInput
                    id="phone"
                    type="text"
                    class="mt-1 block w-full"
                    v-model="form.phone"
                    required
                    autocomplete="tel"
                />

                <InputError class="mt-2" :message="form.errors.phone" />
            </div>

            <div class="mt-4">
                <InputLabel for="password" value="Nueva Contraseña" />

                <TextInput
                    id="password"
                    type="password"
                    class="mt-1 block w-full"
                    v-model="form.password"
                    required
                    autocomplete="new-password"
                />

                <InputError class="mt-2" :message="form.errors.password" />
            </div>

            <div class="mt-4">
                <InputLabel for="password_confirmation" value="Confirmar Contraseña" />

                <TextInput
                    id="password_confirmation"
                    type="password"
                    class="mt-1 block w-full"
                    v-model="form.password_confirmation"
                    required
                    autocomplete="new-password"
                />

                <InputError class="mt-2" :message="form.errors.password_confirmation" />
            </div>

            <div class="mt-4">
                <button
                    type="submit"
                    class="w-full bg-blue-500 text-white py-2 px-4 rounded-lg hover:bg-blue-600"
                    :disabled="form.processing"
                >
                    Actualizar Información
                </button>
            </div>
        </form>
    </GuestLayout>
</template>
