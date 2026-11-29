// Notificações do painel. O aviso chega "vazio" pelo serviço de push; o texto é buscado direto no servidor,
// identificado pelo endereço secreto desta inscrição. Nenhum dado da carteira passa por terceiros.
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', e => e.waitUntil(self.clients.claim()));
self.addEventListener('push', e => e.waitUntil((async () => {
  let titulo = 'Painel de ações', texto = 'Há um aviso novo no painel.';
  try {
    const s = await self.registration.pushManager.getSubscription();
    const r = await fetch('./?push=1', { method: 'POST', cache: 'no-store', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ endpoint: s.endpoint }) });
    if (r.ok) { const j = await r.json(); if (j.titulo) { titulo = j.titulo; texto = j.texto; } }
  } catch (_) { /* sem rede: mostra o texto genérico */ }
  await self.registration.showNotification(titulo, { body: texto, icon: '/img/icon-192.png', tag: 'painel-acoes', renotify: true });
})()));
self.addEventListener('notificationclick', e => { e.notification.close(); e.waitUntil(self.clients.openWindow(self.registration.scope)); });
