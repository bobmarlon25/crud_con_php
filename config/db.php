
<?php
// config/db.php
// ⚠️ Rellena con tus credenciales
$DB_HOST = 'localhost';
$DB_USER = "root"; //';
$DB_PASS = "Mjpp3142159888";
$DB_NAME = 'galeria';


$mysqli = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
if ($mysqli->connect_errno) {
http_response_code(500);
die('Error de conexión DB: ' . $mysqli->connect_error);
}
$mysqli->set_charset('utf8mb4');


// Habilita un manejo simple de sesiones (para toasts/CSRF simple)
session_start();


// CSRF token simple
if (empty($_SESSION['csrf'])) {
$_SESSION['csrf'] = bin2hex(random_bytes(32));
}