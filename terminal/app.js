const $=s=>document.querySelector(s);
const toggle=state=>{
 document.body.classList.toggle('open',state);
 $('#menu').setAttribute('aria-expanded',state);
};
$('#menu').onclick=()=>toggle(!document.body.classList.contains('open'));
$('nav').onclick=()=>toggle(false);
document.addEventListener('keydown',e=>{if(e.key==='Escape')toggle(false)});
$('main').addEventListener('click',()=>toggle(false));
const clock=()=>$('#time').textContent=new Date().toLocaleTimeString('ru-RU',{hour:'2-digit',minute:'2-digit',timeZone:'Europe/Moscow'})+' МСК';
clock();setInterval(clock,10000);
for(const button of document.querySelectorAll('[data-layout]')){
 button.onclick=()=>{
  $('.feeds').classList.toggle('list',button.dataset.layout==='list');
  for(const option of document.querySelectorAll('[data-layout]'))option.setAttribute('aria-pressed',option===button);
 };
}
async function api(action,body){
 const res=await fetch('api.php?action='+action,body?{method:'POST',body}:{});
 const data=await res.json();
 if(!res.ok)throw Error(data.error);
 return data;
}
if($('#search'))$('#search').onsubmit=async e=>{
 e.preventDefault();
 try{
 const d=await api('track&code='+encodeURIComponent(e.target.elements.code.value.trim()));
 $('#result').textContent=d.market+' · '+d.status+' · Отгрузить до '+d.due_date.split('-').reverse().join('.');
 }catch(err){$('#result').textContent=err.message}
};
async function loadStock(f){
 const {products,markets}=await api('stock');
 for(const m of markets)f.elements.market.add(new Option(m.title,m.id));
 for(const p of products){
 const row=document.createElement('label'),title=document.createElement('span'),count=document.createElement('input');
 row.className='bar line';
 title.textContent=p.sku+' · '+p.title+' (в наличии '+p.stock+' шт.)';
 Object.assign(count,{type:'number',min:0,max:p.stock,placeholder:'0',name:'qty['+p.id+']',disabled:!Number(p.stock)});
 row.append(title,count);$('#items').append(row);
 }
 f.oninput=()=>$('#total').textContent='Всего '+[...document.querySelectorAll('#items input')].reduce((n,x)=>n+Number(x.value),0)+' шт.';
 f.querySelector('button').disabled=false;
}
if($('#order'))loadStock($('#order')).catch(err=>$('#msg').textContent=err.message);
document.querySelectorAll('.transition,#order').forEach(f=>f.onsubmit=async e=>{
 e.preventDefault();
 const status=e.submitter?.value;
 if(status==='5'&&!confirm('Отменить заказ и вернуть товары на остаток?'))return;
 const data=new FormData(f);
 if(f.matches('#order')){
  for(const [key,value] of [...data]){
   if(key.startsWith('qty[') && (!value || value==='0'))data.delete(key);
  }
 }
 if(status)data.set('status',status);
 const buttons=f.querySelectorAll('button');buttons.forEach(b=>b.disabled=true);
 try{
 await api(f.matches('#order')?'order':'status',data);
 if(f.matches('#order')) location.href='?page=orders';else location.reload();
 }catch(err){f.querySelector('[role=status]').textContent=err.message;buttons.forEach(b=>b.disabled=false)}
});
const phone=$('[type=tel]');
if($('.feeds')){
 const refresh=$('#refresh')||document.createElement('button');
 const format=new Intl.DateTimeFormat('ru-RU',{timeZone:'Europe/Moscow',day:'2-digit',month:'2-digit',hour:'2-digit',minute:'2-digit'});
 async function camera(card){
  const id=card.dataset.preset,link=card.querySelector('a'),label=card.querySelector('small');
  const controller=new AbortController(),timer=setTimeout(()=>controller.abort(),10000);
  let time;
  try{
   const res=await fetch('https://tie.digitraffic.fi/api/weathercam/v1/stations/'+id.slice(0,6)+'/data',{signal:controller.signal,referrerPolicy:'no-referrer',cache:'no-cache'});
   if(res.ok){
    const data=await res.json();
    time=Date.parse(data.presets.find(p=>p.id===id)?.measuredTime);
   }
  }catch{}finally{clearTimeout(timer)}
  const image=new Image();
  image.alt=card.querySelector('h3').textContent;image.referrerPolicy='no-referrer';
  image.src='https://weathercam.digitraffic.fi/'+id+'.jpg?t='+(time||Math.floor(Date.now()/600000));
  try{
   await Promise.race([image.decode(),new Promise((_,reject)=>setTimeout(reject,15000))]);
   link.href=image.src;link.replaceChildren(image);
   const old=time && Date.now()-time>1800000;
   label.classList.toggle('warn',!time||!!old);
   label.textContent=time?(old?'Старый кадр · ':'Снято ')+format.format(time)+' МСК':'Время снимка недоступно';
  }catch{
   label.classList.add('warn');
   if(!link.querySelector('img')){link.textContent='Камера недоступна';label.textContent='Проверьте интернет и повторите запрос.'}
   else if(!label.textContent.startsWith('Нет обновления'))label.textContent='Нет обновления · '+label.textContent;
  }
 }
 let lastUpdate=0;
 async function update(){
  if(refresh.disabled||document.hidden)return;
  lastUpdate=Date.now();
  refresh.disabled=true;refresh.textContent='Обновляем…';
  try{await Promise.all([...document.querySelectorAll('[data-preset]')].map(camera))}
  finally{refresh.disabled=false;refresh.textContent='Обновить ↻'}
 }
 refresh.onclick=update;update();
 setInterval(update,600000);
 document.addEventListener('visibilitychange',()=>{if(!document.hidden&&Date.now()-lastUpdate>=600000)update()});
}
if(phone)phone.oninput=()=>{
 let n=phone.value.replace(/\D/g,'').replace(/^[78]/,'').slice(0,10);
 phone.value=n?'+7 ('+n.slice(0,3)+(n.length>3?') '+n.slice(3,6):'')+(n.length>6?'-'+n.slice(6,8):'')+(n.length>8?'-'+n.slice(8):''):phone.value?'+'+'7':'';
};

