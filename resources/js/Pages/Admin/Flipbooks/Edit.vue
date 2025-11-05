<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { useForm } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import { Inertia } from '@inertiajs/inertia';
import Textarea from '@/Components/Textarea.vue' 

const props = defineProps({
  flipbook: Object,
  publications: Array,
  categories_by_publication: Object,
});

const form = useForm({
  title: props.flipbook.title || '',
  description: props.flipbook.description || '',
  technical_info: props.flipbook.technical_info || '',
  price: props.flipbook.price || 0,
  publication_id: props.flipbook.publication_id || '',
  category_id: props.flipbook.category_id || '',
  file: null,
  cover_image: null,
  demo: null,
  exe_pc: null,
  exe_usb: null,
});

const availableCategories = ref(
  props.categories_by_publication[form.publication_id] || []
);

watch(() => form.publication_id, (pubId) => {
  availableCategories.value = props.categories_by_publication[pubId] || [];
  if (!availableCategories.value.some(cat => cat.id === form.category_id)) {
    form.category_id = '';
  }
});

const onFileChange      = e => form.file        = e.target.files[0];
const onCoverImageChange= e => form.cover_image  = e.target.files[0];
const onDemoFileChange  = e => form.demo        = e.target.files[0];
const onExePcChange     = e => form.exe_pc      = e.target.files[0];
const onExeUsbChange    = e => form.exe_usb     = e.target.files[0];

const updateFlipbook = () => {
  const data = new FormData();
  ['title','description','technical_info','price','publication_id','category_id'].forEach(key => {
    data.append(key, form[key]);
  });
  if (form.file)        data.append('file', form.file);
  if (form.cover_image) data.append('cover_image', form.cover_image);
  if (form.demo)        data.append('demo', form.demo);
  if (form.exe_pc)      data.append('exe_pc', form.exe_pc);
  if (form.exe_usb)     data.append('exe_usb', form.exe_usb);
  data.append('_method', 'PUT');

  console.log(data.get('technical_info'));

  Inertia.post(`/admin/flipbooks/${props.flipbook.id}`, data, {
    preserveScroll: true,
    onSuccess: () => {
      form.reset();
      Inertia.visit('/admin/flipbooks');
    },
    onError: () => window.scrollTo({ top: 0, behavior: 'smooth' }),
  });
};
</script>

