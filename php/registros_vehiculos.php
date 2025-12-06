<?php
// php/registros_vehiculos.php
session_start();
require_once '../includes/conexion.php';
require_once '../includes/functions.php'; // Asegúrate de que contenga las funciones nuevas
verificar_sesion(); // Asumiendo que esta función existe y redirige si no hay sesión

$menu_activo = generar_menu_activo('registros_vehiculos');

// Obtener datos reales de la base de datos
$total_vehiculos = contarTotalVehiculos($pdo);
$autos = contarVehiculosPorTipo($pdo, 'Automóvil');
$motos = contarVehiculosPorTipo($pdo, 'Motocicleta');
$camionetas = contarVehiculosPorTipo($pdo, 'Camioneta');
$lista_vehiculos = obtenerVehiculos($pdo);

// Manejo de mensajes (opcional, si provienen de otro script vía GET o SESSION)
$mensaje = $_GET['mensaje'] ?? $_SESSION['flash'] ?? '';
$error = $_GET['error'] ?? '';

// Limpiar mensajes de sesión después de mostrarlos (opcional)
unset($_SESSION['flash']);

// Procesar formulario de nuevo vehículo si se envía
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'agregar_vehiculo') {
    $datos_vehiculo = [
        'id_usuario' => $_POST['propietario_id'] ?? null, // Cambiado de 'propietario_id' a 'id_usuario'
        'matricula' => trim($_POST['matricula'] ?? ''),
        'tipo' => trim($_POST['tipo'] ?? '')
    ];

    // Validaciones simples (puedes mejorarlas)
    $errores = [];
    if (empty($datos_vehiculo['id_usuario'])) $errores[] = "Propietario es requerido.";
    if (empty($datos_vehiculo['matricula'])) $errores[] = "Matrícula es requerida.";
    if (empty($datos_vehiculo['tipo'])) $errores[] = "Tipo de vehículo es requerido.";

    // Validar duplicado de matrícula
    if (empty($errores)) {
        $stmt_check_dup = $pdo->prepare("SELECT COUNT(*) FROM Vehiculo WHERE matricula = ?");
        $stmt_check_dup->execute([$datos_vehiculo['matricula']]);
        if ($stmt_check_dup->fetchColumn() > 0) {
            $errores[] = "Ya existe un vehículo con esa matrícula.";
        }
    }

    if (empty($errores)) {
        // Intentar agregar el vehículo
        $ok = agregarVehiculo($pdo, $datos_vehiculo);
        if ($ok) {
            $_SESSION['flash'] = "Vehículo registrado exitosamente.";
            // Recargar la página para mostrar el nuevo vehículo y limpiar el formulario POST
            header("Location: " . $_SERVER['PHP_SELF']);
            exit();
        } else {
            $error = "No se pudo registrar el vehículo. Inténtalo de nuevo.";
        }
    } else {
        $error = implode(" ", $errores);
    }
}

