/* =======================================================
   GoodSPA — calendario_admin.js
   Calendario de administración con gestión de reservas
   ======================================================= */

document.addEventListener('DOMContentLoaded', function() {
    const calendarEl = document.getElementById('calendar_admin');
    if (!calendarEl) return;

    const calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'timeGridWeek',
        height: 'auto',
        slotDuration: '01:00:00',
        allDaySlot: false,
        nowIndicator: true,
        selectable: true,
        businessHours: [
            { daysOfWeek: [0,1,2,3,4,5,6], startTime: '07:00', endTime: '13:00' },
            { daysOfWeek: [0,1,2,3,4,5,6], startTime: '15:00', endTime: '21:00' }
        ],
        eventClick: info => {
            const r = info.event.extendedProps;
            const details = `
                <strong>Cliente:</strong> ${r.client_name}<br>
                <strong>Trabajadora:</strong> ${r.worker_name}<br>
                <strong>Fecha:</strong> ${r.date} ${r.hour}:00<br>
                <strong>Estado:</strong> ${r.status}<br>
                <strong>Servicio:</strong> ${r.service_description || '-'}
            `;
            showAlert(details, 'info', 6000);
        },
        datesSet: rangeInfo => fetchAdminReservations(rangeInfo.startStr, rangeInfo.endStr, calendar)
    });

    calendar.render();
});

async function fetchAdminReservations(startStr, endStr, calendar) {
    const start = new Date(startStr);
    const end = new Date(endStr);
    const events = [];

    for (let d = new Date(start); d < end; d.setDate(d.getDate() + 1)) {
        const dateISO = d.toISOString().slice(0,10);
        const data = await fetchJSON(`api/obtener_reservas.php?date=${dateISO}`);
        if (data.ok && Array.isArray(data.reservas)) {
            data.reservas.forEach(r => {
                const h = String(r.hour).padStart(2,'0');
                events.push({
                    title: `${r.worker_name} — ${r.client_name} (${r.status})`,
                    start: `${r.date}T${h}:00:00`,
                    allDay: false,
                    extendedProps: r,
                    color: r.status === 'CONFIRMADA' ? '#28a745' : (r.status === 'CANCELADA' ? '#dc3545' : '#ffc107')
                });
            });
        }
    }

    calendar.getEvents().forEach(ev => ev.remove());
    events.forEach(ev => calendar.addEvent(ev));
}
