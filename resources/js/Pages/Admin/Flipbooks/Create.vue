<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import { ref, watch } from 'vue'
import Textarea from '@/Components/Textarea.vue' 

const props = defineProps({
  publications: Array,
  categories_by_publication: Object
})

const form = useForm({
  title: '',
  description: '',
  technical_info: '',
  price: 0,
  publication_id: '',
  category_id: '',
  file: null,
  cover_image: null,
  demo: null,
})

const isDemo = ref(false)
const availableCategories = ref([])

watch(() => form.publication_id, pubId => {
  availableCategories.value = props.categories_by_publication[pubId] || []
  form.category_id = ''
})

const onFileChange       = e => form.file        = e.target.files[0]
const onCoverImageChange = e => form.cover_image  = e.target.files[0]
const onDemoFileChange   = e => form.demo        = e.target.files[0]

const checkCategory = () => {
  const sel = availableCategories.value.find(c => c.id === form.category_id)
  isDemo.value = sel?.name.toLowerCase().includes('demo')
}

const createFlipbook = () => {
  form.post('/admin/flipbooks', {
    preserveScroll: true,
    onSuccess: () => form.reset(),
    onError:   () => window.scrollTo({ top: 0, behavior: 'smooth' }),
  })
}
</script>

<template>
  <Head title="Crear Flipbook" />

  <AdminLayout>
    <template #header>
      <h1 class="text-2xl font-bold mb-4">Crear Flipbook</h1>
    </template>

    <div class="py-5">
      <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
        <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
          <div class="grid grid-cols-2">
            <div class="flex p-3 text-gray-900">
              <h2 class="text-xl font-bold text-gray-700">Crear Flipbook</h2>
            </div>
            <div class="flex justify-end">
              <Link href="/admin/flipbooks" class="custom-button-back">
                Regresar a Flipbooks
              </Link>
            </div>
          </div>
        </div>

        <div class="mt-5 overflow-hidden bg-white shadow-sm sm:rounded-lg">
          <div class="p-6 text-gray-900">
            <form @submit.prevent="createFlipbook" class="space-y-6">
              <!-- Publicación -->
              <div>
                <label class="block mb-1 text-gray-700">Publicación</label>
                <select v-model="form.publication_id" required class="w-full px-4 py-2 border rounded-md">
                  <option value="" disabled>Selecciona una publicación</option>
                  <option v-for="pub in props.publications" :key="pub.id" :value="pub.id">
                    {{ pub.name }}
                  </option>
                </select>
              </div>

              <!-- Categoría -->
              <div>
                <label class="block mb-1 text-gray-700">Categoría</label>
                <select
                  v-model="form.category_id"
                  @change="checkCategory"
                  :disabled="!form.publication_id"
                  required
                  class="w-full px-4 py-2 border rounded-md"
                >
                  <option value="" disabled>Selecciona una categoría</option>
                  <option v-for="cat in availableCategories" :key="cat.id" :value="cat.id">
                    {{ cat.name }}
                  </option>
                </select>
              </div>

              <!-- Título -->
              <div>
                <label class="block mb-1 text-gray-700">Título</label>
                <input
                  v-model="form.title"
                  type="text"
                  required
                  class="w-full px-4 py-2 border rounded-md"
                />
              </div>

              <!-- Descripción -->
              <div>
                <label class="block mb-1 text-gray-700">Descripción</label>
                <textarea
                  v-model="form.description"
                  required
                  class="w-full px-4 py-2 border rounded-md"
                  rows="4"
                ></textarea>
              </div>

              <!-- Ficha técnica -->
              <Textarea
                name="technical_info"
                label="Ficha técnica (opcional)"
                v-model="form.technical_info"
                placeholder="Ej: Autor, formato, idioma, páginas, ISBN..."
                rows="6"
                :error="form.errors.technical_info"
              />

              <!-- Precio -->
              <div>
                <label class="block mb-1 text-gray-700">Precio</label>
                <input
                  v-model="form.price"
                  type="number"
                  :disabled="isDemo"
                  required
                  class="w-full px-4 py-2 border rounded-md"
                />
              </div>

              <!-- Archivos -->
              <div>
                <label class="block mb-1 text-gray-700">Flipbook de producción (PDF)</label>
                <input @change="onFileChange" type="file" accept=".pdf" required class="w-full" />
              </div>
              <div>
                <label class="block mb-1 text-gray-700">Portada</label>
                <input @change="onCoverImageChange" type="file" accept="image/*" required class="w-full" />
              </div>
              <div>
                <label class="block mb-1 text-gray-700">Flipbook Demo (PDF)</label>
                <input @change="onDemoFileChange" type="file" accept=".pdf" required class="w-full" />
              </div>

              <div>
                <button
                  type="submit"
                  class="w-full px-4 py-2 font-bold text-white bg-blue-600 rounded hover:bg-blue-700"
                >
                  Crear Flipbook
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
