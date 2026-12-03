<?php
require_once __DIR__ . '/../config/auth.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');

if (!isset($_SESSION['usuario'])) {
    http_response_code(401);
    echo json_encode(['ok'=>false, 'error'=>'Inicia sesión nuevamente.']);
    exit;
}
$usuario = $_SESSION['usuario'];
$solicitudId = filter_input(INPUT_GET, 'solicitud_id', FILTER_VALIDATE_INT);
if (!$solicitudId) {
    http_response_code(400);
    echo json_encode(['ok'=>false, 'error'=>'Solicitud inválida.']);
    exit;
}

$check = $pdo->prepare(
    "SELECT s.id, s.estado, s.trabajador_id, p.cliente_id, p.titulo
     FROM solicitudes s
     JOIN publicaciones p ON p.id = s.publicacion_id
     WHERE s.id = ?"
);
$check->execute([$solicitudId]);
$rel = $check->fetch();

if (!$rel ||
    !in_array($usuario['rol'], ['cliente','trabajador'], true) ||
    ($usuario['rol'] === 'cliente' && (int)$rel['cliente_id'] !== (int)$usuario['id']) ||
    ($usuario['rol'] === 'trabajador' && (int)$rel['trabajador_id'] !== (int)$usuario['id']) ||
    $rel['estado'] !== 'aceptada') {
    http_response_code(403);
    echo json_encode(['ok'=>false, 'error'=>'El chat solo está disponible para el cliente y el trabajador de un trabajo aceptado.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $after = filter_input(INPUT_GET, 'after', FILTER_VALIDATE_INT);
    $after = max(0, (int)$after);
    $stmt = $pdo->prepare(
        "SELECT m.id, m.remitente_id, m.contenido, m.fecha_envio, u.nombre, u.apellido
         FROM mensajes m JOIN usuarios u ON u.id=m.remitente_id
         WHERE m.solicitud_id=? AND m.id>?
         ORDER BY m.id ASC LIMIT 100"
    );
    $stmt->execute([$solicitudId, $after]);
    echo json_encode(['ok'=>true, 'titulo'=>$rel['titulo'], 'mensajes'=>$stmt->fetchAll(), 'usuario_id'=>(int)$usuario['id']], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok'=>false, 'error'=>'Método no permitido.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$token = $input['csrf_token'] ?? '';
if (!isset($_SESSION['csrf_chat']) || !is_string($token) || !hash_equals($_SESSION['csrf_chat'], $token)) {
    http_response_code(403);
    echo json_encode(['ok'=>false, 'error'=>'La sesión expiró. Recarga el chat e inténtalo de nuevo.']);
    exit;
}
$contenido = trim((string)($input['contenido'] ?? ''));
if ($contenido === '' || mb_strlen($contenido) > 2000) {
    http_response_code(422);
    echo json_encode(['ok'=>false, 'error'=>'El mensaje debe tener entre 1 y 2000 caracteres.']);
    exit;
}

$stmt = $pdo->prepare("INSERT INTO mensajes (solicitud_id, remitente_id, contenido) VALUES (?, ?, ?)");
$stmt->execute([$solicitudId, $usuario['id'], $contenido]);
echo json_encode(['ok'=>true, 'id'=>(int)$pdo->lastInsertId()], JSON_UNESCAPED_UNICODE);
