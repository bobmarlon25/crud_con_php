<?php
require __DIR__ . '/config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: index.php'); exit; }
if (empty($_POST['csrf']) || !hash_equals($_SESSION['csrf'], $_POST['csrf'])) {
    $_SESSION['err'] = 'CSRF token inválido';
    header('Location: index.php'); exit;
}

// Validaciones
$maxSize = 5 * 1024 * 1024; // 5MB
$allowed = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
    'image/gif'  => 'gif'
];

$titleAll = isset($_POST['title_all']) ? trim($_POST['title_all']) : '';
$files = $_FILES['images'] ?? null;
if (!$files || empty($files['name'][0])) {
    $_SESSION['err'] = 'No seleccionaste archivos.';
    header('Location: index.php'); exit;
}

$uploadDir = __DIR__ . '/uploads';
if (!is_dir($uploadDir)) { mkdir($uploadDir, 0775, true); }

$fin = finfo_open(FILEINFO_MIME_TYPE);
$okCount = 0; $errors = [];

for ($i=0; $i<count($files['name']); $i++) {
    $name = $files['name'][$i];
    $tmp  = $files['tmp_name'][$i];
    $err  = $files['error'][$i];
    $size = (int)$files['size'][$i];

    if ($err !== UPLOAD_ERR_OK) { $errors[] = "$name: error al subir ($err)"; continue; }
    if ($size <= 0 || $size > $maxSize) { $errors[] = "$name: excede 5MB"; continue; }

    $mime = finfo_file($fin, $tmp) ?: '';
    if (!isset($allowed[$mime])) { $errors[] = "$name: tipo no permitido ($mime)"; continue; }

    // Validación extra: asegurar que sea imagen real
    $g = @getimagesize($tmp);
    if ($g === false) { $errors[] = "$name: archivo no es imagen válida"; continue; }

    $ext = $allowed[$mime];
    $random = bin2hex(random_bytes(16));
    $stored = $random . '.' . $ext;

    if (!move_uploaded_file($tmp, $uploadDir . '/' . $stored)) {
        $errors[] = "$name: no se pudo mover"; continue;
    }

    $title = $titleAll !== '' ? $titleAll : pathinfo($name, PATHINFO_FILENAME);

    $stmt = $mysqli->prepare('INSERT INTO gallery_images (title, alt_text, filename, mime_type, size_bytes) VALUES (?,?,?,?,?)');
    $alt = '';
    $stmt->bind_param('ssssi', $title, $alt, $stored, $mime, $size);
    if (!$stmt->execute()) {
        // Si falla DB, revertir archivo para no dejar basura
        @unlink($uploadDir . '/' . $stored);
        $errors[] = "$name: error DB (" . $stmt->error . ")";
    } else {
        $okCount++;
    }
    $stmt->close();
}

finfo_close($fin);

if ($okCount > 0) {
    $_SESSION['ok'] = "Se subieron $okCount archivo(s) correctamente.";
}
if ($errors) {
    $_SESSION['err'] = implode("\n", $errors);
}

header('Location: index.php');