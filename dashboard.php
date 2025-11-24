<?php
session_start();
include "conexion.php";

if (!isset($_SESSION['rol'])) {
    header("Location: login.php");
    exit();
}

$rol    = $_SESSION['rol'];
$id     = $_SESSION['id'];
$nombre = $_SESSION['nombre'];

$msg = "";
$error = "";

/* ============================================
   ACCIONES GET SOLO ADMIN (ELIMINAR COSAS)
   ============================================ */
if ($rol == 'admin' && isset($_GET['accion'])) {
    $accion = $_GET['accion'];

    // Eliminar especialidad
    if ($accion == 'eliminar_especialidad' && isset($_GET['id'])) {
        $espId = intval($_GET['id']);
        $sql = "DELETE FROM especialidades WHERE id = $espId";
        if ($conn->query($sql) === TRUE) {
            $msg = "Especialidad eliminada correctamente.";
        } else {
            $error = "No se pudo eliminar la especialidad (puede tener doctores asociados).";
        }
    }

    // Eliminar usuario (paciente o doctor)
    if ($accion == 'eliminar_usuario' && isset($_GET['id']) && isset($_GET['rol_u'])) {
        $uId   = intval($_GET['id']);
        $rol_u = $_GET['rol_u'] === 'doctor' ? 'doctor' : 'paciente';

        $sql = "DELETE FROM usuarios WHERE id = $uId AND rol = '$rol_u'";
        if ($conn->query($sql) === TRUE && $conn->affected_rows > 0) {
            $msg = ucfirst($rol_u) . " eliminado correctamente.";
        } else {
            $error = "No se pudo eliminar el usuario (puede tener citas asociadas).";
        }
    }
}

/* ============================================
   ACCIONES POST SOLO ADMIN (CREAR COSAS)
   ============================================ */
if ($rol == 'admin' && $_SERVER["REQUEST_METHOD"] === "POST") {

    // Crear especialidad
    if (isset($_POST['crear_especialidad'])) {
        $nomEsp = trim($_POST['nombre_especialidad']);
        if ($nomEsp !== "") {
            $sql = "INSERT INTO especialidades (nombre) VALUES ('$nomEsp')";
            if ($conn->query($sql) === TRUE) {
                $msg = "Especialidad creada correctamente.";
            } else {
                $error = "Error al crear especialidad: " . $conn->error;
            }
        }
    }

    // Crear paciente
    if (isset($_POST['crear_paciente'])) {
        $nomPac   = trim($_POST['nombre_paciente']);
        $emailPac = trim($_POST['email_paciente']);
        $passPac  = password_hash($_POST['password_paciente'], PASSWORD_DEFAULT);

        $sql = "INSERT INTO usuarios (nombre, email, password, rol)
                VALUES ('$nomPac', '$emailPac', '$passPac', 'paciente')";
        if ($conn->query($sql) === TRUE) {
            $msg = "Paciente creado correctamente.";
        } else {
            $error = "Error al crear paciente: " . $conn->error;
        }
    }

    // Crear doctor
    if (isset($_POST['crear_doctor'])) {
        $nomDoc   = trim($_POST['nombre_doctor']);
        $emailDoc = trim($_POST['email_doctor']);
        $passDoc  = password_hash($_POST['password_doctor'], PASSWORD_DEFAULT);
        $espId    = intval($_POST['especialidad_id']);

        $sql = "INSERT INTO usuarios (nombre, email, password, rol, especialidad_id)
                VALUES ('$nomDoc', '$emailDoc', '$passDoc', 'doctor', $espId)";
        if ($conn->query($sql) === TRUE) {
            $msg = "Doctor creado correctamente.";
        } else {
            $error = "Error al crear doctor: " . $conn->error;
        }
    }
}

/* ============================================
   MÉTRICAS Y LISTADOS SEGÚN ROL
   ============================================ */

