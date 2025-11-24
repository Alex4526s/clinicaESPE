<?php
session_start();
if (!isset($_SESSION['rol'])) {
    header("Location: login.php");
    exit();
}
$rol    = $_SESSION['rol'];
$nombre = $_SESSION['nombre'];
$idUser = $_SESSION['id'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Listado de Citas</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
<div class="top-bar">
    <span>Listado de Citas</span>
    <span>
        <?= htmlspecialchars($nombre) ?> (<?= htmlspecialchars($rol) ?>) |
        <a class="link" href="dashboard.php">Volver al panel</a>
    </span>
</div>

<div class="container" style="max-width:900px;">
    <h1>Mis citas</h1>
    <div id="msg"></div>
    <div id="tabla"></div>
</div>

<footer>
    © <?= date('Y') ?> Sistema de Citas Médicas
</footer>

<script>
const msg   = document.getElementById('msg');
const tabla = document.getElementById('tabla');

async function cargarCitas() {
    try {
        let url = 'api.php?resource=citas';
        const rol = '<?= $rol ?>';
        const id  = <?= (int)$idUser ?>;
        if (rol === 'paciente') url += '&paciente_id='+id;
        if (rol === 'doctor')   url += '&doctor_id='+id;

        const r = await fetch(url);
        const d = await r.json();
        if (!r.ok) {
            tabla.innerHTML = '<div class="msg-error">'+(d.error||'Error al cargar citas')+'</div>';
            return;
        }
        if (!Array.isArray(d) || d.length === 0) {
            tabla.innerHTML = '<p>No hay citas registradas.</p>';
            return;
        }
        let html = '<table><tr>';
        html += '<th>Fecha</th><th>Hora</th>';
        if (rol === 'paciente') html += '<th>Doctor</th><th>Especialidad</th>';
        if (rol === 'doctor')   html += '<th>Paciente</th>';
        if (rol === 'admin')    html += '<th>Paciente</th><th>Doctor</th><th>Especialidad</th>';
        html += '<th>Estado</th><th>Motivo</th><th>Acciones</th></tr>';

        d.forEach(c => {
            html += '<tr>';
            html += '<td>'+c.fecha+'</td>';
            html += '<td>'+c.hora+'</td>';
            if (rol === 'paciente') {
                html += '<td>'+c.doctor_nombre+'</td>';
                html += '<td>'+(c.especialidad||'-')+'</td>';
            }
            if (rol === 'doctor') {
                html += '<td>'+c.paciente_nombre+'</td>';
            }
            if (rol === 'admin') {
                html += '<td>'+c.paciente_nombre+'</td>';
                html += '<td>'+c.doctor_nombre+'</td>';
                html += '<td>'+(c.especialidad||'-')+'</td>';
            }
            let badgeClass = 'pendiente';
            if (c.estado === 'atendida') badgeClass = 'atendida';
            if (c.estado === 'cancelada') badgeClass = 'cancelada';
            html += '<td><span class="badge '+badgeClass+'">'+c.estado+'</span></td>';
            html += '<td>'+(c.motivo||'')+'</td>';
            html += '<td>';
            html += '<a class="btn" style="margin-right:4px;" href="editar_cita.php?id='+c.id+'">Editar</a>';
            html += '<button class="btn red" onclick="eliminarCita('+c.id+')">Eliminar</button>';
            html += '</td>';
            html += '</tr>';
        });
        html += '</table>';
        tabla.innerHTML = html;
    } catch (err) {
        tabla.innerHTML = '<div class="msg-error">No se pudo conectar con la API.</div>';
    }
}

async function eliminarCita(id) {
    if (!confirm('¿Seguro que deseas eliminar esta cita?')) return;
    msg.innerHTML = '';
    try {
        const payload = { accion: 'eliminar', id: id };
        const r = await fetch('api.php?resource=citas', {
            method:'POST',
            headers:{'Content-Type':'application/json;charset=utf-8'},
            body: JSON.stringify(payload)
        });
        const d = await r.json();
        if (r.ok && d.ok) {
            msg.innerHTML = '<div class="msg-success">'+d.msg+'</div>';
            cargarCitas();
        } else {
            msg.innerHTML = '<div class="msg-error">'+(d.error||'No se pudo eliminar')+'</div>';
        }
    } catch (err) {
        msg.innerHTML = '<div class="msg-error">Error al conectar con la API.</div>';
    }
}

cargarCitas();
</script>
</body>
</html>
