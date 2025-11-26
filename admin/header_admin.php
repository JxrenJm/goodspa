<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/funciones.php';

$userName = $_SESSION['user']['name'] ?? 'Administrador';
$userRole = strtoupper($_SESSION['user']['role'] ?? '');

$rolColors = [
    'ADMIN' => '#d946ef',
    'VENDEDOR' => '#06b6d4',
    'CLIENTE' => '#6b7280'
];
$rolColor = $rolColors[$userRole] ?? '#6b7280';
?>
<style>
  .navbar-admin-custom {
    background: linear-gradient(90deg, #d946ef 0%, #ec4899 50%, #c94d8e 100%);
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1), 0 0 20px rgba(217, 70, 239, 0.2);
    border-bottom: 3px solid #06b6d4;
    backdrop-filter: blur(10px);
  }

  .logo-neon-circle {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, #d946ef, #ec4899);
    box-shadow: 0 0 20px rgba(217, 70, 239, 0.6), 0 0 40px rgba(236, 72, 153, 0.4), inset 0 0 20px rgba(255, 255, 255, 0.2);
    animation: neon-glow 2s ease-in-out infinite;
    border: 2px solid rgba(255, 255, 255, 0.3);
    margin-right: 0.5rem;
  }

  .logo-neon-circle img {
    width: 80%;
    height: 80%;
    object-fit: contain;
    filter: drop-shadow(0 0 10px rgba(255, 255, 255, 0.8));
  }

  @keyframes neon-glow {
    0%, 100% { box-shadow: 0 0 20px rgba(217, 70, 239, 0.6), 0 0 40px rgba(236, 72, 153, 0.4), inset 0 0 20px rgba(255, 255, 255, 0.2); }
    50% { box-shadow: 0 0 30px rgba(217, 70, 239, 0.8), 0 0 60px rgba(236, 72, 153, 0.6), inset 0 0 30px rgba(255, 255, 255, 0.4); }
  }

  .navbar-admin-custom .navbar-brand {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-weight: 700;
    font-size: 1.3rem;
    color: white !important;
  }

  .navbar-admin-custom .navbar-brand:hover {
    transform: scale(1.05);
    transition: transform 0.3s ease;
  }

  .navbar-admin-custom .nav-link {
    color: rgba(255, 255, 255, 0.9) !important;
    font-weight: 600;
    transition: all 0.3s ease;
    padding: 0.5rem 1rem !important;
    border-radius: 8px;
  }

  .navbar-admin-custom .nav-link:hover {
    background: rgba(255, 255, 255, 0.2);
    color: white !important;
    transform: translateY(-2px);
  }

  .user-info {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding-left: 1rem;
    border-left: 2px solid rgba(255, 255, 255, 0.3);
  }

  .user-badge {
    background: linear-gradient(135deg, <?= $rolColor ?>, transparent);
    border: 2px solid rgba(255, 255, 255, 0.4);
    color: white;
    padding: 0.5rem 1rem;
    border-radius: 20px;
    font-weight: 700;
    font-size: 0.8rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
  }

  .user-name {
    color: white;
    font-weight: 600;
    font-size: 0.95rem;
  }

  .btn-logout-admin {
    background: linear-gradient(135deg, #fbbf24, #f97316);
    border: none;
    color: white;
    font-weight: 700;
    border-radius: 8px;
    padding: 0.6rem 1.2rem;
    transition: all 0.3s ease;
    box-shadow: 0 4px 12px rgba(251, 191, 36, 0.3);
  }

  .btn-logout-admin:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 18px rgba(251, 191, 36, 0.4);
    color: white;
  }

  .navbar-toggler-admin {
    border-color: rgba(255, 255, 255, 0.3);
  }

  .navbar-toggler-admin:focus {
    box-shadow: 0 0 0 0.25rem rgba(255, 255, 255, 0.25);
  }

  @media (max-width: 768px) {
    .user-info {
      padding-left: 0;
      border-left: none;
      margin-top: 1rem;
      padding-top: 1rem;
      border-top: 1px solid rgba(255, 255, 255, 0.2);
      width: 100%;
      justify-content: space-between;
      flex-wrap: wrap;
    }

    .navbar-admin-custom .navbar-brand {
      font-size: 1.1rem;
    }

    .navbar-admin-custom .nav-link {
      padding: 0.75rem 0 !important;
    }

    .logo-neon-circle {
      width: 50px;
      height: 50px;
    }
  }
</style>