if ($rol == 'paciente') {
    $totalCitas = $conn->query("SELECT COUNT(*) AS t FROM citas WHERE paciente_id = $id")
                       ->fetch_assoc()['t'];

    $proximas = $conn->query("
        SELECT COUNT(*) AS t 
        FROM citas 
        WHERE paciente_id = $id AND fecha >= CURDATE()
    ")->fetch_assoc()['t'];

    $proxCitasRes = $conn->query("
        SELECT c.id, c.fecha, c.hora, c.estado, c.motivo,
               d.nombre AS doctor, e.nombre AS especialidad
        FROM citas c
        JOIN usuarios d ON c.doctor_id = d.id
        LEFT JOIN especialidades e ON d.especialidad_id = e.id
        WHERE c.paciente_id = $id AND c.fecha >= CURDATE()
        ORDER BY c.fecha, c.hora
        LIMIT 15
    ");
}

if ($rol == 'doctor') {
    $citasHoy = $conn->query("
        SELECT COUNT(*) AS t 
        FROM citas 
        WHERE doctor_id = $id AND fecha = CURDATE()
    ")->fetch_assoc()['t'];

    $citasTotales = $conn->query("
        SELECT COUNT(*) AS t 
        FROM citas 
        WHERE doctor_id = $id
    ")->fetch_assoc()['t'];

    $proxCitasRes = $conn->query("
        SELECT c.id, c.fecha, c.hora, c.estado, c.motivo,
               p.nombre AS paciente
        FROM citas c
        JOIN usuarios p ON c.paciente_id = p.id
        WHERE c.doctor_id = $id AND c.fecha >= CURDATE()
        ORDER BY c.fecha, c.hora
        LIMIT 15
    ");
}

if ($rol == 'admin') {
    $totalPacientes = $conn->query("
        SELECT COUNT(*) AS t FROM usuarios WHERE rol = 'paciente'
    ")->fetch_assoc()['t'];

    $totalDoctores = $conn->query("
        SELECT COUNT(*) AS t FROM usuarios WHERE rol = 'doctor'
    ")->fetch_assoc()['t'];

    $totalCitas = $conn->query("
        SELECT COUNT(*) AS t FROM citas
    ")->fetch_assoc()['t'];

    $listaEspSelect = $conn->query("SELECT * FROM especialidades ORDER BY nombre");
    $listaEspTabla  = $conn->query("SELECT * FROM especialidades ORDER BY nombre");

    $listaDocs = $conn->query("
        SELECT u.id, u.nombre, u.email, e.nombre AS especialidad
        FROM usuarios u
        LEFT JOIN especialidades e ON u.especialidad_id = e.id
        WHERE u.rol = 'doctor'
        ORDER BY u.nombre
    ");

    $listaPac = $conn->query("
        SELECT id, nombre, email
        FROM usuarios
        WHERE rol = 'paciente'
        ORDER BY nombre
    ");

    $proxAdminRes = $conn->query("
        SELECT c.id, c.fecha, c.hora, c.estado, c.motivo,
               p.nombre AS paciente, d.nombre AS doctor
        FROM citas c
        JOIN usuarios p ON c.paciente_id = p.id
        JOIN usuarios d ON c.doctor_id = d.id
        WHERE c.fecha >= CURDATE()
        ORDER BY c.fecha, c.hora
        LIMIT 20
    ");
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - Citas Médicas</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        /* ===== ESTILOS DEL CHATBOT ===== */
        .chatbot-window {
            width: 420px;
            max-width: 100%;
            position: fixed;
            right: 25px;
            bottom: 90px;
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 10px 35px rgba(15, 23, 42, 0.35);
            background-color: #f9fafb;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            z-index: 999;
            display: none; /* oculta por defecto */
        }
        .chatbot-window.open {
            display: block;
        }
        .chatbot-header {
            display: flex;
            align-items: center;
            padding: 10px 16px;
            background-color: #0c853b;
            color: #fff;
        }
        .chatbot-avatar {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            overflow: hidden;
            background-color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 10px;
        }
        .chatbot-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .chatbot-title {
            font-weight: 700;
            font-size: 20px;
            color: #e5e5ff;
        }
        .chatbot-header-actions {
            margin-left: auto;
            font-size: 18px;
            cursor: pointer;
        }
        .chatbot-body {
            background-color: #f3f4f6;
            padding: 16px;
            max-height: 320px;
            overflow-y: auto;
        }
        .chat-msg {
            max-width: 80%;
            padding: 10px 14px;
            border-radius: 16px;
            margin-bottom: 10px;
            font-size: 14px;
            line-height: 1.4;
        }
        .chat-msg.user {
            background-color: #2735d2;
            color: #fff;
            margin-left: auto;
            border-bottom-right-radius: 4px;
        }
        .chat-msg.bot {
            background-color: #4bb3ff;
            color: #0f172a;
            margin-right: auto;
            border-bottom-left-radius: 4px;
        }
        .chatbot-footer {
            padding: 10px 14px 14px;
            background-color: #e5e7eb;
            border-top: 1px solid #cbd5e1;
        }
        .chatbot-footer form {
            display: flex;
            gap: 8px;
        }
        .chatbot-footer input[type="text"] {
            flex: 1;
            padding: 10px 12px;
            border-radius: 999px;
            border: 1px solid #cbd5e1;
            font-size: 14px;
        }
        .chatbot-footer button {
            background-color: #2735d2;
            border: none;
            color: #fff;
            border-radius: 999px;
            padding: 0 18px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
        }
        .chatbot-footer button:hover {
            background-color: #1d27a8;
        }

        /* bolita flotante */
        .chatbot-toggle {
            position: fixed;
            right: 25px;
            bottom: 25px;
            width: 64px;
            height: 64px;
            border-radius: 50%;
            background: #0c853b;
            box-shadow: 0 10px 25px rgba(15, 23, 42, 0.4);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            z-index: 998;
        }
        .chatbot-toggle img {
            width: 90%;
            height: 90%;
            border-radius: 50%;
            object-fit: cover;
        }
        .chatbot-toggle span {
            color: #fff;
            font-weight: 700;
            font-size: 26px;
        }
    </style>
</head>
<body>
    <div class="top-bar">
        <span>Sistema de Citas Médicas</span>
        <span>
            <?= htmlspecialchars($nombre) ?> (<?= $rol ?>) |
            <a href="logout.php">Cerrar sesión / Cambiar usuario</a>        </span>
    </div>

    <?php if (!empty($msg)): ?>
        <div class="container" style="max-width:950px;margin-top:15px;">
            <div class="msg-success"><?= $msg ?></div>
        </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="container" style="max-width:950px;margin-top:15px;">
            <div class="msg-error"><?= $error ?></div>
        </div>
    <?php endif; ?>

    <?php if ($rol == 'paciente' || $rol == 'doctor'): ?>
        <!-- ========= DASHBOARD PACIENTE / DOCTOR ========= -->
        <div class="dashboard-container">
            <div class="dashboard-header">
                <div>
                    <div class="dashboard-title">
                        Hola, <?= htmlspecialchars($nombre) ?> 👋
                    </div>
                    <div class="dashboard-subtitle">
                        Este es tu panel principal del sistema de gestión de citas médicas.
                    </div>
                </div>
                <div class="dashboard-actions">
                    <?php if ($rol == 'paciente'): ?>
                        <a href="agendar_cita.php" class="btn">Agendar cita</a>
                        <a href="listar_citas.php" class="btn">Ver mis citas</a>
                    <?php elseif ($rol == 'doctor'): ?>
                        <a href="listar_citas.php" class="btn">Ver citas asignadas</a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="dashboard-grid">
                <?php if ($rol == 'paciente'): ?>
                    <div class="card">
                        <div class="card-title">Citas totales</div>
                        <div class="card-number"><?= $totalCitas ?></div>
                        <div class="card-desc">Citas registradas con tu usuario.</div>
                        <div class="card-footer">
                            <a href="listar_citas.php">Ver detalle →</a>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-title">Próximas citas</div>
                        <div class="card-number"><?= $proximas ?></div>
                        <div class="card-desc">Citas programadas desde hoy en adelante.</div>
                        <div class="card-footer">
                            <a href="listar_citas.php">Ver calendario completo →</a>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-title">Acción rápida</div>
                        <div class="card-desc">Programa una nueva cita con el especialista que necesites.</div>
                        <div class="card-footer">
                            <a href="agendar_cita.php">Agendar nueva cita →</a>
                        </div>
                    </div>

                <?php elseif ($rol == 'doctor'): ?>
                    <div class="card">
                        <div class="card-title">Citas de hoy</div>
                        <div class="card-number"><?= $citasHoy ?></div>
                        <div class="card-desc">Pacientes agendados para el día de hoy.</div>
                        <div class="card-footer">
                            <a href="listar_citas.php">Ver agenda →</a>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-title">Citas totales</div>
                        <div class="card-number"><?= $citasTotales ?></div>
                        <div class="card-desc">Total de atenciones registradas.</div>
                        <div class="card-footer">
                            <a href="listar_citas.php">Ver historial →</a>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-title">Recomendación</div>
                        <div class="card-desc">
                            Actualiza el estado de tus citas (pendiente / atendida / cancelada)
                            para mantener un control claro de tu agenda.
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <h2 style="margin-top:25px; text-align:left;">Próximas citas (vista tipo calendario)</h2>
            <p class="small">
                Se muestran las próximas citas ordenadas por fecha y hora.
            </p>

            <table>
                <tr>
                    <th>Fecha</th>
                    <th>Hora</th>
                    <?php if ($rol == 'paciente'): ?>
                        <th>Doctor</th>
                        <th>Especialidad</th>
                    <?php else: ?>
                        <th>Paciente</th>
                    <?php endif; ?>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
                <?php
                if (isset($proxCitasRes) && $proxCitasRes && $proxCitasRes->num_rows > 0) {
                    while ($c = $proxCitasRes->fetch_assoc()) {
                        echo "<tr>";
                        echo "<td>{$c['fecha']}</td>";
                        echo "<td>{$c['hora']}</td>";

                        if ($rol == 'paciente') {
                            echo "<td>{$c['doctor']}</td>";
                            echo "<td>{$c['especialidad']}</td>";
                        } else {
                            echo "<td>{$c['paciente']}</td>";
                        }

                        echo "<td>{$c['estado']}</td>";
                        echo "<td>";

                        echo "<a class='btn' style='padding:5px 10px;font-size:12px;margin-right:4px;' 
                                href='editar_cita.php?id={$c['id']}'>
                                Editar
                              </a>";

                        if ($rol == 'paciente') {
                            echo "<a class='btn' style='padding:5px 10px;font-size:12px;background-color:#dc3545;' 
                                    href='listar_citas.php?accion=eliminar&id={$c['id']}'
                                    onclick=\"return confirm('¿Seguro que deseas eliminar esta cita?');\">
                                    Eliminar
                                  </a>";
                        }

                        if ($rol == 'doctor') {
                            if ($c['estado'] == 'pendiente') {
                                echo "<a class='btn' style='padding:5px 10px;font-size:12px;margin-right:4px;' 
                                        href='listar_citas.php?accion=atendida&id={$c['id']}'>
                                        Atendida
                                      </a>";
                            }
                            echo "<a class='btn' style='padding:5px 10px;font-size:12px;background-color:#dc3545;' 
                                    href='listar_citas.php?accion=eliminar&id={$c['id']}'
                                    onclick=\"return confirm('¿Seguro que deseas eliminar esta cita?');\">
                                    Eliminar
                                  </a>";
                        }

                        echo "</td>";
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='6'>No hay próximas citas registradas.</td></tr>";
                }
                ?>
            </table>
        </div>

    <?php else: ?>
        <!-- ========= DASHBOARD ADMIN ========= -->
        <div class="dashboard-container">
            <div class="dashboard-header">
                <div>
                    <div class="dashboard-title">
                        Panel de Administración
                    </div>
                    <div class="dashboard-subtitle">
                        Gestiona pacientes, doctores y especialidades del sistema.
                    </div>
                </div>
                <div class="dashboard-actions">
                    <a href="listar_citas.php" class="btn">Ver todas las citas</a>
                </div>
            </div>

            <div class="dashboard-grid">
                <div class="card">
                    <div class="card-title">Pacientes registrados</div>
                    <div class="card-number"><?= $totalPacientes ?></div>
                    <div class="card-desc">Usuarios activos con rol de paciente.</div>
                </div>

                <div class="card">
                    <div class="card-title">Doctores registrados</div>
                    <div class="card-number"><?= $totalDoctores ?></div>
                    <div class="card-desc">Profesionales con agenda en el sistema.</div>
                </div>

                <div class="card">
                    <div class="card-title">Citas totales</div>
                    <div class="card-number"><?= $totalCitas ?></div>
                    <div class="card-desc">Citas registradas en la plataforma.</div>
                </div>
            </div>
        </div>

        <div class="container-wide">
            <h2>Próximas citas (vista tipo calendario global)</h2>
            <p class="small">
                Citas próximas para todos los pacientes y doctores.
            </p>

            <table>
                <tr>
                    <th>Paciente</th>
                    <th>Doctor</th>
                    <th>Fecha</th>
                    <th>Hora</th>
                    <th>Estado</th>
                    <th>Motivo</th>
                    <th>Acciones</th>
                </tr>
                <?php
                if ($proxAdminRes && $proxAdminRes->num_rows > 0) {
                    while ($c = $proxAdminRes->fetch_assoc()) {
                        echo "<tr>";
                        echo "<td>{$c['paciente']}</td>";
                        echo "<td>{$c['doctor']}</td>";
                        echo "<td>{$c['fecha']}</td>";
                        echo "<td>{$c['hora']}</td>";
                        echo "<td>{$c['estado']}</td>";
                        echo "<td>{$c['motivo']}</td>";
                        echo "<td>";

                        echo "<a class='btn' style='padding:5px 10px;font-size:12px;margin-right:4px;' 
                                href='editar_cita.php?id={$c['id']}'>
                                Editar
                              </a>";

                        echo "<a class='btn' style='padding:5px 10px;font-size:12px;background-color:#dc3545;' 
                                href='listar_citas.php?accion=eliminar&id={$c['id']}'
                                onclick=\"return confirm('¿Eliminar definitivamente esta cita?');\">
                                Eliminar
                              </a>";

                        echo "</td>";
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='7'>No hay próximas citas registradas.</td></tr>";
                }
                ?>
            </table>
        </div>

        <div class="container-wide">
            <h2>Gestión de Catálogos</h2>

            <h3>Crear Especialidad</h3>
            <form method="POST">
                <label>Nombre de la especialidad</label>
                <input type="text" name="nombre_especialidad" required>
                <button type="submit" name="crear_especialidad">Guardar especialidad</button>
            </form>

            <h3 style="margin-top:25px;">Especialidades existentes</h3>
            <table>
                <tr>
                    <th>Nombre</th>
                    <th>Acciones</th>
                </tr>
                <?php
                if ($listaEspTabla && $listaEspTabla->num_rows > 0) {
                    while ($esp = $listaEspTabla->fetch_assoc()) {
                        echo "<tr>
                                <td>{$esp['nombre']}</td>
                                <td>
                                    <a class='btn' style='padding:5px 10px;font-size:12px;margin-right:4px;' 
                                       href='editar_especialidad.php?id={$esp['id']}'>
                                       Editar
                                    </a>
                                    <a class='btn' style='padding:5px 10px;font-size:12px;background-color:#dc3545;' 
                                       href='dashboard.php?accion=eliminar_especialidad&id={$esp['id']}'
                                       onclick=\"return confirm('¿Eliminar esta especialidad?');\">
                                       Eliminar
                                    </a>
                                </td>
                              </tr>";
                    }
                } else {
                    echo "<tr><td colspan='2'>No hay especialidades registradas.</td></tr>";
                }
                ?>
            </table>

            <hr style="margin:25px 0;">

            <h2>Gestión de Usuarios</h2>

            <div class="dashboard-grid">
                <div class="card">
                    <div class="card-title">Nuevo Paciente</div>
                    <div class="card-desc">Registrar un paciente que podrá agendar citas en el sistema.</div>
                    <form method="POST">
                        <label>Nombre</label>
                        <input type="text" name="nombre_paciente" required>

                        <label>Correo</label>
                        <input type="email" name="email_paciente" required>

                        <label>Contraseña</label>
                        <input type="password" name="password_paciente" required>

                        <button type="submit" name="crear_paciente">Crear paciente</button>
                    </form>
                </div>

                <div class="card">
                    <div class="card-title">Nuevo Doctor</div>
                    <div class="card-desc">Registrar un doctor y asociarlo a una especialidad.</div>
                    <form method="POST">
                        <label>Nombre</label>
                        <input type="text" name="nombre_doctor" required>

                        <label>Correo</label>
                        <input type="email" name="email_doctor" required>

                        <label>Contraseña</label>
                        <input type="password" name="password_doctor" required>

                        <label>Especialidad</label>
                        <select name="especialidad_id" required>
                            <?php while ($esp = $listaEspSelect->fetch_assoc()): ?>
                                <option value="<?= $esp['id'] ?>">
                                    <?= $esp['nombre'] ?>
                                </option>
                            <?php endwhile; ?>
                        </select>

                        <button type="submit" name="crear_doctor">Crear doctor</button>
                    </form>
                </div>
            </div>

            <hr style="margin:25px 0;">

            <h2>Resumen de Usuarios</h2>

            <h3>Doctores</h3>
            <table>
                <tr>
                    <th>Nombre</th>
                    <th>Correo</th>
                    <th>Especialidad</th>
                    <th>Acciones</th>
                </tr>
                <?php
                if ($listaDocs && $listaDocs->num_rows > 0) {
                    while ($d = $listaDocs->fetch_assoc()) {
                        echo "<tr>
                                <td>{$d['nombre']}</td>
                                <td>{$d['email']}</td>
                                <td>{$d['especialidad']}</td>
                                <td>
                                    <a class='btn' style='padding:5px 10px;font-size:12px;margin-right:4px;' 
                                       href='editar_usuario.php?id={$d['id']}&rol=doctor'>
                                       Editar
                                    </a>
                                    <a class='btn' style='padding:5px 10px;font-size:12px;background-color:#dc3545;' 
                                       href='dashboard.php?accion=eliminar_usuario&id={$d['id']}&rol_u=doctor'
                                       onclick=\"return confirm('¿Eliminar este doctor?');\">
                                       Eliminar
                                    </a>
                                </td>
                              </tr>";
                    }
                } else {
                    echo "<tr><td colspan='4'>No hay doctores registrados.</td></tr>";
                }
                ?>
            </table>

            <h3>Pacientes</h3>
            <table>
                <tr>
                    <th>Nombre</th>
                    <th>Correo</th>
                    <th>Acciones</th>
                </tr>
                <?php
                if ($listaPac && $listaPac->num_rows > 0) {
                    while ($p = $listaPac->fetch_assoc()) {
                        echo "<tr>
                                <td>{$p['nombre']}</td>
                                <td>{$p['email']}</td>
                                <td>
                                    <a class='btn' style='padding:5px 10px;font-size:12px;margin-right:4px;' 
                                       href='editar_usuario.php?id={$p['id']}&rol=paciente'>
                                       Editar
                                    </a>
                                    <a class='btn' style='padding:5px 10px;font-size:12px;background-color:#dc3545;' 
                                       href='dashboard.php?accion=eliminar_usuario&id={$p['id']}&rol_u=paciente'
                                       onclick=\"return confirm('¿Eliminar este paciente?');\">
                                       Eliminar
                                    </a>
                                </td>
                              </tr>";
                    }
                } else {
                    echo "<tr><td colspan='3'>No hay pacientes registrados.</td></tr>";
                }
                ?>
            </table>
        </div>
    <?php endif; ?>

    <!-- ===== CHATBOT (solo paciente, sin historial, via API) ===== -->
    <?php if ($rol == 'paciente'): ?>
        <div class="chatbot-window" id="chatWindow">
            <div class="chatbot-header">
                <div class="chatbot-avatar">
                    <img src="avatar_chat.png" alt="Avatar">
                </div>
                <div class="chatbot-title">Cedia</div>
                <div class="chatbot-header-actions" id="chatCloseBtn">–</div>
            </div>

            <div class="chatbot-body" id="chatBody">
                <div class="chat-msg bot">
                    ¡Hola <?= htmlspecialchars($nombre) ?>! 👋<br>
                    Cuéntame qué síntomas tienes y te recomendaré una especialidad médica.
                </div>
            </div>

            <div class="chatbot-footer">
                <form id="chatFormDashboard" autocomplete="off">
                    <input type="text" id="chatInputDashboard"
                           placeholder="Ej: tengo dolor de pecho y palpitaciones..." required>
                    <button type="submit" id="chatSubmitDashboard">Enviar</button>
                </form>
            </div>
        </div>

        <!-- Bolita flotante -->
        <div class="chatbot-toggle" id="chatToggle">
            <img src="avatar_chat.png" alt="Chat">
        </div>

        <script>
            const API_BASE = 'api.php';

            const chatWindow   = document.getElementById('chatWindow');
            const chatToggle   = document.getElementById('chatToggle');
            const chatCloseBtn = document.getElementById('chatCloseBtn');
            const chatBody     = document.getElementById('chatBody');
            const chatForm     = document.getElementById('chatFormDashboard');
            const chatInput    = document.getElementById('chatInputDashboard');
            const chatSubmit   = document.getElementById('chatSubmitDashboard');

            function scrollChatBottom() {
                chatBody.scrollTop = chatBody.scrollHeight;
            }

            function addChatMsg(tipo, textoHTML) {
                const div = document.createElement('div');
                div.classList.add('chat-msg', tipo);
                div.innerHTML = textoHTML;
                chatBody.appendChild(div);
                scrollChatBottom();
            }

            if (chatToggle && chatWindow) {
                chatToggle.addEventListener('click', () => {
                    chatWindow.classList.toggle('open');
                    if (chatWindow.classList.contains('open')) {
                        scrollChatBottom();
                        chatInput.focus();
                    }
                });
            }

            if (chatCloseBtn && chatWindow) {
                chatCloseBtn.addEventListener('click', () => {
                    chatWindow.classList.remove('open');
                });
            }

            if (chatForm) {
                chatForm.addEventListener('submit', async (e) => {
                    e.preventDefault();
                    const texto = chatInput.value.trim();
                    if (!texto) return;

                    // mensaje del usuario
                    addChatMsg('user', texto.replace(/</g,"&lt;").replace(/>/g,"&gt;"));
                    chatInput.value = '';
                    chatInput.focus();
                    chatSubmit.disabled = true;

                    try {
                        const resp = await fetch(`${API_BASE}?resource=chatbot`, {
                            method: 'POST',
                            headers: {'Content-Type': 'application/json'},
                            body: JSON.stringify({ mensaje: texto })
                        });
                        const data = await resp.json();
                        if (data && data.ok) {
                            addChatMsg('bot', data.respuesta);
                        } else {
                            addChatMsg('bot', 'Ocurrió un error procesando tu mensaje. Intenta nuevamente.');
                        }
                    } catch (err) {
                        addChatMsg('bot', 'No se pudo conectar con el servidor. Verifica tu conexión.');
                    } finally {
                        chatSubmit.disabled = false;
                    }
                });
            }

            // al cargar, asegurar scroll al final
            scrollChatBottom();
        </script>
    <?php endif; ?>

    <footer>
        © <?= date('Y') ?> Sistema de Citas Médicas — Panel profesional
    </footer>
</body>
</html>
