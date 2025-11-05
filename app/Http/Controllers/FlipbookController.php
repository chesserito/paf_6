<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use App\Models\Flipbook;
use App\Models\Carrito;
use App\Models\Purchasable;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use App\Models\Category;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Models\Publication;
use App\Models\Subscription;      
use App\Models\ActivationKey;  
use Carbon\Carbon;
use ZipArchive;
use Illuminate\Support\Facades\File;

class FlipbookController extends Controller
{
    public function adminIndex(Request $request)
    {
        $publications = \App\Models\Publication::all();

        // Filtro por publicación (si llega)
        $publicationId = $request->get('publication_id');
        $query = \App\Models\Flipbook::with(['publication', 'category']);
        if ($publicationId) {
            $query->where('publication_id', $publicationId);
        }

        // Puedes agregar filtros adicionales aquí...

        $flipbooks = $query->orderBy('created_at','desc')->paginate(20)->withQueryString();

        return Inertia::render('Admin/Flipbooks/Index', [
            'flipbooks'     => $flipbooks,
            'publications'  => $publications,
            'selectedPublicationId' => $publicationId,
        ]);
    }

    
    public function index()
    {
     //   Log::info('Método index del StoreController llamado.');

        // Cargar los flipbooks disponibles para la tienda (excluyendo demos)
        $flipbooks = Flipbook::whereNull('demo_path')
                    ->select('id', 'title', 'description', 'cover_image', 'price')
                    ->get();

        return Inertia::render('Store/Index', [
            'flipbooks' => $flipbooks
        ]);
    }

    // Método para cargar flipbooks vía API
    public function getStoreFlipbooks()
    {
      //  Log::info('Método getStoreFlipbooks llamado.');
        $flipbooks = Flipbook::forCurrentPublication()
            ->whereNull('demo_path')
            ->select('id', 'title', 'description', 'cover_image', 'price')
            ->get();

        return response()->json($flipbooks);
    }

    // Formulario para crear un flipbook
    public function create()
    { 
        $publications = Publication::all(['id', 'name']);
        $categories = Category::orderBy('name')->get(['id', 'name', 'publication_id']);
        $categories_by_publication = $categories->groupBy('publication_id');
        // Asegúrate que la clave sea string (para Vue)
        $categories_by_publication = collect($categories_by_publication)->mapWithKeys(function($items, $key) {
            return [(string)$key => $items];
        });

        return Inertia::render('Admin/Flipbooks/Create', [
            'publications' => $publications,
            'categories_by_publication' => $categories_by_publication,
        ]);
    }


    // Obtener los últimos flipbooks demo para la página principal
    public function getLatestDemos_prueba_eliminar()
    {
        $latestDemoFlipbooks = Flipbook::getLatestDemos(5); 
        return response()->json([
            'latestDemoFlipbooks' => $latestDemoFlipbooks,
        ]);
    }

    /**
     * Muestra una vista con las revistas electrónicas en formato demo.
     *
     * Este método se utiliza para listar los flipbooks que tienen una demo disponible (campo `demo_path` no nulo),
     * filtrando por publicación si se proporciona un `publication_id` vía query string, o bien tomando
     * la publicación activa detectada automáticamente (por subdominio, helper `publication()`).
     *
     * Además:
     * - Pagina los resultados (6 por defecto, configurable con `per_page`).
     * - Carga las publicaciones activas disponibles para el selector.
     * - Conserva los filtros en la URL al paginar (`withQueryString`).
     *
     * Retorna la vista Inertia `FlipbooksDemo.vue`, que permite navegar, cambiar de publicación y cargar más demos.
     */
    public function getDemoFlipbooks(Request $request)
    {
        $perPage        = (int) $request->input('per_page', 6);              // ➊ paginar de 6 en 6
        $pubId          = $request->input('publication_id')                 // ➋ publicación elegida
                        ?: optional(publication())->id;                  //     o la activa
        $publications   = Publication::where('active', true)                // ➌ selector
                        ->orderBy('name')
                        ->get(['id','name']);

        $flipbooks = Flipbook::query()
            ->whereNotNull('demo_path')
            ->when($pubId, fn($q) => $q->where('publication_id', $pubId))   // ➍ filtro por publicación
            ->select('id','title','description','cover_image','demo_path')
            ->orderByDesc('created_at')
            ->paginate($perPage)                                            // ➎ paginación
            ->withQueryString();                                            //     conserva filtros

        return Inertia::render('FlipbooksDemo', [
            'demoFlipbooks'         => $flipbooks,
            'publications'          => $publications,
            'selectedPublicationId' => $pubId,
        ]);
    }


