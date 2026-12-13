<?php
$page = $page ?? "Home";
$dsn = sprintf("pgsql:host=%s;dbname=%s", DB_HOST, DB_NAME);

try {
  if ($page === "Home") {
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
      PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
      PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
  } else {
    $pdo = new PDO($dsn, DB_ADMIN_USER, DB_ADMIN_PASS, [
      PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
      PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
  }
  $pdo->exec("SET TIME ZONE 'Asia/Manila'");
} catch (Exception $e) {
  die("DB error: " . htmlspecialchars($e->getMessage()));
}
