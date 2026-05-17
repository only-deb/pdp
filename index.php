<?php
require_once __DIR__ . '/config.php';
requireLogin();

$userId  = (int)$_SESSION['user_id'];
$isAdmin = (bool)$_SESSION['is_admin'];
$filter  = $_GET['filter'] ?? 'all';
$db      = $GLOBALS['pdo'];

$statuses    = ['new','enrolled','attending','completed'];
$statusLabel = ['new'=>'Новая','enrolled'=>'Зачислен','attending'=>'Ходит','completed'=>'Закончил'];
$statusCls   = ['new'=>'status-new','enrolled'=>'status-enrolled','attending'=>'status-attending','completed'=>'status-completed'];
$paymentLabel= ['cash'=>'💵 Наличными','online'=>'💳 Онлайн'];

if ($isAdmin) {
  $apps = fetchAll($db, "SELECT * FROM applications ORDER BY created_at DESC");
} else {
  $apps = fetchAll($db, "SELECT * FROM applications WHERE user_id = ? ORDER BY created_at DESC", [$userId]);
}
if ($filter !== 'all') $apps = array_values(array_filter($apps, fn($a) => $a['status'] === $filter));

$userMap = [];
foreach (fetchAll($db, "SELECT id, fio FROM users") as $u) $userMap[$u['id']] = $u;
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Мои заявки | Центр развития детей</title>
  <link rel="stylesheet" href="assets/css/register.css">
</head>
<body>
<div class="page-wrapper">
  <header class="app-header" id="app-header">
    <a href="index.php" class="logo"><span class="logo-icon">🌟</span><span class="logo-text">Центр развития детей</span></a>
    <nav class="nav-toolbar">
      <span class="nav-user">👤 <?= htmlspecialchars($_SESSION['user_fio']) ?></span>
      <span class="nav-sep">|</span>
      <?php if ($isAdmin): ?><a href="admin.php" class="nav-link">⚙️ Админ</a><span class="nav-sep">|</span><?php endif; ?>
      <a href="auth.php?logout=1" class="nav-link">🚪 Выйти</a>
    </nav>
  </header>
  <main class="main-content">

    <div class="slider" id="slider">
      <div class="slide active"><img src="assets/photos/1.jpg" alt="Рисование"><div class="slide-overlay"><h3>Творчество и искусство</h3><p>Кружки рисования для детей от 4 лет</p></div></div>
      <div class="slide"><img src="assets/photos/2.jpg" alt="Робототехника"><div class="slide-overlay"><h3>Робототехника</h3><p>Инженерные проекты для юных изобретателей</p></div></div>
      <div class="slide"><img src="assets/photos/3.jpg" alt="Английский"><div class="slide-overlay"><h3>Английский для детей</h3><p>Изучение языка в игровой форме</p></div></div>
      <div class="slide"><img src="assets/photos/4.jpg" alt="Шахматы"><div class="slide-overlay"><h3>Шахматный клуб</h3><p>Развитие логического мышления</p></div></div>
      <button class="slide-btn slide-prev" onclick="sliderGo(-1)">&#10094;</button>
      <button class="slide-btn slide-next" onclick="sliderGo(1)">&#10095;</button>
      <div class="slider-dots" id="sliderDots"></div>
    </div>

    <div class="action-bar">
      <button class="btn-primary" onclick="openModal()">➕ Оставить заявку</button>
    </div>

    <div class="filter-bar">
      <span class="filter-label">Статус:</span>
      <div class="filter-tabs">
        <?php foreach (['all'=>'Все'] + $statusLabel as $k=>$lbl): ?>
          <a href="?filter=<?= $k ?>" class="filter-tab<?= $filter === $k ? ' active' : '' ?>"><?= $lbl ?></a>
        <?php endforeach; ?>
      </div>
    </div>

    <div id="orders-container">
      <?php if (empty($apps)): ?>
        <div class="empty-state" style="display:block">
          <div class="empty-icon">📋</div>
          <h3>Заявок пока нет</h3>
          <p>Нажмите <strong>Оставить заявку</strong>, чтобы записаться на кружок</p>
        </div>
      <?php else: foreach ($apps as $a):
        $sl=$statusLabel[$a['status']]; $sc=$statusCls[$a['status']];
        $pl=$paymentLabel[$a['payment']]; $payClr=$a['paid']?'var(--success)':'var(--warning)';
        $appReviews = fetchAll($db, "SELECT * FROM reviews WHERE app_id = ? ORDER BY created_at DESC", [(int)$a['id']]);
        $reviewsHTML='';
        if($appReviews){
          $reviewsHTML='<div class="app-reviews"><h4>Отзывы</h4><ul>';
          foreach($appReviews as $r){
            $s=str_repeat('★',$r['stars']).str_repeat('☆',5-(int)$r['stars']);
            $reviewsHTML.='<li><span class="stars">'.$s.'</span> '.htmlspecialchars($r['text']).' <span class="rv-date">'.date('d.m.Y',strtotime($r['created_at'])).'</span></li>';
          }
          $reviewsHTML.='</ul></div>';
        }
        $parent = $a['user_id']>0 ? ($userMap[$a['user_id']]['fio'] ?? '—') : '—';
        $canReview = $a['status']==='completed' && !$appReviews && !$isAdmin;
        $feedbackHTML='';
        if($canReview){
          $feedbackHTML='<div class="feedback-box"><p class="hint">Вы закончили обучение — оставьте отзыв</p><div class="rating-input" id="stars-'.$a['id'].'">';
          for($i=0;$i<5;$i++) $feedbackHTML.='<button onclick="setStar(this)">★</button>';
          $feedbackHTML.='</div><textarea id="rvtext-'.$a['id'].'" placeholder="Ваш отзыв..."></textarea><button class="btn-submit" onclick="submitReview('.$a['id'].')">Отправить</button></div>';
        }
      ?>
      <div class="app-card">
        <div class="app-card-head">
          <div>
            <h3><?= htmlspecialchars($a['club']) ?></h3>
            <p class="app-card-meta">#<?= $a['id'] ?> · <?= date('d.m.Y',strtotime($a['created_at'])) ?></p>
          </div>
          <span class="status-badge <?= $sc ?>"><?= $sl ?></span>
        </div>
        <div class="app-card-body">
          <div class="app-info-grid">
            <div class="app-info-cell"><span class="lbl">Возраст</span><span class="val"><?= $a['child_age'] ?> лет</span></div>
            <div class="app-info-cell"><span class="lbl">Дата начала</span><span class="val"><?= htmlspecialchars($a['start_date']) ?></span></div>
            <div class="app-info-cell"><span class="lbl">Оплата</span><span class="val" style="color:<?= $payClr ?>"><?= $pl ?></span></div>
            <div class="app-info-cell"><span class="lbl">Родитель</span><span class="val"><?= htmlspecialchars($parent) ?></span></div>
          </div>
          <?= $reviewsHTML ?>
          <?= $feedbackHTML ?>
        </div>
      </div>
      <?php endforeach; endif; ?>
    </div>
  </main>