<template>
  <Head title="Editar Flipbook" />
  <AdminLayout>
    <template #header>
      <h1 class="text-2xl font-bold mb-4">Editar Flipbook</h1>
    </template>

    <div class="py-5">
      <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
        <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
          <div class="grid grid-cols-2">
            <div class="flex p-3 text-gray-900">
              <h2 class="text-xl font-bold text-gray-700">Editar Flipbook</h2>
            </div>
            <div class="flex justify-end">
              <Link href="/admin/flipbooks" class="custom-button-back">Regresar</Link>
            </div>
          </div>
        </div>

        <div class="mt-5 overflow-hidden bg-white shadow-sm sm:rounded-lg">
          <div class="p-6">
            <form @submit.prevent="updateFlipbook" enctype="multipart/form-data" class="space-y-6">
              
              <!-- Publicación -->
              <div>
                <label class="block text-gray-700 mb-1">Publicación</label>
                <select v-model="form.publication_id" :class="{'border-red-600': form.errors.publication_id}" required
                  class="w-full px-4 py-2 border rounded-md focus:outline-none">
                  <option value="" disabled>Selecciona una publicación</option>
                  <option v-for="pub in props.publications" :key="pub.id" :value="pub.id">{{ pub.name }}</option>
                </select>
                <p v-if="form.errors.publication_id" class="mt-1 text-sm text-red-600">{{ form.errors.publication_id }}</p>
              </div>

              <!-- Categoría -->
              <div>
                <label class="block text-gray-700 mb-1">Categoría</label>
                <select v-model="form.category_id" :disabled="!form.publication_id"
                  :class="{'border-red-600': form.errors.category_id}" required
                  class="w-full px-4 py-2 border rounded-md focus:outline-none">
                  <option value="" disabled>Selecciona una categoría</option>
                  <option v-for="cat in availableCategories" :key="cat.id" :value="cat.id">{{ cat.name }}</option>
                </select>
                <p v-if="form.errors.category_id" class="mt-1 text-sm text-red-600">{{ form.errors.category_id }}</p>
              </div>

              <!-- Título -->
              <div>
                <label class="block text-gray-700 mb-1">Título</label>
                <input v-model="form.title" type="text" required
                  :class="{'border-red-600': form.errors.title}"
                  class="w-full px-4 py-2 border rounded-md focus:outline-none" />
                <p v-if="form.errors.title" class="mt-1 text-sm text-red-600">{{ form.errors.title }}</p>
              </div>

              <!-- Descripción -->
              <div>
                <label class="block text-gray-700 mb-1">Descripción</label>
                <textarea v-model="form.description" rows="4" required
                  :class="{'border-red-600': form.errors.description}"
                  class="w-full px-4 py-2 border rounded-md focus:outline-none"></textarea>
                <p v-if="form.errors.description" class="mt-1 text-sm text-red-600">{{ form.errors.description }}</p>
              </div>

              <!-- Ficha técnica -->
              <Textarea
                name="technical_info"
                label="Ficha técnica (opcional)"
                v-model="form.technical_info"
                placeholder="Ej: Autor, formato, idioma, páginas, ISBN..."
                :error="form.errors.technical_info"
                rows="6"
              />

              <!-- Precio -->
              <div>
                <label class="block text-gray-700 mb-1">Precio</label>
                <input v-model="form.price" type="number" required
                  :class="{'border-red-600': form.errors.price}"
                  class="w-full px-4 py-2 border rounded-md focus:outline-none" />
                <p v-if="form.errors.price" class="mt-1 text-sm text-red-600">{{ form.errors.price }}</p>
              </div>

              <!-- Flipbook -->
              <div>
                <label class="block text-gray-700 mb-1">Flipbook Actual</label>
                <a :href="`/storage/${props.flipbook.file_path}`" target="_blank"
                  class="text-blue-500 hover:underline">Ver PDF</a>
              </div>
              <div>
                <label class="block text-gray-700 mb-1">Nuevo PDF (opcional)</label>
                <input @change="onFileChange" type="file" accept=".pdf"
                  class="w-full px-4 py-2 border rounded-md focus:outline-none" />
              </div>

              <!-- Portada -->
              <div>
                <label class="block text-gray-700 mb-1">Portada Actual</label>
                <img :src="`/storage/${props.flipbook.cover_image}`" alt="Portada" class="w-32 h-32 rounded object-cover" />
              </div>
              <div>
                <label class="block text-gray-700 mb-1">Nueva Portada (opcional)</label>
                <input @change="onCoverImageChange" type="file" accept="image/*"
                  class="w-full px-4 py-2 border rounded-md focus:outline-none" />
              </div>

              <!-- Demo -->
              <div>
                <label class="block text-gray-700 mb-1">Demo Actual</label>
                <a :href="`/storage/${props.flipbook.demo_path}`" target="_blank"
                  class="text-blue-500 hover:underline">Ver Demo</a>
              </div>
              <div>
                <label class="block text-gray-700 mb-1">Nuevo Demo (opcional)</label>
                <input @change="onDemoFileChange" type="file" accept=".pdf"
                  class="w-full px-4 py-2 border rounded-md focus:outline-none" />
              </div>

              <!-- Ejecutables -->
              <div>
                <label class="block text-gray-700 mb-1">Ejecutable PC</label>
                <div v-if="props.flipbook.exe_pc_path">
                  <a :href="`/storage/${props.flipbook.exe_pc_path}`" target="_blank"
                    class="text-blue-500 hover:underline">Descargar</a>
                </div>
                <input @change="onExePcChange" type="file" accept=".exe"
                  class="w-full px-4 py-2 border rounded-md focus:outline-none" />
              </div>

              <div>
                <label class="block text-gray-700 mb-1">Ejecutable USB</label>
                <div v-if="props.flipbook.exe_usb_path">
                  <a :href="`/storage/${props.flipbook.exe_usb_path}`" target="_blank"
                    class="text-blue-500 hover:underline">Descargar</a>
                </div>
                <input @change="onExeUsbChange" type="file" accept=".exe"
                  class="w-full px-4 py-2 border rounded-md focus:outline-none" />
              </div>

              <button type="submit"
                class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-700">
                Guardar Cambios
              </button>
            </form>
          </div>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>


<style scoped>
form div {
  margin-bottom: 15px;
}
.custom-button-back {
  display: block;
  width: 300px;
  background-color: #1d4ed8;
  color: #ffffff;
  font-weight: bold;
  text-align: center;
  padding: 0.5rem 1rem;
  border-radius: 0.5rem;
  margin: 0.5rem;
  text-decoration: none;
  transition: background-color 0.3s ease;
  width: auto;
}
.custom-button-back:hover {
  background-color: #3b82f6;
  text-decoration: none;
  color: #ffffff;
}
</style>
