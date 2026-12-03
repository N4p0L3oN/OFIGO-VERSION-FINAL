<?php
/** Compatible con el esquema existente: una fila por documento en verificaciones_identidad. */
function ofigoVerificacionActual(PDO $pdo, int $usuarioId): ?array {
    $stmt = $pdo->prepare("SELECT tipo, estado, observaciones, fecha_envio FROM verificaciones_identidad WHERE usuario_id = ? AND tipo IN ('foto_trabajador','ine_trabajador') ORDER BY fecha_envio DESC, id DESC");
    $stmt->execute([$usuarioId]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (!$rows) return null;
    $estados = [];
    $observaciones = [];
    $conteoIne = 0;
    foreach ($rows as $row) {
        if ($row['tipo'] === 'foto_trabajador') $estados['foto'] = $row['estado'];
        if ($row['tipo'] === 'ine_trabajador') { $conteoIne++; $estados['ine'.$conteoIne] = $row['estado']; }
        if ($row['estado'] === 'rechazada' && !empty($row['observaciones'])) $observaciones[] = $row['observaciones'];
    }
    $estado = 'pendiente';
    if (in_array('rechazada', $estados, true)) $estado = 'rechazada';
    elseif (isset($estados['foto'], $estados['ine1'], $estados['ine2']) && $estados['foto'] === 'aprobada' && $estados['ine1'] === 'aprobada' && $estados['ine2'] === 'aprobada') $estado = 'aprobada';
    return ['estado'=>$estado, 'motivo_rechazo'=>implode(' · ', array_unique($observaciones)), 'documentos'=>$rows];
}
function ofigoEsTrabajadorAprobado(PDO $pdo, int $usuarioId): bool {
    $v = ofigoVerificacionActual($pdo, $usuarioId);
    return $v !== null && $v['estado'] === 'aprobada';
}
function ofigoGuardarImagen(array $file, string $destino): string {
    if (!isset($file['error']) || is_array($file['error']) || $file['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('No se pudo recibir una de las imágenes.');
    if (($file['size'] ?? 0) < 1 || $file['size'] > 5 * 1024 * 1024) throw new RuntimeException('Cada imagen debe pesar máximo 5 MB.');
    $finfo = new finfo(FILEINFO_MIME_TYPE); $mime = $finfo->file($file['tmp_name']);
    $ext = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
    if (!isset($ext[$mime])) throw new RuntimeException('Usa imágenes JPG, PNG o WEBP.');
    if (!is_dir($destino) && !mkdir($destino, 0700, true) && !is_dir($destino)) throw new RuntimeException('No se pudo crear la carpeta privada para guardar la imagen.');
    $nombre = bin2hex(random_bytes(24)).'.'.$ext[$mime]; $ruta = $destino.DIRECTORY_SEPARATOR.$nombre;
    if (!move_uploaded_file($file['tmp_name'], $ruta)) throw new RuntimeException('No se pudo guardar la imagen.');
    @chmod($ruta, 0600); return $ruta;
}
