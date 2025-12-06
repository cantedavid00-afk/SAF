<?php
// php/dashboard.php
session_start();
require_once '../includes/conexion.php';
require_once '../includes/functions.php';
verificar_sesion();

$menu_activo = generar_menu_activo('dashboard');

// Obtener datos reales de la base de datos
$total_usuarios = contarTotalUsuarios($pdo);
$usuarios_activos = contarUsuariosActivos($pdo);
$vehiculos = contarTotalVehiculos($pdo);
$accesos_hoy = contarAccesosHoy($pdo);
$ultimos_accesos = obtenerUltimosAccesos($pdo, 3); // Obtener solo los últimos 3
$permisos_pendientes = contarPermisosPendientes($pdo);

// Manejo de mensajes (opcional, si provienen de otro script vía GET o SESSION)
$mensaje = $_GET['mensaje'] ?? $_SESSION['flash'] ?? '';
$error = $_GET['error'] ?? '';

// Limpiar mensajes de sesión después de mostrarlos (opcional)
unset($_SESSION['flash']);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Acceso - Dashboard</title>
    <link rel="stylesheet" href="../css/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Sidebar -->
    <?php include '../includes/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="main-content">
        <h1 class="page-title">Dashboard</h1>
        <p class="page-subtitle">Resumen general del sistema de acceso</p>

        <?php if ($mensaje): ?>
            <div class="success-message" style="color: var(--success); background: #e8f5e9; padding: 10px; border-radius: 8px; margin-bottom: 20px; font-size: 14px;"><?= htmlspecialchars($mensaje) ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="error-message" style="color: var(--danger); background: #ffebee; padding: 10px; border-radius: 8px; margin-bottom: 20px; font-size: 14px;"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <!-- Stats Cards -->
        <div class="stats-container">
            <div class="stat-card blue">
                <div style="display: flex; align-items: center;">
                    <div class="icon" style="color: #2196f3;"><i class="fas fa-users"></i></div> <!-- Icono Font Awesome -->
                    <div>
                        <h3>Total Usuarios</h3>
                        <div class="number"><?php echo htmlspecialchars($total_usuarios); ?></div>
                    </div>
                </div>
            </div>
            <div class="stat-card green">
                <div style="display: flex; align-items: center;">
                    <div class="icon" style="color: #4caf50;"><i class="fas fa-user-check"></i></div> <!-- Icono Font Awesome -->
                    <div>
                        <h3>Usuarios Activos</h3>
                        <div class="number"><?php echo htmlspecialchars($usuarios_activos); ?></div>
                    </div>
                </div>
            </div>
            <div class="stat-card purple">
                <div style="display: flex; align-items: center;">
                    <div class="icon" style="color: #9c27b0;"><i class="fas fa-car"></i></div> <!-- Icono Font Awesome -->
                    <div>
                        <h3>Vehículos</h3>
                        <div class="number"><?php echo htmlspecialchars($vehiculos); ?></div>
                    </div>
                </div>
            </div>
            <div class="stat-card orange">
                <div style="display: flex; align-items: center;">
                    <div class="icon" style="color: #ff9800;"><i class="fas fa-door-open"></i></div> <!-- Icono Font Awesome -->
                    <div>
                        <h3>Accesos Hoy</h3>
                        <div class="number"><?php echo htmlspecialchars($accesos_hoy); ?></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Activity and Permissions Cards -->
        <div class="dashboard-cards">
            <!-- Actividad Reciente Card -->
            <div class="dashboard-card">
                <div class="card-header">
                    <div class="card-title">
                        <i style="color: #2196f3;">📈</i>
                        <span>Actividad Reciente</span>
                    </div>
                </div>
                <div class="card-subtitle">Últimos accesos al sistema</div>
                
                <div class="activity-list">
                    <?php if (!empty($ultimos_accesos)): ?>
                        <?php foreach ($ultimos_accesos as $registro): ?>
                            <div class="activity-item">
                                <div class="activity-info">
                                    <div class="activity-name"><?php echo htmlspecialchars($registro['nombre'] . ' ' . $registro['apellido_paterno']); ?></div>
                                    <div class="activity-type"><?php echo htmlspecialchars($registro['tipo_usuario']); ?></div>
                                </div>
                                <div class="activity-time">
                                    <?php
                                    $entrada_dt = new DateTime($registro['entrada']);
                                    $ahora = new DateTime();
                                    $intervalo = $ahora->diff($entrada_dt);
                                    
                                    if ($intervalo->days == 0) {
                                        if ($intervalo->h > 0) {
                                            echo "Hace " . $intervalo->h . "h";
                                        } elseif ($intervalo->i > 0) {
                                            echo "Hace " . $intervalo->i . "m";
                                        } else {
                                            echo "Hace unos segundos";
                                        }
                                    } else {
                                        echo $entrada_dt->format('d/m/Y H:i');
                                    }
                                    ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="activity-item">
                            <div class="activity-info">
                                <div class="activity-name">-</div>
                                <div class="activity-type">No hay registros recientes</div>
                            </div>
                            <div class="activity-time">-</div>
                        </div>
                    <?php endif; ?>
                </div>
                
                <button class="view-all-btn" onclick="window.location.href='registros.php'">Ver Todos los Registros</button>
            </div>

            <!-- Permisos Pendientes Card -->
            <div class="dashboard-card">
                <div class="card-header">
                    <div class="card-title">
                        <i style="color: #ff9800;">🛡️</i>
                        <span>Permisos Pendientes</span>
                    </div>
                </div>
                <div class="card-subtitle">Solicitudes que requieren atención</div>
                
                <?php if ($permisos_pendientes > 0): ?>
                    <div class="permissions-list">
                        <div class="permission-item">
                            <div class="permission-info">
                                <p><?php echo htmlspecialchars($permisos_pendientes); ?> permiso(s) pendiente(s)</p>
                            </div>
                        </div>
                    </div>
                    <button class="btn btn-primary" onclick="window.location.href='permisos_especiales.php'">Gestionar Permisos</button>
                <?php else: ?>
                    <div class="permissions-empty">
                        <i>🛡️</i>
                        <p>No hay permisos pendientes</p>
                        <button class="btn" onclick="window.location.href='permisos_especiales.php'">Gestionar Permisos</button>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="quick-actions">
            <h2 class="section-title">Acciones Rápidas</h2>
            <div class="actions-grid">
                <div class="action-card" onclick="window.location.href='gestion_usuarios.php'">
                    <div class="action-icon blue"><i class="fas fa-users-cog"></i></div> <!-- Icono Font Awesome -->
                    <div class="action-content">
                        <h4>Gestión de Usuarios</h4>
                        <p>Administrar usuarios del sistema</p>
                    </div>
                    <div class="action-arrow">→</div>
                </div>
                <div class="action-card" onclick="window.location.href='registros.php'">
                    <div class="action-icon green"><i class="fas fa-door-open"></i></div> <!-- Icono Font Awesome -->
                    <div class="action-content">
                        <h4>Registros de Entrada</h4>
                        <p>Ver accesos recientes</p>
                    </div>
                    <div class="action-arrow">→</div>
                </div>
                <div class="action-card" onclick="window.location.href='registros_vehiculos.php'">
                    <div class="action-icon purple"><i class="fas fa-car-side"></i></div> <!-- Icono Font Awesome -->
                    <div class="action-content">
                        <h4>Registros de Vehículos</h4>
                        <p>Gestionar vehículos registrados</p>
                    </div>
                    <div class="action-arrow">→</div>
                </div>
                <div class="action-card" onclick="window.location.href='reportes.php'">
                    <div class="action-icon orange"><i class="fas fa-file-pdf"></i></div> <!-- Icono Font Awesome -->
                    <div class="action-content">
                        <h4>Generar Reportes</h4>
                        <p>Crear reportes del sistema</p>
                    </div>
                    <div class="action-arrow">→</div>
                </div>
                <div class="action-card" onclick="window.location.href='permisos_especiales.php'">
                    <div class="action-icon pink"><i class="fas fa-key"></i></div> <!-- Icono Font Awesome -->
                    <div class="action-content">
                        <h4>Permisos Especiales</h4>
                        <p>Revisar solicitudes pendientes</p>
                    </div>
                    <div class="action-arrow">→</div>
                </div>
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
            
            // Encontrar el elemento correspondiente a dashboard
            const dashboardItem = document.querySelector('.menu-item[onclick*="dashboard.php"]');
            if (dashboardItem) {
                dashboardItem.classList.add('active');
            }
            
            // Inicializar funcionalidad del dashboard (si es necesario)
            // initDashboard(); // Asegúrate de que esta función exista en scripts.js si la llamas
        });
    </script>
</body>
</html>