const asset=new URL(".",document.currentScript.src).href;const $=s=>document.querySelector(s),fa=x=>String(x).replace(/\d/g,n=>'۰۱۲۳۴۵۶۷۸۹'[n]),num=x=>x.replace(/[۰-۹٠-٩]/g,n=>n.charCodeAt(0)&15)
const dep=['دندانپزشکی','کلینیک زیبایی','داروخانه'],services=[['معاینه دندان','جرم‌گیری','مشاوره ایمپلنت'],['مشاوره پوست','پاکسازی پوست','مشاوره لیزر'],['مشاوره دارویی','بررسی نسخه','راهنمای مصرف دارو']]
const paths=['M31 14C11 3 4 21 13 37Q15 54 22 56C28 56 24 37 32 37S36 56 42 56Q49 54 51 37C61 15 49 4 31 14L39 18','M13 54Q25 47 20 36C5 4 45 3 43 23L50 33L44 35Q45 47 35 45L32 55M31 26Q35 29 39 26M50 5L52 11L58 13L52 15L50 21L48 15L42 13L48 11Z','M12 35L35 12A12 12 0 0 1 52 29L29 52A12 12 0 0 1 12 35ZM23 24L40 41M37 18L43 18M15 42Q15 48 21 48','M10 14H54V55H10ZM21 8V19M43 8V19M10 27H54M22 39H27M36 39H41']
const icon=i=>`<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="${i==3?4:2}"><path d="${paths[i]}"/></svg>`
const brand=`<a class="brand" href="#home"><svg viewBox="0 0 50 76" fill="none" stroke="#ad7a39" stroke-width="4"><path d="M3 71V46Q3 31 17 35C50 29 11 66 39 73M10 31V24Q10 17 20 17M20 31V14Q20 5 37 3V19L47 30L44 34Q49 44 41 46Q34 46 32 54M10 71V58Q10 48 20 49"/><circle cx="21" cy="61" r="5" fill="#ebd4b2" stroke-width="1"/></svg><div>عمارت مروارید<span>EMARAT MORVARID</span></div></a>`
const link=(u,t,c='')=>`<a href="#${u}" class="${c}">${t}</a>`,btn=(t,a,c='',off=false)=>`<button class="${c}" onclick="${a}" ${off?'disabled':''}>${t}</button>`,book=link('book',icon(3)+' رزرو نوبت','btn solid')
const cards=`<section id="departments"><h2>دپارتمان‌های <em>عمارت</em></h2><div class="grid">${dep.map((n,i)=>link('dep'+i,`<div class="row"><div class="actions">${icon(i)}<b>${n}</b></div><span class="arrow">←</span></div><p>${services[i].join('، ')}</p>`,'card')).join('')}</div></section>`
const home=`<div class="hero"><div class="wrap"><div class="copy"><div class="tag">مجموعه پزشکی و زیبایی عمارت مروارید</div><h1>سلامت و زیبایی،<br><em>زیر یک سقف</em></h1><p>برای خدمات دندانپزشکی، زیبایی و مشاوره دارویی، زمان مناسب خود را بدون ثبت‌نام انتخاب کنید.</p><div class="actions">${link('book','رزرو آنلاین نوبت　←','btn solid')}${link('departments','مشاهده خدمات　↓')}</div></div></div><div class="photo"></div></div>${cards}`
let d=0,s=0,y=0,t=-1,step=0,nameVal='',phone='',filter=-1,closed=new Set()
const times=['09:00','10:00','11:30','12:30','15:00','16:30','17:30','19:00']
const days=[]
for(let i=1;days.length<6;i++){let a=new Date();a.setDate(a.getDate()+i);let f=o=>a.toLocaleDateString('fa-IR',o);if(f({weekday:'long'})!='جمعه')days.push(f({weekday:'long'})+' '+f({month:'long',day:'numeric'}))}
let rows=dep.map((_,i)=>({d:i,s:0,y:0,t:i+1,n:['سارا احمدی','رضا ملکی','ندا بهاری'][i],p:'0900000000'+i,status:0}))
const panel=(title,body)=>`<section class="panel"><h2>${title}</h2>${body}</section>`
function start(i,j){d=i;s=j;y=step=0;t=-1;location.hash='book'}
const detail=i=>panel(dep[i],`<div class="card">${icon(i)}<h3>${['از معاینه تا برنامه‌ریزی درمان دندان‌ها','انتخاب مراقبت مناسب برای پوست شما','گفت‌وگوی حضوری با داروساز'][i]}</h3>${services[i].map((x,j)=>`<div class="row line">${x}${btn('انتخاب زمان ←','start('+i+','+j+')')}</div>`).join('')}</div><p>${link('departments','→ همه دپارتمان‌ها')}</p>`)
function busy(i){return rows.some(r=>r.d==d&&r.y==y&&r.t==i&&r.status!=2)}
const key=i=>[d,y,i].join('-')
function choices(arr,val,act,disable=()=>false){return '<div class="choices">'+arr.map((x,i)=>btn(x,act.replace('%',i)+';render()',val==i?'on':'',disable(i))).join('')+'</div>'}
const schedule=admin=>choices(dep,d,'d=%;s=0;t=-1')+(admin?'':`<label>خدمت<select onchange="s=+this.value">${services[d].map((x,i)=>`<option value="${i}" ${i==s?'selected':''}>${x}</option>`).join('')}</select></label>`)+'روز مراجعه'+choices(days.map(x=>x.replace(' ','<br>')),y,'y=%;t=-1')+(admin?'برای بستن یا باز کردن هر ساعت روی آن بزنید.':'ساعت مراجعه')+choices(times.map((x,i)=>fa(x)+(admin?busy(i)?' • رزرو':closed.has(key(i))?' • بسته':' • آزاد':'')),t,admin?'toggle(%)':'t=%',i=>busy(i)||(!admin&&closed.has(key(i))))
function toggle(i){closed.has(key(i))?closed.delete(key(i)):closed.add(key(i))}
function go(i){step=i;render();scrollTo(0,0)}
function contact(){
nameVal=$('#person').value.trim();phone=num($('#phone').value.trim())
if(nameVal.length<3||!/^09\d{9}$/.test(phone))return $('.error').textContent='نام کامل و شماره همراه ۱۱ رقمی با پیش‌شماره ۰۹ وارد کنید.'
go(2)}
function verify(){
if(num($('#code').value.trim())!='1234')return $('.error').textContent='کد درست نیست. دوباره تلاش کنید.'
rows.push({d,s,y,t,n:nameVal,p:phone,status:0});go(3)}
function booking(){
let summary=`<p>${dep[d]} / ${services[d][s]}　·　${days[y]} ساعت ${fa(times[t])}</p>`
return panel(step==3?'نوبت آزمایشی ثبت شد ✓':'رزرو آنلاین نوبت',`<div class="row steps">${['خدمت و زمان','مشخصات','تأیید موبایل','رسید'].map((x,i)=>i==step?'<b>'+x+'</b>':x).join('')}</div><article>`+[
schedule(false)+btn('ادامه و تکمیل مشخصات ←','go(1)','solid',t<0),
summary+'<label>نام و نام خانوادگی<input id="person" maxlength="60"></label><label>شماره همراه<input id="phone" dir="ltr" inputmode="tel" placeholder="09xxxxxxxxx"></label><small>برای تست از اطلاعات فرضی استفاده کنید.</small><p class="error"></p>'+btn('دریافت کد تأیید','contact()','solid'),
summary+`شماره همراه　${fa(phone)}<p>در این پیش‌نمایش پیامک ارسال نمی‌شود. کد آزمایشی ۱۲۳۴ است.</p><input aria-label="کد تأیید" id="code" inputmode="numeric" maxlength="4" dir="ltr"><p class="error"></p>`+btn('تأیید و ثبت نوبت','verify()','solid'),
summary+'<h3>کد پیگیری '+fa(1000+rows.length)+'</h3><p>نوبت را در پنل پذیرش همین صفحه می‌توانید ببینید.</p>'+link('home','بازگشت به خانه','btn solid')
][step]+(step==1||step==2?'<p>'+btn('→ ویرایش مرحله قبل','go(step-1)')+'</p>':'')+'</article>')}

