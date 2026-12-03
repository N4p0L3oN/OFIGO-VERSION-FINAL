<?php
require_once dirname(__DIR__) . '/config/auth.php';
protegerRol('trabajador');

$uid = (int)($_SESSION['usuario']['id'] ?? 0);
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (empty($_SESSION['csrf_ofigo_jobs'])) $_SESSION['csrf_ofigo_jobs'] = bin2hex(random_bytes(32));

function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

function trabajadorVerificado(PDO $pdo, int $uid): bool {
    // Esquema mostrado por el usuario: una fila por documento con tipo/estado.
    $q = $pdo->prepare("SELECT tipo, estado FROM verificaciones_identidad
                        WHERE usuario_id = ? AND tipo IN ('foto_trabajador','ine_trabajador')");
    $q->execute([$uid]);
    $rows = $q->fetchAll(PDO::FETCH_ASSOC);
    $rostro = false; $ine = 0;
    foreach ($rows as $r) {
        if ($r['tipo'] === 'foto_trabajador' && $r['estado'] === 'aprobada') $rostro = true;
        if ($r['tipo'] === 'ine_trabajador' && $r['estado'] === 'aprobada') $ine++;
    }
    return $rostro && $ine >= 2;
}

$ok = ''; $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'solicitar') {
    if (!hash_equals($_SESSION['csrf_ofigo_jobs'], (string)($_POST['csrf'] ?? ''))) {
        $error = 'Formulario vencido. Recarga la página.';
    } else {
        $pubId = filter_input(INPUT_POST, 'publicacion_id', FILTER_VALIDATE_INT);
        $mensaje = trim((string)($_POST['mensaje'] ?? ''));
        $precio = trim((string)($_POST['precio_propuesto'] ?? ''));
        if (!$pubId) $error = 'Trabajo no válido.';
        elseif ($precio !== '' && (!is_numeric($precio) || (float)$precio < 0)) $error = 'Precio propuesto no válido.';
        elseif (!trabajadorVerificado($pdo, $uid)) $error = 'Tu identidad aún no está aprobada. El administrador debe aprobar tu foto y ambos lados del INE.';
        else {
            try {
                $pdo->beginTransaction();
                $q = $pdo->prepare("SELECT id, cliente_id, estado FROM publicaciones WHERE id=? FOR UPDATE");
                $q->execute([$pubId]); $pub = $q->fetch(PDO::FETCH_ASSOC);
                if (!$pub || $pub['estado'] !== 'publicada') throw new RuntimeException('Este trabajo ya no está disponible.');
                if ((int)$pub['cliente_id'] === $uid) throw new RuntimeException('No puedes solicitar tu propia publicación.');
                $q = $pdo->prepare("SELECT id FROM solicitudes WHERE publicacion_id=? AND trabajador_id=? LIMIT 1");
                $q->execute([$pubId, $uid]);
                if ($q->fetch()) throw new RuntimeException('Ya enviaste una propuesta para este trabajo.');
                $q = $pdo->prepare("INSERT INTO solicitudes (publicacion_id, trabajador_id, mensaje, precio_propuesto, estado) VALUES (?,?,?,?, 'pendiente')");
                $q->execute([$pubId, $uid, $mensaje ?: null, $precio === '' ? null : (float)$precio]);
                $pdo->commit();
                $ok = 'Propuesta enviada. Puedes enviar propuestas a otros trabajos sin cancelar esta.';
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $error = $e instanceof RuntimeException ? $e->getMessage() : 'No se pudo enviar la propuesta. Revisa la estructura de la tabla solicitudes.';
            }
        }
    }
}

