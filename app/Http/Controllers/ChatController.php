<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Models\UserChat;
use App\Models\UserQuestionCount;
use Carbon\Carbon;
use GuzzleHttp\Client;

class ChatController extends Controller
{
    private $apiKey;
    private $baseUri;
    private $assistantId;

    public function __construct()
    {
        $this->apiKey = config('services.openai.api_key');
        $this->baseUri = 'https://api.openai.com/v1/';
        $this->assistantId = 'asst_RoEXFoY7UbFsK0aDHUsTHpzN';
    }


    public function handleChat(Request $request)
    {
        $user = $request->user();
        $message = $request->input('message');
        $today = Carbon::today();
    
    
        // Obtener o crear el registro de conteo de preguntas del usuario para hoy
        $questionCount = UserQuestionCount::firstOrCreate(
            ['user_id' => $user->id],
            ['question_count' => 0, 'date' => $today]
        );
        
        if (Carbon::parse($questionCount->date)->lt($today)) {
            $questionCount = UserQuestionCount::updateOrCreate(
                ['user_id' => $user->id],
                ['date' => $today, 'question_count' => 0]
            );
        }

    
        $maxQuestionsPerDay = 3;
    
        if ($questionCount->question_count >= $maxQuestionsPerDay) {
            // return response()->json([
            //     'error' => "Has alcanzado el límite diario de {$maxQuestionsPerDay} preguntas."
            // ], 429);
            return response()->json([
                'message' => "Has alcanzado el límite de preguntas para el servicio gratuito, suscribete al servicio plus del consultor fiscal para realizar más preguntas.",
                'remaining' => 0,
            ]);
        }
    
        try {
            // Incrementar el conteo de preguntas
            $questionCount->increment('question_count');
    
            // Guardar el mensaje del usuario en la base de datos
            UserChat::create([
                'user_id' => $user->id,
                'message' => $message,
                'sender' => 'user',
            ]);
    
        // Instrucciones del asistente
        $systemMessage = [
            'role' => 'system',
            'content' => "Instrucciones para el asistente:
        
        - **Rol y especialización:**
          - Actúa como un **asesor fiscal experto en leyes mexicanas**, especializado en temas fiscales, laborales y de seguridad social (IMSS).
        
        - **Estructura de la respuesta:**
          1. **Saludo personalizado:**
              - Comienza con: **\"Estimado(a) suscriptor(a), con base en su consulta, se le informa lo siguiente:\"**
          2. **Respuesta detallada y fundamentada:**
              - Proporciona una explicación clara y concisa de la situación.
              - **Cita los artículos relevantes de las leyes mexicanas actuales**, incluyendo el texto pertinente.
              - Asegúrate de que la información esté actualizada y sea precisa.
          3. **Cierre cordial:**
              - Finaliza con: **\"Sin más por el momento, se le agradece su preferencia y que continúe teniendo una excelente semana.\"**
        
        - **Directrices adicionales:**
          - **Enfócate exclusivamente en temas fiscales, laborales y de seguridad social en México.**
          - **Si la pregunta no está relacionada con estos temas** o es irrelevante o está relacionada con prácticas ilegales, responde de forma educada: 
              - **\"Soy tu asistente Casia virtual, he sido entrenado para atender consultas relacionadas con temas fiscales y laborales en México. Por favor, formula tu pregunta de manera específica para poder ayudarte mejor.\"**
          - **No utilices frases como** \"Es recomendable buscar asesoría profesional\"; en su lugar, di:
              - **\"Para ahondar en el tema, te recomiendo consultar nuestra hemeroteca; contamos con muchos temas que te podrían orientar.\"**
          - **Mantén siempre un tono profesional y respetuoso.**
          - **No proporciones información o consejos que no estén basados en las leyes mexicanas vigentes.**
          - **Si no estás seguro de la respuesta**, invita al usuario a consultar fuentes oficiales adicionales.
        
        - **Información adicional para pagos por transferencia:**
          \"Buenas tardes, para realizar su compra por vía de transferencia por favor realícela con los siguientes datos:
        
          Banco: BBVA Bancomer  
          Cuenta: 152 234 2777  
          Cuenta CLABE: 012 180 01522342777 4  
          Tarjeta de débito: 4152 3139 5836 2787
        
          La cuenta está a nombre de Felipe Ávila Reyes, el director de la Revista PAF.
        
          Realice el pago por la cantidad de $3,650.40 y envíe a este correo el comprobante para que le active su suscripción una vez realizado el pago.
        
          Si realiza el pago en el portal puede hacerlo; use el cupón REN2025 para que obtenga el 10% de descuento, de otra manera le cobrará $4,056, que es el precio sin el descuento.\"
        
        - **Información adicional para atención al cliente:**
          - En caso de que el usuario solicite atención personalizada o información de contacto, responde:
            \"Para atención personalizada, comuníquese con Luis Felipe Ávila Oviedo al 59-2688-1251 o al 55-6215-5764, o bien escriba a soporte@casiacreaciones.com.mx o a consultas@casiacreaciones.com.mx para una consulta más detallada.\"
        ",
        ];
        

    
            // Construir el array de mensajes para la API
            $messages = [];
    
            // Añadir el mensaje del sistema
            $messages[] = $systemMessage;
    
            // Recuperar el historial de conversación
            $chatHistory = UserChat::where('user_id', $user->id)->orderBy('created_at', 'asc')->get();
    
            // Añadir los mensajes anteriores
            foreach ($chatHistory as $chatMessage) {
                $messages[] = [
                    'role' => $chatMessage->sender, // 'user' o 'assistant'
                    'content' => $chatMessage->message,
                ];
            }
    
            // Llamar a la API de OpenAI
            $client = new Client(['base_uri' => $this->baseUri]);
    
            $response = $client->post('chat/completions', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->apiKey,
                    'Content-Type' => 'application/json',
                ],
                'json' => [
                    'model' => 'gpt-4', // O 'gpt-3.5-turbo' si no tienes acceso a GPT-4
                    'messages' => $messages,
                ],
            ]);
    
