
<?php
require_once "config/auth.php";
require_once __DIR__ . "/includes/validaciones.php";

if (isset($_SESSION['usuario'])) {
    header("Location: index.php");
    exit;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nombre = trim($_POST["nombre"] ?? "");
    $apellido = trim($_POST["apellido"] ?? "");
    $correo = trim($_POST["correo"] ?? "");
    $telefono = trim($_POST["telefono"] ?? "");
    $password = $_POST["password"] ?? "";
    $rol = $_POST["rol"] ?? "cliente";

    if (
        $nombre === "" ||
        $apellido === "" ||
        !filter_var($correo, FILTER_VALIDATE_EMAIL) ||
        strlen($password) < 8 ||
        !in_array($rol, ["cliente", "trabajador"], true)
    ) {
        $error = "Verifica tus datos. La contraseña debe tener al menos 8 caracteres.";

    } elseif ($telefono !== "" && !ofigoTelefonoValido($telefono)) {

        $error = "El teléfono debe tener exactamente 10 dígitos, solo números.";

    } else {

        try {

            $pdo->beginTransaction();

            $consulta = $pdo->prepare(
                "SELECT id FROM usuarios WHERE correo = ?"
            );

            $consulta->execute([$correo]);

            if ($consulta->fetch()) {

                $pdo->rollBack();
                $error = "Este correo ya está registrado.";

            } else {

                $passwordHash = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $sql = "INSERT INTO usuarios
                        (nombre, apellido, correo, telefono, password, rol)
                        VALUES (?, ?, ?, ?, ?, ?)";

                $stmt = $pdo->prepare($sql);

                $stmt->execute([
                    $nombre,
                    $apellido,
                    $correo,
                    $telefono,
                    $passwordHash,
                    $rol
                ]);

                $usuarioId = $pdo->lastInsertId();

                if ($rol === "trabajador") {

                    $perfil = $pdo->prepare(
                        "INSERT INTO perfiles_trabajadores (usuario_id)
                         VALUES (?)"
                    );

                    $perfil->execute([$usuarioId]);
                }

                $pdo->commit();

                header("Location: login.php?registro=exitoso");
                exit;
            }

        } catch (PDOException $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log($e->getMessage());
            $error = "No se pudo completar el registro. Intenta nuevamente.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro | OfiGO</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="contenedor-auth">

    <form class="form-auth" method="POST">

        <h1>Crear cuenta</h1>
        <p>Únete a OfiGO y comienza a utilizar nuestros servicios.</p>

        <?php if ($error): ?>
            <div class="mensaje error">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <label>Nombre</label>
        <input type="text" name="nombre" maxlength="100" required>

        <label>Apellido</label>
        <input type="text" name="apellido" maxlength="100" required>

        <label>Correo electrónico</label>
        <input type="email" name="correo" maxlength="150" required>

        <label>Teléfono</label>
        <input type="tel" name="telefono" maxlength="10" inputmode="numeric" pattern="[0-9]{10}" title="Escribe exactamente 10 dígitos, solo números" placeholder="10 dígitos" oninput="this.value=this.value.replace(/\D/g,'').slice(0,10)">

        <label>Contraseña</label>
        <input type="password" name="password" minlength="8" required>

        <label>Tipo de cuenta</label>
        <select name="rol" required>
            <option value="cliente">Cliente</option>
            <option value="trabajador">Trabajador</option>
        </select>

        <button type="submit">Registrarme</button>

        <p class="texto-enlace">
            ¿Ya tienes una cuenta?
            <a href="login.php">Inicia sesión</a>
        </p>

    </form>

</div>

</body>
</html>
