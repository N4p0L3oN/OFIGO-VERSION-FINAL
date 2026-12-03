<?php
require_once __DIR__ . '/config/auth.php';
protegerPagina();
require_once __DIR__ . '/includes/verificacion-funciones.php';
require_once __DIR__ . '/includes/validaciones.php';

$usuarioId = (int)$_SESSION['usuario']['id'];
$errores = [];
$exito = '';
$stmt = $pdo->prepare("SELECT nombre, apellido, correo, telefono, foto_perfil, rol FROM usuarios WHERE id = ?");
$stmt->execute([$usuarioId]);
$usuario = $stmt->fetch();
if (!$usuario) { http_response_code(404); exit('No se encontró el usuario.'); }

if (empty($_SESSION['csrf_perfil'])) $_SESSION['csrf_perfil'] = bin2hex(random_bytes(32));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_perfil'], $_POST['csrf'] ?? '')) {
        $errores[] = 'La sesión del formulario venció. Recarga la página e inténtalo de nuevo.';
    } else {
        $nombre = trim($_POST['nombre'] ?? '');
        $apellido = trim($_POST['apellido'] ?? '');
        $telefono = trim($_POST['telefono'] ?? '');
        if ($nombre === '' || mb_strlen($nombre) > 100) $errores[] = 'Escribe un nombre válido (máximo 100 caracteres).';
        if ($apellido === '' || mb_strlen($apellido) > 100) $errores[] = 'Escribe un apellido válido (máximo 100 caracteres).';
        if (!ofigoTelefonoValido($telefono)) $errores[] = 'El teléfono debe tener exactamente 10 dígitos, solo números.';
        $nuevaFoto = null;
        if (!$errores && isset($_FILES['foto_perfil']) && ($_FILES['foto_perfil']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            try {
                $dir = __DIR__ . '/assets/uploads/perfiles';
                $ruta = ofigoGuardarImagen($_FILES['foto_perfil'], $dir);
                $nuevaFoto = 'assets/uploads/perfiles/' . basename($ruta);
            } catch (Throwable $e) { $errores[] = $e->getMessage(); }
        }
        if (!$errores) {
            if ($nuevaFoto !== null) {
                $stmt = $pdo->prepare("UPDATE usuarios SET nombre=?, apellido=?, telefono=?, foto_perfil=? WHERE id=?");
                $stmt->execute([$nombre,$apellido,$telefono,$nuevaFoto,$usuarioId]);
                $usuario['foto_perfil'] = $nuevaFoto;
            } else {
                $stmt = $pdo->prepare("UPDATE usuarios SET nombre=?, apellido=?, telefono=? WHERE id=?");
                $stmt->execute([$nombre,$apellido,$telefono,$usuarioId]);
            }
            $_SESSION['usuario']['nombre'] = $nombre;
            $_SESSION['usuario']['apellido'] = $apellido;
            $usuario['nombre']=$nombre; $usuario['apellido']=$apellido; $usuario['telefono']=$telefono;
            $exito = 'Tu perfil se actualizó correctamente.';
        }
    }
}
$verificacion = $usuario['rol'] === 'trabajador' ? ofigoVerificacionActual($pdo, $usuarioId) : null;
function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Mi perfil | OfiGO</title><link rel="stylesheet" href="assets/css/style.css">
<style>body{font-family:Arial,sans-serif;background:#f4f6f8;margin:0;color:#18212f}.wrap{max-width:760px;margin:30px auto;padding:20px}.panel{background:white;border-radius:14px;padding:24px;box-shadow:0 4px 18px #0001}.field{display:block;margin:14px 0}.field input{display:block;width:100%;box-sizing:border-box;padding:11px;margin-top:6px;border:1px solid #ccd3dc;border-radius:8px}.btn{display:inline-block;padding:11px 16px;border:0;border-radius:8px;background:#1457d9;color:#fff;text-decoration:none;cursor:pointer}.status{padding:12px;border-radius:8px;background:#eef2f7;margin:12px 0}.ok{background:#e5f7eb}.err{background:#ffeded;color:#8c1d1d}.avatar{width:100px;height:100px;border-radius:50%;object-fit:cover;background:#eee}</style></head><body><main class="wrap"><p><a href="index.php">← Volver a OfiGO</a></p><section class="panel"><h1>Mi perfil</h1>
<?php if($exito): ?><p class="status ok"><?=h($exito)?></p><?php endif; ?>
<?php foreach($errores as $e): ?><p class="status err"><?=h($e)?></p><?php endforeach; ?>
<?php if(!empty($usuario['foto_perfil'])): ?><img class="avatar" src="<?=h($usuario['foto_perfil'])?>" alt="Foto de perfil"><?php else: ?><div class="status">Todavía no tienes foto de perfil.</div><?php endif; ?>
<form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?=h($_SESSION['csrf_perfil'])?>">
<label class="field">Nombre<input name="nombre" maxlength="100" required value="<?=h($usuario['nombre'])?>"></label>
<label class="field">Apellido<input name="apellido" maxlength="100" required value="<?=h($usuario['apellido'])?>"></label>
<label class="field">Correo (no editable aquí)<input value="<?=h($usuario['correo'])?>" disabled></label>
<label class="field">Teléfono<input name="telefono" maxlength="10" inputmode="numeric" pattern="[0-9]{10}" title="Escribe exactamente 10 dígitos, solo números" placeholder="10 dígitos" oninput="this.value=this.value.replace(/\D/g,'').slice(0,10)" required value="<?=h($usuario['telefono'])?>"></label>
<label class="field">Cambiar foto de perfil (JPG, PNG o WEBP; máximo 5 MB)<input type="file" name="foto_perfil" accept="image/jpeg,image/png,image/webp"></label>
<button class="btn" type="submit">Guardar cambios</button></form>
<?php if($usuario['rol']==='trabajador'): ?><hr><h2>Verificación de identidad</h2>
<?php if(!$verificacion): ?><p class="status">Aún no has enviado tus documentos.</p><?php elseif($verificacion['estado']==='pendiente'): ?><p class="status">Estado: <strong>En revisión</strong>. No podrás aceptar trabajos hasta que el administrador apruebe tu identidad.</p><?php elseif($verificacion['estado']==='aprobada'): ?><p class="status ok">Estado: <strong>Aprobada</strong>. Ya cumples el requisito de identidad.</p><?php else: ?><p class="status err">Estado: <strong>Rechazada</strong>. Motivo: <?=h($verificacion['motivo_rechazo'] ?: 'Consulta al administrador.')?></p><?php endif; ?>
<p><a class="btn" href="trabajador/verificacion.php">Enviar o actualizar documentos</a></p><?php endif; ?>
</section></main></body></html>
