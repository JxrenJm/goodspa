<?php
// index.php - GoodSPA (Spa Premium)
// Ruta sugerida: C:\xampp\htdocs\Proyectos de Ventas Webs\GoodSPA\index.php

// Contar administradores para mostrar/ocultar botón de registro
try {
  require_once __DIR__ . '/config/database.php';
  require_once __DIR__ . '/config/funciones.php';
  $pdo = \Database::connection();
  $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role = 'admin'");
  $stmt->execute();
  $adminCount = (int)$stmt->fetchColumn();
} catch (Exception $e) {
  $adminCount = 0; // si falla la BD, mostrar el botón por seguridad
}
?>
<!doctype html>
<html lang="es-PE">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>GoodSPA — Reservas</title>

  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

  <!-- SweetAlert2 -->
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

  <!-- FullCalendar CSS -->
  <link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.css" rel="stylesheet">

  <style>
    :root{
      --bg:#fffafc;
      --card:#ffffff;
      --muted:#6b6b6b;
      --accent1:#f6d3e8; /* suave rosado */
      --accent2:#b892f6; /* púrpura suave */
      --accent-strong:#a569e3;
      --success:#10b981;
      --warning:#f59e0b;
      --danger:#ef4444;
      --radius:14px;
    }
    html,body{height:100%;}
    body{
      margin:0;
      font-family: Inter, system-ui, -apple-system, 'Segoe UI', Roboto, 'Helvetica Neue', Arial;
      background: linear-gradient(180deg, #fffafc 0%, #f7f3fb 100%);
      color:#222;
      -webkit-font-smoothing:antialiased;
      -moz-osx-font-smoothing:grayscale;
      padding:24px 12px;
    }

    .brand {
      display:flex;
      gap:12px;
      align-items:center;
    }
    .logo-circle{
      width:52px;height:52px;border-radius:12px;
      background:linear-gradient(135deg,var(--accent1),var(--accent2));
      display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;
      box-shadow:0 6px 18px rgba(165,105,189,0.12);
      font-size:18px;
    }
    header { max-width:1200px;margin:0 auto 18px; }

    .top-row{ display:flex; gap:12px; align-items:center; justify-content:space-between; flex-wrap:wrap; }
    .intro { color:var(--muted); font-size:0.95rem; }

    #calendarWrap{
      max-width:1200px;margin:18px auto;
      display:grid; grid-template-columns: 1fr 360px; gap:18px;
      align-items:start;
    }

    .card-ui {
      background:var(--card);
      border-radius:var(--radius);
      padding:14px;
      box-shadow:0 8px 24px rgba(126,104,169,0.06);
      border:1px solid rgba(167,137,197,0.06);
    }

    /* Right panel */
    .side-panel { position:sticky; top:24px; height:max-content; }

    .small { font-size:0.85rem; color:var(--muted); }

    /* Calendar tweaks */
    .fc .fc-toolbar-title { font-weight:700; color:#3b2b4a; }
    .fc .fc-col-header-cell-cushion { color: #6b587a; }
    .fc .fc-timegrid-slot-label { color:#8a6f97; }
    .fc-event {
      border-radius:10px !important;
      padding:6px 8px !important;
      font-size:0.88rem;
      color:#fff !important;
      border:0 !important;
    }

    /* colors for states */
    .ev-pendiente { background: linear-gradient(90deg,#f59e0b,#f97316) !important; }
    .ev-confirmada { background: linear-gradient(90deg,#10b981,#06b6d4) !important; }
    .ev-cancelada { background: linear-gradient(90deg,#ef4444,#fb7185) !important; }

    /* Form controls inside modal */
    .form-label.required::after { content:" *"; color:var(--danger); margin-left:3px; font-weight:600; }

    @media (max-width: 991px) {
      #calendarWrap { grid-template-columns: 1fr; padding-bottom:40px; }
      .side-panel { position:static; }
    }
  </style>
</head>
<body>

<header>
  <div class="top-row">
    <div class="brand">
      <div class="logo-circle">GS</div>
      <div>
        <h1 style="margin:0;font-size:1.25rem;">GoodSPA</h1>
        <div class="intro">Reserva tu servicio — Horario: <strong>07:00–13:00</strong> y <strong>15:00–21:00</strong></div>
      </div>
    </div>

    <div style="display:flex;gap:8px;align-items:center">
      <a href="login.php" class="btn btn-outline-secondary">Acceso admin</a>
      <?php if ($adminCount < 2): ?>
        <a href="register.php" class="btn btn-outline-primary">Registrar administrador</a>
      <?php endif; ?>
      <a href="#" id="btnInfo" class="btn btn-outline-dark">¿Cómo reservar?</a>
    </div>
  </div>
</header>

<main id="calendarWrap">

  <!-- calendario -->
  <section class="card-ui" id="calendarCard">
    <div id="calendar"></div>
  </section>

  <!-- panel derecho: crear reserva rápido / disponibilidad -->
  <aside class="card-ui side-panel">
    <h5 style="margin-bottom:6px">Crear reserva rápida</h5>
    <div class="small mb-2">Selecciona día y hora en el calendario — o usa el formulario aquí</div>

    <form id="quickReserva" class="mb-3" enctype="multipart/form-data" accept-charset="utf-8">
      <div class="mb-2">
        <label class="form-label required">Fecha</label>
        <input type="date" id="q_date" name="date" class="form-control" required>
      </div>

      <div class="mb-2">
        <label class="form-label required">Hora</label>
        <select id="q_hour" name="hour" class="form-select" required>
          <option value="">Selecciona hora</option>
          <!-- JS llenará -->
        </select>
      </div>

      <div class="mb-2">
        <label class="form-label required">Trabajadora preferida</label>
        <select id="q_worker" name="worker_id" class="form-select" required>
          <option value="">Cargando...</option>
        </select>
      </div>

      <div class="mb-2">
        <label class="form-label">Nombre</label>
        <input type="text" id="q_name" name="client_name" class="form-control" placeholder="Tu nombre completo" required>
      </div>

      <div class="mb-2">
        <label class="form-label">Documento (DNI/Pasaporte)</label>
        <input type="text" id="q_doc" name="client_doc" class="form-control" placeholder="E.g. 12345678">
      </div>

      <div class="mb-2">
        <label class="form-label">Comprobante (imagen/PDF)</label>
        <input type="file" id="q_payment" name="payment_receipt" class="form-control" accept=".jpg,.jpeg,.png,.webp,.pdf" required>
      </div>

      <button type="submit" class="btn btn-primary w-100" id="q_submit">Reservar ahora</button>
    </form>

    <hr>

    <h6 style="margin-bottom:6px">Disponibilidad del día</h6>
    <div class="small mb-2">Selecciona una fecha para ver horas libres por trabajadora.</div>
    <div id="disponibilidadList" class="small"></div>
  </aside>
</main>

<!-- Modal (más detalles y descripción) -->
<div class="modal fade" id="modalReserva" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <form id="formReserva" class="p-3" enctype="multipart/form-data" accept-charset="utf-8">
        <div class="modal-header">
          <h5 class="modal-title">Confirmar reserva</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
        </div>

        <div class="modal-body">
          <div class="row g-2">
            <div class="col-md-6">
              <label class="form-label required">Nombre completo</label>
              <input type="text" id="client_name" name="client_name" class="form-control" required>
            </div>
            <div class="col-md-6">
              <label class="form-label required">Documento (DNI/Pasaporte)</label>
              <input type="text" id="client_doc" name="client_doc" class="form-control" required>
            </div>

            <div class="col-md-6">
              <label class="form-label">Teléfono</label>
              <input type="text" id="client_phone" name="client_phone" class="form-control">
            </div>
            <div class="col-md-6">
              <label class="form-label">Correo</label>
              <input type="email" id="client_email" name="client_email" class="form-control">
            </div>

            <div class="col-12">
              <label class="form-label required">Trabajadora preferida</label>
              <select id="worker_id" name="worker_id" class="form-select" required>
                <option value="">Cargando...</option>
              </select>
            </div>

            <div class="col-md-6">
              <label class="form-label required">Fecha</label>
              <input type="date" id="res_date" name="date" class="form-control" readonly required>
            </div>
            <div class="col-md-6">
              <label class="form-label required">Hora</label>
              <input type="text" id="res_hour" name="hour" class="form-control" readonly required>
            </div>

            <div class="col-12">
              <label class="form-label required">Descripción del servicio</label>
              <textarea id="service_description" name="service_description" class="form-control" rows="3" required placeholder="Ej: Masaje relajante 1 hora"></textarea>
            </div>

            <div class="col-12">
              <label class="form-label required">Comprobante de pago</label>
              <input type="file" id="payment_receipt" name="payment_receipt" class="form-control" accept=".jpg,.jpeg,.png,.webp,.pdf" required>
              <div class="small text-muted mt-1">Sube el pantallazo del pago (Yape / transferencia). Máx 5 MB.</div>
            </div>

            <input type="hidden" id="hidden_uuid" name="uuid">
          </div>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-primary">Confirmar reserva</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Librerías JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/locales-all.global.min.js"></script>

<script>
/* ---------- Configuración ---------- */
const SLOTS = [...Array.from({length:6},(_,i)=>7+i), ...Array.from({length:6},(_,i)=>15+i)]; // 7..12,15..20
const API = {
  obtenerReservas: 'api/obtener_reservas.php',
  crearReserva: 'api/crear_reserva.php',
  workersDisponibles: 'api/workers_disponibles.php',
  disponibilidad: 'api/disponibilidad.php' // si está implementado
};

/* ---------- Utilidades ---------- */
function showError(msg){ Swal.fire({icon:'error', title:'Error', text: msg}); }
function showSuccess(msg){ Swal.fire({icon:'success', title:'Listo', text: msg, timer:1500, showConfirmButton:false}); }

/* ---------- Inicialización ---------- */
document.addEventListener('DOMContentLoaded', async () => {
  await cargarTrabajadorasGlobal();
  initCalendar();
  initQuickForm();
  initModalForm();
  document.getElementById('btnInfo').addEventListener('click', ()=> {
    Swal.fire({
      title: 'Cómo reservar',
      html: '<p>1) Selecciona una hora en el calendario o usa el formulario.<br>2) Llena tus datos y sube el comprobante.<br>3) La reserva quedará en estado <strong>PENDIENTE</strong> y el administrador la confirmará.</p>',
      icon: 'info'
    });
  });
});

/* ---------- Cargar trabajadoras para selects ---------- */
async function cargarTrabajadorasGlobal(){
  // cargar para todos los selects
  const selects = document.querySelectorAll('#worker_id, #q_worker');
  selects.forEach(s => s.innerHTML = '<option value=\"\">Cargando...</option>');
  try {
    const res = await fetch(API.workersDisponibles + '?date=' + new Date().toISOString().slice(0,10));
    const data = await res.json();
    // endpoint puede devolver {ok:true, workers:[...]} o disponibilidad
    let workers = data.workers ?? (data.disponibilidad ? data.disponibilidad.map(w=>({id:w.worker_id, code:w.worker_code, name:w.worker_name})) : []);
    if (!Array.isArray(workers) || workers.length === 0) {
      selects.forEach(s => s.innerHTML = '<option value=\"\">No hay trabajadoras</option>');
      return;
    }
    const html = ['<option value=\"\">-- Selecciona trabajadora --</option>']
      .concat(workers.map(w => `<option value="${w.id}">${w.code ? w.code + ' - ' : ''}${w.name}</option>`)).join('');
    selects.forEach(s => s.innerHTML = html);
  } catch (e) {
    selects.forEach(s => s.innerHTML = '<option value=\"\">Error al cargar</option>');
  }
}

/* ---------- Inicializar Calendar ---------- */
function initCalendar(){
  const calendarEl = document.getElementById('calendar');
  const calendar = new FullCalendar.Calendar(calendarEl, {
    locale: 'es',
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
    selectAllow: function(selectInfo) {
      const hour = selectInfo.start.getHours();
      return SLOTS.includes(hour);
    },
    select: function(info) {
      const start = info.start;
      const dateStr = start.toISOString().slice(0,10);
      const hour = start.getHours();
      openModalFor(dateStr, hour);
      calendar.unselect();
    },
    datesSet: function(rangeInfo) {
      // cada vez que cambia rango, recargar eventos
      fetchAndRenderEvents(calendar, rangeInfo.startStr, rangeInfo.endStr);
    },
    eventClick: function(info){
      const ev = info.event;
      const props = ev.extendedProps || {};
      let body = `<strong>${ev.title}</strong><br>`;
      if (props.cliente) body += `Cliente: ${props.cliente}<br>`;
      if (props.service_description) body += `Servicio: ${props.service_description}<br>`;
      body += `Estado: ${props.status ?? props.estado ?? 'PENDIENTE'}`;
      Swal.fire({ title: 'Detalle de reserva', html: body, width:400 });
    }
  });
  calendar.render();
}

/* ---------- Obtener reservas por rango y pintar --------- */
async function fetchAndRenderEvents(calendar, startStr, endStr){
  // iterate days
  const start = new Date(startStr);
  const end = new Date(endStr);
  const events = [];
  for (let d = new Date(start); d < end; d.setDate(d.getDate() + 1)) {
    const yyyy = d.toISOString().slice(0,10);
    try {
      const res = await fetch(API.obtenerReservas + '?date=' + yyyy);
      const data = await res.json();
      if (data.ok && Array.isArray(data.reservas)) {
        data.reservas.forEach(r => {
          const hour = String(r.hora ?? r.hour).padStart(2,'0');
          const startISO = `${r.date ?? yyyy}T${hour}:00:00`;
          let cls = 'ev-pendiente';
          const status = (r.estado ?? r.status ?? '').toString().toUpperCase();
          if (status === 'CONFIRMADA') cls = 'ev-confirmada';
          if (status === 'CANCELADA') cls = 'ev-cancelada';
          events.push({
            title: `${r.trabajadora ?? r.worker_name} — ${r.cliente ?? r.client_name}`,
            start: startISO,
            allDay:false,
            className: cls,
            extendedProps: {
              cliente: r.cliente ?? r.client_name,
              service_description: r.service_description ?? r.servicio ?? '',
              status: status
            }
          });
        });
      }
    } catch (e) {
      console.error('Error al cargar reservas', e);
    }
  }
  // limpiar y agregar
  calendar.getEvents().forEach(ev => ev.remove());
  events.forEach(ev => calendar.addEvent(ev));
}

/* ---------- Abrir modal para la fecha/hora seleccionada ---------- */
function openModalFor(dateStr, hour){
  // set values
  document.getElementById('res_date').value = dateStr;
  document.getElementById('res_hour').value = hour;
  document.getElementById('res_hour').placeholder = hour + ':00';
  // reset other fields
  document.getElementById('client_name').value = '';
  document.getElementById('client_doc').value = '';
  document.getElementById('client_phone').value = '';
  document.getElementById('client_email').value = '';
  document.getElementById('service_description').value = '';
  document.getElementById('payment_receipt').value = '';

  // abrir modal
  const modal = new bootstrap.Modal(document.getElementById('modalReserva'));
  modal.show();
}

/* ---------- Formulario modal: enviar reserva ---------- */
function initModalForm(){
  const form = document.getElementById('formReserva');
  form.addEventListener('submit', async (e) => {
    e.preventDefault();

    // extraer valores
    const fd = new FormData(form);
    // validar hora y fecha
    const date = fd.get('date');
    const hour = parseInt(fd.get('hour'));
    if (!date || !hour || !SLOTS.includes(hour)) return showError('Fecha u hora inválida');

    // validar archivo
    const file = fd.get('payment_receipt');
    if (!file || file.size === 0) return showError('Sube el comprobante de pago.');
    if (file.size > 5 * 1024 * 1024) return showError('El comprobante supera 5 MB.');

    // chequear disponibilidad rápida antes de enviar (llamada a disponibilidad por trabajador)
    const workerId = fd.get('worker_id');
    try {
      const availRes = await fetch(API.disponibilidad + '?date=' + encodeURIComponent(date) + '&worker_id=' + encodeURIComponent(workerId));
      const availData = await availRes.json();
      if (availData.ok) {
        // encontrar hora en la respuesta
        const w = availData.disponibilidad?.find(x => String(x.worker_id) === String(workerId));
        const horaObj = w?.horarios?.find(h => h.hour === hour);
        if (horaObj && !horaObj.available) {
          return showError('La trabajadora ya no está disponible en esa hora. Elige otra o déjala en blanco para sugerencias.');
        }
      }
    } catch(e){
      // si falla, no detener — backend validará
      console.warn('No se pudo consultar disponibilidad previa', e);
    }

    // enviar al backend
    try {
      const res = await fetch(API.crearReserva, { method:'POST', body: fd });
      const data = await res.json();
      if (data.ok) {
        showSuccess('Reserva creada correctamente. UUID: ' + (data.uuid ?? data.id ?? '---'));
        const modalEl = document.getElementById('modalReserva');
        const modal = bootstrap.Modal.getInstance(modalEl);
        if (modal) modal.hide();
        // recargar calendario
        setTimeout(()=> location.reload(), 800);
      } else {
        showError(data.error || data.msg || 'No se pudo crear la reserva');
      }
    } catch (err) {
      console.error(err);
      showError('Error de comunicación con el servidor');
    }
  });
}

/* ---------- Formulario lateral rápido ---------- */
function initQuickForm(){
  // llenar horas posibles
  const qHour = document.getElementById('q_hour');
  qHour.innerHTML = '<option value=\"\">Selecciona hora</option>';
  [...SLOTS].forEach(h => {
    const opt = document.createElement('option');
    opt.value = h;
    opt.textContent = `${h}:00`;
    qHour.appendChild(opt);
  });

  // disponibilidad cuando cambia fecha
  document.getElementById('q_date').addEventListener('change', async (e) => {
    const date = e.target.value;
    if (!date) return;
    await mostrarDisponibilidad(date);
  });

  // submit del quick form
  document.getElementById('quickReserva').addEventListener('submit', async (ev) => {
    ev.preventDefault();
    const form = ev.target;
    const fd = new FormData(form);
    // validar simples
    if (!fd.get('date') || !fd.get('hour') || !fd.get('worker_id')) return showError('Completa fecha, hora y trabajadora');
    const file = fd.get('payment_receipt');
    if (!file || file.size === 0) return showError('Sube el comprobante de pago.');
    if (file.size > 5 * 1024 * 1024) return showError('El comprobante supera 5 MB.');

    // enviar
    try {
      const res = await fetch(API.crearReserva, { method:'POST', body: fd });
      const data = await res.json();
      if (data.ok) {
        showSuccess('Reserva creada correctamente');
        form.reset();
        setTimeout(()=> location.reload(), 700);
      } else showError(data.error || data.msg || 'No fue posible reservar');
    } catch (err) {
      console.error(err);
      showError('Error de conexión al servidor');
    }
  });
}

/* ---------- Mostrar disponibilidad por trabajadora (lado derecho) ---------- */
async function mostrarDisponibilidad(date){
  const el = document.getElementById('disponibilidadList');
  el.innerHTML = '<div class="small">Cargando disponibilidad…</div>';
  try {
    const res = await fetch(API.disponibilidad + '?date=' + encodeURIComponent(date));
    const data = await res.json();
    if (!data.ok) { el.innerHTML = '<div class="small text-danger">No se pudo cargar disponibilidad.</div>'; return; }
    const html = data.disponibilidad.map(w => {
      const horas = w.horarios.map(h => h.available ? `<span class="badge bg-light text-dark me-1">${h.label}</span>` : `<span class="badge bg-secondary text-white me-1 opacity-50">${h.label}</span>`).join(' ');
      return `<div style="margin-bottom:10px"><strong>${w.worker_code} - ${w.worker_name}</strong><div style="margin-top:6px">${horas}</div></div>`;
    }).join('');
    el.innerHTML = html || '<div class="small">No hay trabajadoras disponibles.</div>';
  } catch (e) {
    console.error(e);
    el.innerHTML = '<div class="small text-danger">Error al consultar disponibilidad.</div>';
  }
}
</script>

</body>
</html>
