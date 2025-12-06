// js/scripts.js

// Funcionalidad de cierre de sesión
document.addEventListener('DOMContentLoaded', function() {
    const logoutBtn = document.getElementById('btn-logout');
    if (logoutBtn) {
        logoutBtn.addEventListener('click', function() {
            if (confirm('¿Estás seguro de que deseas cerrar sesión?')) {
                alert('Sesión cerrada exitosamente');
                window.location.href = 'index.php';
            }
        });
    }

    // Simular interacción con el menú
    const menuItems = document.querySelectorAll('.menu-item');
    menuItems.forEach(item => {
        item.addEventListener('click', function() {
            menuItems.forEach(i => i.classList.remove('active'));
            this.classList.add('active');
        });
    });
});

// Funcionalidad específica para registros de entrada
function initRegistrosEntrada() {
    // Simular interacción con las pestañas
    const tabRegistros = document.getElementById('tab-registros');
    const tabManual = document.getElementById('tab-manual');
    const recordsSection = document.getElementById('records-section');
    const manualRegisterSection = document.getElementById('manual-register-section');
    const activeUsersSection = document.getElementById('active-users-section');

    if (tabRegistros) {
        tabRegistros.addEventListener('click', function() {
            tabRegistros.classList.add('active');
            tabManual.classList.remove('active');
            recordsSection.style.display = 'block';
            manualRegisterSection.style.display = 'none';
            activeUsersSection.style.display = 'none';
        });
    }

    if (tabManual) {
        tabManual.addEventListener('click', function() {
            tabManual.classList.add('active');
            tabRegistros.classList.remove('active');
            recordsSection.style.display = 'none';
            manualRegisterSection.style.display = 'block';
            activeUsersSection.style.display = 'block';
        });
    }

    // Simular interacción con los botones de acción rápida
    const quickActionBtns = document.querySelectorAll('.quick-action-btn');
    quickActionBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            alert('Registrando salida para este usuario...');
        });
    });
}

// Funcionalidad específica para registros de vehículos
function initRegistrosVehiculos() {
    const btnRegistrarVehiculo = document.getElementById('btn-registrar-vehiculo');
    const modalOverlay = document.getElementById('modal-overlay');
    const modalClose = document.getElementById('modal-close');
    const btnCancel = document.getElementById('btn-cancel');
    const btnRegister = document.getElementById('btn-register');
    const editBtns = document.querySelectorAll('.edit-btn');
    const deleteBtns = document.querySelectorAll('.delete-btn');

    if (btnRegistrarVehiculo) {
        btnRegistrarVehiculo.addEventListener('click', function() {
            modalOverlay.style.display = 'flex';
        });
    }

    if (modalClose) {
        modalClose.addEventListener('click', function() {
            modalOverlay.style.display = 'none';
        });
    }

    if (btnCancel) {
        btnCancel.addEventListener('click', function() {
            modalOverlay.style.display = 'none';
        });
    }

    if (btnRegister) {
        btnRegister.addEventListener('click', function() {
            alert('Vehículo registrado exitosamente!');
            modalOverlay.style.display = 'none';
        });
    }

    editBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            alert('Editando vehículo...');
        });
    });

    deleteBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            if (confirm('¿Estás seguro de que deseas eliminar este vehículo?')) {
                alert('Vehículo eliminado!');
            }
        });
    });
}

// Funcionalidad específica para permisos especiales
function initPermisosEspeciales() {
    const viewBtns = document.querySelectorAll('.view-btn');
    viewBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            alert('Visualizando detalles de la solicitud...');
        });
    });
}

// Funcionalidad específica para mi perfil
function initMiPerfil() {
    const btnEditarPerfil = document.getElementById('btn-editar-perfil');
    const profileSection = document.getElementById('profile-section');
    const actionButtons = document.getElementById('action-buttons');

    if (btnEditarPerfil) {
        btnEditarPerfil.addEventListener('click', function() {
            // Cambiar botón a guardar/cancelar (con iconos Font Awesome)
            actionButtons.innerHTML = `
                <button class="btn btn-maroon" id="btn-guardar-perfil">
                    <i class="fas fa-save"></i> <!-- Icono Font Awesome -->
                    Guardar
                </button>
                <button class="btn btn-outline" id="btn-cancelar-perfil">
                    <i class="fas fa-times"></i> <!-- Icono Font Awesome -->
                    Cancelar
                </button>
            `;

            // Hacer campos editables
            const inputs = profileSection.querySelectorAll('.form-input.readonly');
            inputs.forEach(input => {
                input.classList.remove('readonly');
                input.classList.add('editable');
                input.removeAttribute('readonly');
            });

            // Actualizar subtítulo
            const subtitle = profileSection.querySelector('.section-subtitle');
            subtitle.textContent = 'Modifica tu información personal. Necesitarás confirmar con tu contraseña.';

            // Añadir listeners a los nuevos botones
            document.getElementById('btn-guardar-perfil').addEventListener('click', function() {
                alert('Cambios guardados exitosamente!');
                location.reload(); // Recargar para mostrar vista original
            });

            document.getElementById('btn-cancelar-perfil').addEventListener('click', function() {
                location.reload(); // Recargar para mostrar vista original
            });
        });
    }
}