<?php
// index.php (Página de Login)
session_start();
include("config/conn.php");

// Redirigir si ya hay una sesión activa
if (isset($_SESSION['rol'])) {
    if ($_SESSION['rol'] === 'administrador') {
        header("Location: admin_panel.php");
    } else {
        header("Location: home.php");
    }
    exit();
}

$error_message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Formato de email inválido.";
    } else {
        // Preparar consulta segura
        $sql = "SELECT id_cliente, nombre, contraseña, rol FROM cliente WHERE email = ?";
        $stmt = $conn->prepare($sql);
        
        if (!$stmt) {
             $error_message = "Error interno de la base de datos: " . $conn->error;
        } else {
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                $user = $result->fetch_assoc();

                // Verificar la contraseña hasheada
                if (password_verify($password, $user['contraseña'])) {
                    // Guardar variables de SESIÓN
                    $_SESSION['id_cliente'] = $user['id_cliente'];
                    $_SESSION['nombre'] = $user['nombre'];
                    $_SESSION['rol'] = $user['rol'];

                    // Redirección basada en el rol
                    if ($_SESSION['rol'] === 'administrador') {
                        header("Location: admin_panel.php");
                    } else {
                        header("Location: home.php");
                    }
                    exit();
                } else {
                    $error_message = "Contraseña incorrecta.";
                }
            } else {
                $error_message = "Usuario no encontrado.";
            }
            $stmt->close();
        }
    }
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <title>TopShoppin - Iniciar Sesión</title> 
    <link rel="stylesheet" href="styles.css" />
</head>

<body>
    <div class="container">
        <h2>🛒 Iniciar Sesión en TopShoppin</h2> 
        
        <?php if (!empty($error_message)): ?>
            <div class="error"><?= htmlspecialchars($error_message) ?></div>
        <?php endif; ?>
        
        <form action="index.php" method="POST" novalidate>
            <label for="email">Email:</label>
            <input type="email" id="email" name="email" required value="<?= isset($email) ? htmlspecialchars($email) : '' ?>"/>

            <label for="password">Contraseña:</label>
            <input type="password" id="password" name="password" required />

            <button type="submit">INGRESAR</button>
        </form>

        <a href="registro.php" class="button-link crear-usuario">CREAR USUARIO</a>
    </div>
</body>
</html>