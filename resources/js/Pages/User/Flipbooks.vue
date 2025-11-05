<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';  // Importa Link para gestionar enlaces en Inertia
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Revistas" />

        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">Revistas Compradas</h2>
        </template>

        <div class="py-5">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
                <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                    <div class="p-3 text-gray-900">
                        <h2 class="text-xl font-bold mb-1 text-gray-700">Mis Revistas</h2>
                    </div>
                </div>

                <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg p-4 mt-5">
                    <div v-if="purchasedFlipbooks.length > 0" class="grid grid-cols-1 md:grid-cols-3 gap-8 mt-8">
                        <div v-for="flipbook in purchasedFlipbooks" :key="flipbook.id" class="bg-white shadow-lg rounded-lg p-4">
                            <img :src="`/storage/${flipbook.cover_image}`" alt="Cover Image" class="w-full h-auto object-cover rounded shadow-lg" />
                            <h3 class="text-xl font-bold mt-4">{{ flipbook.title }}</h3>
                            <p class="mt-2">{{ flipbook.description }}</p>

                            <a :href="`/user-flipbooks/viewer/${flipbook.id}`" target="_blank" class="block mt-4 text-blue-500">
                                Ver Revista Electrónica
                            </a>
                        </div>
                    </div>
                    <div v-else>
                        <p class="text-gray-700">Aún no tienes Flipbooks.</p>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>


<script>
import { Inertia } from '@inertiajs/inertia'; // Importamos Inertia para las solicitudes

export default {
    props: {
        purchasedFlipbooks: Array, // Aquí recibimos los flipbooks comprados
    },
    methods: {
        fetchPurchasedFlipbooks(page = 1) {
            Inertia.get(`/flipbooks?page=${page}`, {}, {
                preserveState: true,
                preserveScroll: true,
            });
        },
    },
};
</script>
