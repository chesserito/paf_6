<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Flipbook;
use App\Models\Category;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth; 
use App\Models\Carrito;

class StoreController extends Controller
{
    public function index()
    {
        // Trae todas las publicaciones activas sin filtrar por subdominio o contexto
        $publications = \App\Models\Publication::where('active', true)->get();

        // Por cada publicación trae el flipbook más reciente
        $publications = $publications->map(function ($publication) {
            $latestFlipbook = Flipbook::where('publication_id', $publication->id)
                                ->orderByDesc('created_at')
                                ->first();

            return [
                'id' => $publication->id,
                'name' => $publication->name,
                'subdomain' => $publication->subdomain,
                'latest_flipbook' => $latestFlipbook ? [
                    'id' => $latestFlipbook->id,
                    'title' => $latestFlipbook->title,
                    'cover_image' => $latestFlipbook->cover_image,
                ] : null,
            ];
        });

        return Inertia::render('Store/IndividualProduct', [
            'publications' => $publications,
        ]);
}



    //va de la mano con el método index
    public function showPublicationFlipbooks($publicationId)
    {
        $publication = \App\Models\Publication::findOrFail($publicationId);

        // Cargar flipbooks de esta publicación
        $flipbooks = Flipbook::where('publication_id', $publicationId)
            ->select('id', 'title', 'description', 'cover_image', 'price')
            ->orderBy('created_at', 'desc')
            ->paginate(9); // Pagina si quieres

        return Inertia::render('Store/IndividualProduct', [
            'publication' => [
                'id' => $publication->id,
                'name' => $publication->name,
                'subdomain' => $publication->subdomain,
            ],
            'flipbooks' => $flipbooks,
        ]);
    }


    
public function getFlipbooksStore(Request $request)
{
    $publicationId = $request->input('publication_id');

    $query = Flipbook::query();

    if ($publicationId) {
        $query->where('publication_id', $publicationId);
    }

    if ($year = $request->input('year')) {
        $query->whereYear('created_at', $year);
    }
    if ($keyword = $request->input('keyword')) {
        $query->where('description', 'like', "%{$keyword}%");
    }
    if ($edition = $request->input('edition')) {
        $query->where('title', 'like', "%{$edition}%");
    }

    $flipbooks = $query->orderByDesc('created_at')->paginate(6);

    $user = $request->user();
    $cartItemCount = $user ? Carrito::where('user_id', $user->id)->sum('quantity') : 0;

    // Cargar publicaciones activas con el último flipbook para mostrar al inicio
    $publications = \App\Models\Publication::where('active', true)
        ->with(['flipbooks' => function ($q) {
            $q->orderByDesc('created_at')->limit(1);
        }])->get()
        ->map(function ($pub) {
            $pub->latest_flipbook = $pub->flipbooks->first();
            unset($pub->flipbooks);
            return $pub;
        });

    return Inertia::render('User/Tienda', [
        'publications' => $publications,
        'flipbooks' => $flipbooks,
        'cartItemCount' => $cartItemCount,
        'selectedPublicationId' => $publicationId,
    ]);
}



    
    // Carga los flipbooks en venta
    public function fetchFlipbooks()
    {
        // Log::info('Método fetchFlipbooks del StoreController llamado.');

        // Cargar los flipbooks disponibles para la tienda
        $flipbooks = Flipbook::whereNull('demo_path')->get(); // Excluyendo los demos
    
        // Retornar una respuesta Inertia
        return Inertia::render('Store/Index', [
            'flipbooks' => $flipbooks
        ]);
    }

    public function showFlipbook($id)
    {
        // Cargar el flipbook por su ID
        $flipbook = Flipbook::findOrFail($id); // Asegúrate de manejar el caso de no encontrar el flipbook

        // Retornar una respuesta de Inertia con los detalles del flipbook
        return Inertia::render('Store/Index', [
            'flipbook' => $flipbook,
            'id' => $flipbook->id,
        ]);
    }

    // Añadir el constructor para aplicar el middleware de autenticación
    public function __construct()
    {
        //
    }

    // Obtener las categorías con sus flipbooks
    public function getCategoriesWithFlipbooks()
    {
        $categories = Category::with('flipbooks')->get();
        return response()->json($categories);
    }

    // Obtener flipbooks de una categoría específica
    public function getFlipbooksByCategory($id)
    {
        $category = Category::find($id);
        if (!$category) {
            return response()->json(['error' => 'Categoría no encontrada'], 404);
        }

        $flipbooks = Flipbook::where('category_id', $id)
                             ->where('name', '!=', 'demo') // Excluir la categoría 'demo'
                             ->get();

        return response()->json(['flipbooks' => $flipbooks, 'category' => $category]);
    }

    // Obtener las métricas de ventas
    public function salesMetrics()
    {
        $salesToday = DB::table('orders')
                        ->whereDate('purchased_at', '=', now()->toDateString())
                        ->count();
    
        $salesYesterday = DB::table('orders')
                            ->whereDate('orders_at', '=', Carbon::yesterday()->toDateString())
                            ->count();
    
        $percentageIncrease = $salesYesterday > 0 ? (($salesToday - $salesYesterday) / $salesYesterday) * 100 : 0;
        $percentageIncrease = round($percentageIncrease, 2);
    
        return response()->json([
            'salesToday' => $salesToday,
            'percentageIncrease' => $percentageIncrease
        ]);
    }

    // Mostrar el dashboard con las métricas de ventas
    public function showDashboard()
    {
        $metrics = $this->salesMetrics()->getData();
        return response()->json([
            'salesToday' => $metrics->salesToday,
            'percentageIncrease' => $metrics->percentageIncrease
        ]);
    }

    // POR ELIMINAR
    public function getFlipbooksStoreHome(Request $request)
    {
        $publication = publication(); // ← 🔥 clave: publicación activa según subdominio

        // Obtener filtros de búsqueda
        $searchYear    = $request->input('year');
        $searchKeyword = $request->input('keyword');
        $searchEdition = $request->input('edition');

        // Base query: solo los flipbooks de esta publicación
        $query = Flipbook::select('id', 'title', 'description', 'cover_image', 'price', 'created_at')
            ->where('publication_id', $publication->id) // ← 🔥 aquí filtra por subdominio
            ->orderBy('created_at', 'desc');

        // Aplicar filtros si se reciben
        if ($searchYear) {
            $query->whereYear('created_at', $searchYear);
        }
        if ($searchKeyword) {
            $query->where('description', 'like', "%{$searchKeyword}%");
        }
        if ($searchEdition) {
            $query->where('title', 'like', "%{$searchEdition}%");
        }

        $flipbooks = $query->paginate(6);

        $user = $request->user();
        $cartItemCount = 0;
        if ($user) {
            $cartItemCount = Carrito::where('user_id', $user->id)->sum('quantity');
        }

        return Inertia::render('TiendaHome', [
            'flipbooks'     => $flipbooks,
            'cartItemCount' => $cartItemCount
        ]);
    }

}
