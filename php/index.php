<?php
// index.php
session_start();
require '../includes/conexion.php';
require '../includes/functions.php'; // Luego las funciones

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $correo = $_POST['correo'] ?? '';
    $contrasena = $_POST['contrasena'] ?? '';

    if (!empty($correo) && !empty($contrasena)) {
        $user = iniciarSesion($correo, $contrasena);
        if ($user) {
            $_SESSION['usuario'] = $user;
            header("Location: dashboard.php"); // Asegúrate de la ruta correcta
            exit();
        } else {
            $error = 'Correo o contraseña incorrectos.';
        }
    } else {
        $error = 'Por favor, complete todos los campos.';
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Acceso - Iniciar Sesión</title>
    <link rel="stylesheet" href="../css/indexStyle.css">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="login-container">
        <div class="logo"><i class="fas fa-lock"></i></div> <!-- Icono: Lock -->
        <h1>Sistema de Acceso</h1>
        <p class="subtitle">Control de acceso institucional</p>

        <?php if ($error): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <div class="tabs">
            <div class="tab active">Iniciar Sesión</div>
            <div class="tab" onclick="window.location.href='registrar_admin.php'">Registro</div>
        </div>

        <form method="POST">
            <div class="form-group">
                <label class="form-label">Correo Electrónico</label>
                <input type="email" class="form-input" name="correo" value="<?= htmlspecialchars($_POST['correo'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label">Contraseña</label>
                <input type="password" class="form-input" name="contrasena" required>
            </div>
            <button type="submit" class="btn-login">Iniciar Sesión</button>
        </form>

        <div class="divider">O CONTINÚA CON</div>

        <div class="biometric-buttons">
            <div class="biometric-btn" onclick="window.location.href='autenticacion_biometrica.php?modo=huella'">
                <i class="fas fa-fingerprint"></i> <!-- Icono: Fingerprint -->
                Huella
            </div>
            <div class="biometric-btn" onclick="window.location.href='autenticacion_biometrica.php?modo=qr'">
                <i class="fas fa-qrcode"></i> <!-- Icono: QR Code -->
                QR
            </div>
        </div>

        <a href="registrar_admin.php" class="register-link">¿No tienes cuenta? Regístrate</a>
    </div>
</body>
</html>