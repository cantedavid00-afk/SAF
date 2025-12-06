<?php
session_start();
require_once '../includes/functions.php';
verificar_sesion();

$menu_activo = generar_menu_activo('mi_perfil');
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Acceso - Mi Perfil</title>
    <link rel="stylesheet" href="../css/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Sidebar -->
    <?php include '../includes/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="main-content">
        <h1 class="page-title">Mi Perfil</h1>
        <p class="page-subtitle">Visualiza y edita tu información personal</p>

        <!-- Action Buttons -->
        <div class="action-buttons" id="action-buttons">
            <button class="btn btn-maroon" id="btn-editar-perfil">
                <i>✏️</i> Editar Perfil
            </button>
        </div>

        <!-- Personal Information Section -->
        <div class="profile-section" id="profile-section">
            <div class="section-header">
                <i>👤</i>
                <div class="section-title">Información Personal</div>
            </div>
            <div class="section-subtitle">Tu información personal registrada en el sistema</div>
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Nombre</label>
                    <input type="text" class="form-input readonly" value="Admin" readonly>
                </div>
                <div class="form-group">
                    <label class="form-label">Apellido Paterno</label>
                    <input type="text" class="form-input readonly" value="Sistema" readonly>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Apellido Materno</label>
                    <input type="text" class="form-input readonly" value="No especificado" readonly>
                </div>
                <div class="form-group">
                    <label class="form-label">Correo Electrónico</label>
                    <input type="email" class="form-input readonly" value="No especificado" readonly>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Teléfono</label>
                    <input type="text" class="form-input readonly" value="No especificado" readonly>
                </div>
                <div class="form-group">
                    <label class="form-label">Matrícula</label>
                    <input type="text" class="form-input readonly" value="No especificado" readonly>
                </div>
            </div>
        </div>

        <!-- System Information Section -->
        <div class="profile-section">
            <div class="section-header">
                <i>📋</i>
                <div class="section-title">Información del Sistema</div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Tipo de Usuario</label>
                    <input type="text" class="form-input readonly" value="Administrador" readonly>
                </div>
                <div class="form-group">
                    <label class="form-label">Fecha de Registro</label>
                    <input type="text" class="form-input readonly" value="No disponible" readonly>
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
            
            // Encontrar el elemento correspondiente a mi perfil
            const perfilItem = document.querySelector('.menu-item[onclick*="mi_perfil.php"]');
            if (perfilItem) {
                perfilItem.classList.add('active');
            }
            
            // Inicializar funcionalidad de mi perfil
            initMiPerfil();
        });
    </script>
</body>
</html>