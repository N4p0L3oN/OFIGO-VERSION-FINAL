
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/database.php";

function protegerPagina() {
    if (!isset($_SESSION['usuario'])) {
        header("Location: /OfiGO/login.php");
        exit;
    }
}

function protegerRol($rol) {
    protegerPagina();

    if ($_SESSION['usuario']['rol'] !== $rol) {
        header("Location: /OfiGO/index.php");
        exit;
    }
}

?>
