<?php
// includes/sidebar.php - Sidebar reutilizable para todas las páginas
?>
<div class="sidebar">
    <div class="sidebar-header">
        <i class="fas fa-lock"></i> <!-- fas fa-lock -->
        <div>
            <h3>Sistema de Acceso</h3>
            <p>Panel Administrativo</p>
        </div>
    </div>

    <div class="sidebar-menu">
        <div class="menu-item" onclick="window.location.href='dashboard.php'">
            <i class="fas fa-tachometer-alt" style="color: #2196f3;"></i> <!-- azul claro -->
            <span>Dashboard</span>
        </div>
        <div class="menu-item" onclick="window.location.href='gestion_usuarios.php'">
            <i class="fas fa-users-cog" style="color: #4caf50;"></i> <!-- verde -->
            <span>Gestión de Usuarios</span>
        </div>
        <div class="menu-item" onclick="window.location.href='registros.php'">
            <i class="fas fa-door-open" style="color: #9c27b0;"></i> <!-- morado -->
            <span>Registros de Entrada</span>
        </div>
        <div class="menu-item" onclick="window.location.href='registros_vehiculos.php'">
            <i class="fas fa-car" style="color: #e91e63;"></i> <!-- rosa fuerte -->
            <span>Registros de Vehículos</span>
        </div>
        <div class="menu-item" onclick="window.location.href='permisos_especiales.php'">
            <i class="fas fa-shield-alt" style="color: #ff9800;"></i> <!-- naranja -->
            <span>Permisos Especiales</span>
        </div>
                <div class="menu-item" onclick="window.location.href='reportes.php'">
            <i class="fas fa-file-alt" style="color: #ff9800;"></i> <!-- naranja -->
            <span>Generar Reportes</span>
        </div>
        <div class="menu-item" onclick="window.location.href='mi_perfil.php'">
            <i class="fas fa-user-circle" style="color: #7b1fa2;"></i> <!-- morado primario -->
            <span>Mi Perfil</span>
        </div>
    </div>

    <div class="sidebar-footer">
        <div class="user-info">
            <div class="user-name">Admin Sistema</div>
            <div class="user-role">Administrador</div>
        </div>
        <button class="logout-btn" id="btn-logout">
            <i class="fas fa-sign-out-alt" style="color: white;"></i> Cerrar Sesión
        </button>
    </div>
</div>