<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';
header('Content-Type: application/json; charset=utf-8');

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$db = $GLOBALS['pdo'];

try {
  switch ($action) {

    case 'submit_app':
      if ($_SERVER['REQUEST_METHOD'] !== 'POST') throw new Exception('Метод не поддерживается');
      requireLogin();
      $userId  = (int)$_SESSION['user_id'];
      $club    = trim($_POST['club']    ?? '');
      $age     = (int)($_POST['age']    ?? 0);
      $start   = trim($_POST['start_date'] ?? '');
      $payment = $_POST['payment'] ?? 'cash';

      if (!$club)                         throw new Exception('Выберите кружок');
      if ($age < 4 || $age > 17)          throw new Exception('Возраст от 4 до 17 лет');
      if (!preg_match('/^\d{2}\.\d{2}\.\d{4}$/', $start)) throw new Exception('Дата в формате ДД.ММ.ГГГГ');
      if (!in_array($payment, ['cash','online'], true)) throw new Exception('Неверный способ оплаты');

      dbInsert($db,
        "INSERT INTO applications (user_id, club, child_age, start_date, payment, status, paid, created_at)
         VALUES (?, ?, ?, ?, ?, 'new', 0, NOW())",
        [$userId, $club, $age, $start, $payment]);
      echo json_encode(['success'=>true,'message'=>'Заявка создана']);
      break;

    case 'submit_review':
      if ($_SERVER['REQUEST_METHOD'] !== 'POST') throw new Exception('Метод не поддерживается');
      requireLogin();
      $appId  = (int)($_POST['app_id'] ?? 0);
      $stars  = (int)($_POST['stars']   ?? 0);
      $text   = trim($_POST['text']     ?? '');

      if ($stars < 1 || $stars > 5) throw new Exception('Выберите оценку от 1 до 5');
      if (!$text)                   throw new Exception('Напишите текст отзыва');

      $app = fetchOne($db, "SELECT * FROM applications WHERE id = ?", [$appId]);
      if (!$app) throw new Exception('Заявка не найдена');
      if ($app['status'] !== 'completed') throw new Exception('Отзыв можно оставить только после завершения обучения');
      if ($app['user_id'] !== (int)$_SESSION['user_id'] && $_SESSION['is_admin'] !== 1)
        throw new Exception('Нет доступа к этой заявке');

      $existing = fetchOne($db,
        "SELECT id FROM reviews WHERE app_id=? AND stars=? AND text=?",
        [$appId, $stars, $text]);
      if ($existing) throw new Exception('Этот отзыв уже оставлен');

      dbInsert($db,
        "INSERT INTO reviews (app_id, stars, text, created_at) VALUES (?, ?, ?, NOW())",
        [$appId, $stars, $text]);
      echo json_encode(['success'=>true,'message'=>'Отзыв отправлен']);
      break;

    case 'update_status':
      if (empty($_SESSION['is_admin'])) throw new Exception('Доступ запрещён');
      $appId   = (int)($_POST['app_id'] ?? $_GET['app_id'] ?? 0);
      $newStat = $_POST['status'] ?? '';
      if (!in_array($newStat, ['new','enrolled','attending','completed'], true))
        throw new Exception('Неверный статус');

      $db->prepare("UPDATE applications SET status=? WHERE id=?")->execute([$newStat, $appId]);
      echo json_encode(['success'=>true,'message'=>'Статус обновлён']);
      break;

    case 'delete_app':
      if (empty($_SESSION['is_admin'])) throw new Exception('Доступ запрещён');
      $appId = (int)($_POST['app_id'] ?? 0);
      $db->prepare("DELETE FROM applications WHERE id=?")->execute([$appId]);
      echo json_encode(['success'=>true,'message'=>'Заявка удалена']);
      break;

    case 'details':
      if (empty($_SESSION['is_admin'])) throw new Exception('Доступ запрещён');
      $appId = (int)($_GET['id'] ?? 0);
      $app   = fetchOne($db,
        "SELECT a.*, u.fio AS parent_fio FROM applications a
         LEFT JOIN users u ON a.user_id = u.id WHERE a.id = ?", [$appId]);
      if (!$app) throw new Exception('Заявка не найдена');

      $SL = ['new'=>'Новая','enrolled'=>'Зачислен','attending'=>'Ходит','completed'=>'Закончил'];
      echo json_encode([
        'success'=>true,
        'data'=>[
          'id'=>$app['id'],'club'=>$app['club'],'parent'=>$app['parent_fio']??'Демо-запись',
          'child_age'=>$app['child_age'],'start_date'=>$app['start_date'],
          'payment'=>$app['payment'],
          'status_label'=>$SL[$app['status']]??$app['status'],
          'paid'=>(bool)$app['paid'],
          'created_at'=>date('d.m.Y H:i', strtotime($app['created_at'])),
        ]
      ]);
      break;

    case 'stats':
      $apps=fetchAll($db,"SELECT status FROM applications");
      echo json_encode([
        'total'=>count($apps),
        'new'=>count(array_filter($apps,fn($a)=>$a['status']==='new')),
        'enrolled'=>count(array_filter($apps,fn($a)=>$a['status']==='enrolled')),
        'attending'=>count(array_filter($apps,fn($a)=>$a['status']==='attending')),
        'completed'=>count(array_filter($apps,fn($a)=>$a['status']==='completed')),
      ]);
      break;

    default:
      echo json_encode(['success'=>false,'error'=>'Неизвестное действие']);
  }
} catch (Exception $e) {
  echo json_encode(['success'=>false,'error'=>$e->getMessage()]);
}
