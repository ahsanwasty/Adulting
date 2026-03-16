<?php
// admin/problem_edit.php
declare(strict_types=1);

require_once __DIR__ . "/auth.php";
require_once __DIR__ . "/../config/db.php";

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
  header("Location: problems_list.php");
  exit;
}

$stmt = $pdo->prepare("SELECT * FROM problems WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $id]);
$p = $stmt->fetch();

if (!$p) {
  header("Location: problems_list.php");
  exit;
}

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
  } else {
    // category must match age group
    $chk = $pdo->prepare("SELECT id FROM categories WHERE id = :id AND age_group = :age AND is_active = 1 LIMIT 1");
    $chk->execute([':id' => $category_id, ':age' => $age_group]);
    if (!$chk->fetch()) {
      $error = "Selected category does not match the age group (or is inactive).";
    } else {
      try {
        $image_path = (string)$p['image_path'];

        if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
          $image_path = uploadProblemImage($_FILES['image']);
        }

        $upd = $pdo->prepare("
          UPDATE problems
          SET age_group = :age,
              category_id = :cat,
              title = :title,
              short_summary = :sum,
              image_path = :img,
              what_happening = :what,
              why_happens = :why,
              solutions = :sol,
              seek_help = :seek,
              encouragement = :enc,
              warning_level = :warn,
              is_published = :pub
          WHERE id = :id
        ");
        $upd->execute([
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
          ':pub' => $is_published,
          ':id' => $id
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
  <title>Edit Problem — Adulting Admin</title>
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="container">
  <div class="topbar">
    <a class="brand" href="problems_list.php">← Problems</a>
    <div class="badge">Edit Problem</div>
  </div>

  <div class="card">
    <div class="img">
      <img src="<?php echo htmlspecialchars("../" . ltrim((string)$p['image_path'], "/")); ?>" alt="Problem image">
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
            <select name="age_group" required
              style="width:100%; padding:12px; border-radius:14px; border:1px solid var(--border);
                     background: rgba(255,255,255,.03); color: var(--text); outline:none;">
              <option value="adult" <?php echo ((string)$p['age_group'] === 'adult') ? 'selected' : ''; ?>>Adult (18+)</option>
              <option value="teen"  <?php echo ((string)$p['age_group'] === 'teen') ? 'selected' : ''; ?>>Teen (Below 18)</option>
            </select>
          </div>

          <div>
            <label style="display:block; font-size:13px; color:var(--muted); margin-bottom:6px;">Category</label>
            <select name="category_id" required
              style="width:100%; padding:12px; border-radius:14px; border:1px solid var(--border);
                     background: rgba(255,255,255,.03); color: var(--text); outline:none;">
              <option value="">-- Select category --</option>
              <?php foreach ($categories as $c): ?>
                <?php
                  $selected = ((int)$c['id'] === (int)$p['category_id']) ? 'selected' : '';
                ?>
                <option value="<?php echo (int)$c['id']; ?>" <?php echo $selected; ?>>
                  <?php echo htmlspecialchars(strtoupper((string)$c['age_group']) . " — " . (string)$c['name']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label style="display:block; font-size:13px; color:var(--muted); margin-bottom:6px;">Problem title</label>
            <input name="title" type="text" required
              value="<?php echo htmlspecialchars((string)$p['title']); ?>"
              style="width:100%; padding:12px; border-radius:14px; border:1px solid var(--border);
                     background: rgba(255,255,255,.03); color: var(--text); outline:none;">
          </div>

          <div>
            <label style="display:block; font-size:13px; color:var(--muted); margin-bottom:6px;">Short summary (optional)</label>
            <input name="short_summary" type="text"
              value="<?php echo htmlspecialchars((string)($p['short_summary'] ?? '')); ?>"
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
            <label style="display:block; font-size:13px; color:var(--muted); margin-bottom:6px;">Warning level</label>
            <select name="warning_level"
              style="width:100%; padding:12px; border-radius:14px; border:1px solid var(--border);
                     background: rgba(255,255,255,.03); color: var(--text); outline:none;">
              <option value="none" <?php echo ((string)$p['warning_level'] === 'none') ? 'selected' : ''; ?>>None</option>
              <option value="medium" <?php echo ((string)$p['warning_level'] === 'medium') ? 'selected' : ''; ?>>Medium (Sensitive)</option>
              <option value="high" <?php echo ((string)$p['warning_level'] === 'high') ? 'selected' : ''; ?>>High (Serious)</option>
            </select>
          </div>

          <label style="display:flex; gap:8px; align-items:center; color:var(--muted); font-size:13px;">
            <input type="checkbox" name="is_published" <?php echo ((int)$p['is_published'] === 1) ? 'checked' : ''; ?>>
            Published
          </label>

          <hr style="border:0; border-top:1px solid var(--border); margin: 6px 0;">

          <div>
            <label style="display:block; font-size:13px; color:var(--muted); margin-bottom:6px;">What is happening?</label>
            <textarea name="what_happening" required rows="4"
              style="width:100%; padding:12px; border-radius:14px; border:1px solid var(--border);
                     background: rgba(255,255,255,.03); color: var(--text); outline:none;"><?php
              echo htmlspecialchars((string)$p['what_happening']);
            ?></textarea>
          </div>

          <div>
            <label style="display:block; font-size:13px; color:var(--muted); margin-bottom:6px;">Why this happens</label>
            <textarea name="why_happens" required rows="4"
              style="width:100%; padding:12px; border-radius:14px; border:1px solid var(--border);
                     background: rgba(255,255,255,.03); color: var(--text); outline:none;"><?php
              echo htmlspecialchars((string)$p['why_happens']);
            ?></textarea>
          </div>

          <div>
            <label style="display:block; font-size:13px; color:var(--muted); margin-bottom:6px;">Step-by-step solutions</label>
            <textarea name="solutions" required rows="6"
              style="width:100%; padding:12px; border-radius:14px; border:1px solid var(--border);
                     background: rgba(255,255,255,.03); color: var(--text); outline:none;"><?php
              echo htmlspecialchars((string)$p['solutions']);
            ?></textarea>
          </div>

          <div>
            <label style="display:block; font-size:13px; color:var(--muted); margin-bottom:6px;">When to seek professional help (optional)</label>
            <textarea name="seek_help" rows="3"
              style="width:100%; padding:12px; border-radius:14px; border:1px solid var(--border);
                     background: rgba(255,255,255,.03); color: var(--text); outline:none;"><?php
              echo htmlspecialchars((string)($p['seek_help'] ?? ''));
            ?></textarea>
          </div>

          <div>
            <label style="display:block; font-size:13px; color:var(--muted); margin-bottom:6px;">Final encouragement (optional)</label>
            <textarea name="encouragement" rows="3"
              style="width:100%; padding:12px; border-radius:14px; border:1px solid var(--border);
                     background: rgba(255,255,255,.03); color: var(--text); outline:none;"><?php
              echo htmlspecialchars((string)($p['encouragement'] ?? ''));
            ?></textarea>
          </div>

          <button class="btn" type="submit">Update Problem</button>
        </div>
      </form>
    </div>
  </div>
</div>
</body>
</html>