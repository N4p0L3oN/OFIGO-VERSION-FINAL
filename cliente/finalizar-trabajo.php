<?php
require_once __DIR__ . '/../config/auth.php';
protegerRol('cliente');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: dashboard.php'); exit; }

// Protección CSRF
if (!hash_equals((string)($_SESSION['csrf_cliente'] ?? ''), (string)($_POST['csrf'] ?? ''))) {
    header('Location: dashboard.php?trabajo=error'); exit;
}

$id = filter_input(INPUT_POST, 'solicitud_id', FILTER_VALIDATE_INT);
if (!$id) { header('Location: dashboard.php?trabajo=error'); exit; }

try {
    $pdo->beginTransaction();
    // Solo el cliente dueño de la publicación puede finalizar, y solo si el trabajo está aceptado y en proceso.
    $q = $pdo->prepare("SELECT s.id, s.publicacion_id, s.estado AS se, p.estado AS pe
                        FROM solicitudes s JOIN publicaciones p ON p.id = s.publicacion_id
                        WHERE s.id = ? AND p.cliente_id = ? FOR UPDATE");
    $q->execute([$id, (int)$_SESSION['usuario']['id']]);
    $r = $q->fetch();
    if (!$r || $r['se'] !== 'aceptada' || $r['pe'] !== 'en_proceso') {
        $pdo->rollBack();
        header('Location: dashboard.php?trabajo=error'); exit;
    }
    $pdo->prepare("UPDATE solicitudes SET estado='finalizada' WHERE id=?")->execute([$id]);
    $pdo->prepare("UPDATE publicaciones SET estado='completada' WHERE id=?")->execute([$r['publicacion_id']]);
    $pdo->commit();
    header('Location: dashboard.php?trabajo=finalizado'); exit;
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log($e->getMessage());
    header('Location: dashboard.php?trabajo=error'); exit;
}