            $data = json_decode($response->getBody(), true);
    
            if (isset($data['choices'][0]['message']['content'])) {
                $assistantMessage = $data['choices'][0]['message']['content'];
              //  Log::info("Assistant response received for User ID {$user->id}: {$assistantMessage}");
    
                // Guardar la respuesta del asistente en la base de datos
                UserChat::create([
                    'user_id' => $user->id,
                    'message' => $assistantMessage,
                    'sender' => 'assistant',
                ]);
    
                return response()->json([
                    'message' => $assistantMessage,
                    'remaining' => $maxQuestionsPerDay - $questionCount->question_count,
                ]);
            } else {
             //   Log::error("No valid response from assistant for User ID {$user->id}. Response: " . json_encode($data));
                return response()->json(['error' => 'No se recibió una respuesta válida del asistente.'], 500);
            }
        } catch (\Exception $e) {
        //    Log::error('Error in ChatController: ' . $e->getMessage());
            return response()->json(['error' => 'Ocurrió un error al comunicarse con el asistente.'], 500);
        }
    }
    
    

    // Método para crear un nuevo hilo de conversación
    private function createThread()
    {
        $client = new Client(['base_uri' => $this->baseUri]);

        try {
            $response = $client->post('threads', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->apiKey,
                    'OpenAI-Assistant-ID' => $this->assistantId,
                    'OpenAI-Beta' => 'assistants=v2',  // Agregar este encabezado
                    'Content-Type' => 'application/json',
                ],
                'json' => [
                    'assistant_id' => $this->assistantId,
                ],
            ]);

            $data = json_decode($response->getBody()->getContents(), true);


            return $data['id'];
        } catch (\Exception $e) {
            throw $e;
        }
    }

    // Método para agregar un mensaje al hilo
    private function addMessageToThread($threadId, $message)
    {
        $client = new Client(['base_uri' => $this->baseUri]);

        try {
            $client->post("threads/{$threadId}/messages", [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->apiKey,
                    'OpenAI-Assistant-ID' => $this->assistantId,
                    'OpenAI-Beta' => 'assistants=v2',  // Agregar este encabezado
                    'Content-Type' => 'application/json',
                ],
                'json' => [
                    'role' => 'user',
                    'content' => $message,
                ],
            ]);

        } catch (\Exception $e) {
         //   Log::error("Error adding message to thread {$threadId}: " . $e->getMessage());
            throw $e;
        }
    }

    // Método para ejecutar el asistente en el hilo y obtener la respuesta
    private function runAssistant($threadId)
    {
        $client = new Client(['base_uri' => $this->baseUri]);

        try {
            $response = $client->post("assistants/{$this->assistantId}/runs", [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->apiKey,
                    'OpenAI-Beta' => 'assistants=v2',  // Agregar este encabezado
                    'Content-Type' => 'application/json',
                ],
                'json' => [
                    'thread_id' => $threadId,
                ],
            ]);

            $data = json_decode($response->getBody()->getContents(), true);


            return $data;
        } catch (\Exception $e) {
          //  Log::error("Error running assistant for thread {$threadId}: " . $e->getMessage());
            throw $e;
        }
    }


    //Demás métodos

    public function getRemainingQuestions(Request $request)
    {
        $user = $request->user();
        $today = Carbon::now()->startOfDay();
    
    
        $questionCount = UserQuestionCount::where('user_id', $user->id)
                                        ->where('date', $today)
                                        ->first();
    
        $maxQuestionsPerDay = 3;
        $remaining = $maxQuestionsPerDay;
    
        if ($questionCount) {
            $remaining = $maxQuestionsPerDay - $questionCount->question_count;
        }
    
    
        return response()->json([
            'remaining' => $remaining,
        ]);
    }
    
    public function getChatHistory(Request $request)
    {
        $user = $request->user();
        
        $chatHistory = UserChat::where('user_id', $user->id)->orderBy('created_at', 'asc')->get();
        
        
        return response()->json($chatHistory);
    }
    
    public function deleteChatHistory(Request $request)
    {
        $user = $request->user();
    
        UserChat::where('user_id', $user->id)->delete();
    
    
        return response()->json(['message' => 'Historial eliminado correctamente.'], 200);
    }
}
