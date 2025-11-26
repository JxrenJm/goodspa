<?php
// admin/trabajadoras.php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/funciones.php';

require_admin();

$pdo = Database::connection();

// --- PROTECCIÓN: solo admin
// Ya validado con require_admin()

// ---- HANDLER AJAX (crear / editar / toggle / eliminar)
// ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json; charset=utf-8');
    $action = $_POST['action'];

    try {
        if ($action === 'create') {
            $code = trim($_POST['code'] ?? '');
            $name = trim($_POST['name'] ?? '');

            if ($name === '' || $code === '') {
                echo json_encode(['ok' => false, 'msg' => 'Código y nombre son obligatorios.']);
                exit;
            }

            // verificar unicidad del code
            $stmt = $pdo->prepare("SELECT id FROM workers WHERE code = ? LIMIT 1");
            $stmt->execute([$code]);
            if ($stmt->fetch()) {
                echo json_encode(['ok' => false, 'msg' => 'El código ya existe.']);
                exit;
            }

            $ins = $pdo->prepare("INSERT INTO workers (code, name, active) VALUES (?, ?, 1)");
            $ins->execute([$code, $name]);

            echo json_encode(['ok' => true, 'msg' => 'Trabajadora creada correctamente.']);
            exit;
        }

        if ($action === 'edit') {
            $id = intval($_POST['id'] ?? 0);
            $code = trim($_POST['code'] ?? '');
            $name = trim($_POST['name'] ?? '');
            $active = isset($_POST['active']) && $_POST['active'] === '1' ? 1 : 0;

            if ($id <= 0 || $name === '' || $code === '') {
                echo json_encode(['ok' => false, 'msg' => 'Faltan datos obligatorios.']);
                exit;
            }

            // verificar que exista y que el code no choque con otro id
            $stmt = $pdo->prepare("SELECT id FROM workers WHERE id = ?");
            $stmt->execute([$id]);
            if (!$stmt->fetch()) {
                echo json_encode(['ok' => false, 'msg' => 'Trabajadora no encontrada.']);
                exit;
            }

            $stmt = $pdo->prepare("SELECT id FROM workers WHERE code = ? AND id != ? LIMIT 1");
            $stmt->execute([$code, $id]);
            if ($stmt->fetch()) {
                echo json_encode(['ok'=>false, 'msg'=>'El código ya está en uso por otra trabajadora.']);
                exit;
            }

            $upd = $pdo->prepare("UPDATE workers SET code = ?, name = ?, active = ? WHERE id = ?");
            $upd->execute([$code, $name, $active, $id]);

            echo json_encode(['ok' => true, 'msg' => 'Trabajadora actualizada correctamente.']);
            exit;
        }

        if ($action === 'toggle') {
            $id = intval($_POST['id'] ?? 0);
            if ($id <= 0) {
                echo json_encode(['ok'=>false,'msg'=>'ID inválido']);
                exit;
            }
            // obtener estado actual
            $stmt = $pdo->prepare("SELECT active FROM workers WHERE id = ?");
            $stmt->execute([$id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                echo json_encode(['ok'=>false,'msg'=>'Trabajadora no encontrada']);
                exit;
            }
            $new = $row['active'] ? 0 : 1;
            $pdo->prepare("UPDATE workers SET active = ? WHERE id = ?")->execute([$new, $id]);
            echo json_encode(['ok'=>true,'active'=>$new,'msg'=>$new ? 'Activada' : 'Desactivada']);
            exit;
        }

        if ($action === 'delete') {
            $id = intval($_POST['id'] ?? 0);
            if ($id <= 0) {
                echo json_encode(['ok'=>false,'msg'=>'ID inválido']);
                exit;
            }
            // opcional: comprobar si tiene reservas vinculadas
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE worker_id = ?");
            $stmt->execute([$id]);
            $cnt = (int)$stmt->fetchColumn();
            if ($cnt > 0) {
                echo json_encode(['ok'=>false,'msg'=>'No se puede eliminar: existen reservas vinculadas a esta trabajadora. Desactívela si desea.']);
                exit;
            }
            $pdo->prepare("DELETE FROM workers WHERE id = ?")->execute([$id]);
            echo json_encode(['ok'=>true,'msg'=>'Trabajadora eliminada.']);
            exit;
        }

        echo json_encode(['ok'=>false,'msg'=>'Acción desconocida']);
        exit;

    } catch (Exception $e) {
        echo json_encode(['ok'=>false,'msg'=>'Error del servidor: ' . $e->getMessage()]);
        exit;
    }
}

