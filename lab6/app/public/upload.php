<?php require __DIR__ . '/../src/db.php'; page_start('Завантаження файлів');
$dir = __DIR__ . '/uploads';
@mkdir($dir, 0755, true);
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['f'])) {
    $file = $_FILES['f'];
    $allowed = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/gif' => 'gif', 'image/webp' => 'webp'];
    if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] <= 0 || $file['size'] > 2 * 1024 * 1024) {
        http_response_code(400);
        echo 'Помилка завантаження або перевищено розмір (макс. 2 МБ).';
    } else {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime  = $finfo->file($file['tmp_name']);
        if (!isset($allowed[$mime])) {
            http_response_code(400);
            echo 'Дозволено лише зображення (PNG, JPEG, GIF, WEBP).';
        } else {
            $safeName = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
            move_uploaded_file($file['tmp_name'], $dir . '/' . $safeName);
            echo 'Файл збережено: <a href="/uploads/' . e($safeName) . '">' . e($safeName) . '</a>';
        }
    }
}
?>
<form method="post" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <input type="file" name="f"> <button>Завантажити</button>
</form>
<?php page_end();
