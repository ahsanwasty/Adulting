<?php
// admin/problem_add.php
declare(strict_types=1);

require_once __DIR__ . "/auth.php";
require_once __DIR__ . "/../config/db.php";

$error = "";

function uploadProblemImage(array $file): string {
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
  $name = "prob_" . bin2hex(random_bytes(12)) . "." . $ext;

  $uploadDir = __DIR__ . "/../uploads/problems/";
  if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
  }

  $dest = $uploadDir . $name;
  if (!move_uploaded_file($file['tmp_name'], $dest)) {
    throw new RuntimeException("Failed to save image.");
  }

  return "uploads/problems/" . $name;
}

// Load categories for dropdown (both age groups, we will filter in UI by JS-free method)
$catsStmt = $pdo->query("SELECT id, age_group, name FROM categories WHERE is_active = 1 ORDER BY age_group ASC, sort_order ASC, id DESC");
$categories = $catsStmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $age_group = (string)($_POST['age_group'] ?? '');
  $category_id = (int)($_POST['category_id'] ?? 0);
  $title = trim((string)($_POST['title'] ?? ''));
  $short_summary = trim((string)($_POST['short_summary'] ?? ''));

  $what = trim((string)($_POST['what_happening'] ?? ''));
  $why  = trim((string)($_POST['why_happens'] ?? ''));
  $solutions = trim((string)($_POST['solutions'] ?? ''));
  $seek_help = trim((string)($_POST['seek_help'] ?? ''));
  $enc = trim((string)($_POST['encouragement'] ?? ''));

  $warning_level = (string)($_POST['warning_level'] ?? 'none');
  $is_published = isset($_POST['is_published']) ? 1 : 0;

  if (!in_array($age_group, ['adult','teen'], true)) {
    $error = "Invalid age group.";
  } elseif ($category_id <= 0) {
    $error = "Category is required.";
  } elseif ($title === "") {
    $error = "Problem title is required.";
  } elseif (!in_array($warning_level, ['none','medium','high'], true)) {
    $error = "Invalid warning level.";
  } elseif ($what === "" || $why === "" || $solutions === "") {
    $error = "What/Why/Solutions fields are required.";
  } elseif (!isset($_FILES['image']) || $_FILES['image']['error'] === UPLOAD_ERR_NO_FILE) {
    $error = "Problem image is required.";
  } else {
    // Validate selected category belongs to same age group
    $chk = $pdo->prepare("SELECT id FROM categories WHERE id = :id AND age_group = :age AND is_active = 1 LIMIT 1");
    $chk->execute([':id' => $category_id, ':age' => $age_group]);
    if (!$chk->fetch()) {
      $error = "Selected category does not match the age group (or is inactive).";
    } else {
      try {
        $image_path = uploadProblemImage($_FILES['image']);

        $stmt = $pdo->prepare("
          INSERT INTO problems
            (age_group, category_id, title, short_summary, image_path,
             what_happening, why_happens, solutions, seek_help, encouragement,
             warning_level, is_published)
          VALUES
            (:age, :cat, :title, :sum, :img,
             :what, :why, :sol, :seek, :enc,
             :warn, :pub)
        ");
        $stmt->execute([
          ':age' => $age_group,
          ':cat' => $category_id,
          ':title' => $title,
          ':sum' => ($short_summary === "" ? null : $short_summary),
          ':img' => $image_path,
          ':what' => $what,
          ':why' => $why,
          ':sol' => $solutions,
          ':seek' => ($seek_help === "" ? null : $seek_help),
          ':enc' => ($enc === "" ? null : $enc),
          ':warn' => $warning_level,
          ':pub' => $is_published
        ]);

        header("Location: problems_list.php");
        exit;
      } catch (Throwable $e) {
        $error = $e->getMessage();
      }
    }
  }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Add Problem — Adulting Admin</title>
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="container">
  <div class="topbar">
    <a class="brand" href="problems_list.php">← Problems</a>
    <div class="badge">Add Problem</div>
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
            <select name="age_group" required
              style="width:100%; padding:12px; border-radius:14px; border:1px solid var(--border);
                     background: rgba(255,255,255,.03); color: var(--text); outline:none;">
              <option value="adult">Adult (18+)</option>
              <option value="teen">Teen (Below 18)</option>
            </select>
            <p class="meta" style="margin-top:6px;">Tip: select age group first, then choose the matching category.</p>
          </div>

          <div>
            <label style="display:block; font-size:13px; color:var(--muted); margin-bottom:6px;">Category</label>
            <select name="category_id" required
              style="width:100%; padding:12px; border-radius:14px; border:1px solid var(--border);
                     background: rgba(255,255,255,.03); color: var(--text); outline:none;">
              <option value="">-- Select category --</option>
              <?php foreach ($categories as $c): ?>
                <option value="<?php echo (int)$c['id']; ?>">
                  <?php echo htmlspecialchars(strtoupper((string)$c['age_group']) . " — " . (string)$c['name']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label style="display:block; font-size:13px; color:var(--muted); margin-bottom:6px;">Problem title</label>
            <input name="title" type="text" required
              style="width:100%; padding:12px; border-radius:14px; border:1px solid var(--border);
                     background: rgba(255,255,255,.03); color: var(--text); outline:none;"
              placeholder="e.g., Can’t Focus on Studies">
          </div>

          <div>
            <label style="display:block; font-size:13px; color:var(--muted); margin-bottom:6px;">Short summary (optional)</label>
            <input name="short_summary" type="text"
              style="width:100%; padding:12px; border-radius:14px; border:1px solid var(--border);
                     background: rgba(255,255,255,.03); color: var(--text); outline:none;"
              placeholder="1 line summary for listing page">
          </div>

          <div>
            <label style="display:block; font-size:13px; color:var(--muted); margin-bottom:6px;">Problem image (JPG/PNG/WEBP, max 2MB)</label>
            <input name="image" type="file" accept=".jpg,.jpeg,.png,.webp" required
              style="width:100%; padding:12px; border-radius:14px; border:1px solid var(--border);
                     background: rgba(255,255,255,.03); color: var(--muted); outline:none;">
          </div>

          <div>
            <label style="display:block; font-size:13px; color:var(--muted); margin-bottom:6px;">Warning level</label>
            <select name="warning_level"
              style="width:100%; padding:12px; border-radius:14px; border:1px solid var(--border);
                     background: rgba(255,255,255,.03); color: var(--text); outline:none;">
              <option value="none">None</option>
              <option value="medium">Medium (Sensitive)</option>
              <option value="high">High (Serious)</option>
            </select>
          </div>

          <label style="display:flex; gap:8px; align-items:center; color:var(--muted); font-size:13px;">
            <input type="checkbox" name="is_published" checked>
            Published
          </label>

          <hr style="border:0; border-top:1px solid var(--border); margin: 6px 0;">

          <div>
            <label style="display:block; font-size:13px; color:var(--muted); margin-bottom:6px;">What is happening? (required)</label>
            <textarea name="what_happening" required rows="4"
              style="width:100%; padding:12px; border-radius:14px; border:1px solid var(--border);
                     background: rgba(255,255,255,.03); color: var(--text); outline:none;"></textarea>
          </div>

          <div>
            <label style="display:block; font-size:13px; color:var(--muted); margin-bottom:6px;">Why this happens (required)</label>
            <textarea name="why_happens" required rows="4"
              style="width:100%; padding:12px; border-radius:14px; border:1px solid var(--border);
                     background: rgba(255,255,255,.03); color: var(--text); outline:none;"></textarea>
          </div>

          <div>
            <label style="display:block; font-size:13px; color:var(--muted); margin-bottom:6px;">Step-by-step solutions (required)</label>
            <textarea name="solutions" required rows="6"
              style="width:100%; padding:12px; border-radius:14px; border:1px solid var(--border);
                     background: rgba(255,255,255,.03); color: var(--text); outline:none;"
              placeholder="Write steps line by line. You can use numbering."></textarea>
          </div>

          <div>
            <label style="display:block; font-size:13px; color:var(--muted); margin-bottom:6px;">When to seek professional help (optional)</label>
            <textarea name="seek_help" rows="3"
              style="width:100%; padding:12px; border-radius:14px; border:1px solid var(--border);
                     background: rgba(255,255,255,.03); color: var(--text); outline:none;"></textarea>
          </div>

          <div>
            <label style="display:block; font-size:13px; color:var(--muted); margin-bottom:6px;">Final encouragement (optional)</label>
            <textarea name="encouragement" rows="3"
              style="width:100%; padding:12px; border-radius:14px; border:1px solid var(--border);
                     background: rgba(255,255,255,.03); color: var(--text); outline:none;"></textarea>
          </div>

          <button class="btn" type="submit">Save Problem</button>
        </div>
      </form>
    </div>
  </div>
</div>
</body>
</html>