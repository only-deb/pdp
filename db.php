<?php
declare(strict_types=1);

define('DB_HOST', 'localhost');
define('DB_NAME', 'testcurs_odi');
define('DB_USER', 'testcurs_odi');
define('DB_PASS', 'UvND`L=c1i8DbyW%');
define('DB_CHARSET', 'utf8mb4');

try {
  $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
  $pdo = new PDO($dsn, DB_USER, DB_PASS, [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
  ]);
} catch (PDOException $e) {
  die('Ошибка подключения к БД: ' . $e->getMessage() . '<br><br>Создайте БД через config/install.sql');
}

$GLOBALS['pdo'] = $pdo;

function fetchAll(PDO $pdo, string $sql, array $params = []): array {
  $stmt = $pdo->prepare($sql);
  $stmt->execute($params);
  return $stmt->fetchAll();
}

function fetchOne(PDO $pdo, string $sql, array $params = []): ?array {
  $rows = fetchAll($pdo, $sql, $params);
  return $rows[0] ?? null;
}

function dbInsert(PDO $pdo, string $sql, array $params = []): int {
  $stmt = $pdo->prepare($sql);
  $stmt->execute($params);
  return (int)$pdo->lastInsertId();
}

function hashPassword(string $raw): string { return md5($raw); }
function verifyPassword(string $raw, string $stored): bool { return md5($raw) === $stored; }
