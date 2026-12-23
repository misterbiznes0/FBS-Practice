<?php
date_default_timezone_set('Europe/Moscow');
session_name('TERMINALSID');
session_start(['cookie_httponly'=>true,'cookie_samesite'=>'Lax','use_strict_mode'=>true]);
$_SESSION['csrf'] ??= bin2hex(random_bytes(24));
$me=$_SESSION['user']??null;
$admin=($me['role_id']??0)==1;
$config=require __DIR__.'/config.php';
try {
 $db=new PDO($config['dsn'],$config['user'],$config['password'],[
 PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
 PDO::ATTR_EMULATE_PREPARES=>false]);
} catch(PDOException $e){
 http_response_code(503);
 if(defined('JSON_API')) exit(json_encode(['error'=>'База данных недоступна.']));
 exit('Нет подключения к базе. Запустите MySQL, импортируйте terminal.sql и проверьте config.php.');
}
function query($sql,$args=[]){
 global $db;
 $q=$db->prepare($sql);
 $q->execute($args);
 return $q;
}
function checkThat($condition,$message,$code=422){
 if(!$condition) throw new DomainException($message,$code);
}
function input($key){
 $v=$_POST[$key]??$_GET[$key]??'';
 return is_string($v)?trim($v):'';
}
function h($value){return htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');}
function csrf(){
 checkThat(is_string($_POST['csrf']??null) && hash_equals($_SESSION['csrf'],$_POST['csrf']),'Обновите страницу и повторите действие.',403);
}
function requireSeller(){
 global $me,$admin;
 checkThat($me && !$admin,'Войдите как продавец.',403);
}
function number($v){
 checkThat(is_scalar($v) && preg_match('/^[1-9][0-9]{0,5}$/D',(string)$v),'Укажите целое количество от 1 до 999999.');
 return (int)$v;
}
function identifier($value){
 checkThat(preg_match('/^[\pL\d_.\/-]{1,50}$/uD',$value),'В номере и артикуле допустимы буквы, цифры и знаки . / _ -');
 return $value;
}
function createOrder(){
 global $db,$me;
 requireSeller();
 $market=(int)input('market'); $date=input('date');$ref=identifier(input('reference'));
 checkThat(query('SELECT id FROM markets WHERE id=?',[$market])->fetch(),'Выберите маркетплейс.');
 checkThat(preg_match('/^\d{4}-\d{2}-\d{2}$/D',$date) && date('Y-m-d',strtotime($date)?:0)===$date && $date>=date('Y-m-d') && $date<=date('Y-m-d',strtotime('+30 days')),'Выберите дату в ближайшие 30 дней.');
 $lines=$_POST['qty']??[];
 checkThat(is_array($lines),'Проверьте состав заказа.');
 $items=[];
 foreach($lines as $id=>$v){
  if($v==='' || $v==='0')continue;
  checkThat(is_int($id) && $id>0,'Неверный товар.');
  $items[$id]=number($v);
 }
 checkThat(count($items)>0,'Укажите количество хотя бы для одного товара.');
 ksort($items);
 $code=strtoupper(bin2hex(random_bytes(8)));
 $db->beginTransaction();
 query('INSERT INTO orders(user_id,market_id,reference,code,due_date) VALUES(?,?,?,?,?)',[$me['id'],$market,$ref,$code,$date]);
 $order=(int)$db->lastInsertId();
 foreach($items as $id=>$qty){
  $q=query('UPDATE products SET stock=stock-? WHERE id=? AND user_id=? AND stock>=?',[$qty,$id,$me['id'],$qty]);
  checkThat($q->rowCount()>0,'Недостаточно товара. Обновите остатки.',409);
  query('INSERT INTO items VALUES(?,?,?)',[$order,$id,$qty]);
 }
 $db->commit();
 return ['id'=>$order,'code'=>$code];
}
function changeStatus(){
 global $db,$me,$admin;
 checkThat($me,'Войдите в систему.',401);
 $id=(int)input('id');$new=(int)input('status');
 $db->beginTransaction();
 $o=query('SELECT * FROM orders WHERE id=? FOR UPDATE',[$id])->fetch();
 checkThat($o && ($admin || $o['user_id']==$me['id']),'Нет доступа.',403);
 $allowed=$admin?([1=>[2,5],2=>[3,5],3=>[4,5]][$o['status_id']]??[]):($o['status_id']==1?[5]:[]);
 checkThat(in_array($new,$allowed,true),'Статус уже изменился или переход недоступен.',409);
 if($new===5){
  foreach(query('SELECT * FROM items WHERE order_id=? ORDER BY product_id',[$id]) as $line)
   query('UPDATE products SET stock=stock+? WHERE id=?',[$line['qty'],$line['product_id']]);
 }
 query('UPDATE orders SET status_id=? WHERE id=?',[$new,$id]);
 $db->commit();
 return ['status'=>$new];
}


