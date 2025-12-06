<?php
// includes/funciones_refactorizado.php
require 'conexion.php';

// Incluir autoload de Composer (para QR y PHPMailer)
require_once '../vendor/autoload.php';

use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

// --- SESIÓN ---



/**
 * Verifica si hay una sesión iniciada y si el usuario tiene rol de administrador (usando tipo_usuario).
 * Si no hay sesión o tipo_usuario no es 'Administrador', redirige al index.
 */
function verificar_sesion() {
    // Verificar si la sesión está iniciada
    if (!isset($_SESSION['usuario'])) {
        header("Location: index.php"); // Redirige al login si no hay sesión
        exit();
    }

    // Verificar si el tipo_usuario del usuario es 'Administrador'
    // Asumiendo que $_SESSION['usuario'] contiene los datos del usuario, incluyendo tipo_usuario
    $usuario_tipo = $_SESSION['usuario']['tipo_usuario'] ?? null; // Ajusta el nombre del campo

    // Define quién puede acceder (ejemplo: solo 'Administrador')
    $tipos_permitidos = ['Administrador']; // Ajusta según tu valor elegido para admin

    if (!in_array($usuario_tipo, $tipos_permitidos)) {
        // Opcional: Mostrar un mensaje de error más descriptivo antes de redirigir
        // $_SESSION['flash'] = "Acceso denegado. Requiere permisos de administrador.";
        header("Location: index.php"); // Redirige al login o a una página de error
        exit();
    }
}

function obtener_usuario_actual() {
    return isset($_SESSION['usuario']) ? $_SESSION['usuario'] : null;
}

// --- AUTENTICACIÓN ---

// Iniciar sesión por correo y contraseña
function iniciarSesion($correo, $contrasena) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM Usuario WHERE correo_electronico = ?");
    $stmt->execute([$correo]);
    $user = $stmt->fetch();

    if ($user && password_verify($contrasena, $user['contrasena'])) {
        return $user;
    }
    return false;
}

// Autenticación por QR (general para usuario o visitante)

function iniciarSesionQR($qr_code) {
    global $pdo;
    // 1. Buscar en tabla Usuario
    $stmt = $pdo->prepare("SELECT *, 'Usuario' AS tipo_registro FROM Usuario WHERE QR = ?");
    $stmt->execute([$qr_code]);
    $user = $stmt->fetch();

    if ($user) {
        // Asegurar que 'tipo_usuario' esté presente para usuarios regulares
        // La tabla Usuario probablemente ya tiene esta columna, pero es bueno asegurarlo.
        // $user['tipo_usuario'] ya debería estar definido por la consulta SELECT * FROM Usuario
        // Si no lo está, debes revisar tu tabla Usuario.
        // Por ahora, asumimos que está.
        return $user; // Devuelve el array $user con 'tipo_usuario', 'nombre', etc.
    }

    // 2. Buscar en tabla Visitante (QR temporal - contenido JSON)
    $stmt_v = $pdo->prepare(
        "SELECT *, 'visitante' AS tipo_registro 
         FROM visitante 
         WHERE QR_temporal = ?"
    );
    $stmt_v->execute([$qr_code]);
    $visitor = $stmt_v->fetch();

    if ($visitor) {
        // Validar si la visita ya finalizó o expiró
        if (!empty($visitor['fecha_salida']) || $visitor['estado'] === 'Finalizado') {
            return [
                'error' => 'QR_EXPIRADO',
                'mensaje' => 'Este código QR ya no es válido. La visita ha finalizado.'
            ];
        }
        // Opcional: Validar la estructura del JSON guardado si es necesario
        $qr_data_guardado = json_decode($visitor['QR_temporal'], true);
        if (json_last_error() !== JSON_ERROR_NONE || !isset($qr_data_guardado['expira'])) {
             return [
                'error' => 'QR_INVALIDO',
                'mensaje' => 'El código QR escaneado no es válido o tiene un formato incorrecto.'
            ];
        }
        if (strtotime($qr_data_guardado['expira']) < time()) {
            return [
                'error' => 'QR_CADUCADO',
                'mensaje' => 'El código QR temporal ha caducado.'
            ];
        }

        // --- CORRECCIÓN AQUÍ ---
        // Asegurar que 'tipo_usuario' esté presente para visitantes
        $visitor['tipo_usuario'] = 'visitante'; // <-- AÑADIR ESTA LÍNEA
        // --- FIN CORRECCIÓN ---

        return $visitor; // Devuelve el array $visitor con 'tipo_usuario' = 'visitante'
    }

    return false;
}

// --- USUARIOS ---

