
<?php
require_once __DIR__ . '/../config/auth.php';
protegerRol('admin');

// Evitar que una salida accidental interfiera con la imagen.
while (ob_get_level() > 0) {
    ob_end_clean();
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    http_response_code(400);
    exit('Solicitud inválida.');
}

// Buscar el documento en la base de datos.
$stmt = $pdo->prepare("
    SELECT ruta_privada
    FROM verificaciones_identidad
    WHERE id = ?
    LIMIT 1
");
$stmt->execute([$id]);

$row = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$row || empty($row['ruta_privada'])) {
    http_response_code(404);
    exit('Documento no encontrado en la base de datos.');
}

$ruta = trim($row['ruta_privada']);

// Carpetas autorizadas.
$raizProyecto = realpath(__DIR__ . '/..');

$carpetasPermitidas = [
    realpath('C:/xampp/OfiGO_privado/identidad'),
    $raizProyecto ? realpath($raizProyecto . '/storage/private') : false
];

$carpetasPermitidas = array_values(
    array_filter($carpetasPermitidas, function ($carpeta) {
        return $carpeta !== false && is_dir($carpeta);
    })
);

if (!$carpetasPermitidas) {
    http_response_code(500);
    exit('No se encontraron las carpetas privadas configuradas.');
}

// Resolver la ubicación real del archivo.
$archivo = false;

// Caso 1: ruta absoluta de Windows.
if (preg_match('/^[A-Za-z]:[\\\\\/]/', $ruta)) {
    $archivo = realpath($ruta);
} else {
    // Caso 2: ruta relativa, por ejemplo:
    // storage/private/archivo.jpg

    $rutaLimpia = str_replace('\\', '/', $ruta);
    $rutaLimpia = ltrim($rutaLimpia, '/');

    $candidato = $raizProyecto . DIRECTORY_SEPARATOR .
        str_replace('/', DIRECTORY_SEPARATOR, $rutaLimpia);

    $archivo = realpath($candidato);
}

// Comprobar que el archivo exista.
if (!$archivo || !is_file($archivo) || !is_readable($archivo)) {
    http_response_code(404);
    exit('El documento no existe o PHP no tiene permiso para leerlo.');
}

// Comprobar que esté dentro de una carpeta privada autorizada.
$autorizado = false;

foreach ($carpetasPermitidas as $carpeta) {
    $carpeta = rtrim($carpeta, '\\/') . DIRECTORY_SEPARATOR;

    if (stripos($archivo, $carpeta) === 0) {
        $autorizado = true;
        break;
    }
}

if (!$autorizado) {
    http_response_code(403);
    exit('Acceso al documento no permitido.');
}

// Detectar el tipo real del archivo.
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($archivo);

$tiposPermitidos = [
    'image/jpeg',
    'image/png',
    'image/webp',
    'application/pdf'
];

if (!in_array($mime, $tiposPermitidos, true)) {
    http_response_code(415);
    exit('Formato no compatible: ' . htmlspecialchars($mime));
}

// Enviar el documento al navegador.
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($archivo));
header('Content-Disposition: inline; filename="documento-privado"');
header('Cache-Control: no-store, no-cache, must-revalidate, private');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');

readfile($archivo);
exit;
