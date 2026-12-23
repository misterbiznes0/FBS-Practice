<?php if(empty($me))exit;?>
<div class="wrap block"><div class="tag"><i></i><?=h($me['name'])?> · <?=$admin?'Склад':'Продавец'?></div>
<div class="bar title"><h2><?=$titles[$page]?></h2><?php if(!$admin && $page!=='new'):?><a class="btn" href="?page=new">+ Новый заказ</a><?php endif;?></div>
<?php if($page==='stock'):?>
<form class="panel flex product" action="actions.php" method="post"><?=$token?>
<label>Артикул<input name="sku" maxlength="50" required></label><label>Название товара<input name="title" maxlength="100" required></label>
<label>Количество<input name="qty" type="number" min="1" max="999999" required></label><button name="action" value="product" class="btn">Добавить товар</button></form>
<?php foreach(query('SELECT * FROM products WHERE user_id=? ORDER BY id DESC',[$me['id']]) as $p):?>
<form method="post" action="actions.php" class="panel bar replenish"><?=$token?><input type="hidden" name="id" value="<?=$p['id']?>"><div><small><?=h($p['sku'])?></small><h3><?=h($p['title'])?></h3></div><strong><?=$p['stock']?> шт.</strong>
<div class="flex"><input type="number" name="qty" aria-label="Количество для пополнения" placeholder="Шт." min="1" max="999999" required><button name="action" value="restock">Пополнить</button></div></form>
<?php endforeach;elseif($page==='new'):?>
<form class="panel stack" id="order" method="post" action="api.php?action=order"><?=$token?>
<div class="flex fields"><label>Маркетплейс<select name="market" required></select></label>
<label>Номер заказа на площадке<input required maxlength="50" name="reference" placeholder="Например, OZ-1245"></label>
<label>Отгрузить до<input type="date" name="date" min="<?=date('Y-m-d')?>" max="<?=date('Y-m-d',strtotime('+30 days'))?>" value="<?=date('Y-m-d',strtotime('+1 day'))?>" required></label></div>
<div class="bar"><h3>Состав заказа</h3><a class="sub" href="?page=stock">Мои товары →</a></div>
<div id="items"></div><div role="status" id="msg"></div><div class="bar"><strong id="total">Всего 0 шт.</strong><button class="btn" disabled>Передать на сборку →</button></div></form>
<?php else:
$filter=(int)input('status');$q=input('q');
$args=[];$conditions=['1'];
if(!$admin){$conditions[]='o.user_id=?';$args[]=$me['id'];}
if($filter){$conditions[]='o.status_id=?';$args[]=$filter;}
if($q!==''){$conditions[]='(INSTR(o.reference,?) OR o.code=?)';array_push($args,$q,$q);}
$where=implode(' AND ',$conditions);
$count=query("SELECT COUNT(*) FROM orders o WHERE $where",$args)->fetchColumn();
$pages=max(1,(int)ceil($count/5));$n=min($pages,max(1,(int)input('n')));$offset=($n-1)*5;
$rows=query("SELECT o.*,m.title market,s.title status,u.name,u.phone,r.body,r.stars FROM orders o
JOIN users u ON u.id=o.user_id JOIN markets m ON m.id=o.market_id JOIN statuses s ON s.id=o.status_id LEFT JOIN reviews r ON r.order_id=o.id
WHERE $where ORDER BY o.id DESC LIMIT 5 OFFSET $offset",$args)->fetchAll();
?>
<form class="flex filters"><input type="hidden" name="page" value="orders"><input name="q" value="<?=h($q)?>" placeholder="Номер заказа или код" aria-label="Поиск"><select name="status" aria-label="Статус"><option value="">Все статусы</option>
<?php foreach(query('SELECT * FROM statuses') as $s):?><option value="<?=$s['id']?>" <?=$filter==$s['id']?'selected':''?>><?=$s['title']?></option><?php endforeach;?></select><button>Найти</button><a href="?page=orders">Сбросить</a></form>
<?php if(!$count):?><div class="panel"><h3>Заказов не найдено</h3><p><?=$admin?'Здесь появятся задания продавцов.':'Создайте первый заказ или измените фильтры. Для знакомства с кабинетом мы добавили три учебных товара.'?></p></div><?php endif;?>
<?php foreach($rows as $o):$st=(int)$o['status_id'];$id=$o['id'];?>
<article class="panel"><div class="bar"><h3><?=h($o['market'].' · '.$o['reference'])?></h3><span class="badge s<?=$st?>"><?=$o['status']?></span></div>
<p>Отгрузить до <?=date('d.m.Y',strtotime($o['due_date']))?> · Код <strong><?=h($o['code'])?></strong></p>
<?php if($admin):?><p><?=h($o['name'].' · '.$o['phone'])?></p><?php endif;?>
<?php foreach(query('SELECT p.title,p.sku,i.qty FROM items i JOIN products p ON p.id=i.product_id WHERE i.order_id=?',[$id]) as $line):?>
<div class="bar line"><span><?=h($line['sku'].' · '.$line['title'])?></span><strong><?=$line['qty']?> шт.</strong></div><?php endforeach;?>
<?php if($st<=3 && ($admin || $st===1)):?>
<form class="flex transition" method="post" action="api.php?action=status"><?=$token?><input name="id" type="hidden" value="<?=$id?>">
<?php if($admin):?><button name="status" value="<?=$st+1?>" class="btn"><?= [1=>'Начать сборку',2=>'Упаковать',3=>'Отгрузить'][$st]?></button><?php endif;?>
<button name="status" value="5">Отменить заказ</button><span role="status"></span></form>
<?php elseif($st===4 && $o['stars']):?><p>Оценка <?=$o['stars']?> / 5 · <?=h($o['body'])?></p>
<?php elseif($st===4 && !$admin):?><form class="flex transitionReview" action="actions.php" method="post"><?=$token?><input type="hidden" name="id" value="<?=$id?>"><select aria-label="Оценка" name="stars"><?php foreach(range(5,1) as $v)echo "<option value='$v'>$v из 5</option>";?></select><input name="body" placeholder="Как прошла сборка?" required maxlength="600"><button name="action" value="review">Оставить отзыв</button></form><?php endif;?></article>
<?php endforeach;?>
<div class="flex"><?php for($i=1;$pages>1 && $i<=$pages;$i++):?><a class="<?=$i===$n?'btn':'outline'?>" href="?<?=h(http_build_query(['page'=>'orders','status'=>$filter,'q'=>$q,'n'=>$i]))?>"><?=$i?></a><?php endfor;?></div>
<?php endif;?></div>
