<?php
require __DIR__ . '/config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: index.php'); exit; }
if (empty($_POST['csrf']) || !hash_equals($_SESSION['csrf'], $_POST['csrf'])) {
    $_SESSION['err'] = 'CSRF token inválido';
    header('Location: index.php'); exit;
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$title = isset($_POST['title']) ? trim($_POST['title']) : '';
$alt = isset($_POST['alt_text']) ? trim($_POST['alt_text']) : '';

if ($id <= 0 || $title === '') {
    $_SESSION['err'] = 'Datos incompletos.';
    header('Location: index.php'); exit;
}

$stmt = $mysqli->prepare('UPDATE gallery_images SET title = ?, alt_text = ? WHERE id = ?');
$stmt->bind_param('ssi', $title, $alt, $id);
if ($stmt->execute()) {
    $_SESSION['ok'] = 'Actualizado correctamente.';
} else {
    $_SESSION['err'] = 'No se pudo actualizar: ' . $stmt->error;
}
$stmt->close();

header('Location: index.php');