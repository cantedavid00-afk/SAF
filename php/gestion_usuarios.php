<?php
// php/gestion_usuarios.php
session_start();
require_once '../includes/conexion.php';
require_once '../includes/functions.php';
verificar_sesion();

$menu_activo = generar_menu_activo('gestion_usuarios');

$filtro = [
    'busqueda' => $_GET['busqueda'] ?? '',
    'tipo' => $_GET['tipo'] ?? ''
];

$usuarios = listarUsuarios($pdo, $filtro);
$mensaje = $_GET['mensaje'] ?? $_SESSION['flash'] ?? '';
$error = $_GET['error'] ?? '';

// Limpiar mensajes de sesión después de mostrarlos (opcional)
unset($_SESSION['flash']);

// Procesar formulario de nuevo usuario si se envía
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'agregar') {
    $tipo_usuario = strtolower(trim($_POST['tipo_usuario'] ?? ''));

    $datos = [
        'nombre' => trim($_POST['nombre'] ?? ''),
        'apellido_paterno' => trim($_POST['apellido_paterno'] ?? ''),
        'apellido_materno' => trim($_POST['apellido_materno'] ?? ''),
        'adscripcion' => trim($_POST['adscripcion'] ?? ''),
        'tipo_usuario' => $tipo_usuario,
        'observaciones' => trim($_POST['observaciones'] ?? ''),
        'correo' => trim($_POST['correo'] ?? '')
    ];

    // Validaciones comunes
    $required_common = ['nombre','apellido_paterno','tipo_usuario','correo'];
    $errores = [];
    foreach ($required_common as $r) {
        if (empty($_POST[$r])) {
            $errores[] = "Falta campo requerido: $r";
        }
    }

    if ($tipo_usuario === 'visitante') {
        // Validaciones específicas para visitante
        $required_visitante = ['procedencia', 'motivo_visita'];
        foreach ($required_visitante as $rv) {
            if (empty($_POST[$rv])) {
                $errores[] = "Falta campo requerido para visitante: $rv";
            }
        }

        // Asignar campos específicos
        $datos['procedencia'] = trim($_POST['procedencia'] ?? '');
        $datos['motivo_visita'] = trim($_POST['motivo_visita'] ?? '');

        // No se usan estos campos
        $datos['matricula'] = null;
        $datos['contrasena'] = null;
        $datos['licenciatura'] = null;

    } else {
        // Validaciones específicas para usuarios comunes
        $required_regulares = ['matricula', 'contrasena'];
        foreach ($required_regulares as $rr) {
            if (empty($_POST[$rr])) {
                $errores[] = "Falta campo requerido: $rr";
            }
        }

        $datos['matricula'] = trim($_POST['matricula'] ?? '');
        $datos['contrasena'] = $_POST['contrasena'];
        $datos['licenciatura'] = trim($_POST['licenciatura'] ?? '');
        $datos['procedencia'] = null;
        $datos['motivo_visita'] = null;
    }

    // Validación correo duplicado solo para Usuarios (Visitante va en otra tabla)
    if ($tipo_usuario !== 'visitante' && empty($errores)) {
        $stmt_check = $pdo->prepare("SELECT COUNT(*) FROM Usuario WHERE correo_electronico = ?");
        $stmt_check->execute([$datos['correo']]);
        if ($stmt_check->fetchColumn() > 0) {
            $errores[] = "Ya existe un usuario registrado con este correo.";
        }
    }

    // Validación matrícula duplicada solo para Usuarios
    if ($tipo_usuario !== 'visitante' && empty($errores)) {
        $stmt_check_mat = $pdo->prepare("SELECT COUNT(*) FROM Usuario WHERE matricula = ?");
        $stmt_check_mat->execute([$datos['matricula']]);
        if ($stmt_check_mat->fetchColumn() > 0) {
            $errores[] = "Ya existe un usuario registrado con esta matrícula.";
        }
    }

    //AQUÍ LA CORRECCIÓN FINAL IMPORTANTE
    if (empty($errores)) {
        if (strtolower($tipo_usuario) === 'visitante') {
            $ok = agregarVisitante($pdo, $datos);
        } else {
            $ok = agregarUsuario($pdo, $datos);
        }


        $_SESSION['flash'] = $ok ? "Usuario registrado correctamente. ¡Revisa tu correo!" : "No se pudo registrar.";
    } else {
        $_SESSION['flash'] = "Error: " . implode(" ", $errores);
    }

    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}


