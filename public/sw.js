const CACHE='trocai-v1';
self.addEventListener('install',e=>e.waitUntil(caches.open(CACHE).then(c=>c.addAll(['./','./assets/css/app.css','./assets/js/app.js','./manifest.json']))));
self.addEventListener('fetch',e=>{if(e.request.method==='GET'&&e.request.mode==='navigate'){e.respondWith(fetch(e.request).catch(()=>caches.match('./')));}else{e.respondWith(fetch(e.request).catch(()=>caches.match(e.request)));}});
