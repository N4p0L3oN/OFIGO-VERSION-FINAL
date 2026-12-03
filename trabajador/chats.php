<?php
require_once __DIR__ . '/../config/auth.php';
protegerRol('trabajador');
$usuario = $_SESSION['usuario'];
$stmt = $pdo->prepare(
 "SELECT s.id AS solicitud_id, s.precio_propuesto, s.fecha_solicitud, p.titulo, p.estado AS estado_publicacion, u.nombre AS cliente_nombre, u.apellido AS cliente_apellido
  FROM solicitudes s
  JOIN publicaciones p ON p.id=s.publicacion_id
  JOIN usuarios u ON u.id=p.cliente_id
  WHERE s.trabajador_id=? AND s.estado='aceptada'
  ORDER BY s.fecha_solicitud DESC"
);
$stmt->execute([$usuario['id']]);
$chats = $stmt->fetchAll();
?>
<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Mis chats | OfiGO</title><link rel="stylesheet" href="../assets/css/style.css"></head><body>
<header class="site-header"><a class="brand" href="../index.php"><span class="brand-mark">O</span> OfiGO</a><nav class="main-nav"><a href="dashboard.php">Panel del trabajador</a><a href="../logout.php">Cerrar sesión</a></nav></header>
<main class="dashboard-shell"><div class="dashboard-top"><div><span class="eyebrow">Comunicación segura</span><h1>Mis chats</h1><p>Solo aparecen los trabajos cuya propuesta aceptó el cliente.</p></div></div>
<section class="dashboard-card"><h2>Trabajos aceptados</h2>
<?php if(!$chats):?><p>Aún no tienes trabajos aceptados. Cuando un cliente acepte una propuesta, la conversación aparecerá aquí.</p><?php else:?><div class="data-list"><?php foreach($chats as $c):?><article class="data-item"><h3><?=htmlspecialchars($c['titulo'])?></h3><p>Cliente: <?=htmlspecialchars($c['cliente_nombre'].' '.$c['cliente_apellido'])?></p><p>Propuesta: $<?=number_format((float)$c['precio_propuesto'],2)?> MXN · Servicio: <?=htmlspecialchars(str_replace('_',' ',$c['estado_publicacion']))?></p><a class="button" href="chat.php?solicitud_id=<?=(int)$c['solicitud_id']?>">Abrir chat</a></article><?php endforeach;?></div><?php endif;?>
</section></main></body></html>
