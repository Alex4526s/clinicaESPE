<?php
session_start();
include "conexion.php";

// Solo ADMIN puede entrar
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$adminNombre = $_SESSION['nombre'] ?? 'Admin';

// Validar parámetros
if (!isset($_GET['id']) || !isset($_GET['rol'])) {
    header("Location: dashboard.php");
    exit();
}

$userId = (int) $_GET['id'];
$rol_u  = ($_GET['rol'] === 'doctor') ? 'doctor' : 'paciente';

$msg   = "";
$error = "";
$user  = null;
$espRes = null;

/* =====================================================
   CARGAR DATOS DEL USUARIO  (GET)
   ===================================================== */
if ($_SERVER["REQUEST_METHOD"] === "GET") {

    if ($rol_u === 'doctor') {
        $sql = "
            SELECT u.*, e.nombre AS especialidad
            FROM usuarios u
            LEFT JOIN especialidades e ON u.especialidad_id = e.id
            WHERE u.id = $userId AND u.rol = 'doctor'
        ";
        $espRes = $conn->query("SELECT * FROM especialidades ORDER BY nombre");
    } else {
        $sql = "SELECT * FROM usuarios WHERE id = $userId AND rol = 'paciente'";
    }

    $res = $conn->query($sql);
    if ($res && $res->num_rows > 0) {
        $user = $res->fetch_assoc();
    } else {
        $error = "Usuario no encontrado.";
    }
}

