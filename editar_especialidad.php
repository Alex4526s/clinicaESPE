<?php
session_start();
include "conexion.php";

// Solo ADMIN puede entrar
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$adminNombre = $_SESSION['nombre'] ?? 'Admin';

// Validar que venga el id
if (!isset($_GET['id'])) {
    header("Location: dashboard.php");
    exit();
}

$espId = (int) $_GET['id'];
$msg   = "";
$error = "";
$esp   = null;

/* =======================================
   CARGAR ESPECIALIDAD (GET)
   ======================================= */
if ($_SERVER["REQUEST_METHOD"] === "GET") {
    $sql = "SELECT * FROM especialidades WHERE id = $espId";
    $res = $conn->query($sql);

    if ($res && $res->num_rows > 0) {
        $esp = $res->fetch_assoc();
    } else {
        $error = "Especialidad no encontrada.";
    }
}

/* =======================================
   ACTUALIZAR ESPECIALIDAD (POST)
   ======================================= */
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nombre = trim($_POST['nombre'] ?? '');

    if ($nombre === '') {
        $error = "El nombre de la especialidad no puede estar vacío.";
    } else {
        $nombreSafe = $conn->real_escape_string($nombre);

        $sql = "UPDATE especialidades 
                SET nombre = '$nombreSafe' 
                WHERE id = $espId";

        if ($conn->query($sql) === TRUE && $conn->affected_rows >= 0) {
            $msg = "Especialidad actualizada correctamente.";

            // Volver a leer la especialidad actualizada
            $res = $conn->query("SELECT * FROM especialidades WHERE id = $espId");
            if ($res && $res->num_rows > 0) {
                $esp = $res->fetch_assoc();
            }
        } else {
            $error = "No se pudo actualizar la especialidad. Error: " . $conn->error;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Editar Especialidad</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        .edit-wrapper {
            max-width: 600px;
            margin: 30px auto;
            background: #ffffff;
            border-radius: 18px;
            padding: 22px 26px 26px;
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
        form input[type="text"] {
            width: 100%;
            padding: 8px 10px;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            margin-top: 4px;
        }
        form button {
            margin-top: 16px;
        }
        .small a {
            color: #2563eb;
        }
    </style>
</head>
<body>
    <div class="top-bar">
        <span>Editar Especialidad</span>
        <span>
            Admin: <?= htmlspecialchars($adminNombre) ?> |
            <a href="dashboard.php">Volver al Dashboard</a>
        </span>
    </div>

    <div class="edit-wrapper">
        <div class="edit-title">Editar Especialidad</div>
        <div class="edit-subtitle">
            Modifica el nombre de la especialidad y guarda los cambios.
        </div>

        <?php if (!empty($msg)): ?>
            <div class="msg-success"><?= $msg ?></div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="msg-error"><?= $error ?></div>
        <?php endif; ?>

        <?php if (!empty($esp)): ?>
            <form method="POST">
                <label>Nombre de la especialidad</label>
                <input
                    type="text"
                    name="nombre"
                    value="<?= htmlspecialchars($esp['nombre']) ?>"
                    required
                >

                <button type="submit" class="btn">Guardar cambios</button>
            </form>

            <p class="small" style="margin-top:15px;">
                <a href="dashboard.php">Volver al panel de administración</a>
            </p>
        <?php else: ?>
            <p class="small">
                No se pudo cargar la especialidad.<br>
                <a href="dashboard.php">Volver al panel de administración</a>
            </p>
        <?php endif; ?>
    </div>

    <footer>
        © <?= date('Y') ?> Sistema de Citas Médicas
    </footer>
</body>
</html>
