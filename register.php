<?php
require_once __DIR__ . '/config.php';
session_start();
$page = 'register';
requireLogin($page);

$errors  = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
  $login    = trim($_POST['login']    ?? '');
  $password = $_POST['password']     ?? '';
  $fio      = trim($_POST['fio']      ?? '');
  $phone    = trim($_POST['phone']    ?? '');
  $email    = trim($_POST['email']    ?? '');

  if (!preg_match('/^[a-zA-Z0-9]+$/', $login) || strlen($login) < 6)
    $errors['login'] = 'Логин — только латиница и цифры, минимум 6 символов.';
  $exists = fetchOne($GLOBALS['pdo'], "SELECT id FROM users WHERE login = ?", [$login]);
  if ($exists) $errors['login'] = 'Этот логин уже используется.';
  if (strlen($password) < 8) $errors['password'] = 'Минимум 8 символов.';
  if (!preg_match('/^[а-яА-ЯёЁ\s]+$/u', $fio) || count(explode(' ', preg_replace('/\s+/', ' ', trim($fio)))) < 3)
    $errors['fio'] = 'ФИО — только кириллица, не менее 3 слов.';
  $phoneDigits = preg_replace('/\D/', '', $phone);
  if (!preg_match('/^8\d{10}$/', $phoneDigits)) $errors['phone'] = 'Некорректный номер.';
  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Некорректный email.';

  if (empty($errors)) {
    dbInsert($GLOBALS['pdo'],
      "INSERT INTO users (login, password, fio, phone, email, is_admin) VALUES (?, ?, ?, ?, ?, 0)",
      [$login, hashPassword($password), $fio, $phoneDigits, $email]);
    $success = 'Регистрация прошла успешно! <a href="auth.php">Авторизоваться →</a>';
    $_POST = [];
  }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Регистрация | Центр развития детей</title>
  <link rel="stylesheet" href="assets/css/register.css">
</head>
<body>
<div class="page-wrapper">
  <header class="app-header">
    <a href="index.php" class="logo"><span class="logo-icon">🌟</span><span class="logo-text">Центр развития детей</span></a>
    <nav class="nav-toolbar"><a href="index.php" class="nav-link">← На главную</a><span class="nav-sep">|</span><a href="auth.php" class="nav-link">Авторизация</a></nav>
  </header>
  <main class="main-content">
    <div class="reg-card">
      <div class="card-content">
        <div class="reg-title-block">
          <span class="reg-icon">📝</span>
          <h2>Регистрация</h2>
          <p class="reg-subtitle">Создайте учётную запись</p>
        </div>
        <?php if ($success): ?>
        <div style="padding:.6rem .8rem;background:#e6f7ef;border:1px solid #b8dfc4;border-radius:6px;color:#1a7e45;font-size:.84rem;margin-bottom:.85rem;">✓ <?= $success ?></div>
        <?php endif; ?>
        <form method="post" action="">
          <fieldset class="fset">
            <legend><span class="step-num">1</span> Данные для входа</legend>
            <div class="field">
              <label for="f-login">Логин <span class="req">*</span></label>
              <input id="f-login" name="login" type="text" placeholder="Латиница и цифры, от 6 символов" value="<?= htmlspecialchars($login ?? '') ?>" required>
              <p class="hint">Минимум 6 символов, латиница и цифры</p>
              <?php if (isset($errors['login'])): ?><p class="hint error">⚠️ <?= $errors['login'] ?></p><?php endif; ?>
            </div>
            <div class="field">
              <label for="f-pass">Пароль <span class="req">*</span></label>
              <input id="f-pass" name="password" type="password" placeholder="Минимум 8 символов" required>
              <p class="hint">Минимум 8 символов</p>
              <?php if (isset($errors['password'])): ?><p class="hint error">⚠️ <?= $errors['password'] ?></p><?php endif; ?>
            </div>
          </fieldset>
          <fieldset class="fset">
            <legend><span class="step-num">2</span> Данные родителя</legend>
            <div class="field">
              <label for="f-fio">ФИО родителя <span class="req">*</span></label>
              <input id="f-fio" name="fio" type="text" placeholder="Иванов Иван Иванович" value="<?= htmlspecialchars($fio ?? '') ?>" required>
              <p class="hint">Только кириллица, не менее 3 слов</p>
              <?php if (isset($errors['fio'])): ?><p class="hint error">⚠️ <?= $errors['fio'] ?></p><?php endif; ?>
            </div>
            <div class="field">
              <label for="f-phone">Телефон <span class="req">*</span></label>
              <input id="f-phone" name="phone" type="tel" placeholder="8(XXX)XXX-XX-XX" maxlength="16" value="<?= htmlspecialchars($phone ?? '') ?>" required>
              <p class="hint">Формат: 8(XXX)XXX-XX-XX</p>
              <?php if (isset($errors['phone'])): ?><p class="hint error">⚠️ <?= $errors['phone'] ?></p><?php endif; ?>
            </div>
            <div class="field">
              <label for="f-email">Email <span class="req">*</span></label>
              <input id="f-email" name="email" type="email" placeholder="example@mail.ru" value="<?= htmlspecialchars($email ?? '') ?>" required>
              <p class="hint">Например: ivanov@gmail.com</p>
              <?php if (isset($errors['email'])): ?><p class="hint error">⚠️ <?= $errors['email'] ?></p><?php endif; ?>
            </div>
          </fieldset>
          <button type="submit" name="register" class="btn-submit">Создать пользователя</button>
        </form>
        <div class="reg-footer"><p>Уже есть аккаунт? <a href="auth.php">Войдите в систему</a></p></div>
      </div>
    </div>
  </main>
</div>
</body>
</html>
