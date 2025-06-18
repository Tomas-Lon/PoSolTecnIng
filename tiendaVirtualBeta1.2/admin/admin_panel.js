const mainContent = document.getElementById('main-content');
const menuLinks = document.querySelectorAll('.menu-link');

// Función para cargar un panel
function cargarPanel(panel, btn) {
    if (!panel) return;
    mainContent.innerHTML = '<div style="color:#2980b9; font-weight:bold; margin:30px 0;">Cargando...</div>';
    fetch(panel)
        .then(r => {
            if (!r.ok) throw new Error('No se pudo cargar el panel');
            return r.text();
        })
        .then(html => {
            mainContent.innerHTML = html;
            localStorage.setItem('adminPanelActivo', panel);
            if (panel === 'gestion_facturas.php') {
                asignarEventosStatus();
            }
            if (panel === 'admin_personas.php') {
                asignarEventosEditarPersona();
                asignarEventosDetallePersona();
            }
        })
        .catch(() => {
            mainContent.innerHTML = '<div style="color:#e74c3c; font-weight:bold; margin:30px 0;">Error al cargar el panel.</div>';
        });
    menuLinks.forEach(b => b.classList.remove('active'));
    if (btn) btn.classList.add('active');
}

// Asignar eventos a los botones del menú
menuLinks.forEach(btn => {
    btn.addEventListener('click', function() {
        const panel = this.getAttribute('data-panel');
        cargarPanel(panel, this);
    });
});

// Cargar el panel activo al recargar la página (opcional)
document.addEventListener('DOMContentLoaded', () => {
    const panelGuardado = localStorage.getItem('adminPanelActivo');
    if (panelGuardado) {
        const btn = Array.from(menuLinks).find(b => b.getAttribute('data-panel') === panelGuardado);
        if (btn) {
            cargarPanel(panelGuardado, btn);
        }
    }
});


// --------- Gestión de facturas (estatus) ---------
function asignarEventosStatus() {
    document.querySelectorAll('.form-status').forEach(form => {
        if (form.dataset.listenerAttached) return;
        form.dataset.listenerAttached = "1";
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            const id = this.getAttribute('data-id');
            const status = this.querySelector('select[name="status"]').value;
            const btn = this.querySelector('button[type="submit"]');
            btn.disabled = true;
            fetch('cambiar_status_factura.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: `id=${encodeURIComponent(id)}&status=${encodeURIComponent(status)}`
            })
            .then(r => r.json())
            .then(res => {
                btn.disabled = false;
                if (res.ok) {
                    fetch('gestion_facturas.php')
                        .then(r => r.text())
                        .then(html => {
                            const temp = document.createElement('div');
                            temp.innerHTML = html;
                            const nuevaTabla = temp.querySelector('table');
                            if (nuevaTabla) {
                                document.querySelector('table').replaceWith(nuevaTabla);
                                asignarEventosStatus();
                            } else {
                                location.reload();
                            }
                        });
                } else {
                    alert('No se pudo actualizar el status');
                }
            })
            .catch(() => {
                btn.disabled = false;
                alert('Error de red');
            });
        });
    });
}

// --------- Gestión de personas: Editar ---------
function asignarEventosEditarPersona() {
    document.querySelectorAll('.edit-persona').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const doc = this.getAttribute('data-doc');
            fetch('editar_persona.php?documento=' + encodeURIComponent(doc))
                .then(r => r.text())
                .then(html => {
                    document.getElementById('edit-form-area').innerHTML = html;
                    window.scrollTo({top: document.getElementById('edit-form-area').offsetTop - 40, behavior: 'smooth'});
                });
        });
    });
}

// --------- Gestión de personas: Detalle ---------
function asignarEventosDetallePersona() {
    document.querySelectorAll('.fila-persona').forEach(fila => {
        fila.addEventListener('click', function(e) {
            if (e.target.closest('.personas-actions')) return;
            const doc = this.getAttribute('data-doc');
            fetch('detalle_persona.php?documento=' + encodeURIComponent(doc))
                .then(r => r.text())
                .then(html => {
                    document.getElementById('detalle-persona-area').innerHTML = html;
                    window.scrollTo({top: document.getElementById('detalle-persona-area').offsetTop - 40, behavior: 'smooth'});
                    asignarEventosDetalleBotones();
                });
        });
    });
}

// --------- Funciones para direcciones en edición de persona ---------
function agregarDireccionCampo() {
    const cont = document.getElementById('direcciones-list');
    if (!cont) return;
    const div = document.createElement('div');
    div.className = 'direccion-item';
    div.style.marginBottom = '6px';
    div.innerHTML = `<input type="text" name="direcciones_nuevas[]" style="width:80%;" placeholder="Nueva dirección">
        <button type="button" onclick="this.parentNode.remove()" style="color:#e74c3c;">Eliminar</button>`;
    cont.appendChild(div);
}