</div>

<div class="modal-bg" id="modal" onclick="if(event.target===this)closeModal()">
  <div class="modal">
    <div class="modal-head">
      <h3>Новая заявка на кружок</h3>
      <button class="modal-close" onclick="closeModal()">✕</button>
    </div>
    <form id="form-app" novalidate>
      <div class="modal-body">
        <fieldset class="fset">
          <legend>Кружок и оплата</legend>
          <div class="field">
            <label for="f-club">Кружок <span class="req">*</span></label>
            <select id="f-club" name="club" required>
              <option value="">— Выберите кружок —</option>
              <option>Робототехника</option>
              <option>Рисование</option>
              <option>Английский для детей</option>
              <option>Шахматы</option>
            </select>
          </div>
          <div class="field">
            <label>Способ оплаты <span class="req">*</span></label>
            <div class="radio-group">
              <label class="radio-option"><input type="radio" name="payment" value="cash" checked><span class="radio-box">💵</span> Наличными в центре</label>
              <label class="radio-option"><input type="radio" name="payment" value="online"><span class="radio-box">💳</span> Онлайн-оплата</label>
            </div>
          </div>
        </fieldset>
        <fieldset class="fset">
          <legend>Данные ребёнка</legend>
          <div class="field">
            <label for="f-age">Возраст (4–17 лет) <span class="req">*</span></label>
            <input id="f-age" name="age" type="number" min="4" max="17" placeholder="Например, 8" required>
          </div>
          <div class="field">
            <label for="f-start-date">Дата начала <span class="req">*</span></label>
            <input id="f-start-date" name="start_date" type="text" placeholder="ДД.ММ.ГГГГ" maxlength="10" required>
            <p class="hint">Пример: 01.09.2025</p>
          </div>
        </fieldset>
      </div>
      <div class="modal-foot">
        <button type="button" class="btn-cancel" onclick="closeModal()">Отмена</button>
        <button type="submit" class="btn-submit">Отправить</button>
      </div>
    </form>
  </div>
