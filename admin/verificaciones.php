<?php
require_once dirname(__DIR__) . '/config/auth.php';
protegerRol('admin');
if(empty($_SESSION['csrf_admin_verif'])) $_SESSION['csrf_admin_verif']=bin2hex(random_bytes(32));
$errores=[];$exito='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!hash_equals($_SESSION['csrf_admin_verif'],$_POST['csrf']??'')) $errores[]='Formulario vencido.';
 else {
  $id=filter_input(INPUT_POST,'id',FILTER_VALIDATE_INT);
  $accion=$_POST['accion']??'';
  $motivo=trim($_POST['motivo']??'');
  if(!$id || !in_array($accion,['aprobar','rechazar'],true)) $errores[]='Solicitud no válida.';
  elseif($accion==='rechazar' && $motivo==='') $errores[]='Escribe el motivo del rechazo para que el trabajador pueda corregirlo.';
  else {
   $estado=$accion==='aprobar'?'aprobada':'rechazada';
   $stmt=$pdo->prepare("UPDATE verificaciones_identidad SET estado=?, motivo_rechazo=?, revisado_por=?, fecha_revision=NOW() WHERE id=?");
   $stmt->execute([$estado,$accion==='rechazar'?$motivo:null,(int)$_SESSION['usuario']['id'],$id]);
   $exito='Verificación actualizada.';
  }
 }
}
$stmt=$pdo->query("SELECT v.*,u.nombre,u.apellido,u.correo,u.telefono FROM verificaciones_identidad v JOIN usuarios u ON u.id=v.usuario_id ORDER BY FIELD(v.estado,'pendiente','rechazada','aprobada'),v.fecha_envio DESC");
$items=$stmt->fetchAll();
function h($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
?><!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Verificaciones | OfiGO</title><style>body{font-family:Arial;background:#f4f6f8;color:#18212f}.wrap{max-width:1100px;margin:24px auto;padding:18px}.card{background:white;padding:20px;margin:16px 0;border-radius:12px;box-shadow:0 3px 12px #0001}.status{padding:10px;background:#eef2f7;border-radius:8px}.ok{background:#e5f7eb}.err{background:#ffeded;color:#8c1d1d}.btn{padding:10px 14px;border:0;border-radius:8px;background:#1457d9;color:white;cursor:pointer}.reject{background:#a12626}.field{display:block;margin:10px 0}.field input{width:100%;box-sizing:border-box;padding:9px}.doc{display:inline-block;margin:8px 12px 8px 0}.doc img{display:block;max-width:260px;max-height:200px;object-fit:contain;border:1px solid #ddd;margin-top:6px}</style></head><body><main class="wrap"><p><a href="dashboard.php">← Panel administrador</a></p><h1>Verificaciones de identidad</h1><p>Solo revisa documentos dentro de OfiGO. No descargues ni compartas las imágenes fuera del proceso autorizado.</p>
<?php if($exito): ?><p class="status ok"><?=h($exito)?></p><?php endif; ?><?php foreach($errores as $e): ?><p class="status err"><?=h($e)?></p><?php endforeach; ?>
<?php if(!$items): ?><p class="card">Todavía no hay documentos enviados.</p><?php endif; ?>
<?php foreach($items as $v): ?><section class="card"><h2><?=h($v['nombre'].' '.$v['apellido'])?></h2><p><?=h($v['correo'])?> · <?=h($v['telefono'])?></p><p class="status">Estado: <strong><?=h($v['estado'])?></strong> · Enviado: <?=h($v['fecha_envio'])?></p>
<?php foreach(['foto_rostro'=>'Foto de rostro','ine_frente'=>'INE frontal','ine_reverso'=>'INE trasera'] as $key=>$label): ?><div class="doc"><strong><?=h($label)?></strong><br><img src="verificacion-archivo.php?id=<?=(int)$v['id']?>&tipo=<?=h($key)?>" alt="<?=h($label)?>"></div><?php endforeach; ?>
<?php if($v['estado']!=='aprobada'): ?><form method="post"><input type="hidden" name="csrf" value="<?=h($_SESSION['csrf_admin_verif'])?>"><input type="hidden" name="id" value="<?=(int)$v['id']?>"><button class="btn" name="accion" value="aprobar" type="submit">Aprobar</button>
<label class="field">Motivo del rechazo (obligatorio si rechazas)<input name="motivo" maxlength="500" placeholder="Ej. La imagen trasera no se lee completa"></label><button class="btn reject" name="accion" value="rechazar" type="submit">Rechazar</button></form><?php elseif($v['motivo_rechazo']): ?><p>Motivo: <?=h($v['motivo_rechazo'])?></p><?php endif; ?></section><?php endforeach; ?></main></body></html>
