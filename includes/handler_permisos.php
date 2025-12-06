<?php
// includes/handler_permisos.php
session_start();
require_once 'conexion.php';
require_once 'functions.php'; // Asegúrate de que contenga agregarPermiso
verificar_sesion(); // Asegura que solo admins puedan hacer esto

$accion = $_POST['accion'] ?? '';

try {
    if ($accion === 'agregar_permiso' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $datos = [
            'id_usuario' => $_POST['id_usuario'] ?? null,
            'motivo' => trim($_POST['motivo'] ?? ''),
            'estado' => trim($_POST['estado'] ?? 'Pendiente'), // Valor por defecto Pendiente
            'observaciones_respuesta' => trim($_POST['observaciones_respuesta'] ?? null)
        ];

        // Validaciones simples
        $errores = [];
        if (empty($datos['id_usuario'])) $errores[] = "Usuario es requerido.";
        if (empty($datos['motivo'])) $errores[] = "Motivo es requerido.";
        if (!in_array($datos['estado'], ['Pendiente', 'Aprobado', 'Rechazado'])) $errores[] = "Estado no válido.";

        if (empty($errores)) {
            $ok = agregarPermiso($pdo, $datos); // Asumiendo que esta función ahora acepta estado y observaciones
            if ($ok) {
                $_SESSION['flash'] = "Permiso especial registrado exitosamente.";
            } else {
                throw new Exception("No se pudo registrar el permiso.");
            }
        } else {
            throw new Exception(implode(" ", $errores));
        }

        // Redirigir de vuelta a la página de permisos
        header("Location: ../php/permisos_especiales.php");
        exit;

    } elseif ($accion === 'eliminar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        // Lógica para eliminar permiso (si se implementa)
        $id = $_POST['id'] ?? null;
        if (!$id) throw new Exception("ID no proporcionado.");
        $ok = eliminarPermiso($pdo, $id); // Asumiendo que esta función existe
        $_SESSION['flash'] = $ok ? "Permiso eliminado." : "No se pudo eliminar.";
        header("Location: ../php/permisos_especiales.php");
        exit;

    } else {
        // Acción no válida o no implementada
        $_SESSION['flash'] = "Acción no válida.";
        header("Location: ../php/permisos_especiales.php");
        exit;
    }

} catch (Exception $e) {
    error_log("Handler permisos error: " . $e->getMessage());
    $_SESSION['flash'] = "Ocurrió un error: " . $e->getMessage();
    header("Location: ../php/permisos_especiales.php");
    exit;
}
?>