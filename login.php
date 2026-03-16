<?php
// admin/login.php
declare(strict_types=1);

session_start();
require_once __DIR__ . "/../config/db.php";

// If already logged in
if (isset($_SESSION['admin_id'])) {
  header("Location: dashboard.php");
  exit;
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $username = trim((string)($_POST['username'] ?? ''));
  $password = (string)($_POST['password'] ?? '');

  if ($username === "" || $password === "") {
    $error = "Username and password are required.";
  } else {
    $stmt = $pdo->prepare("SELECT id, username, password_hash FROM admins WHERE username = :u LIMIT 1");
    $stmt->execute([':u' => $username]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($password, (string)$admin['password_hash'])) {
      // login OK
      session_regenerate_id(true);
      $_SESSION['admin_id'] = (int)$admin['id'];
      $_SESSION['admin_username'] = (string)$admin['username'];

      header("Location: dashboard.php");
      exit;
    } else {
      $error = "Invalid username or password.";
    }
  }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin Login — Adulting</title>
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
  <div class="container">
    <div class="topbar">
      <a class="brand" href="../public/index.php">Adulting</a>
      <div class="badge">Admin Panel</div>
    </div>

    <div class="hero">
      <h1>Admin Login</h1>
      <p>Sign in to manage categories, problems, answers, and images.</p>
    </div>

    <div class="card">
      <div class="body">
        <?php if ($error !== ""): ?>
          <div style="margin-bottom:12px; padding: 12px; border-radius: 14px;
                      border: 1px solid rgba(255,99,132,.35);
                      background: rgba(255,99,132,.10);
                      color: var(--text);">
            <?php echo htmlspecialchars($error); ?>
          </div>
        <?php endif; ?>

        <form method="post" action="">
          <div style="display:grid; gap:10px;">
            <div>
              <label style="display:block; font-size:13px; color:var(--muted); margin-bottom:6px;">Username</label>
              <input name="username" type="text" autocomplete="username"
                     style="width:100%; padding:12px 12px; border-radius:14px; border:1px solid var(--border);
                            background: rgba(255,255,255,.03); color: var(--text); outline:none;"
                     value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
            </div>

            <div>
              <label style="display:block; font-size:13px; color:var(--muted); margin-bottom:6px;">Password</label>
              <input name="password" type="password" autocomplete="current-password"
                     style="width:100%; padding:12px 12px; border-radius:14px; border:1px solid var(--border);
                            background: rgba(255,255,255,.03); color: var(--text); outline:none;">
            </div>

            <button class="btn" type="submit">Login</button>
          </div>
        </form>

        <div class="footer" style="margin-top:14px;">
          Tip: Create the first admin from phpMyAdmin or with a small script using <code>password_hash()</code>.
        </div>
      </div>
    </div>
  </div>
</body>
</html>