/* =====================================================
   ACTUALIZAR USUARIO (POST)
   ===================================================== */
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nombre = trim($_POST['nombre'] ?? '');
    $email  = trim($_POST['email'] ?? '');
    $pass   = $_POST['password'] ?? '';

    if ($nombre === '' || $email === '') {
        $error = "Nombre y correo son obligatorios.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "El formato del correo no es válido.";
    } else {
        // Proteger valores
        $nombreSafe = $conn->real_escape_string($nombre);
        $emailSafe  = $conn->real_escape_string($email);

        if ($rol_u === 'doctor') {
            $espId = (int) ($_POST['especialidad_id'] ?? 0);

            if ($espId <= 0) {
                $error = "Debes seleccionar una especialidad.";
            } else {
                if ($pass !== "") {
                    $hash = password_hash($pass, PASSWORD_DEFAULT);
                    $sql = "
                        UPDATE usuarios
                        SET nombre = '$nombreSafe',
                            email  = '$emailSafe',
                            password = '$hash',
                            especialidad_id = $espId
                        WHERE id = $userId AND rol = 'doctor'
                    ";
                } else {
                    $sql = "
                        UPDATE usuarios
                        SET nombre = '$nombreSafe',
                            email  = '$emailSafe',
                            especialidad_id = $espId
                        WHERE id = $userId AND rol = 'doctor'
                    ";
                }
            }
        } else { // paciente
            if ($pass !== "") {
                $hash = password_hash($pass, PASSWORD_DEFAULT);
                $sql = "
                    UPDATE usuarios
                    SET nombre = '$nombreSafe',
                        email  = '$emailSafe',
                        password = '$hash'
                    WHERE id = $userId AND rol = 'paciente'
                ";
            } else {
                $sql = "
                    UPDATE usuarios
                    SET nombre = '$nombreSafe',
                        email  = '$emailSafe'
                    WHERE id = $userId AND rol = 'paciente'
                ";
            }
        }

        if (empty($error)) {
            if ($conn->query($sql) === TRUE && $conn->affected_rows >= 0) {
                $msg = ucfirst($rol_u) . " actualizado correctamente.";

                // Recargar datos actualizados
                if ($rol_u === 'doctor') {
                    $sql = "
                        SELECT u.*, e.nombre AS especialidad
                        FROM usuarios u
                        LEFT JOIN especialidades e ON u.especialidad_id = e.id
                        WHERE u.id = $userId AND u.rol = 'doctor'
                    ";
                    $espRes = $conn->query("SELECT * FROM especialidades ORDER BY nombre");
                } else {
                    $sql = "SELECT * FROM usuarios WHERE id = $userId AND rol = 'paciente'";
                }

                $res = $conn->query($sql);
                if ($res && $res->num_rows > 0) {
                    $user = $res->fetch_assoc();
                }
            } else {
                $error = "No se pudo actualizar el usuario. Error: " . $conn->error;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Editar <?= ucfirst($rol_u) ?></title>
    <link rel="stylesheet" href="styles.css">
    <style>
        .edit-wrapper {
            max-width: 700px;
            margin: 30px auto;
            background: #ffffff;
            border-radius: 18px;
            padding: 22px 26px 28px;
            box-shadow: 0 10px 30px rgba(15,23,42,0.18);
        }
        .edit-title {
            font-size: 22px;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 6px;
        }
        .edit-subtitle {
            font-size: 14px;
            color: #64748b;
            margin-bottom: 18px;
        }
        form label {
            display: block;
            margin-top: 10px;
            font-size: 14px;
            color: #0f172a;
        }
        form input[type="text"],
        form input[type="email"],
        form input[type="password"],
        form select {
            width: 100%;
            padding: 8px 10px;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            margin-top: 4px;
            font-size: 14px;
        }
        form button {
            margin-top: 18px;
        }
        .small a {
            color: #2563eb;
        }
    </style>
</head>
<body>
    <div class="top-bar">
        <span>Editar <?= ucfirst($rol_u) ?></span>
        <span>
            Admin: <?= htmlspecialchars($adminNombre) ?> |
            <a href="dashboard.php">Volver al Dashboard</a>
        </span>
    </div>

    <div class="edit-wrapper">
        <div class="edit-title">Editar <?= ucfirst($rol_u) ?></div>
        <div class="edit-subtitle">
            Modifica los datos del <?= $rol_u === 'doctor' ? 'doctor' : 'paciente' ?> y guarda los cambios.
        </div>

        <?php if (!empty($msg)): ?>
            <div class="msg-success"><?= $msg ?></div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="msg-error"><?= $error ?></div>
        <?php endif; ?>

        <?php if (!empty($user)): ?>
            <form method="POST">
                <label>Nombre</label>
                <input
                    type="text"
                    name="nombre"
                    value="<?= htmlspecialchars($user['nombre']) ?>"
                    required
                >

                <label>Correo</label>
                <input
                    type="email"
                    name="email"
                    value="<?= htmlspecialchars($user['email']) ?>"
                    required
                >

                <?php if ($rol_u === 'doctor'): ?>
                    <label>Especialidad</label>
                    <select name="especialidad_id" required>
                        <?php if ($espRes && $espRes->num_rows > 0): ?>
                            <?php while ($esp = $espRes->fetch_assoc()): ?>
                                <option
                                    value="<?= $esp['id'] ?>"
                                    <?= ($esp['id'] == ($user['especialidad_id'] ?? 0)) ? 'selected' : '' ?>
                                >
                                    <?= htmlspecialchars($esp['nombre']) ?>
                                </option>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <option value="">No hay especialidades registradas</option>
                        <?php endif; ?>
                    </select>
                <?php endif; ?>

                <label>Nueva contraseña (opcional)</label>
                <input
                    type="password"
                    name="password"
                    placeholder="Dejar en blanco para no cambiar"
                >

                <button type="submit" class="btn">Guardar cambios</button>
            </form>

            <p class="small" style="margin-top:15px;">
                <a href="dashboard.php">Volver al panel de administración</a>
            </p>
        <?php else: ?>
            <p class="small">
                No se pudo cargar la información del usuario.<br>
                <a href="dashboard.php">Volver al panel de administración</a>
            </p>
        <?php endif; ?>
    </div>

    <footer>
        © <?= date('Y') ?> Sistema de Citas Médicas
    </footer>
</body>
</html>
