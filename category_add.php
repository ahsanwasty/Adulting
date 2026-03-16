<?php
// admin/category_add.php
declare(strict_types=1);

require_once __DIR__ . "/auth.php";
require_once __DIR__ . "/../config/db.php";

$error = "";

/**
 * Upload category image safely with better path + permission checks
 */
function uploadCategoryImage(array $file): string {
  // Basic upload error
  if (!isset($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK) {
    throw new RuntimeException("Image upload failed. Error code: " . ($file['error'] ?? 'unknown'));
  }

  // Max 2MB
  if (($file['size'] ?? 0) > 2 * 1024 * 1024) {
    throw new RuntimeException("Image too large. Max 2MB.");
  }

  // Validate MIME
  $finfo = new finfo(FILEINFO_MIME_TYPE);
  $mime = $finfo->file($file['tmp_name']);

  $allowed = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp'
  ];

  if (!isset($allowed[$mime])) {
    throw new RuntimeException("Invalid image type. Only JPG/PNG/WEBP allowed.");
  }

  $ext = $allowed[$mime];
  $name = "cat_" . bin2hex(random_bytes(12)) . "." . $ext;

  // Ensure base uploads folder exists
  $baseUploads = __DIR__ . "/../uploads";
  if (!is_dir($baseUploads)) {
    if (!mkdir($baseUploads, 0777, true)) {
      throw new RuntimeException("Failed to create uploads folder: " . $baseUploads);
    }
  }

  // Categories folder
  $uploadDir = $baseUploads . "/categories";
  if (!is_dir($uploadDir)) {
    if (!mkdir($uploadDir, 0777, true)) {
      throw new RuntimeException("Failed to create categories folder: " . $uploadDir);
    }
  }

  // Permission check
  if (!is_writable($uploadDir)) {
    throw new RuntimeException("Upload folder is not writable: " . $uploadDir);
  }

  $dest = $uploadDir . "/" . $name;

  if (!move_uploaded_file($file['tmp_name'], $dest)) {
    throw new RuntimeException("Failed to move uploaded file to: " . $dest);
  }

  // Store relative path in DB
  return "uploads/categories/" . $name;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $age_group  = (string)($_POST['age_group'] ?? '');
  $name       = trim((string)($_POST['name'] ?? ''));
  $sort_order = (int)($_POST['sort_order'] ?? 0);
  $is_active  = isset($_POST['is_active']) ? 1 : 0;

  if (!in_array($age_group, ['adult', 'teen'], true)) {
    $error = "Invalid age group.";
  } elseif ($name === "") {
    $error = "Category name is required.";
  } elseif (!isset($_FILES['image']) || ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
    $error = "Category image is required.";
  } else {
    try {
      $image_path = uploadCategoryImage($_FILES['image']);

      $stmt = $pdo->prepare("
        INSERT INTO categories (age_group, name, image_path, sort_order, is_active)
        VALUES (:age, :name, :img, :sort, :active)
      ");
      $stmt->execute([
        ':age'    => $age_group,
        ':name'   => $name,
        ':img'    => $image_path,
        ':sort'   => $sort_order,
        ':active' => $is_active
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
  <title>Add Category — Adulting Admin</title>
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="container">
  <div class="topbar">
    <a class="brand" href="category_list.php">← Categories</a>
    <div class="badge">Add Category</div>
  </div>

  <div class="card">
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
              <option value="adult">Adult (18+)</option>
              <option value="teen">Teen (Below 18)</option>
            </select>
          </div>

          <div>
            <label style="display:block; font-size:13px; color:var(--muted); margin-bottom:6px;">Category name</label>
            <input name="name" type="text" placeholder="e.g., Academic Problems"
              style="width:100%; padding:12px; border-radius:14px; border:1px solid var(--border);
                     background: rgba(255,255,255,.03); color: var(--text); outline:none;">
          </div>

          <div>
            <label style="display:block; font-size:13px; color:var(--muted); margin-bottom:6px;">Category image (JPG/PNG/WEBP, max 2MB)</label>
            <input name="image" type="file" accept=".jpg,.jpeg,.png,.webp" required
              style="width:100%; padding:12px; border-radius:14px; border:1px solid var(--border);
                     background: rgba(255,255,255,.03); color: var(--muted); outline:none;">
          </div>

          <div>
            <label style="display:block; font-size:13px; color:var(--muted); margin-bottom:6px;">Sort order</label>
            <input name="sort_order" type="number" value="0"
              style="width:100%; padding:12px; border-radius:14px; border:1px solid var(--border);
                     background: rgba(255,255,255,.03); color: var(--text); outline:none;">
          </div>

          <label style="display:flex; gap:8px; align-items:center; color:var(--muted); font-size:13px;">
            <input type="checkbox" name="is_active" checked>
            Active
          </label>

          <button class="btn" type="submit">Save Category</button>
        </div>
      </form>

      <div class="footer" style="margin-top:12px;">
        If image upload fails, ensure these folders exist and are writable:
        <br><code>adulting/uploads/</code> and <code>adulting/uploads/categories/</code>
      </div>
    </div>
  </div>
</div>
</body>
</html>