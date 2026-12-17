(() => {
  const root = document.querySelector('.sn-class-wizard');
  if (!root) return;
  const form = root.querySelector('form');
  const stages = [...form.querySelectorAll('[data-stage]')];
  const steps = [...root.querySelectorAll('[data-class-step]')];
  const next = form.querySelector('[data-class-next]'), prev = form.querySelector('[data-class-prev]'), save = form.querySelector('[data-class-save]');
  const rows = form.querySelector('[data-schedule-rows]');
  const fmt = new Intl.NumberFormat('fa-IR');
  let stage=0, furthest=0;
  let previouslyHadRows = !!rows.querySelector(".sn-session-row");
  const rowList=()=>[...rows.querySelectorAll('.sn-session-row')];
  const boxes=()=>[...form.querySelectorAll('[name="students[]"]')];
  const selected=()=>boxes().filter(b=>b.checked);
  const minutes=t=>{const [h,m]=t.split(':').map(Number);return h*60+m;};
  const rowFields=r=>[...r.querySelectorAll('input')];
  function scheduleRefresh(){
    const ordered=[];
    rowList().forEach((r,i)=>{
      const [d,b,e]=rowFields(r); const diff=minutes(e.value)-minutes(b.value);
      r.querySelector('[data-session-number]').textContent=fmt.format(i+1);
      r.querySelector('[data-session-duration]').textContent=Number.isFinite(diff)&&diff>0?fmt.format(diff)+' دقیقه':'—';
      e.setCustomValidity(e.value&&b.value&&diff<=0?'ساعت پایان باید بعد از شروع باشد.':'');
      if(d.value&&b.value&&e.value&&diff>0)ordered.push([d.value,b.value,e.value,e]);
    });
    ordered.sort((a,b)=>(a[0]+a[1]).localeCompare(b[0]+b[1]));
    for(let i=1;i<ordered.length;i++)if(ordered[i][0]===ordered[i-1][0]&&ordered[i][1]<ordered[i-1][2])ordered[i][3].setCustomValidity('این جلسه با جلسه قبلی تداخل دارد.');
    form.querySelector('.sn-legacy-start').hidden=!!rowList().length;
    if(ordered.length)form.elements.start.value=ordered[0][0]+'T'+ordered[0][1];
    if(!rowList().length&&previouslyHadRows)form.elements.start.value="";
    previouslyHadRows=!!rowList().length;
    root.querySelector('[data-preview-sessions]').textContent=fmt.format(rowList().length);
    const startPreview=root.querySelectorAll(".sn-class-preview dd")[3];if(startPreview)startPreview.textContent=form.elements.start.value.replace("T"," ")||"تعیین نشده";
  }
  function appendRow(date='',begin='',end=''){
    const row=document.createElement('div');row.className='sn-session-row';
    row.innerHTML='<b data-session-number></b><input aria-label="تاریخ جلسه" type="date" name="session_date[]" required><input aria-label="ساعت شروع" type="time" name="session_begin[]" required><input aria-label="ساعت پایان" type="time" name="session_end[]" required><span data-session-duration></span><button type="button" class="sn-student-button" data-remove-session aria-label="حذف جلسه">×</button>';
    rowFields(row).forEach((el,i)=>el.value=[date,begin,end][i]);rows.append(row);return row;
  }
  form.querySelector('[data-add-session]').onclick=()=>{if(rowList().length>=100)return;appendRow();form.dispatchEvent(new Event('input',{bubbles:true}));};
  rows.addEventListener('click',e=>{const b=e.target.closest('[data-remove-session]');if(b){b.closest('.sn-session-row').remove();form.dispatchEvent(new Event('input',{bubbles:true}));}});
  form.querySelector('[data-generate-schedule]').onclick=()=>{
    const message=form.querySelector('[data-schedule-message]'), date=form.querySelector('[data-schedule-date]').value, begin=form.querySelector('[data-schedule-start]').value,end=form.querySelector('[data-schedule-end]').value;
    const n=Number(form.querySelector('[data-schedule-count]').value);const days=[...form.querySelectorAll('[data-schedule-day]:checked')].map(x=>Number(x.value));
    if(!date||!begin||!end||minutes(end)<=minutes(begin)||!days.length||!Number.isInteger(n)||n<1||n>40){message.textContent='تاریخ، ساعت شروع و پایان معتبر، روزهای هفته و تعداد ۱ تا ۴۰ جلسه را انتخاب کنید.';return;}
    if(rowList().length&&!confirm('برنامه فعلی جلسات جایگزین شود؟'))return;
    const d=new Date(date+'T12:00:00Z');if(!Number.isFinite(d.getTime()))return;
    rows.replaceChildren();let count=0;while(count<n){if(days.includes(d.getUTCDay())){appendRow(d.toISOString().slice(0,10),begin,end);count++;}d.setUTCDate(d.getUTCDate()+1);}
    message.textContent=fmt.format(count)+' جلسه ایجاد شد؛ هر ردیف قابل ویرایش است.';form.dispatchEvent(new Event('input',{bubbles:true}));
  };
  const search=form.querySelector('[data-oc-search]'), group=form.querySelector('[data-roster-group]');
  function filter(){let count=0;boxes().forEach(b=>{const label=b.closest('label');label.hidden=!label.dataset.studentSearch.toLocaleLowerCase('fa').includes(search.value.trim().toLocaleLowerCase('fa'))||!!(group.value&&b.dataset.group!==group.value);if(!label.hidden)count++;});form.querySelector('[data-roster-empty]').hidden=count>0;}
  search.addEventListener('input',filter);group.addEventListener('change',filter);
  form.querySelector('[data-roster-all]').onclick=()=>{boxes().filter(b=>!b.closest('label').hidden).forEach(b=>b.checked=true);form.dispatchEvent(new Event('input',{bubbles:true}));};
  form.querySelector('[data-roster-clear]').onclick=()=>{boxes().forEach(b=>b.checked=false);form.dispatchEvent(new Event('input',{bubbles:true}));};
  function refreshPicked(){
    const list=form.querySelector('[data-roster-selected]');list.replaceChildren();
    for(const b of selected()){const chip=document.createElement('button');chip.type='button';chip.className='sn-selected-chip';chip.textContent=b.closest('label').dataset.studentName+' ×';chip.setAttribute('aria-label','حذف '+b.closest('label').dataset.studentName);chip.onclick=()=>{b.checked=false;form.dispatchEvent(new Event('input',{bubbles:true}));};list.append(chip);}
    if(!list.children.length)list.textContent='هنوز کسی انتخاب نشده است.';
    const cap=form.elements.class_capacity;cap.setCustomValidity(Number(cap.value)>0&&selected().length>Number(cap.value)?'ظرفیت کمتر از تعداد دانش‌آموزان انتخابی است.':'');
    const summary=form.querySelector('[data-class-summary]');summary.replaceChildren();
    const entries=[['کلاس',form.elements.title.value],['استاد',form.elements.teacher.selectedOptions[0]?.textContent],['جلسات',fmt.format(rowList().length)],['دانش‌آموزان',fmt.format(selected().length)],['ظرفیت',Number(cap.value)?fmt.format(Number(cap.value)):'بدون محدودیت']];
    entries.forEach(([label,value])=>{const el=document.createElement('div');const k=document.createElement('small');k.textContent=label;const v=document.createElement('b');v.textContent=value||'—';el.append(k,v);summary.append(el);});
  }
  function refresh(){scheduleRefresh();refreshPicked();}
  form.addEventListener('input',refresh);form.addEventListener('change',refresh);
  function valid(i){const field=[...stages[i].querySelectorAll('input,select,textarea')].find(x=>!x.checkValidity());if(field){show(i);field.reportValidity();return false;}return true;}
  function show(i){stage=i;furthest=Math.max(furthest,i);stages.forEach((s,j)=>s.hidden=j!==i);steps.forEach((b,j)=>{b.setAttribute('aria-current',j===i?'step':'false');b.disabled=j>furthest;b.classList.toggle('is-complete',j<i);});prev.hidden=i===0;next.hidden=i===3;save.hidden=i!==3;}
  steps.forEach((b,i)=>b.onclick=()=>{if(i>stage){for(let j=stage;j<i;j++)if(!valid(j))return;}show(i);});
  next.onclick=()=>{refresh();if(valid(stage)&&stage<3){show(stage+1);root.scrollIntoView({block:'start',behavior:'instant'});}};
  prev.onclick=()=>{if(stage>0)show(stage-1);};
  // Native validation on hidden steps would otherwise fail without focusing the field.
  form.noValidate=true;
  form.addEventListener('submit',e=>{refresh();for(let i=0;i<4;i++){if(!valid(i)){e.preventDefault();return;}}if(stage!==3){e.preventDefault();show(3);}});
  const dialog=document.querySelector('[data-teacher-dialog]');
  if(dialog){const f=dialog.querySelector('form');root.querySelector('[data-teacher-open]').onclick=()=>dialog.showModal();dialog.querySelector('[data-teacher-close]').onclick=()=>dialog.close();f.addEventListener('submit',async e=>{e.preventDefault();const message=f.querySelector('[data-teacher-message]'),button=f.querySelector('[type="submit"]');button.disabled=true;message.textContent='در حال ذخیره…';try{const res=await fetch(f.dataset.endpoint,{method:'POST',credentials:'same-origin',body:new FormData(f)});const answer=await res.json();if(!res.ok||!answer.success)throw new Error(answer.data?.message||'ذخیره انجام نشد.');const select=form.elements.teacher;select.add(new Option(answer.data.name,String(answer.data.id),true,true));select.dispatchEvent(new Event('change',{bubbles:true}));f.reset();message.textContent='';dialog.close();if(answer.data.warning){form.querySelector("[data-teacher-feedback]").textContent=answer.data.warning;}}catch(err){message.textContent=err.message;}finally{button.disabled=false;}});}
  refresh();filter();show(Number(root.dataset.startStep)||0);
})();

// Open the selected booking detail without replacing the page or losing its filters.
function snOpenAdviceDetail(){const id=location.hash.slice(1);if(!id.startsWith('sn-request-'))return;const item=document.getElementById(id);if(item?.matches('.sn-advice-detail-v241')){item.open=true;item.scrollIntoView({block:'start'});}}
document.querySelectorAll('[data-advice-edit]').forEach(a=>a.addEventListener('click',()=>{const el=document.getElementById(a.hash.slice(1));if(el)el.open=true;}));
if(document.querySelector('.sn-advice-admin-v241')){snOpenAdviceDetail();window.addEventListener('hashchange',snOpenAdviceDetail);}
