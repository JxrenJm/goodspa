<?php
// admin/usuarios.php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/funciones.php';

require_admin();

$pdo = Database::connection();

// PROTECCIÓN: ya validado con require_admin()

/*
  HANDLER AJAX (POST)
  action = create | edit | delete | fetch
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json; charset=utf-8');
    $action = $_POST['action'];

    try {
        // Crear usuario
        if ($action === 'create') {
            $name = trim($_POST['name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            $role = $_POST['role'] ?? 'cliente';

            if ($name === '' || $email === '' || $password === '') {
                echo json_encode(['ok' => false, 'msg' => 'Nombre, email y contraseña son obligatorios.']);
                exit;
            }

            // email unique
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                echo json_encode(['ok' => false, 'msg' => 'El correo ya está registrado.']);
                exit;
            }

            $hash = password_hash($password, PASSWORD_DEFAULT);
            $ins = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
            $ins->execute([$name, $email, $hash, $role]);

            echo json_encode(['ok' => true, 'msg' => 'Usuario creado correctamente.']);
            exit;
        }

        // Editar usuario
        if ($action === 'edit') {
            $id = intval($_POST['id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? null; // opcional
            $role = $_POST['role'] ?? 'cliente';

            if ($id <= 0 || $name === '' || $email === '') {
                echo json_encode(['ok' => false, 'msg' => 'Faltan datos obligatorios.']);
                exit;
            }

            // verificar existencia
            $stmt = $pdo->prepare("SELECT id, role FROM users WHERE id = ?");
            $stmt->execute([$id]);
            $exists = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$exists) {
                echo json_encode(['ok' => false, 'msg' => 'Usuario no encontrado.']);
                exit;
            }

            // verificar email único
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1");
            $stmt->execute([$email, $id]);
            if ($stmt->fetch()) {
                echo json_encode(['ok' => false, 'msg' => 'El correo ya está en uso.']);
                exit;
            }

            // si cambio de rol desde admin a otro y es el último admin -> bloquear
            if ($exists['role'] === 'admin' && $role !== 'admin') {
                $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'");
                $cntAdmin = (int)$stmt->fetchColumn();
                if ($cntAdmin <= 1) {
                    echo json_encode(['ok' => false, 'msg' => 'No se puede quitar el rol admin: sería el único administrador.']);
                    exit;
                }
            }

            if ($password && strlen($password) > 0) {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $upd = $pdo->prepare("UPDATE users SET name = ?, email = ?, password = ?, role = ? WHERE id = ?");
                $upd->execute([$name, $email, $hash, $role, $id]);
            } else {
                $upd = $pdo->prepare("UPDATE users SET name = ?, email = ?, role = ? WHERE id = ?");
                $upd->execute([$name, $email, $role, $id]);
            }

            echo json_encode(['ok' => true, 'msg' => 'Usuario actualizado correctamente.']);
            exit;
        }

        // Eliminar usuario
        if ($action === 'delete') {
            $id = intval($_POST['id'] ?? 0);
            if ($id <= 0) {
                echo json_encode(['ok' => false, 'msg' => 'ID inválido.']);
                exit;
            }

            // no permitir eliminarse a sí mismo
            if (isset($_SESSION['user']['id']) && intval($_SESSION['user']['id']) === $id) {
                echo json_encode(['ok' => false, 'msg' => 'No puedes eliminar tu propio usuario.']);
                exit;
            }

            // si es admin, evitar dejar sin admins
            $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
            $stmt->execute([$id]);
            $u = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$u) {
                echo json_encode(['ok' => false, 'msg' => 'Usuario no encontrado.']);
                exit;
            }
            if ($u['role'] === 'admin') {
                $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'");
                $cntAdmin = (int)$stmt->fetchColumn();
                if ($cntAdmin <= 1) {
                    echo json_encode(['ok' => false, 'msg' => 'No se puede eliminar: sería el último administrador.']);
                    exit;
                }
            }

            // borrar
            $del = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $del->execute([$id]);
            echo json_encode(['ok' => true, 'msg' => 'Usuario eliminado.']);
            exit;
        }

        // Fetch single user (para editar)
        if ($action === 'fetch') {
            $id = intval($_POST['id'] ?? 0);
            if ($id <= 0) {
                echo json_encode(['ok' => false, 'msg' => 'ID inválido.']);
                exit;
            }
            $stmt = $pdo->prepare("SELECT id, name, email, role, created_at FROM users WHERE id = ? LIMIT 1");
            $stmt->execute([$id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$user) {
                echo json_encode(['ok' => false, 'msg' => 'Usuario no encontrado.']);
                exit;
            }
            echo json_encode(['ok' => true, 'user' => $user]);
            exit;
        }

        echo json_encode(['ok' => false, 'msg' => 'Acción desconocida']);
        exit;

    } catch (Exception $e) {
        echo json_encode(['ok' => false, 'msg' => 'Error del servidor: ' . $e->getMessage()]);
        exit;
    }
}

// VISTA (GET): listar usuarios
$stmt = $pdo->query("SELECT id, name, email, role, created_at FROM users ORDER BY created_at DESC");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <title>Usuarios — GoodSPA</title>
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <link href="../assets/libs/bootstrap/css/bootstrap.min.css" rel="stylesheet" />
  <link href="../assets/css/admin.css" rel="stylesheet" />
  <link href="../assets/css/admin-users.css" rel="stylesheet" />
  <script src="../assets/libs/sweetalert2/sweetalert2.all.min.js"></script>
</head>
<body class="bg-light">

<?php include "header_admin.php"; ?>

<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h3>👥 Usuarios</h3>
    <div>
      <button class="btn btn-primary" id="btnNewUser">Crear usuario</button>
      <a class="btn btn-outline-secondary" href="dashboard.php">Volver</a>
    </div>
  </div>

  <div class="card mb-3">
    <div class="card-body">
      <div class="table-responsive">
        <table class="table table-hover align-middle">
          <thead class="table-dark">
            <tr>
              <th>#</th>
              <th>Nombre</th>
              <th>Email</th>
              <th>Rol</th>
              <th>Creado</th>
              <th>Acciones</th>
            </tr>
          </thead>
          <tbody id="usersBody">
            <?php if (count($users) === 0): ?>
              <tr><td colspan="6" class="text-center py-4">No hay usuarios registrados.</td></tr>
            <?php else: ?>
              <?php foreach ($users as $i => $u): ?>
                <tr data-id="<?= $u['id'] ?>">
                  <td data-label="#"><?= $i + 1 ?></td>
                  <td data-label="Nombre"><?= htmlspecialchars($u['name']) ?></td>
                  <td data-label="Email"><?= htmlspecialchars($u['email']) ?></td>
                  <td class="<?= $u['role'] === 'admin' ? 'role-admin' : ($u['role'] === 'vendedor' ? 'role-vendedor' : 'role-cliente') ?>" data-label="Rol"><?= htmlspecialchars(strtoupper($u['role'])) ?></td>
                  <td data-label="Creado"><?= htmlspecialchars($u['created_at']) ?></td>
                  <td data-label="Acciones">
                    <button class="btn btn-sm btn-info btn-edit" data-id="<?= $u['id'] ?>">Editar</button>
                    <button class="btn btn-sm btn-danger btn-delete" data-id="<?= $u['id'] ?>">Eliminar</button>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- Modal crear/editar usuario -->
<div class="modal fade" id="modalUser" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form id="formUser">
        <div class="modal-header">
          <h5 class="modal-title" id="modalTitle">Nuevo usuario</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" id="u_id" name="id" value="">
          <div class="mb-3">
            <label class="form-label">Nombre</label>
            <input type="text" id="u_name" name="name" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" id="u_email" name="email" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Contraseña <small class="text-muted">(si deja vacío al editar se mantiene)</small></label>
            <input type="password" id="u_password" name="password" class="form-control" placeholder="Dejar vacío para mantener actual">
          </div>
          <div class="mb-3">
            <label class="form-label">Rol</label>
            <select id="u_role" name="role" class="form-select">
              <option value="cliente">Cliente</option>
              <option value="vendedor">Vendedor</option>
              <option value="admin">Admin</option>
            </select>
          </div>
          <div id="modalMsg"></div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-primary" id="userSubmit">Guardar</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="../assets/libs/bootstrap/js/bootstrap.bundle.min.js"></script>

<script>
const modalEl = new bootstrap.Modal(document.getElementById('modalUser'));
const form = document.getElementById('formUser');
const usersBody = document.getElementById('usersBody');

// Abrir modal nuevo
document.getElementById('btnNewUser').addEventListener('click', () => {
  document.getElementById('modalTitle').innerText = 'Crear usuario';
  document.getElementById('u_id').value = '';
  document.getElementById('u_name').value = '';
  document.getElementById('u_email').value = '';
  document.getElementById('u_password').value = '';
  document.getElementById('u_role').value = 'cliente';
  modalEl.show();
});

// Delegation para botones editar/eliminar
usersBody.addEventListener('click', async (e) => {
  const target = e.target;
  if (target.classList.contains('btn-edit')) {
    const id = target.dataset.id;
    fetchUserAndOpen(id);
  } else if (target.classList.contains('btn-delete')) {
    const id = target.dataset.id;
    deleteUser(id);
  }
});

// Fetch user and open edit modal
async function fetchUserAndOpen(id) {
  try {
    const body = new URLSearchParams();
    body.append('action','fetch');
    body.append('id', id);
    const res = await fetch(location.pathname, {
      method: 'POST',
      headers: {'Content-Type':'application/x-www-form-urlencoded'},
      body: body.toString()
    });
    const j = await res.json();
    if (!j.ok) return Swal.fire('Error','No se pudo obtener usuario','error');

    const u = j.user;
    document.getElementById('modalTitle').innerText = 'Editar usuario';
    document.getElementById('u_id').value = u.id;
    document.getElementById('u_name').value = u.name;
    document.getElementById('u_email').value = u.email;
    document.getElementById('u_password').value = '';
    document.getElementById('u_role').value = u.role;
    modalEl.show();
  } catch (err) {
    console.error(err);
    Swal.fire('Error','Fallo de comunicación','error');
  }
}

// Crear / editar submit
form.addEventListener('submit', async (e) => {
  e.preventDefault();
  const id = document.getElementById('u_id').value;
  const name = document.getElementById('u_name').value.trim();
  const email = document.getElementById('u_email').value.trim();
  const password = document.getElementById('u_password').value;
  const role = document.getElementById('u_role').value;

  if (!name || !email) return Swal.fire('Faltan datos','Completa nombre y email','warning');

  const action = id ? 'edit' : 'create';
  const params = new URLSearchParams();
  params.append('action', action);
  if (id) params.append('id', id);
  params.append('name', name);
  params.append('email', email);
  if (password) params.append('password', password);
  params.append('role', role);

  try {
    const res = await fetch(location.pathname, {
      method: 'POST',
      headers: {'Content-Type':'application/x-www-form-urlencoded'},
      body: params.toString()
    });
    const j = await res.json();
    if (j.ok) {
      Swal.fire('Listo', j.msg, 'success').then(()=> location.reload());
    } else {
      Swal.fire('Error', j.msg || 'No fue posible', 'error');
    }
  } catch (err) {
    console.error(err);
    Swal.fire('Error','Fallo de comunicación','error');
  }
});

// Eliminar usuario
async function deleteUser(id) {
  const ok = await Swal.fire({
    title: 'Eliminar usuario?',
    text: 'Esta acción es irreversible.',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Sí, eliminar'
  });
  if (!ok.isConfirmed) return;

  const params = new URLSearchParams();
  params.append('action','delete');
  params.append('id', id);

  try {
    const res = await fetch(location.pathname, {
      method: 'POST',
      headers: {'Content-Type':'application/x-www-form-urlencoded'},
      body: params.toString()
    });
    const j = await res.json();
    if (j.ok) {
      Swal.fire('Eliminado', j.msg, 'success').then(()=> location.reload());
    } else {
      Swal.fire('Error', j.msg || 'No se pudo eliminar', 'error');
    }
  } catch (err) {
    console.error(err);
    Swal.fire('Error','Fallo de comunicación','error');
  }
}
</script>

</body>
</html>
