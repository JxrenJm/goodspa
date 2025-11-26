// ===============================
// CARGAR RESERVAS (AJAX)
// ===============================
function cargarReservas() {
    const estado = document.getElementById("filtroEstado").value;
    const worker = document.getElementById("filtroWorker").value;
    const fecha  = document.getElementById("filtroFecha").value;
    const cliente= document.getElementById("filtroCliente").value;
    const body = document.getElementById("reservasBody");

    body.innerHTML = "<tr><td colspan='7' class='text-center py-4'>⏳ Cargando...</td></tr>";

    fetch(`../api/obtener_reservas.php?admin_mode=1&estado=${encodeURIComponent(estado)}&worker=${encodeURIComponent(worker)}&date=${encodeURIComponent(fecha)}&cliente=${encodeURIComponent(cliente)}`)
    .then(r => r.json())
    .then(data => {
        body.innerHTML = "";
        const reservas = data.reservas || [];

        if (reservas.length === 0) {
            body.innerHTML = "<tr><td colspan='7' class='text-center py-4'>📭 Sin resultados</td></tr>";
            return;
        }

        reservas.forEach((reserva, i) => {
            const badge =
                reserva.status === "PENDIENTE" ? "badge-status badge-pendiente" :
                reserva.status === "CONFIRMADA" ? "badge-status badge-confirmada" :
                reserva.status === "CANCELADA" ? "badge-status badge-cancelada" :
                "badge-status badge-terminada";

            const iconState =
                reserva.status === "PENDIENTE" ? "⏳" :
                reserva.status === "CONFIRMADA" ? "✓" :
                reserva.status === "CANCELADA" ? "✕" :
                "✓";

            body.innerHTML += `
                <tr>
                    <td data-label="#">${i+1}</td>
                    <td data-label="Cliente">
                        <strong>${reserva.client_name}</strong><br>
                        <small class="text-muted">${reserva.client_email ?? ""}</small>
                    </td>
                    <td data-label="Trabajadora">👩‍💼 ${reserva.worker_name}</td>
                    <td data-label="Fecha">${reserva.date}</td>
                    <td data-label="Hora">${reserva.hour}:00</td>
                    <td data-label="Estado"><span class="${badge}">${iconState} ${reserva.status}</span></td>
                    <td data-label="Acciones">
                        <button class="btn btn-sm btn-outline-primary" onclick="verReserva('${reserva.uuid}')">👁️ Ver</button>
                        <button class="btn btn-sm btn-outline-secondary" onclick="modificarReserva('${reserva.uuid}')">✏️ Modificar</button>
                        <button class="btn btn-sm btn-outline-danger" onclick="cancelarReserva('${reserva.id}')">❌ Cancelar</button>
                    </td>
                </tr>
            `;
        });
    })
    .catch(err => {
        body.innerHTML = "<tr><td colspan='7' class='text-center py-4 text-danger'>⚠️ Error al cargar las reservas</td></tr>";
        console.error(err);
    });
}

// ===============================
// FILTROS EN VIVO
// ===============================
document.querySelectorAll("#filtroEstado, #filtroWorker, #filtroFecha, #filtroCliente")
    .forEach(f => f.addEventListener("input", cargarReservas));

// ===============================
// REDIRECCIONES
// ===============================
function verReserva(uuid) {
    window.location = "detalle_reserva.php?uuid=" + uuid;
}

function modificarReserva(uuid) {
    window.location = "modificar_reserva.php?uuid=" + uuid;
}

function cancelarReserva(id) {
    Swal.fire({
        title: "¿Cancelar reserva?",
        text: "Esta acción no se puede revertir.",
        icon: "warning",
        showCancelButton: true,
        confirmButtonText: "Sí, cancelar",
        cancelButtonText: "No"
    }).then(res => {
        if (res.isConfirmed) {
            fetch(`../api/cancelar_reserva.php?id=${id}`)
            .then(r => r.json())
            .then(data => {
                Swal.fire("✓ Listo", data.message, "success");
                cargarReservas();
            })
            .catch(err => {
                Swal.fire("⚠️ Error", "No se pudo cancelar la reserva", "error");
            });
        }
    });
}

// ===============================
// CARGAR RESERVAS AL INICIO
// ===============================
cargarReservas();