</div>

<div id="toast-container"></div>

<script>
let _si=0,_st;
const _slides=document.querySelectorAll('.slide'),_n=_slides.length;
function sliderGo(d){
  _slides.forEach((s,i)=>s.classList.toggle('active',i===((_si+d+_n)%_n)));
  _si=(_si+d+_n)%_n;
  clearInterval(_st); _st=setInterval(()=>sliderGo(1),5000);
}
function refreshDots(){
  const c=document.getElementById('sliderDots'); if(!c)return;
  c.innerHTML='';
  for(let i=0;i<_n;i++){
    const d=document.createElement('button');
    d.className='dot'+(i===_si?' active':'');
    d.onclick=()=>{sliderGo(i-_si);clearInterval(_st);_st=setInterval(()=>sliderGo(1),5000);};
    c.appendChild(d);
  }
}
document.addEventListener('DOMContentLoaded',function(){refreshDots();_st=setInterval(()=>sliderGo(1),5000);});

function openModal(){document.getElementById('modal').classList.add('open');document.body.style.overflow='hidden';}
function closeModal(){document.getElementById('modal').classList.remove('open');document.body.style.overflow='';document.getElementById('form-app').reset();}
document.addEventListener('keydown',function(e){if(e.key==='Escape')closeModal();});
document.getElementById('f-start-date').addEventListener('input',function(){
  let v=this.value.replace(/\D/g,'');
  this.value=((v.length>0)?v.slice(0,2):'')+((v.length>2)?'.'+v.slice(2,4):'')+((v.length>4)?'.'+v.slice(4,8):'');
});

function setStar(btn){
  const buttons=btn.parentElement.querySelectorAll('button');
  const idx=Array.from(buttons).indexOf(btn);
  buttons.forEach(function(b,i){b.classList.toggle('filled',i<=idx);});
}

document.getElementById('form-app').addEventListener('submit',function(e){
  e.preventDefault();
  var fd=new FormData(this);
  fd.append('action','submit_app');
  fetch('api.php',{method:'POST',body:fd}).then(function(r){return r.json();}).then(function(d){
    if(d.success){toast('✓','Заявка отправлена!');closeModal();setTimeout(function(){location.reload();},1200);}
    else toast('⚠️',d.error);
  });
});

function submitReview(appId){
  var btns=document.querySelectorAll('#stars-'+appId+' button');
  var filled=Array.from(btns).filter(function(b){return b.classList.contains('filled');}).length;
  var text=document.getElementById('rvtext-'+appId).value.trim();
  if(!filled){toast('⚠️','Выберите оценку');return;}
  if(!text){toast('⚠️','Напишите отзыв');return;}
  var fd=new FormData();
  fd.append('action','submit_review');
  fd.append('app_id',appId);
  fd.append('stars',filled);
  fd.append('text',text);
  fetch('api.php',{method:'POST',body:fd}).then(function(r){return r.json();}).then(function(d){
    if(d.success){
      toast('✓','Отзыв отправлен!');
      var box=document.querySelector('#rvtext-'+appId).closest('.feedback-box');
      if(box){box.innerHTML='<p style="color:var(--success);font-size:.83rem">✓ Отзыв отправлен. Спасибо!</p>';}
    } else { toast('⚠️',d.error); }
  });
}

function toast(icon,msg,dur){
  var el=document.createElement('div');
  el.className='toast'; el.innerHTML='<span>'+icon+'</span> '+msg;
  document.getElementById('toast-container').appendChild(el);
  requestAnimationFrame(function(){el.classList.add('show');});
  setTimeout(function(){el.classList.remove('show');setTimeout(function(){el.remove();},300);},dur||2500);
}

window.addEventListener('scroll',function(){
  document.getElementById('app-header').classList.toggle('scrolled',window.scrollY>30);
});
</script>
</body>
</html>
