<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use App\Models\Flipbook;
use App\Models\Category;
use App\Models\Publication;

class ImportFlipbooksFromFolder extends Command
{
    protected $signature = 'flipbooks:import
                            {--path= : Ruta de la carpeta base que contiene subcarpetas por flipbook}
                            {--category= : ID de la categoría a asignar}
                            {--publication= : ID de la publicación}';

    protected $description = 'Importa flipbooks desde una carpeta local con estructura definida';

    public function handle()
    {
        $basePath = trim($this->option('path'));
        $categoryId = (int) $this->option('category');
        $publicationId = (int) $this->option('publication');

        if (!File::isDirectory($basePath)) {
            $this->error("❌ Ruta inválida o no proporcionada: $basePath");
            return 1;
        }

        $category = Category::find($categoryId);
        if (!$category) {
            $this->error("❌ Categoría no encontrada con ID: $categoryId");
            return 1;
        }

        $publication = Publication::find($publicationId);
        if (!$publication) {
            $this->error("❌ Publicación no encontrada con ID: $publicationId");
            return 1;
        }

        $subfolders = array_filter(File::directories($basePath));
        if (empty($subfolders)) {
            $this->warn("⚠️ No se encontraron subcarpetas en la ruta: $basePath");
            return 0;
        }

        $this->info("📁 Iniciando importación desde: $basePath");
        $subdomain = $publication->subdomain ?? 'default';

        foreach ($subfolders as $folderPath) {
            $folderName = basename($folderPath);
            $this->info("→ Procesando carpeta: $folderName");

            $pdfMain = null;
            $pdfDemo = null;
            $jpg = null;

            foreach (File::files($folderPath) as $file) {
                $filename = $file->getFilename();
                if (preg_match('/\\.pdf$/i', $filename) && !str_contains(strtolower($filename), 'demo')) {
                    $pdfMain = $file->getPathname();
                } elseif (preg_match('/\\.pdf$/i', $filename) && str_contains(strtolower($filename), 'demo')) {
                    $pdfDemo = $file->getPathname();
                } elseif (preg_match('/\\.(jpe?g)$/i', $filename)) {
                    $jpg = $file->getPathname();
                }
            }

            if (!$pdfMain || !$pdfDemo || !$jpg) {
                $this->warn("⚠️ Archivos faltantes en $folderName (main, demo o portada)");
                continue;
            }

            try {
                $pdfContent = file_get_contents($pdfMain);
                $encryptionKey = bin2hex(random_bytes(32));
                $iv = bin2hex(random_bytes(16));
                $encryptedPdf = openssl_encrypt($pdfContent, 'aes-256-cbc', hex2bin($encryptionKey), 0, hex2bin($iv));

                $filename = Str::random(40) . '.pdf';
                $filePath = "flipbooks/$subdomain/$filename";
                Storage::disk('private')->put($filePath, $encryptedPdf);

                $demoPath = Storage::disk('public')->putFile("demos/$subdomain", $pdfDemo);
                $coverPath = Storage::disk('public')->putFile("cover_images/$subdomain", $jpg);

                $pubid = strtoupper(Str::uuid());
                $certificate = strtoupper(Str::random(16));
                $cleanTitle = preg_replace('/\\s+/', '', $folderName);
                $activationUrl = "https://revistapaf.com/heactivate.php?producto={$cleanTitle}/";
                $exePcPath = "ejecutables/$subdomain/{$cleanTitle}_PC.exe";
                $exeUsbPath = "ejecutables/$subdomain/{$cleanTitle}_USB.exe";

                Flipbook::create([
                    'title'          => $folderName,
                    'description'    => '',
                    'price'          => 79,
                    'file_path'      => $filePath,
                    'cover_image'    => $coverPath,
                    'category_id'    => $categoryId,
                    'publication_id' => $publicationId,
                    'demo_path'      => $demoPath,
                    'encryption_key' => $encryptionKey,
                    'iv'             => $iv,
                    'pubid'          => $pubid,
                    'certificate'    => $certificate,
                    'activation_url' => $activationUrl,
                    'exe_pc_path'    => $exePcPath,
                    'exe_usb_path'   => $exeUsbPath,
                ]);

                $this->info("✅ Flipbook creado: $folderName");
            } catch (\Exception $e) {
                $this->error("❌ Error al crear flipbook $folderName: " . $e->getMessage());
                Log::error("Error al crear flipbook '$folderName'", ['exception' => $e]);
            }
        }

        $this->info("🎉 Proceso finalizado.");
        return 0;
    }
}
