<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Flipbook;
use App\Models\ActivationKey;
use App\Models\Subscription;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class ActivationController extends Controller
{
    /**
     * Asigna claves e impresioines a todos los suscriptores activos de la publicación actual.
     */
    public function assignKeyToActiveSubscribers(Flipbook $flipbook)
    {
        $activeSubs = Subscription::where('status', 'active')
            ->where('end_date', '>', Carbon::now())
            ->whereHas('subscriptionPlan', function($q) use ($flipbook) {
                $q->where('publication_id', $flipbook->publication_id)
                ->where('includes_activation_keys', true); // solo los que permiten clave
            })
            ->with('user')
            ->get();

        foreach ($activeSubs as $sub) {
            $user = $sub->user;
            if (!$user) continue;

            $exists = ActivationKey::where('user_id', $user->id)
                ->where('flipbook_id', $flipbook->id)
                ->exists();

            if (! $exists) {
                $key = $this->generateWpStyleActivationKey(
                    $flipbook->title,
                    $user->name ?? '',
                    '',
                    $user->email ?? '',
                    'NoOrder-FlipbookCreation'
                );

                ActivationKey::create([
                    'user_id'     => $user->id,
                    'flipbook_id' => $flipbook->id,
                    'key'         => $key,
                    'source'      => 'subscription',
                    'blocked'     => false,
                    'numact'      => 5,
                ]);

                // 👇 NUEVO: asignar flipbook para acceso/impresión
                //$user->flipbooks()->syncWithoutDetaching([$flipbook->id]); causaba problemas
                $user->ownedFlipbooks()->syncWithoutDetaching([$flipbook->id => ['source' => 'subscription']]);

            }
        }
    }


    /**
     * Asigna clave a un usuario para un flipbook concreto.
     */
    public function assignKeyToUserForFlipbook(User $user, Flipbook $flipbook, $orderId = null)
    {
        $exists = ActivationKey::where('user_id', $user->id)
            ->where('flipbook_id', $flipbook->id)
            ->first();

        if (!$exists) {
            $key = $this->generateWpStyleActivationKey(
                $flipbook->title,
                $user->name ?? '',
                '',
                $user->email ?? '',
                $orderId ?? 'NoOrder'
            );

            ActivationKey::create([
                'user_id'     => $user->id,
                'flipbook_id' => $flipbook->id,
                'key'         => $key,
                'source'      => 'purchase',
                'blocked'     => false,
                'numact'      => 5,
            ]);
        }
    }

    /**
     * Generador de claves estilo WordPress.
     */
    public function generateWpStyleActivationKey(
        string $prodname,
        string $username,
        string $usercomp,
        string $useremail,
        $orderId
    ): string {
        $SB = strtoupper(md5($prodname.$username.$usercomp.$useremail.$orderId.date(DATE_W3C)));
        $SR = date('Ymd')
              . '-' . substr($SB, 1, 4)
              . '-' . substr($SB, 6, 4)
              . '-' . substr($SB, 12, 4);

        return str_replace('0', 'H', $SR);
    }

    /**
     * Activación de EXE: se mantiene la URL sin cambios, sólo se filtra el flipbook por publicación.
     */
    public function activateFlipbook($flipbook_name, Request $request)
    {
        // Limpieza del parámetro
        $flipbook_name = trim($flipbook_name);
        $flipbook_name = basename($flipbook_name); // quita /heactivate.php si viene

        // Log opcional
        Log::debug('🆗 Flipbook solicitado', ['flipbook_name' => $flipbook_name]);

        // Buscar flipbook por activation_code (siempre debería encontrarse aquí)
        $flipbook = Flipbook::where('activation_code', $flipbook_name)
            ->select('id', 'title', 'activation_code', 'pubid', 'certificate')
            ->first();

        if (!$flipbook) {
            return response("Error: Flipbook no encontrado", 404)
                ->header('Content-Type', 'text/plain');
        }

        // Validación de código
        $pubid       = strtoupper(trim($flipbook->pubid));
        $certificate = strtoupper(trim($flipbook->certificate));
        $systid      = strtoupper(trim($request->input('systid')));
        $ukey        = strtoupper(trim($request->input('ukey')));
        $hever       = strtoupper(trim($request->input('hever')));
        $cod         = strtoupper(trim($request->input('cod')));

        $generatedCod = $this->generateCod($systid, $ukey, $pubid);

        if ($generatedCod !== $cod) {
            return response("Error: Código de validación incorrecto", 403)
                ->header('Content-Type', 'text/plain');
        }

        // Activación final
        return $this->finalizarActivacion($ukey, $systid, $request, $flipbook, $certificate);
    }


    private function generateCod($systid, $ukey, $pubid)
    {
        if (!str_starts_with($pubid, '{')) {
            $pubid = '{' . $pubid . '}';
        }

        $baseString   = $systid . $ukey . $pubid . "HE";
        return strtoupper(md5($baseString));
    }

    private function finalizarActivacion($ukey, $systid, Request $request, Flipbook $flipbook, $certificate)
    {
        $name = "User-$ukey";
        $code = $flipbook->activation_code ?: preg_replace('/\s+/', '', $flipbook->title);
        $compname = "Flipbook " . $code;

        // Buscar clave de activación
        $activationKey = ActivationKey::where('key', $ukey)
            ->where('flipbook_id', $flipbook->id)
            ->first();

        // 🔴 No se encontró la clave
        if (!$activationKey) {
            return $this->htmlExeErrorResponse($name, $compname, "No se encontró la clave de activación para este flipbook");
        }

        // ⛔ Clave bloqueada
        if ($activationKey->blocked) {
            return $this->htmlExeErrorResponse($name, $compname, "Clave bloqueada por el sistema");
        }

        // ⚠️ Máximo de activaciones alcanzado
        if ($activationKey->numact < 1) {
            return $this->htmlExeErrorResponse($name, $compname, "Máximo de activaciones alcanzado");
        }

        // ✅ Clave válida, continuar con activación
        $activationKey->numact--;
        $activationKey->lastsystemid = $systid;
        $activationKey->lastip       = $request->ip();
        $activationKey->lastverif    = now();
        $activationKey->save();

        $userCode = $this->generateUserCode($name, $compname, "", $certificate, $systid);

        $response  = "HTMLExe Activation\r\n";
        $response .= "1\r\n";
        $response .= "$name\r\n";
        $response .= "$compname\r\n";
        $response .= "$userCode\r\n";
        $response .= "Activación exitosa\r\n";

        return response($response, 200)
            ->header('Content-Type', 'text/plain; charset=ISO-8859-1');
    }

    private function htmlExeErrorResponse(string $name, string $compname, string $errorMsg)
    {
        // Limpia mensaje (sin tildes ni UTF-8 raros)
        $errorMsg = iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $errorMsg);

        $response  = "HTMLExe Activation\r\n";
        $response .= "0\r\n"; // Código de error
        $response .= "$name\r\n";
        $response .= "$compname\r\n";
        $response .= "ERROR-CODE-000\r\n";
        $response .= "$errorMsg\r\n";

        return response($response, 200)
            ->header('Content-Type', 'text/plain; charset=ISO-8859-1');
    }



    protected function generateUserCode($name, $data1, $data2, $pubid, $systid)
    {
        $Locked = ($systid != "");
        $SA = strtoupper(md5($name.$data1.$data2.$pubid));
        $SB = strtoupper(md5($pubid.$data2));
        $SN = str_replace("H", "0", $systid);

        if ($Locked) {
            $SD = strtoupper(md5($SN.$name.$pubid));
        } else {
            $SD = strtoupper(md5($pubid.$name));
        }

        $S1 = substr($SA, 1, 3).substr($SA, 0, 2);
        $S2 = substr($pubid, 0, 4).substr($SB, 5, 1);
        $S3 = substr($SD, 2, 5);
        $SF = md5($S1.$S2.$S3.$pubid."GDGSOFTWARE");
        $S4 = substr($SF, 1, 5);

        $finalKey = strtoupper($S1."-".$S2."-".$S3."-".$S4);

        return $finalKey;
    }

    /**
     * Activación offline.
     */
    public function generateOfflineActivationKey(Request $request)
    {
        $validated = $request->validate([
            'flipbook_id' => 'required|exists:flipbooks,id',
            'device_id'   => 'required|string|max:100'
        ]);

        $user = $request->user();
        $flipbook = Flipbook::where('id', $validated['flipbook_id'])
            ->forCurrentPublication()
            ->first();

        if (!$flipbook) {
            return response()->json(['message' => 'Flipbook no encontrado para esta publicación.'], 404);
        }

        $actKey = ActivationKey::where('user_id', $user->id)
            ->where('flipbook_id', $flipbook->id)
            ->first();

        if (!$actKey) {
            return response()->json([
                'message' => 'No existe una clave previa para este flipbook en tu cuenta.'
            ], 403);
        }

        if ($actKey->blocked) {
            return response()->json(['message' => 'Clave bloqueada.'], 403);
        }

        if ($actKey->numact < 1) {
            return response()->json(['message' => 'Has alcanzado el máximo de activaciones.'], 403);
        }

        $actKey->numact -= 1;
        $actKey->lastsystemid = $validated['device_id'];
        $actKey->lastverif = now();
        $actKey->save();

        $pubid       = strtoupper(trim($flipbook->pubid));
        $certificate = strtoupper(trim($flipbook->certificate));
        $username    = $user->name ?? ('User-'.$user->id);
        $systemid    = strtoupper(trim($validated['device_id']));

        if (!str_starts_with($pubid, '{')) {
            $pubid = '{' . $pubid . '}';
        }

        $offlineKey = $this->generateUserCode($username, '', '', $certificate, $systemid);

        return response()->json([
            'offline_key' => $offlineKey,
            'username'    => $username,
            'pubid'       => $pubid,
            'certificate' => $certificate,
            'numact_restante' => $actKey->numact
        ]);
    }

    /**
     * Creación de claves de activación manual.
     */
    public function storeManualKeys(Request $request)
    {
        $validatedData = $request->validate([
            'user_id' => 'required|exists:users,id',
            'flipbook_ids' => 'required|array',
            'flipbook_ids.*' => 'exists:flipbooks,id',
        ]);

        try {
            $user = User::findOrFail($request->user_id);

            foreach ($request->flipbook_ids as $flipbookId) {
                $flipbook = Flipbook::where('id', $flipbookId)
                    ->forCurrentPublication()
                    ->first();
                if (!$flipbook) continue;

                $activationKey = ActivationKey::where('user_id', $user->id)
                    ->where('flipbook_id', $flipbookId)
                    ->first();

                if (!$activationKey) {
                    $key = $this->generateWpStyleActivationKey(
                        $flipbook->title,
                        $user->name,
                        '',
                        $user->email,
                        'ManualAdmin'
                    );

                    ActivationKey::create([
                        'user_id' => $user->id,
                        'flipbook_id' => $flipbookId,
                        'key' => $key,
                        'source' => 'manual',
                        'blocked' => false,
                        'numact' => 5,
                    ]);
                }
            }

            return redirect()
                ->back()
                ->with('success', 'Claves de activación creadas y Flipbooks asignados correctamente.');
        } catch (\Exception $e) {
            return redirect()
                ->back()
                ->with('error', 'Ocurrió un error al crear las claves.');
        }
    }

    
}
