<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Http\Controllers\FlipbookController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Middleware\AdminMiddleware;
use App\Http\Controllers\SalesController; 
use App\Http\Controllers\OrderController;
use App\Http\Controllers\StoreController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\SubscriptionPlanController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\HemerotecaController;
use App\Http\Controllers\UserDashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\ForcePasswordUpdate;
use App\Http\Controllers\CouponController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\PublicidadController;
use App\Http\Controllers\Auth\ApiAuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\OpenAIChatbotController;
use Illuminate\Support\Facades\Http;
use App\Http\Controllers\ActivationController;
use App\Http\Controllers\ConsultaController;
use App\Http\Controllers\EmailTrackingController;
use App\Http\Controllers\BotManController;
use App\Http\Controllers\PasswordRecoveryController;
use App\Http\Controllers\Admin\PublicationController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Auth\SsoController;
use App\Http\Controllers\UserExportController;



//Inicio desde portal 2
Route::post('/sso/token', [SsoController::class, 'token'])
    ->name('sso.token')
    ->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);


//Google Oauth
Route::get('/auth/google/redirect', [GoogleController::class, 'redirect'])
    ->name('google.redirect');

Route::get('/auth/google/callback', [GoogleController::class, 'callback'])
    ->name('google.callback');

// Middleware para redirigir en caso de error 419
Route::middleware(['web'])->group(function () {
    Route::fallback(function () {
        return redirect('/login')->with('status', 'Su sesión ha expirado, por favor inicie sesión nuevamente.');
    });
});


Route::middleware('auth')->group(function () {

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::patch('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.updatePassword');


    Route::get('/user-flipbooks/viewer/{id}', [FlipbookController::class, 'serveDecryptedFlipbookViewer'])->name('api.user.flipbooks.viewer');

    Route::get('/hemeroteca', [HemerotecaController::class, 'index'])->name('hemeroteca.index');
    Route::get('/hemeroteca/{year}', [HemerotecaController::class, 'getFlipbooksByYear'])->name('hemeroteca.year');
});



Route::get('/flipbooks/{id}/pdf', [FlipbookController::class, 'getDecryptedPdf'])
    ->name('flipbooks.getPdf')
    ->middleware('auth'); // Asegúrate de que la ruta esté protegida por middleware de autenticación


require __DIR__.'/auth.php';



Route::get('/', [HomeController::class, 'index'])->name('home');


Route::get('/public-flipbooks/{id}', [FlipbookController::class, 'publicView'])->name('public.flipbooks.view');

// Main

Route::middleware(['auth', 'verified', ForcePasswordUpdate::class])->group(function () {
    Route::get('/dashboard', [UserDashboardController::class, 'dashboard'])->name('dashboard');
});


// Grupo de rutas para el usuario
Route::middleware(['auth', 'verified'])->group(function () {

    Route::get('/flipbooks', function () {
        return Inertia::render('User/Flipbooks');
    })->name('flipbooks');
    Route::get('/claves', function () {
        return Inertia::render('User/Claves');
    })->name('claves');
    Route::get('/tienda', function () {
        return Inertia::render('Cart/Index');
    })->name('tienda');
    Route::get('/consultor', function () {
        return Inertia::render('User/Consultor');
    })->name('consultor');
});


Route::middleware(['auth', 'verified'])
    ->get('/suscripciones/seleccionar', [HemerotecaController::class, 'selectSubscriptionFlipbooks'])
    ->name('suscripciones.seleccionar');


