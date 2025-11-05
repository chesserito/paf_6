<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\ChatbotLog;

class OpenAIChatbotController extends Controller
{
    public function handleMessage(Request $request)
    {
        $message = strtolower(trim($request->input('message')));
        $isOpenQuestion = $request->input('isOpenQuestion', false); // Recibe el indicador de pregunta abierta
        $userId = Auth::id(); // Obtener el usuario autenticado si está logueado
    
        // Guardar en la base de datos la pregunta REAL del usuario
        ChatbotLog::create([
            'user_id' => $userId,
            'question' => $message
        ]);
    
        // Si es una pregunta abierta, devolver el mensaje adecuado
        if ($isOpenQuestion) {
            return response()->json([
                'reply' => 'El equipo de soporte trabajará en su solicitud.',
                'options' => ['Menú Principal']
            ]);
        }
        
        // Opciones predefinidas con respuestas automáticas
        $predefinedResponses = [
            'realizar una compra' => [
                'reply' => "Para adquirir una suscripción, primero debe registrarse o ingresar en este portal, luego vaya a la sección 'Tienda' o 'Suscribase', seleccione 'Ver detalles' y luego 'Agregar al carrito'. Dé clic en 'Ir al carrito' para concluir con la compra. Es necesario tener una cuenta PayPal, o puede registrarse.",
                'options' => [],
            ],
            'realizar un pago' => [
                'reply' => 'Dentro del portal, vaya a la sección Tienda y luego haga clic en el icono del carrito de compras, ahí podrá finalizar su compra.<br> También puede utilizar el siguiente enlace:<br> https://paypal.me/casiacrea?country.x=MX&locale.x=es_XC<br> ahí, utilice su cuenta PayPal o regístrese, de clic en el botón Enviar y agregue la cantidad a pagar así como una referencia (tipo de suscripción y su nombre), relacione una tarjeta bancaria y siga las instrucciones para finalizar la compra.',
            ],
            'conocer promociones' => [
                'reply' => 'Promociones actuales:<br> - Suscripción Anual Plus: $3,650 (antes $4,056)<br> - Usa el cupón REN2025 para obtener el descuento.',
            ],
            'conozca las suscripciones' => [
                'reply' => 'Electrónica Básica:<br> - Acceso a revistas nuevas<br> - Hemeroteca<br> - Consultor Fiscal Online<br> Electrónica Plus:<br> - Todo lo anterior<br> - Impresión de revistas<br> - Activación de revistas Offline<br> - Soporte técnico',
            ],
        ];

        if (array_key_exists($message, $predefinedResponses)) {
            return response()->json($predefinedResponses[$message]);
        }

        // Pregunta abierta
        if ($message === 'realice una pregunta') {
            return response()->json([
                'reply' => 'El equipo de soporte trabajará en su solicitud.',
                'options' => ['Menú Principal']
            ]);
        }

        return response()->json([
            'reply' => 'Lo siento, no tengo información sobre ese tema. Puede elegir una de las opciones disponibles.',
            'options' => array_keys($predefinedResponses),
        ]);
    }
}