<?php
require_once dirname(__DIR__) . '/config/auth.php';
protegerRol('trabajador');
require_once dirname(__DIR__) . '/includes/verificacion-funciones.php';
$uid=(int)$_SESSION['usuario']['id'];
$dir=dirname(__DIR__,3).DIRECTORY_SEPARATOR.'OfiGO_privado'.DIRECTORY_SEPARATOR.'identidad';
$errores=[]; $exito='';
if(empty($_SESSION['csrf_verificacion'])) $_SESSION['csrf_verificacion']=bin2hex(random_bytes(32));
$actual=ofigoVerificacionActual($pdo,$uid);
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!hash_equals($_SESSION['csrf_verificacion'],$_POST['csrf']??'')) $errores[]='Formulario vencido; recarga la página.';
 else {
  try {
   foreach(['foto_rostro'=>'Foto de rostro','ine_frente'=>'INE por delante','ine_reverso'=>'INE por detrás'] as $k=>$label) {
    if(!isset($_FILES[$k]) || ($_FILES[$k]['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK) throw new RuntimeException('Debes cargar las tres imágenes: rostro, INE frontal e INE trasera.');
   }
   $guardadas=[];
   try {
    foreach(['foto_rostro','ine_frente','ine_reverso'] as $k) $guardadas[$k]=ofigoGuardarImagen($_FILES[$k],$dir);
   } catch(Throwable $e) { foreach($guardadas as $p) @unlink($p); throw $e; }
   $pdo->beginTransaction();
   $sql="INSERT INTO verificaciones_identidad (usuario_id,foto_rostro,ine_frente,ine_reverso,estado,motivo_rechazo,revisado_por,fecha_envio,fecha_revision)
         VALUES (?,?,?,?, 'pendiente',NULL,NULL,NOW(),NULL)
         ON DUPLICATE KEY UPDATE foto_rostro=VALUES(foto_rostro),ine_frente=VALUES(ine_frente),ine_reverso=VALUES(ine_reverso),estado='pendiente',motivo_rechazo=NULL,revisado_por=NULL,fecha_envio=NOW(),fecha_revision=NULL";
   $stmt=$pdo->prepare($sql); $stmt->execute([$uid,$guardadas['foto_rostro'],$guardadas['ine_frente'],$guardadas['ine_reverso']]);
   $pdo->commit();
   $actual=ofigoVerificacionActual($pdo,$uid); $exito='Documentos enviados. Tu cuenta queda pendiente de revisión y no podrás aceptar trabajos hasta recibir aprobación.';
  } catch(Throwable $e) { if($pdo->inTransaction())$pdo->rollBack(); $errores[]=$e->getMessage(); }
 }
}
function h($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
?><!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Verificación | OfiGO</title><style>body{font-family:Arial;background:#f4f6f8;color:#18212f}.wrap{max-width:760px;margin:30px auto;padding:20px}.panel{background:white;padding:24px;border-radius:14px}.field{display:block;margin:18px 0}.field input{display:block;margin-top:8px}.btn{padding:11px 16px;background:#1457d9;color:white;border:0;border-radius:8px;cursor:pointer}.status{padding:12px;background:#eef2f7;border-radius:8px}.err{background:#ffeded;color:#8c1d1d}.ok{background:#e5f7eb}</style></head><body><main class="wrap"><p><a href="../perfil.php">← Mi perfil</a></p><section class="panel"><h1>Verificación de identidad</h1><p>Sube imágenes claras y completas. Aceptamos JPG, PNG o WEBP de hasta 5 MB por imagen. Los documentos se guardan fuera de la carpeta pública del sitio.</p>
<?php if($exito): ?><p class="status ok"><?=h($exito)?></p><?php endif; ?><?php foreach($errores as $e): ?><p class="status err"><?=h($e)?></p><?php endforeach; ?>
<?php if($actual): ?><p class="status">Estado actual: <strong><?=h(ucfirst($actual['estado']))?></strong><?php if($actual['estado']==='rechazada' && $actual['motivo_rechazo']): ?><br>Motivo: <?=h($actual['motivo_rechazo'])?><?php endif; ?></p><?php endif; ?>
<form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?=h($_SESSION['csrf_verificacion'])?>">
<label class="field">1. Foto de tu rostro<input type="file" name="foto_rostro" accept="image/jpeg,image/png,image/webp" required></label>
<label class="field">2. INE por el frente<input type="file" name="ine_frente" accept="image/jpeg,image/png,image/webp" required></label>
<label class="field">3. INE por atrás<input type="file" name="ine_reverso" accept="image/jpeg,image/png,image/webp" required></label>
<p>Al volver a enviar documentos, la verificación regresa a pendiente y necesitará una nueva aprobación.</p><button class="btn" type="submit">Enviar documentos al administrador</button></form></section></main></body></html>
