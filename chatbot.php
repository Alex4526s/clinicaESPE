<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once 'conexion.php';

// Respuesta JSON
function json_response($data, int $status = 200) {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

/* ====== FUNCIONES CHATBOT ====== */
function normalizar_chat($texto) {
    $texto = mb_strtolower($texto, 'UTF-8');
    
    // Sustituir las letras acentuadas
    $buscar  = ['á','é','í','ó','ú','ñ'];
    $reempl  = ['a','e','i','o','u','n'];
    $texto = str_replace($buscar, $reempl, $texto);

    // Normalización de palabras en singular y plural
    $texto = str_replace(['manos'], ['mano'], $texto);  // Convertir "manos" a "mano"
    
    // Normalizar otras variaciones de síntomas comunes
    $texto = str_replace(
        [
            'me duele', 'duele', 'tengo dolor en', 'tengo dolor de', 'siento dolor en', 'siento dolor de', 
            'siento molestia en', 'me molesta', 'molestia en'
        ],
        ['dolor', 'dolor', 'dolor', 'dolor', 'dolor', 'dolor', 'dolor', 'dolor', 'dolor'],
        $texto
    );

    return $texto;
}

// Función para comparar texto similar
function obtener_similitudes($texto_usuario, $conn) {
    $sql = "SELECT s.palabra_clave, e.nombre AS especialidad FROM sintomas_especialidad s
            JOIN especialidades e ON e.id = s.especialidad_id";
    $res = $conn->query($sql);
    $encontradas = [];

    if ($res && $res->num_rows > 0) {
        while ($row = $res->fetch_assoc()) {
            $clave_normal = normalizar_chat($row['palabra_clave']);
            $similitud = levenshtein($texto_usuario, $clave_normal); // calcula similitud con levenshtein()

            if ($similitud <= 3) { // el umbral de similitud puede ajustarse según tus necesidades
                $encontradas[] = $row['especialidad'];
            }
        }
    }

    return $encontradas;
}

// Función principal del chatbot
function responder_chatbot_api($texto, $conn) {
    $texto_original = trim($texto);
    if ($texto_original === '') {
        return "Por favor, escribe al menos un síntoma para poder ayudarte. 😊";
    }

    $texto_normal = normalizar_chat($texto_original);

    // Obtenemos las especialidades basadas en palabras similares
    $especialidades_similares = obtener_similitudes($texto_normal, $conn);

    // Si encontramos especialidades
    if (count($especialidades_similares) == 1) {
        return "Según lo que nos comentas, te recomendamos la especialidad de "
             . "<strong>" . htmlspecialchars($especialidades_similares[0]) . "</strong>.";
    } elseif (count($especialidades_similares) > 1) {
        $lista = implode(', ', array_map('htmlspecialchars', $especialidades_similares));
        return "Tus síntomas podrían corresponder a estas especialidades: "
             . "<strong>$lista</strong>.<br>Te sugerimos iniciar con Medicina General.";
    } else {
        // Guardamos el fallo para entrenamiento posterior
        $texto_safe = $conn->real_escape_string($texto_original);
        @$conn->query("INSERT INTO chatbot_fallos (pregunta) VALUES ('$texto_safe')");

        return "No pude identificar una especialidad exacta para esos síntomas. "
             . "Te sugiero iniciar con <strong>Medicina General</strong> para una valoración inicial.";
    }
}

/* ====== PARÁMETROS GENERALES ====== */
$resource  = $_GET['resource'] ?? '';
$method    = $_SERVER['REQUEST_METHOD'];
$inputJSON = file_get_contents('php://input');
$inputData = json_decode($inputJSON, true);

/* ====== ROUTER ====== */
switch ($resource) {
    /* ============ CHATBOT ============ */
    case 'chatbot':
        if ($method === 'POST') {
            if (!is_array($inputData)) json_response(['error' => 'JSON inválido'], 400);
            $mensaje = $inputData['mensaje'] ?? '';
            $resp    = responder_chatbot_api($mensaje, $conn);
            json_response(['ok'=>true,'pregunta'=>$mensaje,'respuesta'=>$resp]);
        } else {
            json_response(['error' => 'Método no permitido para chatbot'], 405);
        }
        break;

    default:
        json_response([
            'error' => 'Recurso no encontrado',
            'ejemplos' => [
                'POST api.php?resource=chatbot'
            ]
        ], 404);
}
?>
