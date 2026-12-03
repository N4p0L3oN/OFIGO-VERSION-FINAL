<?php
require_once dirname(__DIR__) . '/config/auth.php';
protegerRol('trabajador');
$uid=(int)($_SESSION['usuario']['id']??0);
if(session_status()!==PHP_SESSION_ACTIVE)session_start();
if(empty($_SESSION['csrf_prof']))$_SESSION['csrf_prof']=bin2hex(random_bytes(32));
function h($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
$ok='';$err='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!hash_equals($_SESSION['csrf_prof'],(string)($_POST['csrf']??'')))$err='Formulario vencido.';
 else{
  $desc=trim((string)($_POST['descripcion']??''));$exp=filter_input(INPUT_POST,'experiencia',FILTER_VALIDATE_INT);
  $chosen=array_unique(array_filter(array_map('intval',$_POST['categorias']??[]),fn($v)=>$v>0));
  if(mb_strlen($desc)>3000||$exp===false||$exp===null||$exp<0||$exp>80)$err='Revisa la descripción o los años de experiencia.';
  else try{
   $pdo->beginTransaction();
   $q=$pdo->prepare("INSERT INTO perfiles_trabajadores(usuario_id,descripcion,experiencia) VALUES(?,?,?) ON DUPLICATE KEY UPDATE descripcion=VALUES(descripcion),experiencia=VALUES(experiencia)");
   $q->execute([$uid,$desc,$exp]);
   $q=$pdo->prepare("SELECT id FROM perfiles_trabajadores WHERE usuario_id=?");$q->execute([$uid]);$perfilId=(int)$q->fetchColumn();
   $q=$pdo->prepare("DELETE FROM trabajador_categorias WHERE trabajador_id=?");$q->execute([$perfilId]);
   $ins=$pdo->prepare("INSERT INTO trabajador_categorias(trabajador_id,categoria_id) SELECT ?,id FROM categorias WHERE id=? AND estado=1");
   foreach($chosen as $cid)$ins->execute([$perfilId,$cid]);
   $pdo->commit();$ok='Perfil profesional actualizado.';
  }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();$err='No se pudo guardar. Comprueba que existan las tablas perfiles_trabajadores y trabajador_categorias.';}
 }
}
$q=$pdo->prepare("SELECT descripcion,experiencia FROM perfiles_trabajadores WHERE usuario_id=?");$q->execute([$uid]);$p=$q->fetch(PDO::FETCH_ASSOC)?:['descripcion'=>'','experiencia'=>0];
$cats=$pdo->query("SELECT id,nombre FROM categorias WHERE estado=1 ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
$q=$pdo->prepare("SELECT tc.categoria_id FROM trabajador_categorias tc JOIN perfiles_trabajadores pt ON pt.id=tc.trabajador_id WHERE pt.usuario_id=?");$q->execute([$uid]);$selected=array_map('intval',$q->fetchAll(PDO::FETCH_COLUMN));
?><!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Mi perfil profesional | OfiGO</title><style>body{font-family:Arial;background:#f3f5f9;margin:0;color:#172033}.wrap{max-width:850px;margin:25px auto;padding:18px}.card{background:#fff;padding:22px;border-radius:14px}.field{display:block;margin:14px 0;font-weight:bold}.field input,.field textarea{display:block;width:100%;box-sizing:border-box;padding:11px;margin-top:6px;border:1px solid #ccd4e0;border-radius:8px;font:inherit}.cats{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:10px;margin:15px 0}.btn{background:#1557d8;color:#fff;border:0;border-radius:8px;padding:12px 16px;cursor:pointer}.ok{background:#e4f7e9;padding:12px}.err{background:#ffeded;padding:12px}</style></head><body><main class="wrap"><p><a href="dashboard.php">← Mi panel</a></p><section class="card"><h1>Mi perfil profesional</h1><p>Explica qué trabajos sabes realizar y selecciona todas tus especialidades.</p><?php if($ok):?><p class="ok"><?=h($ok)?></p><?php endif;?><?php if($err):?><p class="err"><?=h($err)?></p><?php endif;?><form method="post"><input type="hidden" name="csrf" value="<?=h($_SESSION['csrf_prof'])?>"><label class="field">Descripción profesional<textarea name="descripcion" rows="6" maxlength="3000" placeholder="Tengo experiencia en..."><?=h($p['descripcion'])?></textarea></label><label class="field">Años de experiencia<input type="number" name="experiencia" min="0" max="80" value="<?=(int)$p['experiencia']?>" required></label><h3>Especialidades</h3><div class="cats"><?php foreach($cats as $c):?><label><input type="checkbox" name="categorias[]" value="<?=(int)$c['id']?>" <?=in_array((int)$c['id'],$selected,true)?'checked':''?>> <?=h($c['nombre'])?></label><?php endforeach;?></div><button class="btn">Guardar perfil</button></form></section></main></body></html>
