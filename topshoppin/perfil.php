<?php
// perfil.php (Configuraciones de Perfil - Cambiar Contraseña)
session_start();
include("config/conn.php");

// Redirigir si no hay sesión activa
if (!isset($_SESSION['id_cliente'])) {
    header("Location: index.php"); 
    exit();
}

$id_cliente = $_SESSION['id_cliente'];
$nombre_usuario = $_SESSION['nombre'];

$error_message = '';
$success_message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // 1. Validaciones básicas
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $error_message = "Por favor, complete todos los campos.";
    } elseif ($new_password !== $confirm_password) {
        $error_message = "La nueva contraseña y su confirmación no coinciden.";
    } elseif (strlen($new_password) < 6) {
        $error_message = "La nueva contraseña debe tener al menos 6 caracteres.";
    } else {
        // 2. Obtener contraseña actual hasheada de la DB
        $sql = "SELECT contraseña FROM cliente WHERE id_cliente = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id_cliente);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();

        if ($user) {
            // 3. Verificar la contraseña actual
            if (password_verify($current_password, $user['contraseña'])) {
                
                // 4. Generar nuevo hash y actualizar en la DB
                $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
                $sql_update = "UPDATE cliente SET contraseña = ? WHERE id_cliente = ?";
                $stmt_update = $conn->prepare($sql_update);
                
                if ($stmt_update) {
                    $stmt_update->bind_param("si", $new_password_hash, $id_cliente);
                    
                    if ($stmt_update->execute()) {
                        $success_message = "✅ ¡Contraseña actualizada con éxito!";
                    } else {
                        $error_message = "Error al actualizar la contraseña: " . $conn->error;
                    }
                    $stmt_update->close();
                } else {
                    $error_message = "Error interno del servidor.";
                }

            } else {
                $error_message = "La contraseña actual es incorrecta.";
            }
        } else {
            $error_message = "Error: Usuario no encontrado.";
        }
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <title>Configuración de Perfil</title>
    <link rel="stylesheet" href="style_home.css" />
    <style>
        /* Estilos CSS para el contenedor del formulario de perfil */
        body {
            background-color: #dbe9ff; 
        }

        .profile-container {
            max-width: 500px;
            margin: 50px auto;
            background: #fff;
            padding: 40px 50px; 
            border-radius: 15px; 
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.12);
            text-align: center;
        }

        .profile-container h2 {
            margin-bottom: 25px;
            color: #2f80ed;
            font-weight: 700;
        }
        
        .profile-container h3 {
            margin-top: 30px;
            margin-bottom: 15px;
            color: #333;
        }

        .profile-container .welcome {
            margin-bottom: 30px;
            font-size: 1.1rem;
            color: #555;
            text-align: center;
        }

        /* Estilos de formulario */
        .profile-container form label {
            display: block;
            text-align: left;
            font-weight: 600;
            margin-bottom: 8px;
            color: #555;
            margin-top: 15px;
        }
        
        .profile-container form input[type="password"] {
            width: 100%;
            padding: 12px 15px;
            margin-bottom: 10px;
            border: 2px solid #ddd;
            border-radius: 10px;
            font-size: 1rem;
            transition: border-color 0.3s ease;
        }
        
        .profile-container form input[type="password"]:focus {
            border-color: #6b73ff;
            outline: none;
            box-shadow: 0 0 8px rgba(107, 115, 255, 0.5);
        }

        .profile-container button[type="submit"] { 
            width: 100%;
            padding: 14px;
            background-color: #2f80ed;
            color: white;
            border: none;
            border-radius: 12px;
            font-weight: 700;
            cursor: pointer;
            transition: background-color 0.3s ease;
            margin-top: 25px; 
        }

        .profile-container button[type="submit"]:hover {
            background-color: #1e6ec7;
        }
        
        /* Mensajes de error/éxito */
        .error, .success {
            padding: 12px 15px;
            margin-bottom: 20px;
            border-radius: 8px;
            font-weight: 600;
            text-align: left;
        }
        .error {
            background-color: #ffdddd;
            color: #d8000c;
            border: 1px solid #d8000c;
        }
        .success {
            background-color: #ddffdd;
            color: #270;
            border: 1px solid #270;
        }
    </style>
</head>

<body>
    <header class="navbar">
        <div class="navbar-left">
            <a href="home.php" class="menu-button">VOLVER A TIENDA</a>
        </div>
        
        <div class="navbar-center">
            <a href="home.php" class="logo">TopShoppin</a>
        </div>
        
        <div class="navbar-right">
            <span class="user-info">
                <span class="user-icon">👤</span>
                <strong><?php echo htmlspecialchars($nombre_usuario); ?></strong> (<?php echo htmlspecialchars($_SESSION['rol']); ?>)
            </span>
            <a href="logout.php" class="logout-button">Cerrar sesión</a>
        </div>
    </header>

    <div class="profile-container">
        <h2>⚙️ Configuración de Perfil</h2>
        <div class="welcome">Bienvenido, **<?php echo htmlspecialchars($nombre_usuario); ?>**.</div>
        
        <h3>Cambiar Contraseña</h3>

        <?php if (!empty($error_message)): ?>
            <div class="error"><?= htmlspecialchars($error_message) ?></div>
        <?php endif; ?>

        <?php if (!empty($success_message)): ?>
            <div class="success"><?= htmlspecialchars($success_message) ?></div>
        <?php endif; ?>

        <form method="POST" action="perfil.php" novalidate>
            <label for="current_password">Contraseña Actual:</label>
            <input type="password" id="current_password" name="current_password" required />

            <label for="new_password">Nueva Contraseña (min. 6 caracteres):</label>
            <input type="password" id="new_password" name="new_password" required />

            <label for="confirm_password">Confirmar Nueva Contraseña:</label>
            <input type="password" id="confirm_password" name="confirm_password" required />

            <button type="submit">ACTUALIZAR CONTRASEÑA</button>
        </form>
    </div>
</body>
</html>