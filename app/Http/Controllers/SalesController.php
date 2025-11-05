<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;

use Inertia\Inertia;

class SalesController extends Controller
{
    public function index(Request $request)
    {
        // Obtener el término de búsqueda desde la solicitud
        $search = $request->input('search');
    
        // Preparar la consulta base
        $query = Order::with(['flipbooks', 'subscriptionPlans'])->latest();
    
        // Aplicar el filtro si hay un término de búsqueda
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('id', 'like', "%{$search}%")
                  ->orWhere('paypal_order_id', 'like', "%{$search}%")
                  ->orWhereHas('flipbooks', function ($q2) use ($search) {
                      $q2->where('title', 'like', "%{$search}%");
                  })
                  ->orWhereHas('subscriptionPlans', function ($q2) use ($search) {
                      $q2->where('name', 'like', "%{$search}%");
                  });
            });
        }
    
        // Paginación con preservación de la cadena de consulta
        $orders = $query->paginate(10)->withQueryString();
    
        // Preparar los datos para la gráfica
        $salesByMonth = Order::selectRaw('DATE_FORMAT(created_at, "%Y-%m") as month, SUM(total_paid) as total')
            ->groupBy('month')
            ->orderBy('month')
            ->pluck('total', 'month')
            ->toArray();
    
        return Inertia::render('Admin/Sales/Index', [
            'orders' => $orders,
            'salesByMonth' => $salesByMonth,
            'filters' => [
                'search' => $search,
            ],
        ]);
    }
    
    
    
    
    
    // Devuelve estadísticas de ventas
    public function getStats()
    {
        // Total de ingresos
        $totalRevenue = Order::sum('total_paid');
    
        // Total de ventas
        $totalSales = Order::count();
    
        // Ventas por mes
        $salesByMonth = Order::selectRaw('DATE_FORMAT(created_at, "%Y-%m") as month, SUM(total_paid) as total')
            ->groupBy('month')
            ->orderBy('month')
            ->pluck('total', 'month');
    
        // Enviar las estadísticas a la vista
        return response()->json([
            'totalRevenue' => $totalRevenue,
            'totalSales' => $totalSales,
            'salesByMonth' => $salesByMonth,
        ]);
    }
    
}
