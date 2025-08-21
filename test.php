<?php
$host = "127.0.0.1"; // o "localhost"
$db   = "galeria";      // reemplaza con el nombre real de tu base
$user = "root";      // tu usuario
$pass = "Mjpp3142159888";          // tu contraseña

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✅ Conexión exitosa a la base de datos.";
} catch (PDOException $e) {
    echo " Error de conexión: " . $e->getMessage();
}
