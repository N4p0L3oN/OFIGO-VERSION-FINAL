
<?php
require_once "config/auth.php";

if (isset($_SESSION['usuario'])) {
    header("Location: index.php");
    exit;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $correo = trim($_POST["correo"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($correo === "" || $password === "") {

        $error = "Completa todos los campos.";

    } else {

        $stmt = $pdo->prepare(
            "SELECT id, nombre, apellido, correo, password, rol, estado
             FROM usuarios
             WHERE correo = ?"
        );

        $stmt->execute([$correo]);

        $usuario = $stmt->fetch();

        if (
            $usuario &&
            password_verify($password, $usuario['password']) &&
            $usuario['estado'] === 'activo'
        ) {

            session_regenerate_id(true);

            unset($usuario['password']);

            $_SESSION['usuario'] = $usuario;

            if ($usuario['rol'] === 'cliente') {
                header("Location: cliente/dashboard.php");

            } elseif ($usuario['rol'] === 'trabajador') {
                header("Location: trabajador/dashboard.php");

            } else {
                header("Location: admin/dashboard.php");
            }

            exit;

        } else {

            $error = "Correo o contraseña incorrectos, o cuenta suspendida.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión | OfiGO</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="contenedor-auth">

    <form class="form-auth" method="POST">

        <h1>Bienvenido a OfiGO</h1>
        <p>Inicia sesión para continuar.</p>

        <?php if (isset($_GET['registro'])): ?>
            <div class="mensaje exito">
                Tu cuenta fue creada correctamente.
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="mensaje error">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <label>Correo electrónico</label>
        <input type="email" name="correo" required>

        <label>Contraseña</label>
        <input type="password" name="password" required>

        <button type="submit">Iniciar sesión</button>

        <p class="texto-enlace">
            ¿No tienes cuenta?
            <a href="registro.php">Regístrate</a>
        </p>

    </form>

</div>

</body>
</html>

