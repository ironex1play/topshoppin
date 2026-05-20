<?php
// logout.php
session_start();

// 1. Eliminar todas las variables de sesión
$_SESSION = [];

// 2. Si se utiliza sesión basada en cookies, destruye la cookie de sesión.
// Nota: Esto NO es estrictamente necesario, pero es una buena práctica.
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// 3. Destruir la sesión
session_destroy();

// 4. Redirigir al usuario al index.php (Inicio de Sesión)
header("Location: index.php"); 
exit(); // Detiene la ejecución del script para asegurar la redirección
?>