// Listar usuarios y visitantes
function listarUsuarios(PDO $pdo, $filtro = [])
{
    $busqueda = $filtro['busqueda'] ?? '';
    $tipo = $filtro['tipo'] ?? '';

    $resultados = [];

    /* -------------------------
       CONSULTA USUARIOS NORMALES
       ------------------------- */
    if ($tipo === '' || $tipo !== 'visitante') {
        $sqlUser = "
            SELECT 
                ID_usuario AS id,
                nombre,
                apellido_paterno,
                apellido_materno,
                adscripcion,
                tipo_usuario,
                correo_electronico, 
                licenciatura
            FROM Usuario
            WHERE 1
        ";

        $params = [];

        if ($busqueda !== '') {
            $sqlUser .= " AND (nombre LIKE ? OR apellido_paterno LIKE ? OR correo_electronico LIKE ?)";
            $params = ["%$busqueda%", "%$busqueda%", "%$busqueda%"];
        }

        if ($tipo !== '') {
            $sqlUser .= " AND tipo_usuario = ?";
            $params[] = $tipo;
        }

        $query = $pdo->prepare($sqlUser);
        $query->execute($params);
        $usuariosBD = $query->fetchAll(PDO::FETCH_ASSOC);

        foreach ($usuariosBD as $u) {
            $u["origen"] = "Usuario";
            $resultados[] = $u;
        }
    }

    /* -------------------------
       CONSULTA VISITANTES
       ------------------------- */
    if ($tipo === '' || $tipo === 'visitante') {
        $sqlVis = "
            SELECT
                ID_visitante AS id,
                nombre,
                apellido_paterno,
                apellido_materno,
                procedencia AS adscripcion,
                'visitante' AS tipo_usuario,
                motivo_visita,
                estado
            FROM visitante
            WHERE 1
        ";

        $paramsVis = [];

        if ($busqueda !== '') {
            $sqlVis .= " AND (nombre LIKE ? OR apellido_paterno LIKE ? OR motivo_visita LIKE ?)";
            $paramsVis = ["%$busqueda%", "%$busqueda%", "%$busqueda%"];
        }

        $queryVis = $pdo->prepare($sqlVis);
        $queryVis->execute($paramsVis);
        $visitantesBD = $queryVis->fetchAll(PDO::FETCH_ASSOC);

        foreach ($visitantesBD as $v) {
            $v["correo_electronico"] = null;
            $v["origen"] = "visitante";
            $resultados[] = $v;
        }
    }

    return $resultados;
}

