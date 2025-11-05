<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Str;
use App\Models\Category;
use App\Models\Flipbook;
use Illuminate\Support\Facades\DB;

class GenerateSlugs extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'generate:slugs';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Genera slugs únicos para Flipbook y Category sin usar Tinker';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info("Iniciando generación de slugs...\n");

        // --- 1) Categories ---
        $this->info("Procesando categorías...");
        // Deshabilitamos momentáneamente la verificación de llaves foráneas, por si acaso
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        $allCategories = Category::all();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        foreach ($allCategories as $cat) {
            $baseSlug = Str::slug($cat->name);
            $slug = $baseSlug;
            $counter = 1;

            // Si ya existe otro registro distinto con ese slug, le agregamos sufijo "-1", "-2", etc.
            while (
                Category::where('slug', $slug)
                    ->where('id', '<>', $cat->id)
                    ->exists()
            ) {
                $slug = $baseSlug . '-' . $counter;
                $counter++;
            }

            // Actualizamos solo si es necesario
            if ($cat->slug !== $slug) {
                $cat->slug = $slug;
                $cat->saveQuietly(); // save sin disparar eventos adicionales
                $this->info("  • Categoria ID {$cat->id} → slug = '{$slug}'");
            }
        }

        // --- 2) Flipbooks ---
        $this->info("\nProcesando flipbooks...");
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        $allFlipbooks = Flipbook::all();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        foreach ($allFlipbooks as $f) {
            $baseSlug = Str::slug($f->title);
            $slug = $baseSlug;
            $counter = 1;

            while (
                Flipbook::where('slug', $slug)
                    ->where('id', '<>', $f->id)
                    ->exists()
            ) {
                $slug = $baseSlug . '-' . $counter;
                $counter++;
            }

            if ($f->slug !== $slug) {
                $f->slug = $slug;
                $f->saveQuietly();
                $this->info("  • Flipbook ID {$f->id} → slug = '{$slug}'");
            }
        }

        $this->info("\n✅ Generación de slugs completada.");
        return 0;
    }
}
