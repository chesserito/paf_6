<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head } from '@inertiajs/vue3';
</script>

<template>
    <Head title="Panel de Control - Admin" />

    <AdminLayout>
        <template #header>
            <!-- Aquí puedes agregar un título si lo deseas -->
        </template>

        <div class="py-5">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
                <div
                    class="overflow-hidden bg-white shadow-sm sm:rounded-lg"
                >
                    <div class="p-6 text-gray-900">
                        ¡Bienvenido Administrador {{ $page.props.auth.user.name }}! Utilice los menús que aparecen en la parte superior.
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
