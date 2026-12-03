<?php
require_once dirname(__DIR__) . '/config/auth.php';
protegerRol('cliente');
$uid=(int)($_SESSION['usuario']['id']??0);
if(session_status()!==PHP_SESSION_ACTIVE)session_start();
if(empty($_SESSION['csrf_review']))$_SESSION['csrf_review']=bin2hex(random_bytes(32));
function h($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
$error='';$ok='';
$solicitudId=filter_input(INPUT_GET,'solicitud',FILTER_VALIDATE_INT);
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!hash_equals($_SESSION['csrf_review'],(string)($_POST['csrf']??'')))$error='Formulario vencido.';
 else{
  $sid=filter_input(INPUT_POST,'solicitud_id',FILTER_VALIDATE_INT);
  $rating=filter_input(INPUT_POST,'puntuacion',FILTER_VALIDATE_INT);
  $comment=trim((string)($_POST['comentario']??''));
  if(!$sid||!$rating||$rating<1||$rating>5)$error='Selecciona una puntuación de 1 a 5 estrellas.';
  elseif(mb_strlen($comment)>2000)$error='El comentario es demasiado largo.';
  else try{
   $q=$pdo->prepare("SELECT s.id,s.trabajador_id,p.estado FROM solicitudes s JOIN publicaciones p ON p.id=s.publicacion_id WHERE s.id=? AND p.cliente_id=? AND s.estado='finalizada' LIMIT 1");
   $q->execute([$sid,$uid]);$s=$q->fetch(PDO::FETCH_ASSOC);
   if(!$s)throw new RuntimeException('Solo puedes reseñar un servicio tuyo que esté finalizado.');
   $q=$pdo->prepare("INSERT INTO resenas(solicitud_id,autor_id,trabajador_id,puntuacion,comentario) VALUES(?,?,?,?,?)");
   $q->execute([$sid,$uid,(int)$s['trabajador_id'],$rating,$comment?:null]);
   $ok='Gracias. Tu reseña fue publicada.';
  }catch(Throwable $e){$error=$e instanceof RuntimeException?$e->getMessage():'Ya existe una reseña para este servicio o ocurrió un error al guardarla.';}
 }
}
if(!$solicitudId && $_SERVER['REQUEST_METHOD']!=='POST')$solicitudId=0;
$q=$pdo->prepare("SELECT s.id,p.titulo,u.nombre,u.apellido FROM solicitudes s JOIN publicaciones p ON p.id=s.publicacion_id JOIN usuarios u ON u.id=s.trabajador_id WHERE p.cliente_id=? AND s.estado='finalizada' AND NOT EXISTS(SELECT 1 FROM resenas r WHERE r.solicitud_id=s.id) ORDER BY s.fecha_solicitud DESC");
$q->execute([$uid]);$pendientes=$q->fetchAll(PDO::FETCH_ASSOC);
?><!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Calificar servicio | OfiGO</title><style>body{font-family:Arial;background:#f3f5f9;color:#172033;margin:0}.wrap{max-width:700px;margin:25px auto;padding:18px}.card{background:#fff;border-radius:13px;padding:22px}.field{display:block;margin:14px 0}.field select,.field textarea{display:block;width:100%;padding:11px;margin-top:6px;border:1px solid #ccd4e0;border-radius:8px;font:inherit}.stars{display:flex;flex-direction:row-reverse;justify-content:flex-end;gap:6px}.stars input{display:none}.stars label{font-size:34px;color:#bbb;cursor:pointer}.stars input:checked~label,.stars label:hover,.stars label:hover~label{color:#e5a000}.btn{background:#1557d8;color:#fff;border:0;border-radius:8px;padding:12px 16px;cursor:pointer}.notice{padding:12px;background:#e5f7e9}.err{background:#ffeded}</style></head><body><main class="wrap"><p><a href="dashboard.php">← Mi panel</a></p><section class="card"><h1>Calificar un servicio</h1><?php if($ok):?><p class="notice"><?=h($ok)?></p><?php endif;?><?php if($error):?><p class="notice err"><?=h($error)?></p><?php endif;?><?php if(!$pendientes):?><p>No tienes servicios finalizados pendientes de reseña.</p><?php else:?><form method="post"><input type="hidden" name="csrf" value="<?=h($_SESSION['csrf_review'])?>"><label class="field">Servicio finalizado<select name="solicitud_id" required><?php foreach($pendientes as $p):?><option value="<?=(int)$p['id']?>" <?=($solicitudId===(int)$p['id']?'selected':'')?>><?=h($p['titulo'].' — '.$p['nombre'].' '.$p['apellido'])?></option><?php endforeach;?></select></label><p>Tu puntuación</p><div class="stars"><?php for($i=5;$i>=1;$i--):?><input id="star<?=$i?>" type="radio" name="puntuacion" value="<?=$i?>" required><label for="star<?=$i?>">★</label><?php endfor;?></div><label class="field">Comentario<textarea name="comentario" rows="4" maxlength="2000" placeholder="Comparte cómo fue el servicio"></textarea></label><button class="btn">Publicar reseña</button></form><?php endif;?></section></main></body></html>
