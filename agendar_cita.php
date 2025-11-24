<?php
session_start();

// Solo pacientes
if (!isset($_SESSION['rol']) || $_SESSION['rol'] != 'paciente') {
    header("Location: login.php");
    exit();
}

$paciente_id     = (int) $_SESSION['id'];
$nombre_paciente = $_SESSION['nombre'];
$hoy             = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Agendar Cita</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        /* === ESTILOS DEL “WIZARD” === */
        .wizard-container {
            max-width: 980px;
            margin: 30px auto;
            background: #ffffff;
            border-radius: 20px;
            padding: 24px 28px 30px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.18);
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }
        .wizard-title {
            font-size: 24px;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 6px;
        }
        .wizard-subtitle {
            font-size: 14px;
            color: #64748b;
            margin-bottom: 20px;
        }
        .wizard-steps {
            display: flex;
            gap: 12px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        .wizard-step {
            flex: 1;
            min-width: 120px;
            padding: 8px 10px;
            border-radius: 999px;
            background: #e2e8f0;
            color: #475569;
            font-size: 13px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .wizard-step.active {
            background: #0d6efd;
            color: #fff;
            font-weight: 600;
        }
        .wizard-step span {
            margin-right: 6px;
            font-weight: 700;
        }

        .step-title {
            font-size: 16px;
            font-weight: 600;
            color: #0f172a;
            margin: 15px 0 10px;
        }

        .step-muted {
            font-size: 13px;
            color: #94a3b8;
            margin-bottom: 6px;
        }

        .options-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
            gap: 10px;
        }

        .option-card {
            position: relative;
            padding: 10px 12px;
            border-radius: 14px;
            background: #f1f5f9;
            cursor: pointer;
            border: 2px solid transparent;
            transition: all .18s ease;
            font-size: 14px;
            color: #0f172a;
            text-align: left;
        }
        .option-card small {
            display: block;
            font-size: 11px;
            color: #64748b;
        }
        .option-card:hover {
            background: #e0edff;
        }
        .option-card.selected {
            border-color: #0d6efd;
            background: #e0edff;
            box-shadow: 0 0 0 1px rgba(37, 99, 235, 0.3);
        }

        .doctor-section.disabled,
        .horario-section.disabled {
            opacity: 0.5;
            pointer-events: none;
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

        .btn-submit {
            margin-top: 15px;
        }

        .msg-success, .msg-error {
            margin-bottom: 15px;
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
        <?= htmlspecialchars($nombre_paciente) ?> (paciente) |
        <a href="dashboard.php">Volver al panel</a>
    </span>
</div>

<div class="wizard-container">
    <div class="wizard-title">Agendar nueva cita</div>
    <div class="wizard-subtitle">
        Selecciona una especialidad, luego un doctor y finalmente la fecha y un horario disponible (cada 20 minutos).
    </div>

    <div class="wizard-steps">
        <div class="wizard-step active" id="step1-ind"><span>1</span>Especialidad</div>
        <div class="wizard-step" id="step2-ind"><span>2</span>Doctor</div>
        <div class="wizard-step" id="step3-ind"><span>3</span>Fecha y hora</div>
    </div>

    <div id="msg-success" class="msg-success" style="display:none;"></div>
    <div id="msg-error" class="msg-error" style="display:none;"></div>

    <form id="formCita">
        <!-- === PASO 1: ESPECIALIDAD (via API) === -->
        <div>
            <div class="step-title">1. Selecciona la especialidad</div>
            <p class="step-muted">Haz clic en una especialidad para continuar.</p>

            <div class="options-grid" id="listaEspecialidades">
                <p>Cargando especialidades...</p>
            </div>
        </div>

        <!-- === PASO 2: DOCTOR (via API) === -->
        <div class="doctor-section disabled" id="doctorSection">
            <div class="step-title" style="margin-top:18px;">2. Selecciona el doctor</div>
            <p class="step-muted">Mostrando doctores de la especialidad seleccionada.</p>

            <div class="options-grid" id="listaDoctores">
                <!-- Se llena con JS desde la API -->
            </div>
        </div>

        <!-- === PASO 3: FECHA / HORA (via API + slots 20 min) === -->
        <div class="horario-section disabled" id="horarioSection">
            <div class="step-title" style="margin-top:18px;">3. Fecha, hora y motivo</div>
            <div class="form-row">
                <div class="field">
                    <label>Fecha</label>
                    <input type="date" name="fecha" id="fecha" min="<?= $hoy ?>" required>
                </div>
            </div>

            <p class="step-muted" style="margin-top:8px;">
                Elige un horario disponible. Los horarios ocupados aparecerán en rojo.
            </p>

            <div class="horas-grid" id="horasGrid">
                <!-- Aquí se pintan los bloques de 20 minutos -->
            </div>

            <!-- input para tener la hora elegida (no se muestra al usuario) -->
            <input type="hidden" name="hora" id="hora">

            <label style="margin-top:10px; display:block;">Motivo de la consulta (opcional)</label>
            <textarea name="motivo" id="motivo" rows="3"
                      placeholder="Ej: dolor de cabeza desde hace 2 días..."></textarea>

            <button type="submit" class="btn btn-submit" id="btnGuardar">
                Confirmar cita
            </button>
        </div>
    </form>
</div>

<!-- ===== CHATBOT (flotante) ===== -->
<div class="chatbot-window" id="chatWindowAgendar">
    <div class="chatbot-header">
        <div class="chatbot-avatar">
            <img src="avatar_chat.png" alt="Avatar">
        </div>
        <div class="chatbot-title">Cedia</div>
        <div class="chatbot-header-actions" id="chatCloseBtnAgendar">–</div>
    </div>

    <div class="chatbot-body" id="chatBodyAgendar">
        <div class="chat-msg bot">
            ¡Hola <?= htmlspecialchars($nombre_paciente) ?>! 👋<br>
            Cuéntame qué síntomas tienes y te recomendaré una especialidad médica.
        </div>
    </div>

    <div class="chatbot-footer">
        <form id="chatFormAgendar" autocomplete="off">
            <input type="text" id="chatInputAgendar"
                   placeholder="Ej: tengo dolor de pecho y palpitaciones..." required>
            <button type="submit" id="chatSubmitAgendar">Enviar</button>
        </form>
    </div>
</div>

<div class="chatbot-toggle" id="chatToggleAgendar">
    <img src="avatar_chat.png" alt="Chat">
</div>

<footer>
    © <?= date('Y') ?> Sistema de Citas Médicas — Agendamiento
</footer>

<script>
    const API_BASE      = 'api.php';
    const PACIENTE_ID   = <?= $paciente_id ?>;

    const listaEspecialidades = document.getElementById('listaEspecialidades');
    const listaDoctores       = document.getElementById('listaDoctores');
    const doctorSection       = document.getElementById('doctorSection');
    const horarioSection      = document.getElementById('horarioSection');
    const msgSuccess          = document.getElementById('msg-success');
    const msgError            = document.getElementById('msg-error');
    const formCita            = document.getElementById('formCita');
    const btnGuardar          = document.getElementById('btnGuardar');
    const fechaInput          = document.getElementById('fecha');
    const horasGrid           = document.getElementById('horasGrid');
    const horaHidden          = document.getElementById('hora');
    const motivoInput         = document.getElementById('motivo');

    const step1Ind = document.getElementById('step1-ind');
    const step2Ind = document.getElementById('step2-ind');
    const step3Ind = document.getElementById('step3-ind');

    let especialidades = [];
    let doctores       = [];
    let especialidadSeleccionada = null;
    let doctorSeleccionado       = null;
    let horaSeleccionada         = null;

    // Helpers de UI
    function showSuccess(msg) {
        msgSuccess.style.display = 'block';
        msgSuccess.textContent = msg;
        msgError.style.display = 'none';
    }
    function showError(msg) {
        msgError.style.display = 'block';
        msgError.textContent = msg;
        msgSuccess.style.display = 'none';
    }
    function clearMessages() {
        msgSuccess.style.display = 'none';
        msgError.style.display = 'none';
        msgSuccess.textContent = '';
        msgError.textContent = '';
    }

    // ===== ESPECIALIDADES =====
    async function cargarEspecialidades() {
        listaEspecialidades.innerHTML = "<p>Cargando especialidades...</p>";
        try {
            const resp = await fetch(`${API_BASE}?resource=especialidades`);
            const data = await resp.json();
            if (Array.isArray(data) && data.length > 0) {
                especialidades = data;
                renderEspecialidades();
            } else {
                listaEspecialidades.innerHTML = "<p>No hay especialidades disponibles.</p>";
            }
        } catch (err) {
            console.error(err);
            listaEspecialidades.innerHTML = "<p>Error al cargar especialidades.</p>";
        }
    }

    function renderEspecialidades() {
        listaEspecialidades.innerHTML = "";
        especialidades.forEach(esp => {
            const card = document.createElement('div');
            card.className = 'option-card esp-card';
            card.dataset.id = esp.id;
            card.textContent = esp.nombre;
            card.addEventListener('click', () => seleccionarEspecialidad(esp.id));
            listaEspecialidades.appendChild(card);
        });
    }

    async function seleccionarEspecialidad(espId) {
        especialidadSeleccionada = espId;
        clearMessages();

        step1Ind.classList.add('active');
        step2Ind.classList.add('active');
        step3Ind.classList.remove('active');

        document.querySelectorAll('.esp-card').forEach(c => {
            c.classList.remove('selected');
            if (c.dataset.id == espId) {
                c.classList.add('selected');
            }
        });

        doctorSection.classList.remove('disabled');
        horarioSection.classList.add('disabled');
        listaDoctores.innerHTML = "<p>Cargando doctores...</p>";
        doctorSeleccionado = null;
        horaSeleccionada   = null;
        horaHidden.value   = '';
        horasGrid.innerHTML = '';

        await cargarDoctoresPorEspecialidad(espId);
    }

    // ===== DOCTORES =====
    async function cargarDoctoresPorEspecialidad(espId) {
        try {
            const resp = await fetch(`${API_BASE}?resource=usuarios&rol=doctor`);
            const data = await resp.json();
            if (Array.isArray(data) && data.length > 0) {
                doctores = data.filter(d => String(d.especialidad_id) === String(espId));
                renderDoctores();
            } else {
                listaDoctores.innerHTML = "<p>No hay doctores registrados.</p>";
            }
        } catch (err) {
            console.error(err);
            listaDoctores.innerHTML = "<p>Error al cargar doctores.</p>";
        }
    }

    function renderDoctores() {
        if (!doctores.length) {
            listaDoctores.innerHTML = "<p>No hay doctores para esta especialidad.</p>";
            return;
        }
        listaDoctores.innerHTML = "";
        doctores.forEach(doc => {
            const card = document.createElement('div');
            card.className = 'option-card doctor-card';
            card.dataset.id = doc.id;
            card.innerHTML = `
                ${doc.nombre}
                <small>ID: ${doc.id}</small>
            `;
            card.addEventListener('click', () => seleccionarDoctor(doc.id));
            listaDoctores.appendChild(card);
        });
    }

    function seleccionarDoctor(docId) {
        doctorSeleccionado = docId;
        clearMessages();

        step3Ind.classList.add('active');

        document.querySelectorAll('.doctor-card').forEach(c => {
            c.classList.remove('selected');
            if (c.dataset.id == docId) {
                c.classList.add('selected');
            }
        });

        horarioSection.classList.remove('disabled');

        horaSeleccionada = null;
        horaHidden.value = '';
        horasGrid.innerHTML = '';

        if (fechaInput.value) {
            cargarHorarios();
        }
    }

    // ===== HORARIOS (20 minutos) =====
    fechaInput.addEventListener('change', () => {
        clearMessages();
        horaSeleccionada = null;
        horaHidden.value = '';
        if (doctorSeleccionado && fechaInput.value) {
            cargarHorarios();
        } else {
            horasGrid.innerHTML = '';
        }
    });

    async function cargarHorarios() {
        if (!doctorSeleccionado || !fechaInput.value) return;

        horasGrid.innerHTML = "<p>Cargando horarios...</p>";

        try {
            const resp = await fetch(
                `${API_BASE}?resource=citas&doctor_id=${doctorSeleccionado}&fecha=${encodeURIComponent(fechaInput.value)}`
            );
            const data = await resp.json();

            const ocupadas = new Set();
            if (Array.isArray(data)) {
                data.forEach(cita => {
                    if (cita.hora) {
                        const hhmm = String(cita.hora).substring(0,5);
                        ocupadas.add(hhmm);
                    }
                });
            }

            renderHorarios(ocupadas);
        } catch (err) {
            console.error(err);
            horasGrid.innerHTML = "<p>Error al cargar horarios del doctor.</p>";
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

            horasGrid.appendChild(card);
        }
    }

    function seleccionarHora(hhmm, card) {
        if (card.classList.contains('ocupado')) return;

        horaSeleccionada = hhmm;
        horaHidden.value = hhmm;

        document.querySelectorAll('.slot-card.libre').forEach(c => {
            c.classList.remove('selected');
        });
        card.classList.add('selected');
    }

    // ===== ENVIAR CITA A LA API =====
    formCita.addEventListener('submit', async (e) => {
        e.preventDefault();
        clearMessages();

        if (!especialidadSeleccionada) {
            showError("Debes seleccionar una especialidad.");
            return;
        }
        if (!doctorSeleccionado) {
            showError("Debes seleccionar un doctor.");
            return;
        }

        const fecha = fechaInput.value.trim();
        const hora  = horaHidden.value.trim();
        const motivo= motivoInput.value.trim();

        if (!fecha) {
            showError("Debes seleccionar una fecha.");
            return;
        }
        if (!hora) {
            showError("Debes seleccionar un horario disponible.");
            return;
        }

        btnGuardar.disabled = true;

        try {
            const resp = await fetch(`${API_BASE}?resource=citas`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    accion:      'crear',
                    paciente_id: PACIENTE_ID,
                    doctor_id:   doctorSeleccionado,
                    fecha:       fecha,
                    hora:        hora,
                    motivo:      motivo
                })
            });

            const data = await resp.json();

            if (resp.status === 409 && data.code === 'HORARIO_OCUPADO') {
                showError("Ese horario acaba de ser ocupado por otro paciente. Elige otro horario.");
                await cargarHorarios();
                horaSeleccionada = null;
                horaHidden.value = '';
                return;
            }

            if (data.ok) {
                showSuccess("Cita registrada correctamente.");
                motivoInput.value = '';
                horaSeleccionada = null;
                horaHidden.value = '';
                await cargarHorarios();
            } else {
                showError(data.error || "Error al registrar la cita.");
            }
        } catch (err) {
            console.error(err);
            showError("No se pudo conectar con la API para registrar la cita.");
        } finally {
            btnGuardar.disabled = false;
        }
    });

    // ===== CHATBOT EN ESTA PÁGINA =====
    const chatWindowAgendar   = document.getElementById('chatWindowAgendar');
    const chatToggleAgendar   = document.getElementById('chatToggleAgendar');
    const chatCloseBtnAgendar = document.getElementById('chatCloseBtnAgendar');
    const chatBodyAgendar     = document.getElementById('chatBodyAgendar');
    const chatFormAgendar     = document.getElementById('chatFormAgendar');
    const chatInputAgendar    = document.getElementById('chatInputAgendar');
    const chatSubmitAgendar   = document.getElementById('chatSubmitAgendar');

    function scrollChatBottomAgendar() {
        chatBodyAgendar.scrollTop = chatBodyAgendar.scrollHeight;
    }

    function addChatMsgAgendar(tipo, textoHTML) {
        const div = document.createElement('div');
        div.classList.add('chat-msg', tipo);
        div.innerHTML = textoHTML;
        chatBodyAgendar.appendChild(div);
        scrollChatBottomAgendar();
    }

    if (chatToggleAgendar && chatWindowAgendar) {
        chatToggleAgendar.addEventListener('click', () => {
            chatWindowAgendar.classList.toggle('open');
            if (chatWindowAgendar.classList.contains('open')) {
                scrollChatBottomAgendar();
                chatInputAgendar.focus();
            }
        });
    }

    if (chatCloseBtnAgendar && chatWindowAgendar) {
        chatCloseBtnAgendar.addEventListener('click', () => {
            chatWindowAgendar.classList.remove('open');
        });
    }

    if (chatFormAgendar) {
        chatFormAgendar.addEventListener('submit', async (e) => {
            e.preventDefault();
            const texto = chatInputAgendar.value.trim();
            if (!texto) return;

            addChatMsgAgendar('user', texto.replace(/</g,"&lt;").replace(/>/g,"&gt;"));
            chatInputAgendar.value = '';
            chatInputAgendar.focus();
            chatSubmitAgendar.disabled = true;

            try {
                const resp = await fetch(`${API_BASE}?resource=chatbot`, {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({ mensaje: texto })
                });
                const data = await resp.json();
                if (data && data.ok) {
                    addChatMsgAgendar('bot', data.respuesta);
                } else {
                    addChatMsgAgendar('bot', 'Ocurrió un error procesando tu mensaje. Intenta nuevamente.');
                }
            } catch (err) {
                addChatMsgAgendar('bot', 'No se pudo conectar con el servidor. Verifica tu conexión.');
            } finally {
                chatSubmitAgendar.disabled = false;
            }
        });
    }

    scrollChatBottomAgendar();

    // Cargar datos iniciales
    cargarEspecialidades();
</script>
</body>
</html>
