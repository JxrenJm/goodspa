<?php
session_start();
require_once "../config/database.php";
require_once "../config/funciones.php";
require_admin_or_vendedor();

if (!isset($_GET['uuid'])) {
    die("Falta UUID de reserva.");
}

$uuid = $_GET['uuid'];

$db = new Database();
$pdo = $db->getConnection();

// Obtener reserva actual
$stmt = $pdo->prepare("
    SELECT r.*, w.name AS worker_name
    FROM reservations r
    INNER JOIN workers w ON r.worker_id = w.id
    WHERE r.uuid = ?
    LIMIT 1
");
$stmt->execute([$uuid]);
$reserva = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$reserva) {
    die("Reserva no encontrada.");
}

// Solicitudes de modificación
$stmt2 = $pdo->prepare("
    SELECT * FROM modification_requests 
    WHERE reservation_id = ?
    ORDER BY id DESC
");
$stmt2->execute([$reserva['id']]);
$solicitudes = $stmt2->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Modificar Reserva</title>
    <link rel="stylesheet" href="../assets/libs/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/libs/sweetalert2/sweetalert2.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>

<body class="bg-light">
<?php include "header_admin.php"; ?>

<div class="container py-4">

    <h3 class="fw-bold mb-4">✏ Modificar Reserva</h3>

    <!-- DATOS DEL CLIENTE -->
    <div class="card shadow mb-4">
        <div class="card-header bg-primary text-white fw-bold">
            Datos del Cliente
        </div>
        <div class="card-body">
            <p><strong>Nombre:</strong> <?= $reserva['client_name'] ?></p>
            <p><strong>Documento:</strong> <?= $reserva['client_doc'] ?></p>
            <p><strong>Correo:</strong> <?= $reserva['client_email'] ?></p>
            <p><strong>Teléfono:</strong> <?= $reserva['client_phone'] ?></p>
        </div>
    </div>

    <!-- FORMULARIO DE MODIFICACIÓN -->
    <div class="card shadow mb-4">
        <div class="card-header bg-success text-white fw-bold">
            Modificar Datos de la Reserva
        </div>
        <div class="card-body">

            <form id="formModificar">

                <input type="hidden" name="uuid" value="<?= $uuid ?>">

                <div class="row g-3">

                    <div class="col-md-4">
                        <label class="form-label">Fecha</label>
                        <input type="date" name="date" id="date" class="form-control" value="<?= $reserva['date'] ?>">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Hora</label>
                        <select name="hour" id="hour" class="form-select">
                            <?php
                                for ($h = 7; $h <= 20; $h++) {
                                    if ($h == 13 || $h == 14) continue; // sin almuerzo
                                    $selected = ($h == $reserva['hour']) ? "selected" : "";
                                    echo "<option value='$h' $selected>$h:00</option>";
                                }
                            ?>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Duración (horas)</label>
                        <select name="duration_hours" id="duration_hours" class="form-select">
                            <?php
                                for ($d = 1; $d <= 4; $d++) {
                                    $sel = ($d == $reserva['duration_hours']) ? "selected" : "";
                                    echo "<option value='$d' $sel>$d h</option>";
                                }
                            ?>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Trabajadora</label>
                        <select name="worker_id" id="worker_id" class="form-select">
                            <?php
                                $workers = $pdo->query("SELECT id, name FROM workers WHERE active=1")->fetchAll();
                                foreach ($workers as $w) {
                                    $sel = ($w['id'] == $reserva['worker_id']) ? "selected" : "";
                                    echo "<option value='{$w['id']}' $sel>{$w['name']}</option>";
                                }
                            ?>
                        </select>
                    </div>

                    <div class="col-md-12">
                        <label class="form-label">Servicio / Notas</label>
                        <textarea name="service_description" id="service_description" class="form-control" rows="3"><?= $reserva['service_description'] ?></textarea>
                    </div>

                </div>

                <button type="submit" class="btn btn-success mt-4 w-100">Guardar Cambios</button>

            </form>

        </div>
    </div>

    <!-- SOLICITUDES DE MODIFICACIÓN -->
    <div class="card shadow">
        <div class="card-header bg-warning fw-bold">
            Solicitudes de Modificación del Cliente
        </div>

        <div class="card-body">

            <?php if (count($solicitudes) === 0): ?>
                <p class="text-muted">No hay solicitudes pendientes.</p>
            <?php else: ?>

                <?php foreach ($solicitudes as $s): ?>
                <div class="border p-3 rounded mb-3">

                    <p><strong>Solicitado por:</strong> <?= $s['requested_by_email'] ?></p>
                    <p><strong>Fecha/Hora nueva:</strong> 
                        <?= $s['new_date'] ?> <?= $s['new_hour'] ?>:00
                    </p>
                    <p><strong>Motivo:</strong> <?= $s['reason'] ?></p>
                    <p><strong>Estado:</strong> 
                        <span class="badge bg-<?= 
                            $s['status'] == 'PENDIENTE' ? 'warning' :
                            ($s['status'] == 'APROBADA' ? 'success' : 'danger')
                        ?>"><?= $s['status'] ?></span>
                    </p>

                    <?php if ($s['status'] == "PENDIENTE"): ?>
                        <button class="btn btn-success btn-sm" onclick="aprobar(<?= $s['id'] ?>)">Aprobar</button>
                        <button class="btn btn-danger btn-sm" onclick="rechazar(<?= $s['id'] ?>)">Rechazar</button>
                    <?php endif; ?>

                </div>
                <?php endforeach; ?>

            <?php endif; ?>

        </div>
    </div>

</div>

<script src="../assets/libs/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../assets/libs/sweetalert2/sweetalert2.all.min.js"></script>

<script>
// =======================
// GUARDAR CAMBIOS RESERVA
// =======================
document.getElementById("formModificar").addEventListener("submit", function(e){
    e.preventDefault();

    let datos = new FormData(this);

    fetch("../api/aceptar_modificacion.php?admin_direct=1", {
        method: "POST",
        body: datos
    })
    .then(r => r.json())
    .then(resp => {
        Swal.fire("Listo", resp.message, "success");
    });
});

// APROBAR SOLICITUD
function aprobar(id){
    fetch("../api/aceptar_modificacion.php?id=" + id)
    .then(r => r.json())
    .then(resp => {
        Swal.fire("Éxito", resp.message, "success").then(() => location.reload());
    });
}

// RECHAZAR SOLICITUD
function rechazar(id){
    fetch("../api/rechazar_modificacion.php?id=" + id)
    .then(r => r.json())
    .then(resp => {
        Swal.fire("Listo", resp.message, "info").then(() => location.reload());
    });
}
</script>

</body>
</html>
