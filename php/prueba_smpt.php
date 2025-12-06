<?php
// prueba_smtp.php
require_once '../vendor/autoload.php'; // Ajusta la ruta según tu estructura

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

$mail = new PHPMailer(true);

try {
    // Configuración SMTP (Gmail)
    $mail->isSMTP();
    $mail->Host       = 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = '20222180@uatx.mx';      // Tu correo
    $mail->Password   = 'beyo vpdd iupg jswk';   // Tu contraseña de aplicación
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS; // O PHPMailer::ENCRYPTION_SMTPS si usas puerto 465
    $mail->Port       = 587; // O 465 si usas SMTPS

    // Remitente y destinatario
    $mail->setFrom('20222180@uatx.mx', 'Sistema de Acceso SAF');
    $mail->addAddress('correo_de_prueba@ejemplo.com', 'Nombre Prueba'); // Cambia por un correo tuyo

    // Contenido HTML
    $mail->isHTML(true);
    $mail->Subject = 'Prueba de Conexión SMTP';
    $mail->Body    = '<h2>Prueba SMTP</h2><p>Este es un correo de prueba para verificar la conexión SMTP.</p>';

    $mail->send();
    echo 'Correo enviado exitosamente.';
} catch (Exception $e) {
    echo "Error al enviar el correo: {$mail->ErrorInfo}";
    // Opcional: loggear el error
    error_log("Error SMTP: " . $mail->ErrorInfo);
}
?>