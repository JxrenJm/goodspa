<?php
session_start();
require_once "../config/database.php";
require_once "../config/funciones.php";

require_admin_or_vendedor();
$pdo = Database::connection();

// Obtener notificaciones
$stmt = $pdo->query("
    SELECT id, type, payload, is_read, created_at
    FROM notifications
    ORDER BY created_at DESC
");
$notificaciones = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es-PE">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Notificaciones — GoodSPA</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="../assets/css/admin.css" rel="stylesheet">
<link href="../assets/css/admin-notificaciones.css" rel="stylesheet">
</head>
<body class="bg-notificaciones">

<?php include "header_admin.php"; ?>

<div class="container-fluid py-5">
    <div class="notifications-header mb-5">
        <h3 class="page-title">
            🔔 Notificaciones
        </h3>
        <p class="subtitle">Gestiona todas tus notificaciones del sistema</p>
    </div>

        <div class="notif-filters mb-4">
            <button id="marcarTodo" class="btn btn-primary">
                ✓ Marcar todas como leídas
            </button>
        </div>
    </div>

    <?php if (empty($notificaciones)): ?>
        <div class="empty-state text-center py-5">
            <p class="text-muted mb-0">🗂️ No hay notificaciones por ahora</p>
        </div>
    <?php else: ?>
        <div class="notifications-container">
            <?php foreach ($notificaciones as $n): 
                $payload = json_decode($n["payload"], true);
                $iconMap = [
                    'reservation' => '📅',
                    'payment' => '💳',
                    'worker' => '👩‍💼',
                    'system' => '⚙️'
                ];
                $icon = $iconMap[$n["type"]] ?? '🔔';
            ?>
            <div 
                class="notification-card <?php echo !$n["is_read"] ? 'unread' : ''; ?>"
                data-id="<?= $n["id"] ?>"
            >
                <div class="notification-header">
                    <div class="notification-meta">
                        <span class="notification-icon"><?= $icon ?></span>
                        <div class="notification-info">
                            <h5 class="notification-title">
                                <?= htmlspecialchars($n["type"]) ?>
                                <?php if (!$n["is_read"]): ?>
                                    <span class="unread-indicator pulse">•</span>
                                <?php endif; ?>
                            </h5>
                            <small class="notification-time">
                                <?= date("d/m/Y H:i", strtotime($n["created_at"])) ?>
                            </small>
                        </div>
                    </div>
                </div>

                <div class="notification-content">
                    <div class="notification-details">
                        <?php if (is_array($payload)): ?>
                            <?php foreach (array_slice($payload, 0, 3) as $key => $value): ?>
                                <div class="detail-row">
                                    <span class="detail-key"><?= htmlspecialchars(ucfirst($key)) ?>:</span>
                                    <span class="detail-value"><?= htmlspecialchars(is_array($value) ? json_encode($value) : substr((string)$value, 0, 50)) ?></span>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="notification-actions">
                    <?php if (!$n["is_read"]): ?>
                        <button class="btn-notif-action marcar-leido">
                            ✓ Marcar como leída
                        </button>
                    <?php endif; ?>
                    <button class="btn-notif-action btn-danger eliminar-noti">
                        🗑️ Eliminar
                    </button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
// -----------------------
// MARCAR UNA NOTIFICACIÓN
// -----------------------
$(".marcar-leido").click(function() {
    const card = $(this).closest(".list-group-item");
    const id = card.data("id");

    $.post("services/notificaciones_marcar.php", { id: id }, function() {
        card.find(".badge-unread").remove();
        card.removeClass("border-danger");
        card.find(".marcar-leido").remove();
    });
});

// -----------------------
// MARCAR TODAS COMO LEÍDAS
// -----------------------
$("#marcarTodo").click(function() {
    $.post("services/notificaciones_marcar_todo.php", function() {
        $(".badge-unread").remove();
        $(".border-danger").removeClass("border-danger");
        $(".marcar-leido").remove();
    });
});

// -----------------------
// ELIMINAR UNA NOTIFICACIÓN
// -----------------------
$(".eliminar-noti").click(function() {
    const card = $(this).closest(".list-group-item");
    const id = card.data("id");

    if (!confirm("¿Eliminar esta notificación?")) return;

    $.post("services/notificaciones_eliminar.php", { id: id }, function() {
        card.fadeOut(300, () => card.remove());
    });
});
</script>

</body>
</html>
