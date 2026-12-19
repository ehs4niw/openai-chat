(()=>{
 const form=document.querySelector('form[data-studio]');
 if(!form)return;
 const q=s=>form.querySelector(s),all=s=>Array.from(form.querySelectorAll(s));
 const steps=all('[data-sn-step]'),preview=q('.sn-workflow-preview');
 if(!preview||steps.length!==3)return;
 const progress=document.createElement('section');
 progress.className='sn27-progress';
 progress.innerHTML='<header>وضعیت تکمیل <b></b></header><progress max="3"></progress><ul></ul>';
 preview.append(progress);
 const labels=all('.sn27-spec span').map(node=>node.textContent);
 const original=form.dataset.studio;
 const fields=all('.sn27-spec input');
 const values={[original]:fields.map(f=>f.value)};
 const fa=new Intl.NumberFormat('fa-IR');
 function update(){
  const type=q('[name="sn_kind"]:checked')?.value||q('[name="sn244_resource_type"]')?.value||original;
  const row=snStudioTypes[type];
  if(!row)return;
  if(form.dataset.studio!==type){
   values[form.dataset.studio]=fields.map(f=>f.value);
   fields.forEach((f,i)=>{f.value=values[type]?.[i]||''});
   form.dataset.studio=type;
  }
  form.style.setProperty('--ac',row.accent);
  const title=q('.sn-workflow-heading h1');
  if(title)title.textContent=(Number(q('[name=id]')?.value)?'ویرایش ':'افزودن ')+row.name;
  all('.sn27-spec span').forEach((el,i)=>el.textContent=row.fields?.[i]||labels[i]);
  let active=Number(form.dataset.stage||0);
  const status=all('[data-sn-stage]').map((section,i)=>{
   const inputs=Array.from(section.querySelectorAll('input:not([type=hidden]),textarea,select')).filter(el=>!el.disabled);
   return inputs.every(el=>el.validity.valid)&& (i===0?!!q('[name=title]')?.value.trim():i===1?!!(form.dataset.hasCover==='1'||inputs.some(el=>el.files?.length||el.type==='url'&&el.value)||q('[data-sn-lesson]')||q('img[src]:not([src=""])')&&Number(q('[name=id]')?.value)):active===2);
  });
  const count=status.filter(Boolean).length;
  progress.querySelector('b').textContent=fa.format(Math.round(count*100/3))+'٪';
  progress.querySelector('progress').value=count;
  progress.querySelector('ul').replaceChildren();
  steps.forEach((el,i)=>{
   el.textContent=row.steps[i];el.dataset.number=['۱','۲','۳'][i];el.classList.toggle('done',i<active&&status[i]);
   const li=document.createElement('li');li.textContent=(status[i]?'✓  ':'○  ')+row.steps[i];li.classList.toggle('done',!!status[i]);progress.querySelector('ul').append(li);
  });
 }
 form.addEventListener('input',update);form.addEventListener('change',update);
 new MutationObserver(update).observe(form,{attributes:true,attributeFilter:['data-stage']});
 update();
})();
