<?php
require_once __DIR__ . '/../config/auth.php';
protegerRol('trabajador');
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) { http_response_code(400); exit; }
$stmt = $pdo->prepare("SELECT a.ruta, a.publicacion_id FROM archivos a JOIN publicaciones p ON p.id=a.publicacion_id WHERE a.id=? AND a.tipo='imagen' AND p.estado='publicada' AND p.cliente_id<>?");
$stmt->execute([$id, $_SESSION['usuario']['id']]);
$row = $stmt->fetch();
if (!$row) { http_response_code(404); exit; }
$privateDir = realpath(__DIR__ . '/../storage/private');
$file = $privateDir ? realpath(__DIR__ . '/../' . $row['ruta']) : false;
if (!$privateDir || !$file || strpos($file, $privateDir . DIRECTORY_SEPARATOR)!==0 || !is_file($file)) { http_response_code(404); exit; }
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($file);
if (!in_array($mime, ['image/jpeg','image/png','image/webp'], true)) { http_response_code(415); exit; }
header('Content-Type: '.$mime); header('Content-Length: '.filesize($file)); header('Cache-Control: no-store, private, max-age=0'); header('X-Content-Type-Options: nosniff'); readfile($file); exit;
