document.querySelectorAll('[data-theme-toggle]').forEach(button=>button.addEventListener('click',()=>{
  const theme=document.documentElement.dataset.theme==='dark'?'light':'dark';
  document.documentElement.dataset.theme=theme;
  document.cookie='theme='+theme+';path=/;max-age=31536000;SameSite=Lax';
  if(button.dataset.save){const body=new FormData();body.append('_csrf',button.dataset.save);body.append('theme',theme);fetch('?route=settings/theme',{method:'POST',body,headers:{'X-Requested-With':'fetch'}}).catch(()=>{});}
}));
if('serviceWorker' in navigator){window.addEventListener('load',()=>navigator.serviceWorker.register('sw.js').catch(()=>{}));}
document.querySelectorAll('[data-copy]').forEach(button=>button.addEventListener('click',()=>{const el=document.querySelector(button.dataset.copy);if(!el)return;navigator.clipboard?.writeText(el.textContent.trim()).then(()=>{button.textContent='Copiado!';});}));
// Reduz fotos no navegador (máx. 1600px, JPEG) antes do envio: fotos de celular passam a ter ~300 KB.
document.querySelectorAll('input[type=file][data-resize]').forEach(input=>{
  const status=input.closest('label')?.querySelector('[data-resize-status]');
  const form=input.form;const button=form?.querySelector('button[type=submit],button:not([type])');
  const shrink=file=>new Promise(resolve=>{
    if(!/^image\/(jpeg|png|webp)$/.test(file.type)||file.size<500*1024)return resolve(file);
    const img=new Image();const url=URL.createObjectURL(file);
    img.onload=()=>{const max=1600;const scale=Math.min(1,max/Math.max(img.width,img.height));
      const c=document.createElement('canvas');c.width=Math.round(img.width*scale);c.height=Math.round(img.height*scale);
      c.getContext('2d').drawImage(img,0,0,c.width,c.height);URL.revokeObjectURL(url);
      c.toBlob(b=>resolve(b&&b.size<file.size?new File([b],file.name.replace(/\.\w+$/,'')+'.jpg',{type:'image/jpeg'}):file),'image/jpeg',0.85);};
    img.onerror=()=>{URL.revokeObjectURL(url);resolve(file);};img.src=url;});
  input.addEventListener('change',async()=>{
    const max=parseInt(input.dataset.maxFiles||'3',10);
    if(input.files.length>max){alert('Escolha no máximo '+max+' fotos.');input.value='';return;}
    const bad=[...input.files].filter(f=>!/^image\/(jpeg|png|webp)$/.test(f.type));
    if(bad.length){alert('Formato não aceito: '+bad.map(f=>f.name).join(', ')+'\nUse fotos JPG, PNG ou WebP. Fotos HEIC do iPhone: em Ajustes > Câmera > Formatos, escolha "Mais Compatível", ou tire um print da foto.');input.value='';if(status)status.textContent='Escolha fotos JPG, PNG ou WebP.';return;}
    if(!window.DataTransfer)return;
    if(button)button.disabled=true;if(status)status.textContent='Preparando fotos...';
    try{const files=await Promise.all([...input.files].map(shrink));const dt=new DataTransfer();files.forEach(f=>dt.items.add(f));input.files=dt.files;
      if(status)status.textContent=files.length+' foto(s) pronta(s) — '+(files.reduce((t,f)=>t+f.size,0)/1024/1024).toFixed(1)+' MB no total.';}
    catch(e){if(status)status.textContent='Não foi possível reduzir as fotos; elas serão enviadas como estão.';}
    finally{if(button)button.disabled=false;}
  });
});