Route::middleware(['auth'])->group(function () {
    
    Route::get('/pedidos', [OrderController::class, 'index'])->name('user.orders');

    Route::get('/claves', [UserDashboardController::class, 'showActivations'])->name('claves');
    
    Route::post('/activation/offline', [ActivationController::class, 'generateOfflineActivationKey'])
    ->name('activation.offline');
    
    Route::get('/offline-activation', [UserDashboardController::class, 'showOfflineActivation'])
    ->name('offline.activation');
    
    Route::get('/flipbooks', [FlipbookController::class, 'getUserPurchasedFlipbooks']);

    // rutas para tienda
    Route::get('/tienda', [StoreController::class, 'getFlipbooksStore'])->name('tienda.flipbooks');
    Route::get('/tienda/{id}', [FlipbookController::class, 'show'])->name('tienda.show');
    Route::post('/tienda/{id}/add-to-cart', [FlipbookController::class, 'addToCart'])->name('flipbooks.addToCart');
    

    // carrito
    Route::get('/cart', [CartController::class, 'show'])->name('cart.show');
    Route::delete('/cart/{id}', [CartController::class, 'destroy'])->name('cart.destroy');
    Route::post('/cart/checkout', [CartController::class, 'checkout'])->name('cart.checkout');
    Route::post('/suscripciones/{plan}/add-to-cart', [SubscriptionPlanController::class, 'addToCart'])->name('suscripciones.addToCart');

    // proceso de pago
    Route::get('/payment-success', [PaymentController::class, 'paymentSuccess'])->name('payment.success');
    Route::get('/payment/cancel', [PaymentController::class, 'paymentCancel'])->name('payment.cancel');
    Route::post('/process-subscription-payment', [PaymentController::class, 'processSubscriptionPayment'])->name('subscription.payment');
    Route::get('/payment/subscription/success', [PaymentController::class, 'subscriptionPaymentSuccess'])->name('payment.subscription.success');

    // suscripciones
    Route::get('/suscripciones', [SubscriptionPlanController::class, 'indexPublications'])->name('suscripciones.index');
    Route::get('/suscripciones/publicacion/{publicationId}', [SubscriptionPlanController::class, 'showPublicationPlans'])->name('suscripciones.publicacion');


    // rutas del consultor
    Route::post('chat', [ChatController::class, 'handleChat']);
    Route::get('chat/history', [ChatController::class, 'getChatHistory']);
    Route::delete('chat/history', [ChatController::class, 'deleteChatHistory']);
    Route::get('chat/remaining', [ChatController::class, 'getRemainingQuestions']);

    //Ruta facturación
    Route::get('/user/facturacion', [UserDashboardController::class, 'facturacion'])->name('user.facturacion');
    Route::post('/user/facturacion/upload', [UserDashboardController::class, 'uploadFacturacion'])->name('user.facturacion.upload');


    //Ruta de suscripción para el suscriptor
    Route::get('/subscription-flipbooks', [HemerotecaController::class, 'getFlipbooksByYearOrCurrent'])->name('subscription.flipbooks');
    

    // Validación del cupón vía AJAX
    Route::post('/coupons/validate', [CouponController::class, 'validateCoupon'])->name('coupons.validate');
    // Ruta para procesar la compra de la suscripción
    Route::post('/suscripciones/{id}/checkout', [SubscriptionController::class, 'store'])->name('suscripciones.checkout');    


    Route::get('/hemeroteca/{publication}/{year}', [HemerotecaController::class, 'getFlipbooksByPublicationAndYear'])
    ->name('hemeroteca.publication.year');


});


    // Grupo de rutas para el administrador
 Route::middleware(['auth', AdminMiddleware::class])->prefix('admin')->group(function () {
    // Dashboard
    Route::get('/dashboard', function () {
        return Inertia::render('Admin/Dashboard');
    })->name('admin.dashboard');

    // Usuarios
    Route::get('users', [AdminDashboardController::class, 'listUsers'])->name('admin.users.index');
    Route::post('users', [AdminDashboardController::class, 'storeUser'])->name('admin.users.store');
    Route::get('users/create', [AdminDashboardController::class, 'createUser'])->name('admin.users.create');
    Route::get('users/{user}/edit', [AdminDashboardController::class, 'editUser'])->name('admin.users.edit');
    Route::patch('users/{user}', [AdminDashboardController::class, 'updateUser'])->name('admin.users.update');
    Route::delete('users/{user}', [AdminDashboardController::class, 'destroyUser'])->name('admin.users.destroy');
    Route::post('users/{id}/resend-credentials', [AdminDashboardController::class, 'regenerateAndSendUserCredentials']);
    Route::post('users/{id}/copy-credentials', [AdminDashboardController::class, 'copyCredentials']);

    // Categorías
    Route::get('categories', [CategoryController::class, 'index'])->name('admin.categories.index');
    Route::get('categories/create', [CategoryController::class, 'create'])->name('admin.categories.create');
    Route::post('categories', [CategoryController::class, 'store'])->name('admin.categories.store');
    Route::get('categories/{category}/edit', [CategoryController::class, 'edit'])->name('admin.categories.edit');
    Route::put('categories/{category}', [CategoryController::class, 'update'])->name('admin.categories.update');
    Route::delete('categories/{category}', [CategoryController::class, 'destroy'])->name('admin.categories.destroy');

    // Flipbooks
    Route::get('flipbooks', [FlipbookController::class, 'adminIndex'])->name('admin.flipbooks.index');
    Route::get('flipbooks/create', [FlipbookController::class, 'create'])->name('admin.flipbooks.create');
    Route::post('flipbooks', [FlipbookController::class, 'store'])->name('admin.flipbooks.store');
    Route::get('flipbooks/{flipbook}/edit', [FlipbookController::class, 'edit'])->name('admin.flipbooks.edit');
    Route::put('flipbooks/{flipbook}', [FlipbookController::class, 'update'])->name('admin.flipbooks.update');
    Route::delete('flipbooks/{flipbook}', [FlipbookController::class, 'destroy'])->name('admin.flipbooks.destroy');
    Route::get('flipbooks/{id}/json', [FlipbookController::class, 'downloadJson'])->name('admin.flipbooks.downloadJson');

    // Suscripciones / Planes
    Route::get('subscriptions', [SubscriptionPlanController::class, 'index'])->name('admin.subscriptions.index');
    Route::get('subscriptions/create', [SubscriptionPlanController::class, 'create'])->name('admin.subscriptions.create');
    Route::post('subscriptions', [SubscriptionPlanController::class, 'store'])->name('admin.subscriptions.store');
    Route::get('subscriptions/{subscriptionPlan}/edit', [SubscriptionPlanController::class, 'edit'])->name('admin.subscriptions.edit');
    Route::put('subscriptions/{subscriptionPlan}', [SubscriptionPlanController::class, 'update'])->name('admin.subscriptions.update');
    Route::delete('subscriptions/{subscriptionPlan}', [SubscriptionPlanController::class, 'destroy'])->name('admin.subscriptions.destroy');

    // Ventas
    Route::get('sales', [SalesController::class, 'index'])->name('admin.sales.index');
    Route::get('sales/stats', [SalesController::class, 'getStats'])->name('admin.sales.stats');

    // Cupones
    Route::get('coupons', [CouponController::class, 'index'])->name('admin.coupons.index');
    //Route::get('coupons/create', [CouponController::class, 'create'])->name('admin.coupons.create');
    //Route::post('coupons', [CouponController::class, 'store'])->name('admin.coupons.store');
    Route::get('coupons/{coupon}/edit', [CouponController::class, 'edit'])->name('admin.coupons.edit');
    Route::put('coupons/{coupon}', [CouponController::class, 'update'])->name('admin.coupons.update');
    Route::delete('coupons/{coupon}', [CouponController::class, 'destroy'])->name('admin.coupons.destroy');

    Route::get('coupons/create', [CouponController::class,'create'])->name('admin.coupons.create');
    Route::get('publications/{id}/resources', [CouponController::class,'resourcesForPublication']);
    Route::post('coupons', [CouponController::class,'store'])->name('admin.coupons.store');

    // Publicidad
    Route::get('publicidad', [PublicidadController::class, 'index'])->name('admin.publicidad.index');
    Route::get('publicidad/create', [PublicidadController::class, 'create'])->name('admin.publicidad.create');
    Route::post('publicidad', [PublicidadController::class, 'store'])->name('admin.publicidad.store');
    Route::get('publicidad/{campaign}', [PublicidadController::class, 'show'])->name('admin.publicidad.show');
    Route::delete('publicidad/{campaign}', [PublicidadController::class, 'destroy'])->name('admin.publicidad.destroy');

    // Publicaciones (CRUD)
    Route::get('publications', [\App\Http\Controllers\Admin\PublicationController::class, 'index'])->name('admin.publications.index');
    Route::get('publications/create', [\App\Http\Controllers\Admin\PublicationController::class, 'create'])->name('admin.publications.create');
    Route::post('publications', [\App\Http\Controllers\Admin\PublicationController::class, 'store'])->name('admin.publications.store');
    Route::get('publications/{publication}/edit', [\App\Http\Controllers\Admin\PublicationController::class, 'edit'])->name('admin.publications.edit');
    Route::put('publications/{publication}', [\App\Http\Controllers\Admin\PublicationController::class, 'update'])->name('admin.publications.update');
    Route::delete('publications/{publication}', [\App\Http\Controllers\Admin\PublicationController::class, 'destroy'])->name('admin.publications.destroy');

    // Claves manuales
    Route::get('manual-keys', [AdminDashboardController::class, 'showManualKeyCreator'])->name('admin.manual-keys.create');
    Route::get('manual-keys/search-user', [AdminDashboardController::class, 'searchUserByEmail'])->name('admin.manual-keys.searchUser');
    Route::get('manual-keys/search-flipbooks', [AdminDashboardController::class, 'searchFlipbooksByTitle'])->name('admin.manual-keys.searchFlipbooks');
    Route::post('manual-keys', [AdminDashboardController::class, 'storeManualKeys'])->name('admin.manual-keys.store');

    // Activación de claves
    Route::get('activation-keys/view', [AdminDashboardController::class, 'showUserActivations'])->name('admin.activation-keys.view');
    Route::get('activation-keys/get-activations', [AdminDashboardController::class, 'getUserActivationsByEmail'])->name('admin.activation-keys.getUserActivations');

    //Elimina revistas asignadas
    // Eliminar (desasignar) una revista de un usuario
    Route::delete(
        'users/{user}/magazines/{flipbook}',
        [AdminDashboardController::class, 'removeMagazineFromUser']
    )->name('admin.users.magazines.remove');

    // Consultas admin
    Route::get('consultas/lista', [ConsultaController::class, 'obtenerConsultas']);
    Route::get('consultas', [ConsultaController::class, 'index'])->name('admin.consultas.index');
    Route::get('consultas/export', [ConsultaController::class, 'exportCsv'])->name('admin.consultas.export');

    // Correos enviados
    Route::get('mails', function () { return Inertia::render('Admin/Mail/Index'); })->name('admin.mails.index');
    Route::get('emails', [EmailTrackingController::class, 'getEmails']);
    Route::post('resend/{id}', [EmailTrackingController::class, 'resendEmail']);

    //DEscargar todos los json de una sola publicación
    Route::get('flipbooks/download-json-all/{publicationId}', [FlipbookController::class, 'downloadJsonAllForPublication'])
        ->name('admin.flipbooks.downloadJsonAllForPublication');

    Route::get('flipbooks/download-json-all/{publicationId}', [FlipbookController::class, 'downloadJsonAllForPublication'])
        ->name('admin.flipbooks.downloadJsonAllForPublication');    
    
    // 📤 Exportar usuarios por tipo de suscripción
    Route::prefix('export')->group(function () {
        Route::get('/users/active', [UserExportController::class, 'exportActive'])->name('admin.export.users.active');
        Route::get('/users/without', [UserExportController::class, 'exportWithout'])->name('admin.export.users.without');
        Route::get('/users/expiring', [UserExportController::class, 'exportExpiring'])->name('admin.export.users.expiring');
    });



});


