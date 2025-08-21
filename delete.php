<?php
require __DIR__ . '/config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: index.php'); exit; }
if (empty($_POST['csrf']) || !hash_equals($_SESSION['csrf'], $_POST['csrf'])) {
    $_SESSION['err'] = 'CSRF token inválido';
    header('Location: index.php'); exit;
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
if ($id <= 0) { $_SESSION['err'] = 'ID inválido.'; header('Location: index.php'); exit; }

// Obtiene filename para borrar el archivo
$stmt = $mysqli->prepare('SELECT filename FROM gallery_images WHERE id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$res = $stmt->get_result();
$row = $res->fetch_assoc();
$stmt->close();

if (!$row) { $_SESSION['err'] = 'Registro no encontrado.'; header('Location: index.php'); exit; }

$filepath = __DIR__ . '/uploads/' . $row['filename'];

// Borra registro
$stmt = $mysqli->prepare('DELETE FROM gallery_images WHERE id = ?');
$stmt->bind_param('i', $id);
if ($stmt->execute()) {
    if (is_file($filepath)) { @unlink($filepath); }
    $_SESSION['ok'] = 'Imagen eliminada.';
} else {
    $_SESSION['err'] = 'No se pudo eliminar: ' . $stmt->error;
}
$stmt->close();

header('Location: index.php');