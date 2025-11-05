<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Models\PrintPermission;

class BackfillFlipbookUser extends Command
{
    protected $signature = 'backfill:flipbook_user';
    protected $description = 'Rellena la tabla flipbook_user a partir de orders y print_permissions';

public function handle(): int
{
    // A) pedidos completados
DB::table('order_purchasable_item as opi')
  ->join('orders as o', 'o.id', '=', 'opi.order_id')
  ->select(
      'opi.id as cursor_id',           // <-- alias aquí
      'o.user_id',
      'opi.purchasable_id as flipbook_id'
  )
  ->where('o.status', 'completed')
  ->chunkById(
      500,
      function ($rows) {
          foreach ($rows as $row) {
              $userExists     = DB::table('users')->where('id', $row->user_id)->exists();
              $flipbookExists = DB::table('flipbooks')->where('id', $row->flipbook_id)->exists();
              if (! $userExists || ! $flipbookExists) {
                  continue;
              }
              DB::table('flipbook_user')->updateOrInsert(
                  ['user_id'     => $row->user_id,
                   'flipbook_id' => $row->flipbook_id],
                  ['source'     => 'purchase',
                   'created_at' => now(),
                   'updated_at' => now()]
              );
          }
      },
      'cursor_id'   // <-- y aquí pasas ese alias
  );


    // B) print_permissions (asignaciones manuales o suscripciones)
// B) print_permissions (asignaciones manuales o suscripciones)
PrintPermission::select('id', 'user_id', 'flipbook_id')   // <-- ahora incluye id
    ->chunkById(500, function ($rows) {
        foreach ($rows as $row) {
            // saltar si no existe user o flipbook
            $userExists     = DB::table('users')->where('id', $row->user_id)->exists();
            $flipbookExists = DB::table('flipbooks')->where('id', $row->flipbook_id)->exists();
            if (! $userExists || ! $flipbookExists) {
                continue;
            }

            DB::table('flipbook_user')->updateOrInsert(
                ['user_id'     => $row->user_id,
                 'flipbook_id' => $row->flipbook_id],
                ['source'      => 'manual',
                 'created_at'  => now(),
                 'updated_at'  => now()]
            );
        }
    });


    $this->info('Tabla flipbook_user rellenada correctamente.');
    return Command::SUCCESS;
}
}
