<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Publication;

class CategoryController extends Controller
{
    /**
     * Listar solo categorías de la publicación actual
     */
    public function index(Request $request)
    {
        // 1️⃣ Traer todas las publicaciones para el filtro
        $publications = Publication::all(['id','name']);

        // 2️⃣ Leer el filtro (puede ser null)
        $pubId = $request->input('publication_id', null);

        // 3️⃣ Armar la query
        $query = Category::with('publication');
        if ($pubId) {
            $query->where('publication_id', $pubId);
        }

        // 4️⃣ Obtener categorías
        $categories = $query->get();

        // 5️⃣ Renderizar con Inertia
        return Inertia::render('Admin/Categories/Index', [
            'publications'          => $publications,
            'initialCategories'     => $categories,
            'selectedPublicationId' => $pubId,
        ]);
    }

    
    /**
     * Formulario para crear nueva categoría
     */
    public function create() {
        return Inertia::render('Admin/Categories/Create', [
            'publications' => Publication::all(['id','name'])
        ]);
    }


    /**
     * Guardar una nueva categoría (asociada a la publicación activa)
     */
    public function store(Request $request)
    {
        $request->validate([
            'name'           => 'required|string|max:255',
            'publication_id' => 'nullable|exists:publications,id',
        ]);

        // ‼️ 1. si el formulario trae publication_id úsalo;
        //    2. de lo contrario usa la publicación activa (si existe);
        //    3. si no hay ninguna, deja null
        $publicationId = $request->filled('publication_id')
            ? $request->publication_id
            : (publication()?->id);

        Category::create([
            'name'            => $request->name,
            'publication_id'  => $publicationId,
        ]);

        return redirect()
            ->route('admin.categories.index')
            ->with('success', 'Categoría creada exitosamente.');
    }



    /**
     * Formulario de edición
     */
    public function edit(Category $category) {
        $category->load('publication'); // Asegura la relación cargada

        return Inertia::render('Admin/Categories/Edit', [
            'category'     => $category,
            'publications' => Publication::all(['id','name'])
        ]);
    }



    /**
     * Actualizar categoría (no permitir cambiar de publicación desde el admin normal)
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'publication_id' => 'required|exists:publications,id',
        ]);

        $category = Category::findOrFail($id);
        $category->update([
            'name' => $request->name,
            'publication_id' => $request->publication_id,
        ]);

        return redirect()->route('admin.categories.index')->with('success', 'Categoría actualizada exitosamente.');
    }



    /**
     * Eliminar categoría
     */
    public function destroy($id)
    {
        $category = Category::findOrFail($id);
        $category->delete();

        return redirect()->route('admin.categories.index')->with('success', 'Categoría eliminada exitosamente.');
    }
}