    public function store(Request $request)
    {
        // 1. Validar datos
        $data = $request->validate([
            'title'          => 'required|string|max:255',
            'description'    => 'required|string|max:500',
            'technical_info' => 'nullable|string',
            'price'          => 'required|numeric|min:0',
            'category_id'    => 'required|exists:categories,id',
            'publication_id' => 'required|exists:publications,id',
            'file'           => 'required|mimes:pdf|max:25000',
            'cover_image'    => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
            'demo'           => 'required|mimes:pdf|max:20000',
        ]);

        DB::transaction(function () use ($data, $request) {
            // 2) Publicación y subdominio
            $publication = Publication::findOrFail($data['publication_id']);
            $subdomain   = $publication->subdomain;

            // 3) Encriptar y guardar PDF principal (disco privado)
            $file          = $request->file('file');
            $pdfContent    = file_get_contents($file->getRealPath());
            $encryptionKey = bin2hex(random_bytes(32));
            $iv            = bin2hex(random_bytes(16));
            $encryptedPdf  = openssl_encrypt(
                $pdfContent,
                'aes-256-cbc',
                hex2bin($encryptionKey),
                0,
                hex2bin($iv)
            );
            $path = "flipbooks/{$subdomain}/{$file->hashName()}";
            Storage::disk('private')->put($path, $encryptedPdf);

            // 4) Guardar demo y portada (disco público)
            $demoPath  = $request->file('demo')->store("demos/{$subdomain}", 'public');
            $coverPath = $request->file('cover_image')->store("cover_images/{$subdomain}", 'public');

            // 5) Datos adicionales de flipbook
            $pubid       = strtoupper(Str::uuid()->toString());
            $certificate = strtoupper(Str::random(16));

            // 6) Slug desde descripción (o título)
            $cleanDesc = trim(preg_replace('/\s+/u', ' ', strip_tags($data['description'])));
            $baseText  = Str::words($cleanDesc ?: $data['title'], 10, '');
            $baseSlug  = Str::slug($baseText);
            $slug      = $baseSlug;
            $counter   = 2;
            while (Flipbook::where('slug', $slug)->exists()) {
                $slug = "{$baseSlug}-{$counter}";
                $counter++;
            }
            Log::debug('➡️ Nuevo slug flipbook', compact('baseSlug', 'slug'));

            // 7) Activation code y activation_url
            $activationCode = strtoupper(Str::random(8)); // ← será tu exe_basename
            $activationUrl  = "https://revistapaf.com/heactivate.php?producto={$activationCode}";

            // 8) Rutas de ejecutables usando activationCode
            if (!empty($subdomain)) {
                $basePath = "ejecutables/{$subdomain}";
            } else {
                $basePath = "ejecutables";
            }

            $exePcPath  = "{$basePath}/{$activationCode}_PC.exe";
            $exeUsbPath = "{$basePath}/{$activationCode}_USB.exe";

            // 9) Crear flipbook
            $flipbook = Flipbook::create([
                'title'           => $data['title'],
                'slug'            => $slug,
                'description'     => $data['description'],
                'technical_info'  => $data['technical_info'],
                'price'           => $data['price'],
                'file_path'       => $path,
                'cover_image'     => $coverPath,
                'demo_path'       => $demoPath,
                'encryption_key'  => $encryptionKey,
                'iv'              => $iv,
                'pubid'           => $pubid,
                'certificate'     => $certificate,
                'activation_code' => $activationCode,
                'exe_pc_path'     => $exePcPath,
                'exe_usb_path'    => $exeUsbPath,
                'category_id'     => $data['category_id'],
                'publication_id'  => $publication->id,
                'activation_url'  => $activationUrl,
            ]);

            // 10) Fanout a suscriptores
            $this->fanoutFlipbookToActiveSubscribers($flipbook);
        });

        return redirect()
            ->route('admin.flipbooks.index')
            ->with('success', 'Flipbook creado con éxito.');
    }


