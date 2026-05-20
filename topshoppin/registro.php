<?php
// registro.php
session_start();
include("config/conn.php");

$success = '';
$error = '';
$nombre = '';
$email = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nombre = trim($_POST['nombre']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $rol = 'cliente'; // Rol por defecto

    if (empty($nombre) || empty($email) || empty($password) || empty($confirm_password)) {
        $error = "Por favor complete todos los campos.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Email inválido.";
    } elseif ($password !== $confirm_password) {
        $error = "Las contraseñas no coinciden.";
    } else {
        // 1. Verificar si el email ya existe
        $sql = "SELECT id_cliente FROM cliente WHERE email = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $error = "El email ya está registrado.";
        } else {
            // 2. Insertar nuevo usuario con contraseña hasheada
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $sql = "INSERT INTO cliente (nombre, email, contraseña, rol) VALUES (?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            
            if (!$stmt) {
                 $error = "Error en la consulta: " . $conn->error;
            } else {
                $stmt->bind_param("ssss", $nombre, $email, $password_hash, $rol); 
                
                if ($stmt->execute()) {
                    $success = "¡Registro exitoso! Puedes iniciar sesión ahora.";
                    $nombre = $email = ''; // Limpiar campos
                } else {
                    $error = "Error al registrar el usuario: " . $conn->error;
                }
            }
        }
        $stmt->close();
    }
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8" />
    <title>Registro de Usuario</title>
    <link rel="stylesheet" href="styles.css" />
</head>

<body>
    <div class="container">
        <h2>Registro de Usuario</h2>

        <?php if ($error): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="success"><?= htmlspecialchars($success) ?></div>
            <a href="index.php" class="button-link">Ir a Login</a>
        <?php else: ?>
            <form method="post" action="registro.php" novalidate>
                <label for="nombre">Nombre:</label>
                <input type="text" id="nombre" name="nombre" required value="<?= htmlspecialchars($nombre) ?>">

                <label for="email">Email:</label>
                <input type="email" id="email" name="email" required value="<?= htmlspecialchars($email) ?>">

                <label for="password">Contraseña:</label>
                <input type="password" id="password" name="password" required>

                <label for="confirm_password">Confirmar Contraseña:</label>
                <input type="password" id="confirm_password" name="confirm_password" required>

                <button type="submit" class="crear-usuario">Registrarse</button>
            </form>

            <a href="index.php" class="button-link" style="margin-top: 15px;">¿Ya tienes una cuenta? Inicia sesión</a>
        <?php endif; ?>
    </div>
</body>

</html>