<?php
// admin/calendario_admin.php
session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/funciones.php';

require_admin();

$pdo = Database::connection();

// Protección de ruta: ya validado con require_admin()
// Cargar trabajadoras para filtro
$workers = $pdo->query("SELECT id, code, name FROM workers WHERE active = 1 ORDER BY code ASC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="es-PE">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Calendario — GoodSPA</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.css" rel="stylesheet">
  <link href="../assets/css/admin.css" rel="stylesheet">
  <link href="../assets/css/admin-calendario.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="bg-calendario">

<?php include "header_admin.php"; ?>

<div class="container-fluid py-5">
  <div class="calendar-header mb-4">
    <h3 class="page-title">📅 Calendario de Reservas</h3>
    <p class="subtitle">Visualiza y gestiona todas las reservas por trabajadora</p>
  </div>

  <div class="row g-4">
    <div class="col-lg-9">
      <div class="calendar-card">
        <div id="calendar"></div>
      </div>
    </div>

    <div class="col-lg-3">
      <div class="calendar-sidebar">
        <div class="sidebar-section">
          <h6 class="sidebar-title">🔍 Filtros</h6>
          
          <div class="form-group">
            <label class="form-label">Trabajadora</label>
            <select id="f_worker" class="form-select">
              <option value="">Todas las trabajadoras</option>
              <?php foreach ($workers as $w): ?>
                <option value="<?= htmlspecialchars($w['id']) ?>">👩‍💼 <?= htmlspecialchars($w['code']) ?> - <?= htmlspecialchars($w['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label class="form-label">Estado</label>
            <select id="f_status" class="form-select">
              <option value="">Todos los estados</option>
              <option value="PENDIENTE">⏳ PENDIENTE</option>
              <option value="CONFIRMADA">✓ CONFIRMADA</option>
              <option value="CANCELADA">✕ CANCELADA</option>
              <option value="TERMINADA">✓ TERMINADA</option>
            </select>
          </div>

          <button id="btnRefresh" class="btn btn-primary w-100">
            🔄 Refrescar Calendario
          </button>
        </div>

        <div class="sidebar-section">
          <h6 class="sidebar-title">⚡ Acciones Rápidas</h6>
          <div class="d-grid gap-2">
            <a href="reservas.php" class="btn btn-outline-primary">
              📋 Ver Listado Completo
            </a>
            <a href="modificar_reserva.php" class="btn btn-outline-secondary">
              📝 Solicitudes de Cambio
            </a>
          </div>
        </div>

        <div class="sidebar-section">
          <h6 class="sidebar-title">📊 Leyenda</h6>
          <div class="legend">
            <div class="legend-item">
              <div class="legend-color ev-pendiente"></div>
              <span>Pendiente</span>
            </div>
            <div class="legend-item">
              <div class="legend-color ev-confirmada"></div>
              <span>Confirmada</span>
            </div>
            <div class="legend-item">
              <div class="legend-color ev-cancelada"></div>
              <span>Cancelada</span>
            </div>
            <div class="legend-item">
              <div class="legend-color ev-terminada"></div>
              <span>Terminada</span>
            </div>
          </div>
        </div>
      </div>

      <div class="card-ui">
        <h6>Instrucciones</h6>
        <div class="small text-muted">
          Haz clic en una hora para crear una reserva rápida o haz clic en un evento para ver detalles, solicitar modificación o cancelar la reserva.
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Modal de detalle -->
<div class="modal fade" id="modalDetalle" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Detalle de reserva</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
      </div>
      <div class="modal-body">
        <div id="detalleBody">
          <!-- contenido se inyecta por JS -->
        </div>

        <hr/>

        <div id="modificacionSection">
          <h6>Solicitar modificación (desde admin)</h6>
          <form id="formSolicitarMod">
            <input type="hidden" id="mod_reservation_id" name="reservation_id">
            <div class="row g-2">
              <div class="col-md-6">
                <label class="form-label">Nueva fecha</label>
                <input type="date" id="mod_new_date" name="new_date" class="form-control" required>
              </div>
              <div class="col-md-6">
                <label class="form-label">Nueva hora</label>
                <select id="mod_new_hour" name="new_hour" class="form-select" required>
                  <option value="">Selecciona hora</option>
                  <?php for($h=7;$h<=20;$h++){ if($h==13||$h==14) continue; echo "<option value='{$h}'>{$h}:00</option>"; } ?>
                </select>
              </div>
            </div>
            <div class="mb-2 mt-2">
              <label class="form-label">Motivo</label>
              <textarea id="mod_reason" name="reason" class="form-control" rows="2" placeholder="Motivo de la modificación (explicación)"></textarea>
            </div>
            <div class="text-end">
              <button type="submit" class="btn btn-sm btn-primary">Enviar solicitud</button>
            </div>
          </form>
        </div>

      </div>
      <div class="modal-footer">
        <button id="btnCancelarReserva" type="button" class="btn btn-danger">Cancelar reserva</button>
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
      </div>
    </div>
  </div>
</div>

<!-- Librerías JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/locales-all.global.min.js"></script>

<script>
const SLOTS = [...Array.from({length:6},(_,i)=>7+i), ...Array.from({length:6},(_,i)=>15+i)];
const API = {
  obtenerReservas: '../api/obtener_reservas.php',
  cancelarReserva: '../api/cancelar_reserva.php',
  enviarModificacion: '../api/enviar_modificacion.php',
  workersDisponibles: '../api/workers_disponibles.php',
  disponibilidad: '../api/disponibilidad.php'
};

let calendar;
let currentEventData = null;

document.addEventListener('DOMContentLoaded', () => {
  initCalendar();
  document.getElementById('btnRefresh').addEventListener('click', ()=> {
    calendar.refetchEvents();
  });

  document.getElementById('f_worker').addEventListener('change', ()=> calendar.refetchEvents());
  document.getElementById('f_status').addEventListener('change', ()=> calendar.refetchEvents());

  // form solicitud modificación
  document.getElementById('formSolicitarMod').addEventListener('submit', async (e) => {
    e.preventDefault();
    const fd = new FormData(e.target);

    try {
      const res = await fetch(API.enviarModificacion, { method:'POST', body: fd });
      const j = await res.json();
      if (j.ok) {
        Swal.fire('Solicitud enviada', 'La solicitud de modificación fue registrada.', 'success');
        const modal = bootstrap.Modal.getInstance(document.getElementById('modalDetalle'));
        if (modal) modal.hide();
        calendar.refetchEvents();
      } else {
        Swal.fire('Error', j.error || j.msg || 'No se pudo crear la solicitud', 'error');
      }
    } catch (err) {
      console.error(err);
      Swal.fire('Error', 'Comunicación fallida', 'error');
    }
  });

  // cancelar reserva botón
  document.getElementById('btnCancelarReserva').addEventListener('click', () => {
    if (!currentEventData) return;
    Swal.fire({
      title: '¿Confirmar cancelación?',
      text: 'La reserva será marcada como CANCELADA.',
      icon: 'warning',
      showCancelButton: true,
      confirmButtonText: 'Sí, cancelar'
    }).then(async (res) => {
      if (!res.isConfirmed) return;
      try {
        // enviar por uuid o id (usamos reservation_id si está)
        const body = new URLSearchParams();
        body.append('reserva_id', currentEventData.id ?? currentEventData.reservation_id ?? '');
        body.append('motivo', 'Cancelada por admin desde calendario');
        const r = await fetch(API.cancelarReserva, { method:'POST', body: body });
        const j = await r.json();
        if (j.ok) {
          Swal.fire('Cancelada', 'Reserva cancelada correctamente', 'success');
          const modal = bootstrap.Modal.getInstance(document.getElementById('modalDetalle'));
          if (modal) modal.hide();
          calendar.refetchEvents();
        } else {
          Swal.fire('Error', j.error || j.msg || 'No se pudo cancelar', 'error');
        }
      } catch (err) {
        console.error(err);
        Swal.fire('Error', 'Fallo de conexión', 'error');
      }
    });
  });

});

function initCalendar(){
  const calendarEl = document.getElementById('calendar');
  calendar = new FullCalendar.Calendar(calendarEl, {
    initialView: 'timeGridWeek',
    height: 'auto',
    slotDuration: '01:00:00',
    slotMinTime: '07:00:00',
    slotMaxTime: '21:00:00',
    allDaySlot: false,
    selectable: true,
    nowIndicator: true,
    businessHours: [
      { daysOfWeek: [1,2,3,4,5,6,0], startTime: '07:00', endTime: '13:00' },
      { daysOfWeek: [1,2,3,4,5,6,0], startTime: '15:00', endTime: '21:00' }
    ],
    select: function(info) {
      // Abrir modal de creación rápido (admin)
      const dateStr = info.start.toISOString().slice(0,10);
      const hour = info.start.getHours();
      if (!SLOTS.includes(hour)) { Swal.fire('Hora no válida','Selecciona dentro del horario laboral','warning'); calendar.unselect(); return; }
      openQuickCreateModal(dateStr, hour);
      calendar.unselect();
    },
    events: async function(fetchInfo, successCallback, failureCallback) {
      try {
        const events = [];
        const start = new Date(fetchInfo.start);
        const end = new Date(fetchInfo.end);
        // obtener filtro
        const workerFilter = document.getElementById('f_worker').value;
        const statusFilter = document.getElementById('f_status').value;

        for (let d = new Date(start); d < end; d.setDate(d.getDate() + 1)) {
          const day = d.toISOString().slice(0,10);
          const resp = await fetch(API.obtenerReservas + '?date=' + encodeURIComponent(day));
          const json = await resp.json();
          if (!json.ok) continue;
          json.reservas.forEach(r => {
            // filtros
            if (workerFilter && String(r.worker_id ?? r.trabajadora_id ?? r.workerId) !== String(workerFilter)) return;
            if (statusFilter && String((r.status ?? r.estado ?? '').toUpperCase()) !== String(statusFilter).toUpperCase()) return;

            const hour = String(r.hour ?? r.hora).padStart(2,'0');
            const startIso = `${r.date ?? day}T${hour}:00:00`;
            let cls = 'ev-pendiente';
            const st = (r.status ?? r.estado ?? '').toUpperCase();
            if (st === 'CONFIRMADA') cls = 'ev-confirmada';
            if (st === 'CANCELADA') cls = 'ev-cancelada';
            if (st === 'TERMINADA') cls = 'ev-terminada';

            events.push({
              id: r.id ?? r.reservation_id ?? r.uuid ?? (r.id ?? Math.random().toString(36).substr(2,9)),
              title: `${r.worker_name ?? r.trabajadora ?? r.worker_name} — ${r.client_name ?? r.cliente}`,
              start: startIso,
              allDay: false,
              className: cls,
              extendedProps: r
            });
          });
        }
        successCallback(events);
      } catch (err) {
        console.error(err);
        failureCallback(err);
      }
    },
    eventClick: function(info) {
      currentEventData = info.event.extendedProps ?? {};
      // si la API devolvió id/uuid, añadimos
      if (!currentEventData.id) currentEventData.id = info.event.id;
      openDetailModal(info.event);
    }
  });

  calendar.render();
}

// Abrir modal detalle
function openDetailModal(event) {
  const props = event.extendedProps || {};
  const body = document.getElementById('detalleBody');
  let html = '<div class="row g-2">';
  html += `<div class="col-md-6"><strong>Cliente:</strong> ${props.client_name ?? props.cliente ?? '—'}</div>`;
  html += `<div class="col-md-6"><strong>Documento:</strong> ${props.client_doc ?? props.document ?? '—'}</div>`;
  html += `<div class="col-md-6"><strong>Trabajadora:</strong> ${props.worker_name ?? props.trabajadora ?? '—'}</div>`;
  html += `<div class="col-md-6"><strong>Fecha:</strong> ${props.date ?? event.startStr.slice(0,10)}</div>`;
  html += `<div class="col-md-6"><strong>Hora:</strong> ${props.hour ?? event.start.getHours()}:00</div>`;
  html += `<div class="col-md-6"><strong>Estado:</strong> ${ (props.status ?? props.estado ?? 'PENDIENTE') }</div>`;
  html += `<div class="col-12 mt-2"><strong>Servicio:</strong><div>${props.service_description ?? ''}</div></div>`;

  if (props.payment_receipt || props.payment) {
    const url = props.payment_receipt ? ('../' + props.payment_receipt) : ('../uploads/pagos/' + props.payment);
    html += `<div class="col-12 mt-2"><strong>Comprobante:</strong> <a href="${url}" target="_blank" class="btn btn-sm btn-outline-primary">Ver / Descargar</a></div>`;
  }

  html += `</div>`;
  body.innerHTML = html;

  // rellenar modificación
  document.getElementById('mod_reservation_id').value = props.id ?? props.reservation_id ?? props.id ?? '';
  document.getElementById('mod_new_date').value = '';
  document.getElementById('mod_new_hour').value = '';
  document.getElementById('mod_reason').value = '';

  const modal = new bootstrap.Modal(document.getElementById('modalDetalle'));
  modal.show();
}

// Crear reserva rápido (desde selección en calendario)
function openQuickCreateModal(dateStr, hour) {
  // redirigir al formulario de creación o abrir modal de creación de reserva
  // aquí redirigimos a la página de "reservas.php?crear=..." o abrir modal de creación rápida (por simplicidad abrimos modal de detalle con campos precargados)
  // Abrir modalReserva del front (podrías implementar un modal específico)
  // Para mantenimiento simple, abrimos el modalDetalle con campos mínimos y habilitar botón de crear via API
  // Implementación: precargamos "modification" form as create (hack simple)
  const modalEl = document.getElementById('modalDetalle');
  const body = document.getElementById('detalleBody');
  body.innerHTML = `<div class="small text-muted">Crear reserva rápido</div>
    <form id="quickCreateForm">
      <div class="row g-2">
        <div class="col-md-6"><label class="form-label">Fecha</label><input name="date" class="form-control" value="${dateStr}" required></div>
        <div class="col-md-6"><label class="form-label">Hora</label><input name="hour" class="form-control" value="${hour}" required></div>
        <div class="col-12 mt-2"><label class="form-label">Trabajadora</label><select name="worker_id" class="form-select" id="qc_worker"></select></div>
        <div class="col-12 mt-2"><label class="form-label">Nombre cliente</label><input name="client_name" class="form-control" required></div>
        <div class="col-12 mt-2"><label class="form-label">Documento</label><input name="client_doc" class="form-control"></div>
        <div class="col-12 mt-2"><label class="form-label">Comprobante (imagen/PDF)</label><input type="file" name="payment_receipt" class="form-control" required></div>
      </div>
    </form>`;

  // cargar trabajadoras al select
  fetch(API.workersDisponibles + '?date=' + encodeURIComponent(dateStr))
    .then(r => r.json())
    .then(j => {
      const sel = document.getElementById('qc_worker');
      let html = '<option value=\"\">-- Selecciona trabajadora --</option>';
      const workers = j.workers ?? (j.disponibilidad ? j.disponibilidad.map(w=>({id:w.worker_id, code:w.worker_code, name:w.worker_name})) : []);
      workers.forEach(w => html += `<option value="${w.id}">${w.code ? w.code + ' - ' : ''}${w.name}</option>`);
      sel.innerHTML = html;
    });

  // cambiar footer botones: ocultar cancelar-reserva y usar crear
  document.getElementById('btnCancelarReserva').style.display = 'none';
  const modal = new bootstrap.Modal(modalEl);
  modal.show();

  // añadir submit handler temporal
  modalEl.querySelector('#quickCreateForm').addEventListener('submit', async (ev) => {
    ev.preventDefault();
  });

  // agregar botón crear en footer
  const footer = modalEl.querySelector('.modal-footer');
  let createBtn = footer.querySelector('.btn-create-temp');
  if (!createBtn) {
    createBtn = document.createElement('button');
    createBtn.className = 'btn btn-primary btn-create-temp';
    createBtn.textContent = 'Crear reserva';
    footer.insertBefore(createBtn, footer.firstChild);
  }
  createBtn.onclick = async () => {
    const form = modalEl.querySelector('#quickCreateForm');
    const fd = new FormData(form);
    // validations minimal
    if (!fd.get('client_name') || !fd.get('date') || !fd.get('hour') || !fd.get('worker_id')) {
      return Swal.fire('Falta información','Completa cliente, fecha, hora y trabajadora','warning');
    }
    // enviar
    try {
      const r = await fetch('../api/crear_reserva.php', { method:'POST', body: fd });
      const j = await r.json();
      if (j.ok) {
        Swal.fire('Reserva creada','Se creó la reserva correctamente','success');
        modal.hide();
        calendar.refetchEvents();
      } else Swal.fire('Error', j.error || j.msg || 'No se pudo crear', 'error');
    } catch (err) {
      console.error(err);
      Swal.fire('Error','Fallo de conexión', 'error');
    } finally {
      // restore footer UI
      document.getElementById('btnCancelarReserva').style.display = '';
    }
  };
}

</script>

</body>
</html>
