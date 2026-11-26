let contextoEntrevista = "General";
let modoVoz = true;
let interviewFinished = false;
let isListening = false;
let historialLocal = []; // Para generar el PDF igual que en Python

// 1. Reloj en tiempo real (equivalente a _update_clock)
function actualizarReloj() {
    const ahora = new Date();
    document.getElementById("clockLabel").textContent = ahora.toLocaleTimeString("es-CO", { hour12: false });
}
setInterval(actualizarReloj, 1000);
actualizarReloj();

// 2. Controles de selección (General vs Específica / Chat vs Voz)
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

// 4. Estados visuales del orbe IA (reemplaza AnimacionIA)
function cambiarEstadoAnimacion(estado) {
    const orb = document.getElementById("aiOrb");
    orb.className = "ai-orb";
    if (estado !== "idle") {
        orb.classList.add(estado);
    }
}

// 5. Mostrar mensajes en pantalla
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

// 6. Comunicación con api_entrevista.php
async function iniciarEntrevistaIA() {
    if (modoVoz) cambiarEstadoAnimacion("thinking");
    else document.getElementById("loadingLabel").style.display = "block";

    try {
        const res = await fetch("api_entrevista.php", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ action: "start", contexto: contextoEntrevista })
        });
        const data = await res.json();

        document.getElementById("loadingLabel").style.display = "none";

        if (data.error) {
            alert("Error: " + data.error);
            return;
        }
        mostrarMensaje("IA", data.reply);
    } catch (err) {
        document.getElementById("loadingLabel").style.display = "none";
        alert("No se pudo conectar con el servidor PHP.");
    }
}

async function enviarMensajeIA(texto) {
    if (interviewFinished || !texto.trim()) return;

    mostrarMensaje("Tú", texto);

    if (modoVoz) cambiarEstadoAnimacion("thinking");
    else document.getElementById("loadingLabel").style.display = "block";

    try {
        const res = await fetch("api_entrevista.php", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ action: "message", message: texto })
        });
        const data = await res.json();

        document.getElementById("loadingLabel").style.display = "none";

        if (data.error) {
            alert("Error: " + data.error);
            return;
        }

        if (data.finished) {
            interviewFinished = true;
            document.getElementById("userInput").disabled = true;
            document.getElementById("userInput").placeholder = "Entrevista finalizada.";
            document.getElementById("finishBanner").style.display = "flex";
        }

        mostrarMensaje("IA", data.reply);
    } catch (err) {
        document.getElementById("loadingLabel").style.display = "none";
        alert("Error de conexión con la IA.");
    }
}

// Envío en modo Solo Chat
document.getElementById("chatForm").addEventListener("submit", (e) => {
    e.preventDefault();
    const input = document.getElementById("userInput");
    const texto = input.value.trim();
    if (!texto) return;
    input.value = "";
    enviarMensajeIA(texto);
});

// 7. Síntesis de Voz (TTS - Reemplaza gTTS + pygame)
function hablarIA(texto) {
    if (!("speechSynthesis" in window)) return;

    window.speechSynthesis.cancel();
    cambiarEstadoAnimacion("speaking");

    const textoLimpio = texto.replace(/[*_\-\n]/g, " ").replace(/\s+/g, " ").trim();
    const utterance = new SpeechSynthesisUtterance(textoLimpio);
    utterance.lang = "es-CO";
    utterance.rate = 1.02;

    // Buscar voz en español si está disponible
    const voces = window.speechSynthesis.getVoices();
    const vozEs = voces.find(v => v.lang.includes("es-CO") || v.lang.includes("es-MX") || v.lang.includes("es"));
    if (vozEs) utterance.voice = vozEs;

    utterance.onend = () => {
        if (interviewFinished) {
            cambiarEstadoAnimacion("idle");
            const sub = document.getElementById("subtitleLabel");
            sub.textContent = "✅ Entrevista Finalizada.";
            sub.style.color = "#34D399";
        } else {
            escucharUsuario();
        }
    };

    utterance.onerror = () => {
        cambiarEstadoAnimacion("idle");
    };
let contextoEntrevista = "General";
let modoVoz = true;
let interviewFinished = false;
let isListening = false;
let historialLocal = []; // Para generar el PDF igual que en Python

// 1. Reloj en tiempo real (equivalente a _update_clock)
function actualizarReloj() {
    const ahora = new Date();
    document.getElementById("clockLabel").textContent = ahora.toLocaleTimeString("es-CO", { hour12: false });
}
setInterval(actualizarReloj, 1000);
actualizarReloj();

// 2. Controles de selección (General vs Específica / Chat vs Voz)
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

// 4. Estados visuales del orbe IA (reemplaza AnimacionIA)
function cambiarEstadoAnimacion(estado) {
    const orb = document.getElementById("aiOrb");
    orb.className = "ai-orb";
    if (estado !== "idle") {
        orb.classList.add(estado);
    }
}

// 5. Mostrar mensajes en pantalla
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

// 6. Comunicación con api_entrevistador.php
async function iniciarEntrevistaIA() {
    if (modoVoz) cambiarEstadoAnimacion("thinking");
    else document.getElementById("loadingLabel").style.display = "block";

    try {
        const res = await fetch("api_entrevistador.php", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ action: "start", contexto: contextoEntrevista })
        });
        const data = await res.json();

        document.getElementById("loadingLabel").style.display = "none";

        if (data.error) {
            alert("Error: " + data.error);
            return;
        }
        mostrarMensaje("IA", data.reply);
    } catch (err) {
        document.getElementById("loadingLabel").style.display = "none";
        alert("No se pudo conectar con el servidor PHP.");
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
        const data = await res.json();

        document.getElementById("loadingLabel").style.display = "none";

        if (data.error) {
            alert("Error: " + data.error);
            return;
        }

        if (data.finished) {
            interviewFinished = true;
            document.getElementById("userInput").disabled = true;
            document.getElementById("userInput").placeholder = "Entrevista finalizada.";
            document.getElementById("finishBanner").style.display = "flex";
        }

        mostrarMensaje("IA", data.reply);
    } catch (err) {
        document.getElementById("loadingLabel").style.display = "none";
        alert("Error de conexión con la IA.");
    }
}

