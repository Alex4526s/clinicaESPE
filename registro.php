<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Registro de Paciente</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
<div class="top-bar">
    <span>Sistema de Gestión de Citas Médicas</span>
    <span>Registro de paciente</span>
</div>

<div class="container">
    <h1>Registro de Paciente</h1>

    <div id="msg"></div>

    <form id="regForm" autocomplete="off">
        <label>Nombre completo</label>
        <input type="text" name="nombre" required>

        <label>Correo electrónico</label>
        <input type="email" name="email" required>

        <label>Contraseña</label>
        <input type="password" name="password" required>

        <button type="submit">Registrarse</button>
    </form>

    <p style="text-align:center;margin-top:15px;font-size:13px;">
        ¿Ya tienes cuenta?
        <a class="link" href="login.php">Volver al inicio de sesión</a>
    </p>
</div>

<footer>
    © <?= date('Y') ?> Sistema de Citas Médicas
</footer>

<script>
const form = document.getElementById('regForm');
const msg  = document.getElementById('msg');

form.addEventListener('submit', async (e) => {
    e.preventDefault();
    msg.innerHTML = '';

    const fd = new FormData(form);
    const payload = {
        nombre:   fd.get('nombre'),
        email:    fd.get('email'),
        password: fd.get('password')
    };

    try {
        const resp = await fetch('api.php?resource=registro_paciente', {
            method: 'POST',
            headers: {'Content-Type': 'application/json;charset=utf-8'},
            body: JSON.stringify(payload)
        });
        const data = await resp.json();

        if (resp.ok && data.ok) {
            msg.innerHTML = '<div class="msg-success">' + data.msg + '</div>';
            form.reset();
        } else {
            msg.innerHTML = '<div class="msg-error">' + (data.error || 'Error al registrar') + '</div>';
        }
    } catch (err) {
        msg.innerHTML = '<div class="msg-error">No se pudo conectar con la API.</div>';
    }
});
</script>
</body>
</html>
