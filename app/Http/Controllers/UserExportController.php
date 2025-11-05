<?php

namespace App\Http\Controllers;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

class UserExportController extends Controller
{
    // 1️⃣ Exportar usuarios con suscripción activa
    public function exportActive()
    {
        $users = User::whereHas('subscriptions', function ($q) {
                $q->where('status', 'active')->where('end_date', '>', now());
            })
            ->with('subscriptions.subscriptionPlan.publication')
            ->get();

        return $this->exportToCsv($users, 'usuarios_con_suscripcion_activa');
    }

    // 2️⃣ Exportar usuarios sin suscripción
    public function exportWithout()
    {
        $users = User::whereDoesntHave('subscriptions')
            ->get();

        return $this->exportToCsv($users, 'usuarios_sin_suscripcion');
    }

    // 3️⃣ Exportar usuarios con suscripciones por vencer (ej. menos de 15 días)
    public function exportExpiring()
    {
        $limitDate = Carbon::now()->addDays(15);
        $users = User::whereHas('subscriptions', function ($q) use ($limitDate) {
                $q->where('status', 'active')
                  ->whereBetween('end_date', [now(), $limitDate]);
            })
            ->with('subscriptions.subscriptionPlan.publication')
            ->get();

        return $this->exportToCsv($users, 'usuarios_por_vencer');
    }

    // 🔧 Función genérica para exportar a CSV
    private function exportToCsv($users, $filenamePrefix)
    {
        $filename = "{$filenamePrefix}_" . now()->format('Y-m-d_H-i-s') . ".csv";

        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ];

        $columns = ['ID', 'Nombre', 'Email', 'Suscripción', 'Publicación', 'Vence'];

        $callback = function() use ($users, $columns) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($file, $columns);

            foreach ($users as $user) {
                $subs = $user->subscriptions->map(function ($s) {
                    return [
                        $s->subscriptionPlan->name ?? '—',
                        $s->subscriptionPlan->publication->name ?? '—',
                        Carbon::parse($s->end_date)->format('Y-m-d'),
                    ];
                })->first() ?? ['—', '—', '—'];

                fputcsv($file, [
                    $user->id,
                    $user->name,
                    $user->email,
                    $subs[0],
                    $subs[1],
                    $subs[2],
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
