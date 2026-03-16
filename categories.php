<?php
// public/categories.php
declare(strict_types=1);

require_once __DIR__ . "/../config/db.php";

// Validate age group
$age = $_GET['age'] ?? '';
if (!in_array($age, ['adult', 'teen'], true)) {
  header("Location: index.php");
  exit;
}

// Page labels
$ageTitle = ($age === 'adult') ? '18+ (University & Adult Life)' : 'Below 18 (Teen Life)';

$stmt = $pdo->prepare("
  SELECT id, name, image_path
  FROM categories
  WHERE age_group = :age
    AND is_active = 1
  ORDER BY sort_order ASC, id DESC
");
$stmt->execute([':age' => $age]);
$categories = $stmt->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Adulting — Categories</title>
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
  <div class="container">
    <div class="topbar">
      <a class="brand" href="index.php">Adulting</a>
      <div class="badge"><?php echo htmlspecialchars($ageTitle); ?></div>
    </div>

    <div class="hero">
      <h1>Choose a category</h1>
      <p>
        Pick a category to see problems and read step-by-step solutions.
      </p>
    </div>

    <div class="section">
      <div class="section-header">
        <h2>Categories</h2>
        <a class="small-link" href="index.php">Change age</a>
      </div>

      <?php if (empty($categories)): ?>
        <div class="card">
          <div class="body">
            <p class="title" style="margin-bottom:4px;">No categories found</p>
            <p class="meta">Add categories from the admin panel first.</p>
          </div>
        </div>
      <?php else: ?>
        <div class="grid cols-2">
          <?php foreach ($categories as $c): ?>
            <?php
              $catId = (int)$c['id'];
              $catName = (string)$c['name'];
              $imgPath = (string)$c['image_path'];

              // Basic safe fallback if file missing/empty
              $imgSrc = (!empty($imgPath)) ? "../" . ltrim($imgPath, "/") : "";
            ?>
            <a class="card" href="problems.php?age=<?php echo urlencode($age); ?>&cat=<?php echo $catId; ?>">
              <div class="img">
                <?php if ($imgSrc !== ""): ?>
                  <img src="<?php echo htmlspecialchars($imgSrc); ?>" alt="<?php echo htmlspecialchars($catName); ?>">
                <?php else: ?>
                  <img alt="Category"
                    src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='1200' height='675'%3E%3Crect width='100%25' height='100%25' fill='%23121a2b'/%3E%3Ctext x='50%25' y='52%25' text-anchor='middle' font-family='Arial' font-size='52' fill='%23ffffff'%3ECategory%3C/text%3E%3C/svg%3E">
                <?php endif; ?>
              </div>
              <div class="body">
                <p class="title"><?php echo htmlspecialchars($catName); ?></p>
                <p class="meta">Tap to view problems</p>
                <div style="margin-top:12px;">
                  <span class="btn">View Problems</span>
                </div>
              </div>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <div class="footer">
        <strong>Note:</strong> This site provides guidance, not medical treatment.
        If someone is in immediate danger, contact local emergency services.
      </div>
    </div>
  </div>
</body>
</html>