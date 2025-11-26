<?php
// register.php — Registro de usuario inicial (admin/vendedor)
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/funciones.php';

$pdo = \Database::connection();

// Contar admins existentes
$stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role = 'admin'");
$stmt->execute();
$adminCount = (int)$stmt->fetchColumn();

iniciar_sesion();
// Si ya existen 2 admins y no hay sesión admin, redirigir a login (registro público ya no permitido)
if ($adminCount >= 2 && (!isset($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'admin')) {
  header('Location: login.php');
  exit;
}

$isAdmin = (isset($_SESSION['user']) && ($_SESSION['user']['role'] ?? '') === 'admin');
?>
<!doctype html>
<html lang="es-PE">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Registrar usuario — GoodSPA</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="p-4">
  <div class="container" style="max-width:620px">
    <h3>
      <?php if (!$isAdmin && $adminCount === 0): ?>Registrar administrador inicial
      <?php elseif (!$isAdmin): ?>Registrar administrador
      <?php else: ?>Registrar usuario
      <?php endif; ?>
    </h3>
    <p class="text-muted">
      <?php if (!$isAdmin && $adminCount === 0): ?>Cree la cuenta de administrador principal.
      <?php elseif (!$isAdmin): ?>Aquí puedes crear la cuenta de administrador (máx. 2 total).
      <?php else: ?>Crea un vendedor o administrador (si aún faltan admins).
      <?php endif; ?>
    </p>

    <form id="formRegister">
      <div class="mb-2">
        <label class="form-label">Nombre completo</label>
        <input type="text" name="name" class="form-control" required>
      </div>
      <div class="mb-2">
        <label class="form-label">Correo electrónico</label>
        <input type="email" name="email" class="form-control" required>
      </div>
      <div class="mb-2">
        <label class="form-label">Contraseña</label>
        <input type="password" name="password" class="form-control" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Rol</label>
        <select name="role" class="form-select">
          <?php if (!$isAdmin): ?>
            <!-- Registro público: solo permitir crear admins (máx 2) -->
            <option value="admin">Administrador</option>
          <?php else: ?>
            <!-- Admin logueado: puede crear vendedores; si faltan admins, mostrar opción -->
            <option value="vendedor">Vendedor</option>
            <?php if ($adminCount < 2): ?>
              <option value="admin">Administrador</option>
            <?php endif; ?>
          <?php endif; ?>
        </select>
      </div>

      <button class="btn btn-primary">Crear usuario</button>
      <a href="login.php" class="btn btn-link">Volver</a>
    </form>
  </div>

  <script>
    document.getElementById('formRegister').addEventListener('submit', async function(e){
      e.preventDefault();
      const fd = new FormData(e.target);
      try {
        const res = await fetch('api/register_user.php', { method: 'POST', body: fd });
        const j = await res.json();
        if (j.ok) {
          Swal.fire({ icon:'success', title:'Usuario creado', text: j.message });
          setTimeout(()=> location.href = 'admin/dashboard.php', 900);
        } else {
          Swal.fire({ icon:'error', title:'Error', text: j.error || j.message || 'No fue posible crear el usuario' });
        }
      } catch (err) {
        Swal.fire({ icon:'error', title:'Error', text: 'No se pudo conectar con el servidor.' });
      }
    });
  </script>
  
    <?php if ($isAdmin): ?>
    <hr>
    <div class="container" style="max-width:620px; margin-top:18px">
      <h4>Registrar trabajadora</h4>
      <p class="small text-muted">Crear trabajadoras que estarán disponibles para reservas.</p>
      <form id="formWorker">
        <div class="row g-2">
          <div class="col-md-4">
            <label class="form-label">Código</label>
            <input name="code" class="form-control" required>
          </div>
          <div class="col-md-8">
            <label class="form-label">Nombre</label>
            <input name="name" class="form-control" required>
          </div>
        </div>
        <div class="mt-3">
          <button class="btn btn-primary">Crear trabajadora</button>
        </div>
      </form>
    </div>

    <script>
      document.getElementById('formWorker').addEventListener('submit', async function(e){
        e.preventDefault();
        const fd = new FormData(e.target);
        try {
          const res = await fetch('api/create_worker.php', { method: 'POST', body: fd });
          const j = await res.json();
          if (j.ok) {
            Swal.fire({icon:'success', title:'Trabajadora creada', text: j.message});
            setTimeout(()=> location.href = 'admin/trabajadoras.php', 900);
          } else {
            Swal.fire({icon:'error', title:'Error', text: j.error || j.message});
          }
        } catch (err) {
          Swal.fire({icon:'error', title:'Error', text:'No se pudo conectar con el servidor.'});
        }
      });
    </script>
    <?php endif; ?>
</body>
</html>
