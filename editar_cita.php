<?php
session_start();
if (!isset($_SESSION['rol'])) {
    header("Location: login.php");
    exit();
}

$rol    = $_SESSION['rol'];
$nombre = $_SESSION['nombre'];

if (!isset($_GET['id'])) {
    header("Location: listar_citas.php");
    exit();
}
$citaId = (int) $_GET['id'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Editar Cita</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        .container {
            max-width: 900px;
            margin: 25px auto;
            background: #ffffff;
            border-radius: 16px;
            padding: 20px 24px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.1);
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }
        h1 {
            margin-top: 0;
        }
        .step-muted {
            font-size: 13px;
            color: #94a3b8;
            margin-bottom: 6px;
        }
        .form-row {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }
        .form-row .field {
            flex: 1;
            min-width: 160px;
        }

        /* === HORARIOS (20 minutos) === */
        .horas-grid {
            margin-top: 10px;
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(90px, 1fr));
            gap: 8px;
        }
        .slot-card {
            padding: 8px 10px;
            border-radius: 10px;
            font-size: 13px;
            text-align: center;
            cursor: pointer;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            transition: all .15s ease;
        }
        .slot-card.libre:hover {
            background: #dbeafe;
        }
        .slot-card.ocupado {
            background: #fecaca;
            border-color: #f87171;
            color: #7f1d1d;
            cursor: not-allowed;
        }
        .slot-card.selected {
            background: #0d6efd;
            color: #fff;
            border-color: #1d4ed8;
        }
        .slot-card span {
            display: block;
        }
        .slot-status {
            font-size: 10px;
            margin-top: 2px;
            text-transform: uppercase;
            letter-spacing: .03em;
        }

        .badge-estado {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 999px;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: .03em;
        }
        .badge-pendiente {
            background: #fbbf24;
            color: #78350f;
        }
        .badge-otra {
            background: #e5e7eb;
            color: #374151;
        }
    </style>
</head>
<body>
<div class="top-bar">
    <span>Editar Cita</span>
    <span>
        <?= htmlspecialchars($nombre) ?> (<?= htmlspecialchars($rol) ?>) |
        <a class="link" href="listar_citas.php">Volver al listado</a>
    </span>
</div>

<div class="container">
    <h1>Editar Cita</h1>
    <p class="step-muted">
        Solo se pueden editar citas con estado <strong>pendiente</strong>.  
        Los horarios ocupados para este doctor aparecerán en rojo.
    </p>

    <div id="msg"></div>

    <form id="editForm" style="display:none;">
        <input type="hidden" name="id" id="id" value="<?= $citaId ?>">
        <input type="hidden" name="doctor_id" id="doctor_id">
        <input type="hidden" name="hora" id="hora">

        <div class="form-row">
            <div class="field">
                <label>Paciente</label>
                <input type="text" id="paciente_nombre" disabled>
            </div>
            <div class="field">
                <label>Doctor</label>
                <input type="text" id="doctor_nombre" disabled>
            </div>
        </div>

        <div style="margin-top:10px;">
            <label>Estado actual</label><br>
            <span id="estado_badge" class="badge-estado"></span>
        </div>

        <hr style="margin:15px 0;">

        <div class="form-row">
            <div class="field">
                <label>Fecha</label>
                <input type="date" name="fecha" id="fecha" required>
            </div>
        </div>

        <p class="step-muted">
            Elige un horario disponible (intervalo de 20 minutos). El horario actual también aparecerá como seleccionado.
        </p>

        <div class="horas-grid" id="horasGrid">
            <!-- slots 20 min -->
        </div>

        <label style="margin-top:12px;display:block;">Motivo</label>
        <input type="text" name="motivo" id="motivo">

        <button type="submit" style="margin-top:15px;">Guardar cambios</button>
    </form>
</div>

<footer>
    © <?= date('Y') ?> Sistema de Citas Médicas
</footer>

<script>
const API_BASE = 'api.php';

const msg           = document.getElementById('msg');
const form          = document.getElementById('editForm');
const idCita        = <?= $citaId ?>;
const inputId       = document.getElementById('id');
const inputDoctorId = document.getElementById('doctor_id');
const inputFecha    = document.getElementById('fecha');
const inputHora     = document.getElementById('hora');
const inputMotivo   = document.getElementById('motivo');
const inputPacNom   = document.getElementById('paciente_nombre');
const inputDocNom   = document.getElementById('doctor_nombre');
const horasGrid     = document.getElementById('horasGrid');
const estadoBadge   = document.getElementById('estado_badge');

let citaData   = null;
let horaSel    = null;

function showMsgSuccess(text) {
    msg.innerHTML = '<div class="msg-success">'+text+'</div>';
}
function showMsgError(text) {
    msg.innerHTML = '<div class="msg-error">'+text+'</div>';
}