    /**
     * Asigna (crea) claves de activación para todos los suscriptores vigentes.
     * Ajusta la lógica de filtrado de suscriptores según tu caso (status=active, end_date>now()).
     */
    protected function assignKeyToActiveSubscribers(Flipbook $flipbook)
    {
    //   Log::info("Generando claves de activación para suscriptores vigentes, flipbook_id={$flipbook->id}.");

        // Suscripciones activas
        $activeSubscriptions = Subscription::where('status', 'active')
            ->where('end_date', '>', Carbon::now())
            ->get();

        foreach ($activeSubscriptions as $subscription) {
            $user = $subscription->user;
            if (!$user) {
                continue;
            }

            // Evitar duplicados
            $existingKey = ActivationKey::where('user_id', $user->id)
                ->where('flipbook_id', $flipbook->id)
                ->first();

            if (!$existingKey) {
                // Crear la ActivationKey (SIN 'is_used')
                $newKey = ActivationKey::create([
                    'key'         => $this->generateActivationKey($flipbook, $user),
                    'flipbook_id' => $flipbook->id,
                    'user_id'     => $user->id,
                    // 'is_used'  => false, <-- se elimina porque no existe esa columna
                    // Podrías usar 'blocked','numact','lastip' si deseas
                ]);

            // Log::info("Clave creada para el usuario #{$user->id} (flipbook #{$flipbook->id}): {$newKey->key}");
            }
        }
    }

    /**
     * Genera la clave “básica” de activación (ajusta la lógica a lo que necesites).
     */
    protected function generateActivationKey(Flipbook $flipbook, $user)
    {
        $base = $flipbook->title . $user->email . time();
        $hash = strtoupper(md5($base));

        $activationKey = substr($hash, 0, 16);
        // Evitar confusión con 0
        $activationKey = str_replace('0', 'H', $activationKey);

        return $activationKey;
    }

    
    // Método para mostrar el flipbook desencriptado en el visor PDF.js
    public function serveDecryptedFlipbookViewer(Request $request, $id)
    {
        try {
            $user = $request->user();
            $flipbook = Flipbook::findOrFail($id);

            // Sólo admin, compradores directos o suscriptores (básicos o plus)
            $hasAccess = $user->is_admin
                || $user->orders()->whereHas('flipbooks', fn($q) => $q->where('flipbooks.id', $flipbook->id))->exists()
                || $user->hasActiveSubscription();

            if (! $hasAccess) {
                throw new \Exception('No tienes acceso a este flipbook.');
            }

            $pdfFileUrl   = route('flipbooks.getPdf', ['id' => $flipbook->id]);
            $pdfViewerUrl = asset('pdfjs/web/viewer.html') . '?file=' . urlencode($pdfFileUrl);

            return Inertia::render('Admin/Flipbooks/UserView', [
                'title'        => $flipbook->title,
                'description'  => $flipbook->description,
                'pdfViewerUrl' => $pdfViewerUrl,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'error'   => 'Error al cargar el flipbook.',
                'message' => $e->getMessage(),
            ], 500);
        }
    }
   
    //Método adicional para serveDecryptedFlipbookViewer
    public function getDecryptedPdf(Request $request, $id)
    {
        try {
            $user = $request->user();
    
            // Verifica si el usuario tiene acceso al flipbook usando las tablas `orders` y `order_purchasable_item`
            $hasAccess = DB::table('flipbooks')
                ->join('order_purchasable_item', 'flipbooks.id', '=', 'order_purchasable_item.purchasable_id')
                ->join('orders', 'orders.id', '=', 'order_purchasable_item.order_id')
                ->where('orders.user_id', $user->id)
                ->where('order_purchasable_item.purchasable_id', $id)
                ->where('orders.status', 'completed') // Asegúrate de que la orden esté completada
                ->exists();
    
            // Verificar si es admin o tiene acceso
            if (!$user->is_admin && !$user->hasActiveSubscription() && !$hasAccess) {
                abort(403, 'No tienes acceso a este flipbook.');
            }
    
            $flipbook = Flipbook::findOrFail($id);
    
            // Obtener y desencriptar el PDF
            $encryptedPdf = Storage::disk('private')->get($flipbook->file_path);
    
            $decryptedPdf = openssl_decrypt(
                $encryptedPdf,
                'aes-256-cbc',
                hex2bin($flipbook->encryption_key),
                0,
                hex2bin($flipbook->iv)
            );
    
            if ($decryptedPdf === false) {
                throw new \Exception('Error al desencriptar el PDF.');
            }
    
            // Retornar el PDF desencriptado como respuesta
            return response($decryptedPdf, 200)
                ->header('Content-Type', 'application/pdf')
                ->header('Content-Disposition', 'inline; filename="' . $flipbook->title . '.pdf"');
    
        } catch (\Exception $e) {
      //      Log::error("getDecryptedPdf: Error al cargar el flipbook", [
      //          'id' => $id,
       //         'error' => $e->getMessage(),
        //    ]);
    
            return response()->json([
                'error' => 'Error al cargar el flipbook.',
                'message' => $e->getMessage(),
            ], 500);
        }
    }
    
    

