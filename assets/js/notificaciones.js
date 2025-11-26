/* =======================================================
   GoodSPA — notificaciones.js
   Muestra notificaciones en tiempo real
   ======================================================= */

async function fetchNotifications() {
    const data = await fetchJSON('api/notifications.php'); // se debe crear el endpoint
    const container = document.getElementById('notification_list');
    if (!container) return;

    container.innerHTML = '';

    if (data.ok && Array.isArray(data.notifications)) {
        data.notifications.forEach(n => {
            const item = document.createElement('div');
            item.className = `alert alert-${n.type === 'info' ? 'info' : 'secondary'} mb-1`;
            item.innerHTML = `
                ${n.payload?.message || 'Nueva notificación'}
                <small class="text-muted d-block">${new Date(n.created_at).toLocaleString()}</small>
            `;
            container.appendChild(item);
        });
    }
}

// Polling cada 10 segundos
setInterval(fetchNotifications, 10000);
document.addEventListener('DOMContentLoaded', fetchNotifications);
