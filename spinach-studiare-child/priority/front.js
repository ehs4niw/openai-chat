(() => {
 const $ = (selector, root=document) => root.querySelector(selector);
 const all = (selector, root=document) => [...root.querySelectorAll(selector)];
 const nav=$('#sp-nav'), toggle=$('.nav-toggle');
 function menu(open) {
   nav.classList.toggle('open',open);
   toggle.setAttribute('aria-expanded',String(open));
 }
 toggle.onclick=()=>menu(!nav.classList.contains('open'));
 const filters=$('#sn-store-filters');
 function filter(visible) {
   if(!filters)return;
   filters.classList.toggle('shown',visible);
   $('.sn-filter-open').setAttribute('aria-expanded',String(visible));
   $(visible?'.sn-filter-close':'.sn-filter-open').focus();
 }
 document.addEventListener('keydown',e=>{if(e.key==='Escape'){menu(false);if(filters?.classList.contains('shown'))filter(false)}});
 if(filters){
   $('.sn-filter-open').onclick=()=>filter(true);
   $('.sn-filter-close').onclick=()=>filter(false);
 }
 all('[data-open]').forEach(button=>button.onclick=()=>{
   const dialog=document.getElementById(button.dataset.open);
   dialog?.showModal();
 });
 all('dialog').forEach(dialog=>{
   $('[data-close]',dialog).onclick=()=>dialog.close();
   dialog.addEventListener('close',()=>{
     $('video',dialog)?.pause();
     const frame=$('iframe',dialog);if(frame)frame.src=frame.src;
   });
 });
})();
(() => {
 const fav=document.querySelector('[data-favorite]');
 if(fav){
   const key='sp-saved-'+fav.dataset.favorite;
   try{fav.setAttribute('aria-pressed',String(!!localStorage.getItem(key)))}catch{}
   fav.onclick=()=>{
     try{
       if(localStorage.getItem(key))localStorage.removeItem(key);else localStorage.setItem(key,1);
       fav.setAttribute('aria-pressed',String(!!localStorage.getItem(key)));
     }catch{fav.disabled=true}
   };
   document.querySelector('[data-share]').onclick=async e=>{
     const link=location.href, button=e.currentTarget;
     try{
       if(navigator.share) await navigator.share({url:link,title:document.title});
       else {await navigator.clipboard.writeText(link); button.setAttribute('title','کپی شد');}
     }catch(err){if(err.name!=='AbortError')window.prompt('نشانی صفحه',link)}
   };
   if(location.hash.startsWith('#sn242-')||location.hash==='#sn-product-reviews')document.querySelector('#feedback').showModal();
 }
 document.querySelectorAll('[data-step]').forEach(button=>button.onclick=()=>{
   const field=button.parentNode.querySelector('input');
   field.stepUp(Number(button.dataset.step));
   field.dispatchEvent(new Event('change',{bubbles:true}));
 });
 document.querySelectorAll('[data-strip]').forEach(root=>{
   const cover=root.querySelector('.cover img'),reader=root.querySelector('dialog');
   const items=[...root.querySelectorAll('[data-select]')];
   let index=0;
   function select(i,open=false){
     index=(i+items.length)%items.length;
     const item=items[index];
     items.forEach(el=>el.setAttribute('aria-current',String(item===el)));
     if(cover){cover.removeAttribute('srcset');cover.src=item.dataset.select}
     if(reader){
       const img=reader.querySelector('img');img.src=item.dataset.select;img.alt=item.textContent.trim();
       if(open&&!reader.open)reader.showModal();
     }
     if(!reader?.open)item.scrollIntoView({block:'nearest',inline:'nearest'});
   }
   items.forEach((item,i)=>item.onclick=()=>select(i,true));
   root.querySelectorAll('[data-shift]').forEach(button=>{
     button.disabled=items.length<2;
     button.onclick=()=>select(index+Number(button.dataset.shift));
   });
   root.addEventListener('keydown',e=>{
     if(e.key==='ArrowLeft'||e.key==='ArrowRight'){
       e.preventDefault();select(index+(e.key==='ArrowLeft'?1:-1));
     }
   });
 });
})();
document.querySelectorAll('.chapters .expand').forEach(button=>button.onclick=()=>{
 button.parentNode.querySelectorAll('.lesson').forEach(row=>row.hidden=false);
 button.hidden=true;
});
document.querySelectorAll('.more [data-shift]').forEach(button=>button.onclick=()=>{
 const el=document.querySelector('.more .related');
 if(el.childElementCount) el.scrollBy({left:-Number(button.dataset.shift)*(el.firstElementChild.offsetWidth+20),behavior:'smooth'});
});
const requested=new URL(location.href).searchParams.get('sample');
if(requested) document.getElementById('watch-'+requested)?.showModal();
(() => {
 const search=document.querySelector('[data-sn-lesson-search]');
 if(!search)return;
 search.form.onsubmit=e=>{
   e.preventDefault();
   const lesson=document.querySelector('.sn-learning-chapters details:not([hidden]) a:not([hidden])');
   if(search.value && lesson)lesson.focus();else search.focus();
 };
 const video=document.querySelector('#sn-course-video video');
 if(video){
   video.addEventListener('playing',()=>video.classList.add('played'),{once:true});
   const parts=[...document.querySelectorAll('[data-sn-video-time]')];
   function update(){
     const progress=document.querySelector('[data-resume-progress]');
     if(progress && Number.isFinite(video.duration) && video.duration>0) progress.value=video.currentTime/video.duration;
     const active=parts.filter(el=>Number(el.dataset.snVideoTime)<=video.currentTime).pop();
     parts.forEach(el=>el.setAttribute('aria-current',String(active===el)));
   }
   video.addEventListener('timeupdate',update);update();
 }
 const controls=document.querySelector('.sn-lesson-spread-controls');
 if(controls){
   for(const action of ['prev','next']){
     const original=controls.querySelector('[data-reader-'+action+']');
     const button=document.createElement('button');
     button.type='button';button.className='turn '+action;
     button.setAttribute('aria-label',original.getAttribute('aria-label'));
     button.append(original.querySelector('svg').cloneNode(true));
     button.onclick=()=>original.click();
     button.disabled=original.disabled;
     new MutationObserver(()=>button.disabled=original.disabled).observe(original,{attributes:true,attributeFilter:['disabled']});
     controls.parentNode.append(button);
   }
 }
})();
