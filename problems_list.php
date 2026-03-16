<?php
// admin/problems_list.php
declare(strict_types=1);

require_once __DIR__ . "/auth.php";
require_once __DIR__ . "/../config/db.php";

$age = $_GET['age'] ?? ''; // optional filter

$params = [];
$where = "1=1";
if (in_array($age, ['adult','teen'], true)) {
  $where .= " AND p.age_group = :age";
  $params[':age'] = $age;
}

$stmt = $pdo->prepare("
  SELECT
    p.id, p.age_group, p.title, p.is_published, p.warning_level, p.created_at,
    c.name AS category_name
  FROM problems p
  JOIN categories c ON c.id = p.category_id
  WHERE $where
  ORDER BY p.id DESC
");
$stmt->execute($params);
$rows = $stmt->fetchAll();

function ageLabel(string $age): string {
  return $age === 'adult' ? 'Adult (18+)' : 'Teen (Below 18)';
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Manage Problems — Adulting Admin</title>
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="container">
  <div class="topbar">
    <a class="brand" href="dashboard.php">Adulting Admin</a>
    <div class="badge">Problems</div>
  </div>

  <div class="section-header">
    <h2>All Problems</h2>
    <a class="btn" style="max-width:220px;" href="problem_add.php">+ Add Problem</a>
  </div>

  <div class="card" style="margin-bottom:14px;">
    <div class="body">
      <p class="title">Filter</p>
      <div style="display:flex; gap:10px; flex-wrap:wrap;">
        <a class="btn" style="max-width:220px;" href="problems_list.php">All</a>
        <a class="btn" style="max-width:220px;" href="problems_list.php?age=adult">Adult (18+)</a>
        <a class="btn" style="max-width:220px;" href="problems_list.php?age=teen">Teen (Below 18)</a>
      </div>
    </div>
  </div>

  <?php if (empty($rows)): ?>
    <div class="card"><div class="body">
      <p class="title">No problems yet</p>
      <p class="meta">Add problems with images and solutions.</p>
    </div></div>
  <?php else: ?>
    <div class="grid cols-2">
      <?php foreach ($rows as $r): ?>
        <div class="card">
          <div class="body">
            <p class="title"><?php echo htmlspecialchars((string)$r['title']); ?></p>
            <p class="meta">Age: <?php echo htmlspecialchars(ageLabel((string)$r['age_group'])); ?></p>
            <p class="meta">Category: <?php echo htmlspecialchars((string)$r['category_name']); ?></p>
            <p class="meta">Published: <?php echo ((int)$r['is_published'] === 1) ? 'Yes' : 'No'; ?> • Warning: <?php echo htmlspecialchars((string)$r['warning_level']); ?></p>

            <div style="display:grid; gap:10px; margin-top:12px;">
              <a class="btn" href="problem_edit.php?id=<?php echo (int)$r['id']; ?>">Edit</a>
              <a class="btn" href="problem_delete.php?id=<?php echo (int)$r['id']; ?>"
                 onclick="return confirm('Delete this problem?');">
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