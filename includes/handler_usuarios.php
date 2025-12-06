<?php
// includes/handler_usuarios.php
session_start();
require_once 'conexion.php';
require_once 'functions.php'; // Asegúrate de que contenga la función agregarUsuario actualizada
verificar_sesion(); // Asegura que solo admins puedan hacer esto

$accion = $_POST['accion'] ?? '';

try {
    if ($accion === 'agregar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $tipo_usuario = $_POST['tipo_usuario'] ?? '';

        // Validaciones comunes
        $required_common = ['nombre','apellido_paterno','tipo_usuario','correo'];
        $errores = [];
        foreach ($required_common as $r) {
            if (empty($_POST[$r])) {
                $errores[] = "Falta campo requerido: $r";
            }
        }

        // Validaciones específicas por tipo
        if ($tipo_usuario === 'visitante') {
            $required_visitante = ['procedencia', 'motivo_visita'];
            foreach ($required_visitante as $rv) {
                if (empty($_POST[$rv])) {
                    $errores[] = "Falta campo requerido para visitante: $rv";
                }
            }
            // No se validan matrícula/contraseña para visitantes en este paso
        } else {
            // Validaciones para usuarios regulares (no visitantes)
            $required_regulares = ['matricula', 'contrasena'];
            foreach ($required_regulares as $rr) {
                if (empty($_POST[$rr])) {
                    $errores[] = "Falta campo requerido para $tipo_usuario: $rr";
                }
            }
        }

        // Validar duplicado de correo (para todos los tipos)
        if (empty($errores)) {
            $stmt_check_correo = $pdo->prepare("SELECT COUNT(*) FROM Usuario WHERE correo_electronico = ?");
            $stmt_check_correo->execute([trim($_POST['correo'])]);
            if ($stmt_check_correo->fetchColumn() > 0) {
                $errores[] = "Ya existe un usuario registrado con este correo.";
            }
        }

        // Validar duplicado de matrícula (solo para usuarios no visitantes)
        if (empty($errores) && $tipo_usuario !== 'visitante' && !empty($_POST['matricula'])) {
            $stmt_check_matricula = $pdo->prepare("SELECT COUNT(*) FROM Usuario WHERE matricula = ?");
            $stmt_check_matricula->execute([trim($_POST['matricula'])]);
            if ($stmt_check_matricula->fetchColumn() > 0) {
                $errores[] = "Ya existe un usuario registrado con esta matrícula.";
            }
        }

        if (empty($errores)) {
            $datos = [
                'nombre' => trim($_POST['nombre']),
                'apellido_paterno' => trim($_POST['apellido_paterno']),
                'apellido_materno' => trim($_POST['apellido_materno'] ?? ''),
                'adscripcion' => trim($_POST['adscripcion'] ?? ''),
                'tipo_usuario' => $tipo_usuario, // Importante: Pasar el tipo
                'observaciones' => trim($_POST['observaciones'] ?? ''),
                'correo' => trim($_POST['correo']),
                'matricula' => trim($_POST['matricula'] ?? ''), // Puede ser vacío para visitantes
                'licenciatura' => trim($_POST['licenciatura'] ?? ''),
                'procedencia' => trim($_POST['procedencia'] ?? ''), // Solo para visitantes
                'motivo_visita' => trim($_POST['motivo_visita'] ?? ''), // Solo para visitantes
                'contrasena' => $_POST['contrasena'] ?? '' // Puede ser vacío para visitantes
            ];

            // Llamar a la función unificada que maneja ambos tipos
            $ok = agregarUsuario($pdo, $datos); // Esta función debe estar en functions.php

            if ($ok) {
                $_SESSION['flash'] = $tipo_usuario === 'visitante' ? 
                    "Visitante registrado exitosamente. ¡Revisa tu correo!" : 
                    "Usuario registrado exitosamente. ¡Revisa tu correo!";
            } else {
                throw new Exception("No se pudo registrar el usuario. Es posible que ya exista un registro duplicado o haya un problema con el QR.");
            }
        } else {
            throw new Exception(implode(" ", $errores));
        }

        // Redirigir después de procesar (éxito o error)
        header("Location: ../php/gestion_usuarios.php");
        exit;

    } elseif ($accion === 'editar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        // Validaciones mínimas para edición
        $required_edit = ['id', 'nombre','apellido_paterno','tipo_usuario','correo'];
        $errores = [];
        foreach ($required_edit as $r) {
            if (empty($_POST[$r])) {
                $errores[] = "Falta campo requerido para edición: $r";
            }
        }

        // Validar duplicado de correo en edición (excluyendo al propio usuario)
        if (empty($errores)) {
            $id_usuario = $_POST['id'];
            $correo = trim($_POST['correo']);
            $stmt_check_correo = $pdo->prepare("SELECT COUNT(*) FROM Usuario WHERE correo_electronico = ? AND ID_usuario != ?");
            $stmt_check_correo->execute([$correo, $id_usuario]);
            if ($stmt_check_correo->fetchColumn() > 0) {
                $errores[] = "Ya existe otro usuario registrado con este correo.";
            }
        }

        // Validar duplicado de matrícula en edición (solo para no visitantes, excluyendo al propio usuario)
        if (empty($errores) && $_POST['tipo_usuario'] !== 'visitante' && !empty($_POST['matricula'])) {
            $id_usuario = $_POST['id'];
            $matricula = trim($_POST['matricula']);
            $stmt_check_matricula = $pdo->prepare("SELECT COUNT(*) FROM Usuario WHERE matricula = ? AND ID_usuario != ?");
            $stmt_check_matricula->execute([$matricula, $id_usuario]);
            if ($stmt_check_matricula->fetchColumn() > 0) {
                $errores[] = "Ya existe otro usuario registrado con esta matrícula.";
            }
        }

        if (empty($errores)) {
            $datos = [
                'id' => $_POST['id'],
                'nombre' => $_POST['nombre'],
                'apellido_paterno' => $_POST['apellido_paterno'],
                'apellido_materno' => $_POST['apellido_materno'] ?? '',
                'adscripcion' => $_POST['adscripcion'] ?? '',
                'tipo_usuario' => $_POST['tipo_usuario'],
                'observaciones' => $_POST['observaciones'] ?? '',
                'correo' => $_POST['correo'],
                'matricula' => $_POST['matricula'] ?? '', // Puede ser vacío para visitantes
                'licenciatura' => $_POST['licenciatura'] ?? '',
                'procedencia' => $_POST['procedencia'] ?? '', // Solo para visitantes
                'motivo_visita' => $_POST['motivo_visita'] ?? '', // Solo para visitantes
                'contrasena' => $_POST['contrasena'] ?? '' // Puede ser vacío si no se cambia
            ];

            $ok = actualizarUsuario($pdo, $datos); // Asumiendo que esta función también maneja campos de visitante
            $_SESSION['flash'] = $ok ? "Usuario actualizado exitosamente." : "No se pudo actualizar.";
        } else {
            $_SESSION['flash'] = "Error al actualizar: " . implode(" ", $errores);
        }

        header("Location: ../php/gestion_usuarios.php");
        exit;
        
    } elseif ($accion === 'eliminar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $id = $_POST['id'] ?? null;
        $tipo_usuario = $_POST['tipo_usuario'] ?? '';

        if (!$id) {
            throw new Exception("ID de usuario no proporcionado.");
        }
        if ($tipo_usuario === 'visitante') {

        // Eliminar visitante
            $stmt_check = $pdo->prepare("SELECT COUNT(*) FROM visitante WHERE ID_visitante = ?");
            $stmt_check->execute([$id]);
            if ($stmt_check->fetchColumn() == 0) {
                throw new Exception("El visitante con ID $id no existe.");
            }

            $ok = eliminarVisitante($pdo, $id);

        }else {

        // Eliminar usuario normal
            $stmt_check = $pdo->prepare("SELECT COUNT(*) FROM Usuario WHERE ID_usuario = ?");
            $stmt_check->execute([$id]);
            if ($stmt_check->fetchColumn() == 0) {
                throw new Exception("El usuario con ID $id no existe.");
            }

            $ok = eliminarUsuario($pdo, $id);
        }


        $_SESSION['flash'] = $ok ? "Usuario eliminado exitosamente." : "No se pudo eliminar.";

        header("Location: ../php/gestion_usuarios.php");
        exit;

    } else {
        // Acción no válida o no implementada
        throw new Exception("Acción no válida: '$accion'.");
    }

} catch (Exception $e) {
    error_log("Handler usuarios error: " . $e->getMessage());
    $_SESSION['flash'] = "Ocurrió un error: " . $e->getMessage();
    header("Location: ../php/gestion_usuarios.php");
    exit;
}
?>