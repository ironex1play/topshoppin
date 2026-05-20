<?php
// config/conn.php

$host = "localhost";
$user = "root"; // Tu usuario de MySQL de XAMPP
$pass = ""; // Tu contraseña de MySQL de XAMPP (por defecto vacía)
$db = "topshoppin"; // Nombre de tu BD
$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}
// Establecer el juego de caracteres
$conn->set_charset("utf8");
?>