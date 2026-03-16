<?php
// admin/category_list.php
declare(strict_types=1);

require_once __DIR__ . "/auth.php";
require_once __DIR__ . "/../config/db.php";

$stmt = $pdo->query("
  SELECT id, age_group, name, image_path, sort_order, is_active, created_at
  FROM categories
  ORDER BY age_group ASC, sort_order ASC, id DESC
");
$cats = $stmt->fetchAll();

function ageLabel(string $age): string {
  return $age === 'adult' ? 'Adult (18+)' : 'Teen (Below 18)';
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Manage Categories — Adulting Admin</title>
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="container">
  <div class="topbar">
    <a class="brand" href="dashboard.php">Adulting Admin</a>
    <div class="badge">Categories</div>
  </div>

  <div class="section-header">
    <h2>All Categories</h2>
    <a class="btn" style="max-width:220px;" href="category_add.php">+ Add Category</a>
  </div>

  <?php if (empty($cats)): ?>
    <div class="card"><div class="body">
      <p class="title">No categories yet</p>
      <p class="meta">Add your first category with an image.</p>
    </div></div>
  <?php else: ?>
    <div class="grid cols-2">
      <?php foreach ($cats as $c): ?>
        <?php
          $imgSrc = "../" . ltrim((string)$c['image_path'], "/");
        ?>
        <div class="card">
          <div class="img">
            <img src="<?php echo htmlspecialchars($imgSrc); ?>" alt="<?php echo htmlspecialchars((string)$c['name']); ?>">
          </div>
          <div class="body">
            <p class="title"><?php echo htmlspecialchars((string)$c['name']); ?></p>
            <p class="meta">Age group: <?php echo htmlspecialchars(ageLabel((string)$c['age_group'])); ?></p>
            <p class="meta">Sort order: <?php echo (int)$c['sort_order']; ?> • Status: <?php echo ((int)$c['is_active'] === 1) ? 'Active' : 'Inactive'; ?></p>

            <div style="display:grid; gap:10px; margin-top:12px;">
              <a class="btn" href="category_edit.php?id=<?php echo (int)$c['id']; ?>">Edit</a>
              <a class="btn" href="category_delete.php?id=<?php echo (int)$c['id']; ?>"
                 onclick="return confirm('Delete this category? (You must remove related problems first)');">
                 Delete
              </a>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <div class="footer">
    <a class="small-link" href="dashboard.php">← Back to dashboard</a>
  </div>
</div>
</body>
</html>