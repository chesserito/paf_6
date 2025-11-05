<?php

namespace App\Http\Controllers\Publications;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use App\Models\Category;
use App\Models\Flipbook;

class FrontController extends Controller
{
    public function home()
    {
        $pub = publication();  // tu helper para la publicación activa

        // recoge tus datos como antes…
        $recentFlipbooks = Flipbook::latest()->take(3)->get();

        // ahora siempre renderiza el mismo componente:
        return Inertia::render('Publications/Home', [
            'publication'      => $pub,
            'recentFlipbooks'  => $recentFlipbooks,
            // … demás props
        ]);
    }

    public function store()
    {
        return Inertia::render('Publications/Store', [
            'categories' => Category::forCurrentPublication()->get(),
        ]);
    }

    public function categories()
    {
        return Category::forCurrentPublication()->get();
    }
}
