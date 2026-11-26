<?php
require_once 'conexion.php';

$mensajeError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $usuario = trim($_POST['usuario'] ?? '');
    $correo = trim($_POST['correo'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($nombre === '' || $usuario === '' || $correo === '' || $password === '') {
        $mensajeError = 'Todos los campos son obligatorios.';
    } else {
        try {
            // Verifica que el usuario o correo no estén ya registrados
            $check = $pdo->prepare("SELECT id FROM usuarios WHERE usuario = :u OR correo = :c LIMIT 1");
            $check->execute([
                ':u' => $usuario,
                ':c' => $correo
            ]);

            if ($check->fetch()) {
                $mensajeError = 'Ese nombre de usuario o correo ya está registrado.';
            } else {
                // Encripta la contraseña y guarda en la base de datos
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);

                $sql = "INSERT INTO usuarios (nombre, usuario, correo, password) VALUES (:n, :u, :c, :p)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':n' => $nombre,
                    ':u' => $usuario,
                    ':c' => $correo,
                    ':p' => $passwordHash
                ]);

                // Redirige al inicio y abre el modal con confirmación
                header("Location: index.html?reg_ok=1");
                exit();
            }
        } catch (PDOException $e) {
            $mensajeError = 'Error al guardar en la base de datos: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>JobReady - Crear Cuenta</title>
    <link rel="stylesheet" href="css/estilos.css">
    <style>
        /* Diseño fluido y moderno para la pantalla de registro */
        body {
            background: radial-gradient(circle at top right, #e0f2fe 0%, #f8fafc 45%, #eef2ff 100%);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        main.registro-main {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 1.2rem;
            max-width: 100%;
            margin: 0;
        }

        .auth-wrapper {
            display: grid;
            grid-template-columns: 1fr 1.25fr;
            max-width: 960px;
            width: 100%;
            background: var(--white);
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 20px 45px rgba(15, 23, 42, 0.12);
            border: 1px solid rgba(226, 232, 240, 0.9);
            animation: cardEntrance 0.45s cubic-bezier(0.16, 1, 0.3, 1);
        }

        @keyframes cardEntrance {
            from {
                opacity: 0;
                transform: translateY(18px) scale(0.98);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        /* Panel izquierdo informativo (Identidad AIVA / JobReady) */
        .auth-side-brand {
            background: linear-gradient(145deg, #0f172a 0%, #1e293b 60%, #0c4a6e 100%);
            color: var(--white);
            padding: 2.8rem 2.2rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
        }

        .auth-side-brand::before {
            content: "";
            position: absolute;
            width: 240px;
            height: 240px;
            background: radial-gradient(circle, rgba(56, 189, 248, 0.25) 0%, transparent 70%);
            top: -60px;
            right: -60px;
            border-radius: 50%;
            pointer-events: none;
        }

        .brand-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(56, 189, 248, 0.15);
            border: 1px solid rgba(56, 189, 248, 0.35);
            color: #7dd3fc;
            padding: 0.4rem 0.9rem;
            border-radius: 999px;
            font-size: 0.82rem;
            font-weight: 600;
            width: fit-content;
            margin-bottom: 1.5rem;
        }

        .auth-side-brand h2 {
            font-size: 1.85rem;
            line-height: 1.25;
            margin-bottom: 1rem;
            font-weight: 700;
        }

        .auth-side-brand p {
            color: #cbd5e1;
            font-size: 0.96rem;
            margin-bottom: 1.8rem;
            line-height: 1.6;
        }

        .feature-list {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 0.95rem;
        }

        .feature-list li {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 0.92rem;
            color: #e2e8f0;
        }

        .feature-icon {
            width: 30px;
            height: 30px;
            border-radius: 8px;
            background: rgba(2, 132, 199, 0.3);
            border: 1px solid rgba(56, 189, 248, 0.3);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.95rem;
            flex-shrink: 0;
        }

        .side-footer-note {
            margin-top: 2rem;
            padding-top: 1.2rem;
            border-top: 1px solid rgba(148, 163, 184, 0.2);
            font-size: 0.82rem;
            color: #94a3b8;
        }

        /* Panel derecho (Formulario limpio sin doble borde) */
        .auth-form-panel {
            padding: 2.6rem 2.8rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .auth-form-header {
            margin-bottom: 1.5rem;
        }

        .auth-form-header h1 {
            color: var(--primary);
            font-size: 1.7rem;
            margin-bottom: 0.35rem;
        }

        .auth-form-header p {
            color: #64748b;
            font-size: 0.94rem;
        }

        .alert-error-box {
            background: #fef2f2;
            color: #dc2626;
            border-left: 4px solid #ef4444;
            padding: 0.8rem 1rem;
            border-radius: 8px;
            margin-bottom: 1.2rem;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .modern-form {
            display: flex;
            flex-direction: column;
            gap: 1.1rem;
        }

        .form-row-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        .input-field-group {
            display: flex;
            flex-direction: column;
            gap: 0.4rem;
        }

        .input-field-group label {
            font-weight: 600;
            color: var(--primary);
            font-size: 0.88rem;
        }

        .input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-icon {
            position: absolute;
            left: 13px;
            color: #94a3b8;
            font-size: 1rem;
            pointer-events: none;
            transition: color 0.2s ease;
        }

        .input-wrapper input {
            width: 100%;
            padding: 0.78rem 0.9rem 0.78rem 2.5rem;
            border: 1.5px solid var(--gray-border);
            border-radius: 10px;
            font-size: 0.95rem;
            color: var(--primary);
            background: #f8fafc;
            outline: none;
            transition: all 0.22s ease;
        }

        .input-wrapper input:focus {
            background: var(--white);
            border-color: var(--accent);
            box-shadow: 0 0 0 4px rgba(2, 132, 199, 0.12);
        }

        .input-wrapper input:focus + .input-icon,
        .input-wrapper:focus-within .input-icon {
            color: var(--accent);
        }

        .toggle-pass-btn {
            position: absolute;
            right: 12px;
            background: none;
            border: none;
            color: #64748b;
            cursor: pointer;
            font-size: 1rem;
            padding: 4px;
            transition: color 0.2s;
        }

        .toggle-pass-btn:hover {
            color: var(--primary);
        }

        /* Medidor visual de seguridad de contraseña */
        .strength-bar-bg {
            height: 4px;
            background: #e2e8f0;
            border-radius: 4px;
            overflow: hidden;
            margin-top: 4px;
        }

        .strength-bar-fill {
            height: 100%;
            width: 0%;
            background: #ef4444;
            transition: width 0.3s ease, background-color 0.3s ease;
        }

        .strength-text {
            font-size: 0.78rem;
            color: #64748b;
        }

        .btn-submit-modern {
            width: 100%;
            padding: 0.92rem;
            margin-top: 0.4rem;
            background: linear-gradient(135deg, var(--accent) 0%, #0369a1 100%);
            color: var(--white);
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            box-shadow: 0 8px 20px rgba(2, 132, 199, 0.25);
            transition: transform 0.2s ease, box-shadow 0.2s ease, opacity 0.2s ease;
        }

        .btn-submit-modern:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 24px rgba(2, 132, 199, 0.35);
        }

        .btn-submit-modern:active {
            transform: translateY(0);
        }

        .login-redirect {
            text-align: center;
            margin-top: 1.3rem;
            font-size: 0.92rem;
            color: #64748b;
        }

        .login-redirect a {
            color: var(--accent);
            font-weight: 600;
            text-decoration: none;
        }

        .login-redirect a:hover {
            text-decoration: underline;
        }

        footer {
            margin-top: 0;
        }

        /* Adaptable a pantallas pequeñas y celulares */
        @media (max-width: 850px) {
            .auth-wrapper {
                grid-template-columns: 1fr;
                max-width: 500px;
            }
            .auth-side-brand {
                padding: 2rem 1.8rem;
            }
            .auth-form-panel {
                padding: 2rem 1.8rem;
            }
            .form-row-2 {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="logo">
            <a href="index.html" style="display: flex; align-items: center; gap: 10px; color: inherit; text-decoration: none;">
                <img src="img/logo.jpeg" alt="JobReady Logo" class="logo-img" style="height: 36px; border-radius: 8px;">
                <span>JobReady</span>
            </a>
        </div>
        <nav>
            <ul>
                <li><a href="index.html">Inicio</a></li>
                <li><a href="quienes.html">Quiénes somos</a></li>
                <li><a href="contacto.html">Contáctenos</a></li>
                <li><a href="index.html?login=1">Entrevistador IA</a></li>
            </ul>
        </nav>
    </header>

    <main class="registro-main">
        <div class="auth-wrapper">
            <!-- Panel Izquierdo de Marca -->
            <aside class="auth-side-brand">
                <div>
                    <div class="brand-badge">🤖 Plataforma con IA AIVA</div>
                    <h2>Tu próximo gran empleo empieza aquí</h2>
                    <p>Crea tu perfil gratuito y entrena tus respuestas frente a nuestra reclutadora virtual antes de tu entrevista real.</p>

                    <ul class="feature-list">
                        <li>
                            <span class="feature-icon">🎙️</span>
                            <span>Entrevistas interactivas por voz o chat</span>
                        </li>
                        <li>
                            <span class="feature-icon">🎯</span>
                            <span>Preguntas adaptadas a tu cargo objetivo</span>
                        </li>
                        <li>
                            <span class="feature-icon">📄</span>
                            <span>Reporte descargable en PDF al finalizar</span>
                        </li>
                    </ul>
                </div>

                <div class="side-footer-note">
                    Proyecto académico y profesional • JobReady 2026
                </div>
            </aside>

            <!-- Panel Derecho de Registro -->
            <section class="auth-form-panel">
                <div class="auth-form-header">
                    <h1>Crear Cuenta</h1>
                    <p>Completa tus datos para comenzar tus simulaciones</p>
                </div>

                <?php if ($mensajeError !== ''): ?>
                    <div class="alert-error-box">
                        <span>⚠️</span>
                        <span><?php echo htmlspecialchars($mensajeError); ?></span>
                    </div>
                <?php endif; ?>

                <form action="registro.php" method="POST" class="modern-form" id="formRegistro">
                    <div class="form-row-2">
                        <div class="input-field-group">
                            <label for="nombre">Nombre completo</label>
                            <div class="input-wrapper">
                                <span class="input-icon">👤</span>
                                <input type="text" id="nombre" name="nombre" required placeholder="Ej. Gabriel Ramírez" value="<?php echo htmlspecialchars($_POST['nombre'] ?? ''); ?>">
                            </div>
                        </div>

                        <div class="input-field-group">
                            <label for="usuario">Usuario</label>
                            <div class="input-wrapper">
                                <span class="input-icon">@</span>
                                <input type="text" id="usuario" name="usuario" required placeholder="Ej. gabriel2026" value="<?php echo htmlspecialchars($_POST['usuario'] ?? ''); ?>">
                            </div>
                        </div>
                    </div>

                    <div class="input-field-group">
                        <label for="correo">Correo electrónico</label>
                        <div class="input-wrapper">
                            <span class="input-icon">✉️</span>
                            <input type="email" id="correo" name="correo" required placeholder="Ej. correo@ejemplo.com" value="<?php echo htmlspecialchars($_POST['correo'] ?? ''); ?>">
                        </div>
                    </div>

                    <div class="input-field-group">
                        <label for="password">Contraseña</label>
                        <div class="input-wrapper">
                            <span class="input-icon">🔒</span>
                            <input type="password" id="password" name="password" required placeholder="Mínimo 4 caracteres" style="padding-right: 2.6rem;">
                            <button type="button" class="toggle-pass-btn" id="togglePass" title="Mostrar u ocultar contraseña">👁️</button>
                        </div>
                        <div class="strength-bar-bg">
                            <div class="strength-bar-fill" id="strengthBar"></div>
                        </div>
                        <span class="strength-text" id="strengthText">Usa letras y números para mayor seguridad</span>
                    </div>

                    <button type="submit" class="btn-submit-modern" id="btnRegistrar">Crear mi cuenta →</button>
                </form>

                <p class="login-redirect">
                    ¿Ya tienes una cuenta? <a href="index.html?login=1">Inicia sesión aquí</a>
                </p>
            </section>
        </div>
    </main>

    <footer>
        <p>&copy; 2026 JobReady - COREDUCACIÓN. Todos los derechos reservados.</p>
    </footer>

    <script>
        // Mostrar / ocultar contraseña
        const passInput = document.getElementById('password');
        const toggleBtn = document.getElementById('togglePass');

        toggleBtn.addEventListener('click', () => {
            const esPassword = passInput.type === 'password';
            passInput.type = esPassword ? 'text' : 'password';
            toggleBtn.textContent = esPassword ? '🙈' : '👁️';
        });

        // Indicador fluido de seguridad de contraseña
        const strengthBar = document.getElementById('strengthBar');
        const strengthText = document.getElementById('strengthText');

        passInput.addEventListener('input', () => {
            const val = passInput.value;
            let puntos = 0;
            if (val.length >= 4) puntos++;
            if (val.length >= 8) puntos++;
            if (/[A-Z]/.test(val) && /[0-9]/.test(val)) puntos++;

            if (val.length === 0) {
                strengthBar.style.width = '0%';
                strengthText.textContent = 'Usa letras y números para mayor seguridad';
                strengthText.style.color = '#64748b';
            } else if (puntos === 1) {
                strengthBar.style.width = '33%';
                strengthBar.style.backgroundColor = '#ef4444';
                strengthText.textContent = 'Seguridad: Básica';
                strengthText.style.color = '#ef4444';
            } else if (puntos === 2) {
                strengthBar.style.width = '66%';
                strengthBar.style.backgroundColor = '#f59e0b';
                strengthText.textContent = 'Seguridad: Media';
                strengthText.style.color = '#d97706';
            } else {
                strengthBar.style.width = '100%';
                strengthBar.style.backgroundColor = '#10b981';
                strengthText.textContent = 'Seguridad: Fuerte';
                strengthText.style.color = '#059669';
            }
        });

        // Feedback visual fluido al enviar el formulario
        document.getElementById('formRegistro').addEventListener('submit', () => {
            const btn = document.getElementById('btnRegistrar');
            btn.textContent = 'Guardando cuenta...';
            btn.style.opacity = '0.8';
        });
    </script>
</body>
</html>