<?php

namespace App\Http\Controllers;

use App\Models\Flipbook;
use Illuminate\Http\Request;
use Inertia\Inertia;

class TiendaController extends Controller
{
    /**
     * Muestra el listado de flipbooks filtrados por publicación
     */
    public function index(Request $request)
    {
        $publication = publication();

        $query = Flipbook::query()
            ->where('publication_id', $publication->id)
            ->latest();

        // Filtros opcionales
        if ($request->filled('year')) {
            $query->whereYear('created_at', $request->year);
        }
        if ($request->filled('keyword')) {
            $query->where('description', 'LIKE', '%' . $request->keyword . '%');
        }
        if ($request->filled('edition')) {
            $query->where('title', 'LIKE', '%' . $request->edition . '%');
        }

        $flipbooks = $query->paginate(12)->withQueryString();

        return Inertia::render('TiendaHome', [
            'flipbooks' => $flipbooks,
            'cartItemCount' => session('cartItemCount', 0),
        ]);
    }

    /**
     * Muestra el detalle de un flipbook
     */
    public function show(Flipbook $flipbook)
    {
        $flipbook->load('publication');

        return Inertia::render('Tienda/FlipbookDetail', [
            'flipbook' => $flipbook,
            'csrf_token' => csrf_token(),
        ]);
    }

    public function publicIndex(Request $request)
    {
        // 1️⃣ Detectar la publicación activa (por subdominio) o la default.
        $publication = publication() ?? \App\Models\Publication::where('is_default', true)->first();

        // 2️⃣ Base query: solo flipbooks de esa publicación, ordenados del más nuevo al más viejo.
        $query = \App\Models\Flipbook::query()
            ->where('publication_id', $publication->id)
            ->latest();

        /* 3️⃣ Filtros opcionales que vienen del <form> en TiendaHome.vue */
        if ($request->filled('year')) {
            $query->whereYear('created_at', $request->year);
        }

        if ($request->filled('keyword')) {
            $query->where(function ($q) use ($request) {
                $keyword = $request->keyword;
                $q->where('title', 'LIKE', "%{$keyword}%")
                ->orWhere('description', 'LIKE', "%{$keyword}%");
            });
        }

        if ($request->filled('edition')) {
            $query->where('title', 'LIKE', "%{$request->edition}%");
        }

        // 4️⃣ Selecciona solo los campos necesarios y pagina (9 por página).
        $flipbooks = $query->select('id', 'title', 'slug', 'description', 'price', 'cover_image')
                        ->paginate(9)
                        ->withQueryString(); // mantiene filtros en la paginación

        // 5️⃣ Renderiza la vista pública (sin necesidad de sesión)
        return Inertia::render('TiendaHome', [
            'flipbooks' => $flipbooks,
        ]);
    }

    // Muestra el detalle público sin compra
    public function publicShow(Flipbook $flipbook)
    {
        $flipbook->load('publication');

        return Inertia::render('Tienda/FlipbookDetail', [
            'flipbook' => $flipbook,
            'csrf_token' => csrf_token(),
        ]);
    }

}
