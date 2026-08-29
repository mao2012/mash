// Service Worker — 数学公式验证 PWA
const CACHE_NAME = 'math-verify-v1';
const APP_SHELL = [
    '/',
    '/index.html',
    '/manifest.json',
    '/mathlive/mathlive.min.js',
    '/mash.jpeg',
    '/icons/icon-192.png',
    '/icons/icon-512.png'
];

// 安装：缓存应用外壳
self.addEventListener('install', event => {
    event.waitUntil(
        caches.open(CACHE_NAME).then(cache => cache.addAll(APP_SHELL)).catch(() => {})
    );
    self.skipWaiting();
});

// 激活：清理旧缓存
self.addEventListener('activate', event => {
    event.waitUntil(
        caches.keys().then(keys =>
            Promise.all(keys.filter(k => k !== CACHE_NAME).map(k => caches.delete(k)))
        )
    );
    self.clients.claim();
});

// 请求策略：API 走网络，静态资源缓存优先
self.addEventListener('fetch', event => {
    const url = new URL(event.request.url);

    // API 请求始终走网络
    if (url.pathname.startsWith('/api_')) {
        return;
    }

    // 静态资源：缓存优先，网络回退
    event.respondWith(
        caches.match(event.request).then(cached => {
            return cached || fetch(event.request).then(response => {
                // 缓存同源静态资源
                if (response.ok && url.origin === self.location.origin) {
                    const clone = response.clone();
                    caches.open(CACHE_NAME).then(cache => cache.put(event.request, clone));
                }
                return response;
            }).catch(() => cached);
        })
    );
});
