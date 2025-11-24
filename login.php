<?php
session_start();
if (isset($_SESSION['rol'])) {
    header("Location: dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Login - Citas Médicas</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
<div class="top-bar">
    <span>Sistema de Gestión de Citas Médicas</span>
    <span>Acceso seguro</span>
</div>

<div class="container">
    <h1>Iniciar Sesión</h1>
    <p style="text-align:center;color:#6b7280;margin-top:-8px;">
        Ingresa con tu cuenta de paciente, doctor o administrador
    </p>

    <div id="msg-error" class="msg-error" style="display:none;"></div>

    <form id="loginForm" autocomplete="off">
        <label>Correo electrónico</label>
        <input type="email" name="email" required>

        <label>Contraseña</label>
        <input type="password" name="password" required>

        <button type="submit">Ingresar</button>
    </form>

    <p style="text-align:center;margin-top:15px;font-size:13px;">
        ¿No tienes cuenta? <a class="link" href="registro.php">Registrarse como paciente</a>
    </p>
</div>

<footer>
    © <?= date('Y') ?> Sistema de Citas Médicas
</footer>

<script>
const form   = document.getElementById('loginForm');
const errBox = document.getElementById('msg-error');

form.addEventListener('submit', async (e) => {
    e.preventDefault();
    errBox.style.display = 'none';
    errBox.textContent   = '';

    const fd = new FormData(form);
    const payload = {
        email: fd.get('email'),
        password: fd.get('password')
    };

    try {
        const resp = await fetch('api.php?resource=login', {
            method: 'POST',
            headers: {'Content-Type': 'application/json;charset=utf-8'},
            body: JSON.stringify(payload)
        });
        const data = await resp.json();

        if (resp.ok && data.ok) {
            window.location.href = 'dashboard.php';
        } else {
            errBox.textContent = data.error || 'Error al iniciar sesión.';
            errBox.style.display = 'block';
        }
    } catch (err) {
        errBox.textContent = 'No se pudo conectar con la API.';
        errBox.style.display = 'block';
    }
});
</script>
</body>
</html>
