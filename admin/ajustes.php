<?php
session_start();
require_once "../config/database.php";
require_once "../config/funciones.php";

require_admin();
$pdo = Database::connection();

// Obtener valores actuales
$stmt = $pdo->query("SELECT * FROM settings WHERE id = 1");
$settings = $stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es-PE">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Ajustes — GoodSPA</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="../assets/css/admin.css" rel="stylesheet">
<link href="../assets/css/admin-ajustes.css" rel="stylesheet">
</head>
<body class="bg-ajustes">

<?php include "header_admin.php"; ?>

<div class="container-fluid py-5">
    <div class="ajustes-header mb-5">
        <h3 class="page-title">⚙️ Configuración del Spa</h3>
        <p class="subtitle">Personaliza los ajustes generales de tu negocio</p>
    </div>

    <form id="formAjustes" enctype="multipart/form-data">

        <!-- INFORMACIÓN GENERAL -->
        <div class="settings-card mb-5">
            <div class="settings-header">
                <h5 class="settings-title">📝 Información del Spa</h5>
            </div>
            <div class="settings-body">
                <div class="form-row-2">
                    <div class="form-group">
                        <label class="form-label">Nombre del Spa</label>
                        <input type="text" name="spa_name" class="form-control" placeholder="Ej: GoodSPA" value="<?= htmlspecialchars($settings['spa_name'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Correo de contacto</label>
                        <input type="email" name="email" class="form-control" placeholder="contacto@goodspa.com" value="<?= htmlspecialchars($settings['email'] ?? '') ?>">
                    </div>
                </div>

                <div class="form-row-2">
                    <div class="form-group">
                        <label class="form-label">Teléfono</label>
                        <input type="text" name="phone" class="form-control" placeholder="+51 1 2345678" value="<?= htmlspecialchars($settings['phone'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Dirección</label>
                        <input type="text" name="address" class="form-control" placeholder="Calle Principal 123" value="<?= htmlspecialchars($settings['address'] ?? '') ?>">
                    </div>
                </div>

                <div class="form-row-3">
                    <div class="form-group">
                        <label class="form-label">Hora de Apertura</label>
                        <input type="number" min="0" max="23" name="open_hour" class="form-control" value="<?= htmlspecialchars($settings['open_hour'] ?? '08') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Hora de Cierre</label>
                        <input type="number" min="0" max="23" name="close_hour" class="form-control" value="<?= htmlspecialchars($settings['close_hour'] ?? '18') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Máx. Reservas/Día</label>
                        <input type="number" min="1" max="20" name="max_reservas_dia" class="form-control" value="<?= htmlspecialchars($settings['max_reservas_dia'] ?? '10') ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Mensaje Automático para Correos</label>
                    <textarea name="auto_message" class="form-control" rows="4" placeholder="Mensaje que se enviará automáticamente..."><?= htmlspecialchars($settings['auto_message'] ?? '') ?></textarea>
                </div>
            </div>
        </div>

        <!-- LOGO DEL SPA -->
        <div class="settings-card mb-5">
            <div class="settings-header">
                <h5 class="settings-title">🎨 Logo del Spa</h5>
            </div>
            <div class="card-body">

                <?php if ($settings["logo"]): ?>
                    <p>Logo actual:</p>
                    <img src="../<?= $settings['logo'] ?>" class="logo-preview mb-3">
                <?php endif; ?>

                <label class="form-label">Subir nuevo logo</label>
                <input type="file" name="logo" class="form-control">
            </div>
        </div>

        <!-- OPCIONES DEL SISTEMA -->
        <div class="settings-card mb-5">
            <div class="settings-header">
                <h5 class="settings-title">🔧 Opciones del Sistema</h5>
            </div>
            <div class="settings-body">
                <div class="form-group">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="notifications_enabled" id="notif_switch"
                            <?= isset($settings['notifications_enabled']) && $settings['notifications_enabled'] ? 'checked' : '' ?>>
                        <label class="form-check-label" for="notif_switch">
                            ✓ Activar notificaciones del sistema
                        </label>
                    </div>
                </div>

                <div class="form-group">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="maintenance_mode" id="maint_switch"
                            <?= isset($settings['maintenance_mode']) && $settings['maintenance_mode'] ? 'checked' : '' ?>>
                        <label class="form-check-label" for="maint_switch">
                            🔒 Modo mantenimiento
                        </label>
                    </div>
                </div>
            </div>
        </div>

        <button type="submit" class="btn btn-primary btn-lg w-100">
            💾 Guardar cambios
        </button>

    </form>

    <div id="resultado" class="mt-4"></div>

</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
$("#formAjustes").submit(function(e){
    e.preventDefault();

    let formData = new FormData(this);

    $.ajax({
        url: "services/ajustes_guardar.php",
        type: "POST",
        data: formData,
        contentType: false,
        processData: false,
        success: function(res) {
            Swal.fire({
                icon: 'success',
                title: '¡Guardado!',
                text: res,
                timer: 3000
            });
        },
        error: function(err) {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'No se pudieron guardar los cambios'
            });
        }
    });
});
</script>

</body>
</html>
