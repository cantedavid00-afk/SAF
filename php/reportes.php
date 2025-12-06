<?php
session_start();
require_once '../includes/conexion.php';
require_once '../includes/functions.php'; // Incluye las funciones de reporte y PDF
verificar_sesion();

$menu_activo = generar_menu_activo('reportes');

$mensaje = '';
$reporte_horas = [];
$reporte_incompletos = [];
$mostrar_horas = false;
$mostrar_incompletos = false;

// Obtener datos del formulario
$fecha_inicio = $_POST['inicio'] ?? '';
$fecha_fin = $_POST['fin'] ?? '';
$filtro_tipo = $_POST['filtro_tipo'] ?? '';
$filtro_licenciatura = $_POST['filtro_licenciatura'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['generar_horas']) || isset($_POST['generar_pdf_horas'])) {
        if ($fecha_inicio && $fecha_fin) {
            $reporte_horas = obtenerReporteHorasTrabajadas($pdo, $fecha_inicio, $fecha_fin, $filtro_tipo, $filtro_licenciatura);
            $mostrar_horas = true;

            if (isset($_POST['generar_pdf_horas'])) {
                generarPDFHorasTrabajadas($reporte_horas, $fecha_inicio, $fecha_fin, $filtro_tipo, $filtro_licenciatura);
            }
        } else {
            $mensaje = 'Por favor, ingrese un rango de fechas válido.';
        }
    } elseif (isset($_POST['generar_incompletos']) || isset($_POST['generar_pdf_incompletos'])) {
        $reporte_incompletos = obtenerReporteRegistrosIncompletos($pdo);
        $mostrar_incompletos = true;

        if (isset($_POST['generar_pdf_incompletos'])) {
            generarPDFRegistrosIncompletos($reporte_incompletos);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Acceso - Generar Reportes</title>
    <link rel="stylesheet" href="../css/styles.css">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Sidebar -->
    <?php include '../includes/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="main-content">
        <h1 class="page-title"><i class="fas fa-chart-bar"></i> Generar Reportes</h1> <!-- Icono Font Awesome -->
        <p class="page-subtitle">Exportar información del sistema</p>

        <?php if ($mensaje): ?>
            <div class="error-message" style="color: var(--danger); background: #ffebee; padding: 10px; border-radius: 8px; margin-bottom: 20px; font-size: 14px;">
                <?= htmlspecialchars($mensaje) ?>
            </div>
        <?php endif; ?>

        <div class="report-section" style="background: white; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); padding: 20px; margin-bottom: 30px;">
            <h2 class="section-title" style="font-size: 20px; font-weight: 600; margin-bottom: 15px; display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-clock"></i> <!-- Icono Font Awesome -->
                Reporte de Horas Laboradas
            </h2>
            <form method="POST">
                <div class="form-row" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 15px;">
                    <div class="form-group">
                        <label class="form-label" style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 14px;">
                            <i class="fas fa-calendar-day"></i> Fecha Inicio <!-- Icono Font Awesome -->
                        </label>
                        <input type="date" class="form-input" name="inicio" value="<?= htmlspecialchars($fecha_inicio) ?>" required style="width: 100%; padding: 10px 15px; border: 1px solid #ddd; border-radius: 8px; font-size: 14px;">
                    </div>
                    <div class="form-group">
                        <label class="form-label" style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 14px;">
                            <i class="fas fa-calendar-day"></i> Fecha Fin <!-- Icono Font Awesome -->
                        </label>
                        <input type="date" class="form-input" name="fin" value="<?= htmlspecialchars($fecha_fin) ?>" required style="width: 100%; padding: 10px 15px; border: 1px solid #ddd; border-radius: 8px; font-size: 14px;">
                    </div>
                </div>
                <div class="form-row" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 15px;">
                    <div class="form-group">
                        <label class="form-label" style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 14px;">
                            <i class="fas fa-user-tag"></i> Tipo de Usuario <!-- Icono Font Awesome -->
                        </label>
                        <select class="form-select" name="filtro_tipo" style="width: 100%; padding: 10px 15px; border: 1px solid #ddd; border-radius: 8px; font-size: 14px; background: white; cursor: pointer;">
                            <option value="">Todos los tipos</option>
                            <option value="Administrativo" <?= $filtro_tipo === 'Administrativo' ? 'selected' : '' ?>>Administrativo</option>
                            <option value="Docente" <?= $filtro_tipo === 'Docente' ? 'selected' : '' ?>>Docente</option>
                            <option value="Alumno" <?= $filtro_tipo === 'Alumno' ? 'selected' : '' ?>>Alumno</option>
                            <option value="visitante" <?= $filtro_tipo === 'visitante' ? 'selected' : '' ?>>Visitante</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 14px;">
                            <i class="fas fa-graduation-cap"></i> Licenciatura <!-- Icono Font Awesome -->
                        </label>
                        <select class="form-select" name="filtro_licenciatura" style="width: 100%; padding: 10px 15px; border: 1px solid #ddd; border-radius: 8px; font-size: 14px; background: white; cursor: pointer;">
                            <option value="">Todas las licenciaturas</option>
                            <option value="Ingeniería en Computación" <?= $filtro_licenciatura === 'Ingeniería en Computación' ? 'selected' : '' ?>>Ingeniería en Computación</option>
                            <option value="Ingeniería en Sistemas Electrónicos" <?= $filtro_licenciatura === 'Ingeniería en Sistemas Electrónicos' ? 'selected' : '' ?>>Ingeniería en Sistemas Electrónicos</option>
                            <option value="Ingeniería Mecánica" <?= $filtro_licenciatura === 'Ingeniería Mecánica' ? 'selected' : '' ?>>Ingeniería Mecánica</option>
                            <option value="Ingeniería Química" <?= $filtro_licenciatura === 'Ingeniería Química' ? 'selected' : '' ?>>Ingeniería Química</option>
                            <option value="Inteligencia Artificial" <?= $filtro_licenciatura === 'Inteligencia Artificial' ? 'selected' : '' ?>>Inteligencia Artificial</option>
                            <option value="Matemáticas Aplicadas" <?= $filtro_licenciatura === 'Matemáticas Aplicadas' ? 'selected' : '' ?>>Matemáticas Aplicadas</option>
                            <option value="Química Industrial" <?= $filtro_licenciatura === 'Química Industrial' ? 'selected' : '' ?>>Química Industrial</option>
                        </select>
                    </div>
                </div>
                <div class="form-actions" style="display: flex; gap: 10px; flex-wrap: wrap;">
                    <button type="submit" name="generar_horas" class="btn btn-primary" style="background: var(--primary); color: white; padding: 10px 20px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: background 0.3s; display: flex; align-items: center; gap: 8px;">
                        <i class="fas fa-search"></i> <!-- Icono Font Awesome -->
                        Generar Reporte
                    </button>
                    
                    <?php if ($mostrar_horas && !empty($reporte_horas)): ?>
                        <button type="submit" name="generar_pdf_horas" class="btn btn-download" style="background: #d35400; color: white; padding: 10px 20px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: background 0.3s; display: flex; align-items: center; gap: 8px;">
                            <i class="fas fa-file-pdf"></i> <!-- Icono Font Awesome -->
                            Descargar PDF
                        </button>
                    <?php endif; ?>
                </div>
            </form>

            <?php if ($mostrar_horas): ?>
                <?php if (!empty($reporte_horas)): ?>
                    <div class="table-container" style="margin-top: 20px;">
                        <div class="table-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                            <h3 class="table-title">Resultados del Reporte</h3>
                            <div class="table-count"><?= count($reporte_horas) ?> registros</div>
                        </div>
                        <table class="data-table" style="width: 100%; border-collapse: collapse; margin-top: 10px;">
                            <thead>
                                <tr>
                                    <th style="padding: 12px 15px; text-align: left; border-bottom: 2px solid #eee; font-size: 14px; font-weight: 600; color: #333; background: #f8f9fa;">
                                        <i class="fas fa-hashtag"></i> ID <!-- Icono Font Awesome -->
                                    </th>
                                    <th style="padding: 12px 15px; text-align: left; border-bottom: 2px solid #eee; font-size: 14px; font-weight: 600; color: #333; background: #f8f9fa;">
                                        <i class="fas fa-user"></i> Nombre <!-- Icono Font Awesome -->
                                    </th>
                                    <th style="padding: 12px 15px; text-align: left; border-bottom: 2px solid #eee; font-size: 14px; font-weight: 600; color: #333; background: #f8f9fa;">
                                        <i class="fas fa-user-tag"></i> Tipo <!-- Icono Font Awesome -->
                                    </th>
                                    <th style="padding: 12px 15px; text-align: left; border-bottom: 2px solid #eee; font-size: 14px; font-weight: 600; color: #333; background: #f8f9fa;">
                                        <i class="fas fa-graduation-cap"></i> Licenciatura <!-- Icono Font Awesome -->
                                    </th>
                                    <th style="padding: 12px 15px; text-align: left; border-bottom: 2px solid #eee; font-size: 14px; font-weight: 600; color: #333; background: #f8f9fa;">
                                        <i class="fas fa-calendar"></i> Fecha <!-- Icono Font Awesome -->
                                    </th>
                                    <th style="padding: 12px 15px; text-align: left; border-bottom: 2px solid #eee; font-size: 14px; font-weight: 600; color: #333; background: #f8f9fa;">
                                        <i class="fas fa-clock"></i> Horas <!-- Icono Font Awesome -->
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($reporte_horas as $r): ?>
                                <tr>
                                    <!-- CORRECCIÓN: Uso seguro de ID -->
                                    <td style="padding: 12px 15px; text-align: left; border-bottom: 1px solid #eee;"><?= htmlspecialchars($r['ID_persona'] ?? $r['ID_usuario'] ?? $r['ID_visitante'] ?? 'N/A') ?></td>
                                    <td style="padding: 12px 15px; text-align: left; border-bottom: 1px solid #eee;"><?= htmlspecialchars($r['nombre'] . ' ' . $r['apellido_paterno'] . ' ' . ($r['apellido_materno'] ?? '')) ?></td>
                                    <td><span class="badge badge-secondary" style="background: #e0e0e0; color: #333; padding: 4px 8px; border-radius: 12px; font-size: 12px;"><?= htmlspecialchars($r['tipo_usuario']) ?></span></td>
                                    <!-- CORRECCIÓN: Columna Licenciatura condicional -->
                                    <td>
                                        <?php if ($r['tipo_usuario'] !== 'visitante'): ?>
                                            <span class="badge badge-info" style="background: #e3f2fd; color: #1976d2; padding: 4px 8px; border-radius: 12px; font-size: 12px;">
                                                <?= htmlspecialchars($r['licenciatura'] ?? 'N/A') ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="badge badge-secondary" style="background: #ccc; color: #333; padding: 4px 8px; border-radius: 12px; font-size: 12px;">No aplica</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="padding: 12px 15px; text-align: left; border-bottom: 1px solid #eee;"><?= htmlspecialchars($r['fecha']) ?></td>
                                    <td style="padding: 12px 15px; text-align: left; border-bottom: 1px solid #eee;"><?= number_format($r['horas'], 2) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty-state" style="text-align: center; padding: 40px 20px; color: #666;">
                        <i class="fas fa-inbox" style="font-size: 48px; margin-bottom: 10px;"></i> <!-- Icono Font Awesome -->
                        <p>No se encontraron registros para los criterios seleccionados.</p>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>

        <!-- Reporte de Registros Incompletos -->
        <div class="report-section" style="background: white; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); padding: 20px;">
            <h2 class="section-title" style="font-size: 20px; font-weight: 600; margin-bottom: 15px; display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-exclamation-triangle"></i> <!-- Icono Font Awesome -->
                Reporte de Registros Incompletos
            </h2>
            <form method="POST" style="margin-bottom: 15px;">
                <button type="submit" name="generar_incompletos" class="btn btn-warning" style="background: var(--warning); color: white; padding: 10px 20px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: background 0.3s; display: flex; align-items: center; gap: 8px;">
                    <i class="fas fa-sync-alt"></i> <!-- Icono Font Awesome -->
                    Generar Reporte
                </button>
                <?php if ($mostrar_incompletos && !empty($reporte_incompletos)): ?>
                    <button type="submit" name="generar_pdf_incompletos" class="btn btn-download" style="background: #d35400; color: white; padding: 10px 20px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: background 0.3s; display: flex; align-items: center; gap: 8px; margin-left: 10px;">
                        <i class="fas fa-file-pdf"></i> <!-- Icono Font Awesome -->
                        Descargar PDF
                    </button>
                <?php endif; ?>
            </form>

            <?php if ($mostrar_incompletos): ?>
                <?php if (!empty($reporte_incompletos)): ?>
                    <div class="table-container">
                        <table class="data-table" style="width: 100%; border-collapse: collapse;">
                            <thead>
                                <tr>
                                    <th style="padding: 12px 15px; text-align: left; border-bottom: 2px solid #eee; font-size: 14px; font-weight: 600; color: #333; background: #f8f9fa;">
                                        <i class="fas fa-hashtag"></i> ID <!-- Icono Font Awesome -->
                                    </th>
                                    <th style="padding: 12px 15px; text-align: left; border-bottom: 2px solid #eee; font-size: 14px; font-weight: 600; color: #333; background: #f8f9fa;">
                                        <i class="fas fa-user"></i> Nombre <!-- Icono Font Awesome -->
                                    </th>
                                    <th style="padding: 12px 15px; text-align: left; border-bottom: 2px solid #eee; font-size: 14px; font-weight: 600; color: #333; background: #f8f9fa;">
                                        <i class="fas fa-sign-in-alt"></i> Entrada <!-- Icono Font Awesome -->
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($reporte_incompletos as $r): ?>
                                <tr>
                                    <!-- CORRECCIÓN: Uso seguro de ID -->
                                    <td style="padding: 12px 15px; text-align: left; border-bottom: 1px solid #eee;"><?= htmlspecialchars($r['ID_persona'] ?? $r['ID_usuario'] ?? $r['ID_visitante'] ?? 'N/A') ?></td>
                                    <td style="padding: 12px 15px; text-align: left; border-bottom: 1px solid #eee;"><?= htmlspecialchars($r['nombre'] . ' ' . $r['apellido_paterno'] . ' ' . ($r['apellido_materno'] ?? '')) ?></td>
                                    <td style="padding: 12px 15px; text-align: left; border-bottom: 1px solid #eee;"><?= htmlspecialchars($r['entrada']) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty-state" style="text-align: center; padding: 40px 20px; color: #666;">
                        <i class="fas fa-check-circle" style="font-size: 48px; margin-bottom: 10px; color: #2ecc71;"></i> <!-- Icono Font Awesome -->
                        <p>No hay registros incompletos en este momento.</p>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <script src="../js/scripts.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Actualizar clase activa en el menú
            document.querySelectorAll('.menu-item').forEach(item => {
                item.classList.remove('active');
            });

            // Encontrar el elemento correspondiente a reportes
            const reportesItem = document.querySelector('.menu-item[onclick*="reportes.php"]');
            if (reportesItem) {
                reportesItem.classList.add('active');
            }
        });
    </script>
</body>
</html>