function staff(admin){
let list=rows.filter(r=>filter<0||filter==r.d).reverse()
return panel(admin?'مدیر کل | مدیریت زمان‌ها':'پذیرش | نوبت‌های مراجعان','<small>محیط نمایشی • تغییرات تا بازخوانی صفحه باقی می‌مانند.</small>'+(admin?`<article>${schedule(true)}</article>`:choices(['همه',...dep],filter+1,'filter=%-1'))+`<article><h3>${fa(list.length)} نوبت</h3>${list.map(r=>`<div class="row line"><div><strong class="person"></strong> · ${fa(r.p)}<br>${services[r.d][r.s]} · ${days[r.y]} · ${fa(times[r.t])}<br><small>کد ${fa(1001+rows.indexOf(r))} / ${['در انتظار مراجعه','پذیرش شد','لغو شد'][r.status]}</small></div>${!r.status&&!admin?'<div class="actions">'+btn('پذیرش','rows['+rows.indexOf(r)+'].status=1;render()','solid')+btn('لغو نوبت','rows['+rows.indexOf(r)+'].status=2;render()')+'</div>':''}</div>`).join('')}</article>`)}
function render(){
let u=location.hash.slice(1)||'home'
$('header').innerHTML=brand+'<nav>'+['home','departments','about','contact'].map((x,i)=>link(x,['خانه','دپارتمان‌ها','درباره عمارت','تماس با ما'][i],u==x?'on':'')).join('')+'</nav>'+book
$('footer').innerHTML=brand+'<div class="actions">پیش‌نمایش پنل‌ها '+link('desk','پذیرش')+link('admin','مدیر کل')+'</div>'
$('main').innerHTML=u=='book'?booking():u=='desk'||u=='admin'?staff(u=='admin'):/^dep[012]$/.test(u)?detail(+u[3]):u=='about'?panel('درباره عمارت مروارید',`<img class="banner" src="@{asset}hall.png" alt="طرح مفهومی پذیرش"><p>در عمارت مروارید می‌توانید برای معاینه دندان، مراقبت از پوست یا گفت‌وگو با داروساز وقت بگیرید. هر بخش برنامه جداگانه دارد و برای رزرو به ساخت حساب کاربری نیازی نیست.</p>`+book):u=='contact'?panel('تماس با عمارت','<article>تلفن پذیرش (نمونه)<h2 dir="ltr" style="text-align:right">۰۲۱ ـ ۰۰۰۰ ۰۰۰۰</h2>ساعات نمونه پاسخ‌گویی<p>شنبه تا پنجشنبه، ۹ تا ۲۰</p>نشانی<p>نشانی دقیق عمارت در نسخه نهایی درج می‌شود.</p>'+book+'</article>'):home
if($('#person')){$('#person').value=nameVal;$('#phone').value=phone}
let list=rows.filter(r=>filter<0||filter==r.d).reverse()
document.querySelectorAll('.person').forEach((el,i)=>el.textContent=list[i].n)
}
function route(){if(location.hash!='#book'){step=0;t=-1;phone=nameVal=''}filter=-1;render();if(location.hash=='#departments')$('#departments').scrollIntoView();else scrollTo(0,0)}
window.onhashchange=route;route()
