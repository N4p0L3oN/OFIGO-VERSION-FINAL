<?php
require_once __DIR__ . '/../config/auth.php';
protegerRol('trabajador');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: dashboard.php'); exit; }

$publicacionId = filter_input(INPUT_POST, 'publicacion_id', FILTER_VALIDATE_INT);
$precio = trim($_POST['precio_propuesto'] ?? '');
$mensaje = trim($_POST['mensaje'] ?? '');
if (!$publicacionId || !is_numeric($precio) || (float)$precio <= 0 || mb_strlen($mensaje) > 1500) {
    header('Location: dashboard.php?propuesta=error'); exit;
}
try {
    $check = $pdo->prepare("SELECT id FROM publicaciones WHERE id=? AND estado='publicada' AND cliente_id<>?");
    $check->execute([$publicacionId, $_SESSION['usuario']['id']]);
    if (!$check->fetch()) { header('Location: dashboard.php?propuesta=error'); exit; }

    $stmt = $pdo->prepare("INSERT INTO solicitudes (publicacion_id, trabajador_id, mensaje, precio_propuesto, estado) VALUES (?, ?, ?, ?, 'pendiente')");
    $stmt->execute([$publicacionId, $_SESSION['usuario']['id'], $mensaje ?: null, (float)$precio]);
    header('Location: dashboard.php?propuesta=enviada'); exit;
} catch (PDOException $e) {
    error_log($e->getMessage());
    header('Location: dashboard.php?propuesta=error'); exit;
}
