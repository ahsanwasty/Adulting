<?php
// admin/problem_delete.php
declare(strict_types=1);

require_once __DIR__ . "/auth.php";
require_once __DIR__ . "/../config/db.php";

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
  header("Location: problems_list.php");
  exit;
}

$del = $pdo->prepare("DELETE FROM problems WHERE id = :id");
$del->execute([':id' => $id]);

header("Location: problems_list.php");
exit;