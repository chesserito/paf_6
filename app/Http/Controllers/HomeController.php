<?php

namespace App\Http\Controllers;

use App\Models\Flipbook;
use App\Models\Publication;
use App\Models\SubscriptionPlan;
use App\Models\Coupon;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

class HomeController extends Controller
{
    public function index()
    {
        // 🏷️ Publicación activa (subdominio actual o default)
        $pub = publication() ?: Publication::where('is_default', true)->first();

        // 🔍 Queries base para flipbooks y planes
        $flipbookQuery = Flipbook::query();
        $planQuery     = SubscriptionPlan::query();

        if ($pub) {
            $flipbookQuery->where('publication_id', $pub->id);
            $planQuery->where('publication_id', $pub->id);
        }

        // 📖 Último demo
        $latestDemoFlipbooks = $flipbookQuery
            ->whereNotNull('demo_path')
            ->latest()
            ->take(1)
            ->get();

        // 🗞️ Flipbooks recientes (3 últimos)
        $recentFlipbooks = $flipbookQuery
            ->latest()
            ->take(3)
            ->get()
            ->reverse();

        // 💳 Planes de suscripción
        $subscriptionPlans = $planQuery->get();

        // 🌎 Otras publicaciones activas excepto la actual
        $otherPublications = Publication::where('active', true)
            ->when($pub, fn($q) => $q->where('id', '!=', $pub->id))
            ->get();

        // 📚 Flipbooks demo por publicación
        $demosByPublication = Flipbook::whereIn('publication_id', $otherPublications->pluck('id'))
            ->whereNotNull('demo_path')
            ->get()
            ->groupBy('publication_id');

        // Añadir el último demo disponible a cada publicación
        $otherPublications = $otherPublications->map(function ($publication) use ($demosByPublication) {
            $group = $demosByPublication->get($publication->id);
            $publication->latestDemo = $group ? $group->first() : null;
            return $publication;
        });

        // 🎁 Buscar cupón destacado (featured)
        $promoCoupon = null;

        if ($pub) {
            $promoCoupon = Coupon::where('active', true)
                ->where('featured', true)
                ->where(function ($q) use ($pub) {
                    // Cupón de la publicación actual o global
                    $q->where('publication_id', $pub->id)
                      ->orWhere('show_globally', true);
                })
                ->where(function ($q) {
                    $q->whereNull('expires_at')
                      ->orWhere('expires_at', '>', now());
                })
                ->first();
        }

        // 🚀 Renderizar vista
        return Inertia::render('Publications/Home', [
            'latestDemoFlipbooks' => $latestDemoFlipbooks,
            'subscriptionPlans'   => $subscriptionPlans,
            'recentFlipbooks'     => $recentFlipbooks,
            'canLogin'            => Route::has('login'),
            'canRegister'         => Route::has('register'),
            'publication'         => $pub
                ? $pub->only(['id', 'name', 'slug', 'logo_path', 'subdomain'])
                : null,
            'otherPublications'   => $otherPublications,
            'promoCoupon' => $promoCoupon
                ? $promoCoupon->only(['code','discount_type','discount_amount','banner_title','banner_message'])
                : null,
        ]);
    }
}