// Rutas para visualizar el visor PDF.js
Route::get('pdf-viewer', function () {
    return view('pdfjs.web.viewer'); // Asegúrate de que 'viewer' es la ruta correcta hacia tu archivo
})->name('pdf.viewer');

// Ruta para servir archivos estáticos como PDF worker desde el directorio public/pdfjs
Route::get('pdfjs/{file}', function ($file) {
    $path = public_path("pdfjs/$file");
    if (file_exists($path)) {
        return response()->file($path);
    }
    abort(404);
})->where('file', '.*')->name('pdf.serve');


// Rutas para actualiza datos y contraseña
Route::get('/password/update', [UserController::class, 'showPasswordUpdateForm'])->name('password.update');
Route::post('/password/update', [UserController::class, 'updatePassword']);

// Ruta para la vista de Términos y Condiciones accesible para todos
Route::get('/terminos', function () {
    return Inertia::render('Terminos');
})->name('terminos');

// Ruta para la vista de Aviso de Privacidad accesible para todos
Route::get('/aviso-de-privacidad', function () {
    return Inertia::render('AvisoPrivacidad');
})->name('aviso.privacidad');

// Ruta para descargar la publicidad (PDF)
Route::get('descargar/publicidad/{filename}', [PublicidadController::class, 'download'])->name('descargar.publicidad');

