<?php
require __DIR__.'/core.php';
$act=input('action');$target=$me?'orders':($act==='register'?'register':'login');
try{
 csrf();
 if($act==='logout'){
  $_SESSION=[];session_destroy();header('Location: index.php');exit;
 }
 if(!$me && in_array($act,['register','login'])){
  $login=input('login');$pass=$_POST['password']??'';
  if($act==='register'){
   $name=input('name');$phone=preg_replace('/\D/','',input('phone'));$email=input('email');
   checkThat(preg_match('/^[a-zA-Z0-9_]{4,40}$/D',$login),'Логин должен содержать от 4 до 40 латинских букв, цифр или знаков _.');
   checkThat(preg_match('/^[\pL][\pL .-]{1,99}$/uD',$name),'Проверьте имя и фамилию.');
   checkThat(preg_match('/^[78]\d{10}$/D',$phone),'Введите телефон с кодом +7.');
   checkThat(filter_var($email,FILTER_VALIDATE_EMAIL) && strlen($email)<=120,'Проверьте почту.');
   checkThat(mb_strlen($pass)>=8 && strlen($pass)<=72,'Пароль должен содержать от 8 символов до 72 байт.');
   $db->beginTransaction();
   query('INSERT INTO users(login,name,phone,email,password_hash) VALUES(?,?,?,?,?)',[$login,$name,'+7'.substr($phone,1),$email,password_hash($pass,PASSWORD_DEFAULT)]);
   $uid=$db->lastInsertId();
   foreach([['BOX-01','Органайзер для стола',24],['MUG-02','Термокружка 450 мл',18],['BAG-03','Сумка-шопер',36]] as $line)
    query('INSERT INTO products(user_id,sku,title,stock) VALUES(?,?,?,?)',[$uid,...$line]);
   $db->commit();
  }
  $u=query('SELECT * FROM users WHERE login=?',[$login])->fetch();
  checkThat($u && password_verify($pass,$u['password_hash']),'Неверный логин или пароль.');
  unset($u['password_hash']);session_regenerate_id(true);
  $target=$u['role_id']==1?'orders':($_SESSION['next']??'orders');
  $_SESSION=['user'=>$u,'csrf'=>bin2hex(random_bytes(24))];
 }elseif($act==='product'){
  requireSeller();$target='stock';
  $sku=identifier(input('sku'));$title=input('title');$qty=number(input('qty'));
  checkThat($title!=='' && mb_strlen($title)<=100,'Укажите название до 100 символов.');
  query('INSERT INTO products(user_id,sku,title,stock) VALUES(?,?,?,?)',[$me['id'],$sku,$title,$qty]);
  $_SESSION['note']='Товар добавлен.';
 }elseif($act==='restock'){
  requireSeller();$target='stock';
  checkThat(query('UPDATE products SET stock=stock+? WHERE id=? AND user_id=?',[number(input('qty')),(int)input('id'),$me['id']])->rowCount(),'Товар не найден.');
  $_SESSION['note']='Остаток увеличен.';
 }elseif($act==='review'){
  requireSeller();$id=(int)input('id');$stars=(int)input('stars');$body=input('body');
  checkThat($body!=='' && mb_strlen($body)<=600 && $stars>=1 && $stars<=5,'Проверьте оценку и текст.');
  checkThat(query('INSERT INTO reviews SELECT id,?,? FROM orders WHERE user_id=? AND id=? AND status_id=4',[$stars,$body,$me['id'],$id])->rowCount(),'Отзыв доступен только после отгрузки.');
  $_SESSION['note']='Спасибо за отзыв!';
 }else throw new DomainException('Действие недоступно.');
}catch(Throwable $e){
 if($db->inTransaction())$db->rollBack();
 $_SESSION['note']=$e instanceof DomainException?$e->getMessage():($e->getCode()=='23000'?'Логин, почта, артикул или отзыв уже существуют.':'Действие не выполнено. Проверьте данные.');
}
header('Location: index.php?page='.$target);