// -----------------------------
// VISTA HTML (GET)
// -----------------------------
$workers = $pdo->query("SELECT id, code, name, active FROM workers ORDER BY code ASC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="es-PE">
<head>
  <meta charset="utf-8" />
  <title>Trabajadoras — GoodSPA</title>
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <link href="../assets/libs/bootstrap/css/bootstrap.min.css" rel="stylesheet" />
  <link href="../assets/css/admin-trabajadoras.css" rel="stylesheet" />
  <script src="../assets/libs/sweetalert2/sweetalert2.all.min.js"></script>
</head>
<body class="bg-trabajadoras">

<?php include "header_admin.php"; ?>

<div class="container py-5">

  <div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="page-title">👩‍💼 Gestión de Trabajadoras</h3>
    <div>
      <button class="btn btn-primary-custom" id="btnNuevo">➕ Nueva Trabajadora</button>
      <a href="dashboard.php" class="btn btn-secondary-custom">Volver</a>
    </div>
  </div>

  <!-- GRID DE TRABAJADORAS -->
  <div class="trabajadoras-grid" id="gridWorkers">
    <?php foreach($workers as $w): ?>
      <div class="worker-card" data-id="<?= $w['id'] ?>">
        <div class="worker-avatar">👩‍💼</div>
        <h5><?= htmlspecialchars($w['name']) ?></h5>
        <div class="worker-code"><?= htmlspecialchars($w['code']) ?></div>
        <div class="worker-status <?= $w['active'] ? 'status-active' : 'status-inactive' ?>">
          <?= $w['active'] ? '✓ Activa' : '✗ Inactiva' ?>
        </div>
        <div class="worker-actions">
          <button class="btn-action btn-edit" onclick="editarTrabajadora(<?= $w['id'] ?>)">✏️ Editar</button>
          <button class="btn-action btn-toggle" onclick="toggleTrabajadora(<?= $w['id'] ?>, <?= $w['active'] ? 'false' : 'true' ?>)">
            <?= $w['active'] ? '⊘ Desactivar' : '✓ Activar' ?>
          </button>
          <button class="btn-action btn-delete" onclick="eliminarTrabajadora(<?= $w['id'] ?>)">🗑️ Eliminar</button>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <?php if (count($workers) === 0): ?>
    <div class="empty-state">
      <svg>⭐</svg>
      <h4>No hay trabajadoras registradas</h4>
      <p>Crea tu primera trabajadora haciendo clic en el botón de arriba</p>
    </div>
  <?php endif; ?>

</div>

<!-- Modal crear/editar -->
<div class="modal fade" id="modalTrabajadora" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form id="formTrabajadora">
        <div class="modal-header">
          <h5 class="modal-title" id="modalTitulo">Nueva Trabajadora</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" id="workerId" value="">
          <div class="mb-3">
            <label class="form-label">Código</label>
            <input type="text" id="workerCode" class="form-control" placeholder="Ej: T001" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Nombre</label>
            <input type="text" id="workerName" class="form-control" placeholder="Nombre completo" required>
          </div>
          <div id="modalMsg"></div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary-custom" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-primary-custom">Guardar</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="../assets/libs/bootstrap/js/bootstrap.bundle.min.js"></script>
<script>
          <thead>
            <tr>
              <th>Código</th>
              <th>Nombre</th>
              <th>Estado</th>
              <th style="width:220px">Acciones</th>
            </tr>
          </thead>
          <tbody id="tbodyWorkers">
            <?php foreach($workers as $w): ?>
              <tr data-id="<?= $w['id'] ?>">
                <td><?= htmlspecialchars($w['code']) ?></td>
                <td><?= htmlspecialchars($w['name']) ?></td>
                <td>
                  <?php if ($w['active']): ?>
                    <span class="chip-active">Activo</span>
                  <?php else: ?>
                    <span class="chip-inactive">Inactivo</span>
                  <?php endif; ?>
                </td>
                <td>
                  <button class="btn btn-sm btn-outline-primary btn-edit" data-id="<?= $w['id'] ?>">Editar</button>
                  <button class="btn btn-sm btn-outline-secondary btn-toggle" data-id="<?= $w['id'] ?>"><?= $w['active'] ? 'Desactivar' : 'Activar' ?></button>
                  <button class="btn btn-sm btn-outline-danger btn-delete" data-id="<?= $w['id'] ?>">Eliminar</button>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (count($workers) === 0): ?>
              <tr><td colspan="4" class="text-center py-4">No hay trabajadoras registradas.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- Modal Crear / Editar -->
<div class="modal fade" id="modalWorker" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form id="formWorker">
        <div class="modal-header">
          <h5 class="modal-title" id="modalTitle">Nueva trabajadora</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="id" id="w_id" value="">
          <div class="mb-3">
            <label class="form-label">Código (ej: 01)</label>
            <input type="text" name="code" id="w_code" class="form-control" maxlength="10" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Nombre</label>
            <input type="text" name="name" id="w_name" class="form-control" required>
          </div>
          <div class="form-check">
            <input type="checkbox" class="form-check-input" id="w_active" checked>
            <label class="form-check-label" for="w_active">Activo</label>
          </div>
          <div id="modalMsg" class="mt-2"></div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-primary" id="w_submit">Guardar</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="../assets/libs/bootstrap/js/bootstrap.bundle.min.js"></script>

<script>
// referencias
const modalEl = new bootstrap.Modal(document.getElementById('modalWorker'));
const form = document.getElementById('formWorker');
const tbody = document.getElementById('tbodyWorkers');

// abrir modal nuevo
document.getElementById('btnNuevo').addEventListener('click', () => {
  document.getElementById('modalTitle').innerText = 'Nueva trabajadora';
  document.getElementById('w_id').value = '';
  document.getElementById('w_code').value = '';
  document.getElementById('w_name').value = '';
  document.getElementById('w_active').checked = true;
  document.getElementById('modalMsg').innerHTML = '';
  modalEl.show();
});

// editar
tbody.addEventListener('click', function(e) {
  if (e.target.classList.contains('btn-edit')) {
    const id = e.target.dataset.id;
    cargarYMostrar(id);
  } else if (e.target.classList.contains('btn-toggle')) {
    const id = e.target.dataset.id;
    toggleActive(id);
  } else if (e.target.classList.contains('btn-delete')) {
    const id = e.target.dataset.id;
    eliminar(id);
  }
});

const modal = new bootstrap.Modal(document.getElementById('modalTrabajadora'));
const form = document.getElementById('formTrabajadora');

// Nuevo
document.getElementById('btnNuevo').addEventListener('click', () => {
  document.getElementById('modalTitulo').innerText = 'Nueva Trabajadora';
  form.reset();
  document.getElementById('workerId').value = '';
  modal.show();
});

// Editar
async function editarTrabajadora(id) {
  try {
    const res = await fetch(location.pathname, {
      method: 'POST',
      headers: {'Content-Type': 'application/x-www-form-urlencoded'},
      body: `action=fetch&id=${id}`
    });
    const j = await res.json();
    if (!j.ok) return Swal.fire('Error', j.msg, 'error');
    
    document.getElementById('modalTitulo').innerText = 'Editar Trabajadora';
    document.getElementById('workerId').value = j.worker.id;
    document.getElementById('workerCode').value = j.worker.code;
    document.getElementById('workerName').value = j.worker.name;
    modal.show();
  } catch (e) {
    Swal.fire('Error', 'No se pudo obtener los datos', 'error');
  }
}

// Guardar
form.addEventListener('submit', async (e) => {
  e.preventDefault();
  const id = document.getElementById('workerId').value;
  const code = document.getElementById('workerCode').value.trim();
  const name = document.getElementById('workerName').value.trim();

  if (!code || !name) {
    Swal.fire('Error', 'Completa todos los campos', 'warning');
    return;
  }

  const action = id ? 'edit' : 'create';
  const params = new URLSearchParams();
  params.append('action', action);
  if (id) params.append('id', id);
  params.append('code', code);
  params.append('name', name);

  try {
    const res = await fetch(location.pathname, {
      method: 'POST',
      headers: {'Content-Type': 'application/x-www-form-urlencoded'},
      body: params.toString()
    });
    const j = await res.json();
    if (j.ok) {
      Swal.fire('Listo', j.msg, 'success').then(() => location.reload());
    } else {
      Swal.fire('Error', j.msg, 'error');
    }
  } catch (e) {
    Swal.fire('Error', 'Fallo de comunicación', 'error');
  }
});

// Toggle
async function toggleTrabajadora(id, estado) {
  try {
    const res = await fetch(location.pathname, {
      method: 'POST',
      headers: {'Content-Type': 'application/x-www-form-urlencoded'},
      body: `action=toggle&id=${id}&active=${estado}`
    });
    const j = await res.json();
    if (j.ok) {
      Swal.fire('Listo', j.msg, 'success').then(() => location.reload());
    } else {
      Swal.fire('Error', j.msg, 'error');
    }
  } catch (e) {
    Swal.fire('Error', 'Fallo de comunicación', 'error');
  }
}

// Eliminar
async function eliminarTrabajadora(id) {
  const ok = await Swal.fire({
    title: '¿Eliminar trabajadora?',
    text: 'Esta acción es irreversible.',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Sí, eliminar'
  });
  if (!ok.isConfirmed) return;

  try {
    const res = await fetch(location.pathname, {
      method: 'POST',
      headers: {'Content-Type': 'application/x-www-form-urlencoded'},
      body: `action=delete&id=${id}`
    });
    const j = await res.json();
    if (j.ok) {
      Swal.fire('Eliminada', j.msg, 'success').then(() => location.reload());
    } else {
      Swal.fire('Error', j.msg, 'error');
    }
  } catch (e) {
    Swal.fire('Error', 'Fallo de comunicación', 'error');
  }
}
</script>

</body>
</html>
