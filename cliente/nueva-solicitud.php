<?php
require_once __DIR__ . '/../config/auth.php';
protegerRol('cliente');
$usuario = $_SESSION['usuario'];
$error = '';
$categorias = $pdo->query("SELECT id, nombre FROM categorias WHERE estado = 1 ORDER BY nombre")->fetchAll();

$aprobadaStmt = $pdo->prepare("SELECT id FROM verificaciones_identidad WHERE usuario_id = ? AND tipo = 'ine_cliente' AND estado = 'aprobada' LIMIT 1");
$aprobadaStmt->execute([$usuario['id']]);
$identidadAprobada = (bool)$aprobadaStmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $categoriaId = filter_input(INPUT_POST, 'categoria_id', FILTER_VALIDATE_INT);
    $titulo = trim($_POST['titulo'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');
    $presupuestoRaw = trim($_POST['presupuesto'] ?? '');
    $calle = trim($_POST['calle'] ?? '');
    $numero = trim($_POST['numero'] ?? '');
    $colonia = trim($_POST['colonia'] ?? '');
    $ciudad = trim($_POST['ciudad'] ?? '');
    $estadoDireccion = trim($_POST['estado'] ?? '');
    $cp = trim($_POST['codigo_postal'] ?? '');
    $referencias = trim($_POST['referencias'] ?? '');
    $presupuesto = null;

    if ($presupuestoRaw !== '') {
        if (!is_numeric($presupuestoRaw) || (float)$presupuestoRaw < 0) $error = 'El presupuesto debe ser un número válido.';
        else $presupuesto = (float)$presupuestoRaw;
    }
    if (!$error && (!$categoriaId || $titulo === '' || $descripcion === '' || $calle === '' || $colonia === '' || $ciudad === '' || $estadoDireccion === '')) {
        $error = 'Completa todos los campos obligatorios.';
    }
    if (!$error && (mb_strlen($titulo) > 150 || mb_strlen($descripcion) > 5000)) $error = 'El título o la descripción son demasiado largos.';

    $ine = $_FILES['ine'] ?? null;
    $ineCandidate = null;
    if (!$error && !$identidadAprobada) {
        if (!$ine || $ine['error'] !== UPLOAD_ERR_OK) $error = 'Adjunta una foto de tu INE para verificar tu identidad.';
        elseif ($ine['size'] > 5 * 1024 * 1024) $error = 'La imagen de la INE debe pesar máximo 5 MB.';
        else {
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($ine['tmp_name']);
            $allowed = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
            if (!isset($allowed[$mime])) $error = 'La INE debe ser JPG, PNG o WEBP.';
            else $ineCandidate = ['tmp'=>$ine['tmp_name'], 'ext'=>$allowed[$mime]];
        }
    }

    $photos = [];
    $upload = $_FILES['fotos'] ?? null;
    if (!$error && $upload && is_array($upload['name'])) {
        if (count($upload['name']) > 5) $error = 'Puedes seleccionar hasta 5 fotos del problema.';
        $allowed = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
        for ($i=0; !$error && $i<count($upload['name']); $i++) {
            if ($upload['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
            if ($upload['error'][$i] !== UPLOAD_ERR_OK) { $error = 'No se pudo cargar una de las fotos.'; break; }
            if ($upload['size'][$i] > 5*1024*1024) { $error = 'Cada foto debe pesar máximo 5 MB.'; break; }
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name'][$i]);
            if (!isset($allowed[$mime])) { $error = 'Las fotos deben ser JPG, PNG o WEBP.'; break; }
            $photos[] = ['tmp'=>$upload['tmp_name'][$i], 'ext'=>$allowed[$mime]];
        }
    }

    $privateDir = __DIR__ . '/../storage/private';
    if (!$error && !is_dir($privateDir) && !mkdir($privateDir, 0750, true)) $error = 'No se pudo preparar el almacenamiento privado.';

    if (!$error) {
        $saved = [];
        try {
            $pdo->beginTransaction();
            $d = $pdo->prepare("INSERT INTO direcciones (usuario_id, alias, calle, numero, colonia, ciudad, estado, codigo_postal, referencias) VALUES (?, 'Servicio OfiGO', ?, ?, ?, ?, ?, ?, ?)");
            $d->execute([$usuario['id'], $calle, $numero ?: null, $colonia, $ciudad, $estadoDireccion, $cp ?: null, $referencias ?: null]);
            $direccionId = (int)$pdo->lastInsertId();

            $p = $pdo->prepare("INSERT INTO publicaciones (cliente_id, categoria_id, direccion_id, titulo, descripcion, presupuesto, estado) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $p->execute([$usuario['id'], $categoriaId, $direccionId, $titulo, $descripcion, $presupuesto, $identidadAprobada ? 'publicada' : 'pendiente_verificacion']);
            $publicacionId = (int)$pdo->lastInsertId();
            $prefix = 'ofigo_' . bin2hex(random_bytes(12));

            if ($ineCandidate) {
                $filename = $prefix . '_ine.' . $ineCandidate['ext'];
                $dest = $privateDir . '/' . $filename;
                if (!move_uploaded_file($ineCandidate['tmp'], $dest)) throw new RuntimeException('No se pudo guardar la INE.');
                $saved[] = $dest;
                $v = $pdo->prepare("INSERT INTO verificaciones_identidad (usuario_id, tipo, ruta_privada, estado) VALUES (?, 'ine_cliente', ?, 'pendiente')");
                $v->execute([$usuario['id'], 'storage/private/' . $filename]);
                $pdo->prepare("UPDATE usuarios SET verificacion_identidad = 'pendiente' WHERE id = ?")->execute([$usuario['id']]);
            }
            $a = $pdo->prepare("INSERT INTO archivos (publicacion_id, nombre, ruta, tipo) VALUES (?, ?, ?, 'imagen')");
            foreach ($photos as $i=>$photo) {
                $filename = $prefix . '_foto_' . ($i+1) . '.' . $photo['ext'];
                $dest = $privateDir . '/' . $filename;
                if (!move_uploaded_file($photo['tmp'], $dest)) throw new RuntimeException('No se pudo guardar una foto del problema.');
                $saved[] = $dest;
                $a->execute([$publicacionId, $filename, 'storage/private/' . $filename]);
            }
            $pdo->commit();
            header('Location: dashboard.php?solicitud=creada');
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            foreach ($saved as $path) if (is_file($path)) @unlink($path);
            error_log($e->getMessage());
            $error = 'No se pudo guardar la solicitud. Revisa la configuración e inténtalo otra vez.';
        }
    }
}
$selectedCategory = (int)($_GET['categoria'] ?? 0);
?>
<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Nueva solicitud | OfiGO</title><link rel="stylesheet" href="../assets/css/style.css"><script defer src="../assets/js/app.js"></script></head><body>
<header class="site-header"><a class="brand" href="../index.php"><span class="brand-mark">O</span> OfiGO</a><nav class="main-nav"><a href="dashboard.php">Mi panel</a><a href="../logout.php">Cerrar sesión</a></nav></header>
<main class="dashboard-shell"><div class="dashboard-top"><div><span class="eyebrow">Nuevo servicio</span><h1>¿Qué necesita tu hogar?</h1><p>Describe el problema y agrega fotos para que el profesional pueda consultarlas.</p></div><a class="button button-outline" href="dashboard.php">Volver al panel</a></div>
<?php if ($error): ?><div class="mensaje error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
<div class="dashboard-card"><form method="POST" enctype="multipart/form-data" class="form-auth" style="max-width:none;box-shadow:none;border:0;padding:0">
<div class="form-grid">
<div><label for="categoria_id">Categoría *</label><select id="categoria_id" name="categoria_id" required><option value="">Selecciona</option><?php foreach($categorias as $cat): ?><option value="<?= (int)$cat['id'] ?>" <?= $selectedCategory===(int)$cat['id']?'selected':'' ?>><?= htmlspecialchars($cat['nombre']) ?></option><?php endforeach; ?></select></div>
<div><label for="titulo">Título breve *</label><input id="titulo" name="titulo" maxlength="150" required placeholder="Ej. Fuga debajo del fregadero" value="<?= htmlspecialchars($_POST['titulo'] ?? '') ?>"></div>
<div class="full"><label for="descripcion">Describe el problema *</label><textarea id="descripcion" name="descripcion" rows="4" maxlength="5000" required><?= htmlspecialchars($_POST['descripcion'] ?? '') ?></textarea></div>
<div><label for="presupuesto">Presupuesto aproximado (opcional)</label><input id="presupuesto" name="presupuesto" type="number" min="0" step="0.01" value="<?= htmlspecialchars($_POST['presupuesto'] ?? '') ?>"></div>
<div><label for="fotos">Fotos del problema (máximo 5)</label><input id="fotos" name="fotos[]" type="file" accept="image/jpeg,image/png,image/webp" multiple data-max-mb="5"><p class="file-note">JPG, PNG o WEBP; máximo 5 MB por foto.</p></div>
<div class="full"><h2 style="margin-top:20px">Dirección del servicio</h2></div>
<div class="full"><label for="calle">Calle *</label><input id="calle" name="calle" maxlength="150" required value="<?= htmlspecialchars($_POST['calle'] ?? '') ?>"></div>
<div><label for="numero">Número exterior/interior</label><input id="numero" name="numero" maxlength="20" value="<?= htmlspecialchars($_POST['numero'] ?? '') ?>"></div>
<div><label for="colonia">Colonia *</label><input id="colonia" name="colonia" maxlength="100" required value="<?= htmlspecialchars($_POST['colonia'] ?? '') ?>"></div>
<div><label for="ciudad">Ciudad *</label><input id="ciudad" name="ciudad" maxlength="100" required value="<?= htmlspecialchars($_POST['ciudad'] ?? '') ?>"></div>
<div><label for="estado">Estado *</label><input id="estado" name="estado" maxlength="100" required value="<?= htmlspecialchars($_POST['estado'] ?? '') ?>"></div>
<div><label for="codigo_postal">Código postal</label><input id="codigo_postal" name="codigo_postal" maxlength="10" value="<?= htmlspecialchars($_POST['codigo_postal'] ?? '') ?>"></div>
<div class="full"><label for="referencias">Referencias para llegar</label><textarea id="referencias" name="referencias" rows="2" maxlength="2000"><?= htmlspecialchars($_POST['referencias'] ?? '') ?></textarea></div>
<div class="full"><h2 style="margin-top:20px">Verificación de identidad</h2>
<?php if ($identidadAprobada): ?><p class="file-note">Tu INE ya fue aprobada. No necesitas volver a subirla.</p><?php else: ?><label for="ine">Foto de tu INE *</label><input id="ine" name="ine" type="file" accept="image/jpeg,image/png,image/webp" required data-max-mb="5"><p class="file-note">Se guardará de forma privada para revisión; los trabajadores no podrán verla. Máximo 5 MB.</p><?php endif; ?></div>
<div class="full"><p class="file-note">Si tu identidad aún no está aprobada, la solicitud quedará pendiente y no estará disponible para contratación.</p></div>
<div class="full"><button type="submit">Enviar solicitud →</button></div>
</div></form></div></main></body></html>
