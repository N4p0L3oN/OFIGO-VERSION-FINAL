<?php
require_once __DIR__ . '/../config/auth.php';
protegerRol('cliente');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: dashboard.php'); exit; }
$id = filter_input(INPUT_POST, 'solicitud_id', FILTER_VALIDATE_INT);
if (!$id) { header('Location: dashboard.php?propuesta=error'); exit; }
try {
 $pdo->beginTransaction();
 $q=$pdo->prepare("SELECT s.id,s.publicacion_id,s.estado AS se,p.estado AS pe FROM solicitudes s JOIN publicaciones p ON p.id=s.publicacion_id WHERE s.id=? AND p.cliente_id=? FOR UPDATE");
 $q->execute([$id,$_SESSION['usuario']['id']]); $r=$q->fetch();
 if (!$r || $r['se']!=='pendiente' || $r['pe']!=='publicada') { $pdo->rollBack(); header('Location: dashboard.php?propuesta=error'); exit; }
 $pdo->prepare("UPDATE solicitudes SET estado='aceptada' WHERE id=?")->execute([$id]);
 $pdo->prepare("UPDATE solicitudes SET estado='rechazada' WHERE publicacion_id=? AND id<>? AND estado='pendiente'")->execute([$r['publicacion_id'],$id]);
 $pdo->prepare("UPDATE publicaciones SET estado='en_proceso' WHERE id=?")->execute([$r['publicacion_id']]);
 $pdo->commit(); header('Location: dashboard.php?propuesta=aceptada'); exit;
} catch(Throwable $e) { if($pdo->inTransaction()) $pdo->rollBack(); error_log($e->getMessage()); header('Location: dashboard.php?propuesta=error'); exit; }
