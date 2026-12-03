<?php
require_once __DIR__ . '/../config/auth.php';
protegerRol('cliente');
require_once dirname(__DIR__) . '/includes/verificacion-funciones.php';

function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function estrellas($n) { $n = max(0, min(5, (int)round($n))); return str_repeat('★', $n) . str_repeat('☆', 5 - $n); }

$clienteId = (int)$_SESSION['usuario']['id'];
$trabajadorId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$trabajadorId) { http_response_code(400); exit('Solicitud inválida.'); }

// Privacidad: un cliente solo puede ver el perfil de trabajadores que enviaron
// una propuesta a alguna de SUS publicaciones.
$q = $pdo->prepare("SELECT 1 FROM solicitudes s JOIN publicaciones p ON p.id = s.publicacion_id
                    WHERE s.trabajador_id = ? AND p.cliente_id = ? LIMIT 1");
$q->execute([$trabajadorId, $clienteId]);
if (!$q->fetchColumn()) { http_response_code(403); exit('No tienes acceso a este perfil.'); }

// Datos del trabajador (no se expone correo ni teléfono antes de coordinar el servicio).
$q = $pdo->prepare("SELECT u.id, u.nombre, u.apellido, u.foto_perfil, pt.id AS perfil_id, pt.descripcion, pt.experiencia
                    FROM usuarios u LEFT JOIN perfiles_trabajadores pt ON pt.usuario_id = u.id
                    WHERE u.id = ? AND u.rol = 'trabajador'");
$q->execute([$trabajadorId]);
$t = $q->fetch();
if (!$t) { http_response_code(404); exit('Perfil no disponible.'); }

// Especialidades
$especialidades = [];
if (!empty($t['perfil_id'])) {
    $q = $pdo->prepare("SELECT c.nombre FROM trabajador_categorias tc JOIN categorias c ON c.id = tc.categoria_id
                        WHERE tc.trabajador_id = ? ORDER BY c.nombre");
    $q->execute([(int)$t['perfil_id']]);
    $especialidades = $q->fetchAll(PDO::FETCH_COLUMN);
}

// Reputación
$q = $pdo->prepare("SELECT AVG(puntuacion) AS promedio, COUNT(*) AS total FROM resenas WHERE trabajador_id = ?");
$q->execute([$trabajadorId]);
$rep = $q->fetch();
$totalResenas = (int)($rep['total'] ?? 0);

// Trabajos completados (solicitudes finalizadas) con su reseña, si la tienen.
$q = $pdo->prepare("SELECT COUNT(*) FROM solicitudes WHERE trabajador_id = ? AND estado = 'finalizada'");
$q->execute([$trabajadorId]);
$totalCompletados = (int)$q->fetchColumn();

$q = $pdo->prepare("SELECT p.titulo, c.nombre AS categoria, r.puntuacion, r.comentario, r.fecha_resena,
                           uc.nombre AS autor_nombre, uc.apellido AS autor_apellido
                    FROM solicitudes s
                    JOIN publicaciones p ON p.id = s.publicacion_id
                    JOIN categorias c ON c.id = p.categoria_id
                    JOIN usuarios uc ON uc.id = p.cliente_id
                    LEFT JOIN resenas r ON r.solicitud_id = s.id
                    WHERE s.trabajador_id = ? AND s.estado = 'finalizada'
                    ORDER BY COALESCE(r.fecha_resena, p.fecha_publicacion) DESC
                    LIMIT 50");
$q->execute([$trabajadorId]);
$trabajos = $q->fetchAll();

$verificado = ofigoEsTrabajadorAprobado($pdo, $trabajadorId);
$nombreCompleto = trim($t['nombre'] . ' ' . $t['apellido']);
$inicial = mb_strtoupper(mb_substr($t['nombre'], 0, 1));
$exp = (int)($t['experiencia'] ?? 0);
?>
<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Perfil de <?= h($nombreCompleto) ?> | OfiGO</title><link rel="stylesheet" href="../assets/css/style.css"><style>
.perfil-head{display:flex;gap:22px;align-items:center;flex-wrap:wrap}
.perfil-avatar{width:96px;height:96px;border-radius:50%;object-fit:cover;background:var(--mint);display:grid;place-items:center;font:800 38px Manrope,sans-serif;color:var(--green);flex:none}
.perfil-head h1{font:800 28px Manrope,sans-serif;margin-bottom:6px}
.chips{display:flex;gap:8px;flex-wrap:wrap;margin-top:10px}
.chip{display:inline-block;padding:5px 11px;border-radius:20px;background:#edf4ee;color:var(--green);font-size:12px;font-weight:700}
.chip.neutral{background:#f1f3f2;color:var(--muted)}
.estrellas{color:#e5a000;letter-spacing:2px}
.resumen{display:flex;gap:28px;flex-wrap:wrap}
.resumen strong{display:block;font:800 26px Manrope,sans-serif;color:var(--ink)}
.resumen span{font-size:13px;color:var(--muted)}
.trabajo-meta{display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;align-items:center}
</style></head><body>
<header class="site-header"><a class="brand" href="../index.php"><span class="brand-mark">O</span> OfiGO</a><nav class="main-nav"><a href="dashboard.php">Mi panel</a><a href="../logout.php">Cerrar sesión</a></nav></header>
<main class="dashboard-shell">
<div class="dashboard-top"><div><span class="eyebrow">Perfil del trabajador</span></div><a class="button button-outline" href="dashboard.php">← Volver a mis solicitudes</a></div>

<section class="dashboard-card">
  <div class="perfil-head">
    <?php if (!empty($t['foto_perfil'])): ?><img class="perfil-avatar" src="../<?= h($t['foto_perfil']) ?>" alt="Foto de <?= h($nombreCompleto) ?>"><?php else: ?><div class="perfil-avatar" aria-hidden="true"><?= h($inicial) ?></div><?php endif; ?>
    <div>
      <h1><?= h($nombreCompleto) ?></h1>
      <?php if ($totalResenas > 0): ?><div><span class="estrellas"><?= estrellas($rep['promedio']) ?></span> <strong><?= number_format((float)$rep['promedio'], 1) ?></strong> · <?= $totalResenas ?> <?= $totalResenas === 1 ? 'reseña' : 'reseñas' ?></div><?php else: ?><div>Aún sin calificaciones</div><?php endif; ?>
      <div class="chips">
        <?php if ($verificado): ?><span class="chip">✓ Identidad verificada por OfiGO</span><?php else: ?><span class="chip neutral">Identidad en revisión</span><?php endif; ?>
        <?php foreach ($especialidades as $esp): ?><span class="chip neutral"><?= h($esp) ?></span><?php endforeach; ?>
      </div>
    </div>
  </div>
</section>

<section class="dashboard-card">
  <h2>Sobre el trabajador</h2>
  <?php if (trim((string)($t['descripcion'] ?? '')) !== ''): ?><p><?= nl2br(h($t['descripcion'])) ?></p><?php else: ?><p>Este trabajador aún no ha escrito su descripción profesional.</p><?php endif; ?>
  <div class="resumen" style="margin-top:18px">
    <div><strong><?= $totalCompletados ?></strong><span>trabajos completados en OfiGO</span></div>
    <div><strong><?= $exp > 0 ? $exp : '—' ?></strong><span><?= $exp === 1 ? 'año de experiencia' : 'años de experiencia' ?></span></div>
  </div>
</section>

<section class="dashboard-card">
  <h2>Trabajos previos completados (<?= $totalCompletados ?>)</h2>
  <?php if (!$trabajos): ?><p>Este trabajador todavía no tiene trabajos completados en OfiGO.</p><?php else: ?>
  <div class="data-list">
    <?php foreach ($trabajos as $j): ?>
    <article class="data-item">
      <div class="trabajo-meta"><h3><?= h($j['titulo']) ?></h3><span class="pill"><?= h($j['categoria']) ?></span></div>
      <?php if ($j['puntuacion'] !== null): ?>
        <p><span class="estrellas"><?= estrellas($j['puntuacion']) ?></span></p>
        <?php if (trim((string)$j['comentario']) !== ''): ?><p><?= nl2br(h($j['comentario'])) ?></p><?php endif; ?>
        <p><small>Reseña de <?= h($j['autor_nombre'] . ' ' . mb_substr($j['autor_apellido'], 0, 1) . '.') ?> · <?= h(date('d/m/Y', strtotime($j['fecha_resena']))) ?></small></p>
      <?php else: ?>
        <p><small>Trabajo completado · sin reseña todavía</small></p>
      <?php endif; ?>
    </article>
    <?php endforeach; ?>
  </div>
  <?php if ($totalCompletados > count($trabajos)): ?><p style="margin-top:12px"><small>Se muestran los <?= count($trabajos) ?> más recientes.</small></p><?php endif; ?>
  <?php endif; ?>
</section>
</main></body></html>
