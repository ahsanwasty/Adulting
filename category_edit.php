<?php
// admin/category_edit.php
declare(strict_types=1);

require_once __DIR__ . "/auth.php";
require_once __DIR__ . "/../config/db.php";

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
  header("Location: category_list.php");
  exit;
}

$stmt = $pdo->prepare("SELECT * FROM categories WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $id]);
$cat = $stmt->fetch();

if (!$cat) {
  header("Location: category_list.php");
  exit;
}

$error = "";

function uploadCategoryImage(array $file): string {
  if (!isset($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK) {
    throw new RuntimeException("Image upload failed.");
  }
  if ($file['size'] > 2 * 1024 * 1024) {
    throw new RuntimeException("Image too large. Max 2MB.");
  }

  $finfo = new finfo(FILEINFO_MIME_TYPE);
  $mime = $finfo->file($file['tmp_name']);

  $allowed = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp'
  ];

  if (!isset($allowed[$mime])) {
    throw new RuntimeException("Invalid image type. Use JPG/PNG/WEBP.");
  }

  $ext = $allowed[$mime];
  $name = "cat_" . bin2hex(random_bytes(12)) . "." . $ext;

  $uploadDir = __DIR__ . "/../uploads/categories/";
  if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
  }

  $dest = $uploadDir . $name;
  if (!move_uploaded_file($file['tmp_name'], $dest)) {
    throw new RuntimeException("Failed to save image.");
  }

  return "uploads/categories/" . $name;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $age_group = (string)($_POST['age_group'] ?? '');
  $name = trim((string)($_POST['name'] ?? ''));
  $sort_order = (int)($_POST['sort_order'] ?? 0);
  $is_active = isset($_POST['is_active']) ? 1 : 0;

  if (!in_array($age_group, ['adult','teen'], true)) {
    $error = "Invalid age group.";
  } elseif ($name === "") {
    $error = "Category name is required.";
  } else {
    try {
      $image_path = (string)$cat['image_path'];

      // If new image uploaded, replace path (optional: delete old file)
      if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $image_path = uploadCategoryImage($_FILES['image']);
      }

      $upd = $pdo->prepare("
        UPDATE categories
        SET age_group = :age, name = :name, image_path = :img,
            sort_order = :sort, is_active = :active
        WHERE id = :id
      ");
      $upd->execute([
        ':age' => $age_group,
        ':name' => $name,
        ':img' => $image_path,
        ':sort' => $sort_order,
        ':active' => $is_active,
        ':id' => $id
      ]);

      header("Location: category_list.php");
      exit;
    } catch (Throwable $e) {
      $error = $e->getMessage();
    }
  }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Edit Category — Adulting Admin</title>
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="container">
  <div class="topbar">
    <a class="brand" href="category_list.php">← Categories</a>
    <div class="badge">Edit Category</div>
  </div>

  <div class="card">
    <div class="img">
      <img src="<?php echo htmlspecialchars("../" . ltrim((string)$cat['image_path'], "/")); ?>" alt="Category image">
    </div>
    <div class="body">
      <?php if ($error !== ""): ?>
        <div style="margin-bottom:12px; padding:12px; border-radius:14px;
                    border:1px solid rgba(255,99,132,.35); background: rgba(255,99,132,.10);">
          <?php echo htmlspecialchars($error); ?>
        </div>
      <?php endif; ?>

      <form method="post" enctype="multipart/form-data">
        <div style="display:grid; gap:10px;">
          <div>
            <label style="display:block; font-size:13px; color:var(--muted); margin-bottom:6px;">Age group</label>
            <select name="age_group"
              style="width:100%; padding:12px; border-radius:14px; border:1px solid var(--border);
                     background: rgba(255,255,255,.03); color: var(--text); outline:none;">
              <option value="adult" <?php echo ((string)$cat['age_group'] === 'adult') ? 'selected' : ''; ?>>Adult (18+)</option>
              <option value="teen"  <?php echo ((string)$cat['age_group'] === 'teen') ? 'selected' : ''; ?>>Teen (Below 18)</option>
            </select>
          </div>

          <div>
            <label style="display:block; font-size:13px; color:var(--muted); margin-bottom:6px;">Category name</label>
            <input name="name" type="text"
              value="<?php echo htmlspecialchars((string)$cat['name']); ?>"
              style="width:100%; padding:12px; border-radius:14px; border:1px solid var(--border);
                     background: rgba(255,255,255,.03); color: var(--text); outline:none;">
          </div>

          <div>
            <label style="display:block; font-size:13px; color:var(--muted); margin-bottom:6px;">Replace image (optional)</label>
            <input name="image" type="file" accept=".jpg,.jpeg,.png,.webp"
              style="width:100%; padding:12px; border-radius:14px; border:1px solid var(--border);
                     background: rgba(255,255,255,.03); color: var(--muted); outline:none;">
          </div>

          <div>
            <label style="display:block; font-size:13px; color:var(--muted); margin-bottom:6px;">Sort order</label>
            <input name="sort_order" type="number"
              value="<?php echo (int)$cat['sort_order']; ?>"
              style="width:100%; padding:12px; border-radius:14px; border:1px solid var(--border);
                     background: rgba(255,255,255,.03); color: var(--text); outline:none;">
          </div>

          <label style="display:flex; gap:8px; align-items:center; color:var(--muted); font-size:13px;">
            <input type="checkbox" name="is_active" <?php echo ((int)$cat['is_active'] === 1) ? 'checked' : ''; ?>>
            Active
          </label>

          <button class="btn" type="submit">Update Category</button>
        </div>
      </form>
    </div>
  </div>
</div>
</body>
</html>