async function cargarCita() {
    msg.innerHTML = 'Cargando cita...';

    try {
        const r = await fetch(`${API_BASE}?resource=citas&id=${idCita}`);
        const d = await r.json();

        if (!r.ok || !Array.isArray(d) || d.length === 0) {
            showMsgError(d.error || 'Cita no encontrada o sin permisos.');
            form.style.display = 'none';
            return;
        }
        const c = d[0];
        citaData = c;

        msg.innerHTML = '';

        // Rellenar datos
        inputPacNom.value   = c.paciente_nombre || '';
        inputDocNom.value   = c.doctor_nombre || '';
        inputDoctorId.value = c.doctor_id;
        inputFecha.value    = c.fecha;
        inputMotivo.value   = c.motivo || '';

        // estado
        estadoBadge.textContent = c.estado;
        if (c.estado === 'pendiente') {
            estadoBadge.classList.add('badge-pendiente');
            estadoBadge.classList.remove('badge-otra');
        } else {
            estadoBadge.classList.add('badge-otra');
            estadoBadge.classList.remove('badge-pendiente');
            showMsgError('Esta cita ya no está en estado pendiente. No se recomienda editarla.');
        }

        // hora actual
        if (c.hora) {
            horaSel        = String(c.hora).substring(0,5);
            inputHora.value = horaSel;
        }

        form.style.display = 'block';

        // cargar horarios para esa fecha/doctor
        await cargarHorarios();
    } catch (err) {
        console.error(err);
        showMsgError('No se pudo conectar con la API para cargar la cita.');
        form.style.display = 'none';
    }
}

// cada vez que cambie la fecha, recalculamos horarios
inputFecha.addEventListener('change', () => {
    if (inputDoctorId.value && inputFecha.value) {
        horaSel = null;
        inputHora.value = '';
        cargarHorarios();
    } else {
        horasGrid.innerHTML = '';
    }
});

async function cargarHorarios() {
    const doctorId = inputDoctorId.value;
    const fecha    = inputFecha.value;
    if (!doctorId || !fecha) return;

    horasGrid.innerHTML = '<p>Cargando horarios...</p>';

    try {
        const r = await fetch(
            `${API_BASE}?resource=citas&doctor_id=${doctorId}&fecha=${encodeURIComponent(fecha)}`
        );
        const d = await r.json();

        const ocupadas = new Set();
        if (Array.isArray(d)) {
            d.forEach(c => {
                if (c.hora) {
                    const hhmm = String(c.hora).substring(0,5);
                    // si es la propia cita, NO la contamos como ocupada (para poder seguir usándola)
                    if (c.id != idCita) {
                        ocupadas.add(hhmm);
                    }
                }
            });
        }

        renderHorarios(ocupadas);
    } catch (err) {
        console.error(err);
        horasGrid.innerHTML = '<p>Error al cargar horarios.</p>';
    }
}

function renderHorarios(ocupadas) {
    horasGrid.innerHTML = '';

    const inicioMin = 8 * 60;  // 08:00
    const finMin    = 18 * 60; // 18:00

    for (let m = inicioMin; m < finMin; m += 20) {
        const h   = String(Math.floor(m / 60)).padStart(2, '0');
        const min = String(m % 60).padStart(2, '0');
        const hhmm = `${h}:${min}`;

        const card = document.createElement('div');
        card.classList.add('slot-card');

        if (ocupadas.has(hhmm)) {
            card.classList.add('ocupado');
            card.innerHTML = `
                <span>${hhmm}</span>
                <span class="slot-status">Ocupado</span>
            `;
        } else {
            card.classList.add('libre');
            card.innerHTML = `
                <span>${hhmm}</span>
                <span class="slot-status">Disponible</span>
            `;

            card.addEventListener('click', () => seleccionarHora(hhmm, card));
        }

        // si esta hora es la hora actual de la cita, la marcamos como seleccionada
        if (horaSel && horaSel === hhmm) {
            card.classList.add('selected');
        }

        horasGrid.appendChild(card);
    }
}

function seleccionarHora(hhmm, card) {
    if (card.classList.contains('ocupado')) return;
    horaSel = hhmm;
    inputHora.value = hhmm;

    document.querySelectorAll('.slot-card.libre').forEach(c => {
        c.classList.remove('selected');
    });
    card.classList.add('selected');
}

// submit para editar vía API
form.addEventListener('submit', async (e) => {
    e.preventDefault();
    msg.innerHTML = '';

    if (!inputFecha.value) {
        showMsgError('Debes seleccionar una fecha.');
        return;
    }
    if (!inputHora.value) {
        showMsgError('Debes seleccionar un horario disponible.');
        return;
    }

    const payload = {
        accion: 'editar',
        id:     parseInt(inputId.value,10),
        fecha:  inputFecha.value,
        hora:   inputHora.value,
        motivo: inputMotivo.value
    };

    try {
        const r = await fetch(`${API_BASE}?resource=citas`, {
            method:'POST',
            headers:{'Content-Type':'application/json;charset=utf-8'},
            body: JSON.stringify(payload)
        });
        const d = await r.json();
        if (r.ok && d.ok) {
            showMsgSuccess(d.msg || 'Cita actualizada correctamente.');
            // recargar horarios para reflejar el cambio
            await cargarHorarios();
        } else {
            showMsgError(d.error || 'No se pudo actualizar la cita.');
        }
    } catch (err) {
        console.error(err);
        showMsgError('Error de conexión con la API.');
    }
});

// cargar la info inicial
cargarCita();
</script>
</body>
</html>
