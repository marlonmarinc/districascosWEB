<?php
require __DIR__ . '/config.php';

// === PROCESAR ACCIONES ===
$view = $_GET['view'] ?? 'dashboard';

// LOGIN
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['do_login'])) {
    $user = $_POST['username'] ?? '';
    $pass = $_POST['password'] ?? '';
    $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ?');
    $stmt->execute([$user]);
    $u = $stmt->fetch();
    if ($u && password_verify($pass, $u['password'])) {
        $_SESSION['user_id'] = $u['id'];
        $_SESSION['username'] = $u['username'];
        $_SESSION['role'] = $u['role'];
        $_SESSION['full_name'] = $u['full_name'];
        redirect('admin.php');
    }
    $loginError = 'Credenciales incorrectas';
}

// LOGOUT
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_destroy();
    redirect('admin.php');
}

// DELETE PRODUCT
if (isset($_GET['action']) && $_GET['action'] === 'delete_product' && isset($_GET['id'])) {
    requireAuth();
    $stmt = $pdo->prepare('DELETE FROM products WHERE id = ?');
    $stmt->execute([$_GET['id']]);
    redirect('admin.php?view=products');
}

// DELETE ORDER
if (isset($_GET['action']) && $_GET['action'] === 'delete_order' && isset($_GET['id'])) {
    requireAuth();
    $stmt = $pdo->prepare('DELETE FROM orders WHERE id = ?');
    $stmt->execute([$_GET['id']]);
    redirect('admin.php?view=orders');
}

// SAVE PRODUCT
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_product'])) {
    requireAuth();
    $id = (int)($_POST['id'] ?? 0);
    $cat = (int)$_POST['category_id'];
    $brand = trim($_POST['brand']);
    $name = trim($_POST['name']);
    $desc = trim($_POST['description'] ?? '');
    $price = (int)$_POST['price'];
    $oldPrice = !empty($_POST['old_price']) ? (int)$_POST['old_price'] : null;
    $badge = trim($_POST['badge'] ?? '');
    $stock = (int)$_POST['stock'];
    $featured = isset($_POST['featured']) ? 1 : 0;

    $image = uploadImage($_FILES['image'] ?? []);
    if (!$image && $id > 0) {
        $stmt = $pdo->prepare('SELECT image FROM products WHERE id = ?');
        $stmt->execute([$id]);
        $image = $stmt->fetchColumn();
    }

    if ($id > 0) {
        $stmt = $pdo->prepare('UPDATE products SET category_id=?, brand=?, name=?, description=?, price=?, old_price=?, image=?, badge=?, stock=?, featured=? WHERE id=?');
        $stmt->execute([$cat, $brand, $name, $desc, $price, $oldPrice, $image, $badge, $stock, $featured, $id]);
    } else {
        $stmt = $pdo->prepare('INSERT INTO products (category_id, brand, name, description, price, old_price, image, badge, stock, featured) VALUES (?,?,?,?,?,?,?,?,?,?)');
        $stmt->execute([$cat, $brand, $name, $desc, $price, $oldPrice, $image, $badge, $stock, $featured]);
    }
    redirect('admin.php?view=products');
}

// UPDATE ORDER STATUS
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_order'])) {
    requireAuth();
    $id = (int)$_POST['order_id'];
    $status = $_POST['status'];
    $stmt = $pdo->prepare('UPDATE orders SET status=? WHERE id=?');
    $stmt->execute([$status, $id]);
    redirect('admin.php?view=orders');
}

