<?php
// public/problems.php
declare(strict_types=1);

require_once __DIR__ . "/../config/db.php";

// Validate age group
$age = $_GET['age'] ?? '';
if (!in_array($age, ['adult', 'teen'], true)) {
  header("Location: index.php");
  exit;
}

// Validate category id
$catId = isset($_GET['cat']) ? (int)$_GET['cat'] : 0;
if ($catId <= 0) {
  header("Location: categories.php?age=" . urlencode($age));
  exit;
}

// Fetch category info (must match age group + active)
$catStmt = $pdo->prepare("
  SELECT id, name, image_path
  FROM categories
  WHERE id = :id AND age_group = :age AND is_active = 1
  LIMIT 1
");
$catStmt->execute([':id' => $catId, ':age' => $age]);
$category = $catStmt->fetch();

if (!$category) {
  header("Location: categories.php?age=" . urlencode($age));
  exit;
}

$catName = (string)$category['name'];

// Fetch published problems for this category
$probStmt = $pdo->prepare("
  SELECT id, title, short_summary, image_path, warning_level
  FROM problems
  WHERE age_group = :age
    AND category_id = :cat
    AND is_published = 1
  ORDER BY id DESC
");
$probStmt->execute([':age' => $age, ':cat' => $catId]);
$problems = $probStmt->fetchAll();

$ageTitle = ($age === 'adult') ? '18+ (University & Adult Life)' : 'Below 18 (Teen Life)';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Adulting — Problems</title>
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
  <div class="container">
    <div class="topbar">
      <a class="brand" href="index.php">Adulting</a>
      <div class="badge"><?php echo htmlspecialchars($ageTitle); ?></div>
    </div>

    <div class="hero">
      <h1><?php echo htmlspecialchars($catName); ?></h1>
      <p>Choose a problem to read a detailed solution.</p>
    </div>

    <div class="section">
      <div class="section-header">
        <h2>Problems</h2>
        <a class="small-link" href="categories.php?age=<?php echo urlencode($age); ?>">Back to categories</a>
      </div>

      <?php if (empty($problems)): ?>
        <div class="card">
          <div class="body">
            <p class="title" style="margin-bottom:4px;">No problems found</p>
            <p class="meta">Add problems from the admin panel and publish them.</p>
          </div>
        </div>
      <?php else: ?>
        <div class="grid cols-2">
          <?php foreach ($problems as $p): ?>
            <?php
              $pid = (int)$p['id'];
              $title = (string)$p['title'];
              $summary = (string)($p['short_summary'] ?? '');
              $imgPath = (string)$p['image_path'];
              $warning = (string)$p['warning_level'];

              $imgSrc = (!empty($imgPath)) ? "../" . ltrim($imgPath, "/") : "";

              // Small text label for serious topics
              $tagText = "";
              if ($warning === "high") $tagText = "High priority / Serious";
              else if ($warning === "medium") $tagText = "Sensitive";
            ?>
            <a class="card" href="problem.php?id=<?php echo $pid; ?>">
              <div class="img">
                <?php if ($imgSrc !== ""): ?>
                  <img src="<?php echo htmlspecialchars($imgSrc); ?>" alt="<?php echo htmlspecialchars($title); ?>">
                <?php else: ?>
                  <img alt="Problem"
                    src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='1200' height='675'%3E%3Crect width='100%25' height='100%25' fill='%23121a2b'/%3E%3Ctext x='50%25' y='52%25' text-anchor='middle' font-family='Arial' font-size='52' fill='%23ffffff'%3EProblem%3C/text%3E%3C/svg%3E">
                <?php endif; ?>
              </div>
              <div class="body">
                <p class="title"><?php echo htmlspecialchars($title); ?></p>

                <?php if ($summary !== ""): ?>
                  <p class="meta"><?php echo htmlspecialchars($summary); ?></p>
                <?php else: ?>
                  <p class="meta">Tap to read solutions</p>
                <?php endif; ?>

                <?php if ($tagText !== ""): ?>
                  <p class="meta" style="margin-top:8px;">⚠ <?php echo htmlspecialchars($tagText); ?></p>
                <?php endif; ?>

                <div style="margin-top:12px;">
                  <span class="btn">Open</span>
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