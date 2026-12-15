(function(){
const sample = document.querySelector('#sn-public-course-video');
for (const marker of document.querySelectorAll('[data-sn-seek]')) {
    if (!sample) {
        marker.disabled = true;
        continue;
    }
    marker.addEventListener('click', () => {
        sample.currentTime = Number(marker.dataset.snSeek);
    });
}

const reviews = document.querySelector('#sn-course-review-panel');
if (reviews) {
    const openLinkedReview = () => {
        if (!/^#(?:sn-course-review-panel|reviews|respond|comment-\d+)$/.test(location.hash)) return;
        reviews.open = true;
        document.getElementById(location.hash.slice(1))?.scrollIntoView();
    };
    addEventListener('hashchange', openLinkedReview);
    openLinkedReview();
}
for (const reader of document.querySelectorAll('[data-sn-lesson-spread]')) {
    const pages = [...reader.querySelectorAll('.sn-lesson-pages img')];
    const prev = reader.querySelector('[data-reader-prev]'), next = reader.querySelector('[data-reader-next]');
    const count = reader.querySelector('[data-reader-count]'), area=reader.querySelector('.sn-lesson-pages');
    if (!pages.length || !prev || !next || !count || !area) continue;
    const bigger=reader.querySelector('[data-reader-larger]'), smaller=reader.querySelector('[data-reader-smaller]');
    const bookmark=reader.querySelector('[data-reader-bookmark]'), full=reader.querySelector('[data-reader-full]');
    const key='spinach-reader-bookmark-'+reader.dataset.snReaderKey;
    let index=0, zoom=1, saved=-1;
    try { const v=localStorage.getItem(key); if(v!==null && Number.isInteger(Number(v)) && Number(v)>=0 && Number(v)<pages.length) saved=index=Math.floor(Number(v)/2)*2; } catch {}
    function render() {
        pages.forEach((p,i)=>{p.hidden=i<index||i>index+1;});
        prev.disabled=index===0; next.disabled=index+2>=pages.length;
        count.textContent=(index+1).toLocaleString('fa-IR')+' تا '+Math.min(index+2,pages.length).toLocaleString('fa-IR')+' از '+pages.length.toLocaleString('fa-IR');
        area.style.setProperty('--sn-reader-zoom',String(zoom));
        if(bigger) bigger.disabled=zoom>=2; if(smaller) smaller.disabled=zoom<=1;
        if(bookmark) bookmark.setAttribute('aria-pressed',String(saved===index));
    }
    prev.addEventListener('click',()=>{index=Math.max(0,index-2);render()});
    next.addEventListener('click',()=>{if(index+2<pages.length)index+=2;render()});
    bigger?.addEventListener('click',()=>{zoom=Math.min(2,zoom+.25);render()});
    smaller?.addEventListener('click',()=>{zoom=Math.max(1,zoom-.25);render()});
    bookmark?.addEventListener('click',()=>{try{if(saved===index){localStorage.removeItem(key);saved=-1;}else{localStorage.setItem(key,String(index));saved=index;}}catch{}render()});
    if(full){full.disabled=!reader.requestFullscreen;full.addEventListener('click',async()=>{try{if(document.fullscreenElement===reader)await document.exitFullscreen();else await reader.requestFullscreen();}catch{}});}
    render();
}
const checklist=document.querySelector('#sn-course-check');
if(checklist){const boxes=[...checklist.querySelectorAll('input[type="checkbox"]')],bar=checklist.querySelector('progress'),label=checklist.querySelector('[data-sn-check-count]');checklist.addEventListener('change',()=>{const n=boxes.filter(x=>x.checked).length;if(bar)bar.value=n;if(label)label.textContent=n.toLocaleString('fa-IR')+' از '+boxes.length.toLocaleString('fa-IR')+' کار انجام شده';});}
const lessonSearch=document.querySelector('[data-sn-lesson-search]');
if(lessonSearch){const chapters=[...document.querySelectorAll('.sn-learning-design-five .sn-learning-chapters details')],initial=new Map(chapters.map(c=>[c,c.open]));lessonSearch.addEventListener('input',()=>{const q=lessonSearch.value.trim().toLocaleLowerCase('fa');for(const chapter of chapters){const title=chapter.querySelector('summary')?.textContent.toLocaleLowerCase('fa')||'',items=[...chapter.querySelectorAll('.sn-course-lesson-link')];items.forEach(a=>a.hidden=!!q&&!title.includes(q)&&!a.textContent.toLocaleLowerCase('fa').includes(q));chapter.hidden=!!q&&items.every(a=>a.hidden);if(q&&!chapter.hidden)chapter.open=true;if(!q)chapter.open=initial.get(chapter);}});}
// Accessible links progressively enhance the introduction and syllabus sections.
for (const nav of document.querySelectorAll('[data-sn-course-tabs]')) {
 const area=nav.closest('.sn-course-main'); if (!area) continue;
 const panels=[...area.querySelectorAll('[data-sn-course-tab-panel]')];
 const links=[...nav.querySelectorAll('a[href^="#"]')];
 function show(hash) {
  const target=hash==='#sn-detail-sample'?'#sn-detail-lessons':hash;
  const match=panels.find(p=>'#'+p.id===target);
  if (!match) {if(hash==='#sn-course-review-panel'&&reviews)reviews.open=true; if(!panels.some(p=>!p.hidden)) panels[0].hidden=false;return;}
  panels.forEach(p=>p.hidden=p!==match);
  links.forEach(a=>a.setAttribute('aria-current',String(a.getAttribute('href')===hash)));
 }
 show(location.hash || '#sn-detail-intro');
 addEventListener('hashchange',()=>show(location.hash || '#sn-detail-intro'));
 document.querySelector('.sn-course-design-three')?.addEventListener('click',e=>{
  const a=e.target.closest('a[href^="#"]'); if(a) show(a.getAttribute('href'));
 });
}

})();
