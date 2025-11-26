/* =======================================================
   GoodSPA — app.js
   Lógica general del sistema
   Funciones utilitarias y helpers
   ======================================================= */

// Función para mostrar alertas dinámicas
function showAlert(message, type = 'success', timeout = 4000) {
    const alertBox = document.createElement('div');
    alertBox.className = `alert alert-${type} alert-dismissible fade show`;
    alertBox.role = 'alert';
    alertBox.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
    `;
    document.body.prepend(alertBox);

    if (timeout > 0) {
        setTimeout(() => {
            const alert = bootstrap.Alert.getOrCreateInstance(alertBox);
            alert.close();
        }, timeout);
    }
}

// Función para formatear fechas
function formatDate(dateStr) {
    const d = new Date(dateStr);
    return d.toLocaleDateString('es-PE', { day:'2-digit', month:'short', year:'numeric' });
}

// Función para mostrar loader en botones
function toggleButtonLoader(button, isLoading = true) {
    if (isLoading) {
        button.disabled = true;
        button.dataset.original = button.innerHTML;
        button.innerHTML = `<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Cargando...`;
    } else {
        button.disabled = false;
        button.innerHTML = button.dataset.original || button.innerHTML;
    }
}

// Función para formatear hora
function formatHour(hour) {
    return `${hour.toString().padStart(2,'0')}:00`;
}

// Función para fetch con manejo de errores
async function fetchJSON(url, options = {}) {
    try {
        const res = await fetch(url, options);
        const data = await res.json();
        return data;
    } catch (err) {
        console.error('Error en fetchJSON:', err);
        return { ok: false, error: 'Error de comunicación con el servidor.' };
    }
}
