<?php
require_once dirname(__DIR__) . '/config/auth.php';
protegerRol('trabajador');
require_once dirname(__DIR__) . '/includes/verificacion-funciones.php';
require_once dirname(__DIR__) . '/includes/validaciones.php';

$uid=(int)$_SESSION['usuario']['id'];
$mensaje=''; $error='';
if (empty($_SESSION['csrf_trabajador_panel'])) $_SESSION['csrf_trabajador_panel']=bin2hex(random_bytes(32));
$tabesValidas=['trabajos','perfil','identidad','chat'];
$tabActiva=$_POST['tab_activa'] ?? $_GET['tab'] ?? 'trabajos';
if (!in_array($tabActiva,$tabesValidas,true)) $tabActiva='trabajos';

if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!hash_equals($_SESSION['csrf_trabajador_panel'], $_POST['csrf'] ?? '')) {
        $error='El formulario venció. Recarga la página e inténtalo otra vez.';
    } else {
        $accion=$_POST['accion'] ?? '';
        if ($accion==='guardar_perfil') {
            $tabActiva='perfil';
            $nombre=trim($_POST['nombre'] ?? '');
            $apellido=trim($_POST['apellido'] ?? '');
            $telefono=trim($_POST['telefono'] ?? '');
            if ($nombre==='' || mb_strlen($nombre)>100 || $apellido==='' || mb_strlen($apellido)>100 || !ofigoTelefonoValido($telefono)) {
                $error='Revisa tu nombre, apellido y teléfono (10 dígitos, solo números).';
            } else {
                $fotoNueva=null;
                if (isset($_FILES['foto_perfil']) && ($_FILES['foto_perfil']['error'] ?? UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE) {
                    try {
                        $ruta=ofigoGuardarImagen($_FILES['foto_perfil'], dirname(__DIR__).'/assets/uploads/perfiles');
                        $fotoNueva='assets/uploads/perfiles/'.basename($ruta);
                    } catch (Throwable $e) { $error=$e->getMessage(); }
                }
                if (!$error) {
                    if ($fotoNueva!==null) {
                        $q=$pdo->prepare("UPDATE usuarios SET nombre=?,apellido=?,telefono=?,foto_perfil=? WHERE id=?");
                        $q->execute([$nombre,$apellido,$telefono,$fotoNueva,$uid]);
                        $_SESSION['usuario']['foto_perfil']=$fotoNueva;
                    } else {
                        $q=$pdo->prepare("UPDATE usuarios SET nombre=?,apellido=?,telefono=? WHERE id=?");
                        $q->execute([$nombre,$apellido,$telefono,$uid]);
                    }
                    $_SESSION['usuario']['nombre']=$nombre; $_SESSION['usuario']['apellido']=$apellido;
                    $mensaje='Perfil actualizado correctamente.';
                }
            }
        } elseif ($accion==='guardar_verificacion') {
            $tabActiva='identidad';
            try {
                foreach(['foto_rostro','ine_frente','ine_reverso'] as $k) {
                    if (!isset($_FILES[$k]) || ($_FILES[$k]['error'] ?? UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK) throw new RuntimeException('Debes cargar la foto del rostro y ambos lados del INE.');
                }
                // Fuera de htdocs: C:\xampp\OfiGO_privado\identidad
                $privado=dirname(__DIR__,3).DIRECTORY_SEPARATOR.'OfiGO_privado'.DIRECTORY_SEPARATOR.'identidad';
                $guardadas=[];
                try {
                    foreach(['foto_rostro','ine_frente','ine_reverso'] as $k) $guardadas[$k]=ofigoGuardarImagen($_FILES[$k],$privado);
                    $pdo->beginTransaction();
                    // El esquema actual guarda una fila por documento (tipo + ruta_privada).
                    $q=$pdo->prepare("DELETE FROM verificaciones_identidad WHERE usuario_id=? AND tipo IN ('foto_trabajador','ine_trabajador')");
                    $q->execute([$uid]);
                    $q=$pdo->prepare("INSERT INTO verificaciones_identidad (usuario_id,tipo,ruta_privada,estado,observaciones,revisado_por,fecha_envio,fecha_revision) VALUES (?,?,?,'pendiente',NULL,NULL,NOW(),NULL)");
                    $q->execute([$uid,'foto_trabajador',$guardadas['foto_rostro']]);
                    $q->execute([$uid,'ine_trabajador',$guardadas['ine_frente']]);
                    $q->execute([$uid,'ine_trabajador',$guardadas['ine_reverso']]);
                    $pdo->commit();
                    $mensaje='Documentos enviados al administrador. La verificación queda pendiente hasta que apruebe la foto y ambos lados del INE.';
                } catch(Throwable $e) {
                    if($pdo->inTransaction()) $pdo->rollBack();
                    foreach($guardadas as $ruta) @unlink($ruta);
                    throw $e;
                }
            } catch(Throwable $e) { $error=$e->getMessage(); }
        } elseif ($accion==='cancelar_trabajo') {
            $tabActiva='trabajos';
            $solicitudId=filter_input(INPUT_POST,'solicitud_id',FILTER_VALIDATE_INT);
            $motivo=trim($_POST['motivo'] ?? '');
            if (!$solicitudId || mb_strlen($motivo)<10 || mb_strlen($motivo)>1000) {
                $error='Escribe un motivo de al menos 10 caracteres (máximo 1000).';
            } else {
                try {
                    $pdo->beginTransaction();
                    $q=$pdo->prepare("SELECT s.id,s.estado,p.id AS publicacion_id FROM solicitudes s JOIN publicaciones p ON p.id=s.publicacion_id WHERE s.id=? AND s.trabajador_id=? FOR UPDATE");
                    $q->execute([$solicitudId,$uid]); $trabajo=$q->fetch();
                    if (!$trabajo || $trabajo['estado']!=='aceptada') throw new RuntimeException('Este trabajo no está asignado a tu cuenta o ya no se puede cancelar.');
                    $q=$pdo->prepare("UPDATE solicitudes SET estado='cancelada' WHERE id=? AND trabajador_id=? AND estado='aceptada'");
                    $q->execute([$solicitudId,$uid]);
                    $q=$pdo->prepare("INSERT INTO cancelaciones_trabajo (solicitud_id,trabajador_id,motivo) VALUES (?,?,?)");
                    $q->execute([$solicitudId,$uid,$motivo]);
                    $q=$pdo->prepare("SELECT COUNT(*) FROM solicitudes WHERE publicacion_id=? AND estado='aceptada'");
                    $q->execute([$trabajo['publicacion_id']]);
                    if ((int)$q->fetchColumn()===0) {
                        $q=$pdo->prepare("UPDATE publicaciones SET estado='publicada' WHERE id=? AND estado='en_proceso'");
                        $q->execute([$trabajo['publicacion_id']]);
                    }
                    $pdo->commit();
                    $mensaje='Trabajo cancelado. El motivo quedó guardado para seguimiento.';
                } catch(Throwable $e) {
                    if($pdo->inTransaction()) $pdo->rollBack();
                    $error='No se pudo cancelar. Confirma que ejecutaste los dos archivos SQL indicados en LEEME.txt. Detalle: '.$e->getMessage();
                }
            }
        }
    }
}

$q=$pdo->prepare("SELECT id,nombre,apellido,correo,telefono,foto_perfil FROM usuarios WHERE id=?");
$q->execute([$uid]); $usuario=$q->fetch();
$verificacion=ofigoVerificacionActual($pdo,$uid);
$q=$pdo->prepare("SELECT s.id AS solicitud_id,s.estado AS estado_solicitud,s.precio_propuesto,s.mensaje,p.id AS publicacion_id,p.titulo,p.descripcion,p.estado AS estado_publicacion,p.fecha_publicacion,c.nombre AS categoria
FROM solicitudes s JOIN publicaciones p ON p.id=s.publicacion_id LEFT JOIN categorias c ON c.id=p.categoria_id
WHERE s.trabajador_id=? AND s.estado IN ('pendiente','aceptada') ORDER BY (s.estado='aceptada') DESC,s.fecha_solicitud DESC");
$q->execute([$uid]); $misTrabajos=$q->fetchAll();
$q=$pdo->prepare("SELECT s.id,p.titulo FROM solicitudes s JOIN publicaciones p ON p.id=s.publicacion_id WHERE s.trabajador_id=? AND s.estado='aceptada' ORDER BY s.fecha_solicitud DESC");
$q->execute([$uid]); $chats=$q->fetchAll();
function h($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
?><!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Panel trabajador | OfiGO</title><link rel="stylesheet" href="../assets/css/style.css">
<style>
*{box-sizing:border-box}body{margin:0;background:#f3f5f9;color:#18212f;font-family:Arial,sans-serif}.shell{max-width:1180px;margin:auto;padding:20px}.top{display:flex;align-items:center;justify-content:space-between;gap:15px;flex-wrap:wrap;background:#fff;padding:18px 22px;border-radius:15px;box-shadow:0 3px 14px #0000000a}.brand{font-size:25px;font-weight:800;color:#1557d8}.top a{margin-left:12px}.tabs{display:flex;gap:8px;flex-wrap:wrap;margin:18px 0}.tab{border:0;background:#e4e9f2;color:#172033;padding:12px 16px;border-radius:9px;cursor:pointer;font-weight:700}.tab.active{background:#1557d8;color:#fff}.section{display:none}.section.active{display:block}.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(270px,1fr));gap:15px}.card{background:#fff;border-radius:14px;padding:19px;box-shadow:0 3px 14px #0000000a;margin-bottom:15px}.field{display:block;margin:12px 0;font-weight:600}.field input,.field textarea{display:block;width:100%;margin-top:6px;padding:11px;border:1px solid #ccd4e0;border-radius:8px;font:inherit}.btn{display:inline-block;border:0;border-radius:8px;background:#1557d8;color:#fff;padding:11px 15px;text-decoration:none;cursor:pointer;font-weight:700}.btn.danger{background:#b42318}.btn.secondary{background:#e7ebf2;color:#18212f}.muted{color:#5b6575}.notice{padding:12px;border-radius:9px;background:#edf2fa;margin:12px 0}.success{background:#e4f7e9}.error{background:#ffebeb;color:#8d1d1d}.avatar{width:72px;height:72px;border-radius:50%;object-fit:cover;background:#e7ebf2}.status{font-size:13px;font-weight:700;padding:5px 8px;border-radius:20px;background:#edf2fa;display:inline-block}.cancel-form{border-top:1px solid #e3e7ed;margin-top:16px;padding-top:12px}.profile-row{display:flex;gap:14px;align-items:center}.small{font-size:13px}@media(max-width:600px){.shell{padding:12px}.card{padding:15px}.tab{flex:1}}</style>
</head><body><main class="shell">
<header class="top"><div class="profile-row"><?php if(!empty($usuario['foto_perfil'])): ?><img class="avatar" src="../<?=h($usuario['foto_perfil'])?>" alt="Foto de perfil"><?php else: ?><div class="avatar"></div><?php endif; ?><div><div class="brand">OfiGO</div><div>Hola, <?=h($usuario['nombre'])?> <?=h($usuario['apellido'])?></div></div></div><nav><a href="../index.php">Inicio</a><a href="../logout.php">Cerrar sesión</a></nav></header>
<?php if($mensaje): ?><div class="notice success"><?=h($mensaje)?></div><?php endif; ?><?php if($error): ?><div class="notice error"><?=h($error)?></div><?php endif; ?>
<nav class="tabs" aria-label="Secciones del panel"><button type="button" class="tab <?= $tabActiva==='trabajos'?'active':'' ?>" data-tab="trabajos">Mis trabajos</button><button type="button" class="tab <?= $tabActiva==='perfil'?'active':'' ?>" data-tab="perfil">Mi perfil</button><button type="button" class="tab <?= $tabActiva==='identidad'?'active':'' ?>" data-tab="identidad">Verificación de identidad</button><button type="button" class="tab <?= $tabActiva==='chat'?'active':'' ?>" data-tab="chat">Chat</button></nav>

<section id="trabajos" class="section <?= $tabActiva==='trabajos'?'active':'' ?>"><h1>Mis trabajos y propuestas</h1><p class="muted">Todo se administra desde esta pantalla. No necesitas copiar ni escribir enlaces.</p>
<?php if(!$misTrabajos): ?><div class="card"><h3>Aún no tienes trabajos</h3><p>Cuando envíes propuestas, aparecerán aquí.</p><a class="btn" href="publicaciones.php">Buscar trabajos disponibles</a></div><?php endif; ?>
<div class="grid"><?php foreach($misTrabajos as $t): ?><article class="card"><span class="status"><?=h($t['estado_solicitud'])?></span><h2><?=h($t['titulo'])?></h2><p><?=h($t['categoria']??'Servicio')?></p><p><?=nl2br(h($t['descripcion']))?></p><p><strong>Tu propuesta:</strong> $<?=h(number_format((float)$t['precio_propuesto'],2))?></p>
<?php if($t['estado_solicitud']==='aceptada'): ?><p class="notice">Este trabajo está aceptado.</p><a class="btn" href="chat.php?solicitud_id=<?=(int)$t['solicitud_id']?>">Abrir chat</a>
<details class="cancel-form"><summary class="btn danger">Cancelar trabajo</summary><form method="post" onsubmit="return confirm('¿Seguro que quieres cancelar? Debes explicar el motivo.');"><input type="hidden" name="csrf" value="<?=h($_SESSION['csrf_trabajador_panel'])?>"><input type="hidden" name="tab_activa" value="trabajos"><input type="hidden" name="accion" value="cancelar_trabajo"><input type="hidden" name="solicitud_id" value="<?=(int)$t['solicitud_id']?>"><label class="field">Motivo obligatorio (mínimo 10 caracteres)<textarea name="motivo" required minlength="10" maxlength="1000" rows="3" placeholder="Ej. Tuve una emergencia y no podré acudir..."></textarea></label><button class="btn danger" type="submit">Confirmar cancelación</button></form></details>
<?php else: ?><p class="muted">Esperando respuesta del cliente.</p><?php endif; ?></article><?php endforeach; ?></div></section>

<section id="perfil" class="section <?= $tabActiva==='perfil'?'active':'' ?>"><h1>Mi perfil</h1><div class="card"><div class="profile-row"><?php if(!empty($usuario['foto_perfil'])): ?><img class="avatar" src="../<?=h($usuario['foto_perfil'])?>" alt="Foto de perfil"><?php else: ?><div class="avatar"></div><?php endif; ?><div><h2><?=h($usuario['nombre'].' '.$usuario['apellido'])?></h2><p class="muted"><?=h($usuario['correo'])?></p></div></div><form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?=h($_SESSION['csrf_trabajador_panel'])?>"><input type="hidden" name="tab_activa" value="perfil"><input type="hidden" name="accion" value="guardar_perfil"><label class="field">Nombre<input name="nombre" required maxlength="100" value="<?=h($usuario['nombre'])?>"></label><label class="field">Apellido<input name="apellido" required maxlength="100" value="<?=h($usuario['apellido'])?>"></label><label class="field">Teléfono<input name="telefono" maxlength="10" inputmode="numeric" pattern="[0-9]{10}" title="Escribe exactamente 10 dígitos, solo números" placeholder="10 dígitos" oninput="this.value=this.value.replace(/\D/g,'').slice(0,10)" required value="<?=h($usuario['telefono'])?>"></label><label class="field">Foto de perfil (JPG, PNG o WEBP, máximo 5 MB)<input type="file" name="foto_perfil" accept="image/jpeg,image/png,image/webp"></label><button class="btn" type="submit">Guardar cambios</button></form></div></section>

<section id="identidad" class="section <?= $tabActiva==='identidad'?'active':'' ?>"><h1>Verificación de identidad</h1><div class="card">
<?php if(!$verificacion): ?><p class="notice">Todavía no has enviado tus documentos. No podrás aceptar trabajos hasta que el administrador los apruebe.</p><?php elseif($verificacion['estado']==='pendiente'): ?><p class="notice">Estado: <strong>En revisión</strong>. No puedes aceptar trabajos todavía.</p><?php elseif($verificacion['estado']==='aprobada'): ?><p class="notice success">Estado: <strong>Aprobada</strong>. Tu identidad está aprobada por el administrador.</p><?php else: ?><p class="notice error">Estado: <strong>Rechazada</strong>. Motivo: <?=h($verificacion['motivo_rechazo']?:'Consulta al administrador.')?></p><?php endif; ?>
<form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?=h($_SESSION['csrf_trabajador_panel'])?>"><input type="hidden" name="tab_activa" value="identidad"><input type="hidden" name="accion" value="guardar_verificacion"><p>Sube las tres imágenes aquí sin salir de la lobby. JPG, PNG o WEBP, máximo 5 MB cada una. Al reenviar, la verificación vuelve a pendiente.</p><label class="field">Foto de tu rostro<input type="file" name="foto_rostro" accept="image/jpeg,image/png,image/webp" required></label><label class="field">INE por delante<input type="file" name="ine_frente" accept="image/jpeg,image/png,image/webp" required></label><label class="field">INE por detrás<input type="file" name="ine_reverso" accept="image/jpeg,image/png,image/webp" required></label><button class="btn" type="submit">Enviar documentos</button></form></div></section>

<section id="chat" class="section <?= $tabActiva==='chat'?'active':'' ?>"><h1>Chat</h1><div class="grid"><?php if(!$chats): ?><div class="card"><p>Tus chats aparecerán cuando un cliente acepte una propuesta.</p></div><?php else: foreach($chats as $c): ?><article class="card"><h3><?=h($c['titulo'])?></h3><a class="btn" href="chat.php?solicitud_id=<?=(int)$c['id']?>">Abrir conversación</a></article><?php endforeach; endif; ?></div></section>
</main><script>
document.querySelectorAll('[data-tab]').forEach(btn=>btn.addEventListener('click',()=>{document.querySelectorAll('[data-tab]').forEach(b=>b.classList.toggle('active',b===btn));document.querySelectorAll('.section').forEach(s=>s.classList.toggle('active',s.id===btn.dataset.tab));}));
</script></body></html>
