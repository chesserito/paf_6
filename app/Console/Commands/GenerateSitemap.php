<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;
use App\Models\Flipbook;
use Carbon\Carbon;

class GenerateSitemap extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:generate-sitemap';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Genera el sitemap XML del sitio incluyendo flipbooks activos.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🔄 Generando sitemap...');

        $sitemap = Sitemap::create();

        // Agrega la página principal
        $sitemap->add(Url::create('/')
            ->setLastModificationDate(Carbon::now())
            ->setPriority(1.0)
            ->setChangeFrequency(Url::CHANGE_FREQUENCY_DAILY));

        // Agrega cada flipbook
        Flipbook::whereNotNull('slug')->get()->each(function ($flipbook) use ($sitemap) {
            $sitemap->add(
                Url::create(route('tienda.show', $flipbook->slug))
                    ->setLastModificationDate($flipbook->updated_at ?? now())
                    ->setChangeFrequency(Url::CHANGE_FREQUENCY_WEEKLY)
                    ->setPriority(0.8)
            );
        });

        // Guarda el archivo en /public
        $sitemap->writeToFile(public_path('sitemap.xml'));

        $this->info('✅ Sitemap generado correctamente en: public/sitemap.xml');
    }
}
