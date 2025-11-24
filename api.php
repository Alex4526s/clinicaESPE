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

function json_response($data, int $status = 200) {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

/* ====== FUNCIONES CHATBOT ====== */
function normalizar_chat($texto) {
    $texto = mb_strtolower($texto, 'UTF-8');
    $buscar  = ['á','é','í','ó','ú','ñ'];
    $reempl  = ['a','e','i','o','u','n'];
    return str_replace($buscar, $reempl, $texto);
}

function responder_chatbot_api($texto, $conn) {
    $texto_original = trim($texto);
    if ($texto_original === '') {
        return "Por favor, escribe al menos un síntoma para poder ayudarte. 😊";
    }

    $texto_normal = normalizar_chat($texto_original);

    // Hacer más “inteligente”
    $texto_normal = str_replace(
        [
            'me duele',
            'duele',
            'tengo dolor en',
            'tengo dolor de',
            'siento dolor en',
            'siento dolor de',
            'siento molestia en',
            'me molesta',
            'molestia en'
        ],
        [
            'dolor',
            'dolor',
            'dolor',
            'dolor',
            'dolor',
            'dolor',
            'dolor',
            'dolor',
            'dolor'
        ],
        $texto_normal
    );

    $stopwords = ['de','la','el','y','o','en','con','para','por','del','al','los','las','un','una','unos','unas'];

    $sql = "
        SELECT s.palabra_clave, e.nombre AS especialidad
        FROM sintomas_especialidad s
        JOIN especialidades e ON e.id = s.especialidad_id
    ";
    $res = $conn->query($sql);
    $encontradas = [];

    if ($res && $res->num_rows > 0) {
        while ($row = $res->fetch_assoc()) {
            $clave_normal = normalizar_chat($row['palabra_clave']);
            $palabras = preg_split('/\s+/', $clave_normal);

            $coincide = true;
            foreach ($palabras as $pal) {
                $pal = trim($pal);
                if ($pal === '') continue;
                if (in_array($pal, $stopwords)) continue;

                if (mb_strpos($texto_normal, $pal, 0, 'UTF-8') === false) {
                    $coincide = false;
                    break;
                }
            }

            if ($coincide) {
                $esp = $row['especialidad'];
                if (!in_array($esp, $encontradas)) {
                    $encontradas[] = $esp;
                }
            }
        }
    }

    if (count($encontradas) == 1) {
        return "Según lo que nos comentas, te recomendamos la especialidad de "
             . "<strong>" . htmlspecialchars($encontradas[0]) . "</strong>.";
    } elseif (count($encontradas) > 1) {
        $lista = implode(', ', array_map('htmlspecialchars', $encontradas));
        return "Tus síntomas podrían corresponder a estas especialidades: "
             . "<strong>$lista</strong>.<br>Te sugerimos iniciar con Medicina General.";
    } else {
        // Guardamos el fallo para entrenar luego
        $texto_safe = $conn->real_escape_string($texto_original);
        @$conn->query("INSERT INTO chatbot_fallos (pregunta) VALUES ('$texto_safe')");

        return "No puedo identificar una especialidad exacta para esos síntomas. "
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

    /* ============ LOGIN ============ */
    case 'login':
        if ($method === 'POST') {
            if (!is_array($inputData)) json_response(['error' => 'JSON inválido'], 400);

            $email    = trim($inputData['email'] ?? '');
            $password = $inputData['password'] ?? '';

            if ($email === '' || $password === '') {
                json_response(['error' => 'Faltan email o contraseña'], 422);
            }

            $stmt = $conn->prepare("SELECT id, nombre, email, password, rol FROM usuarios WHERE email = ? LIMIT 1");
            if (!$stmt) json_response(['error' => 'Error interno'], 500);

            $stmt->bind_param("s", $email);
            $stmt->execute();
            $res = $stmt->get_result();

            if ($res && $res->num_rows > 0) {
                $user = $res->fetch_assoc();
                if (password_verify($password, $user['password'])) {
                    $_SESSION['id']     = $user['id'];
                    $_SESSION['nombre'] = $user['nombre'];
                    $_SESSION['rol']    = $user['rol'];

                    json_response([ 
                        'ok'   => true,
                        'msg'  => 'Login correcto',
                        'user' => [
                            'id'     => $user['id'],
                            'nombre' => $user['nombre'],
                            'email'  => $user['email'],
                            'rol'    => $user['rol']
                        ]
                    ]);
                } else {
                    json_response(['error' => 'Contraseña incorrecta'], 401);
                }
            } else {
                json_response(['error' => 'Usuario no encontrado'], 404);
            }
        } else {
            json_response(['error' => 'Método no permitido para login'], 405);
        }
        break;

    /* ============ REGISTRO PACIENTE ============ */
    case 'registro_paciente':
        if ($method === 'POST') {
            if (!is_array($inputData)) json_response(['error' => 'JSON inválido'], 400);

            $nombre   = trim($inputData['nombre'] ?? '');
            $email    = trim($inputData['email'] ?? '');
            $password = $inputData['password'] ?? '';

            if ($nombre === '' || $email === '' || $password === '') {
                json_response(['error' => 'Todos los campos son obligatorios'], 422);
            }

            $passHash = password_hash($password, PASSWORD_DEFAULT);
            $rol      = 'paciente';

            $sql = "INSERT INTO usuarios (nombre, email, password, rol)
                    VALUES ('$nombre', '$email', '$passHash', '$rol')";
            if ($conn->query($sql)) {
                json_response(['ok' => true, 'msg' => 'Paciente registrado correctamente.'], 201);
            } else {
                json_response(['error' => 'No se pudo registrar', 'detalles' => $conn->error], 500);
            }
        } else {
            json_response(['error' => 'Método no permitido para registro'], 405);
        }
        break;

    /* ============ USUARIOS (solo GET para listar) ============ */
    case 'usuarios':
        if ($method === 'GET') {
            $rol = $_GET['rol'] ?? null;
            $sql = "SELECT id, nombre, email, rol, especialidad_id FROM usuarios";
            if ($rol) {
                $rol_safe = $conn->real_escape_string($rol);
                $sql .= " WHERE rol = '$rol_safe'";
            }
            $res = $conn->query($sql);
            $data = [];
            if ($res) {
                while ($row = $res->fetch_assoc()) {
                    $data[] = $row;
                }
            }
            json_response($data);
        } else {
            json_response(['error' => 'Método no permitido para usuarios'], 405);
        }
        break;

    /* ============ ESPECIALIDADES (GET) ============ */
    case 'especialidades':
        if ($method === 'GET') {
            $res = $conn->query("SELECT id, nombre FROM especialidades ORDER BY nombre");
            $data = [];
            if ($res) {
                while ($row = $res->fetch_assoc()) {
                    $data[] = $row;
                }
            }
            json_response($data);
        } else {
            json_response(['error' => 'Método no permitido para especialidades'], 405);
        }
        break;

    /* ============ CITAS (GET / POST create / POST update-delete) ============ */
    case 'citas':
        if ($method === 'GET') {
            $where = [];

            if (isset($_GET['paciente_id'])) {
                $idp = (int) $_GET['paciente_id'];
                $where[] = "c.paciente_id = $idp";
            }
            if (isset($_GET['doctor_id'])) {
                $idd = (int) $_GET['doctor_id'];
                $where[] = "c.doctor_id = $idd";
            }
            if (isset($_GET['id'])) {
                $cid = (int) $_GET['id'];
                $where[] = "c.id = $cid";
            }
            // 🔹 filtro por fecha para poder pedir las citas de un doctor en un día concreto
            if (isset($_GET['fecha'])) {
                $fecha_safe = $conn->real_escape_string($_GET['fecha']);
                $where[] = "c.fecha = '$fecha_safe'";
            }

            $sql = "SELECT c.id, c.paciente_id, p.nombre AS paciente_nombre,
                           c.doctor_id, d.nombre AS doctor_nombre,
                           c.fecha, c.hora, c.estado, c.motivo,
                           e.nombre AS especialidad
                    FROM citas c
                    JOIN usuarios p ON p.id = c.paciente_id
                    JOIN usuarios d ON d.id = c.doctor_id
                    LEFT JOIN especialidades e ON e.id = d.especialidad_id";

            if (count($where) > 0) {
                $sql .= " WHERE " . implode(' AND ', $where);
            }

            $sql .= " ORDER BY c.fecha, c.hora";

            $res = $conn->query($sql);
            $data = [];
            if ($res) {
                while ($row = $res->fetch_assoc()) {
                    $data[] = $row;
                }
            }
            json_response($data);

        } elseif ($method === 'POST') {
            if (!is_array($inputData)) json_response(['error' => 'JSON inválido'], 400);

            $accion = $inputData['accion'] ?? 'crear';

            // CREAR
            if ($accion === 'crear') {
                $paciente_id = (int) ($inputData['paciente_id'] ?? 0);
                $doctor_id   = (int) ($inputData['doctor_id'] ?? 0);
                $fecha       = $conn->real_escape_string($inputData['fecha'] ?? '');
                $hora        = $conn->real_escape_string($inputData['hora'] ?? '');
                $motivo      = $conn->real_escape_string($inputData['motivo'] ?? '');

                if ($paciente_id <= 0 || $doctor_id <= 0 || $fecha === '' || $hora === '') {
                    json_response(['error' => 'Faltan datos obligatorios'], 422);
                }

                // 🔹 Validar que no exista otra cita con mismo doctor + fecha + hora
                $stmt = $conn->prepare("SELECT COUNT(*) AS t FROM citas WHERE doctor_id = ? AND fecha = ? AND hora = ?");
                if (!$stmt) {
                    json_response(['error' => 'Error interno al validar cita'], 500);
                }
                $stmt->bind_param("iss", $doctor_id, $fecha, $hora);
                $stmt->execute();
                $resCheck = $stmt->get_result();
                $rowCheck = $resCheck->fetch_assoc();
                if ((int)$rowCheck['t'] > 0) {
                    json_response([
                        'error' => 'El horario seleccionado ya está ocupado para este doctor.',
                        'code'  => 'HORARIO_OCUPADO'
                    ], 409);
                }

                $sql = "INSERT INTO citas (paciente_id, doctor_id, fecha, hora, motivo, estado)
                        VALUES ($paciente_id, $doctor_id, '$fecha', '$hora', '$motivo', 'pendiente')";
                if ($conn->query($sql)) {
                    json_response(['ok'=>true,'msg'=>'Cita creada','id'=>$conn->insert_id],201);
                } else {
                    json_response(['error'=>'No se pudo crear la cita','detalles'=>$conn->error],500);
                }
            }

            // EDITAR
            if ($accion === 'editar') {
                $id          = (int) ($inputData['id'] ?? 0);
                $fecha       = $conn->real_escape_string($inputData['fecha'] ?? '');
                $hora        = $conn->real_escape_string($inputData['hora'] ?? '');
                $motivo      = $conn->real_escape_string($inputData['motivo'] ?? '');
                if ($id <= 0 || $fecha === '' || $hora === '') {
                    json_response(['error' => 'Datos incompletos para editar'], 422);
                }

                // (opcional) aquí también podrías validar choque de horarios

                $sql = "UPDATE citas 
                        SET fecha='$fecha', hora='$hora', motivo='$motivo'
                        WHERE id=$id AND estado='pendiente'";
                if ($conn->query($sql) && $conn->affected_rows >= 0) {
                    json_response(['ok'=>true,'msg'=>'Cita actualizada']);
                } else {
                    json_response(['error'=>'No se pudo actualizar la cita'],500);
                }
            }

            // ELIMINAR
            if ($accion === 'eliminar') {
                $id = (int) ($inputData['id'] ?? 0);
                if ($id <= 0) json_response(['error'=>'ID inválido'],422);
                $sql = "DELETE FROM citas WHERE id=$id";
                if ($conn->query($sql) && $conn->affected_rows > 0) {
                    json_response(['ok'=>true,'msg'=>'Cita eliminada']);
                } else {
                    json_response(['error'=>'No se pudo eliminar la cita'],500);
                }
            }

            json_response(['error'=>'Acción no reconocida'],400);
        } else {
            json_response(['error' => 'Método no permitido para citas'], 405);
        }
        break;

    /* ============ CHATBOT ============ */
    case 'chatbot':
        if ($method === 'POST') {
            if (!is_array($inputData)) json_response(['error' => 'JSON inválido'],400);
            $mensaje = $inputData['mensaje'] ?? '';
            $resp    = responder_chatbot_api($mensaje, $conn);
            json_response(['ok'=>true,'pregunta'=>$mensaje,'respuesta'=>$resp]);
        } elseif ($method === 'GET') {
            json_response(['ok' => true, 'msg' => 'Hola, ¿en qué puedo ayudarte? Por favor, envía un síntoma y te recomendaré una especialidad.']);
        } else {
            json_response(['error' => 'Método no permitido para chatbot'],405);
        }
        break;

    default:
        json_response([ 
            'error' => 'Recurso no encontrado', 
            'ejemplos' => [ 
                'POST api.php?resource=login',
                'POST api.php?resource=registro_paciente',
                'GET  api.php?resource=usuarios&rol=doctor',
                'GET  api.php?resource=especialidades',
                'GET  api.php?resource=citas&paciente_id=1',
                'POST api.php?resource=citas (accion=crear/editar/eliminar)',
                'POST api.php?resource=chatbot'
            ] 
        ], 404);
}
