<?php
// admin/dashboard.php
session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/funciones.php';

require_admin();

$pdo = Database::connection();

// --- Métricas principales ---
try {
    // Total reservas
    $stmt = $pdo->query("SELECT COUNT(*) AS total FROM reservations");
    $total = (int)$stmt->fetchColumn();

    // Pendientes
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE status = 'PENDIENTE'");
    $stmt->execute(); $pendientes = (int)$stmt->fetchColumn();

    // Confirmadas
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE status = 'CONFIRMADA'");
    $stmt->execute(); $confirmadas = (int)$stmt->fetchColumn();

    // Canceladas
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE status = 'CANCELADA'");
    $stmt->execute(); $canceladas = (int)$stmt->fetchColumn();

    // Próximas 5 reservas ordenadas por date+hour
    $stmt = $pdo->prepare("
        SELECT r.id, r.uuid, r.client_name, r.date, r.hour, r.status, w.name AS worker_name
        FROM reservations r
        LEFT JOIN workers w ON w.id = r.worker_id
        WHERE r.date >= CURDATE()
        ORDER BY r.date ASC, r.hour ASC
        LIMIT 5
    ");
    $stmt->execute();
    $prox = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Trabajadoras activas
    $workers = $pdo->query("SELECT id, code, name FROM workers WHERE active = 1 ORDER BY code ASC")->fetchAll(PDO::FETCH_ASSOC);

    // Notificaciones (no leídas primero)
    $notis = obtenerNotificacionesAdmin($pdo, 10);
    $not_unread = array_reduce($notis, function($acc, $n){ return $acc + ((int)!$n['is_read']); }, 0);

} catch (Exception $e) {
    $error = $e->getMessage();
}
?>
<!doctype html>
<html lang="es-PE">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Dashboard — GoodSPA</title>

  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Admin Dashboard CSS -->
  <link href="../assets/css/admin-dashboard.css" rel="stylesheet">
  <!-- SweetAlert2 -->
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="bg-dashboard">

<?php include "header_admin.php"; ?>

<div class="container py-5">

  <?php if(isset($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
      <strong>⚠️ Error:</strong> <?= htmlspecialchars($error) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
  <?php endif; ?>

  <!-- MÉTRICAS PRINCIPALES -->
  <h3 class="section-title">📊 Resumen General</h3>
  
  <div class="row g-4 mb-5">
    <div class="col-12 col-sm-6 col-lg-3">
      <div class="card-metric metric-total">
        <div class="card-metric-icon">📋</div>
        <h4><?= number_format($total) ?></h4>
        <p>Total de Reservas</p>
      </div>
    </div>

    <div class="col-12 col-sm-6 col-lg-3">
      <div class="card-metric metric-pending">
        <div class="card-metric-icon">⏳</div>
        <h4><?= number_format($pendientes) ?></h4>
        <p>Pendientes de Confirmación</p>
      </div>
    </div>

    <div class="col-12 col-sm-6 col-lg-3">
      <div class="card-metric metric-confirmed">
        <div class="card-metric-icon">✅</div>
        <h4><?= number_format($confirmadas) ?></h4>
        <p>Confirmadas</p>
      </div>
    </div>

    <div class="col-12 col-sm-6 col-lg-3">
      <div class="card-metric metric-canceled">
        <div class="card-metric-icon">❌</div>
        <h4><?= number_format($canceladas) ?></h4>
        <p>Canceladas</p>
      </div>
    </div>
  </div>

  <!-- PRÓXIMAS RESERVAS -->
  <h3 class="section-title">📅 Próximas Reservas</h3>
          <div class="card p-3">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <h5 class="mb-0">Próximas reservas</h5>
              <a href="reservas.php" class="small-muted">Ver todas</a>
            </div>

  <div class="row g-4 mb-5">
    <div class="col-12 col-lg-8">
      <div class="card-reservas">
        <div class="card-header">🗓️ Próximas Citas</div>
        <div class="card-body">
          <?php if (count($prox) === 0): ?>
            <p class="text-muted text-center py-4">No hay reservas próximas.</p>
          <?php else: ?>
            <?php foreach($prox as $r): ?>
              <div class="reserva-item">
                <div class="reserva-time">
                  <?= fecha_legible($r['date']) ?> — <?= hora_legible($r['hour']) ?>
                </div>
                <div class="reserva-details">
                  <strong><?= htmlspecialchars($r['client_name']) ?></strong> con 
                  <em><?= htmlspecialchars($r['worker_name']) ?></em>
                </div>
                <span class="badge badge-<?= strtolower($r['status']) === 'pendiente' ? 'pending' : (strtolower($r['status']) === 'confirmada' ? 'confirmed' : (strtolower($r['status']) === 'cancelada' ? 'canceled' : 'completed')) ?>">
                  <?= htmlspecialchars($r['status']) ?>
                </span>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="col-12 col-lg-4">
      <!-- TRABAJADORAS ACTIVAS -->
      <h3 class="section-title" style="font-size: 1.2rem; margin-bottom: 1rem;">👩‍💼 Trabajadoras</h3>
      <div class="card-reservas" style="margin-bottom: 1.5rem;">
        <div class="card-body" style="padding: 1rem;">
          <?php if (count($workers) === 0): ?>
            <p class="text-muted text-center py-3">No hay trabajadoras activas.</p>
          <?php else: ?>
            <div class="table-responsive">
              <table class="table-workers" style="font-size: 0.9rem;">
                <tbody>
                  <?php foreach($workers as $w): ?>
                    <tr>
                      <td style="border: none; padding: 0.75rem 0;">
                        <span class="worker-active">●</span>
                        <strong><?= htmlspecialchars($w['code']) ?></strong><br>
                        <small style="color: #6b7280;"><?= htmlspecialchars($w['name']) ?></small>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- NOTIFICACIONES RECIENTES -->
      <h3 class="section-title" style="font-size: 1.2rem; margin-bottom: 1rem;">🔔 Notificaciones</h3>
      <?php if (count($notis) === 0): ?>
        <p class="text-muted text-center py-4">No hay notificaciones.</p>
      <?php else: ?>
        <?php foreach($notis as $n): ?>
          <?php $payload = is_string($n['payload']) ? json_decode($n['payload'], true) : $n['payload']; ?>
          <div class="notif-card<?= $n['is_read'] ? '' : ' unread' ?>">
            <div class="notif-type"><?= htmlspecialchars($n['type']) ?></div>
            <div class="notif-text">
              <?= htmlspecialchars($payload['cliente'] ?? $payload['reserva_id'] ?? 'Notificación del sistema') ?>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>

</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
  // Marcar notificación como leída
  async function marcarLeida(id) {
    try {
      const res = await fetch('../api/notificaciones_marcar_leido.php', {
        method: 'POST',
        headers: {'Content-Type':'application/json'},
        body: JSON.stringify({id: id})
      });
      const j = await res.json();
      if (j.ok) location.reload();
      else alert('No se pudo marcar leída');
    } catch(e) {
      console.error(e);
    }
  }
</script>
</body>
</html>
