<?php
session_start();
if (!isset($_SESSION['usuario_id'])) {
    header("Location: index.html?login=1");
    exit();
}
$nombreUsuario = htmlspecialchars($_SESSION['usuario_nombre'] ?? 'Candidato');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AIVA — Simulador de Entrevista | JobReady</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <style>
        :root {
            --bg-dark: #0A0A12;
            --bg-panel: #131326;
            --accent-blue: #3B82F6;
            --accent-glow: #60A5FA;
            --field-bg: #1C1C30;
            --field-border: #2D2D50;
            --text-primary: #FFFFFF;
            --text-muted: #94A3B8;
            --tag-user: #34D399;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }

        body {
            background-color: var(--bg-dark);
            color: var(--text-primary);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* Barra superior estilo AIVA */
        .top-bar {
            background: var(--bg-panel);
            min-height: 64px;
            padding: 10px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid var(--field-border);
        }

        .brand {
            font-family: Georgia, serif;
            font-size: 1.3rem;
            font-weight: bold;
            color: var(--accent-blue);
            letter-spacing: 1px;
        }

        .top-right {
            display: flex;
            align-items: center;
            gap: 18px;
        }

        .candidate-name {
            color: var(--text-muted);
            font-size: 0.9rem;
        }

        .clock {
            font-family: Consolas, monospace;
            font-size: 1rem;
            color: var(--accent-glow);
        }

        .btn-salir {
            background: transparent;
            border: 1px solid #ef4444;
            color: #ef4444;
            padding: 6px 14px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 0.9rem;
            transition: 0.2s;
            cursor: pointer;
            white-space: nowrap;
        }

        .btn-salir:hover { background: #ef4444; color: #fff; }

        /* Pantalla 1: Selector de Configuración */
        .setup-wrapper {
            flex: 1;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .setup-card {
            background: var(--bg-panel);
            border: 1px solid var(--field-border);
            border-radius: 16px;
            padding: 36px;
            width: 100%;
            max-width: 460px;
            text-align: center;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.4);
        }

        .setup-card h1 {
            font-family: Georgia, serif;
            font-size: 1.7rem;
            margin: 10px 0 6px;
        }

        .setup-card p { color: var(--text-muted); font-size: 0.95rem; margin-bottom: 24px; }

        .segmented-group {
            display: flex;
            background: var(--field-bg);
            border: 1px solid var(--field-border);
            border-radius: 8px;
            padding: 4px;
            margin-bottom: 18px;
        }

        .segmented-btn {
            flex: 1;
            padding: 10px;
            border: none;
            background: transparent;
            color: var(--text-muted);
            font-weight: 600;
            border-radius: 6px;
            cursor: pointer;
            transition: 0.2s;
        }

        .segmented-btn.active {
            background: var(--accent-blue);
            color: #fff;
        }

        .custom-input {
            width: 100%;
            padding: 12px 14px;
            background: var(--field-bg);
            border: 1px solid var(--field-border);
            border-radius: 8px;
            color: #fff;
            font-size: 1rem;
            margin-bottom: 18px;
            outline: none;
        }

        .custom-input:focus { border-color: var(--accent-blue); }

        .btn-comenzar {
            width: 100%;
            padding: 14px;
            background: var(--accent-blue);
            color: #fff;
            border: none;
            border-radius: 8px;
            font-family: Georgia, serif;
            font-size: 1.05rem;
            font-weight: bold;
            cursor: pointer;
            margin-top: 10px;
            transition: 0.2s;
        }

        .btn-comenzar:hover { background: #2563eb; }

        /* Pantalla 2: Sala de Entrevista */
        .interview-wrapper {
            flex: 1;
            max-width: 900px;
            width: 100%;
            margin: 0 auto;
            padding: 20px;
            display: none;
            flex-direction: column;
            height: calc(100vh - 64px);
        }

        /* Animación IA */
        .voice-stage {
            text-align: center;
            padding: 15px 0;
            display: none;
        }

        .ai-orb {
            width: 110px;
            height: 110px;
            margin: 0 auto 14px;
            border-radius: 50%;
            background: radial-gradient(circle, var(--accent-glow) 0%, var(--accent-blue) 60%, transparent 100%);
            box-shadow: 0 0 25px rgba(59, 130, 246, 0.5);
            transition: all 0.3s ease;
        }

        .ai-orb.thinking {
            animation: pulseThinking 1s infinite alternate;
            background: radial-gradient(circle, #a855f7 0%, #6366f1 70%, transparent 100%);
            box-shadow: 0 0 35px rgba(168, 85, 247, 0.8);
        }

        .ai-orb.speaking {
            animation: pulseSpeaking 0.45s infinite alternate;
            box-shadow: 0 0 45px rgba(96, 165, 250, 0.95);
        }

        .ai-orb.listening {
            background: radial-gradient(circle, #34D399 0%, #059669 70%, transparent 100%);
            box-shadow: 0 0 35px rgba(52, 211, 153, 0.85);
            animation: pulseListening 1.2s infinite alternate;
        }

        @keyframes pulseThinking { from { transform: scale(0.92); } to { transform: scale(1.06); } }
        @keyframes pulseSpeaking { from { transform: scale(0.95); } to { transform: scale(1.15); } }
        @keyframes pulseListening { from { transform: scale(1); } to { transform: scale(1.08); } }

        .subtitle-label {
            font-family: Georgia, serif;
            font-size: 1.05rem;
            font-weight: bold;
            color: var(--text-primary);
            max-width: 680px;
            margin: 0 auto 10px;
            min-height: 28px;
        }

        .voice-controls {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 8px;
            flex-wrap: wrap;
        }

        .btn-mic {
            background: var(--field-bg);
            border: 1px solid var(--tag-user);
            color: var(--tag-user);
            padding: 6px 14px;
            border-radius: 20px;
            cursor: pointer;
            font-size: 0.85rem;
        }

        .btn-finish-interview {
            background: rgba(239, 68, 68, 0.12);
            border: 1px solid #ef4444;
            color: #f87171;
            padding: 6px 14px;
            border-radius: 20px;
            cursor: pointer;
            font-size: 0.85rem;
            transition: 0.2s;
        }

        .btn-finish-interview:hover {
            background: #ef4444;
            color: #fff;
        }

        /* Historial de conversación */
        .chat-box {
            flex: 1;
            background: var(--bg-panel);
            border: 1px solid var(--field-border);
            border-radius: 12px;
            padding: 20px;
            overflow-y: auto;
            font-family: Consolas, monospace;
            font-size: 0.95rem;
            line-height: 1.6;
        }

        .msg { margin-bottom: 16px; }
        .msg-ia { color: var(--accent-glow); font-weight: bold; }
        .msg-user { color: var(--tag-user); font-weight: bold; }

        .loading-text {
            color: var(--text-muted);
            font-size: 0.9rem;
            padding: 8px 0;
            display: none;
        }

        /* Barra inferior de escritura (Solo Chat) */
        .input-bar {
            display: flex;
            gap: 12px;
            margin-top: 14px;
        }

        .input-bar input {
            flex: 1;
            padding: 14px;
            background: var(--field-bg);
            border: 1px solid var(--field-border);
            border-radius: 8px;
            color: #fff;
            font-size: 1rem;
            outline: none;
        }

        .input-bar input:focus { border-color: var(--accent-blue); }

        .btn-enviar {
            background: var(--accent-blue);
            color: #fff;
            border: none;
            padding: 0 24px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
        }

        .btn-finalizar-chat {
            background: transparent;
            border: 1px solid #ef4444;
            color: #f87171;
            padding: 0 16px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
        }

        .btn-finalizar-chat:hover {
            background: #ef4444;
            color: #fff;
        }

        /* Barra final de reporte PDF */
        .finish-banner {
            display: none;
            background: #1e293b;
            border: 1px solid var(--tag-user);
            border-radius: 10px;
            padding: 16px;
            margin-top: 14px;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }

        .btn-pdf {
            background: var(--tag-user);
            color: #0A0A12;
            border: none;
            padding: 10px 18px;
            border-radius: 6px;
            font-weight: bold;
            cursor: pointer;
        }

        /* Ajustes responsivos para versión móvil */
        @media (max-width: 680px) {
            .top-bar {
                padding: 10px 14px;
                flex-direction: column;
                gap: 8px;
            }

            .brand {
                font-size: 1.05rem;
                width: 100%;
                text-align: center;
                padding-bottom: 6px;
                border-bottom: 1px solid rgba(45, 45, 80, 0.8);
            }

            .top-right {
                width: 100%;
                justify-content: space-between;
                gap: 8px;
            }

            .candidate-name {
                font-size: 0.82rem;
                max-width: 45%;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }

            .clock {
                font-size: 0.86rem;
            }

            .btn-salir {
                padding: 5px 10px;
                font-size: 0.8rem;
            }

            .setup-card {
                padding: 24px 18px;
            }

            .setup-card h1 {
                font-size: 1.45rem;
            }

            .interview-wrapper {
                padding: 12px;
                height: calc(100vh - 88px);
            }

            .ai-orb {
                width: 84px;
                height: 84px;
            }

            .subtitle-label {
                font-size: 0.95rem;
            }

            .input-bar {
                flex-wrap: wrap;
            }

            .input-bar input {
                width: 100%;
                flex: none;
            }

            .btn-enviar,
            .btn-finalizar-chat {
                flex: 1;
                padding: 12px;
            }
        }
    </style>
</head>
<body>

    <header class="top-bar">
        <div class="brand">AIVA | INTERVIEWER</div>
        <div class="top-right">
            <span class="candidate-name">Candidato: <?php echo $nombreUsuario; ?></span>
            <span id="clockLabel" class="clock">00:00:00</span>
            <a href="logout.php" class="btn-salir">Cerrar sesión</a>
        </div>
    </header>

    <!-- PANTALLA 1: CONFIGURACIÓN -->
    <div id="setupScreen" class="setup-wrapper">
        <div class="setup-card">
            <div style="font-size: 3rem;">🎯</div>
            <h1>Configura tu sesión</h1>
            <p>Selecciona el enfoque y cómo deseas interactuar con AIVA</p>

            <div class="segmented-group" id="modeGroup">
                <button type="button" class="segmented-btn active" data-val="General">General</button>
                <button type="button" class="segmented-btn" data-val="Específica">Específica</button>
            </div>

            <input type="text" id="customRole" class="custom-input" placeholder="¿Para qué cargo postulas?" style="display: none;">

            <div style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 8px;">Modo de interacción:</div>
            <div class="segmented-group" id="voiceGroup">
                <button type="button" class="segmented-btn" data-val="chat">Solo Chat</button>
                <button type="button" class="segmented-btn active" data-val="voz">Solo Voz</button>
            </div>

            <button type="button" id="btnComenzar" class="btn-comenzar">COMENZAR</button>
        </div>
    </div>

    <!-- PANTALLA 2: SIMULADOR -->
    <div id="interviewScreen" class="interview-wrapper">
        <div id="voiceStage" class="voice-stage">
            <div id="aiOrb" class="ai-orb"></div>
            <div id="subtitleLabel" class="subtitle-label">Iniciando sistema de audio...</div>
            <div class="voice-controls" id="voiceControlsBar">
                <button type="button" id="btnManualMic" class="btn-mic" onclick="activarMicrofonoManual()">🎙️ Hablar ahora</button>
                <button type="button" id="btnFinalizarVoz" class="btn-finish-interview" onclick="finalizarEntrevistaManual()">⏹️ Finalizar entrevista</button>
            </div>
        </div>

        <div id="chatBox" class="chat-box"></div>

        <div id="loadingLabel" class="loading-text">⏳ AIVA está pensando...</div>

        <form id="chatForm" class="input-bar" style="display: none;">
            <input type="text" id="userInput" placeholder="Escribe tu respuesta aquí..." autocomplete="off">
            <button type="submit" class="btn-enviar">Enviar</button>
            <button type="button" id="btnFinalizarChat" class="btn-finalizar-chat" onclick="finalizarEntrevistaManual()">Finalizar entrevista</button>
        </form>

        <div id="finishBanner" class="finish-banner">
            <span style="color: var(--tag-user); font-weight: bold;">✅ Entrevista Finalizada. ¿Deseas guardar tu reporte?</span>
            <div style="display: flex; gap: 10px;">
                <button type="button" class="btn-pdf" onclick="generarPDF()">📄 Descargar Reporte PDF</button>
                <button type="button" class="btn-salir" style="border-color: var(--accent-blue); color: var(--accent-glow);" onclick="location.reload()">Nueva Entrevista</button>
            </div>
        </div>
    </div>

    <script>
        let contextoEntrevista = "General";
        let modoVoz = true;
        let interviewFinished = false;
        let isListening = false;
        let historialLocal = [];
        const reproductorVoz = new Audio();
        let colaFrases = [];
        let hablandoActivo = false;

        // 1. Reloj en tiempo real
        function actualizarReloj() {
            const ahora = new Date();
            document.getElementById("clockLabel").textContent = ahora.toLocaleTimeString("es-CO", { hour12: false });
        }
        setInterval(actualizarReloj, 1000);
        actualizarReloj();

        // 2. Botones de selección
        let tipoEntrevista = "General";
        let tipoInteraccion = "voz";

        document.querySelectorAll("#modeGroup .segmented-btn").forEach(btn => {
            btn.addEventListener("click", () => {
                document.querySelectorAll("#modeGroup .segmented-btn").forEach(b => b.classList.remove("active"));
                btn.classList.add("active");
                tipoEntrevista = btn.dataset.val;
                document.getElementById("customRole").style.display = (tipoEntrevista === "Específica") ? "block" : "none";
            });
        });

        document.querySelectorAll("#voiceGroup .segmented-btn").forEach(btn => {
            btn.addEventListener("click", () => {
                document.querySelectorAll("#voiceGroup .segmented-btn").forEach(b => b.classList.remove("active"));
                btn.classList.add("active");
                tipoInteraccion = btn.dataset.val;
            });
        });

        // 3. Botón COMENZAR
        document.getElementById("btnComenzar").addEventListener("click", () => {
            if (tipoEntrevista === "Específica") {
                const cargo = document.getElementById("customRole").value.trim();
                if (!cargo) {
                    alert("Por favor indica el cargo al que postulas.");
                    return;
                }
                contextoEntrevista = cargo;
            } else {
                contextoEntrevista = "General";
            }

            modoVoz = (tipoInteraccion === "voz");

            // Desbloquea el reproductor de audio con la interacción directa del usuario
            if (modoVoz) {
                reproductorVoz.src = "data:audio/wav;base64,UklGRigAAABXQVZFZm10IBIAAAABAAEARKwAAIhYAQACABAAAABkYXRhAgAAAAEA";
                reproductorVoz.play().then(() => {
                    reproductorVoz.pause();
                    reproductorVoz.currentTime = 0;
                }).catch(() => {});
            }

            document.getElementById("setupScreen").style.display = "none";
            document.getElementById("interviewScreen").style.display = "flex";

            if (modoVoz) {
                document.getElementById("voiceStage").style.display = "block";
                document.getElementById("chatForm").style.display = "none";
            } else {
                document.getElementById("voiceStage").style.display = "none";
                document.getElementById("chatForm").style.display = "flex";
            }

            iniciarEntrevistaIA();
        });

        // 4. Estados de animación del orbe
        function cambiarEstadoAnimacion(estado) {
            const orb = document.getElementById("aiOrb");
            orb.className = "ai-orb";
            if (estado !== "idle") {
                orb.classList.add(estado);
            }
        }

        function marcarEntrevistaComoFinalizada() {
            interviewFinished = true;
            document.getElementById("userInput").disabled = true;
            document.getElementById("userInput").placeholder = "Entrevista finalizada.";
            document.getElementById("chatForm").style.display = "none";
            document.getElementById("voiceControlsBar").style.display = "none";
            document.getElementById("finishBanner").style.display = "flex";
        }

        // 5. Mostrar mensajes
        function mostrarMensaje(emisor, texto) {
            const chatBox = document.getElementById("chatBox");
            const div = document.createElement("div");
            div.className = "msg";

            if (emisor === "IA") {
                div.innerHTML = `<span class="msg-ia">AIVA:</span> ${escapeHTML(texto)}`;
                historialLocal.push({ rol: "AIVA", contenido: texto });
                if (modoVoz) {
                    const sub = document.getElementById("subtitleLabel");
                    sub.textContent = texto;
                    sub.style.color = "#60A5FA";
                    hablarIA(texto);
                }
            } else {
                div.innerHTML = `<span class="msg-user">Tú:</span> ${escapeHTML(texto)}`;
                historialLocal.push({ rol: "Candidato", contenido: texto });
                if (modoVoz) {
                    const sub = document.getElementById("subtitleLabel");
                    sub.textContent = "Procesando tu respuesta...";
                    sub.style.color = "#94A3B8";
                }
            }

            chatBox.appendChild(div);
            chatBox.scrollTop = chatBox.scrollHeight;
        }

        function escapeHTML(str) {
            return str.replace(/[&<>'"]/g, tag => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;'
            }[tag]));
        }

        // 6. Conexión con api_entrevistador.php
        async function iniciarEntrevistaIA() {
            if (modoVoz) cambiarEstadoAnimacion("thinking");
            else document.getElementById("loadingLabel").style.display = "block";

            try {
                const res = await fetch("api_entrevistador.php", {
                    method: "POST",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify({ action: "start", contexto: contextoEntrevista })
                });

                const rawText = await res.text();
                let data;
                try {
                    data = JSON.parse(rawText);
                } catch (e) {
                    document.getElementById("loadingLabel").style.display = "none";
                    alert("Respuesta inesperada de PHP en api_entrevistador.php:\n" + rawText);
                    return;
                }

                document.getElementById("loadingLabel").style.display = "none";

                if (data.error) {
                    alert("Error de IA: " + data.error);
                    return;
                }
                mostrarMensaje("IA", data.reply);
            } catch (err) {
                document.getElementById("loadingLabel").style.display = "none";
                alert("No se pudo conectar con api_entrevistador.php: " + err.message);
            }
        }

        async function enviarMensajeIA(texto) {
            if (interviewFinished || !texto.trim()) return;

            mostrarMensaje("Tú", texto);

            if (modoVoz) cambiarEstadoAnimacion("thinking");
            else document.getElementById("loadingLabel").style.display = "block";

            try {
                const res = await fetch("api_entrevistador.php", {
                    method: "POST",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify({ action: "message", message: texto })
                });

                const rawText = await res.text();
                let data;
                try {
                    data = JSON.parse(rawText);
                } catch (e) {
                    document.getElementById("loadingLabel").style.display = "none";
                    alert("Respuesta inesperada de PHP:\n" + rawText);
                    return;
                }

                document.getElementById("loadingLabel").style.display = "none";

                if (data.error) {
                    alert("Error: " + data.error);
                    return;
                }

                if (data.finished) {
                    marcarEntrevistaComoFinalizada();
                }

                mostrarMensaje("IA", data.reply);
            } catch (err) {
                document.getElementById("loadingLabel").style.display = "none";
                alert("Error de conexión con la IA: " + err.message);
            }
        }

        async function finalizarEntrevistaManual() {
            if (interviewFinished) return;
            if (!confirm("¿Deseas finalizar la entrevista ahora y recibir tu retroalimentación final?")) {
                return;
            }

            detenerVozIA();
            limpiarTemporizadoresVoz();
            if (recognitionActivo) {
                try { recognitionActivo.abort(); } catch (e) {}
                recognitionActivo = null;
            }
            isListening = false;
            marcarEntrevistaComoFinalizada();

            if (modoVoz) {
                cambiarEstadoAnimacion("thinking");
                const sub = document.getElementById("subtitleLabel");
                sub.textContent = "Generando evaluación final...";
                sub.style.color = "#94A3B8";
            } else {
                document.getElementById("loadingLabel").style.display = "block";
            }

            try {
                const res = await fetch("api_entrevistador.php", {
                    method: "POST",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify({ action: "finish" })
                });

                const rawText = await res.text();
                document.getElementById("loadingLabel").style.display = "none";
                const data = JSON.parse(rawText);

                if (data.reply) {
                    mostrarMensaje("IA", data.reply);
                    if (!modoVoz) {
                        cambiarEstadoAnimacion("idle");
                    }
                }
            } catch (err) {
                document.getElementById("loadingLabel").style.display = "none";
                cambiarEstadoAnimacion("idle");
                const sub = document.getElementById("subtitleLabel");
                sub.textContent = "✅ Entrevista Finalizada.";
                sub.style.color = "#34D399";
            }
        }

        document.getElementById("chatForm").addEventListener("submit", (e) => {
            e.preventDefault();
            const input = document.getElementById("userInput");
            const texto = input.value.trim();
            if (!texto) return;
            input.value = "";
            enviarMensajeIA(texto);
        });

        // 7. Síntesis de Voz (TTS) — Voz femenina latinoamericana natural
        function detenerVozIA() {
            hablandoActivo = false;
            colaFrases = [];
            reproductorVoz.pause();
            reproductorVoz.removeAttribute("src");
            if ("speechSynthesis" in window) {
                window.speechSynthesis.cancel();
            }
        }

        function dividirEnFrases(texto, maxLen = 160) {
            const oraciones = texto.match(/[^.?!]+[.?!]*/g) || [texto];
            const resultado = [];

            oraciones.forEach(oracion => {
                const limpia = oracion.trim();
                if (!limpia) return;

                if (limpia.length <= maxLen) {
                    resultado.push(limpia);
                } else {
                    const palabras = limpia.split(/\s+/);
                    let bloque = "";
                    palabras.forEach(pal => {
                        if ((bloque + " " + pal).trim().length <= maxLen) {
                            bloque = (bloque + " " + pal).trim();
                        } else {
                            if (bloque) resultado.push(bloque);
                            bloque = pal;
                        }
                    });
                    if (bloque) resultado.push(bloque);
                }
            });

            return resultado;
        }

        function finalizarTurnoVoz() {
            hablandoActivo = false;
            if (interviewFinished) {
                cambiarEstadoAnimacion("idle");
                const sub = document.getElementById("subtitleLabel");
                sub.textContent = "✅ Entrevista Finalizada.";
                sub.style.color = "#34D399";
            } else {
                escucharUsuario();
            }
        }

        function hablarRespaldoNavegador(textoLimpio) {
            if (!("speechSynthesis" in window)) {
                finalizarTurnoVoz();
                return;
            }

            const utterance = new SpeechSynthesisUtterance(textoLimpio);
            const voces = window.speechSynthesis.getVoices();
            const masculinas = /pablo|raúl|raul|jorge|álvaro|alvaro|rodrigo|tomás|tomas|alonso|sebastián|sebastian|gonzalo|diego|carlos|david|mark|male/i;
            const latam = /es-(co|mx|us|ar|cl|pe|ve|ec|419)/i;

            const vozLatamFemenina =
                voces.find(v => latam.test(v.lang) && !masculinas.test(v.name)) ||
                voces.find(v => v.lang.toLowerCase().startsWith("es") && !masculinas.test(v.name));

            if (vozLatamFemenina) {
                utterance.voice = vozLatamFemenina;
                utterance.lang = vozLatamFemenina.lang;
            } else {
                utterance.lang = "es-CO";
            }

            utterance.rate = 0.98;
            utterance.pitch = 1.05;
            utterance.onend = finalizarTurnoVoz;
            utterance.onerror = () => cambiarEstadoAnimacion("idle");

            window.speechSynthesis.speak(utterance);
        }

        function reproducirSiguienteFrase(textoCompletoLimpio) {
            if (!hablandoActivo) return;

            if (colaFrases.length === 0) {
                finalizarTurnoVoz();
                return;
            }

            const frase = colaFrases.shift();
            reproductorVoz.src = "voz_aiva.php?texto=" + encodeURIComponent(frase) + "&t=" + Date.now();
            reproductorVoz.playbackRate = 1.04;

            reproductorVoz.onended = () => {
                reproducirSiguienteFrase(textoCompletoLimpio);
            };

            reproductorVoz.onerror = () => {
                hablandoActivo = false;
                hablarRespaldoNavegador(textoCompletoLimpio);
            };

            reproductorVoz.play().catch(() => {
                hablandoActivo = false;
                hablarRespaldoNavegador(textoCompletoLimpio);
            });
        }

        function hablarIA(texto) {
            detenerVozIA();
            cambiarEstadoAnimacion("speaking");

            const textoLimpio = texto.replace(/[*_#\-\n]+/g, " ").replace(/\s+/g, " ").trim();
            if (!textoLimpio) {
                finalizarTurnoVoz();
                return;
            }

            colaFrases = dividirEnFrases(textoLimpio, 160);
            hablandoActivo = true;
            reproducirSiguienteFrase(textoLimpio);
        }

        // 8. Reconocimiento de Voz (STT) con límite de tiempo automático
        let recognitionActivo = null;
        let timerLimiteVoz = null;
        let intervaloCuentaRegresiva = null;

        function limpiarTemporizadoresVoz() {
            if (timerLimiteVoz) {
                clearTimeout(timerLimiteVoz);
                timerLimiteVoz = null;
            }
            if (intervaloCuentaRegresiva) {
                clearInterval(intervaloCuentaRegresiva);
                intervaloCuentaRegresiva = null;
            }
        }

        async function escucharUsuario() {
            const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
            const sub = document.getElementById("subtitleLabel");

            if (!SpeechRecognition) {
                sub.textContent = "Tu navegador no soporta voz. Usa Google Chrome o Microsoft Edge.";
                sub.style.color = "#F59E0B";
                return;
            }

            if (isListening || interviewFinished) return;

            // Verificar acceso real al micrófono
            if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
                try {
                    const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
                    stream.getTracks().forEach(track => track.stop());
                } catch (err) {
                    cambiarEstadoAnimacion("idle");
                    sub.textContent = "🚫 Micrófono bloqueado. Actívalo en el icono junto a la barra de dirección.";
                    sub.style.color = "#EF4444";
                    return;
                }
            }

            limpiarTemporizadoresVoz();
            isListening = true;
            let procesado = false;
            let textoFinal = "";
            let textoParcial = "";

            const recognition = new SpeechRecognition();
            recognitionActivo = recognition;
            recognition.lang = "es-CO";
            recognition.continuous = true;
            recognition.interimResults = true;
            recognition.maxAlternatives = 1;

            function finalizarPorTiempo() {
                if (procesado) return;
                procesado = true;
                limpiarTemporizadoresVoz();
                isListening = false;

                try { recognition.abort(); } catch (e) {}
                recognitionActivo = null;

                const respuestaCapturada = (textoFinal + " " + textoParcial).trim();
                if (respuestaCapturada !== "") {
                    enviarMensajeIA(respuestaCapturada);
                } else {
                    cambiarEstadoAnimacion("idle");
                    sub.textContent = "⏱️ Tiempo agotado sin detectar voz. Haz clic en '🎙️ Hablar ahora' para intentar de nuevo.";
                    sub.style.color = "#F59E0B";
                }
            }

            function iniciarCuentaAtras(segundos, hablandoAhora = false) {
                limpiarTemporizadoresVoz();
                let restantes = segundos;

                if (!hablandoAhora) {
                    sub.textContent = `🎙️ Escuchando... (${restantes}s)`;
                    sub.style.color = "#34D399";
                }

                intervaloCuentaRegresiva = setInterval(() => {
                    restantes--;
                    if (restantes > 0 && !procesado) {
                        if (hablandoAhora) {
                            const preview = (textoFinal + " " + textoParcial).trim();
                            sub.textContent = `🗣️ ${preview} (enviando en ${restantes}s...)`;
                        } else {
                            sub.textContent = `🎙️ Escuchando... (${restantes}s)`;
                        }
                    }
                }, 1000);

                timerLimiteVoz = setTimeout(finalizarPorTiempo, segundos * 1000);
            }

            cambiarEstadoAnimacion("listening");
            iniciarCuentaAtras(10, false); // Límite de 10 segundos para empezar a hablar

            recognition.onresult = (event) => {
                if (procesado) return;

                textoParcial = "";
                for (let i = event.resultIndex; i < event.results.length; i++) {
                    const pieza = event.results[i][0].transcript;
                    if (event.results[i].isFinal) {
                        textoFinal += " " + pieza;
                    } else {
                        textoParcial += pieza;
                    }
                }

                const vistaPrevia = (textoFinal + " " + textoParcial).trim();
                if (vistaPrevia !== "") {
                    sub.textContent = `🗣️ ${vistaPrevia}`;
                    sub.style.color = "#E2E8F0";
                    // Tras detectar voz, espera 3 segundos de pausa para enviar automáticamente
                    iniciarCuentaAtras(3, true);
                }
            };

            recognition.onerror = (event) => {
                if (procesado) return;
                limpiarTemporizadoresVoz();
                isListening = false;
                recognitionActivo = null;
                cambiarEstadoAnimacion("idle");

                if (event.error === "no-speech") {
                    sub.textContent = "⏱️ No se escuchó voz. Haz clic en '🎙️ Hablar ahora' para responder.";
                    sub.style.color = "#94A3B8";
                } else if (event.error === "not-allowed" || event.error === "service-not-allowed") {
                    sub.textContent = "🚫 Permiso de micrófono denegado en el navegador.";
                    sub.style.color = "#EF4444";
                } else if (event.error === "network") {
                    sub.textContent = "⚠️ Sin conexión con el servicio de voz (usa Chrome o Edge).";
                    sub.style.color = "#F59E0B";
                } else if (event.error !== "aborted") {
                    sub.textContent = "Micrófono detenido (" + event.error + "). Presiona '🎙️ Hablar ahora'.";
                    sub.style.color = "#F59E0B";
                }
            };

            recognition.onend = () => {
                if (procesado) return;
                limpiarTemporizadoresVoz();
                isListening = false;
                recognitionActivo = null;

                const respuestaCapturada = (textoFinal + " " + textoParcial).trim();
                if (respuestaCapturada !== "") {
                    procesado = true;
                    enviarMensajeIA(respuestaCapturada);
                } else if (!interviewFinished) {
                    cambiarEstadoAnimacion("idle");
                    sub.textContent = "Micrófono en pausa. Haz clic en '🎙️ Hablar ahora' para responder.";
                    sub.style.color = "#94A3B8";
                }
            };

            try {
                recognition.start();
            } catch (e) {
                limpiarTemporizadoresVoz();
                isListening = false;
                recognitionActivo = null;
                cambiarEstadoAnimacion("idle");
            }
        }

        function activarMicrofonoManual() {
            detenerVozIA();
            limpiarTemporizadoresVoz();
            if (recognitionActivo) {
                try { recognitionActivo.abort(); } catch (e) {}
                recognitionActivo = null;
            }
            isListening = false;
            escucharUsuario();
        }

        // 9. Generar PDF
        function generarPDF() {
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF();

            const ahora = new Date();
            const fechaArchivo = ahora.toISOString().slice(0, 10).replace(/-/g, "");
            const fechaBonita = ahora.toLocaleDateString("es-CO") + " " + ahora.toLocaleTimeString("es-CO", { hour: "2-digit", minute: "2-digit" });

            doc.setFont("helvetica", "bold");
            doc.setFontSize(16);
            doc.text(`Reporte de Entrevista: ${contextoEntrevista}`, 105, 20, { align: "center" });

            doc.setFont("helvetica", "italic");
            doc.setFontSize(10);
            doc.text(`Fecha de simulación: ${fechaBonita}`, 105, 28, { align: "center" });

            doc.setFont("helvetica", "normal");
            doc.setFontSize(11);

            let y = 42;
            historialLocal.forEach(item => {
                const linea = `${item.rol}: ${item.contenido}`;
                const lineasDivididas = doc.splitTextToSize(linea, 180);

                if (y + (lineasDivididas.length * 7) > 280) {
                    doc.addPage();
                    y = 20;
                }

                doc.text(lineasDivididas, 15, y);
                y += (lineasDivididas.length * 6) + 5;
            });

            doc.save(`Reporte_Entrevista_${fechaArchivo}.pdf`);
        }
    </script>
</body>
</html>