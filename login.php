<?php
// login.php - GoodSPA LOGIN
session_start();
if (isset($_SESSION['user'])) {
  header("Location: admin/dashboard.php");
  exit;
}
// Cargar helpers y conexión para comprobar existencia de admin
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/funciones.php';
?>
<!doctype html>
<html lang="es-PE">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>GoodSPA — Iniciar Sesión</title>
  <meta http-equiv="content-language" content="es-PE">

  <!-- Bootstrap -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

  <!-- SweetAlert2 -->
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

  <style>
    body {
      background: linear-gradient(135deg, #e0c3fc 0%, #8ec5fc 100%);
      height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      font-family: Arial, Helvetica, sans-serif;
    }

    .login-card {
      width: 100%;
      max-width: 420px;
      background: rgba(255,255,255,0.8);
      backdrop-filter: blur(12px);
      border-radius: 14px;
      padding: 30px;
      box-shadow: 0 8px 25px rgba(0,0,0,0.15);
      animation: fadeIn 0.7s ease;
    }

    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(20px); }
      to { opacity: 1; transform: translateY(0); }
    }

    .logo {
      width: 80px;
      height: 80px;
      border-radius: 50%;
      object-fit: cover;
      margin-bottom: 10px;
      box-shadow: 0 2px 10px rgba(0,0,0,0.15);
    }

    .btn-primary {
      background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%);
      border: none;
      transition: 0.2s;
    }
    .btn-primary:hover {
      transform: scale(1.03);
      box-shadow: 0 3px 12px rgba(0,0,0,0.2);
    }

    .form-control {
      border-radius: 10px;
    }

    a {
      text-decoration: none;
    }
  </style>
</head>

<body>

<div class="login-card">

  <div class="text-center">
    <img src="assets/img/logo.png" class="logo" alt="Logo">
    <h2 class="fw-bold">GoodSPA</h2>
    <p class="text-muted">Acceso administrativo</p>
  </div>

  <?php
  // Mostrar enlace de registro si no existe admin
  try {
    $pdo = \Database::connection();
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role = 'admin'");
    $stmt->execute();
    $adminCount = (int)$stmt->fetchColumn();
  } catch (Exception $e) { $adminCount = 0; }
  ?>

  <form id="formLogin" accept-charset="utf-8">
    <div class="mb-3">
      <label class="form-label">Usuario (email)</label>
      <input type="email" name="email" class="form-control form-control-lg" placeholder="admin@goodspa.test" required autocomplete="username">
    </div>

    <div class="mb-3">
      <label class="form-label">Contraseña</label>
      <input type="password" name="password" class="form-control form-control-lg" placeholder="••••••••" required>
    </div>

    <button class="btn btn-primary btn-lg w-100 mt-2">Iniciar sesión</button>
  </form>

  <div class="text-center mt-3">
    <a href="index.php" class="text-dark">← Volver al calendario</a>
    <?php if ($adminCount === 0): ?>
      <div class="mt-2"><a href="register.php" class="btn btn-link">Registrar administrador</a></div>
    <?php endif; ?>
  </div>

</div>

<script>
document.getElementById('formLogin').addEventListener('submit', function(e) {
  e.preventDefault();

  const fd = new FormData(e.target);

  fetch("api/login.php", {
    method: "POST",
    body: fd
  })
  .then(r => r.json())
  .then(res => {
    if (res.ok) {

      Swal.fire({
        icon: 'success',
        title: 'Bienvenido',
        text: 'Acceso correcto. Redirigiendo...',
        timer: 1500,
        showConfirmButton: false
      });

      setTimeout(() => {
        window.location.href = "admin/dashboard.php";
      }, 1500);

    } else {
      Swal.fire({
        icon: 'error',
        title: 'Error de acceso',
        text: res.error || res.msg || "Credenciales incorrectas"
      });
    }
  })
  .catch(err => {
    Swal.fire({
      icon: 'error',
      title: 'Error',
      text: "No se pudo conectar al servidor"
    });
  });
});
</script>

</body>
</html>
