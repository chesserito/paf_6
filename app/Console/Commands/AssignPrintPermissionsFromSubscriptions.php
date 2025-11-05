<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\{Subscription, Flipbook, PrintPermission};
use Carbon\Carbon;

class AssignPrintPermissionsFromSubscriptions extends Command
{
    protected $signature = 'grant:print-permissions-from-subscriptions';

    protected $description = 'Otorga permisos de impresión (5) a todos los flipbooks desde el inicio de la suscripción.';

    public function handle()
    {
        $this->info('Asignando permisos de impresión desde la fecha de suscripción...');

        $subscriptions = Subscription::with('subscriptionPlan', 'user')
            ->where('status', 'active')
            ->where('end_date', '>', Carbon::now())
            ->get();

        $count = 0;

        foreach ($subscriptions as $subscription) {
            $user = $subscription->user;
            $plan = $subscription->subscriptionPlan;

            if (! $user || ! $plan || ! $plan->allowsPrint()) continue;

            $startDate = Carbon::parse($subscription->start_date);

            $flipbooks = Flipbook::where('publication_id', $plan->publication_id)
                ->where('created_at', '>=', $startDate)
                ->whereNotNull('file_path')
                ->get();

            foreach ($flipbooks as $flipbook) {
                $permission = PrintPermission::firstOrNew([
                    'user_id'     => $user->id,
                    'flipbook_id' => $flipbook->id,
                ]);

                $permission->prints_allowed = 5;
                $permission->prints_used    = min($permission->prints_used ?? 0, 5);
                $permission->save();

                $count++;
            }
        }

        $this->info("Permisos de impresión asignados o actualizados: {$count}");
    }
}
