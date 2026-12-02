document.querySelectorAll('[data-theme-toggle]').forEach(button=>button.addEventListener('click',()=>document.documentElement.dataset.theme=document.documentElement.dataset.theme==='dark'?'light':'dark'));
if('serviceWorker' in navigator){window.addEventListener('load',()=>navigator.serviceWorker.register('sw.js').catch(()=>{}));}
document.querySelectorAll('[data-copy]').forEach(button=>button.addEventListener('click',()=>{const el=document.querySelector(button.dataset.copy);if(!el)return;navigator.clipboard?.writeText(el.textContent.trim()).then(()=>{button.textContent='Copiado!';});}));
