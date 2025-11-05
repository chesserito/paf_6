<?php

namespace App\Http\Controllers;

use BotMan\BotMan\BotMan;
use Illuminate\Http\Request;
use BotMan\BotMan\BotManFactory;
use BotMan\BotMan\Drivers\DriverManager;
use BotMan\Drivers\Web\WebDriver;

class BotManController extends Controller
{
    public function handleRequest()
    {
        $botman = app('botman');

        // Escuchar mensajes
        $botman->hears('hola', function (BotMan $bot) {
            $bot->reply('¡Hola! Soy Casia, tu asistente de la revista PAF. ¿En qué puedo ayudarte hoy?');
        });

        // Escuchar "recuperar contraseña"
        $botman->hears('recuperar contraseña', function (BotMan $bot) {
            $bot->reply('Para recuperar tu contraseña, por favor proporciona tu email.');
            $bot->ask('Escribe tu correo electrónico:', function($answer, $conversation) {
                $email = $answer->getText();
                // Aquí llamamos al controlador de Laravel para generar el código
                $request = new \Illuminate\Http\Request();
                $request->replace(['email' => $email]);
                $ctrl = new PasswordRecoveryController();
                $response = $ctrl->sendRecoveryCode($request);

                if ($response->getStatusCode() == 200) {
                    $this->bot->reply('Se ha enviado un código a tu correo. Ingrésalo cuando lo recibas.');
                } else {
                    $this->bot->reply('No he encontrado un usuario con ese email.');
                }
            });
        });

        $botman->listen();
    }
}