// Procesar eliminación de vehículo si se envía
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'eliminar_vehiculo') {
    $id_vehiculo = $_POST['id'] ?? null;

    if ($id_vehiculo) {
        $ok = eliminarVehiculo($pdo, $id_vehiculo);
        if ($ok) {
            $_SESSION['flash'] = "Vehículo eliminado exitosamente.";
        } else {
            $error = "No se pudo eliminar el vehículo. Puede que esté asociado a registros.";
        }
    } else {
        $error = "ID de vehículo no proporcionado.";
    }
    // Recargar la página para reflejar cambios
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Acceso - Registros de Vehículos</title>
    <link rel="stylesheet" href="../css/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Sidebar -->
    <?php include '../includes/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="main-content">
        <h1 class="page-title">Registros de Vehículos</h1>
        <p class="page-subtitle">Gestionar vehículos registrados en el sistema</p>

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
                    <div class="icon" style="color: #2196f3;"><i class="fas fa-car"></i></div> <!-- Icono Font Awesome -->
                    <div>
                        <h3>Total Vehículos</h3>
                        <div class="number"><?php echo htmlspecialchars($total_vehiculos); ?></div>
                    </div>
                </div>
            </div>
            <div class="stat-card">
                <div style="display: flex; align-items: center;">
                    <div class="icon" style="color: #4caf50;"><i class="fas fa-car"></i></div> <!-- Icono Font Awesome -->
                    <div>
                        <h3>Automóviles</h3>
                        <div class="number"><?php echo htmlspecialchars($autos); ?></div>
                    </div>
                </div>
            </div>
            <div class="stat-card">
                <div style="display: flex; align-items: center;">
                    <div class="icon" style="color: #999;"><i class="fas fa-motorcycle"></i></div> <!-- Icono Font Awesome -->
                    <div>
                        <h3>Motocicletas</h3>
                        <div class="number"><?php echo htmlspecialchars($motos); ?></div>
                    </div>
                </div>
            </div>
            <div class="stat-card">
                <div style="display: flex; align-items: center;">
                    <div class="icon" style="color: #ff9800;"><i class="fas fa-truck"></i></div> <!-- Icono Font Awesome -->
                    <div>
                        <h3>Camionetas</h3>
                        <div class="number"><?php echo htmlspecialchars($camionetas); ?></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="action-buttons">
            <button class="btn btn-maroon" id="btn-registrar-vehiculo">
                <i class="fas fa-plus-circle"></i> <!-- Icono Font Awesome -->
                Registrar Vehículo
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
            <div class="filter-row">
                <div class="filter-group">
                    <label class="filter-label">Buscar Vehículo</label>
                    <input type="text" class="filter-input" placeholder="Buscar por matrícula o propietario...">
                </div>
                <div class="filter-group">
                    <label class="filter-label">Tipo de Vehículo</label>
                    <select class="filter-select">
                        <option value="">Todos los tipos</option>
                        <option value="Automóvil">Automóvil</option>
                        <option value="Motocicleta">Motocicleta</option>
                        <option value="Camioneta">Camioneta</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Vehicles Table -->
        <div class="table-container">
            <div class="table-header">
                <div class="table-title">Lista de Vehículos</div>
                <div class="table-count"><?php echo count($lista_vehiculos); ?> vehículos encontrados</div>
            </div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Matrícula</th>
                        <th>Tipo</th>
                        <th>Propietario</th>
                        <th>Tipo de Usuario</th>
                        <th>Fecha Registro</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($lista_vehiculos as $v): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($v['matricula']); ?></td>
                        <td>
                            <span class="type-badge" style="
                                <?php 
                                $tipo_color = [
                                    'Automóvil' => 'background: #e3f2fd; color: #1976d2;',
                                    'Motocicleta' => 'background: #e8f5e9; color: #388e3c;',
                                    'Camioneta' => 'background: #f3e5f5; color: #7b1fa2;'
                                ];
                                echo $tipo_color[$v['tipo']] ?? 'background: #f5f5f5; color: #333;';
                                ?>
                            ">
                                <?php if ($v['tipo'] === 'Automóvil'): ?>
                                    <i class="fas fa-car"></i>
                                <?php elseif ($v['tipo'] === 'Motocicleta'): ?>
                                    <i class="fas fa-motorcycle"></i>
                                <?php elseif ($v['tipo'] === 'Camioneta'): ?>
                                    <i class="fas fa-truck"></i>
                                <?php else: ?>
                                    <i class="fas fa-car"></i> <!-- Icono por defecto -->
                                <?php endif; ?>
                                <?php echo htmlspecialchars($v['tipo']); ?>
                            </span>
                        </td>
                        <td class="user-name"><?php echo htmlspecialchars($v['propietario_nombre_completo']); ?></td>
                        <td><span class="type-badge" style="background: #e3f2fd; color: #1976d2;"><?php echo htmlspecialchars($v['tipo_usuario']); ?></span></td>
                        <td><?php echo htmlspecialchars(date('d/m/Y', strtotime($v['fecha_registro']))); ?></td>
                        <td class="action-cell">
                            <button class="action-btn edit-btn">
                                <i class="fas fa-edit"></i> <!-- Icono Font Awesome -->
                            </button>
                            <!-- Formulario para eliminar -->
                            <form method="POST" style="display:inline;" onsubmit="return confirm('¿Estás seguro de eliminar el vehículo con matrícula <?php echo addslashes(htmlspecialchars($v['matricula'])); ?>?');">
                                <input type="hidden" name="accion" value="eliminar_vehiculo">
                                <input type="hidden" name="id" value="<?php echo $v['ID_vehiculo']; ?>">
                                <button type="submit" class="action-btn delete-btn">
                                    <i class="fas fa-trash-alt"></i> <!-- Icono Font Awesome -->
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($lista_vehiculos)): ?>
                        <tr>
                            <td colspan="6" style="text-align: center;">No se encontraron vehículos registrados.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal for Registering New Vehicle -->
    <div class="modal-overlay" id="modal-overlay" style="display: none;">
        <div class="modal">
            <div class="modal-header">
                <div class="modal-title">
                    <i class="fas fa-car"></i> <!-- Icono Font Awesome -->
                    Registrar Nuevo Vehículo
                </div>
                <button class="modal-close" id="modal-close">&times;</button>
            </div>
            <div class="modal-body">
                <p>Completa la información para registrar un nuevo vehículo.</p>
                <form id="form-registro-vehiculo" method="POST">
                    <input type="hidden" name="accion" value="agregar_vehiculo"> <!-- Campo oculto para identificar la acción -->
                    <div class="form-group">
                        <label class="form-label">Propietario *</label>
                        <select class="form-select" name="propietario_id" required>
                            <option value="">Seleccionar propietario...</option>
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
                        <label class="form-label">Matrícula *</label>
                        <input type="text" class="form-input" name="matricula" placeholder="ABC-123-XYZ" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Tipo de Vehículo *</label>
                        <select class="form-select" name="tipo" required>
                            <option value="">Seleccionar tipo...</option>
                            <option value="Automóvil">Automóvil</option>
                            <option value="Motocicleta">Motocicleta</option>
                            <option value="Camioneta">Camioneta</option>
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline" id="btn-cancelar-modal">Cancelar</button>
                <button class="btn btn-register" id="btn-guardar-vehiculo">Registrar Vehículo</button>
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

            // Encontrar el elemento correspondiente a registros de vehículos
            const vehiculosItem = document.querySelector('.menu-item[onclick*="registros_vehiculos.php"]');
            if (vehiculosItem) {
                vehiculosItem.classList.add('active');
            }

            // Inicializar funcionalidad de registros de vehículos (si es necesario)
            // initRegistrosVehiculos(); // Asegúrate de que esta función exista en scripts.js si la llamas

            // --- Lógica específica para el modal de registro ---
            const btnRegistrarVehiculo = document.getElementById('btn-registrar-vehiculo');
            const modalOverlay = document.getElementById('modal-overlay');
            const modalClose = document.getElementById('modal-close');
            const btnCancel = document.getElementById('btn-cancelar-modal');
            const btnRegister = document.getElementById('btn-guardar-vehiculo');
            const formRegistro = document.getElementById('form-registro-vehiculo');

            // Abrir modal
            btnRegistrarVehiculo.addEventListener('click', function() {
                modalOverlay.style.display = 'flex';
            });

            // Cerrar modal (botón X)
            modalClose.addEventListener('click', function() {
                modalOverlay.style.display = 'none';
            });

            // Cerrar modal (botón Cancelar)
            btnCancel.addEventListener('click', function() {
                modalOverlay.style.display = 'none';
            });

            // Cerrar modal al hacer clic fuera del contenido
            modalOverlay.addEventListener('click', function(e) {
                if (e.target === modalOverlay) {
                    modalOverlay.style.display = 'none';
                }
            });

            // Enviar formulario al hacer clic en "Registrar Vehículo"
            btnRegister.addEventListener('click', function() {
                formRegistro.submit(); // Esto enviará el formulario POST a este mismo archivo PHP
            });

        });

    </script>
</body>
</html>