// Obtener usuario por ID
function obtenerUsuarioPorId($pdo, $id) {
    $stmt = $pdo->prepare("SELECT * FROM Usuario WHERE ID_usuario = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

/**
 * Agregar un nuevo usuario (Administrativo, Docente, Alumno)
 * - Genera un QR permanente único
 * - Envía correo con el QR
 * - Ahora también acepta un rol
 */

function agregarUsuario($pdo, $datos)
{
    try {
        // Generar QR único para usuarios internos basado en su ID
        // El valor del QR se generará después de la inserción, cuando tengamos el ID
        $qr_para_guardar = "TEMPORAL_PENDIENTE"; // Valor temporal

        // OPCIÓN 2: Usar tipo_usuario para distinguir administradores
        // Forzar tipo_usuario a 'Administrador' si proviene del formulario de admin
        // O dejarlo como lo envía el formulario si es para otros usuarios
        // Asumiendo que registrar_admin.php envía 'tipo_usuario' = 'Administrador'
        $tipo_usuario = $datos['tipo_usuario'] ?? 'Alumno'; // Valor por defecto

       
        $stmt = $pdo->prepare("INSERT INTO Usuario 
            (nombre, apellido_paterno, apellido_materno, correo_electronico, matricula, contrasena, licenciatura, adscripcion, tipo_usuario, observaciones, QR) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"); 

        $ok = $stmt->execute([
            $datos['nombre'],
            $datos['apellido_paterno'],
            $datos['apellido_materno'],
            $datos['correo'],
            $datos['matricula'] ?? 'N/A', // <-- Usar valor por defecto si no se proporciona
            password_hash($datos['contrasena'], PASSWORD_BCRYPT),
            $datos['licenciatura'] ?? 'N/A', // <-- Usar valor por defecto si no se proporciona
            $datos['adscripcion'] ?? 'N/A', // <-- Usar valor por defecto si no se proporciona
            $tipo_usuario, // <-- Usar el tipo_usuario definido arriba
            $datos['observaciones'] ?? '', // <-- Usar valor por defecto si no se proporciona
            $qr_para_guardar // Guardar temporalmente
            
        ]);

        if ($ok) {
            // Obtener ID del usuario recién insertado
            $id_usuario = $pdo->lastInsertId();

            // Ahora que tenemos el ID, generamos el QR definitivo
            $qr_definitivo = "SAF_USER:" . $id_usuario;

            // Actualizar el QR en la base de datos
            $stmt_update = $pdo->prepare("UPDATE Usuario SET QR = ? WHERE ID_usuario = ?");
            $stmt_update->execute([$qr_definitivo, $id_usuario]);

            // Generar el archivo QR para adjuntar al correo
            $qr_info = generarQRUsuario($id_usuario); // Esta función ahora generará el archivo con SAF_USER:$id_usuario

            // Enviar correo con el QR
            $envio_ok = enviarCorreoQR($datos['correo'], $datos['nombre'], $qr_info['ruta']);

            if (!$envio_ok) {
                error_log("Fallo al enviar correo de bienvenida al usuario ID: $id_usuario");
            }
            return true;
        }
        return false;
    } catch (Exception $e) {
        error_log("Error en agregarUsuario: " . $e->getMessage());
        return false;
    }
}


// Actualizar usuario
function actualizarUsuario($pdo, $datos) {
    $sql = "UPDATE Usuario SET nombre = ?, apellido_paterno = ?, apellido_materno = ?, adscripcion = ?, tipo_usuario = ?, observaciones = ?, correo_electronico = ?, matricula = ?, licenciatura = ? WHERE ID_usuario = ?";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([
        $datos['nombre'],
        $datos['apellido_paterno'],
        $datos['apellido_materno'],
        $datos['adscripcion'],
        $datos['tipo_usuario'],
        $datos['observaciones'],
        $datos['correo'],
        $datos['matricula'],
        $datos['licenciatura'],
        $datos['id']
    ]);
}

// Eliminar usuario
function eliminarUsuario($pdo, $id) {
    $stmt = $pdo->prepare("DELETE FROM Usuario WHERE ID_usuario = ?");
    return $stmt->execute([$id]);
}

// --- VISITANTES ---

/**
 * Agregar un nuevo visitante
 * - Genera un QR temporal único
 * - Envía correo con el QR temporal (si se proporciona correo)
 */
function agregarVisitante($pdo, $datos) {
    try {
        // Validación de campos obligatorios
        if (empty($datos['nombre']) || empty($datos['apellido_paterno']) ||
            empty($datos['procedencia']) || empty($datos['motivo_visita'])) {
            throw new Exception("Faltan campos obligatorios de visitante");
        }

        // Preparar la consulta SQL. Incluir 'correo_electronico' si la columna existe en la tabla
        $sql = "INSERT INTO visitante 
                (nombre, apellido_paterno, apellido_materno, procedencia, motivo_visita) 
                VALUES (?, ?, ?, ?, ?)";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $datos['nombre'],
            $datos['apellido_paterno'],
            $datos['apellido_materno'] ?? null,
            $datos['procedencia'],
            $datos['motivo_visita']
        ]);

        // Obtener ID del nuevo visitante
        $id_visitante = $pdo->lastInsertId();

        // Generar QR temporal
        $qr_info = generarQRTemporalVisitante($id_visitante); // <-- Ahora devuelve un array con contenido y ruta
        $qr_contenido_para_bd = $qr_info['contenido_para_bd']; // <-- El JSON que se guardará

        // Guardar el CONTENIDO del QR temporal en BD, no el nombre del archivo
        $stmt_update = $pdo->prepare(
            "UPDATE visitante SET QR_temporal = ? WHERE ID_visitante = ?"
        );
        $stmt_update->execute([$qr_contenido_para_bd, $id_visitante]); // <-- Guardar el JSON

        // Enviar correo si se proporcionó uno
        if (!empty($datos['correo'])) {
            $qr_ruta_para_correo = $qr_info['ruta_para_correo']; // <-- La ruta del archivo para el correo
            $envio_ok = enviarCorreoQRVisitante($datos['correo'], $datos['nombre'], $qr_ruta_para_correo);

            if (!$envio_ok) {
                error_log("Fallo al enviar correo de bienvenida al visitante ID: $id_visitante");
            }
        }

        return true;

    } catch (Exception $e) {
        error_log("Error en agregarVisitante: " . $e->getMessage());
        return false;
    }
}

// Obtener un visitante por su ID
function obtenerVisitantePorId($pdo, $id) {
    $stmt = $pdo->prepare("SELECT * FROM visitante WHERE ID_visitante = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

// Listar visitantes
function listarVisitantes($pdo, $filtro = []) {
    $sql = "SELECT * FROM visitante WHERE 1=1";
    $params = [];

    if (!empty($filtro['busqueda'])) {
        $sql .= " AND (nombre LIKE ? OR apellido_paterno LIKE ? OR apellido_materno LIKE ? OR procedencia LIKE ?)";
        $busqueda = "%{$filtro['busqueda']}%";
        $params = array_fill(0, 4, $busqueda);
    }

    if (!empty($filtro['estado'])) {
        $sql .= " AND estado = ?";
        $params[] = $filtro['estado'];
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// Actualizar visitante
function actualizarVisitante($pdo, $datos) {
    $sql = "UPDATE visitante SET nombre = ?, apellido_paterno = ?, apellido_materno = ?, procedencia = ?, motivo_visita = ? WHERE ID_visitante = ?";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([
        $datos['nombre'],
        $datos['apellido_paterno'],
        $datos['apellido_materno'] ?? null,
        $datos['procedencia'],
        $datos['motivo_visita'],
        $datos['id']
    ]);
}

// Eliminar visitante
function eliminarVisitante($pdo, $id) {
    $stmt = $pdo->prepare("DELETE FROM visitante WHERE ID_visitante = ?");
    return $stmt->execute([$id]);
}

// Registrar salida de visitante
function registrarSalidaVisitante($pdo, $id_visitante) {
    $sql = "UPDATE visitante SET fecha_salida = NOW(), estado = 'Finalizado' WHERE ID_visitante = ?";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([$id_visitante]);
}

// --- QR ---

// Generar QR para un usuario
function generarQRUsuario($id_usuario) {
    // Contenido del QR (lo que se leerá al escanear) DEBE SER EL MISMO QUE SE GUARDA EN LA BD
    $qrData = "SAF_USER:" . $id_usuario; // <-- AHORA ES IGUAL AL VALOR GUARDADO EN LA BD

    // Ruta del archivo PNG (solo visual)
    $qrPath = '../qr_codes/qr_' . $id_usuario . '.png';
    $qrDir = dirname($qrPath);

    if (!is_dir($qrDir)) {
        mkdir($qrDir, 0755, true);
    }

    // Configurar librería QR
    $options = new QROptions([
        'outputType' => QRCode::OUTPUT_IMAGE_PNG,
        'eccLevel'   => QRCode::ECC_L,
    ]);

    $qrcode = new QRCode($options);
    $qrcode->render($qrData, $qrPath); // Generar archivo físico

    // Devolver tanto el texto como la ruta del archivo
    return [
        'contenido' => $qrData, // Esto se genera para el archivo, pero el valor en BD ya se actualizó
        'ruta' => $qrPath       // Esto se envía por correo
    ];
}
// Generar QR temporal para visitante
// --- QR ---

function generarQRTemporalVisitante($id_visitante) {
    global $pdo;

    $stmt = $pdo->prepare("SELECT nombre, apellido_paterno, apellido_materno, procedencia, motivo_visita FROM visitante WHERE ID_visitante = ?");
    $stmt->execute([$id_visitante]);
    $visitante = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$visitante) {
        throw new Exception("Visitante no encontrado al generar QR temporal");
    }

    $codigo_unico = uniqid('VIS_', true);
    $expiracion = date('Y-m-d H:i:s', strtotime('+1 day'));
    $qr_data = [
        'tipo' => 'visitante',
        'id_visitante' => $id_visitante,
        'nombre' => $visitante['nombre'],
        'apellido_paterno' => $visitante['apellido_paterno'],
        'apellido_materno' => $visitante['apellido_materno'],
        'procedencia' => $visitante['procedencia'],
        'motivo_visita' => $visitante['motivo_visita'],
        'codigo_unico' => $codigo_unico,
        'expira' => $expiracion
    ];

    $qr_content = json_encode($qr_data); // <-- ESTE ES EL CONTENIDO QUE DEBE IR A LA BD
    $qr_filename = 'qr_visitante_' . $codigo_unico . '.png';
    $qr_path = '../qr_codes/temporales/' . $qr_filename;

    if (!is_dir(dirname($qr_path))) {
        mkdir(dirname($qr_path), 0755, true);
    }

    $options = new QROptions([
        'outputType' => QRCode::OUTPUT_IMAGE_PNG,
        'eccLevel'   => QRCode::ECC_L,
    ]);

    $qrcode = new QRCode($options);
    $qrcode->render($qr_content, $qr_path); // Generar archivo con el JSON

    // Devolver el contenido para guardarlo en la BD, y la ruta para el correo
    return [
        'contenido_para_bd' => $qr_content, // <-- Este valor se guarda en QR_temporal
        'ruta_para_correo' => $qr_path      // <-- Esta ruta se envía por correo
    ];
}


// --- AUTENTICACIÓN ---

// Autenticación por QR (general para usuario o visitante)

// --- CORREOS ---

// Enviar correo con QR
function enviarCorreoQR($destinatario, $nombre, $qrCodePath) {
    $mail = new PHPMailer(true);

    try {
        // Configuración SMTP (Gmail)
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = '20222180@uatx.mx';      // ← ¡CAMBIA ESTO!
        $mail->Password   = 'beyo vpdd iupg jswk';          // ← ¡CAMBIA ESTO!
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        // Remitente y destinatario
        $mail->setFrom('20222180@uatx.mx', 'Sistema de Acceso SAF');
        $mail->addAddress($destinatario, $nombre);

        // Contenido HTML
        $mail->isHTML(true);
        $mail->Subject = 'Credenciales de Acceso SAF - QR';
        $mail->Body    = "
        <h2>¡Bienvenido al Sistema de Acceso SAF!</h2>
        <p>Hola <b>$nombre</b>,</p>
        <p>Gracias por registrarte. Adjuntamos tu código QR para acceder al sistema.</p>
        <p>Escanea este código con la cámara en la pantalla de autenticación.</p>
        <img src='cid:qr_code' alt='Código QR' style='max-width: 200px;'>
        <p>Saludos,<br>Equipo de SAF</p>
        ";

        // Adjuntar QR como imagen incrustada
        $mail->addStringEmbeddedImage(
            file_get_contents($qrCodePath), 
            'qr_code', 
            'qr.png', 
            'base64', 
            'image/png'
        );

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Error al enviar correo: " . $mail->ErrorInfo);
        return false;
    }
}

// Enviar correo con QR temporal de visitante
function enviarCorreoQRVisitante($destinatario, $nombre, $qrCodePath) {
    $mail = new PHPMailer(true);

    try {
        // Configuración SMTP (Gmail)
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = '20222180@uatx.mx';
        $mail->Password   = 'beyo vpdd iupg jswk';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        // Remitente y destinatario
        $mail->setFrom('20222180@uatx.mx', 'Sistema de Acceso SAF');
        $mail->addAddress($destinatario, $nombre);

        // Contenido HTML
        $mail->isHTML(true);
        $mail->Subject = 'Credenciales de Visita - QR Temporal';
        $mail->Body    = "
        <h2>¡Bienvenido al Sistema de Acceso SAF!</h2>
        <p>Hola <b>$nombre</b>,</p>
        <p>Gracias por tu interés en visitarnos. Adjuntamos tu código QR temporal para acceder.</p>
        <p>Este código es válido solo para esta visita.</p>
        <img src='cid:qr_code' alt='Código QR Temporal' style='max-width: 200px;'>
        <p>Saludos,<br>Equipo de SAF</p>
        ";

        // Adjuntar QR como imagen incrustada
        $mail->addStringEmbeddedImage(
            file_get_contents($qrCodePath), 
            'qr_code', 
            'qr_temp.png', 
            'base64', 
            'image/png'
        );

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Error al enviar correo a visitante: " . $mail->ErrorInfo);
        return false;
    }
}

// --- REGISTROS DE ACCESO ---

// Registrar entrada
function registrarEntrada($pdo, $id_usuario) {
    $sql = "INSERT INTO Registro_Acceso (ID_usuario, entrada) VALUES (?, NOW())";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([$id_usuario]);
}

// Registrar salida
function registrarSalida($pdo, $id_usuario) {
    $sql = "UPDATE Registro_Acceso SET salida = NOW() WHERE ID_usuario = ? AND salida IS NULL ORDER BY entrada DESC LIMIT 1";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([$id_usuario]);
}

// Obtener Registros de Acceso con posibilidad de filtrar y limitar

function obtenerRegistrosAcceso($pdo, $limite = null, $offset = null, $filtro = []) {
    // Modificamos la consulta para unir con ambas tablas
    $sql = "
        SELECT 
            COALESCE(u.nombre, v.nombre) AS nombre,
            COALESCE(u.apellido_paterno, v.apellido_paterno) AS apellido_paterno,
            COALESCE(u.apellido_materno, v.apellido_materno) AS apellido_materno,
            COALESCE(u.tipo_usuario, 'visitante') AS tipo_usuario, -- Asumimos que v no tiene tipo_usuario, o se lo asignamos como 'visitante'
            r.entrada, 
            r.salida,
            r.ID_registro, -- Opcional: para operaciones futuras
            r.ID_usuario,  -- Opcional: para identificar tipo de entidad
            r.ID_visitante -- Opcional: para identificar tipo de entidad
        FROM Registro_Acceso r
        LEFT JOIN Usuario u ON r.ID_usuario = u.ID_usuario
        LEFT JOIN visitante v ON r.ID_visitante = v.ID_visitante -- Unión con visitante
    ";

    $params = [];
    $where_conditions = [];

    // Filtrar por búsqueda (nombre) - ahora busca en ambos
    if (!empty($filtro['busqueda'])) {
        $busqueda = "%{$filtro['busqueda']}%";
        $where_conditions[] = "(u.nombre LIKE ? OR u.apellido_paterno LIKE ? OR u.apellido_materno LIKE ? OR v.nombre LIKE ? OR v.apellido_paterno LIKE ? OR v.apellido_materno LIKE ?)";
        // Agregar 6 veces el parámetro de búsqueda
        $params = array_merge($params, array_fill(0, 6, $busqueda));
    }

    // Filtrar por estado (Activo/Completado)
    if (!empty($filtro['estado'])) {
        if ($filtro['estado'] === 'Activo') {
            $where_conditions[] = "r.salida IS NULL";
        } elseif ($filtro['estado'] === 'Completado') {
            $where_conditions[] = "r.salida IS NOT NULL";
        }
    }

    if (!empty($where_conditions)) {
        $sql .= " WHERE " . implode(" AND ", $where_conditions);
    }

    $sql .= " ORDER BY r.entrada DESC";

    if ($limite !== null) {
        $sql .= " LIMIT :limite";
        if ($offset !== null) {
            $sql .= " OFFSET :offset";
        }
    }

    $stmt = $pdo->prepare($sql);

    if ($limite !== null) {
        $stmt->bindValue(':limite', (int)$limite, PDO::PARAM_INT);
        if ($offset !== null) {
            $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
        }
    }

    $stmt->execute($params);
    return $stmt->fetchAll();
}

// --- REPORTES (Acceso) nuevo ---

// Generar reporte de horas (modificado para incluir visitantes)
function generarReporteHoras($pdo, $inicio, $fin) {
    $sql = "
        SELECT 
            COALESCE(u.ID_usuario, v.ID_visitante) AS ID_persona,
            COALESCE(u.nombre, v.nombre) AS nombre,
            COALESCE(u.apellido_paterno, v.apellido_paterno) AS apellido_paterno,
            COALESCE(u.apellido_materno, v.apellido_materno) AS apellido_materno,
            COALESCE(u.tipo_usuario, 'visitante') AS tipo_usuario,
            DATE(r.entrada) as fecha,
            SUM(TIMESTAMPDIFF(HOUR, r.entrada, r.salida)) as horas
        FROM Registro_Acceso r
        LEFT JOIN Usuario u ON r.ID_usuario = u.ID_usuario
        LEFT JOIN visitante v ON r.ID_visitante = v.ID_visitante
        WHERE r.entrada BETWEEN ? AND ?
        AND r.salida IS NOT NULL -- Solo registros con salida
        GROUP BY COALESCE(u.ID_usuario, v.ID_visitante), DATE(r.entrada) -- Agrupar por persona y fecha
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$inicio, $fin]);
    return $stmt->fetchAll();
}

// Generar reporte de registros incompletos (modificado para incluir visitantes)
function generarReporteIncompletos($pdo) {
    $sql = "
        SELECT 
            COALESCE(u.ID_usuario, v.ID_visitante) AS ID_persona,
            COALESCE(u.nombre, v.nombre) AS nombre,
            COALESCE(u.apellido_paterno, v.apellido_paterno) AS apellido_paterno,
            COALESCE(u.apellido_materno, v.apellido_materno) AS apellido_materno,
            COALESCE(u.tipo_usuario, 'visitante') AS tipo_usuario,
            r.entrada
        FROM Registro_Acceso r
        LEFT JOIN Usuario u ON r.ID_usuario = u.ID_usuario
        LEFT JOIN visitante v ON r.ID_visitante = v.ID_visitante
        WHERE r.salida IS NULL -- Registros sin salida
        ORDER BY r.entrada DESC
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    return $stmt->fetchAll();
}

function obtenerReporteRegistrosIncompletos($pdo) {
    // Esta función es idéntica a generarReporteIncompletos
    return generarReporteIncompletos($pdo);
}

/**
 * Obtiene el reporte de horas trabajadas por usuario en un rango de fechas y con filtros (modificado para incluir visitantes)
 */
function obtenerReporteHorasTrabajadas($pdo, $fecha_inicio, $fecha_fin, $tipo_usuario = null, $licenciatura = null) {
    $sql = "
        SELECT 
            COALESCE(u.ID_usuario, v.ID_visitante) AS ID_persona,
            COALESCE(u.nombre, v.nombre) AS nombre,
            COALESCE(u.apellido_paterno, v.apellido_paterno) AS apellido_paterno,
            COALESCE(u.apellido_materno, v.apellido_materno) AS apellido_materno,
            COALESCE(u.tipo_usuario, 'visitante') AS tipo_usuario,
            u.licenciatura, -- Solo aplica a usuarios regulares
            DATE(ra.entrada) as fecha,
            CASE 
                WHEN ra.salida IS NOT NULL THEN 
                    TIMESTAMPDIFF(MINUTE, ra.entrada, ra.salida) / 60.0
                ELSE 0 
            END as horas
        FROM Registro_Acceso ra
        LEFT JOIN Usuario u ON ra.ID_usuario = u.ID_usuario
        LEFT JOIN visitante v ON ra.ID_visitante = v.ID_visitante
        WHERE DATE(ra.entrada) BETWEEN ? AND ?
    ";

    $params = [$fecha_inicio, $fecha_fin];

    // Filtro por tipo de usuario (Administrativo, Docente, Alumno, visitante)
    if ($tipo_usuario && in_array($tipo_usuario, ['Administrativo', 'Docente', 'Alumno', 'visitante'])) {
        if ($tipo_usuario === 'visitante') {
            // Si se filtra por 'visitante', solo mostrar registros donde ID_visitante no es nulo
            $sql .= " AND ra.ID_visitante IS NOT NULL ";
        } else {
            // Si se filtra por un tipo de usuario regular, solo mostrar registros donde ID_usuario no es nulo
            $sql .= " AND ra.ID_usuario IS NOT NULL AND u.tipo_usuario = ? ";
            $params[] = $tipo_usuario;
        }
    }

    // Filtro por licenciatura (solo aplica a usuarios regulares)
    if ($licenciatura) {
        // Asegurar que solo se aplique a registros de usuarios (ID_usuario no nulo)
        $sql .= " AND ra.ID_usuario IS NOT NULL AND u.licenciatura = ?";
        $params[] = $licenciatura;
    }

    $sql .= " ORDER BY COALESCE(u.nombre, v.nombre), COALESCE(u.apellido_paterno, v.apellido_paterno), ra.entrada";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}



// --- REPORTES (PDF) ---


// Genera un PDF con el reporte de horas trabajadas
function generarPDFHorasTrabajadas($datos, $fecha_inicio, $fecha_fin) {
    require_once '../vendor/autoload.php'; // Cargar FPDF

    $pdf = new \FPDF();
    $pdf->AddPage();
    $pdf->SetFont('Arial', 'B', 16);
    $pdf->Cell(0, 10, 'Reporte de Horas Trabajadas', 0, 1, 'C');
    $pdf->SetFont('Arial', '', 12);
    $pdf->Cell(0, 10, "Periodo: {$fecha_inicio} a {$fecha_fin}", 0, 1, 'C');
    $pdf->Ln(10);

    $pdf->SetFont('Arial', 'B', 12);
    $pdf->Cell(30, 10, 'ID', 1); // <-- Puedes cambiar 'ID' por 'ID Persona' si lo prefieres
    $pdf->Cell(50, 10, 'Nombre', 1);
    $pdf->Cell(30, 10, 'Fecha', 1);
    $pdf->Cell(30, 10, 'Horas', 1);
    $pdf->Ln();

    $pdf->SetFont('Arial', '', 10);
    foreach ($datos as $fila) {
        $nombre_completo = $fila['nombre'] . ' ' . $fila['apellido_paterno'] . ' ' . ($fila['apellido_materno'] ?? '');
        // --- ARREGLAR ESTA LÍNEA (y posiblemente otras) ---
        // Usar 'ID_persona' o una combinación segura de ID_usuario e ID_visitante
        // Por ejemplo, si ID_usuario no existe, usar ID_visitante
        $id_para_mostrar = $fila['ID_usuario'] ?? $fila['ID_visitante'] ?? 'N/A';
        $pdf->Cell(30, 10, $id_para_mostrar, 1); // <-- Línea 791 (ahora corregida)
        // --- FIN ARREGLO ---
        $pdf->Cell(50, 10, substr($nombre_completo, 0, 30) . (strlen($nombre_completo) > 30 ? '...' : ''), 1);
        $pdf->Cell(30, 10, $fila['fecha'], 1);
        $pdf->Cell(30, 10, number_format($fila['horas'], 2), 1);
        $pdf->Ln();
    }

    // Enviar el PDF al navegador para descargar
    $pdf->Output('D', 'Reporte_Horas_' . $fecha_inicio . '_a_' . $fecha_fin . '.pdf');
    exit();
}

/**
 * Genera un PDF con el reporte de registros incompletos
 */
function generarPDFRegistrosIncompletos($datos) {
    require_once '../vendor/autoload.php'; // Cargar FPDF

    $pdf = new \FPDF();
    $pdf->AddPage();
    $pdf->SetFont('Arial', 'B', 16);
    $pdf->Cell(0, 10, 'Reporte de Registros Incompletos', 0, 1, 'C');
    $pdf->SetFont('Arial', '', 12);
    $pdf->Cell(0, 10, 'Usuarios con entrada registrada pero sin salida', 0, 1, 'C');
    $pdf->Ln(10);

    $pdf->SetFont('Arial', 'B', 12);
    $pdf->Cell(30, 10, 'ID', 1); // <-- Igual aquí, usar ID_persona o combinación segura
    $pdf->Cell(70, 10, 'Nombre', 1);
    $pdf->Cell(50, 10, 'Entrada', 1);
    $pdf->Ln();

    $pdf->SetFont('Arial', '', 10);
    foreach ($datos as $fila) {
        $nombre_completo = $fila['nombre'] . ' ' . $fila['apellido_paterno'] . ' ' . ($fila['apellido_materno'] ?? '');
        // --- ARREGLAR ESTA LÍNEA ---
        $id_para_mostrar = $fila['ID_persona'] ?? $fila['ID_usuario'] ?? $fila['ID_visitante'] ?? 'N/A';
        $pdf->Cell(30, 10, $id_para_mostrar, 1); // <-- Línea potencialmente problemática
        // --- FIN ARREGLO ---
        $pdf->Cell(70, 10, substr($nombre_completo, 0, 40) . (strlen($nombre_completo) > 40 ? '...' : ''), 1);
        $pdf->Cell(50, 10, $fila['entrada'], 1);
        $pdf->Ln();
    }

    // Enviar el PDF al navegador para descargar
    $pdf->Output('D', 'Reporte_Registros_Incompletos.pdf');
    exit();
}

// --- VEHÍCULOS ---

// Contar el número total de vehículos registrados
function contarTotalVehiculos($pdo) {
    $stmt = $pdo->query("SELECT COUNT(*) FROM Vehiculo");
    return $stmt->fetchColumn();
}

// Contar vehículos por tipo
function contarVehiculosPorTipo($pdo, $tipo) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM Vehiculo WHERE tipo = ?");
    $stmt->execute([$tipo]);
    return $stmt->fetchColumn();
}

// Obtener todos los vehículos con información del propietario
function obtenerVehiculos($pdo) {
    $sql = "
        SELECT 
            v.ID_vehiculo,
            v.matricula,
            v.tipo,
            v.fecha_registro,
            CONCAT(u.nombre, ' ', u.apellido_paterno, ' ', COALESCE(u.apellido_materno, '')) AS propietario_nombre_completo,
            u.tipo_usuario
        FROM Vehiculo v
        LEFT JOIN Usuario u ON v.ID_usuario = u.ID_usuario
        ORDER BY v.fecha_registro DESC
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    return $stmt->fetchAll();
}

// Obtener un vehículo por su ID
function obtenerVehiculoPorId($pdo, $id) {
    $sql = "
        SELECT 
            v.*,
            u.nombre AS propietario_nombre,
            u.apellido_paterno AS propietario_apellido,
            u.apellido_materno AS propietario_apellido_materno,
            u.tipo_usuario AS propietario_tipo
        FROM Vehiculo v
        LEFT JOIN Usuario u ON v.ID_usuario = u.ID_usuario
        WHERE v.ID_vehiculo = ?
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id]);
    return $stmt->fetch();
}

