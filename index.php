<?php
require __DIR__ . '/config/db.php';

// Búsqueda
$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$sql = 'SELECT id, title, alt_text, filename, mime_type, size_bytes, created_at FROM gallery_images';
$params = [];
$types = '';
if ($q !== '') {
    $sql .= ' WHERE title LIKE ? OR alt_text LIKE ?';
    $like = "%" . $q . "%";
    $params = [$like, $like];
    $types = 'ss';
}
$sql .= ' ORDER BY created_at DESC';
$stmt = $mysqli->prepare($sql);
if ($types) { $stmt->bind_param($types, ...$params); }
$stmt->execute();
$res = $stmt->get_result();
$images = $res->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Helper para toasts
function flash($key) {
    if (!empty($_SESSION[$key])) {
        $msg = $_SESSION[$key];
        unset($_SESSION[$key]);
        return $msg;
    }
    return null;
}
$ok = flash('ok');
$err = flash('err');
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Galería</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    body { font-family: 'Inter', system-ui, -apple-system, Segoe UI, Roboto, Ubuntu, 'Helvetica Neue', Arial; }
    .dropzone-dashed { border: 2px dashed rgba(0,0,0,0.2); }
  </style>
</head>
<body class="bg-gray-50 min-h-screen">
  <header class="sticky top-0 z-20 bg-white/80 backdrop-blur border-b">
    <div class="max-w-6xl mx-auto px-4 py-4 flex items-center gap-3">
      <div class="w-10 h-10 rounded-2xl bg-gradient-to-tr from-indigo-500 to-fuchsia-500"></div>
      <h1 class="text-2xl font-extrabold bg-gradient-to-r from-indigo-600 to-fuchsia-500 bg-clip-text text-transparent">Galería bacana</h1>
      <div class="ml-auto flex gap-2">
        <button id="openUpload" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-semibold shadow">Subir imágenes</button>
      </div>
    </div>
  </header>

  <main class="max-w-6xl mx-auto px-4 py-6">
    <!-- Buscador -->
    <form method="GET" class="mb-6">
      <div class="flex gap-2">
        <input name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Buscar por título o alt..." class="flex-1 px-4 py-3 rounded-xl border focus:outline-none focus:ring-2 focus:ring-indigo-500 bg-white" />
        <button class="px-4 py-3 rounded-xl bg-gray-900 text-white font-semibold">Buscar</button>
        <a href="index.php" class="px-4 py-3 rounded-xl bg-gray-200 hover:bg-gray-300 font-semibold">Limpiar</a>
      </div>
    </form>

    <!-- Toasts -->
    <?php if ($ok): ?>
      <div class="mb-4 p-3 rounded-xl bg-green-50 text-green-800 border border-green-200">✅ <?= htmlspecialchars($ok) ?></div>
    <?php endif; ?>
    <?php if ($err): ?>
      <div class="mb-4 p-3 rounded-xl bg-red-50 text-red-800 border border-red-200">⚠️ <?= htmlspecialchars($err) ?></div>
    <?php endif; ?>

    <!-- Grid -->
    <?php if (!$images): ?>
      <div class="text-center py-16 text-gray-500">No hay imágenes aún. ¡Sube las primeras! 📸</div>
    <?php else: ?>
      <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
        <?php foreach ($images as $img): ?>
          <div class="group relative rounded-2xl overflow-hidden bg-white border shadow-sm">
            <img src="uploads/<?= htmlspecialchars($img['filename']) ?>" alt="<?= htmlspecialchars($img['alt_text'] ?: $img['title']) ?>" class="w-full h-56 object-cover">
            <div class="p-3">
              <div class="font-semibold truncate" title="<?= htmlspecialchars($img['title']) ?>"><?= htmlspecialchars($img['title']) ?></div>
              <div class="text-xs text-gray-500">ID #<?= (int)$img['id'] ?> · <?= number_format($img['size_bytes']/1024, 1) ?> KB</div>
            </div>
            <!-- Overlay acciones -->
            <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition flex items-end">
              <div class="w-full p-3 flex gap-2">
                <button class="flex-1 px-3 py-2 rounded-lg bg-white/90 hover:bg-white text-gray-900 text-sm font-semibold" onclick="openEdit(<?= (int)$img['id'] ?>,'<?= htmlspecialchars($img['title'], ENT_QUOTES) ?>','<?= htmlspecialchars($img['alt_text'], ENT_QUOTES) ?>')">Editar</button>
                <form method="POST" action="delete.php" onsubmit="return confirm('¿Eliminar esta imagen?');">
                  <input type="hidden" name="id" value="<?= (int)$img['id'] ?>" />
                  <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>" />
                  <button class="px-3 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-sm font-semibold">Eliminar</button>
                </form>
                <button class="px-3 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold" onclick="copyLink('<?= htmlspecialchars('uploads/'.$img['filename'], ENT_QUOTES) ?>')">Copiar link</button>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </main>

  <!-- Modal Subir -->
  <dialog id="uploadModal" class="backdrop:bg-black/40 rounded-2xl w-full max-w-2xl p-0">
    <form action="upload.php" method="POST" enctype="multipart/form-data" class="p-6">
      <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
      <h2 class="text-xl font-bold mb-4">Subir imágenes</h2>

      <label class="block text-sm font-medium mb-2">Título (opcional, aplica a todas)</label>
      <input name="title_all" class="w-full px-4 py-2 rounded-xl border bg-white mb-4" placeholder="Ej: Evento en la empresa" />

      <div id="dropzone" class="dropzone-dashed rounded-2xl bg-white p-6 text-center cursor-pointer">
        <input id="fileInput" type="file" name="images[]" multiple accept="image/*" class="hidden" />
        <p class="text-gray-700 font-semibold">Arrastra y suelta imágenes aquí, o haz clic para elegir</p>
        <p class="text-xs text-gray-500">JPG, PNG, WEBP, GIF · Máx 5MB c/u</p>
      </div>

      <div id="preview" class="mt-4 grid grid-cols-2 md:grid-cols-3 gap-3"></div>

      <div class="mt-6 flex justify-end gap-2">
        <button type="button" class="px-4 py-2 rounded-xl bg-gray-200" onclick="closeUpload()">Cancelar</button>
        <button class="px-4 py-2 rounded-xl bg-indigo-600 text-white font-semibold">Subir</button>
      </div>
    </form>
  </dialog>

  <!-- Modal Editar -->
  <dialog id="editModal" class="backdrop:bg-black/40 rounded-2xl w-full max-w-md p-0">
    <form action="edit.php" method="POST" class="p-6">
      <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
      <input type="hidden" id="edit_id" name="id" />
      <h2 class="text-xl font-bold mb-4">Editar datos</h2>
      <label class="block text-sm font-medium">Título</label>
      <input id="edit_title" name="title" class="w-full px-4 py-2 rounded-xl border bg-white mb-4" required />
      <label class="block text-sm font-medium">Texto alternativo (alt)</label>
      <input id="edit_alt" name="alt_text" class="w-full px-4 py-2 rounded-xl border bg-white" />
      <div class="mt-6 flex justify-end gap-2">
        <button type="button" class="px-4 py-2 rounded-xl bg-gray-200" onclick="closeEdit()">Cancelar</button>
        <button class="px-4 py-2 rounded-xl bg-indigo-600 text-white font-semibold">Guardar</button>
      </div>
    </form>
  </dialog>

  <script>
    // Modal subir
    const uploadModal = document.getElementById('uploadModal');
    const openUploadBtn = document.getElementById('openUpload');
    const fileInput = document.getElementById('fileInput');
    const dropzone = document.getElementById('dropzone');
    const preview = document.getElementById('preview');

    openUploadBtn.addEventListener('click', () => uploadModal.showModal());
    function closeUpload(){ uploadModal.close(); }

    dropzone.addEventListener('click', () => fileInput.click());

    ;['dragenter','dragover'].forEach(evt => dropzone.addEventListener(evt, e => {
      e.preventDefault(); e.stopPropagation();
      dropzone.classList.add('ring-2','ring-indigo-500','bg-indigo-50');
    }));
    ;['dragleave','drop'].forEach(evt => dropzone.addEventListener(evt, e => {
      e.preventDefault(); e.stopPropagation();
      dropzone.classList.remove('ring-2','ring-indigo-500','bg-indigo-50');
    }));
    dropzone.addEventListener('drop', e => {
      fileInput.files = e.dataTransfer.files;
      renderPreview();
    });
    fileInput.addEventListener('change', renderPreview);

    function renderPreview(){
      preview.innerHTML = '';
      const files = Array.from(fileInput.files || []);
      files.forEach(f => {
        const url = URL.createObjectURL(f);
        const el = document.createElement('div');
        el.className = 'relative rounded-xl overflow-hidden border bg-white';
        el.innerHTML = `
          <img src="${url}" class="w-full h-32 object-cover"/>
          <div class="p-2 text-xs text-gray-600 truncate">${f.name} · ${(f.size/1024).toFixed(1)} KB</div>
        `;
        preview.appendChild(el);
      });
    }

    // Copiar link
    async function copyLink(path){
      const url = new URL(path, window.location.href).href;
      await navigator.clipboard.writeText(url);
      alert('Link copiado: ' + url);
    }

    // Modal editar
    const editModal = document.getElementById('editModal');
    function openEdit(id, title, alt){
      document.getElementById('edit_id').value = id;
      document.getElementById('edit_title').value = title || '';
      document.getElementById('edit_alt').value = alt || '';
      editModal.showModal();
    }
    function closeEdit(){ editModal.close(); }
  </script>
</body>
</html>