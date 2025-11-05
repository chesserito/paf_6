<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';
import { Inertia } from '@inertiajs/inertia';

const { props } = usePage();
const campaigns = ref(props.campaigns || []);

function totalDownloads(campaign) {
    return campaign.pdfs.reduce((sum, pdf) => sum + pdf.download_count, 0);
}

// Función para eliminar campaña sin Ziggy
function deleteCampaign(campaignId) {
    const deleteUrl = `/admin/publicidad/${campaignId}`; // URL directa para eliminación

    if (confirm('¿Estás seguro de que deseas eliminar esta campaña? Esta acción no se puede deshacer.')) {
        Inertia.delete(deleteUrl, {
            onSuccess: () => {
                console.log(`Campaña ${campaignId} eliminada exitosamente.`);
            },
            onError: (errors) => {
                console.error(`Error al eliminar la campaña ${campaignId}:`, errors);
            }
        });
    }
}
</script>

<template>
    <Head title="Gestión de Campañas Publicitarias" />

    <AdminLayout>
        <template #header>
            <h1 class="text-2xl font-bold mb-4">Gestión de Campañas Publicitarias</h1>
        </template>

        <div class="py-5">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
                <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                    <div class="grid grid-cols-2">
                        <div class="flex p-3 text-gray-900">
                            <h2 class="text-xl font-bold mb-1 text-gray-700">Campañas Publicitarias</h2>
                        </div>
                        <div class="flex justify-end">
                            <Link href="/admin/publicidad/create" class="bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-4 rounded m-2">
                                Crear Nueva Campaña
                            </Link>
                        </div>
                    </div>
                </div>

                <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg mt-5">
                    <div class="p-6 text-gray-900">
                        <!-- Tabla de campañas -->
                        <table v-if="campaigns.length > 0" class="table-auto w-full bg-white shadow-lg rounded-lg">
                            <thead>
                                <tr>
                                    <th class="px-4 py-2 text-left">Nombre de Campaña</th>
                                    <th class="px-4 py-2 text-left">Descargas</th>
                                    <th class="px-4 py-2 text-left">Clics</th>
                                    <th class="px-4 py-2 text-left">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="campaign in campaigns" :key="campaign.id">
                                    <td>{{ campaign.name }}</td>
                                    <td>{{ totalDownloads(campaign) }}</td>
                                    <td>{{ campaign.clicks_count }}</td>
                                    <td>
                                        <Link :href="`/admin/publicidad/${campaign.id}`" class="text-blue-500 hover:underline">Ver Detalles</Link>
                                        <button
                                            @click="deleteCampaign(campaign.id)"
                                            class="text-red-500 hover:underline ml-4"
                                        >
                                            Eliminar
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>

                        <!-- Mensaje cuando no hay campañas disponibles -->
                        <div v-else class="py-4 text-center">
                            <p>No hay campañas disponibles.</p>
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
    tbody tr:hover {
        background-color: #f1f5f9;
    }
</style>