    public function publicView($id)
    {
      //  Log::info('Método publicView llamado para demo.', ['flipbook_id' => $id]);
    
        try {
            // Encontrar el flipbook
            $flipbook = Flipbook::findOrFail($id);
        //    Log::info("Flipbook encontrado", ['id' => $flipbook->id, 'title' => $flipbook->title]);
    
            // Verificar si es un demo
            if (!$flipbook->isDemo()) {
                throw new \Exception('El flipbook no es un demo.');
            }
    
            // Obtener la ruta del archivo demo
            $filePath = $flipbook->demo_path;
            //Log::info("Flipbook es un demo", ['demo_path' => $filePath]);
    
            // Verificar si el archivo existe en el almacenamiento público
            if (!Storage::disk('public')->exists($filePath)) {
                throw new \Exception('El archivo PDF del demo no se pudo recuperar.');
            }
    
            // Construir la URL del visor PDF
            $pdfViewerUrl = asset('pdfjs/web/viewer.html?file=' . urlencode(asset('storage/' . $filePath)));
         //   Log::info('URL del visor PDF para demo construida.', ['pdfViewerUrl' => $pdfViewerUrl]);
    
            // Redirigir a la vista Inertia.js con el visor PDF
            return Inertia::render('Admin/Flipbooks/PublicView', [
                'title' => $flipbook->title,
                'description' => $flipbook->description,
                'pdfViewerUrl' => $pdfViewerUrl, // Enviar la URL del visor PDF para el demo
            ]);
    
        } catch (\Exception $e) {
        //    Log::error("publicView: Error al cargar el flipbook demo", [
          //      'id' => $id,
         //       'error' => $e->getMessage(),
          //  ]);
    
            return redirect()->route('home')->with('error', 'Error al cargar el flipbook demo.');
        }
    }
    
    

