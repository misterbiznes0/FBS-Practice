<?php
require __DIR__.'/core.php';
$page=input('page')?:'home';
$titles=['home'=>'Склад ФБС','login'=>'Вход','register'=>'Регистрация','orders'=>$admin?'Сборочные задания':'Мои заказы','stock'=>'Мои товары','new'=>'Новый заказ'];
$titles['cameras']='Камеры';
if(!isset($titles[$page]))$page='home';
if(!$me && in_array($page,['new','orders','stock'])){
 $_SESSION['next']=$page;
 $page='login';
}
if($me && (in_array($page,['login','register']) || ($admin && in_array($page,['new','stock']))))$page='orders';
$token='<input type="hidden" name="csrf" value="'.$_SESSION['csrf'].'">';
function icon($name){
 $paths=[
 'home'=>'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z',
 'orders'=>'M3 6l9-4 9 4v12l-9 4-9-4zM3 6l9 5 9-5M12 11v11M7 4l10 5',
 'new'=>'M12 5v14M5 12h14M3 3h18v18H3z',
 'stock'=>'M3 21V7l9-5 9 5v14H3zm4 0V10h10v11M7 14h10M7 17h10',
 'cameras'=>'M2 5h14v14H2zM16 10l6-4v12l-6-4z',
 'track'=>'M16 16l5 5M18 10a8 8 0 1 1-16 0 8 8 0 1 1 16 0',
 'login'=>'M4 20a8 7 0 0116 0M16 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0',
 'how'=>'M4 5h16M4 12h16M4 19h16',
 'clock'=>'M12 7v5l3 2M21 12a9 9 0 1 1-18 0 9 9 0 1 1 18 0',
 'scan'=>'M2 8V3h5m10 0h5v5M2 16v5h5m10 0h5v-5M7 7v10M11 7v10M14 7v10M17 7v10'
 ];
 return '<svg aria-hidden="true" width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" stroke-linecap="round"><path d="'.$paths[$name].'"/></svg>';
}
$logo='<a class="brand" href="./"><svg viewBox="0 0 42 36" width="38" height="34" fill="#ff6126"><path d="M1 12 21 1l20 11v8L21 9 1 20zM1 24l20-11 20 11v8L21 21 1 32zM13 31l8-5 8 5-8 5z"/></svg>Склад ФБС</a>';
$nav=['home'=>'Обзор','orders'=>$admin?'Сборка':'Мои заказы'];
if(!$admin)$nav+=['new'=>'Новый заказ','stock'=>'Товары'];
$nav+=['track'=>'Отслеживание','cameras'=>'Камеры','how'=>'Как это работает'];
$feeds=['C0450701'=>'Лакалайва · трасса 3','C0453401'=>'Аласъярви · трасса 12','C0454701'=>'Линнайнмаа · трасса 9','C0454801'=>'Лиелахти · дорога 65'];
?>
<!doctype html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=$page==='home'?'Обзор':$titles[$page]?> — Склад ФБС</title><link rel="stylesheet" href="style.css"><script defer src="app.js"></script></head>
<body><aside><?=$logo?><nav aria-label="Разделы сайта">
<?php foreach($nav as $key=>$name):?>
<a <?=$key===$page?'aria-current="page"':''?> href="<?=in_array($key,['track','how'])?'./#'.$key:($key==='home'?'./':'?page='.$key)?>"><?=icon($key)?><?=$name?></a><?php endforeach;?>
</nav>
<div class="account"><?php if($me):?><strong><?=h($me['name'])?></strong><small><?=$admin?'Сотрудник склада':'Продавец'?></small>
<form method="post" action="actions.php"><?=$token?><button name="action" value="logout">Выйти</button></form>
<?php else:?><a class="outline" href="?page=login"><?=icon('login')?> Войти в кабинет</a><?php endif;?></div></aside>
<div class="shell"><header class="bar"><button id="menu" aria-label="Меню" aria-expanded="false"><?=icon('how')?></button><?=$logo?><strong><?=$page==='home'?'Обзор':$titles[$page]?></strong>
<div class="time"><?=icon('clock')?><span id="time"></span></div>
<a class="user" aria-label="Личный кабинет" href="?page=<?=$me?'orders':'login'?>"><?=icon('login')?><span><?=$me?h($me['login']):'Войти'?></span></a></header>
<main><?php if(isset($_SESSION['note'])):?><div class="note" role="status"><?=h($_SESSION['note'])?></div><?php unset($_SESSION['note']);endif;
if($page==='home'):?>
<section class="hero"><div class="intro">
<div class="eyebrow">Логистика для маркетплейсов</div>
<h1>Управление<br>отгрузками</h1>
<p>Контролируйте остатки и следите за заказами от сборки до передачи на маркетплейс.</p>
<a class="btn" href="?page=<?=$me?($admin?'orders':'new'):'register'?>"><?=$me?($admin?'Открыть задания':'Создать заказ'):'Начать работу'?> <b>↗</b></a>
</div><img src="assets/loader.svg" alt="Вилочный погрузчик с грузом у складских стеллажей"></section>
<section class="panel" id="track"><div class="bar"><h2><?=icon('scan')?>Где мой заказ?</h2>
<form id="search"><input aria-label="Код отслеживания" name="code" placeholder="Введите 16-значный код" maxlength="16" minlength="16" required><button><?=icon('track')?> Проверить</button></form></div><div role="status" id="result"></div></section>
<?php endif;if(in_array($page,['cameras','home'])):$compact=$page==='home';?>
<section class="cameras">
<div class="bar"><h2>Дорожные камеры</h2><?php if($compact):?><a class="sub" href="?page=cameras">Все камеры →</a><?php else:?><button id="refresh">Обновить ↻</button><?php endif;?></div>
<p>Тампере, Финляндия · <?= $compact?'Время снимков по Москве':'Публичные снимки дорог обновляются примерно раз в 10 минут. Время указано по Москве.'?></p>
<?php if(!$compact):?><div class="switch"><button data-layout="grid" aria-pressed="true">Сетка</button><button data-layout="list" aria-pressed="false">Крупно</button></div><?php endif;?>
<div class="feeds <?=$compact?'compact':''?>">
<?php $n=0;foreach($feeds as $preset=>$place):$n++;if($compact && $n>3)break;?>
<figure data-preset="<?=$preset?>"><a target="_blank" rel="noreferrer" href="https://weathercam.digitraffic.fi/<?=$preset?>.jpg" aria-label="Открыть снимок · <?=$place?>"><span>Загрузка кадра…</span></a>
<figcaption><h3><?=$place?></h3><small aria-live="polite">Запрос времени съёмки…</small></figcaption><span class="num">CAM 0<?=$n?></span></figure>
<?php endforeach;?></div>
<p class="source">Снимки и данные — <a href="https://www.digitraffic.fi/en/road-traffic/">Fintraffic / Digitraffic</a> · <a href="https://creativecommons.org/licenses/by/4.0/">CC BY 4.0</a></p>
</section>
<?php if($compact):?>
<section id="how"><h2>Как это работает</h2>
<?php foreach([['Добавьте товары','Откройте «Товары», укажите артикул, название и остаток. Для тренировки в кабинете уже есть три позиции.'],['Передайте заказ на склад','В разделе «Новый заказ» выберите площадку, укажите номер и дату отгрузки. Введите количество нужных товаров.'],['Проверьте статус','Код из «Моих заказов» подходит для поиска на главной. До начала сборки заказ можно отменить в кабинете.'],['Оцените работу склада','После отгрузки откройте заказ в кабинете, поставьте оценку и напишите отзыв.']] as $j=>$item):?><details><summary><small>0<?=$j+1?></small><?=$item[0]?></summary><p><?=$item[1]?></p></details><?php endforeach;?></section>
<?php endif;?>
<?php elseif(!$me):$reg=$page==='register';?>
<section class="auth"><form action="actions.php" method="post" class="panel stack"><?=$token?>
<h2><?=$titles[$page]?></h2><input name="action" value="<?=$page?>" type="hidden">
<?php if($reg):?><label>Имя и фамилия<input required name="name" autocomplete="name" maxlength="100"></label>
<label>Телефон<input type="tel" name="phone" placeholder="+7 (999) 123-45-67" required></label>
<label>Почта<input type="email" name="email" maxlength="120" required></label><?php endif;?>
<label>Логин<input name="login" required maxlength="40" placeholder="<?=$reg?'От 4 латинских букв или цифр':'Ваш логин'?>"></label>
<label>Пароль<input type="password" name="password" required minlength="8" placeholder="От 8 символов"></label>
<button class="btn"><?=$reg?'Зарегистрироваться':'Войти'?> →</button>
<a class="sub" href="?page=<?=$reg?'login':'register'?>"><?=$reg?'Уже есть аккаунт? Войти':'Создать аккаунт продавца'?></a></form></section>
<?php else:require __DIR__.'/cabinet.php';endif;?></main>
</div></body></html>
