<?php
// php/permisos_especiales.php
session_start();
require_once '../includes/conexion.php';
require_once '../includes/functions.php';
verificar_sesion();

$menu_activo = generar_menu_activo('permisos_especiales');

// Obtener datos reales de la base de datos
$total_permisos = contarTotalPermisos($pdo);
$pendientes = contarPermisosPorEstado($pdo, 'Pendiente');
$aprobados = contarPermisosPorEstado($pdo, 'Aprobado');
$rechazados = contarPermisosPorEstado($pdo, 'Rechazado');
$lista_permisos = obtenerPermisos($pdo);

// Manejo de mensajes (opcional, si provienen de otro script vía GET o SESSION)
$mensaje = $_GET['mensaje'] ?? $_SESSION['flash'] ?? '';
$error = $_GET['error'] ?? '';

// Limpiar mensajes de sesión después de mostrarlos (opcional)
unset($_SESSION['flash']);

// Procesar formulario de nuevo permiso si se envía (esto normalmente lo haría un handler)
// Este archivo ahora solo muestra la interfaz y el botón que abre el modal.
// El procesamiento se hará vía POST a handler_permisos.php
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Acceso - Permisos Especiales</title>
    <link rel="stylesheet" href="../css/styles.css">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Sidebar -->
    <?php include '../includes/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="main-content">
        <h1 class="page-title">Permisos Especiales</h1>
        <p class="page-subtitle">Gestionar permisos especiales concedidos por el administrador</p>

        <?php if ($mensaje): ?>
            <div class="success-message" style="color: var(--success); background: #e8f5e9; padding: 10px; border-radius: 8px; margin-bottom: 20px; font-size: 14px;"><?= htmlspecialchars($mensaje) ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="error-message" style="color: var(--danger); background: #ffebee; padding: 10px; border-radius: 8px; margin-bottom: 20px; font-size: 14px;"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <!-- Stats Cards -->
        <div class="stats-container">
            <div class="stat-card">
                <div style="display: flex; align-items: center;">
                    <!-- Icono: Clock (Pendientes) -->
                    <div class="icon" style="color: #ff9800;"><i class="fas fa-clock"></i></div>
                    <div>
                        <h3>Pendientes</h3>
                        <div class="number"><?php echo htmlspecialchars($pendientes); ?></div>
                    </div>
                </div>
            </div>
            <div class="stat-card">
                <div style="display: flex; align-items: center;">
                    <!-- Icono: Check (Aprobados) -->
                    <div class="icon" style="color: #4caf50;"><i class="fas fa-check"></i></div>
                    <div>
                        <h3>Aprobados</h3>
                        <div class="number"><?php echo htmlspecialchars($aprobados); ?></div>
                    </div>
                </div>
            </div>
            <div class="stat-card">
                <div style="display: flex; align-items: center;">
                    <!-- Icono: Times (Rechazados) -->
                    <div class="icon" style="color: #f44336;"><i class="fas fa-times"></i></div>
                    <div>
                        <h3>Rechazados</h3>
                        <div class="number"><?php echo htmlspecialchars($rechazados); ?></div>
                    </div>
                </div>
            </div>
            <div class="stat-card">
                <div style="display: flex; align-items: center;">
                    <!-- Icono: Shield Alt (Total) -->
                    <div class="icon" style="color: #2196f3;"><i class="fas fa-shield-alt"></i></div>
                    <div>
                        <h3>Total</h3>
                        <div class="number"><?php echo htmlspecialchars($total_permisos); ?></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Action Button for Adding New Permission -->
        <div class="action-buttons">
            <button class="btn btn-maroon" id="btn-agregar-permiso">
                <i class="fas fa-plus-circle"></i> <!-- Icono Font Awesome -->
                Registrar Permiso Especial
            </button>
        </div>

        <!-- Permissions Table -->
        <div class="table-container">
            <div class="table-header">
                <div class="table-title">Solicitudes de Permisos Especiales</div>
                <div class="table-count"><?php echo count($lista_permisos); ?> solicitudes registradas</div>
            </div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Solicitante</th>
                        <th>Motivo</th>
                        <th>Fecha Solicitud</th>
                        <th>Estado</th>
                        <th>Fecha Respuesta</th>
                        <th>Observaciones</th> <!-- Añadido campo de observaciones -->
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($lista_permisos as $p): ?>
                    <tr>
                        <td class="user-name"><?php echo htmlspecialchars($p['solicitante_nombre_completo']); ?></td>
                        <td><?php echo htmlspecialchars($p['motivo']); ?></td>
                        <td><?php echo htmlspecialchars(date('d/m/Y', strtotime($p['fecha_solicitud']))); ?></td>
                        <td>
                            <span class="status-badge" style="
                                <?php 
                                $estado_color = [
                                    'Pendiente' => 'background: #fff3e0; color: #ff9800;',
                                    'Aprobado' => 'background: #e8f5e9; color: #388e3c;',
                                    'Rechazado' => 'background: #ffebee; color: #c62828;'
                                ];
                                echo $estado_color[$p['estado']] ?? 'background: #f5f5f5; color: #333;';
                                ?>
                            ">
                                <?php if ($p['estado'] === 'Pendiente'): ?>
                                    <i class="fas fa-clock"></i>
                                <?php elseif ($p['estado'] === 'Aprobado'): ?>
                                    <i class="fas fa-check-circle"></i>
                                <?php elseif ($p['estado'] === 'Rechazado'): ?>
                                    <i class="fas fa-times-circle"></i>
                                <?php else: ?>
                                    <i class="fas fa-question-circle"></i> <!-- Icono por defecto -->
                                <?php endif; ?>
                                <?php echo htmlspecialchars($p['estado']); ?>
                            </span>
                        </td>
                        <td><?php echo $p['fecha_respuesta'] ? htmlspecialchars(date('d/m/Y', strtotime($p['fecha_respuesta']))) : '-'; ?></td>
                        <td><?php echo htmlspecialchars($p['observaciones_respuesta'] ?? '-'); ?></td> <!-- Mostrar observaciones -->
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($lista_permisos)): ?>
                        <tr>
                            <td colspan="6" style="text-align: center;">No se encontraron solicitudes de permisos.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal for Adding New Special Permission -->
    <div class="modal-overlay" id="modal-agregar-permiso" style="display: none;">
        <div class="modal">
            <div class="modal-header">
                <div class="modal-title">
                    <i class="fas fa-shield-alt"></i> <!-- Icono Font Awesome -->
                    Registrar Nuevo Permiso Especial
                </div>
                <button class="modal-close" id="modal-close-agregar">&times;</button>
            </div>
            <div class="modal-body">
                <p>Completa la información para registrar un nuevo permiso especial.</p>
                <form id="form-agregar-permiso" method="POST" action="../includes/handler_permisos.php">
                    <input type="hidden" name="accion" value="agregar_permiso">
                    <div class="form-group">
                        <label class="form-label">Usuario *</label>
                        <select class="form-select" name="id_usuario" required>
                            <option value="">Seleccionar usuario...</option>
                            <?php
                            // Cargar usuarios desde la base de datos para el select
                            $stmt_usuarios = $pdo->query("SELECT ID_usuario, nombre, apellido_paterno, apellido_materno FROM Usuario ORDER BY nombre, apellido_paterno");
                            while ($usuario = $stmt_usuarios->fetch()) {
                                $nombre_completo = $usuario['nombre'] . ' ' . $usuario['apellido_paterno'] . ' ' . ($usuario['apellido_materno'] ?? '');
                                echo '<option value="' . htmlspecialchars($usuario['ID_usuario']) . '">' . htmlspecialchars($nombre_completo) . '</option>';
                            }
                            ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Motivo *</label>
                        <textarea class="form-input" name="motivo" rows="3" placeholder="Ej: Acceso después de las 6 PM para trabajo nocturno..." required></textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Estado *</label>
                        <select class="form-select" name="estado" required>
                            <option value="Aprobado">Aprobado</option>
                            <option value="Pendiente">Pendiente</option>
                            <option value="Rechazado">Rechazado</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Observaciones (Opcional)</label>
                        <textarea class="form-input" name="observaciones_respuesta" rows="2" placeholder="Comentarios adicionales..."></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline" id="btn-cancelar-agregar">Cancelar</button>
                <button class="btn btn-register" id="btn-guardar-permiso">Registrar Permiso</button>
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

            // Encontrar el elemento correspondiente a permisos especiales
            const permisosItem = document.querySelector('.menu-item[onclick*="permisos_especiales.php"]');
            if (permisosItem) {
                permisosItem.classList.add('active');
            }

            // Inicializar funcionalidad de permisos especiales (si es necesario)
            // initPermisosEspeciales(); // Asegúrate de que esta función exista en scripts.js si la llamas

            // --- Lógica específica para el modal de agregar permiso ---
            const btnAgregarPermiso = document.getElementById('btn-agregar-permiso');
            const modalAgregarPermiso = document.getElementById('modal-agregar-permiso');
            const modalCloseAgregar = document.getElementById('modal-close-agregar');
            const btnCancelAgregar = document.getElementById('btn-cancelar-agregar');
            const btnGuardarPermiso = document.getElementById('btn-guardar-permiso');
            const formAgregarPermiso = document.getElementById('form-agregar-permiso');

            // Abrir modal
            btnAgregarPermiso.addEventListener('click', function() {
                modalAgregarPermiso.style.display = 'flex';
            });

            // Cerrar modal (botón X)
            modalCloseAgregar.addEventListener('click', function() {
                modalAgregarPermiso.style.display = 'none';
            });

            // Cerrar modal (botón Cancelar)
            btnCancelAgregar.addEventListener('click', function() {
                modalAgregarPermiso.style.display = 'none';
            });

            // Cerrar modal al hacer clic fuera del contenido
            modalAgregarPermiso.addEventListener('click', function(e) {
                if (e.target === modalAgregarPermiso) {
                    modalAgregarPermiso.style.display = 'none';
                }
            });

            // Enviar formulario al hacer clic en "Registrar Permiso"
            btnGuardarPermiso.addEventListener('click', function() {
                formAgregarPermiso.submit(); // Esto enviará el formulario POST a handler_permisos.php
            });
        });
    </script>
</body>
</html>