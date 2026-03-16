<?php
// admin/dashboard.php
declare(strict_types=1);

require_once __DIR__ . "/auth.php";      // protects page
require_once __DIR__ . "/../config/db.php";

$adminUser = (string)($_SESSION['admin_username'] ?? 'Admin');

// quick stats
$cats = (int)$pdo->query("SELECT COUNT(*) AS c FROM categories")->fetch()['c'];
$probs = (int)$pdo->query("SELECT COUNT(*) AS c FROM problems")->fetch()['c'];
$pub = (int)$pdo->query("SELECT COUNT(*) AS c FROM problems WHERE is_published = 1")->fetch()['c'];
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboard — Adulting Admin</title>
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
  <div class="container">
    <div class="topbar">
      <a class="brand" href="dashboard.php">Adulting Admin</a>
      <div class="badge">Logged in: <?php echo htmlspecialchars($adminUser); ?></div>
    </div>

    <div class="hero">
      <h1>Dashboard</h1>
      <p>Manage categories, problems, answers, and images from here.</p>
    </div>

    <div class="grid cols-2">
      <div class="card">
        <div class="body">
          <p class="title">Quick Stats</p>
          <p class="meta">Categories: <?php echo $cats; ?></p>
          <p class="meta">Problems: <?php echo $probs; ?></p>
          <p class="meta">Published: <?php echo $pub; ?></p>
        </div>
      </div>

      <div class="card">
        <div class="body">
          <p class="title">Actions</p>
          <div style="display:grid; gap:10px; margin-top:10px;">
            <a class="btn" href="category_list.php">Manage Categories</a>
            <a class="btn" href="problems_list.php">Manage Problems</a>
            <a class="btn" href="logout.php">Logout</a>
          </div>
          <p class="meta" style="margin-top:10px;">
            (Next steps: we will create <strong>category_list.php</strong> and <strong>problems_list.php</strong>)
          </p>
        </div>
      </div>
    </div>

    <div class="footer">
      Security: Admin area uses sessions + password_verify.
    </div>
  </div>
</body>
</html>