// Agregar un nuevo vehículo
function agregarVehiculo($pdo, $datos) {
    $sql = "INSERT INTO Vehiculo (matricula, tipo, ID_usuario, fecha_registro) VALUES (?, ?, ?, NOW())";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([
        $datos['matricula'],
        $datos['tipo'],
        $datos['id_usuario']
    ]);
}

// Actualizar un vehículo existente
function actualizarVehiculo($pdo, $datos) {
    $sql = "UPDATE Vehiculo SET matricula = ?, tipo = ?, ID_usuario = ? WHERE ID_vehiculo = ?";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([
        $datos['matricula'],
        $datos['tipo'],
        $datos['id_usuario'],
        $datos['id']
    ]);
}

// Eliminar un vehículo por su ID
function eliminarVehiculo($pdo, $id) {
    $stmt = $pdo->prepare("DELETE FROM Vehiculo WHERE ID_vehiculo = ?");
    return $stmt->execute([$id]);
}

// --- PERMISOS ESPECIALES ---

// Contar el número total de permisos especiales
function contarTotalPermisos($pdo) {
    $stmt = $pdo->query("SELECT COUNT(*) FROM Permiso_Especial");
    return $stmt->fetchColumn();
}

// Contar permisos por estado
function contarPermisosPorEstado($pdo, $estado) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM Permiso_Especial WHERE estado = ?");
    $stmt->execute([$estado]);
    return $stmt->fetchColumn();
}

