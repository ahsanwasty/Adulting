<?php
// admin/category_delete.php
declare(strict_types=1);

require_once __DIR__ . "/auth.php";
require_once __DIR__ . "/../config/db.php";

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
  header("Location: category_list.php");
  exit;
}

// Ensure no problems exist for this category (because FK restrict)
$chk = $pdo->prepare("SELECT COUNT(*) AS c FROM problems WHERE category_id = :id");
$chk->execute([':id' => $id]);
$count = (int)$chk->fetch()['c'];

if ($count > 0) {
  // If you want, you can show a nicer page. For now redirect with a simple message.
  echo "Cannot delete. This category has {$count} problems. Delete/move those problems first.";
  exit;
}

$del = $pdo->prepare("DELETE FROM categories WHERE id = :id");
$del->execute([':id' => $id]);

header("Location: category_list.php");
exit;