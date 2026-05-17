<?php
require_once __DIR__ . '/config.php';
session_start();

if (isset($_GET['logout'])) { session_destroy(); header('Location: auth.php'); exit; }

$page = 'auth';
requireLogin($page);

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
  $login    = trim($_POST['login']    ?? '');
  $password = $_POST['password']     ?? '';

  if ($login === '' || $password === '') {
    $error = 'Заполните все поля.';
  } else {
    $user = fetchOne($GLOBALS['pdo'],
      "SELECT * FROM users WHERE login = ? OR email = ?", [$login, $login]);

    if ($user && verifyPassword($password, $user['password'])) {
      $_SESSION['user_id']    = (int)$user['id'];
      $_SESSION['user_login'] = $user['login'];
      $_SESSION['user_fio']   = $user['fio'];
      $_SESSION['is_admin']   = (bool)$user['is_admin'];
      header('Location: ' . ($user['is_admin'] ? 'admin.php' : 'index.php'));
      exit;
    } else {
      $error = 'Неверный логин или пароль.';
    }
  }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Авторизация | Центр развития детей</title>
  <link rel="stylesheet" href="assets/css/register.css">
</head>
<body>
<div class="page-wrapper">
  <header class="app-header">
    <a href="index.php" class="logo"><span class="logo-icon">🌟</span><span class="logo-text">Центр развития детей</span></a>
    <nav class="nav-toolbar"><a href="index.php" class="nav-link">← На главную</a></nav>
  </header>
  <main class="main-content">
    <div class="auth-card">
      <div class="card-content">
        <div class="auth-title-block">
          <span class="auth-icon">🔐</span>
          <h2>Авторизация</h2>
          <p class="auth-subtitle">Войдите в свою учётную запись</p>
        </div>
        <?php if ($error): ?>
        <div class="alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <form method="post" action="">
          <div class="field">
            <label for="f-login-id">Логин или Email <span class="req">*</span></label>
            <div class="input-icon-wrap"><span class="inp-ico">&#128100;</span><input id="f-login-id" name="login" type="text" placeholder="Введите логин или email" value="<?= htmlspecialchars($login ?? '') ?>" required autocomplete="username"></div>
          </div>
          <div class="field">
            <label for="f-login-pw">Пароль <span class="req">*</span></label>
            <div class="input-icon-wrap"><span class="inp-ico">&#128274;</span><input id="f-login-pw" name="password" type="password" placeholder="Введите пароль" required autocomplete="current-password"></div>
          </div>
          <div class="form-actions">
            <button type="submit" class="btn-submit">Войти в систему</button>
            <p class="admin-help">Демо-админ: <strong>Admin</strong> / <strong>ChildCenter</strong></p>
          </div>
        </form>
        <div style="text-align:center;margin-top:.75rem;font-size:.85rem;color:var(--muted)">
          Ещё нет аккаунта? <a href="register.php">Пройти регистрацию →</a>
        </div>
      </div>
    </div>
  </main>
</div>
</body>
</html>