function eliminarDireccion(btn, id) {
    if (confirm('¿Eliminar esta dirección?')) {
        let input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'direcciones_eliminar[]';
        input.value = id;
        btn.parentNode.appendChild(input);
        btn.parentNode.style.display = 'none';
    }
}

function guardarEdicionPersona(form) {
    const formData = new FormData(form);
    fetch('editar_persona.php', {
        method: 'POST',
        body: formData
    })
    .then(r => r.text())
    .then(html => {
        document.getElementById('edit-form-area').innerHTML = html;
        // Recargar la tabla de personas después de editar
        fetch('admin_personas.php')
            .then(r => r.text())
            .then(html => {
                const temp = document.createElement('div');
                temp.innerHTML = html;
                const nuevaTabla = temp.querySelector('table');
                if (nuevaTabla) {
                    document.querySelector('.personas-table').replaceWith(nuevaTabla);
                    if (typeof asignarEventosEditarPersona === 'function') {
                        asignarEventosEditarPersona();
                    }
                    if (typeof asignarEventosDetallePersona === 'function') {
                        asignarEventosDetallePersona();
                    }
                }
            });
    });
    return false;
}

// --------- Gestión de personas: Detalle botones ---------
function asignarEventosDetalleBotones() {
    const btnEditar = document.querySelector('.btn-editar-detalle');
    if (btnEditar) {
        btnEditar.onclick = function() {
            const doc = this.getAttribute('data-doc');
            fetch('editar_persona.php?documento=' + encodeURIComponent(doc))
                .then(r => r.text())
                .then(html => {
                    document.getElementById('edit-form-area').innerHTML = html;
                    window.scrollTo({top: document.getElementById('edit-form-area').offsetTop - 40, behavior: 'smooth'});
                });
        };
    }
    const btnEliminar = document.querySelector('.btn-eliminar-detalle');
    if (btnEliminar) {
        btnEliminar.onclick = function() {
            const doc = this.getAttribute('data-doc');
            if (confirm('¿Seguro que deseas eliminar esta persona?')) {
                fetch('eliminar_persona.php?documento=' + encodeURIComponent(doc))
                    .then(r => r.text())
                    .then(html => {
                        // Recargar la tabla de personas
                        fetch('admin_personas.php')
                            .then(r => r.text())
                            .then(html => {
                                const temp = document.createElement('div');
                                temp.innerHTML = html;
                                const nuevaTabla = temp.querySelector('table');
                                if (nuevaTabla) {
                                    document.querySelector('.personas-table').replaceWith(nuevaTabla);
                                    if (typeof asignarEventosEditarPersona === 'function') {
                                        asignarEventosEditarPersona();
                                    }
                                    if (typeof asignarEventosDetallePersona === 'function') {
                                        asignarEventosDetallePersona();
                                    }
                                }
                                document.getElementById('detalle-persona-area').innerHTML = '';
                                document.getElementById('edit-form-area').innerHTML = '';
                            });
                    });
            }
        };
    }
}

// Nueva sección para gestión de pedidos
const mainContentPedidos = document.getElementById('main-content-pedidos');
const menuLinksPedidos = document.querySelectorAll('.menu-link-pedidos');

// Función para cargar un panel de pedidos
function cargarPanelPedidos(panel, btn) {
    if (!panel) return;
    mainContentPedidos.innerHTML = '<div style="color:#2980b9; font-weight:bold; margin:30px 0;">Cargando...</div>';
    fetch(panel)
        .then(r => {
            if (!r.ok) throw new Error('No se pudo cargar el panel de pedidos');
            return r.text();
        })
        .then(html => {
            mainContentPedidos.innerHTML = html;
            localStorage.setItem('adminPanelActivoPedidos', panel);
        })
        .catch(() => {
            mainContentPedidos.innerHTML = '<div style="color:#e74c3c; font-weight:bold; margin:30px 0;">Error al cargar el panel de pedidos.</div>';
        });
    menuLinksPedidos.forEach(b => b.classList.remove('active'));
    if (btn) btn.classList.add('active');
}

// Asignar eventos a los botones del menú de pedidos
menuLinksPedidos.forEach(btn => {
    btn.addEventListener('click', function() {
        const panel = this.getAttribute('data-panel');
        cargarPanelPedidos(panel, this);
    });
});

// Cargar el panel activo de pedidos al recargar la página (opcional)
document.addEventListener('DOMContentLoaded', () => {
    const panelGuardado = localStorage.getItem('adminPanelActivoPedidos');
    if (panelGuardado) {
        const btn = Array.from(menuLinksPedidos).find(b => b.getAttribute('data-panel') === panelGuardado);
        if (btn) {
            cargarPanelPedidos(panelGuardado, btn);
        }
    }
});