<?php
// php/registros.php
session_start();
require_once '../includes/conexion.php';
require_once '../includes/functions.php';
verificar_sesion();

$menu_activo = generar_menu_activo('registros');

// Obtener datos reales de la base de datos
$accesos_hoy = contarAccesosHoy($pdo);
$usuarios_activos = contarUsuariosActivos($pdo);
$salidas_hoy = contarSalidasHoy($pdo);
$tiempo_promedio = calcularTiempoPromedio($pdo);

// Obtener filtros de la solicitud (GET)
$filtro_busqueda = $_GET['busqueda'] ?? '';
$filtro_estado = $_GET['estado'] ?? '';

// Preparar filtro para la función
$filtro = [];
if ($filtro_busqueda) $filtro['busqueda'] = $filtro_busqueda;
if ($filtro_estado) $filtro['estado'] = $filtro_estado;

// Obtener registros de acceso
$registros = obtenerRegistrosAcceso($pdo, null, null, $filtro);
$total_registros = count($registros);

// Determinar estado de cada registro para la tabla
$registros_tabla = [];
foreach ($registros as $r) {
    $nombre_completo = htmlspecialchars($r['nombre'] . ' ' . $r['apellido_paterno'] . ' ' . ($r['apellido_materno'] ?? ''));
    $tipo_usuario = htmlspecialchars($r['tipo_usuario']);
    $entrada = $r['entrada'] ? (new DateTime($r['entrada']))->format('d/m/Y, g:i:s a') : '-';
    $salida = $r['salida'] ? (new DateTime($r['salida']))->format('d/m/Y, g:i:s a') : '-';

    // Calcular duración si hay salida
    $duracion = '-';
    if ($r['entrada'] && $r['salida']) {
        $dt_entrada = new DateTime($r['entrada']);
        $dt_salida = new DateTime($r['salida']);
        $intervalo = $dt_entrada->diff($dt_salida);
        $duracion = sprintf("%dh %dm", $intervalo->h, $intervalo->i);
    } elseif ($r['entrada'] && !$r['salida']) {
        // Si no hay salida, calcular tiempo transcurrido desde la entrada
        $dt_entrada = new DateTime($r['entrada']);
        $ahora = new DateTime();
        $intervalo = $dt_entrada->diff($ahora);
        $duracion = sprintf("%dh %dm", $intervalo->h, $intervalo->i);
    }

    $estado = $r['salida'] ? 'Completado' : 'Activo';
    $registros_tabla[] = [
        'nombre' => $nombre_completo,
        'tipo' => $tipo_usuario,
        'entrada' => $entrada,
        'salida' => $salida,
        'duracion' => $duracion,
        'estado' => $estado
    ];
}

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Acceso - Registros de Entrada</title>
    <link rel="stylesheet" href="../css/styles.css">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Sidebar -->
    <?php include '../includes/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="main-content">
        <h1 class="page-title">Control de Acceso</h1>
        <p class="page-subtitle">Monitoreo y registro de entradas y salidas</p>

        <!-- Stats Cards -->
        <div class="stats-container">
            <div class="stat-card">
                <div style="display: flex; align-items: center;">
                    <!-- Icono: Chart Line (Accesos Hoy) -->
                    <div class="icon" style="color: #2196f3;"><i class="fas fa-chart-line"></i></div>
                    <div>
                        <h3>Accesos Hoy</h3>
                        <div class="number"><?php echo htmlspecialchars($accesos_hoy); ?></div>
                    </div>
                </div>
            </div>
            <div class="stat-card">
                <div style="display: flex; align-items: center;">
                    <!-- Icono: User Check (Usuarios Activos) -->
                    <div class="icon" style="color: #4caf50;"><i class="fas fa-user-check"></i></div>
                    <div>
                        <h3>Usuarios Activos</h3>
                        <div class="number"><?php echo htmlspecialchars($usuarios_activos); ?></div>
                    </div>
                </div>
            </div>
            <div class="stat-card">
                <div style="display: flex; align-items: center;">
                    <!-- Icono: Sign Out Alt (Salidas Hoy) -->
                    <div class="icon" style="color: #999;"><i class="fas fa-sign-out-alt"></i></div>
                    <div>
                        <h3>Salidas Hoy</h3>
                        <div class="number"><?php echo htmlspecialchars($salidas_hoy); ?></div>
                    </div>
                </div>
            </div>
            <div class="stat-card">
                <div style="display: flex; align-items: center;">
                    <!-- Icono: Clock (Tiempo Promedio) -->
                    <div class="icon" style="color: #ff9800;"><i class="fas fa-clock"></i></div>
                    <div>
                        <h3>Tiempo Promedio</h3>
                        <div class="number"><?php echo htmlspecialchars($tiempo_promedio); ?></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="action-buttons">
            <button class="btn btn-primary" onclick="window.location.href='autenticacion_biometrica.php'">
                <i class="fas fa-fingerprint"></i> <!-- Icono: Huella -->
                Acceso Biométrico
            </button>
            <button class="btn btn-success" onclick="window.location.href='autenticacion_biometrica.php?modo=qr'">
                <i class="fas fa-qrcode"></i> <!-- Icono: QR -->
                Escanear QR
            </button>
        </div>

        <!-- Tabs -->
        <div class="tabs">
            <div class="tab active" id="tab-registros">Registros de Acceso</div>
            <div class="tab" id="tab-manual">Registro Manual</div>
        </div>

        <!-- Records Section -->
        <div class="records-section" id="records-section">
            <!-- Filters and Search -->
            <div class="filters-container">
                <div class="filters-header">
                    <div class="filters-title">
                        <i class="fas fa-filter"></i> <!-- Icono: Filtro -->
                        Filtros y Búsqueda
                    </div>
                </div>
                <form method="GET">
                    <div class="filter-row">
                        <div class="filter-group">
                            <label class="filter-label">Buscar Usuario</label>
                            <input type="text" class="filter-input" name="busqueda" value="<?php echo htmlspecialchars($filtro_busqueda); ?>" placeholder="Buscar por nombre...">
                        </div>
                        <div class="filter-group">
                            <label class="filter-label">Estado</label>
                            <select class="filter-select" name="estado">
                                <option value="">Todos los estados</option>
                                <option value="Activo" <?php echo ($filtro_estado === 'Activo' ? 'selected' : ''); ?>>Activo</option>
                                <option value="Completado" <?php echo ($filtro_estado === 'Completado' ? 'selected' : ''); ?>>Completado</option>
                            </select>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary" style="margin-top: 15px;">Filtrar</button>
                    <a href="registros.php" class="btn btn-outline" style="margin-top: 15px;">Limpiar</a>
                </form>
            </div>

            <!-- Records Table -->
            <div class="table-container">
                <div class="table-header">
                    <div class="table-title">Registros de Acceso</div>
                    <div class="table-count"><?php echo $total_registros; ?> registros encontrados</div>
                </div>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Usuario</th>
                            <th>Tipo</th>
                            <th>Entrada</th>
                            <th>Salida</th>
                            <th>Duración</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($registros_tabla)): ?>
                            <?php foreach ($registros_tabla as $registro): ?>
                                <tr>
                                    <td class="user-name"><?php echo $registro['nombre']; ?></td>
                                    <td>
                                        <span class="type-badge" style="
                                            <?php 
                                            $color_map = [
                                                'Docente' => 'background: #e3f2fd; color: #1976d2;',
                                                'Alumno' => 'background: #e8f5e9; color: #388e3c;',
                                                'Administrativo' => 'background: #f3e5f5; color: #7b1fa2;',
                                                'visitante' => 'background: #fff3e0; color: #ff9800;'
                                            ];
                                            echo $color_map[$registro['tipo']] ?? 'background: #f5f5f5; color: #333;';
                                            ?>
                                        ">
                                            <?php if ($registro['tipo'] === 'Docente'): ?>
                                                <i class="fas fa-chalkboard-teacher"></i>
                                            <?php elseif ($registro['tipo'] === 'Alumno'): ?>
                                                <i class="fas fa-graduation-cap"></i>
                                            <?php elseif ($registro['tipo'] === 'Administrativo'): ?>
                                                <i class="fas fa-id-card"></i>
                                            <?php elseif ($registro['tipo'] === 'visitante'): ?>
                                                <i class="fas fa-user-friends"></i>
                                            <?php else: ?>
                                                <i class="fas fa-user"></i> <!-- Icono por defecto -->
                                            <?php endif; ?>
                                            <?php echo $registro['tipo']; ?>
                                        </span>
                                    </td>
                                    <td><?php echo $registro['entrada']; ?></td>
                                    <td><?php echo $registro['salida']; ?></td>
                                    <td><?php echo $registro['duracion']; ?></td>
                                    <td>
                                        <span class="status-badge" style="
                                            <?php 
                                            $estado_style = $registro['estado'] === 'Completado' ? 
                                                'background: #e8f5e9; color: #388e3c;' : 
                                                'background: #e3f2fd; color: #1976d2;';
                                            echo $estado_style;
                                            ?>
                                        ">
                                            <?php if ($registro['estado'] === 'Completado'): ?>
                                                <i class="fas fa-check-circle"></i>
                                            <?php else: ?>
                                                <i class="fas fa-clock"></i>
                                            <?php endif; ?>
                                            <?php echo $registro['estado']; ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" style="text-align: center;">No se encontraron registros.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Manual Register Section -->
        <div class="manual-register-section" id="manual-register-section" style="display: none;">
            <div class="manual-register-header">
                <i class="fas fa-plus-circle"></i> <!-- Icono: Plus Circle -->
                <div class="manual-register-title">Registro Manual de Acceso</div>
            </div>
            <div class="manual-register-subtitle">Registrar entrada o salida manualmente para situaciones especiales</div>
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Seleccionar Usuario</label>
                    <select class="form-select" id="manual-user-select">
                        <option value="">Seleccionar usuario...</option>
                        <!-- Opciones dinámicas aquí si se cargan desde DB -->
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Tipo de Registro</label>
                    <select class="form-select" id="manual-record-type">
                        <option value="entrada">Entrada</option>
                        <option value="salida">Salida</option>
                    </select>
                </div>
            </div>
            
            <button class="register-btn" id="manual-register-btn">
                <i class="fas fa-paper-plane"></i> <!-- Icono: Paper Plane -->
                Registrar Acción
            </button>
        </div>

        <!-- Active Users Section -->
        <div class="active-users-section" id="active-users-section" style="display: none;">
            <div class="active-users-header">
                <i class="fas fa-users"></i> <!-- Icono: Users -->
                <div class="active-users-title">Usuarios Activos - Registro de Salida Rápido</div>
            </div>
            <div class="active-users-subtitle">Usuarios que han ingresado pero no han registrado salida</div>
            
            <div class="users-grid" id="active-users-grid">
                <!-- Contenido dinámico aquí -->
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
            
            // Encontrar el elemento correspondiente a registros
            const registrosItem = document.querySelector('.menu-item[onclick*="registros.php"]');
            if (registrosItem) {
                registrosItem.classList.add('active');
            }
            
            // Inicializar funcionalidad de registros
            // initRegistrosEntrada(); // Asegúrate de que esta función exista en scripts.js si la llamas
        });

        // Manejo de pestañas (ejemplo básico)
        document.querySelectorAll('.tab').forEach(tab => {
            tab.addEventListener('click', function() {
                document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
                this.classList.add('active');
                const sectionId = this.id.replace('tab-', '');
                document.querySelectorAll('.records-section, .manual-register-section, .active-users-section').forEach(section => {
                    section.style.display = 'none';
                });
                if (sectionId === 'registros') {
                    document.getElementById('records-section').style.display = 'block';
                } else if (sectionId === 'manual') {
                    document.getElementById('manual-register-section').style.display = 'block';
                    // Aquí puedes cargar usuarios dinámicamente si es necesario
                }
            });
        });

        // Cargar usuarios activos (ejemplo básico, necesitaría AJAX)
        function loadActiveUsers() {
            const grid = document.getElementById('active-users-grid');
            grid.innerHTML = '<p>Cargando usuarios activos...</p>';
            // Simular carga
            setTimeout(() => {
                grid.innerHTML = `
                    <div class="user-card">
                        <div class="user-name">Usuario Ejemplo</div>
                        <div class="user-type">Tipo</div>
                        <div class="user-time">Entrada: Hace X minutos</div>
                        <button class="quick-action-btn"><i class="fas fa-sign-out-alt"></i></button>
                    </div>
                `;
            }, 500);
        }

        document.getElementById('tab-manual').addEventListener('click', function() {
            // Puedes cargar usuarios aquí si es necesario
            // loadUsersForManualRegister();
        });

        document.getElementById('tab-registros').addEventListener('click', function() {
            // Refrescar la tabla si es necesario (volver a cargar la página o hacer una petición AJAX)
        });

    </script>
</body>
</html>