        //método para recuperar el flipbook correspondiente de la base de datos y enviará los datos a la vista para que el usuario pueda editarlos.
    public function edit($id)
    {
        $flipbook = Flipbook::findOrFail($id);
        $publications = Publication::all(['id', 'name']);
        $categories = Category::orderBy('name')->get(['id', 'name', 'publication_id']);
        $categories_by_publication = $categories->groupBy('publication_id');

        return Inertia::render('Admin/Flipbooks/Edit', [
            'flipbook' => $flipbook,
            'publications' => $publications,
            'categories_by_publication' => $categories_by_publication,
        ]);
    }



        
    public function update(Request $request, $id)
    {
        $flipbook = Flipbook::findOrFail($id);

        $validatedData = $request->validate([
            'title'           => 'sometimes|required|string|max:255',
            'description'     => 'sometimes|required|string|max:500',
            'price'           => 'sometimes|required|numeric|min:0',
            'publication_id'  => 'sometimes|required|exists:publications,id',
            'category_id'     => 'sometimes|required|exists:categories,id',
            'file'            => 'nullable|mimes:pdf|max:25000',
            'cover_image'     => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'demo'            => 'nullable|mimes:pdf|max:20000',
            'exe_pc'          => 'nullable|mimes:exe|max:50000',
            'exe_usb'         => 'nullable|mimes:exe|max:50000',
            'technical_info'  => 'nullable|string',
        ]);

        // Detecta si cambió la publicación
        $publicationChanged = isset($validatedData['publication_id'])
            && $flipbook->publication_id != $validatedData['publication_id'];

        // Obtén la nueva publicación y subdominio
        $publication = Publication::findOrFail($validatedData['publication_id'] ?? $flipbook->publication_id);
        $newSubdomain = $publication->subdomain;

        // Si cambió la publicación, mueve los archivos asociados
        if ($publicationChanged) {
            // PDF encriptado (privado)
            if ($flipbook->file_path && Storage::disk('private')->exists($flipbook->file_path)) {
                $filename = basename($flipbook->file_path);
                $newPath = "flipbooks/{$newSubdomain}/{$filename}";
                Storage::disk('private')->move($flipbook->file_path, $newPath);
                $flipbook->file_path = $newPath;
            }
            // Demo PDF (público)
            if ($flipbook->demo_path && Storage::disk('public')->exists($flipbook->demo_path)) {
                $filename = basename($flipbook->demo_path);
                $newPath = "demos/{$newSubdomain}/{$filename}";
                Storage::disk('public')->move($flipbook->demo_path, $newPath);
                $flipbook->demo_path = $newPath;
            }
            // Portada
            if ($flipbook->cover_image && Storage::disk('public')->exists($flipbook->cover_image)) {
                $filename = basename($flipbook->cover_image);
                $newPath = "cover_images/{$newSubdomain}/{$filename}";
                Storage::disk('public')->move($flipbook->cover_image, $newPath);
                $flipbook->cover_image = $newPath;
            }
            // Ejecutables
            foreach (['exe_pc_path', 'exe_usb_path'] as $exeField) {
                if ($flipbook->$exeField && Storage::disk('public')->exists($flipbook->$exeField)) {
                    $filename = basename($flipbook->$exeField);
                    $newPath = "ejecutables/{$newSubdomain}/{$filename}";
                    Storage::disk('public')->move($flipbook->$exeField, $newPath);
                    $flipbook->$exeField = $newPath;
                }
            }
        }

        // Procesar nuevos archivos si se suben (pdf, demo, cover, exe)
        if ($request->hasFile('file')) {
            if ($flipbook->file_path) Storage::disk('private')->delete($flipbook->file_path);
            $pdfContent = file_get_contents($request->file('file')->getRealPath());
            $encryptedPdf = openssl_encrypt(
                $pdfContent,
                'aes-256-cbc',
                hex2bin($flipbook->encryption_key),
                0,
                hex2bin($flipbook->iv)
            );
            $path = "flipbooks/{$newSubdomain}/" . $request->file('file')->hashName();
            Storage::disk('private')->put($path, $encryptedPdf);
            $flipbook->file_path = $path;
        }
        if ($request->hasFile('demo')) {
            if ($flipbook->demo_path) Storage::disk('public')->delete($flipbook->demo_path);
            $flipbook->demo_path = $request->file('demo')->store("demos/{$newSubdomain}", 'public');
        }
        if ($request->hasFile('cover_image')) {
            if ($flipbook->cover_image) Storage::disk('public')->delete($flipbook->cover_image);
            $flipbook->cover_image = $request->file('cover_image')->store("cover_images/{$newSubdomain}", 'public');
        }
        if ($request->hasFile('exe_pc')) {
            if ($flipbook->exe_pc_path) Storage::disk('public')->delete($flipbook->exe_pc_path);
            $cleanTitle = preg_replace('/\s+/', '_', trim($flipbook->title));
            $exePcName  = strtoupper($newSubdomain) . "_{$cleanTitle}_PC.exe";
            $flipbook->exe_pc_path = $request->file('exe_pc')->storeAs("ejecutables/{$newSubdomain}", $exePcName, 'public');
        }
        if ($request->hasFile('exe_usb')) {
            if ($flipbook->exe_usb_path) Storage::disk('public')->delete($flipbook->exe_usb_path);
            $cleanTitle  = preg_replace('/\s+/', '_', trim($flipbook->title));
            $exeUsbName  = strtoupper($newSubdomain) . "_{$cleanTitle}_USB.exe";
            $flipbook->exe_usb_path = $request->file('exe_usb')->storeAs("ejecutables/{$newSubdomain}", $exeUsbName, 'public');
        }

        // 1) Detectar cambio de descripción o slug vacío
        $descriptionChanged = $request->filled('description') &&
                            $request->description !== $flipbook->description;
        $needsSlug = $descriptionChanged || empty($flipbook->slug);

        if ($needsSlug) {
            // Limpiar y truncar descripción
            $rawDesc = strip_tags($request->description ?? $flipbook->description);
            $cleanDesc = trim(preg_replace('/\s+/', ' ', $rawDesc));
            $baseText  = Str::words($cleanDesc ?: ($validatedData['title'] ?? $flipbook->title), 10, '');
            $baseSlug  = Str::slug($baseText);

            // Asegurar unicidad
            $slug  = $baseSlug;
            $i     = 2;
            while (
                Flipbook::where('slug', $slug)
                        ->where('id', '!=', $flipbook->id)
                        ->exists()
            ) {
                $slug = "{$baseSlug}-{$i}";
                $i++;
            }
            $flipbook->slug = $slug;
        }

        // Actualizar atributos restantes
        $flipbook->fill([
            'title'          => $validatedData['title']           ?? $flipbook->title,
            'description'    => $validatedData['description']     ?? $flipbook->description,
            'price'          => $validatedData['price']           ?? $flipbook->price,
            'publication_id' => $validatedData['publication_id']  ?? $flipbook->publication_id,
            'category_id'    => $validatedData['category_id']     ?? $flipbook->category_id,
            'technical_info' => $validatedData['technical_info']  ?? $flipbook->technical_info,  
        ]);

        $flipbook->save();

        return redirect()
            ->route('admin.flipbooks.index')
            ->with('success', 'Flipbook actualizado exitosamente.');
    }

    
 

