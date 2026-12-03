<?php
require_once __DIR__ . '/../config/auth.php';
protegerRol('admin');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Método no permitido.'); }

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$accion = $_POST['accion'] ?? '';
if (!$id || !in_array($accion, ['aprobar', 'rechazar'], true)) {
    header('Location: dashboard.php?verificacion=datos_invalidos'); exit;
}

try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare("SELECT id, usuario_id, tipo, estado FROM verificaciones_identidad WHERE id = ? FOR UPDATE");
    $stmt->execute([$id]);
    $v = $stmt->fetch();
    if (!$v || $v['estado'] !== 'pendiente') {
        $pdo->rollBack();
        header('Location: dashboard.php?verificacion=no_pendiente'); exit;
    }

    $nuevoEstado = $accion === 'aprobar' ? 'aprobada' : 'rechazada';
    $upd = $pdo->prepare("UPDATE verificaciones_identidad SET estado = ? WHERE id = ?");
    $upd->execute([$nuevoEstado, $id]);
    $userState = $nuevoEstado;
    $updUser = $pdo->prepare("UPDATE usuarios SET verificacion_identidad = ? WHERE id = ?");
    $updUser->execute([$userState, $v['usuario_id']]);

    if ($v['tipo'] === 'ine_cliente') {
        if ($accion === 'aprobar') {
            $pub = $pdo->prepare("UPDATE publicaciones SET estado = 'publicada' WHERE cliente_id = ? AND estado = 'pendiente_verificacion'");
            $pub->execute([$v['usuario_id']]);
        } else {
            $pub = $pdo->prepare("UPDATE publicaciones SET estado = 'pendiente_verificacion' WHERE cliente_id = ? AND estado = 'publicada'");
            $pub->execute([$v['usuario_id']]);
        }
    }
    $pdo->commit();
    header('Location: dashboard.php?verificacion=' . ($accion === 'aprobar' ? 'aprobada' : 'rechazada'));
    exit;
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log($e->getMessage());
    http_response_code(500);
    exit('No se pudo actualizar la verificación. Revisa el registro de errores de PHP.');
}
