<?php
// setup_db.php - Ejecuta el esquema SQL
$sqlFile = __DIR__ . '/database.sql';
if (!file_exists($sqlFile)) die('No se encontró database.sql');

$sql = file_get_contents($sqlFile);
// Dividir por ; y ejecutar cada statement
$statements = array_filter(array_map('trim', explode(';', $sql)));
foreach ($statements as $stmt) {
    if (!empty($stmt)) {
        $pdo->exec($stmt);
    }
}
echo '<div style="font-family:sans-serif;background:#0c1414;color:#dbe9cd;padding:3rem;text-align:center;">';
echo '<h1 style="color:#35c536;">✅ Base de datos creada</h1>';
echo '<p>Se instaló correctamente districascos.</p>';
echo '<a href="admin.php" style="color:#35c536;">Ir al Admin →</a>';
echo '</div>';
exit;
