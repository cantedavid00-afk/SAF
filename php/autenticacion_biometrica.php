<?php
// autenticacion_biometrica.php
session_start();
require '../includes/conexion.php';
require '../includes/functions.php'; // Asegúrate de que sea el archivo refactorizado
verificar_sesion(); // Asegúrate de que esta función esté definida si la usas aquí

$error = '';
$modo = $_GET['modo'] ?? 'seleccion';
$usuario_encontrado = null;
$mensaje_registro = '';
$usuario_no_encontrado = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['qr_code']) && $modo === 'qr') {
    $qr_code = trim($_POST['qr_code'] ?? '');

    if ($qr_code !== '') {
        // Buscar usuario o visitante por QR
        $usuario_encontrado = iniciarSesionQR($qr_code);

        if ($usuario_encontrado) {
            // Ajustar la forma en que se accede a los datos si la función inicioSesionQR devuelve el tipo_registro
            // Suponiendo que iniciarSesionQR devuelve el array con 'tipo_registro'
            if (isset($usuario_encontrado['error'])) {
                $error = $usuario_encontrado['mensaje'];
            } else {
                $tabla_origen = $usuario_encontrado['tipo_registro']; // 'Usuario' o 'visitante'
                $nombre_usuario = $usuario_encontrado['nombre'] . ' ' . $usuario_encontrado['apellido_paterno'] . ' ' . ($usuario_encontrado['apellido_materno'] ?? '');
                $tipo_usuario = $usuario_encontrado['tipo_usuario'] ?? 'visitante';

                // Determinar ID para el registro de acceso y la tabla de origen
                $id_usuario_registro = null;
                $id_visitante_registro = null;
                if ($tabla_origen === 'Usuario') {
                    $id_usuario_registro = $usuario_encontrado['ID_usuario'];
                    // Dejar $id_visitante_registro como null
                } elseif ($tabla_origen === 'visitante') {
                    $id_visitante_registro = $usuario_encontrado['ID_visitante'];
                    // Dejar $id_usuario_registro como null
                }

                if ($id_usuario_registro || $id_visitante_registro) {
                    // Verificar si ya tiene entrada sin salida hoy
                    $hoy = date('Y-m-d');
                    $stmt_check = null;

                    if ($id_usuario_registro) {
                        $stmt_check = $pdo->prepare("
                            SELECT ID_registro FROM Registro_Acceso
                            WHERE ID_usuario = ? AND DATE(entrada) = ? AND salida IS NULL
                        ");
                        $stmt_check->execute([$id_usuario_registro, $hoy]);
                    } elseif ($id_visitante_registro) {
                        $stmt_check = $pdo->prepare("
                            SELECT ID_registro FROM Registro_Acceso
                            WHERE ID_visitante = ? AND DATE(entrada) = ? AND salida IS NULL
                        ");
                        $stmt_check->execute([$id_visitante_registro, $hoy]);
                    }

                    $registro_sin_salida = $stmt_check ? $stmt_check->fetch() : null;

                    if ($registro_sin_salida) {
                        // Registrar salida
                        $stmt_salida = $pdo->prepare("UPDATE Registro_Acceso SET salida = NOW() WHERE ID_registro = ?");
                        $ok_salida = $stmt_salida->execute([$registro_sin_salida['ID_registro']]);
                        $mensaje_registro = $ok_salida ? "Salida Registrada" : "Error al registrar salida.";
                    } else {
                        // Registrar entrada
                        // Adaptar la inserción para usar ID_usuario o ID_visitante
                        $sql_registro = "INSERT INTO Registro_Acceso (";
                        $params_registro = [];


                        if ($id_usuario_registro) {
                            $sql_registro .= "ID_usuario";
                        } else { // $id_visitante_registro debe ser verdadero aquí
                            $sql_registro .= "ID_visitante";
                        }
                        $sql_registro .= ", entrada) VALUES (";
                        $params_registro[] = $id_usuario_registro ?: $id_visitante_registro;
                        $sql_registro .= "?, NOW())";

                        // --- DEPURACIÓN ---
                        // var_dump("SQL Generado:", $sql_registro);
                        // var_dump("Parámetros:", $params_registro);
                        // --- FIN DEPURACIÓN ---

                        $stmt_entrada = $pdo->prepare($sql_registro);
                        $ok_entrada = $stmt_entrada->execute($params_registro); // <-- Línea 87 (ahora ~95)
                        $mensaje_registro = $ok_entrada ? "Entrada Registrada" : "Error al registrar entrada.";
                    }
                } else {
                    $error = "No se pudo obtener el ID del usuario/visitante.";
                }
            }
        } else {
            $error = 'Código QR no válido.';
        }
    } else {
        $error = 'Código QR no recibido.';
    }
}

$selfUrl = htmlspecialchars(basename($_SERVER['PHP_SELF']));
?>
<!-- Resto del HTML sigue igual... -->
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Acceso - Autenticación Biométrica</title>
    <!-- Font Awesome -->
     <link rel="stylesheet" href="../css/autentificacion_biometrica_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
</head>
<body>
    <div class="biometric-container" role="main">
        <div class="logo"><i class="fas fa-lock"></i></div> <!-- Icono Font Awesome -->
        <h1>Autenticación Biométrica</h1>
        <p class="subtitle">Selecciona el método de autenticación biométrica</p>

        <?php if ($error): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
            <button class="back-btn" onclick="window.location.href='<?= $selfUrl ?>?modo=qr'">Escanear QR Nuevamente</button>
        <?php endif; ?>

        <?php if ($usuario_encontrado && !isset($usuario_encontrado['error'])): ?>
            <div class="user-info-display" id="user-info-display" style="display:block;">
                <div style="text-align:center; margin-bottom:8px;"><i class="fas fa-user-circle" style="font-size:40px; color:#388e3c;"></i></div> <!-- Icono Font Awesome -->
                <h2>Datos del Usuario</h2>
                <p><strong>Nombre:</strong> <?= htmlspecialchars($usuario_encontrado['nombre'] . ' ' . $usuario_encontrado['apellido_paterno'] . ' ' . ($usuario_encontrado['apellido_materno'] ?? '')) ?></p>
                <p><strong>Tipo:</strong> <?= htmlspecialchars($usuario_encontrado['tipo_usuario'] ?? 'Desconocido')?></p>
                <p><strong>Adscripción:</strong> <?= htmlspecialchars($usuario_encontrado['adscripcion'] ?? 'N/A') ?></p>
                <div class="access-message">
                    <?php if (strpos($mensaje_registro, 'Entrada') !== false): ?>
                        <i class="fas fa-sign-in-alt"></i> <!-- Icono Font Awesome -->
                    <?php elseif (strpos($mensaje_registro, 'Salida') !== false): ?>
                        <i class="fas fa-sign-out-alt"></i> <!-- Icono Font Awesome -->
                    <?php endif; ?>
                    <?= htmlspecialchars($mensaje_registro) ?>
                </div>
                <button class="back-btn" onclick="window.location.href='<?= $selfUrl ?>?modo=qr'">Escanear Otro QR</button>
            </div>
        <?php elseif ($modo === 'huella'): ?>
            <div class="scan-container" id="scan-container-huella" style="display:block;">
                <div class="scan-icon"><i class="fas fa-fingerprint"></i></div> <!-- Icono Font Awesome -->
                <div class="scan-text">Coloca tu dedo en el sensor</div>
                <div class="scan-loading">
                    <div class="loading-spinner"></div>
                    Escaneando...
                </div>
            </div>
            <form method="POST" style="display:none;" id="form-huella-simulada">
                <input type="hidden" name="qr_huella" value="simulated_huella_12345">
                <button type="button" class="back-btn" onclick="alert('Funcionalidad de huella no implementada aún.'); window.location.href='<?= $selfUrl ?>?modo=seleccion'">Escanear huella</button>
            </form>
            <button class="back-btn" onclick="window.location.href='<?= $selfUrl ?>?modo=seleccion'">Volver a Selección</button>
        <?php elseif ($modo === 'qr'): ?>
            <div class="qr-scanner-container" id="qr-scanner-container" style="display:block;">
                <div class="scan-icon"><i class="fas fa-qrcode"></i></div> <!-- Icono Font Awesome -->
                <div class="scan-text">Apunta tu código QR a la cámara</div>
                <video id="qr-video" autoplay playsinline></video>
                <button class="btn-stop" id="btn-stop" onclick="stopScanner()">Detener Escaneo</button>
            </div>

            <form method="POST" id="qr-form" style="display:none;">
                <input type="hidden" name="qr_code" id="qr_code_input" required>
                <button type="submit" id="btn-procesar-qr" style="display:none;">Procesar QR</button>
            </form>
        <?php endif; ?>

        <?php if ($modo !== 'seleccion' && !$usuario_encontrado && !$error): ?>
            <button class="back-btn" onclick="window.location.href='index.php'">Volver al Login</button>
        <?php endif; ?>
    </div>

    <?php if ($modo === 'qr'): ?>
    <script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.js"></script>
    <script>
        let stream = null;
        let scanning = false;
        let animationFrameId = null;
        let video = null;
        const selfUrl = '<?= $selfUrl ?>';

        function startScanner() {
            video = document.getElementById('qr-video');
            const qrContainer = document.getElementById('qr-scanner-container');
            const volverLoginBtn = document.querySelector('.back-btn[onclick*="index.php"]');

            if (!video || !qrContainer) {
                console.warn('Elementos del escáner no encontrados en el DOM.');
                return;
            }

            if (volverLoginBtn) volverLoginBtn.style.display = 'none';
            qrContainer.style.display = 'block';

            stopScanner();

            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                alert('Tu navegador no soporta getUserMedia. Usa Chrome/Edge/Firefox en versión reciente.');
                return;
            }

            navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } })
                .then(s => {
                    stream = s;
                    try { video.srcObject = stream; } catch (e) { video.src = window.URL.createObjectURL(stream); }
                    video.setAttribute('playsinline', true);
                    video.play();
                    scanning = true;

                    const canvas = document.createElement('canvas');
                    const ctx = canvas.getContext('2d');

                    function scan() {
                        if (!scanning) return;
                        if (video.readyState === video.HAVE_ENOUGH_DATA) {
                            canvas.width = video.videoWidth;
                            canvas.height = video.videoHeight;
                            ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
                            try {
                                const imageData = ctx.getImageData(0, 0, canvas.width, canvas.height);
                                const code = jsQR(imageData.data, imageData.width, imageData.height);
                                if (code && code.data) {
                                    console.log('QR encontrado:', code.data);
                                    const inputQr = document.getElementById('qr_code_input');
                                    if (inputQr) inputQr.value = code.data;
                                    stopScanner();
                                    const form = document.getElementById('qr-form');
                                    if (form) form.submit();
                                    return;
                                }
                            } catch (err) {
                                console.warn('Error leyendo frame:', err);
                            }
                        }
                        animationFrameId = requestAnimationFrame(scan);
                    }
                    scan();
                })
                .catch(err => {
                    console.error('Error al acceder a la cámara:', err);
                    alert('No se pudo acceder a la cámara. Verifica permisos y usa HTTPS o localhost.');
                    const volverLoginBtn = document.querySelector('.back-btn[onclick*="index.php"]');
                    if (volverLoginBtn) volverLoginBtn.style.display = 'block';
                });
        }

        function stopScanner() {
            scanning = false;
            if (animationFrameId) {
                cancelAnimationFrame(animationFrameId);
                animationFrameId = null;
            }
            if (stream) {
                try {
                    stream.getTracks().forEach(track => track.stop());
                } catch (e) { console.warn('Error al detener tracks:', e); }
                stream = null;
            }
            if (video) {
                try { video.pause(); video.srcObject = null; } catch (e) {}
            }
        }

        function reiniciarEscaneoClient() {
            const qrContainer = document.getElementById('qr-scanner-container');
            if (!qrContainer) {
                window.location.href = selfUrl + '?modo=qr';
                return;
            }

            document.querySelectorAll('.error, .user-info-display').forEach(el => el.remove());
            const videoEl = document.getElementById('qr-video');
            if (videoEl) videoEl.style.display = 'block';
            const btnStop = document.getElementById('btn-stop');
            if (btnStop) btnStop.style.display = 'block';
            const scanText = document.querySelector('.scan-text');
            if (scanText) scanText.style.display = 'block';
            const scanIcon = document.querySelector('.scan-icon');
            if (scanIcon) scanIcon.style.display = 'block';

            startScanner();
        }
        

        window.addEventListener('load', function () {
            const isModoQr = window.location.search.includes('modo=qr');
            const hasUserInfo = !!document.getElementById('user-info-display');
            const hasError = !!document.querySelector('.error');
            if (isModoQr && !hasUserInfo && !hasError) {
                startScanner();
            }
        });
    </script>
    <?php endif; ?>
</body>
</html>