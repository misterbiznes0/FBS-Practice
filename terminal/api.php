<?php
define('JSON_API',true);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
require __DIR__.'/core.php';
try{
 if($_SERVER['REQUEST_METHOD']==='POST')csrf();
 switch($_SERVER['REQUEST_METHOD'].' '.input('action')){
 case 'GET stock':
  requireSeller();
  $result=['products'=>query('SELECT id,sku,title,stock FROM products WHERE user_id=? ORDER BY id',[$me['id']])->fetchAll(),
           'markets'=>query('SELECT * FROM markets ORDER BY id')->fetchAll()];break;
 case 'GET track':
  $result=query('SELECT s.title status,m.title market,o.due_date FROM orders o JOIN statuses s ON s.id=o.status_id JOIN markets m ON m.id=o.market_id WHERE o.code=?',[input('code')])->fetch();
  checkThat($result,'Заказ не найден. Проверьте код из кабинета.',404);break;
 case 'POST order':$result=createOrder();http_response_code(201);break;
 case 'POST status':$result=changeStatus();break;
 default:throw new DomainException('Неизвестный запрос.',404);
 }
}catch(Throwable $e){
 if($db->inTransaction())$db->rollBack();
 $known=$e instanceof DomainException;$duplicate=$e->getCode()=='23000';
 http_response_code($known?$e->getCode():($duplicate?409:500));
 $result=['error'=>$known?$e->getMessage():($duplicate?'Этот номер заказа уже занят.':'Ошибка сервера. Попробуйте ещё раз.')];
}
echo json_encode($result,JSON_UNESCAPED_UNICODE);
