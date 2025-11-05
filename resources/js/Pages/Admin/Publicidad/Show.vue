<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ref, computed } from 'vue';

// Accedemos a los props proporcionados por Inertia
const { props } = usePage();
const campaign = ref(props.campaign);

// Generamos directamente el enlace de seguimiento
const trackingLink = ref(`/track-click/${campaign.value.id}`);

// Calculamos el total de descargas sumando el campo `download_count` de cada PDF
const totalDownloads = computed(() => 
    campaign.value.pdfs.reduce((sum, pdf) => sum + pdf.download_count, 0)
);
</script>

<template>
    <Head title="Detalles de la Campaña Publicitaria" />

    <AdminLayout>
        <template #header>
            <h1 class="text-2xl font-bold mb-4">Detalles de la Campaña Publicitaria</h1>
        </template>

        <div class="py-5">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
                <!-- Información de la campaña -->
                <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                    <div class="p-6 text-gray-900">
                        <h2 class="text-xl font-semibold mb-2 text-gray-700">{{ campaign.name }}</h2>
                        <p class="mb-4">{{ campaign.description }}</p>

                        <div class="grid grid-cols-2 gap-4 mb-6">
                            <div>
                                <p><strong>Total de Descargas:</strong> {{ totalDownloads }}</p>
                            </div>
                            <div>
                                <p><strong>Total de Clics:</strong> {{ campaign.clicks_count }}</p>
                            </div>
                        </div>

                        <!-- Enlace de seguimiento -->
                        <div class="mt-6">
                            <h3 class="text-lg font-semibold text-gray-700">Enlace de Seguimiento</h3>
                            <p class="mt-2">
                                Copia y pega este enlace en tu PDF para rastrear los clics:
                            </p>
                            <pre class="bg-gray-100 p-2 rounded">{{ trackingLink }}</pre>
                        </div>

                        <!-- PDFs de la campaña -->
                        <div class="mt-6">
                            <h3 class="text-lg font-semibold text-gray-700">Documentos PDF</h3>
                            <table v-if="campaign.pdfs.length > 0" class="table-auto w-full mt-3 bg-white shadow-lg rounded-lg">
                                <thead>
                                    <tr>
                                        <th class="px-4 py-2 text-left">Nombre del Archivo</th>
                                        <th class="px-4 py-2 text-left">Descargas</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="pdf in campaign.pdfs" :key="pdf.id">
                                        <td>
                                            <a :href="`/descargar/publicidad/${pdf.filename}`" class="text-blue-500 hover:underline">{{ pdf.original_filename }}</a>
                                        </td>
                                        <td>{{ pdf.download_count }}</td>
                                    </tr>
                                </tbody>
                            </table>
                            <p v-else class="py-4 text-center text-gray-500">No hay archivos PDF disponibles para esta campaña.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>

<style scoped>
.table-auto {
    width: 100%;
    border-collapse: collapse;
}
th, td {
    border: 1px solid #ddd;
    padding: 8px;
}
th {
    background-color: #f3f3f3;
}
</style>
