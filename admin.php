<?php
require_once __DIR__ . '/config.php';
requireAdmin();
$db = $GLOBALS['pdo'];

$statuses    = ['new','enrolled','attending','completed'];
$statusLabel = ['new'=>'Новая','enrolled'=>'Зачислен','attending'=>'Ходит','completed'=>'Закончил'];
$statusCls   = ['new'=>'sel-new','enrolled'=>'sel-enrolled','attending'=>'sel-attending','completed'=>'sel-completed'];
$clubs       = ['Робототехника','Рисование','Английский для детей','Шахматы'];

$fStatus  = $_GET['status'] ?? 'all';
$fClub    = $_GET['club']   ?? 'all';
$fSearch  = trim($_GET['search'] ?? '');
$page     = max(1,(int)($_GET['page'] ?? 1));
$perPage  = 7;

$where=[]; $params=[];
if($fStatus!=='all'){$where[]='status=?';$params[]=$fStatus;}
if($fClub!=='all')  {$where[]='club=?';  $params[]=$fClub;}
if($fSearch!=='')  {$where[]='(club LIKE ? OR CAST(id AS CHAR) LIKE ?)';$params[]="%$fSearch%";$params[]="%$fSearch%";}
$wSql=$where?' WHERE '.implode(' AND ',$where):'';

$allApps=fetchAll($db,"SELECT * FROM applications");
$totalRows=(int)fetchOne($db,"SELECT COUNT(*)c FROM applications$wSql",$params)['c'];
$totalPages=max(1,(int)ceil($totalRows/$perPage));
if($page>$totalPages)$page=$totalPages;
$offset=($page-1)*$perPage;

$apps=fetchAll($db,
  "SELECT * FROM applications$wSql ORDER BY created_at DESC LIMIT ? OFFSET ?",
  array_merge($params,[$perPage,$offset])
);

$userMap=[];
foreach(fetchAll($db,"SELECT id,fio FROM users") as $u){$userMap[$u['id']]=$u;}

$stats=[
  'total'=>count($allApps),
  'new'=>count(array_filter($allApps,fn($a)=>$a['status']==='new')),
  'enrolled'=>count(array_filter($allApps,fn($a)=>$a['status']==='enrolled')),
  'attending'=>count(array_filter($allApps,fn($a)=>$a['status']==='attending')),
  'completed'=>count(array_filter($allApps,fn($a)=>$a['status']==='completed')),
];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Панель администратора</title>
  <link rel="stylesheet" href="assets/css/register.css">