$cats = $pdo->query("SELECT id,nombre FROM categorias WHERE estado=1 ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
$qtext = trim((string)($_GET['q'] ?? ''));
$cat = filter_input(INPUT_GET, 'categoria', FILTER_VALIDATE_INT) ?: 0;
$min = trim((string)($_GET['min'] ?? ''));
$max = trim((string)($_GET['max'] ?? ''));

$sql = "SELECT p.id,p.titulo,p.descripcion,p.presupuesto,p.fecha_publicacion,
               c.nombre categoria,u.nombre cliente_nombre,u.apellido cliente_apellido,
               d.ciudad,d.estado estado_direccion
        FROM publicaciones p
        JOIN categorias c ON c.id=p.categoria_id
        JOIN usuarios u ON u.id=p.cliente_id
        LEFT JOIN direcciones d ON d.id=p.direccion_id
        WHERE p.estado='publicada'";
$args = [];
if ($qtext !== '') {
    $sql .= " AND (p.titulo LIKE ? OR p.descripcion LIKE ? OR c.nombre LIKE ?)";
    $term = "%$qtext%"; array_push($args, $term, $term, $term);
}
if ($cat > 0) { $sql .= " AND p.categoria_id=?"; $args[] = $cat; }
if ($min !== '' && is_numeric($min) && (float)$min >= 0) { $sql .= " AND p.presupuesto>=?"; $args[] = (float)$min; }
if ($max !== '' && is_numeric($max) && (float)$max >= 0) { $sql .= " AND p.presupuesto<=?"; $args[] = (float)$max; }
$sql .= " ORDER BY p.fecha_publicacion DESC";
$q = $pdo->prepare($sql); $q->execute($args); $jobs = $q->fetchAll(PDO::FETCH_ASSOC);

$q = $pdo->prepare("SELECT publicacion_id,estado FROM solicitudes WHERE trabajador_id=?");
$q->execute([$uid]); $sent = [];
foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $s) $sent[(int)$s['publicacion_id']] = $s['estado'];
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Buscar trabajos | OfiGO</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#f3f5f9;color:#172033;font-family:Arial,sans-serif}.wrap{max-width:1150px;margin:auto;padding:20px}.head,.filter,.job{background:#fff;border-radius:13px;padding:18px;box-shadow:0 3px 14px #0000000a}.head{display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap}.brand{font-size:25px;font-weight:bold;color:#1557d8}.filter{margin:18px 0;display:grid;grid-template-columns:2fr 1fr 1fr 1fr auto;gap:10px;align-items:end}.field{display:block;font-weight:bold;font-size:13px}.field input,.field select,.field textarea{display:block;width:100%;padding:11px;margin-top:6px;border:1px solid #ccd4e0;border-radius:8px;font:inherit}.btn{border:0;border-radius:8px;padding:11px 15px;background:#1557d8;color:white;cursor:pointer;font-weight:bold}.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(270px,1fr));gap:15px}.job h2{margin:10px 0}.muted{color:#667085;font-size:13px}.tag{display:inline-block;background:#edf2fa;border-radius:20px;padding:5px 9px;font-size:12px}.notice{padding:12px;border-radius:8px;background:#e8efff;margin:12px 0}.bad{background:#ffeded;color:#8a2020}.proposal{border-top:1px solid #e2e6ed;margin-top:12px;padding-top:12px}.proposal textarea{min-height:70px}.empty{padding:24px;background:#fff;border-radius:12px}@media(max-width:800px){.filter{grid-template-columns:1fr 1fr}}@media(max-width:520px){.filter{grid-template-columns:1fr}}
</style></head><body><main class="wrap">
<header class="head"><div><div class="brand">OfiGO</div><div>Encuentra trabajos según tus especialidades</div></div><nav><a href="dashboard.php">Mi panel</a> · <a href="perfil-profesional.php">Mi perfil profesional</a> · <a href="mis-resenas.php">Mis reseñas</a></nav></header>
<?php if($ok): ?><div class="notice"><?=h($ok)?></div><?php endif; ?><?php if($error): ?><div class="notice bad"><?=h($error)?></div><?php endif; ?>
<form class="filter" method="get">
<label class="field">Buscar<input name="q" value="<?=h($qtext)?>" placeholder="Ej. fuga, instalación, reparación"></label>
<label class="field">Categoría<select name="categoria"><option value="0">Todas</option><?php foreach($cats as $c): ?><option value="<?=(int)$c['id']?>" <?=$cat===(int)$c['id']?'selected':''?>><?=h($c['nombre'])?></option><?php endforeach; ?></select></label>
<label class="field">Presupuesto mínimo<input type="number" name="min" min="0" step=".01" value="<?=h($min)?>"></label>
<label class="field">Presupuesto máximo<input type="number" name="max" min="0" step=".01" value="<?=h($max)?>"></label>
<button class="btn">Filtrar</button></form>
<h1>Trabajos disponibles (<?=count($jobs)?>)</h1>
<?php if(!$jobs): ?><div class="empty">No hay trabajos con esos filtros. <a href="publicaciones.php">Limpiar filtros</a></div><?php else: ?><div class="grid">
<?php foreach($jobs as $p): $id=(int)$p['id']; ?><article class="job"><span class="tag"><?=h($p['categoria'])?></span><h2><?=h($p['titulo'])?></h2><p><?=nl2br(h($p['descripcion']))?></p>
<p class="muted">Cliente: <?=h($p['cliente_nombre'].' '.$p['cliente_apellido'])?> · <?=h(trim(($p['ciudad']??'').' '.($p['estado_direccion']??'')) ?: 'Ubicación por confirmar')?></p>
<p><b>Presupuesto:</b> <?=$p['presupuesto']!==null?'$'.h(number_format((float)$p['presupuesto'],2)):'A convenir'?></p><p class="muted">Publicado: <?=h($p['fecha_publicacion'])?></p>
<?php if(isset($sent[$id])): ?><div class="notice">Ya enviaste propuesta · Estado: <?=h($sent[$id])?></div><?php else: ?><details class="proposal"><summary class="btn">Enviar propuesta</summary><form method="post"><input type="hidden" name="csrf" value="<?=h($_SESSION['csrf_ofigo_jobs'])?>"><input type="hidden" name="accion" value="solicitar"><input type="hidden" name="publicacion_id" value="<?=$id?>">
<label class="field">Mensaje<textarea name="mensaje" maxlength="3000" placeholder="Explica tu experiencia para este trabajo"></textarea></label><label class="field">Precio propuesto (opcional)<input type="number" name="precio_propuesto" min="0" step=".01"></label><button class="btn">Enviar</button></form></details><?php endif; ?></article><?php endforeach; ?></div><?php endif; ?>
</main></body></html>