// SETUP INITIAL PASSWORD
if (isset($_GET['action']) && $_GET['action'] === 'setup') {
    $hash = password_hash('admin123', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare('UPDATE users SET password=? WHERE username=?');
    $stmt->execute([$hash, 'admin']);
    echo '<script>alert("Contraseña configurada: admin123");window.location="admin.php";</script>';
    exit;
}

// === DATOS PARA VISTAS ===
$stats = [];
if ($view === 'dashboard' || $view === 'dashboard') {
    $stats['products'] = $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
    $stats['orders'] = $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
    $stats['pending'] = $pdo->query("SELECT COUNT(*) FROM orders WHERE status='pendiente'")->fetchColumn();
    $stats['revenue'] = $pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE status != 'cancelado'")->fetchColumn();
    $recentOrders = $pdo->query('SELECT * FROM orders ORDER BY created_at DESC LIMIT 5')->fetchAll();
}

$categories = $pdo->query('SELECT * FROM categories ORDER BY sort_order')->fetchAll();

if ($view === 'products') {
    $products = $pdo->query('SELECT p.*, c.name as category_name FROM products p JOIN categories c ON p.category_id=c.id ORDER BY p.id DESC')->fetchAll();
}
if ($view === 'orders') {
    $orders = $pdo->query('SELECT * FROM orders ORDER BY created_at DESC')->fetchAll();
}
if ($view === 'edit_product') {
    $editId = (int)($_GET['id'] ?? 0);
    $editProduct = null;
    if ($editId > 0) {
        $stmt = $pdo->prepare('SELECT * FROM products WHERE id=?');
        $stmt->execute([$editId]);
        $editProduct = $stmt->fetch();
    }
}

$isLoggedIn = !empty($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin - DistriCascos</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
*{margin:0;padding:0;box-sizing:border-box;}
body{font-family:'Inter',sans-serif;background:#0c1414;color:#dbe9cd;}
a{text-decoration:none;color:inherit;}

/* LOGIN */
.login-wrap{min-height:100vh;display:flex;align-items:center;justify-content:center;padding:2rem;}
.login-box{background:#1a3d24;border:1px solid rgba(53,197,54,.1);border-radius:16px;padding:2.5rem;width:100%;max-width:380px;}
.login-box h1{font-size:1.4rem;font-weight:900;text-transform:uppercase;margin-bottom:.3rem;}
.login-box h1 span{color:#35c536;}
.login-box p{font-size:.8rem;color:rgba(219,233,205,.4);margin-bottom:1.5rem;}
.login-box .err{background:rgba(255,50,50,.1);border:1px solid rgba(255,50,50,.2);color:#ff6b6b;padding:.5rem;border-radius:8px;font-size:.8rem;margin-bottom:1rem;}
label{display:block;font-size:.7rem;text-transform:uppercase;letter-spacing:1px;color:rgba(219,233,205,.5);margin-bottom:.3rem;margin-top:.8rem;}
input,select,textarea{width:100%;padding:.6rem;border-radius:8px;border:1px solid rgba(219,233,205,.1);background:#0c1414;color:#dbe9cd;font-family:inherit;font-size:.85rem;}
input:focus,select:focus,textarea:focus{outline:none;border-color:#35c536;}
.btn{padding:.6rem 1.5rem;border-radius:8px;font-weight:700;font-size:.8rem;border:none;cursor:pointer;transition:all .3s;display:inline-flex;align-items:center;gap:.4rem;}
.btn-g{background:#35c536;color:#0c1414;}.btn-g:hover{background:#2ba82c;}
.btn-d{background:rgba(255,80,80,.15);color:#ff6b6b;border:1px solid rgba(255,80,80,.2);}.btn-d:hover{background:rgba(255,80,80,.25);}
.btn-o{background:transparent;color:#dbe9cd;border:1px solid rgba(219,233,205,.15);}.btn-o:hover{border-color:#35c536;color:#35c536;}
.btn-sm{padding:.35rem .8rem;font-size:.7rem;}

/* LAYOUT */
.layout{display:flex;min-height:100vh;}
.sidebar{width:220px;background:#1a3d24;border-right:1px solid rgba(53,197,54,.06);padding:1.5rem 0;flex-shrink:0;position:fixed;top:0;left:0;bottom:0;overflow-y:auto;}
.sidebar .logo{padding:0 1.2rem 1.5rem;border-bottom:1px solid rgba(255,255,255,.04);margin-bottom:1rem;}
.sidebar .logo h2{font-size:1rem;font-weight:900;text-transform:uppercase;}.sidebar .logo h2 span{color:#35c536;}
.sidebar .logo small{font-size:.5rem;letter-spacing:3px;color:rgba(219,233,205,.3);text-transform:uppercase;}
.sidebar a{display:flex;align-items:center;gap:.6rem;padding:.6rem 1.2rem;font-size:.8rem;font-weight:600;color:rgba(219,233,205,.5);transition:all .3s;border-left:3px solid transparent;}
.sidebar a:hover,.sidebar a.active{color:#dbe9cd;background:rgba(53,197,54,.05);border-left-color:#35c536;}
.sidebar a .icon{width:20px;text-align:center;}
.main{margin-left:220px;flex:1;padding:2rem;}
.topbar{display:flex;justify-content:space-between;align-items:center;margin-bottom:2rem;}
.topbar h1{font-size:1.3rem;font-weight:800;text-transform:uppercase;}
.topbar .user{font-size:.8rem;color:rgba(219,233,205,.5);}

/* CARDS */
.dash-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:1rem;margin-bottom:2rem;}
.dash-card{background:#1a3d24;border:1px solid rgba(53,197,54,.06);border-radius:12px;padding:1.5rem;}
.dash-card .label{font-size:.65rem;text-transform:uppercase;letter-spacing:1.5px;color:rgba(219,233,205,.4);margin-bottom:.5rem;}
.dash-card .num{font-size:1.8rem;font-weight:900;color:#35c536;line-height:1;}
.dash-card .sub{font-size:.7rem;color:rgba(219,233,205,.3);margin-top:.3rem;}

/* TABLE */
.table-wrap{background:#1a3d24;border:1px solid rgba(53,197,54,.06);border-radius:12px;overflow:hidden;}
.table-wrap h3{padding:1rem 1.2rem;font-size:.85rem;font-weight:700;text-transform:uppercase;border-bottom:1px solid rgba(255,255,255,.04);}
table{width:100%;border-collapse:collapse;}
th{padding:.6rem 1rem;text-align:left;font-size:.65rem;text-transform:uppercase;letter-spacing:1px;color:rgba(219,233,205,.4);background:rgba(0,0,0,.2);font-weight:700;}
td{padding:.6rem 1rem;font-size:.8rem;border-bottom:1px solid rgba(255,255,255,.03);}
td img{width:40px;height:40px;border-radius:6px;object-fit:cover;background:#0c1414;}
.tag{padding:.15rem .5rem;border-radius:50px;font-size:.6rem;font-weight:700;text-transform:uppercase;letter-spacing:1px;}
.tag-g{background:rgba(53,197,54,.15);color:#35c536;}
.tag-r{background:rgba(255,80,80,.15);color:#ff6b6b;}
.tag-y{background:rgba(255,200,50,.15);color:#ffc832;}
.tag-b{background:rgba(100,150,255,.15);color:#6496ff;}
.tag-p{background:rgba(180,130,255,.15);color:#b482ff;}
.empty{text-align:center;padding:2rem;color:rgba(219,233,205,.3);font-size:.85rem;}
.actions{display:flex;gap:.3rem;}

/* FORM */
.form-card{background:#1a3d24;border:1px solid rgba(53,197,54,.06);border-radius:12px;padding:2rem;max-width:700px;}
.form-card h3{font-size:1rem;font-weight:700;text-transform:uppercase;margin-bottom:1.5rem;color:#35c536;}
.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:0 1.5rem;}
.form-grid .full{grid-column:1/-1;}
</style>
</head>
<body>

<?php if (!$isLoggedIn && $view !== 'login'): ?>
  <?php $view = 'login'; ?>
<?php endif; ?>

<?php if ($view === 'login'): ?>
<div class="login-wrap">
  <div class="login-box">
    <h1>Distri<span>Cascos</span></h1>
    <p>Panel de administración</p>
    <?php if (!empty($loginError)): ?><div class="err"><?= $loginError ?></div><?php endif; ?>
    <form method="post">
      <label>Usuario</label>
      <input type="text" name="username" required autofocus value="admin">
      <label>Contraseña</label>
      <input type="password" name="password" required>
      <div style="margin-top:1.2rem;"><button type="submit" name="do_login" class="btn btn-g" style="width:100%;justify-content:center;">Ingresar</button></div>
    </form>
    <p style="margin-top:1rem;text-align:center;font-size:.7rem;"><a href="?action=setup" style="color:#35c536;">¿Primera vez? Configurar contraseña</a></p>
  </div>
</div>

<?php else: ?>
<div class="layout">
  <nav class="sidebar">
    <div class="logo">
      <h2>Distri<span>Cascos</span></h2>
      <small>Admin Panel</small>
    </div>
    <a href="admin.php" class="<?= $view==='dashboard'?'active':'' ?>"><span class="icon">📊</span> Dashboard</a>
    <a href="?view=products" class="<?= $view==='products'||$view==='edit_product'?'active':'' ?>"><span class="icon">📦</span> Productos</a>
    <a href="?view=orders" class="<?= $view==='orders'?'active':'' ?>"><span class="icon">🛒</span> Pedidos</a>
    <a href="index.html" target="_blank"><span class="icon">🌐</span> Ver tienda</a>
    <a href="?action=logout" style="margin-top:2rem;color:#ff6b6b;"><span class="icon">🚪</span> Salir</a>
  </nav>

  <div class="main">
    <div class="topbar">
      <h1><?= $view==='dashboard'?'Dashboard':($view==='products'||$view==='edit_product'?'Productos':($view==='orders'?'Pedidos':'')) ?></h1>
      <div class="user">👤 <?= htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['username']) ?></div>
    </div>

    <?php if ($view === 'dashboard'): ?>
    <div class="dash-grid">
      <div class="dash-card"><div class="label">Productos</div><div class="num"><?= $stats['products'] ?></div><div class="sub">En catálogo</div></div>
      <div class="dash-card"><div class="label">Pedidos totales</div><div class="num"><?= $stats['orders'] ?></div><div class="sub">Todos los tiempos</div></div>
      <div class="dash-card"><div class="label">Pendientes</div><div class="num" style="color:#ffc832;"><?= $stats['pending'] ?></div><div class="sub">Por procesar</div></div>
      <div class="dash-card"><div class="label">Ingresos</div><div class="num"><?= fmtPrice($stats['revenue']) ?></div><div class="sub">Ventas totales</div></div>
    </div>
    <div class="table-wrap">
      <h3>Últimos pedidos</h3>
      <?php if (empty($recentOrders)): ?>
        <div class="empty">No hay pedidos aún</div>
      <?php else: ?>
      <table>
        <thead><tr><th>#</th><th>Cliente</th><th>Total</th><th>Estado</th><th>Fecha</th></tr></thead>
        <tbody>
        <?php foreach ($recentOrders as $o): ?>
          <tr>
            <td>#<?= $o['id'] ?></td>
            <td><?= htmlspecialchars($o['customer_name']) ?></td>
            <td><?= fmtPrice($o['total']) ?></td>
            <td><span class="tag tag-<?= $o['status']==='pendiente'?'y':($o['status']==='entregado'?'g':($o['status']==='cancelado'?'r':'b')) ?>"><?= $o['status'] ?></span></td>
            <td><?= date('d/m/Y H:i', strtotime($o['created_at'])) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>

    <?php elseif ($view === 'products'): ?>
    <div style="margin-bottom:1.5rem;"><a href="?view=edit_product" class="btn btn-g">+ Nuevo producto</a></div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>ID</th><th>Imagen</th><th>Producto</th><th>Marca</th><th>Categoría</th><th>Precio</th><th>Stock</th><th>Acciones</th></tr></thead>
        <tbody>
        <?php if (empty($products)): ?>
          <tr><td colspan="8" class="empty">No hay productos</td></tr>
        <?php else: foreach ($products as $p): ?>
          <tr>
            <td><?= $p['id'] ?></td>
            <td><?= $p['image'] ? '<img src="'.$p['image'].'">' : '<div style="width:40px;height:40px;background:#16641d;border-radius:6px;display:flex;align-items:center;justify-content:center;font-size:.8rem;opacity:.3;">📷</div>' ?></td>
            <td style="font-weight:700;"><?= htmlspecialchars($p['name']) ?><?= $p['featured']?' ⭐':'' ?></td>
            <td><?= htmlspecialchars($p['brand']) ?></td>
            <td><span class="tag tag-g"><?= $p['category_name'] ?></span></td>
            <td><?= fmtPrice($p['price']) ?><?= $p['old_price']?'<br><span style="font-size:.7rem;text-decoration:line-through;color:rgba(219,233,205,.3);">'.fmtPrice($p['old_price']).'</span>':'' ?></td>
            <td><?= $p['stock']>0?'<span class="tag tag-g">'.$p['stock'].'</span>':'<span class="tag tag-r">Agotado</span>' ?></td>
            <td>
              <div class="actions">
                <a href="?view=edit_product&id=<?= $p['id'] ?>" class="btn btn-g btn-sm">Editar</a>
                <a href="?action=delete_product&id=<?= $p['id'] ?>" class="btn btn-d btn-sm" onclick="return confirm('¿Eliminar <?= htmlspecialchars($p['name'],ENT_QUOTES) ?>?')">Eliminar</a>
              </div>
            </td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>

    <?php elseif ($view === 'edit_product'): ?>
    <div class="form-card">
      <h3><?= $editProduct ? 'Editar producto #'.$editProduct['id'] : 'Nuevo producto' ?></h3>
      <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="save_product" value="1">
        <input type="hidden" name="id" value="<?= $editProduct['id'] ?? 0 ?>">
        <div class="form-grid">
          <div><label>Nombre</label><input type="text" name="name" required value="<?= htmlspecialchars($editProduct['name'] ?? '') ?>"></div>
          <div><label>Marca</label><input type="text" name="brand" required value="<?= htmlspecialchars($editProduct['brand'] ?? '') ?>"></div>
          <div><label>Categoría</label>
            <select name="category_id" required>
              <?php foreach ($categories as $c): ?>
                <option value="<?= $c['id'] ?>" <?= ($editProduct['category_id'] ?? '') == $c['id'] ? 'selected' : '' ?>><?= $c['name'] ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div><label>Stock</label><input type="number" name="stock" min="0" required value="<?= $editProduct['stock'] ?? 0 ?>"></div>
          <div><label>Precio ($)</label><input type="number" name="price" min="0" required value="<?= $editProduct['price'] ?? '' ?>"></div>
          <div><label>Precio anterior ($)</label><input type="number" name="old_price" min="0" value="<?= $editProduct['old_price'] ?? '' ?>"></div>
          <div><label>Badge</label><input type="text" name="badge" value="<?= htmlspecialchars($editProduct['badge'] ?? '') ?>" placeholder="Oferta, Nuevo..."></div>
          <div><label><input type="checkbox" name="featured" <?= ($editProduct['featured'] ?? 0) ? 'checked' : '' ?>> Destacado</label></div>
          <div class="full"><label>Descripción</label><textarea name="description" rows="3"><?= htmlspecialchars($editProduct['description'] ?? '') ?></textarea></div>
          <div class="full">
            <label>Imagen</label><input type="file" name="image" accept="image/*">
            <?php if (!empty($editProduct['image'])): ?>
              <p style="font-size:.7rem;color:rgba(219,233,205,.4);margin-top:.3rem;">Actual: <img src="<?= $editProduct['image'] ?>" style="width:40px;height:40px;border-radius:6px;vertical-align:middle;display:inline-block;"></p>
            <?php endif; ?>
          </div>
        </div>
        <div style="margin-top:1.5rem;display:flex;gap:.5rem;">
          <button type="submit" class="btn btn-g"><?= $editProduct ? 'Guardar cambios' : 'Crear producto' ?></button>
          <a href="?view=products" class="btn btn-o">Cancelar</a>
        </div>
      </form>
    </div>

    <?php elseif ($view === 'orders'): ?>
    <div class="table-wrap">
      <?php if (empty($orders)): ?>
        <div class="empty">No hay pedidos aún</div>
      <?php else: ?>
      <table>
        <thead><tr><th>#</th><th>Cliente</th><th>Teléfono</th><th>Dirección</th><th>Pago</th><th>Total</th><th>Estado</th><th>Fecha</th><th>Acciones</th></tr></thead>
        <tbody>
        <?php foreach ($orders as $o): ?>
          <tr>
            <td>#<?= $o['id'] ?></td>
            <td style="font-weight:600;"><?= htmlspecialchars($o['customer_name']) ?></td>
            <td><?= htmlspecialchars($o['customer_phone']) ?></td>
            <td style="max-width:200px;"><?= htmlspecialchars($o['customer_address']) ?>, <?= htmlspecialchars($o['customer_city']) ?></td>
            <td><span class="tag tag-b"><?= $o['payment_method'] ?></span></td>
            <td style="font-weight:800;color:#35c536;"><?= fmtPrice($o['total']) ?></td>
            <td>
              <form method="post" style="display:inline;">
                <input type="hidden" name="update_order" value="1">
                <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                <select name="status" onchange="this.form.submit()" style="padding:.2rem .4rem;font-size:.7rem;border-radius:6px;background:#0c1414;color:#dbe9cd;border:1px solid rgba(255,255,255,.1);">
                  <?php foreach(['pendiente','procesado','enviado','entregado','cancelado'] as $s): ?>
                    <option value="<?= $s ?>" <?= $o['status']===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
                  <?php endforeach; ?>
                </select>
              </form>
            </td>
            <td style="font-size:.7rem;"><?= date('d/m/Y H:i', strtotime($o['created_at'])) ?></td>
            <td><a href="?action=delete_order&id=<?= $o['id'] ?>" class="btn btn-d btn-sm" onclick="return confirm('¿Eliminar pedido #<?= $o['id'] ?>?')">✕</a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>
</body>
</html>
