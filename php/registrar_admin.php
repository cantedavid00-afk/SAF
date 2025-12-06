<?php
// registrar_admin.php
session_start();
require_once '../includes/conexion.php';
require_once '../includes/functions.php'; // Asegura que funciones como agregarUsuario estén disponibles

$error = '';
$mensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Recoger datos del formulario (simplificado para el admin)
    $nombre = trim($_POST['nombre'] ?? '');
    $apellido_paterno = trim($_POST['apellido_paterno'] ?? '');
    $apellido_materno = trim($_POST['apellido_materno'] ?? '');
    $correo = trim($_POST['correo'] ?? '');
    $contrasena = $_POST['contrasena'] ?? '';

    // Validaciones mínimas (correo único, contraseñas coinciden, etc.)
    $campos_requeridos = ['nombre', 'apellido_paterno', 'correo', 'contrasena'];
    $faltantes = [];

    foreach ($campos_requeridos as $campo) {
        if (empty($$campo)) {
            $faltantes[] = $campo;
        }
    }

    if (!empty($faltantes)) {
        $error = 'Faltan campos requeridos: ' . implode(', ', $faltantes);
    } else {
        // Verificar si el correo ya existe (validación adicional)
        $stmt_check_correo = $pdo->prepare("SELECT COUNT(*) FROM Usuario WHERE correo_electronico = ?");
        $stmt_check_correo->execute([$correo]);
        if ($stmt_check_correo->fetchColumn() > 0) {
            $error = "Ya existe un usuario registrado con este correo.";
        } else {
            // Preparar datos para la función agregarUsuario
            // OPCIÓN 2: Forzar tipo_usuario a 'Administrador' para el admin inicial
            $datos_admin = [
                'nombre' => $nombre,
                'apellido_paterno' => $apellido_paterno,
                'apellido_materno' => $apellido_materno,
                'adscripcion' => 'Sistema', // Valor por defecto
                'tipo_usuario' => 'Administrador', // <-- FORZAR tipo_usuario a 'Administrador'
                'observaciones' => 'Cuenta de administrador inicial', // Valor por defecto
                'correo' => $correo,
                'contrasena' => $contrasena, // La función se encarga de hacer hash
                'matricula' => 'ADMIN_' . time(), // Valor único por defecto
                'licenciatura' => 'Sistema', // Valor por defecto
            ];

            // Llamar a la función que inserta, genera QR y envía correo
            $ok = agregarUsuario($pdo, $datos_admin); // <-- Pasar $datos_admin

            if ($ok) {
                $mensaje = "Administrador registrado exitosamente. ¡Ahora puedes iniciar sesión!";
                // Opcional: Redirigir al login después de un tiempo o dejar que el usuario inicie sesión manualmente
                // header("Location: index.php");
                // exit;
            } else {
                $error = 'No se pudo registrar el administrador. Inténtalo de nuevo.';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Acceso - Registro de Administrador</title>
    <link rel="stylesheet" href="../css/registrar_usuarios_style.css"> <!-- Asegúrate de que el CSS sea apropiado -->
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="register-container">
        <!-- Icono de candado usando Font Awesome -->
        <div class="logo"><i class="fas fa-shield-alt"></i></div> <!-- Icono diferente para administrador -->
        <h1>Registro de Administrador</h1>
        <p class="subtitle">Crea la cuenta principal del sistema</p>

        <?php if ($error): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($mensaje): ?>
            <div class="success"><?= htmlspecialchars($mensaje) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-row"> <!-- Agrupar nombres en fila -->
                <div class="form-group">
                    <label class="form-label">Nombre(s)</label>
                    <input type="text" class="form-input" name="nombre" value="<?= htmlspecialchars($_POST['nombre'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Apellido Paterno</label>
                    <input type="text" class="form-input" name="apellido_paterno" value="<?= htmlspecialchars($_POST['apellido_paterno'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Apellido Materno</label>
                    <input type="text" class="form-input" name="apellido_materno" value="<?= htmlspecialchars($_POST['apellido_materno'] ?? '') ?>">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Correo Electrónico</label>
                <input type="email" class="form-input" name="correo" value="<?= htmlspecialchars($_POST['correo'] ?? '') ?>" required>
            </div>

            <div class="form-group">
                <label class="form-label">Contraseña</label>
                <input type="password" class="form-input" name="contrasena" required>
            </div>

            <button type="submit" class="btn-register">Registrar Administrador</button>
        </form>

        <!-- Enlace para ir al login -->
        <a href="index.php" class="back-link">¿Ya tienes cuenta? Inicia sesión</a>
    </div>
</body>
</html>