// Envío en modo Solo Chat
document.getElementById("chatForm").addEventListener("submit", (e) => {
    e.preventDefault();
    const input = document.getElementById("userInput");
    const texto = input.value.trim();
    if (!texto) return;
    input.value = "";
    enviarMensajeIA(texto);
});

// 7. Síntesis de Voz (TTS - Reemplaza gTTS + pygame)
function hablarIA(texto) {
    if (!("speechSynthesis" in window)) return;

    window.speechSynthesis.cancel();
    cambiarEstadoAnimacion("speaking");

    const textoLimpio = texto.replace(/[*_\-\n]/g, " ").replace(/\s+/g, " ").trim();
    const utterance = new SpeechSynthesisUtterance(textoLimpio);
    utterance.lang = "es-CO";
    utterance.rate = 1.02;

    // Buscar voz en español si está disponible
    const voces = window.speechSynthesis.getVoices();
    const vozEs = voces.find(v => v.lang.includes("es-CO") || v.lang.includes("es-MX") || v.lang.includes("es"));
    if (vozEs) utterance.voice = vozEs;

    utterance.onend = () => {
        if (interviewFinished) {
            cambiarEstadoAnimacion("idle");
            const sub = document.getElementById("subtitleLabel");
            sub.textContent = "✅ Entrevista Finalizada.";
            sub.style.color = "#34D399";
        } else {
            escucharUsuario();
        }
    };

    utterance.onerror = () => {
        cambiarEstadoAnimacion("idle");
    };

    window.speechSynthesis.speak(utterance);
}

// 8. Reconocimiento de Voz (STT - Reemplaza speech_recognition)
function escucharUsuario() {
    const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
    const sub = document.getElementById("subtitleLabel");

    if (!SpeechRecognition) {
        sub.textContent = "Tu navegador no soporta voz. Usa Chrome o Edge, o cambia a Solo Chat.";
        sub.style.color = "#F59E0B";
        return;
    }

    if (isListening || interviewFinished) return;
    isListening = true;

    const recognition = new SpeechRecognition();
    recognition.lang = "es-CO";
    recognition.interimResults = false;
    recognition.maxAlternatives = 1;

    cambiarEstadoAnimacion("listening");
    sub.textContent = "🎙️ Escuchando... (Habla ahora)";
    sub.style.color = "#34D399";

    recognition.onresult = (event) => {
        isListening = false;
        const transcripcion = event.results[0][0].transcript;
        enviarMensajeIA(transcripcion);
    };

    recognition.onerror = (event) => {
        isListening = false;
        cambiarEstadoAnimacion("idle");
        if (event.error === "no-speech") {
            sub.textContent = "Silencio detectado. Haz clic en 'Hablar ahora' para responder.";
            sub.style.color = "#94A3B8";
        } else {
            sub.textContent = "Micrófono pausado (" + event.error + "). Presiona 'Hablar ahora'.";
            sub.style.color = "#F59E0B";
        }
    };

    recognition.onend = () => {
        isListening = false;
    };

    try {
        recognition.start();
    } catch (e) {
        isListening = false;
    }
}

function activarMicrofonoManual() {
    window.speechSynthesis.cancel();
    escucharUsuario();
}

// 9. Generar PDF (Reemplaza FPDF de Python)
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
    window.speechSynthesis.speak(utterance);
}

// 8. Reconocimiento de Voz (STT - Reemplaza speech_recognition)
function escucharUsuario() {
    const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
    const sub = document.getElementById("subtitleLabel");

    if (!SpeechRecognition) {
        sub.textContent = "Tu navegador no soporta voz. Usa Chrome o Edge, o cambia a Solo Chat.";
        sub.style.color = "#F59E0B";
        return;
    }

    if (isListening || interviewFinished) return;
    isListening = true;

    const recognition = new SpeechRecognition();
    recognition.lang = "es-CO";
    recognition.interimResults = false;
    recognition.maxAlternatives = 1;

    cambiarEstadoAnimacion("listening");
    sub.textContent = "🎙️ Escuchando... (Habla ahora)";
    sub.style.color = "#34D399";

    recognition.onresult = (event) => {
        isListening = false;
        const transcripcion = event.results[0][0].transcript;
        enviarMensajeIA(transcripcion);
    };

    recognition.onerror = (event) => {
        isListening = false;
        cambiarEstadoAnimacion("idle");
        if (event.error === "no-speech") {
            sub.textContent = "Silencio detectado. Haz clic en 'Hablar ahora' para responder.";
            sub.style.color = "#94A3B8";
        } else {
            sub.textContent = "Micrófono pausado (" + event.error + "). Presiona 'Hablar ahora'.";
            sub.style.color = "#F59E0B";
        }
    };

    recognition.onend = () => {
        isListening = false;
    };

    try {
        recognition.start();
    } catch (e) {
        isListening = false;
    }
}

function activarMicrofonoManual() {
            detenerVozIA();
            escucharUsuario();
        }
// 9. Generar PDF (Reemplaza FPDF de Python)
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