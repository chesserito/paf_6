<?php
namespace App\Bot\Conversations;

use BotMan\BotMan\Messages\Conversations\Conversation;
use BotMan\BotMan\Messages\Incoming\Answer;
use Illuminate\Support\Facades\Mail;
use App\Mail\RecoveryCodeMail; // Tu mailable
use App\Models\User;
use App\Models\PasswordToken; // Ejemplo de un modelo para almacenar el token
use Carbon\Carbon;
use Str;

class RecoveryConversation extends Conversation
{
    protected $email;
    protected $tempCode;

    public function run()
    {
        $this->askForEmail();
    }

    // Paso 1: Pedir Email
    public function askForEmail()
    {
        $this->ask('Por favor, escribe tu correo electrónico registrado:', function (Answer $answer) {
            $this->email = $answer->getText();
            
            // Verificar si existe el usuario
            $user = User::where('email', $this->email)->first();
            if (!$user) {
                $this->say('No encuentro un usuario con ese email. Por favor, verifica.');
            } else {
                // Generar un código temporal
                $this->tempCode = strtoupper(Str::random(6));
                $expires = Carbon::now()->addMinutes(10);

                // Guardar en BD (opcional)
                PasswordToken::where('user_id', $user->id)->delete();
                PasswordToken::create([
                    'user_id' => $user->id,
                    'token' => $this->tempCode,
                    'expires_at' => $expires
                ]);

                // Enviar correo
                Mail::to($this->email)->send(new RecoveryCodeMail($this->tempCode));

                $this->say("Te envié una contraseña/código a tu correo. Por favor, revísalo y escríbelo aquí.");
                $this->askForTempCode();
            }
        });
    }

    // Paso 2: Pedir que ingrese el código del correo
    public function askForTempCode()
    {
        $this->ask('Ingresa aquí el código que recibiste por correo:', function(Answer $answer) {
            $codeEntered = $answer->getText();

            // Validar
            $tokenRecord = PasswordToken::where('token', $codeEntered)
                ->where('expires_at','>', Carbon::now())
                ->first();

            if (!$tokenRecord) {
                $this->say('Ese código no es válido o expiró. Intenta de nuevo.');
            } else {
                $this->say('Código válido. Ahora crea tu nueva contraseña.');
                $this->askForNewPassword($tokenRecord);
            }
        });
    }

    // Paso 3: Pedir nueva contraseña
    public function askForNewPassword($tokenRecord)
    {
        $this->ask('Escribe tu nueva contraseña:', function(Answer $answer) use ($tokenRecord) {
            $newPass = $answer->getText();
            $user = $tokenRecord->user;
            if (!$user) {
                $this->say('Ocurrió un problema con el usuario. Intenta de nuevo.');
                return;
            }

            // Guardar la nueva pass
            $user->password = bcrypt($newPass);
            $user->save();

            // Borrar el token
            $tokenRecord->delete();

            $this->say('¡Listo! Tu contraseña ha sido actualizada. Intenta iniciar sesión con ella.');
        });
    }
}