    public function getProductionFlipbooks(Request $request)
    {
   //     Log::info('Método getProductionFlipbook llamado.');
        $perPage = $request->input('per_page', 10); 
        $flipbooks = Flipbook::latest()->paginate($perPage);
        return response()->json($flipbooks);
    }
    
    //Mostrar los flipbooks comprados

    public function getUserPurchasedFlipbooks(Request $request)
    {
        $user = $request->user();

        // Flipbooks comprados a través de órdenes
        $purchasedFlipbooks = Flipbook::select(
            'flipbooks.id',
            'flipbooks.title',
            'flipbooks.description',
            'flipbooks.cover_image',
            'flipbooks.created_at',
            DB::raw("'purchase' as source")
        )
        ->join('order_purchasable_item', 'flipbooks.id', '=', 'order_purchasable_item.purchasable_id')
        ->join('orders', 'orders.id', '=', 'order_purchasable_item.order_id')
        ->where('orders.user_id', $user->id)
        ->where('orders.status', 'completed');

        // Flipbooks asignados manualmente (considerados compra sin costo)
        $activationFlipbooks = Flipbook::select(
            'flipbooks.id',
            'flipbooks.title',
            'flipbooks.description',
            'flipbooks.cover_image',
            'flipbooks.created_at',
            DB::raw("'purchase' as source")
        )
        ->join('activation_keys', 'flipbooks.id', '=', 'activation_keys.flipbook_id')
        ->where('activation_keys.user_id', $user->id)
        ->where('activation_keys.blocked', false)
        ->where('activation_keys.source', 'purchase');

        // Combinar ambas colecciones
        $flipbooks = $purchasedFlipbooks
            ->union($activationFlipbooks)
            ->orderBy('created_at', 'desc')
            ->get();

        return Inertia::render('User/Flipbooks', [
            'purchasedFlipbooks' => $flipbooks,
        ]);
    }
    
    
    

    
    public function destroy($id)
    {
        try {
            $flipbook = Flipbook::findOrFail($id);
        
            // Eliminar archivo de producción
            Storage::disk('private')->delete($flipbook->file_path);
        
            // Eliminar archivo demo si existe
            if ($flipbook->demo_path) {
                Storage::disk('public')->delete($flipbook->demo_path);
            }
        
            // Eliminar la imagen de portada
            Storage::disk('public')->delete($flipbook->cover_image);
        
            // Eliminar el flipbook de la base de datos
            $flipbook->delete();
            
           // Log::info('Flipbook eliminado con éxito.', ['id' => $id]);
        
            return redirect()->route('admin.flipbooks.index')->with('success', 'Flipbook eliminado exitosamente.');
        } catch (\Exception $e) {
            //Log::error('Error al eliminar el flipbook.', ['id' => $id, 'error' => $e->getMessage()]);
            return redirect()->route('admin.flipbooks.index')->with('error', 'Error al eliminar el flipbook.');
        }
    }
    






    ////  Sección para Tienda Flipbooks  //// 
    public function flipbookIndex()
    {
        $flipbooks = Flipbook::select('id', 'title', 'description', 'price', 'cover_image')->get();
        return Inertia::render('User/Index', ['flipbooks' => $flipbooks]);
    }

    // Mostrar los detalles de un flipbook
    public function show($id)
    {
        $flipbook = Flipbook::findOrFail($id);
        return Inertia::render('User/Show', [
            'flipbook' => $flipbook,
            'csrf_token' => csrf_token(), // Agregar el token CSRF
        ]);
    }

    // Agregar flipbook al carrito
    public function addToCart(Request $request, $id)
    {
        $user = $request->user();
        $flipbook = Flipbook::findOrFail($id);

        $carrito = Carrito::updateOrCreate([
            'user_id' => $user->id,
            'purchasable_id' => $flipbook->id,
            'purchasable_type' => Flipbook::class,
        ], [
            'quantity' => 1,
        ]);

        return redirect()->route('cart.show');
    }