// Ruta para rastrear los clics en campañas
Route::get('track-click/{campaign}', [PublicidadController::class, 'trackClick'])->name('track.click');

//Ruta para descargar directamente el archivo
Route::get('/download/latest', function () {
    $filePath = 'downloads/ImpresoraPAF.exe';

    if (!Storage::disk('public')->exists($filePath)) {
        return response()->json(['error' => 'File not found'], 404);
    }
           
    //return Storage::disk('public')->download($filePath, 'ImpresoraPAF.exe');
    $fullPath = Storage::disk('public')->path($filePath);
    return response()->download($fullPath, 'ImpresoraPAF.exe');
})->name('download.latest');

//Route::post('/api/chatbot', [ChatbotController::class, 'handleMessage']);

Route::post('/api/openai-chatbot', [OpenAIChatbotController::class, 'handleMessage']);


Route::get('/404', function () {
    return Inertia::render('Auth/Login'); 
})->name('404');
Route::get('/error/{code}', function ($code) {
    return Inertia::render('Auth/Login', ['code' => $code]);
})->name('error');


// Ruta para ver los demos
Route::get('/flipbooks-demo', [FlipbookController::class, 'getDemoFlipbooks'])->name('flipbooks.demo');

// Ruta para la tienda de muestra
Route::get('/tiendahome', [\App\Http\Controllers\TiendaController::class, 'publicIndex'])
    ->name('tiendahome.flipbooks');

