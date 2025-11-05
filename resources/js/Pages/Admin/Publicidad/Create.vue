<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const form = useForm({
    name: '',
    description: '',
    target_url: '',
    pdf: null,
});


function handleFileChange(event) {
    form.pdf = event.target.files[0];
}

function submit() {
    form.post('/admin/publicidad', {
        onSuccess: () => {
            form.reset();
        },
    });
}
</script>

<template>
    <Head title="Crear Nueva Campaña" />

    <AdminLayout>
        <template #header>
            <h1 class="text-2xl font-bold mb-4">Crear Nueva Campaña Publicitaria</h1>
        </template>

        <div class="py-5">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
                <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                    <div class="p-6 bg-white rounded-lg shadow">
                        <form @submit.prevent="submit" class="space-y-6">
                            <div>
                                <label class="block text-gray-700 font-semibold mb-2">Nombre de Campaña</label>
                                <input
                                    v-model="form.name"
                                    type="text"
                                    required
                                    class="w-full px-4 py-2 border rounded-md focus:outline-none"
                                />
                                <div v-if="form.errors.name" class="text-red-500 text-sm mt-1">{{ form.errors.name }}</div>
                            </div>

                            <div>
                                <label class="block text-gray-700 font-semibold mb-2">Descripción</label>
                                <textarea
                                    v-model="form.description"
                                    class="w-full px-4 py-2 border rounded-md focus:outline-none"
                                ></textarea>
                            </div>

                            <div>
                                <label class="block text-gray-700 font-semibold mb-2">Archivo PDF</label>
                                <input
                                    @change="handleFileChange"
                                    type="file"
                                    accept="application/pdf"
                                    required
                                    class="w-full px-4 py-2 border rounded-md focus:outline-none"
                                />
                                <div v-if="form.errors.pdf" class="text-red-500 text-sm mt-1">{{ form.errors.pdf }}</div>
                            </div>


                            <!-- Campo para URL de Destino -->
                            <div>
                                <label class="block text-gray-700 font-semibold mb-2">URL de Destino</label>
                                <input
                                    v-model="form.target_url"
                                    type="url"
                                    required
                                    class="w-full px-4 py-2 border rounded-md focus:outline-none"
                                />
                                <div v-if="form.errors.target_url" class="text-red-500 text-sm mt-1">{{ form.errors.target_url }}</div>
                            </div>


                            <div class="flex justify-end">
                                <button
                                    type="submit"
                                    :class="{ 'opacity-50 cursor-not-allowed': form.processing }"
                                    :disabled="form.processing"
                                    class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-700 transition"
                                >
                                    Crear Campaña
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>

<style scoped>
    input[type="text"],
    textarea,
    input[type="file"] {
        width: 100%;
        padding: 0.5rem;
        border-radius: 0.375rem;
        border: 1px solid #e5e7eb;
        margin-top: 0.25rem;
    }

    input[type="text"]:focus,
    textarea:focus,
    input[type="file"]:focus {
        border-color: #3b82f6;
        outline: none;
    }
</style>
