<?php
require __DIR__ . '/config.php';

$order = null;
$error = '';

if (isset($_GET['action']) && $_GET['action'] === 'new') {
    $order = null;
    $error = '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $orderId = trim($_POST['order_id'] ?? '');
    $phone = trim($_POST['phone'] ?? '');

    if ($orderId && $phone) {
        $stmt = $pdo->prepare(
            'SELECT * FROM orders WHERE id = ? AND customer_phone = ?'
        );
        $stmt->execute([$orderId, $phone]);
        $order = $stmt->fetch();

        if ($order) {
            $stmtItems = $pdo->prepare(
                'SELECT * FROM order_items WHERE order_id = ?'
            );
            $stmtItems->execute([$orderId]);
            $order['items'] = $stmtItems->fetchAll();
        } else {
            $error = 'No encontramos un pedido con esos datos.';
        }
    } else {
        $error = 'Ingresa el número de pedido y el teléfono.';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Rastrear Pedido - DistriCascos Armenia</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
  <style>
    :root{--g:#dbe9cd;--dk:#0c1414;--gb:#35c536;--br:#65473f;--gd:#16641d;--gp:#1a3d24;--tt:rgba(219,233,205,.5);}
    *{margin:0;padding:0;box-sizing:border-box;}
    body{font-family:'Inter',sans-serif;background:var(--dk);color:var(--g);min-height:100vh;display:flex;flex-direction:column;align-items:center;padding:2rem 1rem;}
    .wrap{width:100%;max-width:520px;}
    h1{font-size:1.5rem;margin-bottom:1.5rem;}
    h1 span{color:var(--gb);}
    .logo{margin-bottom:2rem;text-align:center;}
    .logo a{color:#fff;text-decoration:none;font-size:1.2rem;font-weight:800;}
    .logo a span{color:var(--gb);}
    .card{background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.06);border-radius:12px;padding:1.5rem;}
    label{display:block;font-size:.8rem;color:var(--tt);margin-bottom:.3rem;}
    input{width:100%;padding:.65rem .85rem;border:1px solid rgba(255,255,255,.1);border-radius:6px;background:rgba(255,255,255,.05);color:#fff;font-size:.9rem;outline:none;margin-bottom:1rem;transition:border .2s;box-sizing:border-box;}
    input:focus{border-color:var(--gb);}
    .btn{display:inline-block;padding:.65rem 1.5rem;border:none;border-radius:6px;font-weight:600;font-size:.85rem;cursor:pointer;text-decoration:none;transition:all .3s;}
    .btn-g{background:var(--gb);color:var(--dk);}
    .btn-g:hover{background:var(--gd);color:var(--g);}
    .btn-o{background:var(--br);color:var(--g);margin-top:.5rem;display:inline-block;}
    .btn-o:hover{opacity:.8;}
    .error{background:rgba(231,76,60,.15);border:1px solid rgba(231,76,60,.3);color:#e74c3c;padding:.75rem;border-radius:6px;font-size:.85rem;margin-bottom:1rem;}
    table{width:100%;border-collapse:collapse;font-size:.85rem;}
    th,td{padding:.5rem;text-align:left;border-bottom:1px solid rgba(255,255,255,.06);}
    th{color:var(--tt);font-weight:500;}
    .status{padding:.25rem .6rem;border-radius:4px;font-size:.75rem;font-weight:600;text-transform:uppercase;}
    .status.pendiente{background:rgba(241,196,15,.2);color:#f1c40f;}
    .status.procesado{background:rgba(52,152,219,.2);color:#3498db;}
    .status.enviado{background:rgba(155,89,182,.2);color:#9b59b6;}
    .status.entregado{background:rgba(46,204,113,.2);color:#2ecc71;}
    .status.cancelado{background:rgba(231,76,60,.2);color:#e74c3c;}
    .total{text-align:right;font-size:1.1rem;font-weight:700;color:var(--gb);margin-top:1rem;}
    .back{display:block;text-align:center;margin-top:1.5rem;color:var(--tt);font-size:.85rem;text-decoration:none;}
    .back:hover{color:var(--g);}
    .footer{text-align:center;margin-top:2rem;color:var(--tt);font-size:.75rem;}
  </style>
</head>
<body>
  <div class="wrap">
    <div class="logo">
      <a href="/districascosWEB/">Distri<span>Cascos</span> Armenia</a>
    </div>
    <div class="card">
      <h1>Rastrear tu <span>pedido</span></h1>
      <?php if ($error): ?>
        <div class="error"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <?php if ($order): ?>
        <div style="margin-bottom:1rem;">
          <p style="color:var(--tt);font-size:.8rem;">Pedido #<?= (int)$order['id'] ?></p>
          <p style="font-size:1.1rem;font-weight:700;">
            Estado: <span class="status <?= htmlspecialchars($order['status']) ?>"><?= htmlspecialchars($order['status']) ?></span>
          </p>
          <p style="color:var(--tt);font-size:.8rem;margin-top:.3rem;">
            <?= date('d/m/Y h:i A', strtotime($order['created_at'])) ?>
          </p>
        </div>
        <table>
          <thead><tr><th>Producto</th><th>Cant.</th><th>Precio</th></tr></thead>
          <tbody>
            <?php foreach ($order['items'] as $item): ?>
            <tr>
              <td><?= htmlspecialchars($item['product_name']) ?></td>
              <td><?= (int)$item['quantity'] ?></td>
              <td><?= fmtPrice($item['price']) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <div class="total">Total: <?= fmtPrice($order['total']) ?></div>
        <div style="margin-top:1rem;padding-top:1rem;border-top:1px solid rgba(255,255,255,.06);font-size:.8rem;color:var(--tt);">
          <p><?= htmlspecialchars($order['customer_name']) ?> · <?= htmlspecialchars($order['customer_phone']) ?></p>
          <p><?= htmlspecialchars($order['customer_address']) ?>, <?= htmlspecialchars($order['customer_city']) ?></p>
          <p>Pago: <?= htmlspecialchars($order['payment_method']) ?></p>
        </div>
        <a href="?action=new" class="btn btn-o">Consultar otro pedido</a>
      <?php else: ?>
        <form method="POST">
          <label>Número de pedido *</label>
          <input type="number" name="order_id" placeholder="Ej: 1" required>
          <label>Teléfono registrado *</label>
          <input type="tel" name="phone" placeholder="310 498 4257" required>
          <button type="submit" class="btn btn-g" style="width:100%;">Consultar</button>
        </form>
      <?php endif; ?>
    </div>
    <a href="/districascosWEB/" class="back">&larr; Volver a la tienda</a>
    <div class="footer">DistriCascos Armenia &copy; 2026</div>
  </div>
</body>
</html>
