<?php
$page = $page ?? "Home";
$port = defined("DB_PORT") ? DB_PORT : 5432;

$dsn = sprintf(
  "pgsql:host=%s;port=%d;dbname=%s;target_session_attrs=read-write;connect_timeout=3",
  DB_HOST,
  $port,
  DB_NAME
);

$options = [
  PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
  PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
  PDO::ATTR_PERSISTENT => false,
];

try {
  if ($page === "Home") {
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
  } else {
    $pdo = new PDO($dsn, DB_ADMIN_USER, DB_ADMIN_PASS, $options);
  }
  $pdo->exec("SET TIME ZONE 'Asia/Manila'");
} catch (PDOException $e) {
  http_response_code(503);
  die("No writable DB available: " . htmlspecialchars($e->getMessage()));
}