// Contar Permisos Pendientes
function contarPermisosPendientes($pdo) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM Permiso_Especial WHERE estado = 'Pendiente'");
    $stmt->execute();
    return $stmt->fetchColumn();
}

// Obtener todas las solicitudes de permisos con información del solicitante
function obtenerPermisos($pdo) {
    $sql = "
        SELECT 
            p.ID_permiso,
            p.motivo,
            p.fecha_solicitud,
            p.estado,
            p.fecha_respuesta,
            p.observaciones_respuesta,
            CONCAT(u.nombre, ' ', u.apellido_paterno, ' ', COALESCE(u.apellido_materno, '')) AS solicitante_nombre_completo
        FROM Permiso_Especial p
        LEFT JOIN Usuario u ON p.ID_usuario = u.ID_usuario
        ORDER BY p.fecha_solicitud DESC
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Obtener un permiso por su ID
function obtenerPermisoPorId($pdo, $id) {
    $sql = "
        SELECT 
            p.*,
            u.nombre AS solicitante_nombre,
            u.apellido_paterno AS solicitante_apellido,
            u.apellido_materno AS solicitante_apellido_materno
        FROM Permiso_Especial p
        LEFT JOIN Usuario u ON p.ID_usuario = u.ID_usuario
        WHERE p.ID_permiso = ?
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Agregar una nueva solicitud de permiso
function agregarPermiso($pdo, $datos) {
    $sql = "INSERT INTO Permiso_Especial (ID_usuario, motivo, fecha_solicitud, estado) VALUES (?, ?, NOW(), 'Pendiente')";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([
        $datos['id_usuario'],
        $datos['motivo']
    ]);
}

// Actualizar un permiso existente (estado, respuesta, observaciones)
function actualizarPermiso($pdo, $datos) {
    $sql = "UPDATE Permiso_Especial SET estado = ?, fecha_respuesta = NOW(), observaciones_respuesta = ? WHERE ID_permiso = ?";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([
        $datos['estado'],
        $datos['observaciones_respuesta'] ?? null,
        $datos['id']
    ]);
}

// Eliminar un permiso por su ID
function eliminarPermiso($pdo, $id) {
    $stmt = $pdo->prepare("DELETE FROM Permiso_Especial WHERE ID_permiso = ?");
    return $stmt->execute([$id]);
}

// --- ESTADÍSTICAS / CONTADORES ---

// Contar Total de Usuarios
function contarTotalUsuarios($pdo) {
    $stmt = $pdo->query("SELECT COUNT(*) FROM Usuario");
    return $stmt->fetchColumn();
}

// Contar Usuarios Activos (ejemplo: usuarios con entrada hoy y sin salida registrada)
function contarUsuariosActivos($pdo) {
    $hoy = date('Y-m-d');
    $stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM Registro_Acceso r 
        WHERE DATE(r.entrada) = ? AND r.salida IS NULL
    ");
    $stmt->execute([$hoy]);
    return $stmt->fetchColumn();
}

// Contar Accesos Hoy (modificado)
function contarAccesosHoy($pdo) {
    $hoy = date('Y-m-d');
    $stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM Registro_Acceso 
        WHERE DATE(entrada) = ?
    ");
    $stmt->execute([$hoy]);
    return $stmt->fetchColumn();
}

// Obtener Últimos Accesos (modificado)
function obtenerUltimosAccesos($pdo, $limite = 3) {
    $sql = "
        SELECT 
            COALESCE(u.nombre, v.nombre) AS nombre,
            COALESCE(u.apellido_paterno, v.apellido_paterno) AS apellido_paterno,
            COALESCE(u.apellido_materno, v.apellido_materno) AS apellido_materno,
            COALESCE(u.tipo_usuario, 'visitante') AS tipo_usuario,
            r.entrada, 
            r.salida
        FROM Registro_Acceso r
        LEFT JOIN Usuario u ON r.ID_usuario = u.ID_usuario
        LEFT JOIN visitante v ON r.ID_visitante = v.ID_visitante
        ORDER BY r.entrada DESC
        LIMIT ?
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$limite]);
    return $stmt->fetchAll();
}

