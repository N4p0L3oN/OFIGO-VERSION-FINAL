<?php
require_once __DIR__ . '/../config/auth.php';
protegerRol('trabajador');
$publicacionId = filter_input(INPUT_GET, 'publicacion', FILTER_VALIDATE_INT);
if (!$publicacionId) { http_response_code(400); exit('Solicitud inválida.'); }
$check = $pdo->prepare("SELECT id FROM publicaciones WHERE id=? AND estado='publicada' AND cliente_id<>?");
$check->execute([$publicacionId, $_SESSION['usuario']['id']]);
if (!$check->fetch()) { http_response_code(404); exit('Servicio no disponible.'); }
$stmt = $pdo->prepare("SELECT id, nombre FROM archivos WHERE publicacion_id=? AND tipo='imagen' ORDER BY id");
$stmt->execute([$publicacionId]);
$photos = $stmt->fetchAll();
?>
<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Fotos del servicio | OfiGO</title><link rel="stylesheet" href="../assets/css/style.css"></head><body><header class="site-header"><a class="brand" href="../index.php"><span class="brand-mark">O</span> OfiGO</a><nav class="main-nav"><a href="dashboard.php">Volver al panel</a><a href="../logout.php">Cerrar sesión</a></nav></header><main class="dashboard-shell"><div class="dashboard-top"><div><span class="eyebrow">Detalles del servicio</span><h1>Fotos del problema</h1><p>Estas imágenes se muestran a trabajadores que han iniciado sesión y consultan servicios publicados.</p></div></div><div class="dashboard-card"><?php if (!$photos): ?><p>El cliente no adjuntó fotos.</p><?php else: ?><div class="photo-grid"><?php foreach($photos as $photo): ?><figure><img src="foto.php?id=<?= (int)$photo['id'] ?>" alt="Foto del problema" loading="lazy"></figure><?php endforeach; ?></div><?php endif; ?></div></main></body></html>