// Procesar edición de usuario
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'editar') {
    // ... (lógica de edición, similar a antes pero adaptada si es necesario) ...
    $datos = [
        'id' => $_POST['id'] ?? '',
        'nombre' => $_POST['nombre'] ?? '',
        'apellido_paterno' => $_POST['apellido_paterno'] ?? '',
        'apellido_materno' => $_POST['apellido_materno'] ?? '',
        'adscripcion' => $_POST['adscripcion'] ?? '',
        'tipo_usuario' => $_POST['tipo_usuario'] ?? '',
        'observaciones' => $_POST['observaciones'] ?? '',
        'correo' => $_POST['correo'] ?? '',
        'matricula' => $_POST['matricula'] ?? '',
        'licenciatura' => $_POST['licenciatura'] ?? ''
    ];

    // Asegurar que 'contrasena' esté vacía si no se envió (no se cambia si no se especifica)
    $datos['contrasena'] = $_POST['contrasena'] ?? '';

    $ok = actualizarUsuario($pdo, $datos);
    $_SESSION['flash'] = $ok ? "Usuario actualizado exitosamente." : "No se pudo actualizar.";
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}


// Procesar eliminación (Usuario o Visitante)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'eliminar') {

    $id = $_POST['id'] ?? null;
    $tipo = strtolower($_POST['tipo_usuario'] ?? '');

    if ($id) {
        if ($tipo === 'visitante') {
            $ok = eliminarVisitante($pdo, $id); // ← ESTA ES LA FUNCIÓN CORRECTA
        } else {
            $ok = eliminarUsuario($pdo, $id);
        }

        $_SESSION['flash'] = $ok ? "Registro eliminado correctamente." : "No se pudo eliminar.";

    } else {
        $_SESSION['flash'] = "ID no proporcionado.";
    }

    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Acceso - Gestión de Usuarios</title>
    <link rel="stylesheet" href="../css/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Sidebar -->
    <?php include '../includes/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="main-content">
        <h1 class="page-title">Gestión de Usuarios</h1>
        <p class="page-subtitle">Administrar usuarios del sistema</p>

        <?php if ($mensaje): ?>
            <div class="success-message" style="color: var(--success); background: #e8f5e9; padding: 10px; border-radius: 8px; margin-bottom: 20px; font-size: 14px;"><?= htmlspecialchars($mensaje) ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="error-message" style="color: var(--danger); background: #ffebee; padding: 10px; border-radius: 8px; margin-bottom: 20px; font-size: 14px;"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <!-- Action Buttons -->
        <div class="header-actions" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <button class="btn-new-user" id="btn-agregar-usuario" style="background: var(--secondary); color: white; padding: 10px 20px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: background 0.3s; display: flex; align-items: center; gap: 8px;">
                <i class="fas fa-plus-circle"></i> <!-- Icono Font Awesome -->
                Nuevo Usuario
            </button>
        </div>

        <!-- Filters and Search -->
        <div class="filters-container">
            <div class="filters-header">
                <div class="filters-title">
                    <i class="fas fa-filter"></i> <!-- Icono Font Awesome -->
                    Filtros y Búsqueda
                </div>
            </div>
            <form method="GET">
                <div class="filter-row">
                    <div class="filter-group">
                        <label class="filter-label">Buscar Usuario</label>
                        <input type="text" class="filter-input" name="busqueda" value="<?= htmlspecialchars($filtro['busqueda']) ?>" placeholder="Buscar por nombre, apellido o correo...">
                    </div>
                    <div class="filter-group">
                        <label class="filter-label">Tipo de Usuario</label>
                        <select class="filter-select" name="tipo">
                            <option value="">Todos los tipos</option>
                            <option value="Administrativo" <?= $filtro['tipo'] === 'Administrativo' ? 'selected' : '' ?>>Administrativo</option>
                            <option value="Docente" <?= $filtro['tipo'] === 'Docente' ? 'selected' : '' ?>>Docente</option>
                            <option value="Alumno" <?= $filtro['tipo'] === 'Alumno' ? 'selected' : '' ?>>Alumno</option>
                            <option value="visitante" <?= $filtro['tipo'] === 'visitante' ? 'selected' : '' ?>>visitante</option>
                        </select>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary" style="margin-top: 15px;">Filtrar</button>
                <a href="gestion_usuarios.php" class="btn btn-outline" style="margin-top: 15px;">Limpiar</a>
            </form>
        </div>

        <!-- Users Table -->
        <div class="table-container">
            <div class="table-header">
                <div class="table-title">Lista de Usuarios</div>
                <div class="table-count"><?php echo count($usuarios); ?> usuarios encontrados</div>
            </div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nombre Completo</th>
                        <th>Tipo</th>
                        <th>Adscripción</th>
                        <th>Carrera</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($usuarios as $u): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($u['id']); ?></td>
                        <td class="user-name"><?php echo htmlspecialchars($u['nombre'] . ' ' . $u['apellido_paterno'] . ' ' . ($u['apellido_materno'] ?? '')); ?></td>
                        <td>
                            <span class="type-badge" style="
                                <?php 
                                $tipo_color = [
                                    'Administrativo' => 'background: #e3f2fd; color: #1976d2;',
                                    'Docente' => 'background: #e8f5e9; color: #388e3c;',
                                    'Alumno' => 'background: #f3e5f5; color: #7b1fa2;',
                                    'visitante' => 'background: #fff3e0; color: #ff9800;'
                                ];
                                echo $tipo_color[$u['tipo_usuario']] ?? 'background: #f5f5f5; color: #333;';
                                ?>
                            ">
                                <?php if ($u['tipo_usuario'] === 'Administrativo'): ?>
                                    <i class="fas fa-id-card"></i>
                                <?php elseif ($u['tipo_usuario'] === 'Docente'): ?>
                                    <i class="fas fa-chalkboard-teacher"></i>
                                <?php elseif ($u['tipo_usuario'] === 'Alumno'): ?>
                                    <i class="fas fa-graduation-cap"></i>
                                <?php elseif ($u['tipo_usuario'] === 'visitante'): ?>
                                    <i class="fas fa-user-friends"></i>
                                <?php else: ?>
                                    <i class="fas fa-user"></i> <!-- Icono por defecto -->
                                <?php endif; ?>
                                <?php echo htmlspecialchars($u['tipo_usuario']); ?>
                            </span>
                        </td>
                        <td><?php echo htmlspecialchars($u['adscripcion'] ?? 'N/A'); ?></td>
                                                <td>
                            <?php if ($u['tipo_usuario'] !== 'visitante'): ?>
                                <span class="badge badge-info" style="background: #e3f2fd; color: #1976d2; padding: 4px 8px; border-radius: 12px; font-size: 12px;">
                                    <?= htmlspecialchars($u['licenciatura'] ?? 'N/A') ?>
                                </span>
                            <?php else: ?>
                                <span class="badge badge-secondary" style="background: #ccc; color: #333; padding: 4px 8px; border-radius: 12px; font-size: 12px;">No aplica</span>
                            <?php endif; ?>
                        </td>
                        <td class="action-cell"></td>
                        <td class="action-cell">
                            <button class="action-btn edit-btn" onclick="abrirModalEditar(<?php echo $u['id']; ?>)">
                                <i class="fas fa-edit"></i> <!-- Icono Font Awesome -->
                            </button>
                            <form method="POST" action="" style="display: inline;" onsubmit="return confirm('¿Estás seguro de eliminar al usuario <?php echo addslashes(htmlspecialchars($u['nombre'] . ' ' . $u['apellido_paterno'])); ?>?');">
                                <input type="hidden" name="accion" value="eliminar">
                                <input type="hidden" name="tipo_usuario" value="<?= $u['tipo_usuario'] ?>">
                                <input type="hidden" name="id" value="<?php echo $u['id']; ?>">
                                <button type="submit" class="action-btn delete-btn">
                                    <i class="fas fa-trash-alt"></i> <!-- Icono Font Awesome -->
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($usuarios)): ?>
                        <tr>
                            <td colspan="5" style="text-align: center;">No se encontraron usuarios.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal for Adding New User -->
    <div class="modal-overlay" id="modal-agregar" style="display: none;">
        <div class="modal">
            <div class="modal-header">
                <div class="modal-title">
                    <i class="fas fa-user-plus"></i> <!-- Icono Font Awesome -->
                    Registrar Nuevo Usuario
                </div>
                <button class="modal-close" id="modal-close">&times;</button>
            </div>
            <div class="modal-body">
                <p>Completa la información para registrar un nuevo usuario.</p>
                <form id="form-agregar-usuario" method="POST" action="">
                    <input type="hidden" name="accion" value="agregar">
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Nombre *</label>
                            <input type="text" class="form-input" name="nombre" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Apellido Paterno *</label>
                            <input type="text" class="form-input" name="apellido_paterno" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Apellido Materno</label>
                        <input type="text" class="form-input" name="apellido_materno">
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Tipo de Usuario *</label>
                            <select class="form-select" name="tipo_usuario" id="tipo_usuario_select" required>
                                <option value="">Seleccionar tipo...</option>
                                <option value="Administrativo">Administrativo</option>
                                <option value="Docente">Docente</option>
                                <option value="Alumno">Alumno</option>
                                <option value="visitante">visitante</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Correo Electrónico *</label>
                            <input type="email" class="form-input" name="correo" required>
                        </div>
                    </div>

                    <!-- Campos comunes (Matrícula, Contraseña, Licenciatura) -->
                    <div class="form-row" id="campos-comunes">
                        <div class="form-group">
                            <label class="form-label">Matrícula *</label>
                            <input type="text" class="form-input" name="matricula" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Contraseña *</label>
                            <input type="password" class="form-input" name="contrasena" required>
                        </div>
                    </div>

                    <div class="form-group" id="grupo-licenciatura">
                        <label class="form-label" style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 14px;">
                            <i class="fas fa-graduation-cap"></i> Licenciatura <!-- Icono Font Awesome -->
                        </label>
                        <select class="form-select" name="licenciatura" style="width: 100%; padding: 10px 15px; border: 1px solid #ddd; border-radius: 8px; font-size: 14px; background: white; cursor: pointer;">
                            <option value="">Seleccionar licenciatura...</option>
                            <option value="Ingeniería en Computación">Ingeniería en Computación</option>
                            <option value="Ingeniería en Sistemas Electrónicos">Ingeniería en Sistemas Electrónicos</option>
                            <option value="Ingeniería Mecánica">Ingeniería Mecánica</option>
                            <option value="Ingeniería Química">Ingeniería Química</option>
                            <option value="Inteligencia Artificial">Inteligencia Artificial</option>
                            <option value="Matemáticas Aplicadas">Matemáticas Aplicadas</option>
                            <option value="Química Industrial">Química Industrial</option>
                        </select>
                    </div>

                    <!-- Campos específicos para Visitante (ocultos por defecto) -->
                    <div class="form-row" id="campos-visitante" style="display: none;">
                        <div class="form-group">
                            <label class="form-label">Procedencia *</label>
                            <input type="text" class="form-input" name="procedencia" placeholder="Ciudad, Estado, País..." required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Motivo de la Visita *</label>
                            <input type="text" class="form-input" name="motivo_visita" placeholder="Breve descripción del motivo..." required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Adscripción</label>
                        <input type="text" class="form-input" name="adscripcion">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Observaciones</label>
                        <textarea class="form-input" name="observaciones" rows="2"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline" id="btn-cancelar-modal">Cancelar</button>
                <button class="btn btn-register" id="btn-guardar-usuario">Registrar Usuario</button>
            </div>
        </div>
    </div>

    <!-- Modal for Editing User -->
    <div class="modal-overlay" id="modal-editar" style="display: none;">
        <div class="modal">
            <div class="modal-header">
                <div class="modal-title">
                    <i class="fas fa-user-edit"></i> <!-- Icono Font Awesome -->
                    Actualizar Usuario
                </div>
                <button class="modal-close" id="modal-close-editar">&times;</button>
            </div>
            <div class="modal-body">
                <p>Modifica la información del usuario.</p>
                <form id="form-editar-usuario" method="POST" action="">
                    <input type="hidden" name="accion" value="editar">
                    <input type="hidden" name="id" id="edit_id">
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Nombre *</label>
                            <input type="text" class="form-input" name="nombre" id="edit_nombre" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Apellido Paterno *</label>
                            <input type="text" class="form-input" name="apellido_paterno" id="edit_apellido_paterno" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Apellido Materno</label>
                        <input type="text" class="form-input" name="apellido_materno" id="edit_apellido_materno">
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Tipo de Usuario *</label>
                            <select class="form-select" name="tipo_usuario" id="edit_tipo_usuario" required>
                                <option value="Administrativo">Administrativo</option>
                                <option value="Docente">Docente</option>
                                <option value="Alumno">Alumno</option>
                                <option value="visitante">visitante</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Correo Electrónico *</label>
                            <input type="email" class="form-input" name="correo" id="edit_correo" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Matrícula *</label>
                            <input type="text" class="form-input" name="matricula" id="edit_matricula" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Licenciatura</label>
                            <select class="form-select" name="licenciatura" id="edit_licenciatura">
                            <option value="">Seleccionar licenciatura...</option>
                            <option value="Ingeniería en Computación">Ingeniería en Computación</option>
                            <option value="Ingeniería en Sistemas Electrónicos">Ingeniería en Sistemas Electrónicos</option>
                            <option value="Ingeniería Mecánica">Ingeniería Mecánica</option>
                            <option value="Ingeniería Química">Ingeniería Química</option>
                            <option value="Inteligencia Artificial">Inteligencia Artificial</option>
                            <option value="Matemáticas Aplicadas">Matemáticas Aplicadas</option>
                            <option value="Química Industrial">Química Industrial</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Adscripción</label>
                        <input type="text" class="form-input" name="adscripcion" id="edit_adscripcion">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Observaciones</label>
                        <textarea class="form-input" name="observaciones" id="edit_observaciones" rows="2"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline" id="btn-cancelar-editar">Cancelar</button>
                <button class="btn btn-save" id="btn-actualizar-usuario">Actualizar Usuario</button>
            </div>
        </div>
    </div>

    <script src="../js/scripts.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Actualizar clase activa en el menú
            document.querySelectorAll('.menu-item').forEach(item => {
                item.classList.remove('active');
            });

            // Encontrar el elemento correspondiente a gestión de usuarios
            const usuariosItem = document.querySelector('.menu-item[onclick*="gestion_usuarios.php"]');
            if (usuariosItem) {
                usuariosItem.classList.add('active');
            }

            // Inicializar funcionalidad de gestión de usuarios (si es necesario)
            // initGestionUsuarios(); // Asegúrate de que esta función exista en scripts.js si la llamas

            // --- Lógica para campos dinámicos en el modal de agregar ---
            const tipoSelect = document.getElementById('tipo_usuario_select');
            const camposComunes = document.getElementById('campos-comunes');
            const grupoLicenciatura = document.getElementById('grupo-licenciatura');
            const camposVisitante = document.getElementById('campos-visitante');

            function toggleFieldsByType() {
                const selectedValue = tipoSelect.value.toLowerCase();

                if (selectedValue === 'visitante') {
                    // Ocultar campos comunes y licenciatura
                    camposComunes.style.display = 'none';
                    grupoLicenciatura.style.display = 'none';
                    // Mostrar campos de visitante
                    camposVisitante.style.display = 'flex';
                } else {
                    // Mostrar campos comunes
                    camposComunes.style.display = 'flex';
                    // Mostrar licenciatura solo para Docente/Alumno
                    if (['docente', 'alumno'].includes(selectedValue)) {
                        grupoLicenciatura.style.display = 'block';
                    } else {
                        grupoLicenciatura.style.display = 'none';
                    }
                    // Ocultar campos de visitante
                    camposVisitante.style.display = 'none';
                }
            }

            // Añadir listener al select
            tipoSelect.addEventListener('change', toggleFieldsByType);

            // Ejecutar la función al cargar la página (por si el valor ya está seleccionado por defecto)
            toggleFieldsByType();

            // --- Lógica para el modal de agregar ---
            const btnAgregarUsuario = document.getElementById('btn-agregar-usuario');
            const modalAgregar = document.getElementById('modal-agregar');
            const modalClose = document.getElementById('modal-close');
            const btnCancelAgregar = document.getElementById('btn-cancelar-modal');
            const btnGuardarUsuario = document.getElementById('btn-guardar-usuario');
            const formAgregarUsuario = document.getElementById('form-agregar-usuario');

            btnAgregarUsuario.addEventListener('click', function() {
                formAgregarUsuario.reset(); // Limpiar el formulario al abrirlo
                toggleFieldsByType(); // Aplicar lógica de campos al abrir
                modalAgregar.style.display = 'flex';
            });

            modalClose.addEventListener('click', function() {
                modalAgregar.style.display = 'none';
            });

            btnCancelAgregar.addEventListener('click', function() {
                modalAgregar.style.display = 'none';
            });

            modalAgregar.addEventListener('click', function(e) {
                if (e.target === modalAgregar) {
                    modalAgregar.style.display = 'none';
                }
            });

            btnGuardarUsuario.addEventListener('click', function() {
                formAgregarUsuario.submit(); // Enviar el formulario POST
            });

            // --- Lógica para el modal de editar ---
            const modalEditar = document.getElementById('modal-editar');
            const modalCloseEditar = document.getElementById('modal-close-editar');
            const btnCancelEditar = document.getElementById('btn-cancelar-editar');
            const btnActualizarUsuario = document.getElementById('btn-actualizar-usuario');
            const formEditarUsuario = document.getElementById('form-editar-usuario');

            modalCloseEditar.addEventListener('click', function() {
                modalEditar.style.display = 'none';
            });

            btnCancelEditar.addEventListener('click', function() {
                modalEditar.style.display = 'none';
            });

            modalEditar.addEventListener('click', function(e) {
                if (e.target === modalEditar) {
                    modalEditar.style.display = 'none';
                }
            });

            btnActualizarUsuario.addEventListener('click', function() {
                formEditarUsuario.submit(); // Enviar el formulario POST
            });

            // Función para abrir el modal de edición (debe estar en scripts.js o aquí)
            window.abrirModalEditar = function(id) {
                // Hacer una petición AJAX para obtener los datos del usuario por ID
                fetch('../includes/functions.php?id=' + id + '&accion=obtener')
                    .then(response => response.json())
                    .then(datos => {
                        if (datos.ID_usuario) { // Verificar si se recibieron datos
                            document.getElementById('edit_id').value = datos.ID_usuario;
                            document.getElementById('edit_nombre').value = datos.nombre;
                            document.getElementById('edit_apellido_paterno').value = datos.apellido_paterno;
                            document.getElementById('edit_apellido_materno').value = datos.apellido_materno || '';
                            document.getElementById('edit_tipo_usuario').value = datos.tipo_usuario;
                            document.getElementById('edit_correo').value = datos.correo_electronico || '';
                            document.getElementById('edit_matricula').value = datos.matricula || '';
                            document.getElementById('edit_licenciatura').value = datos.licenciatura || '';
                            document.getElementById('edit_adscripcion').value = datos.adscripcion || '';
                            document.getElementById('edit_observaciones').value = datos.observaciones || '';

                            modalEditar.style.display = 'flex';
                        } else {
                            alert('Error: No se pudieron cargar los datos del usuario.');
                        }
                    })
                    .catch(error => {
                        console.error('Error al obtener usuario:', error);
                        alert('Error al obtener los datos del usuario.');
                    });
            };

        });
    </script>
</body>
</html>