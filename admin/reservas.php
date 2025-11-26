<?php
session_start();
require_once "../config/database.php";
require_once "../config/funciones.php";
require_admin_or_vendedor();
$pdo = Database::connection();
?>
<!DOCTYPE html>
<html lang="es-PE">
<head>
    <meta charset="UTF-8">
    <title>Reservas — GoodSPA</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Estilos personalizados -->
    <link href="../assets/css/admin.css" rel="stylesheet">
    <link href="../assets/css/admin-reservas.css" rel="stylesheet">
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="bg-reservas">
    <?php include "header_admin.php"; ?>
    <div class="container-fluid py-5">
        <!-- Encabezado -->
        <div class="reservas-header mb-5">
            <h3 class="page-title">📋 Gestión de Reservas</h3>
            <p class="subtitle">Visualiza, filtra y gestiona todas las reservas del spa</p>
        </div>

        <!-- Filtros -->
        <div class="filters-card mb-4">
            <h6 class="filters-title">🔍 Filtros Rápidos</h6>
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Estado</label>
                    <select class="form-select" id="filtroEstado">
                        <option value="">Todos los estados</option>
                        <option value="PENDIENTE">⏳ Pendiente</option>
                        <option value="CONFIRMADA">✓ Confirmada</option>
                        <option value="CANCELADA">✕ Cancelada</option>
                        <option value="TERMINADA">✓ Terminada</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Trabajadora</label>
                    <select class="form-select" id="filtroWorker">
                        <option value="">Todas las trabajadoras</option>
                        <?php
                        $workers = $pdo->query("SELECT id, name FROM workers WHERE active=1")->fetchAll(PDO::FETCH_ASSOC);
                        foreach ($workers as $w) {
                            echo "<option value='{$w['id']}'>👩‍💼 {$w['name']}</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Fecha</label>
                    <input type="date" id="filtroFecha" class="form-control">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Buscar cliente</label>
                    <input type="text" id="filtroCliente" class="form-control" placeholder="Nombre / correo">
                </div>
            </div>
        </div>

        <!-- Tabla de reservas -->
        <div class="reservas-card">
            <table class="table-reservas" id="tablaReservas">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Cliente</th>
                        <th>Trabajadora</th>
                        <th>Fecha</th>
                        <th>Hora</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody id="reservasBody">
                    <tr>
                        <td colspan="7" class="text-center py-4">⏳ Cargando reservas...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- jQuery y Scripts personalizados -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="../assets/js/reservas.js"></script>
</body>
</html>
