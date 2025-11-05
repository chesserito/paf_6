<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\ActivationKey;
use App\Models\PrintPermission;
use App\Models\User;
use App\Models\Flipbook;
use Illuminate\Support\Facades\DB;

class FixPrintPermissions extends Command
{
    protected $signature = 'fix:print-permissions';
    protected $description = 'Sincroniza y crea permisos de impresión a partir de activation_keys';

    public function handle()
    {
        $this->info('Iniciando sincronización de print_permissions...');

        $activations = ActivationKey::with(['user', 'flipbook'])
            ->where('blocked', false)
            ->get();

        $totalCreated = 0;

        foreach ($activations as $key) {
            $user = $key->user;
            $flipbook = $key->flipbook;

            if (! $user || ! $flipbook) {
                continue;
            }

            $alreadyExists = PrintPermission::where('user_id', $user->id)
                ->where('flipbook_id', $flipbook->id)
                ->exists();

            if ($alreadyExists) {
                continue;
            }

            $allowed = match ($key->source) {
                'manual', 'purchase'     => 1,
                'subscription'          => 5,
                default                 => 0,
            };

            if ($allowed > 0) {
                PrintPermission::create([
                    'user_id'        => $user->id,
                    'flipbook_id'    => $flipbook->id,
                    'prints_allowed' => $allowed,
                    'prints_used'    => 0,
                ]);

                $this->line("✅ Permiso creado: Usuario {$user->id} - Flipbook {$flipbook->id} ({$key->source})");
                $totalCreated++;
            }
        }

        $this->info("Listo. Total de permisos creados: $totalCreated");
        return 0;
    }
}
