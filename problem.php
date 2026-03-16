<?php
// public/problem.php
declare(strict_types=1);

require_once __DIR__ . "/../config/db.php";

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
  header("Location: index.php");
  exit;
}

$stmt = $pdo->prepare("
  SELECT
    p.id, p.age_group, p.category_id, p.title, p.short_summary, p.image_path,
    p.what_happening, p.why_happens, p.solutions, p.seek_help, p.encouragement,
    p.warning_level,
    c.name AS category_name
  FROM problems p
  JOIN categories c ON c.id = p.category_id
  WHERE p.id = :id AND p.is_published = 1
  LIMIT 1
");
$stmt->execute([':id' => $id]);
$problem = $stmt->fetch();

if (!$problem) {
  header("Location: index.php");
  exit;
}

// Optional: increase view count (safe)
$upd = $pdo->prepare("UPDATE problems SET views = views + 1 WHERE id = :id");
$upd->execute([':id' => $id]);

$title = (string)$problem['title'];
$summary = (string)($problem['short_summary'] ?? '');
$imgPath = (string)$problem['image_path'];
$imgSrc = (!empty($imgPath)) ? "../" . ltrim($imgPath, "/") : "";
$age = (string)$problem['age_group'];
$catId = (int)$problem['category_id'];
$catName = (string)$problem['category_name'];

$what = (string)$problem['what_happening'];
$why  = (string)$problem['why_happens'];
$steps = (string)$problem['solutions'];
$seekHelp = (string)($problem['seek_help'] ?? '');
$enc = (string)($problem['encouragement'] ?? '');
$warning = (string)$problem['warning_level'];

$ageTitle = ($age === 'adult') ? '18+ (University & Adult Life)' : 'Below 18 (Teen Life)';

// Warning banner text
$warnTitle = '';
$warnBody = '';
if ($warning === 'medium') {
  $warnTitle = 'Sensitive Topic';
  $warnBody = 'If you feel overwhelmed, consider talking to a trusted person or a professional counselor.';
} elseif ($warning === 'high') {
  $warnTitle = 'Serious Topic — Please Read Carefully';
  $warnBody = 'If you are in immediate danger or have self-harm thoughts, contact local emergency services or a licensed professional right now.';
}

// Helper: turn plain text with newlines into HTML paragraphs
function nl2p(string $text): string {
  $text = trim($text);
  if ($text === '') return '';
  $parts = preg_split("/\R{2,}/", $text); // split by empty lines
  $out = '';
  foreach ($parts as $p) {
    $p = trim($p);
    if ($p === '') continue;
    $out .= '<p class="meta" style="font-size:14px; color: var(--text); line-height:1.65; margin:0 0 10px;">'
          . nl2br(htmlspecialchars($p))
          . '</p>';
  }
  return $out;
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo htmlspecialchars($title); ?> — Adulting</title>
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
  <div class="container">
    <div class="topbar">
      <a class="brand" href="index.php">Adulting</a>
      <div class="badge"><?php echo htmlspecialchars($ageTitle); ?></div>
    </div>

    <div class="section">
      <div class="section-header">
        <h2>
          <a class="small-link" href="categories.php?age=<?php echo urlencode($age); ?>">Categories</a>
          <span style="color: var(--muted);"> / </span>
          <a class="small-link" href="problems.php?age=<?php echo urlencode($age); ?>&cat=<?php echo $catId; ?>">
            <?php echo htmlspecialchars($catName); ?>
          </a>
        </h2>
        <a class="small-link" href="problems.php?age=<?php echo urlencode($age); ?>&cat=<?php echo $catId; ?>">Back</a>
      </div>

      <div class="card">
        <div class="img">
          <?php if ($imgSrc !== ""): ?>
            <img src="<?php echo htmlspecialchars($imgSrc); ?>" alt="<?php echo htmlspecialchars($title); ?>">
          <?php else: ?>
            <img alt="Problem"
              src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='1200' height='675'%3E%3Crect width='100%25' height='100%25' fill='%23121a2b'/%3E%3Ctext x='50%25' y='52%25' text-anchor='middle' font-family='Arial' font-size='52' fill='%23ffffff'%3EAdulting%3C/text%3E%3C/svg%3E">
          <?php endif; ?>
        </div>

        <div class="body">
          <p class="title" style="font-size:18px; margin-bottom:6px;">
            <?php echo htmlspecialchars($title); ?>
          </p>

          <?php if ($summary !== ""): ?>
            <p class="meta" style="margin-bottom:12px;"><?php echo htmlspecialchars($summary); ?></p>
          <?php endif; ?>

          <?php if ($warnTitle !== ""): ?>
            <div style="margin: 10px 0 14px; padding: 12px 12px; border-radius: 14px;
                        border: 1px solid rgba(255,99,132,.35);
                        background: rgba(255,99,132,.10);">
              <div style="font-weight:800; margin-bottom:6px;"><?php echo htmlspecialchars($warnTitle); ?></div>
              <div style="color: var(--muted); font-size: 13px; line-height: 1.5;">
                <?php echo htmlspecialchars($warnBody); ?>
              </div>
            </div>
          <?php endif; ?>

          <!-- Sections -->
          <div style="display:grid; gap:14px;">

            <div class="card" style="background: rgba(255,255,255,.02); box-shadow:none;">
              <div class="body">
                <p class="title">What is happening?</p>
                <?php echo nl2p($what); ?>
              </div>
            </div>

            <div class="card" style="background: rgba(255,255,255,.02); box-shadow:none;">
              <div class="body">
                <p class="title">Why this happens</p>
                <?php echo nl2p($why); ?>
              </div>
            </div>

            <div class="card" style="background: rgba(255,255,255,.02); box-shadow:none;">
              <div class="body">
                <p class="title">Step-by-step solutions</p>
                <?php echo nl2p($steps); ?>
              </div>
            </div>

            <?php if (trim($seekHelp) !== ""): ?>
              <div class="card" style="background: rgba(255,255,255,.02); box-shadow:none;">
                <div class="body">
                  <p class="title">When to seek professional help</p>
                  <?php echo nl2p($seekHelp); ?>
                </div>
              </div>
            <?php endif; ?>

            <?php if (trim($enc) !== ""): ?>
              <div class="card" style="background: rgba(255,255,255,.02); box-shadow:none;">
                <div class="body">
                  <p class="title">Final encouragement</p>
                  <?php echo nl2p($enc); ?>
                </div>
              </div>
            <?php endif; ?>

          </div>

          <div class="footer" style="margin-top:18px;">
            <strong>Note:</strong> This site provides guidance, not medical treatment.
            If someone is in immediate danger, contact local emergency services.
          </div>

        </div>
      </div>
    </div>
  </div>
</body>
</html>