// Contar Salidas Hoy (modificado)
function contarSalidasHoy($pdo) {
    $hoy = date('Y-m-d');
    $stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM Registro_Acceso 
        WHERE DATE(salida) = ? AND salida IS NOT NULL
    ");
    $stmt->execute([$hoy]);
    return $stmt->fetchColumn();
}

// Calcular Tiempo Promedio de Estancia (modificado)
function calcularTiempoPromedio($pdo) {
    $hoy = date('Y-m-d');
    $stmt = $pdo->prepare("
        SELECT AVG(TIMESTAMPDIFF(MINUTE, entrada, salida)) AS minutos_promedio
        FROM Registro_Acceso
        WHERE DATE(entrada) = ? AND salida IS NOT NULL
    ");
    $stmt->execute([$hoy]);
    $result = $stmt->fetch();
    $minutos = $result['minutos_promedio'];

    if ($minutos) {
        $horas = floor($minutos / 60);
        $mins = round($minutos % 60);
        return sprintf("%dh %dm", $horas, $mins);
    }
    return "0h 0m"; // Si no hay datos completos
}

// --- MENÚ ---

function generar_menu_activo($pagina_actual) {
    $menu = [
        'dashboard' => '',
        'gestion_usuarios' => '',
        'reportes' => '',
        'registros' => '',
        'registros_vehiculos' => '',
        'permisos_especiales' => '',
        'mi_perfil' => ''
    ];
    
    if (isset($menu[$pagina_actual])) {
        $menu[$pagina_actual] = 'active';
    }
    
    return $menu;
}

// --- AJAX HANDLER ---

// Manejo de solicitud AJAX para obtener usuario
if (isset($_GET['id']) && isset($_GET['accion']) && $_GET['accion'] === 'obtener') {
    $id = $_GET['id'];
    $usuario = obtenerUsuarioPorId($pdo, $id);
    
    if ($usuario) {
        header('Content-Type: application/json');
        echo json_encode($usuario);
        exit();
    }
}
?>