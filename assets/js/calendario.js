/* =======================================================
   GoodSPA — calendario.js
   Calendario de reservas para clientes
   ======================================================= */

const CLIENT_SLOTS = [...Array.from({length:6},(_,i)=>7+i), ...Array.from({length:6},(_,i)=>15+i)];

document.addEventListener('DOMContentLoaded', function() {
    const calendarEl = document.getElementById('calendar');
    if (!calendarEl) return;

    const calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'timeGridWeek',
        height: 'auto',
        slotDuration: '01:00:00',
        selectable: true,
        allDaySlot: false,
        nowIndicator: true,
        businessHours: [
            { daysOfWeek: [0,1,2,3,4,5,6], startTime: '07:00', endTime: '13:00' },
            { daysOfWeek: [0,1,2,3,4,5,6], startTime: '15:00', endTime: '21:00' }
        ],
        select: info => {
            const hour = info.start.getHours();
            if (!CLIENT_SLOTS.includes(hour)) {
                showAlert('Hora no permitida. Horario laboral: 07:00–13:00 y 15:00–21:00.', 'danger');
                calendar.unselect();
                return;
            }
            document.getElementById('res_date').value = info.start.toISOString().slice(0,10);
            document.getElementById('res_hour').value = hour;
            const modal = new bootstrap.Modal(document.getElementById('modalReserva'));
            modal.show();
        },
        datesSet: rangeInfo => fetchReservationsRange(rangeInfo.startStr, rangeInfo.endStr, calendar)
    });

    calendar.render();
});

// Función para obtener reservas y mostrarlas en el calendario
async function fetchReservationsRange(startStr, endStr, calendar) {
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
                    extendedProps: r
                });
            });
        }
    }

    calendar.getEvents().forEach(ev => ev.remove());
    events.forEach(ev => calendar.addEvent(ev));
}