</head>
<body>
<div class="page-wrapper">
  <header class="app-header" id="app-header">
    <a href="index.php" class="logo"><span class="logo-icon">⚙️</span><span class="logo-text">Панель администратора</span></a>
    <nav class="nav-toolbar">
      <span class="nav-user">👤 <?= htmlspecialchars($_SESSION['user_fio']) ?></span>
      <span class="nav-sep">|</span>
      <a href="index.php" class="nav-link">← Назад</a>
      <span class="nav-sep">|</span>
      <a href="auth.php?logout=1" class="nav-link">🚪 Выйти</a>
    </nav>
  </header>
  <main class="main-content">

    <div class="admin-stats">
      <div class="stat-card"><div class="stat-num"><?= $stats['total'] ?></div><div class="stat-lbl">Всего</div></div>
      <div class="stat-card"><div class="stat-num stat-count-new"><?= $stats['new'] ?></div><div class="stat-lbl">Новых</div></div>
      <div class="stat-card"><div class="stat-num stat-count-enrolled"><?= $stats['enrolled'] ?></div><div class="stat-lbl">Зачислено</div></div>
      <div class="stat-card"><div class="stat-num stat-count-attending"><?= $stats['attending'] ?></div><div class="stat-lbl">Ходят</div></div>
      <div class="stat-card"><div class="stat-num stat-count-completed"><?= $stats['completed'] ?></div><div class="stat-lbl">Завершили</div></div>
    </div>

    <div class="admin-bar">
      <form class="admin-search" method="get" style="display:flex;gap:.3rem;" onsubmit="this.querySelector('input[name=page]').value=1">
        <span>🔍</span>
        <input type="text" name="search" value="<?= htmlspecialchars($fSearch) ?>" placeholder="Поиск…" style="border:none;background:none;outline:none;font-size:.83rem;min-width:140px;">
        <input type="hidden" name="status" value="<?= htmlspecialchars($fStatus) ?>">
        <input type="hidden" name="club"   value="<?= htmlspecialchars($fClub) ?>">
        <input type="hidden" name="page"   value="1">
        <button type="submit" style="background:none;border:none;cursor:pointer;font-size:.8rem;color:var(--accent)">→</button>
      </form>
      <div class="admin-filters">
        <form method="get" style="display:flex;gap:.35rem;flex-wrap:wrap;" id="filter-form">
          <select class="admin-select" name="status" onchange="this.closest('form').querySelector('input[name=page]').value='';this.closest('form').submit()">
            <option value="all"<?= $fStatus==='all'?' selected':''?>>Все статусы</option>
            <?php foreach($statuses as $s):?><option value="<?= $s ?>"<?= $fStatus==$s?' selected':''?>><?= $statusLabel[$s] ?></option><?php endforeach;?>
          </select>
          <select class="admin-select" name="club" onchange="this.closest('form').querySelector('input[name=page]').value='';this.closest('form').submit()">
            <option value="all"<?= $fClub==='all'?' selected':''?>>Все кружки</option>
            <?php foreach($clubs as $c):?><option<?= $fClub==$c?' selected':''?>><?= htmlspecialchars($c) ?></option><?php endforeach;?>
          </select>
          <input type="hidden" name="search" value="<?= htmlspecialchars($fSearch) ?>">
        </form>
      </div>
    </div>

    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead>
          <tr>
            <th>#</th><th>Кружок</th><th>Родитель</th><th>Возр.</th><th>Дата начала</th><th>Оплата</th><th>Статус</th><th>Дата</th><th>Действия</th>
          </tr>
        </thead>
        <tbody>
        <?php if(empty($apps)): ?>
          <tr><td colspan="9" style="text-align:center;padding:1.5rem;color:var(--muted)">Нет данных</td></tr>
        <?php else: foreach($apps as $a):
          $parent=$a['user_id']>0?($userMap[$a['user_id']]['fio']??'—'):'Демо';
          $payClr=$a['paid']?'var(--success)':'var(--warning)';
        ?>
          <tr>
            <td>#<?= $a['id'] ?></td>
            <td><?= htmlspecialchars($a['club']) ?></td>
            <td><?= htmlspecialchars($parent) ?></td>
            <td><?= $a['child_age'] ?></td>
            <td><?= htmlspecialchars($a['start_date']) ?></td>
            <td style="color:<?= $payClr?>;font-weight:600"><?= $a['paid']?'✓ Оплачено':'Не оплачено' ?></td>
            <td>
              <select class="status-select <?= $statusCls[$a['status']]?>" onchange="changeStatus(<?= (int)$a['id']?>,this.value,this)">
                <?php foreach($statuses as $s): ?>
                  <option value="<?= $s?>"<?= $s==$a['status']?' selected':''?>><?= $statusLabel[$s]?></option>
                <?php endforeach;?>
              </select>
            </td>
            <td><?= date('d.m.Y',strtotime($a['created_at']))?></td>
            <td>
              <form method="post" action="api.php" style="display:inline" onsubmit="return confirm('Удалить заявку #<?= $a['id']?>?')">
                <input type="hidden" name="action" value="delete_app">
                <input type="hidden" name="app_id" value="<?= $a['id']?>">
                <button type="submit" class="btn-sm" style="color:var(--error)">Удалить</button>
              </form>
            </td>
          </tr>
        <?php endforeach; endif;?>
        </tbody>
      </table>
    </div>

    <div class="pagination" id="pagination">
      <?php if($totalPages>1): ?>
        <a href="?<?= http_build_query(array_merge($_GET,['page'=>max(1,$page-1)])) ?>" class="pg-btn"<?= $page===1?' style="opacity:.4;pointer-events:none"':''?>>←</a>
        <?php for($i=1;$i<=$totalPages;$i++): ?>
          <a href="?<?= http_build_query(array_merge($_GET,['page'=>$i])) ?>" class="pg-btn<?= $i==$page?' active':''?>"><?= $i?></a>
        <?php endfor; ?>
        <a href="?<?= http_build_query(array_merge($_GET,['page'=>min($totalPages,$page+1)])) ?>" class="pg-btn"<?= $page==$totalPages?' style="opacity:.4;pointer-events:none"':''?>>→</a>
      <?php endif;?>
    </div>

    <div class="popup-bg" id="popup-bg">
      <div class="popup-card">
        <div class="popup-ico">✅</div>
        <h3 id="popup-title">Статус изменён</h3>
        <p id="popup-msg">Заявка обновлена.</p>
        <button class="btn-submit" onclick="closePopup()">Ок</button>
      </div>
    </div>
  </main>
</div>

<script>
function showPopup(t,m){
  document.getElementById('popup-title').textContent=t;
  document.getElementById('popup-msg').textContent=m;
  document.getElementById('popup-bg').classList.add('open');
}
function closePopup(){document.getElementById('popup-bg').classList.remove('open');}
document.getElementById('popup-bg').addEventListener('click',function(e){if(e.target===this)closePopup();});
document.addEventListener('keydown',function(e){if(e.key==='Escape')closePopup();});

function changeStatus(id,newVal,sel){
  var fd=new FormData();
  fd.append('action','update_status');
  fd.append('app_id',id);
  fd.append('status',newVal);
  fetch('api.php',{method:'POST',body:fd}).then(function(r){return r.json();}).then(function(d){
    if(d.success){showPopup('Статус изменён','Заявка #'+id+' → "'+newVal+'"');}
    else{alert(d.error);}
  });
}

window.addEventListener('scroll',function(){
  var h=document.getElementById('app-header');
  if(h)h.classList.toggle('scrolled',window.scrollY>30);
});
</script>
</body>
</html>
