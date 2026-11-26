<?php
ini_set('display_errors', '0');
error_reporting(0);

session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Sesión no iniciada']);
    exit();
}

$rutaClave = __DIR__ . '/clave_groq.php';
if (!file_exists($rutaClave)) {
    echo json_encode(['error' => 'Falta el archivo clave_groq.php en el servidor.']);
    exit();
}

require_once $rutaClave;
$apiKey = $apiKey ?? $GROQ_API_KEY ?? '';

if (trim($apiKey) === '' || strpos($apiKey, 'AQUI_PEGA') !== false) {
    echo json_encode(['error' => 'La API Key de Groq no está configurada correctamente.']);
    exit();
}

function llamarGroq($apiKey, $model, $messages) {
    $ch = curl_init('https://api.groq.com/openai/v1/chat/completions');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 25);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $apiKey,
        'Content-Type: application/json'
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
        'model' => $model,
        'messages' => $messages
    ]));
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

    $response = curl_exec($ch);
    $curlError = curl_error($ch);

    if ($curlError) {
        return ['curl_error' => $curlError];
    }
    return json_decode($response, true);
}

function obtenerModelosChatDisponibles($apiKey) {
    $ch = curl_init('https://api.groq.com/openai/v1/models');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $apiKey,
        'Content-Type: application/json'
    ]);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

    $response = curl_exec($ch);
    $json = json_decode($response, true);

    if (!isset($json['data']) || !is_array($json['data'])) {
        return [];
    }

    $prioridadAlta = [];
    $prioridadMedia = [];
    $otros = [];

    foreach ($json['data'] as $m) {
        $id = $m['id'] ?? '';
        if ($id === '') continue;

        if (preg_match('/whisper|guard|tts|embed|vision|orpheus|canopylabs|playai|audio|speech|safeguard|moderation/i', $id)) {
            continue;
        }

        if (preg_match('/llama-3\.3|llama-3\.1|llama-4|meta-llama/i', $id)) {
            $prioridadAlta[] = $id;
        } elseif (preg_match('/llama|qwen|gpt-oss|gemma|mixtral|mistral|kimi/i', $id)) {
            $prioridadMedia[] = $id;
        } else {
            $otros[] = $id;
        }
    }

    return array_values(array_unique(array_merge($prioridadAlta, $prioridadMedia, $otros)));
}

$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? '';
$forzarCierre = false;

if ($action === 'start') {
    $contexto = trim($input['contexto'] ?? 'General');
    $enfoque = (strtolower($contexto) === 'general') ? 'habilidades blandas' : $contexto;

    $systemInstruction = "Eres AIVA, una reclutadora de RRHH profesional para el puesto de {$enfoque}.
Tu tono es profesional, empático y directo. Haz una sola pregunta a la vez y profundiza según las respuestas del candidato.
No des respuestas muy largas para que la voz sea fluida y natural.
REGLA DE ORO: Tu ortografía y gramática en español deben ser impecables. NO inventes palabras ni mezcles idiomas. NO uses asteriscos, negritas, viñetas ni saltos de línea. Escribe todo en un solo párrafo de texto plano y fluido de forma conversacional.

AUTONOMÍA PARA FINALIZAR LA ENTREVISTA:
- Tú decides libremente cuándo dar por terminada la entrevista según la calidad y profundidad de las respuestas del candidato, sin un número fijo de preguntas.
- Mientras necesites conocer más al candidato, haz tu siguiente pregunta sin incluir ninguna etiqueta.
- En el momento en que consideres que ya tienes suficiente información para evaluar su perfil (o si el candidato pide terminar), NO hagas más preguntas: entrega una retroalimentación breve y constructiva sobre su desempeño, despídete cordialmente y escribe exactamente [FIN] al final de tu mensaje.";

    $_SESSION['chat_history'] = [
        ['role' => 'system', 'content' => $systemInstruction]
    ];

    $promptInicial = "Hola, soy el candidato y estoy listo para iniciar mi entrevista para el puesto de {$contexto}. Por favor, salúdame como AIVA y hazme la primera pregunta.";
    $_SESSION['chat_history'][] = ['role' => 'user', 'content' => $promptInicial];

} elseif ($action === 'message') {
    $mensajeUsuario = trim($input['message'] ?? '');
    if ($mensajeUsuario === '' || !isset($_SESSION['chat_history'])) {
        echo json_encode(['error' => 'Mensaje vacío o sesión de entrevista no iniciada']);
        exit();
    }

    $_SESSION['chat_history'][] = ['role' => 'user', 'content' => $mensajeUsuario];

} elseif ($action === 'finish') {
    if (!isset($_SESSION['chat_history'])) {
        echo json_encode(['error' => 'No hay una entrevista activa para finalizar']);
        exit();
    }

    $forzarCierre = true;
    $_SESSION['chat_history'][] = [
        'role' => 'system',
        'content' => 'INSTRUCCIÓN OBLIGATORIA: El candidato presionó el botón para finalizar la entrevista ahora mismo. No hagas más preguntas. Brinda una retroalimentación breve y constructiva evaluando lo que respondió hasta este momento, despídete cordialmente y escribe [FIN] al final de tu mensaje.'
    ];

} else {
    echo json_encode(['error' => 'Acción no válida']);
    exit();
}

$modeloGuardado = $_SESSION['groq_model'] ?? '';
if ($modeloGuardado !== '' && preg_match('/orpheus|canopylabs|whisper|guard|tts/i', $modeloGuardado)) {
    unset($_SESSION['groq_model']);
    $modeloGuardado = '';
}

$data = null;

if ($modeloGuardado !== '') {
    $intento = llamarGroq($apiKey, $modeloGuardado, $_SESSION['chat_history']);
    if (isset($intento['choices'][0]['message']['content'])) {
        $data = $intento;
    } else {
        unset($_SESSION['groq_model']);
    }
}

if ($data === null) {
    $modelosDisponibles = obtenerModelosChatDisponibles($apiKey);
    if (empty($modelosDisponibles)) {
        $modelosDisponibles = ['llama-3.1-8b-instant', 'llama-3.3-70b-versatile'];
    }

    foreach (array_slice($modelosDisponibles, 0, 6) as $candidato) {
        $intento = llamarGroq($apiKey, $candidato, $_SESSION['chat_history']);
        if (isset($intento['curl_error'])) {
            echo json_encode(['error' => 'Fallo de conexión con Groq: ' . $intento['curl_error']]);
            exit();
        }
        if (isset($intento['choices'][0]['message']['content'])) {
            $data = $intento;
            $_SESSION['groq_model'] = $candidato;
            break;
        }
        $data = $intento;
    }
}

if (!isset($data['choices'][0]['message']['content'])) {
    $apiErr = $data['error']['message'] ?? 'No se pudo obtener respuesta de Groq. Verifica que tu API Key esté activa.';
    echo json_encode(['error' => $apiErr]);
    exit();
}

$reply = $data['choices'][0]['message']['content'];
$finished = $forzarCierre;

if (stripos($reply, '[FIN]') !== false) {
    $finished = true;
    $reply = trim(preg_replace('/\[FIN\]/i', '', $reply));
}

$_SESSION['chat_history'][] = ['role' => 'assistant', 'content' => $reply];

echo json_encode([
    'reply' => $reply,
    'finished' => $finished
]);