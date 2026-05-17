<?php
declare(strict_types=1);
session_start();
date_default_timezone_set('Europe/Moscow');
require_once __DIR__ . '/db.php';

function requireLogin(?string $page = null): void {
  $allowed = ['auth', 'register'];
  if (isset($_SESSION['user_id']) || ($page !== null && in_array($page, $allowed, true))) return;
  header('Location: auth.php');
  exit;
}

function requireAdmin(): void {
  requireLogin();
  if (empty($_SESSION['is_admin'])) { header('Location: index.php'); exit; }
}
