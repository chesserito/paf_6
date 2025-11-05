<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Carrito;
use App\Models\Flipbook;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class CarritoController extends Controller
{
    // Método para mostrar el carrito
    public function index()
    {
        $userId = Auth::id();
        $publicationId = publication()?->id;

        $cartItems = Carrito::with(['purchasable' => function ($query) {
            $query->select('id', 'title', 'cover_image', 'price');
        }])
        ->where('user_id', $userId)
        ->where('publication_id', $publicationId)
        ->get();

        $totalPrice = $cartItems->sum(function ($item) {
            return $item->purchasable->price * $item->quantity;
        });

        return Inertia::render('Cart/Index', [
            'cartItems' => $cartItems,
            'totalPrice' => $totalPrice,
        ]);
    }


    // Obtener los ítems del carrito en formato JSON para otros usos
    public function getCartItems(Request $request)
    {
        $userId = Auth::id();
    
        $cartItems = Carrito::with(['purchasable' => function ($query) {
            $query->select('id', 'title', 'cover_image', 'price');
        }])
        ->where('user_id', $userId)
        ->get();
    
        $totalPrice = $cartItems->sum(function ($item) {
            return $item->purchasable->price * $item->quantity;
        });
    
        // Si es una solicitud AJAX o JSON, devolver JSON
        if ($request->wantsJson()) {
            return response()->json([
                'cartItems' => $cartItems,
                'totalPrice' => $totalPrice,
            ]);
        }
    
        // Si es una solicitud Inertia, renderizar la vista con Inertia
        return Inertia::render('User/Tienda', [
            'cartItems' => $cartItems,
            'totalPrice' => $totalPrice,
        ]);
    }

    // Agregar un ítem al carrito
    public function add(Request $request, $id)
    {
        try {
            $flipbook = Flipbook::forCurrentPublication()->findOrFail($id);

            $userId = Auth::id(); 
            $publicationId = publication()?->id;

            // Verifica si ya existe en el carrito para esta publicación
            $carritoItem = Carrito::where('user_id', $userId)
                ->where('purchasable_id', $flipbook->id)
                ->where('publication_id', $publicationId)
                ->first();

            if ($carritoItem) {
                return redirect()->back()->with('message', 'El ítem ya está en el carrito');
            }

            Carrito::create([
                'user_id' => $userId,
                'publication_id' => $publicationId,
                'purchasable_id' => $flipbook->id,
                'purchasable_type' => get_class($flipbook),
                'quantity' => 1,
            ]);

            return redirect()->back()->with('success', 'Ítem agregado al carrito');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Error al agregar el ítem al carrito.');
        }
    }


    // Actualizar la cantidad de un ítem en el carrito
    public function updateQuantity(Request $request, $id)
    {
        $cartItem = Carrito::findOrFail($id);
        $cartItem->quantity = $request->input('quantity');
        $cartItem->save();

        return redirect()->back()->with('success', 'Cantidad actualizada');
    }

    // Eliminar un ítem del carrito
    public function remove($id)
    {
        $cartItem = Carrito::findOrFail($id);
        $cartItem->delete();

        return redirect()->back()->with('success', 'Producto eliminado del carrito');
    }
    
}