    /**
     * Sirve el PDF desencriptado para impresión.
     * Acceso solo para administradores, compradores o usuarios con permiso de impresión.
     */
    public function serveDecryptedFlipbookForPrint(Request $request, $id)
    {
        try {
            $user     = $request->user();
            $flipbook = Flipbook::findOrFail($id);

            Log::info("🖨 Intentando imprimir flipbook", [
                'user_id'     => $user->id,
                'flipbook_id' => $flipbook->id,
                'flipbook_title' => $flipbook->title,
            ]);

            /* ─────── 1. Validar acceso ─────── */
            $hasPurchased = $user->orders()
                ->whereHas('flipbooks', fn ($q) => $q->where('flipbooks.id', $flipbook->id))
                ->where('status', 'completed')
                ->exists();

            $hasPrintPermission = \App\Models\PrintPermission::where('user_id', $user->id)
                ->where('flipbook_id', $flipbook->id)
                ->whereColumn('prints_used', '<', 'prints_allowed')
                ->exists();

            $hasAccess = $user->is_admin || $hasPurchased || $hasPrintPermission;

            if (! $hasAccess) {
                Log::warning("⛔ Acceso denegado para impresión", [
                    'user_id' => $user->id,
                    'flipbook_id' => $flipbook->id,
                    'hasPurchased' => $hasPurchased,
                    'hasPrintPermission' => $hasPrintPermission,
                ]);
                return response()->json(['error' => 'No tienes permiso para imprimir este flipbook.'], 403);
            }

            /* ─────── 2. Verificar existencia del archivo ─────── */
            if (! Storage::disk('private')->exists($flipbook->file_path)) {
                Log::error("📁 Archivo no encontrado para impresión", [
                    'flipbook_id' => $flipbook->id,
                    'path' => $flipbook->file_path,
                ]);
                return response()->json(['error' => 'Archivo no encontrado.'], 404);
            }

            /* ─────── 3. Desencriptar PDF ─────── */
            $encrypted = Storage::disk('private')->get($flipbook->file_path);

            $decrypted = openssl_decrypt(
                $encrypted,
                'aes-256-cbc',
                hex2bin($flipbook->encryption_key),
                0,
                hex2bin($flipbook->iv)
            );

            if ($decrypted === false) {
                Log::error("🔐 Error al desencriptar PDF", [
                    'flipbook_id' => $flipbook->id,
                    'user_id'     => $user->id,
                ]);
                return response()->json(['error' => 'Error al desencriptar el PDF.'], 500);
            }

            /* ─────── 4. Registrar impresión (opcional) ─────── */
            // Aquí podrías llamar a PrintPermissionController::registerPrint() si deseas registrar el uso.

            /* ─────── 5. Enviar archivo al navegador ─────── */
            Log::info("✅ PDF desencriptado correctamente. Enviando a impresión...", [
                'user_id' => $user->id,
                'flipbook_id' => $flipbook->id,
            ]);

            return response($decrypted, 200)
                ->header('Content-Type', 'application/pdf')
                ->header('Content-Disposition', 'inline; filename="' . $flipbook->title . '.pdf"');

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            Log::error("📕 Flipbook no encontrado", ['flipbook_id' => $id]);
            return response()->json(['error' => 'Flipbook no encontrado.'], 404);

        } catch (\Exception $e) {
            Log::error("❌ Error inesperado en impresión de flipbook", [
                'flipbook_id' => $id,
                'user_id'     => $request->user()->id ?? null,
                'message'     => $e->getMessage(),
            ]);
            return response()->json(['error' => 'Error al procesar el PDF.'], 500);
        }
    }


    
public function getUserFlipbooks(Request $request, $id)
{
    $user = Auth::user();
    if ((int) $id !== $user->id) {
        return response()->json(['error' => 'Unauthorized access'], 403);
    }

    $flipbooks = Flipbook::select(
            'flipbooks.id',
            'flipbooks.title',
            'flipbooks.description',
            'flipbooks.cover_image',
            'flipbooks.created_at',

            // impresiones: si no hay registro aún, asume 5 (PLUS) o 1 (compra manual)
            DB::raw("
                COALESCE(pp.prints_allowed,
                         CASE fu.source
                              WHEN 'manual'      THEN 1
                              WHEN 'purchase'    THEN 1
                              ELSE 5            -- suscripciones PLUS
                         END) AS prints_allowed
            "),
            DB::raw('COALESCE(pp.prints_used, 0) AS prints_used'),

            // de dónde provino la revista (columna en la pivot)
            'fu.source'
        )
        ->join('flipbook_user as fu', function ($join) use ($user) {
            $join->on('flipbooks.id', '=', 'fu.flipbook_id')
                 ->where('fu.user_id', '=', $user->id);
        })
        ->leftJoin('print_permissions as pp', function ($join) use ($user) {
            $join->on('flipbooks.id', '=', 'pp.flipbook_id')
                 ->where('pp.user_id', '=', $user->id);
        })
        ->orderBy('flipbooks.created_at', 'desc')
        ->get();

    return response()->json($flipbooks);
}

    
    //Descarga el json
    public function downloadJson($id)
    {
        $flipbook = Flipbook::findOrFail($id);

        // Limpiar la URL correctamente
        $activationUrl = rtrim($flipbook->activation_url, '/') . '/';

        // Estructura JSON
        $data = [
            [
                "nombre"         => $flipbook->title,
                "certificado"    => $flipbook->certificate,
                "pubid"          => $flipbook->pubid,
                "activation_url" => $activationUrl,
                "activation_code" => $flipbook->activation_code // <-- CAMBIO/CONFIRMACIÓN AQUÍ
            ]
        ];

        // Normalizar el nombre del archivo JSON
        $cleanTitle = preg_replace('/\s+/', '_', trim($flipbook->title));
        $cleanTitle = preg_replace('/^PAF_?/', '', $cleanTitle);
        $filename   = "PAF_{$cleanTitle}.json";

        // Devolver el JSON como archivo descargable
        return response()->streamDownload(function () use ($data) {
            echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }, $filename, [
            'Content-Type' => 'application/json',
            'Content-Disposition' => "attachment; filename=\"{$filename}\""
        ]);
    }


    public function downloadJsonAllForPublication($publicationId)
    {
        $flipbooks = Flipbook::where('publication_id', $publicationId)->get();

        if ($flipbooks->isEmpty()) {
            return redirect()->back()->with('error', 'No se encontraron flipbooks para la publicación indicada.');
        }

        $zipFileName = "flipbooks_publication_{$publicationId}_" . date('Ymd_His') . ".zip";
        $tempFilePath = storage_path("app/public/temp/{$zipFileName}");

        if (!File::exists(dirname($tempFilePath))) {
            File::makeDirectory(dirname($tempFilePath), 0755, true);
        }

        $zip = new ZipArchive();
        if ($zip->open($tempFilePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return redirect()->back()->with('error', 'No se pudo crear el archivo ZIP.');
        }

        foreach ($flipbooks as $flipbook) {
            $activationUrl = rtrim($flipbook->activation_url, '/') . '/';

            $data = [
                [
                    "nombre"         => $flipbook->title,
                    "certificado"    => $flipbook->certificate,
                    "pubid"          => $flipbook->pubid,
                    "activation_url" => $activationUrl,
                    "activation_code" => $flipbook->activation_code // <-- AÑADIR ESTA LÍNEA
                ]
            ];

            $jsonContent = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

            $cleanTitle = preg_replace('/\s+/', '_', trim($flipbook->title));
            $cleanTitle = preg_replace('/^PAF_?/', '', $cleanTitle);
            $jsonFileName = "PAF_{$cleanTitle}.json";

            $zip->addFromString($jsonFileName, $jsonContent);
        }

        $zip->close();

        return response()->download($tempFilePath, $zipFileName)->deleteFileAfterSend(true);
    }


    protected function fanoutFlipbookToActiveSubscribers(Flipbook $flipbook): void
    {
        // Solo suscripciones activas del MISMO publication_id del flipbook
        \App\Models\Subscription::query()
            ->where('status', 'active')
            ->where('end_date', '>', now())
            ->whereHas('subscriptionPlan', function ($q) use ($flipbook) {
                $q->where('publication_id', $flipbook->publication_id);
            })
            ->with(['user', 'subscriptionPlan'])     // para allowsPrint() sin N+1
            ->chunkById(500, function ($subs) use ($flipbook) {
                foreach ($subs as $subscription) {
                    $user = $subscription->user;
                    if (! $user) continue;

                    // 1) ActivationKey (si no existe) con source='subscription'
                    \App\Models\ActivationKey::firstOrCreate(
                        ['user_id' => $user->id, 'flipbook_id' => $flipbook->id],
                        [
                            'key'     => $this->generateActivationKey($flipbook, $user),
                            'source'  => 'subscription',
                            'blocked' => false,
                            'numact'  => 5,  // o lo que defina tu política
                        ]
                    );

                    // 2) Vincular “propiedad” en pivot flipbook_user con source='subscription'
                    $user->ownedFlipbooks()->syncWithoutDetaching([
                        $flipbook->id => ['source' => 'subscription'],
                    ]);

                    // 3) Permiso de impresión inicial SOLO si el plan permite impresión
                    if ($subscription->subscriptionPlan->allowsPrint()) {
                        \App\Models\PrintPermission::firstOrCreate(
                            ['user_id' => $user->id, 'flipbook_id' => $flipbook->id],
                            ['prints_allowed' => 5, 'prints_used' => 0]
                        );
                    }
                }
            });
    }

    
}