<nav class="navbar navbar-expand-lg navbar-admin-custom">
  <div class="container-fluid">
    <a class="navbar-brand" href="dashboard.php">
      <div class="logo-neon-circle">
        <img src="../assets/img/logo.png" alt="GoodSPA Logo">
      </div>
      <span>GoodSPA</span>
    </a>
    
    <button class="navbar-toggler navbar-toggler-admin" type="button" data-bs-toggle="collapse" data-bs-target="#navAdmin" aria-controls="navAdmin" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="navAdmin">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <li class="nav-item">
          <a class="nav-link" href="dashboard.php">📊 Dashboard</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="reservas.php">📋 Reservas</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="calendario_admin.php">📅 Calendario</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="trabajadoras.php">👩‍💼 Trabajadoras</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="usuarios.php">👥 Usuarios</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="notificaciones.php">🔔 Notificaciones</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="ajustes.php">⚙️ Ajustes</a>
        </li>
      </ul>

      <div class="user-info">
        <div class="user-badge"><?= htmlspecialchars($userRole) ?></div>
        <div class="user-name"><?= htmlspecialchars($userName) ?></div>
        <a href="../logout.php" class="btn btn-logout-admin">🚪 Salir</a>
      </div>
    </div>
  </div>
</nav>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<style>
  .navbar-admin-custom {
    background: linear-gradient(90deg, #9b28c9 0%, #c94d8e 100%);
    box-shadow: 0 8px 24px rgba(155, 40, 201, 0.15);
    border-bottom: 3px solid #fbbf24;
  }

  .navbar-admin-custom .navbar-brand {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    font-weight: 700;
    font-size: 1.25rem;
    color: white !important;
  }

  .navbar-admin-custom .navbar-brand img {
    height: 45px;
    filter: drop-shadow(0 2px 4px rgba(255, 255, 255, 0.2));
  }

  .navbar-admin-custom .nav-link {
    color: rgba(255, 255, 255, 0.9) !important;
    font-weight: 600;
    transition: all 0.3s ease;
    position: relative;
  }

  .navbar-admin-custom .nav-link:hover {
    color: #fbbf24 !important;
  }

  .navbar-admin-custom .nav-link::after {
    content: '';
    position: absolute;
    bottom: -5px;
    left: 0;
    width: 0;
    height: 2px;
    background: #fbbf24;
    transition: width 0.3s ease;
  }

  .navbar-admin-custom .nav-link:hover::after {
    width: 100%;
  }

  .user-info {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding-left: 1rem;
    border-left: 2px solid rgba(255, 255, 255, 0.3);
  }

  .user-badge {
    background: <?= $rolColor ?>;
    color: white;
    padding: 0.5rem 1rem;
    border-radius: 12px;
    font-weight: 700;
    font-size: 0.8rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
  }

  .user-name {
    color: white;
    font-weight: 600;
  }

  .btn-logout-admin {
    background: linear-gradient(135deg, #fbbf24, #f97316);
    border: none;
    color: white;
    font-weight: 700;
    border-radius: 8px;
    padding: 0.6rem 1.2rem;
    transition: all 0.3s ease;
    box-shadow: 0 4px 12px rgba(251, 191, 36, 0.3);
  }

  .btn-logout-admin:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 18px rgba(251, 191, 36, 0.4);
    color: white;
  }

  .navbar-toggler-admin {
    border-color: rgba(255, 255, 255, 0.3);
  }

  .navbar-toggler-admin:focus {
    box-shadow: 0 0 0 0.25rem rgba(255, 255, 255, 0.25);
  }

  .navbar-toggler-admin .navbar-toggler-icon {
    background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 30 24'%3e%3cpath stroke='white' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M6 7h12M6 12h12M6 17h12'/%3e%3c/svg%3e");
  }

  @media (max-width: 768px) {
    .user-info {
      padding-left: 0;
      border-left: none;
      margin-top: 1rem;
      padding-top: 1rem;
      border-top: 1px solid rgba(255, 255, 255, 0.2);
      width: 100%;
      justify-content: space-between;
    }

    .navbar-admin-custom .navbar-brand {
      font-size: 1.1rem;
    }

    .navbar-admin-custom .nav-link {
      padding: 0.75rem 0 !important;
    }
  }
</style>

<nav class="navbar navbar-expand-lg navbar-admin-custom">
  <div class="container-fluid">
    <a class="navbar-brand" href="dashboard.php">
      <img src="../assets/img/logo.png" alt="GoodSPA Logo">
      <span>GoodSPA</span>
    </a>
    
    <button class="navbar-toggler navbar-toggler-admin" type="button" data-bs-toggle="collapse" data-bs-target="#navAdmin" aria-controls="navAdmin" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="navAdmin">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <li class="nav-item">
          <a class="nav-link" href="dashboard.php">
            📊 Dashboard
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="reservas.php">
            📋 Reservas
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="calendario_admin.php">
            📅 Calendario
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="trabajadoras.php">
            👩‍💼 Trabajadoras
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="usuarios.php">
            👥 Usuarios
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="notificaciones.php">
            🔔 Notificaciones
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="ajustes.php">
            ⚙️ Ajustes
          </a>
        </li>
      </ul>

      <div class="user-info">
        <div class="user-badge"><?= htmlspecialchars($userRole) ?></div>
        <div class="user-name"><?= htmlspecialchars($userName) ?></div>
        <a href="../logout.php" class="btn btn-logout-admin">
          Cerrar sesión
        </a>
      </div>
    </div>
  </div>
</nav>
