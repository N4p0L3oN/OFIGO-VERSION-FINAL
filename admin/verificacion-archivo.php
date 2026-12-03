<?php
require_once dirname(__DIR__) . '/config/auth.php';
protegerRol('admin');
$tipo=$_GET['tipo']??'';
$columnas=['foto_rostro','ine_frente','ine_reverso'];
$id=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT);
if(!$id || !in_array($tipo,$columnas,true)){http_response_code(400);exit('Solicitud no válida.');}
$stmt=$pdo->prepare("SELECT $tipo FROM verificaciones_identidad WHERE id=?");
$stmt->execute([$id]);$ruta=$stmt->fetchColumn();
$base=realpath(dirname(__DIR__,3).DIRECTORY_SEPARATOR.'OfiGO_privado'.DIRECTORY_SEPARATOR.'identidad');
$real=$ruta ? realpath($ruta) : false;
if(!$base || !$real || strpos($real,$base.DIRECTORY_SEPARATOR)!==0 || !is_file($real)){http_response_code(404);exit('Archivo no encontrado.');}
$finfo=new finfo(FILEINFO_MIME_TYPE);$mime=$finfo->file($real);
if(!in_array($mime,['image/jpeg','image/png','image/webp'],true)){http_response_code(415);exit('Tipo de archivo no permitido.');}
header('Content-Type: '.$mime);header('X-Content-Type-Options: nosniff');header('Cache-Control: no-store, private, max-age=0');header('Content-Length: '.filesize($real));readfile($real);