Route::get('/tiendahome/{flipbook:slug}', [\App\Http\Controllers\TiendaController::class, 'publicShow'])
    ->name('tiendahome.flipbooks.show');





Route::domain('{publication}.revistapaf.com')
    ->middleware(['web', 'detect.publication'])
    ->group(function () {
        Route::get('/tienda', [\App\Http\Controllers\TiendaController::class, 'index'])->name('tienda.index');
        Route::get('/tienda/{flipbook:slug}', [\App\Http\Controllers\TiendaController::class, 'show'])->name('tienda.show');
    });




//Ruta para enviar preguntas 
Route::post('/consultas/enviar', [ConsultaController::class, 'enviarConsulta']);

//ruta para las preguntas
Route::get('/consultas', function () {
    return Inertia::render('Consultas');
});


//Ruta para cuando el usuario abra el correo
Route::get('/track-email', [EmailTrackingController::class, 'track'])->name('email.track');

//ruta para botman
Route::match(['get', 'post'], '/botman', [BotManController::class, 'handleRequest']);
Route::post('/recovery/start', [PasswordRecoveryController::class, 'sendRecoveryCode']);
Route::post('/recovery/verify', [PasswordRecoveryController::class, 'verify']);
Route::post('/recovery/update', [PasswordRecoveryController::class, 'update']);

Route::post('/', [\App\Http\Controllers\PaymentController::class, 'handleIPN'])->name('paypal_ipn');

Route::domain('{subdomain}.revistapaf.test')
     ->middleware(['web','detect.publication'])   
     ->group(base_path('routes/publication.php'));
