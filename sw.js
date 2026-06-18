const CACHE_NAME = "itransfer-v2"
const ASSETS_TO_CACHE = [
  "/",
  "/index.php",
  "/assets/logo.svg",
  "/assets/favicon.jpg",
  "/assets/images/avatars/male.webp",
  "/assets/images/avatars/female.webp",
  "/assets/images/slides/slide-1.png",
  "/assets/images/slides/slide-2.png",
  "/assets/images/slides/slide-3.png",
  "/assets/images/slides/slide-4.png",
]

// Install Service Worker
self.addEventListener("install", (event) => {
  event.waitUntil(caches.open(CACHE_NAME).then((cache) => cache.addAll(ASSETS_TO_CACHE)))
})

// Activate Service Worker
self.addEventListener("activate", (event) => {
  event.waitUntil(
    caches.keys().then((cacheNames) => {
      return Promise.all(
        cacheNames.map((cacheName) => {
          if (cacheName !== CACHE_NAME) {
            return caches.delete(cacheName)
          }
        }),
      )
    }),
  )
})

// Fetch Strategy: Network First with Cache Fallback for pages, Cache First for assets
self.addEventListener("fetch", (event) => {
  if (event.request.mode === "navigate") {
    event.respondWith(
      fetch(event.request).catch(() => {
        return caches.match(event.request)
      }),
    )
  } else if (event.request.url.includes("/api/")) {
    // APIs: Network only, no caching to prevent stale data
    event.respondWith(fetch(event.request))
  } else {
    // Static assets: Cache First, then Network
    event.respondWith(caches.match(event.request).then((response) => response || fetch(event.request)))
  }
})

// Push Notifications
self.addEventListener("push", (event) => {
  const data = event.data ? event.data.json() : {}
  const title = data.title || "New Transfer Match!"
  const options = {
    body: data.body || "A new teacher transfer request matches your profile.",
    icon: "/assets/logo.svg",
    badge: "/assets/logo.svg",
    data: {
      url: data.url || "/dashboard/matches",
    },
  }

  event.waitUntil(self.registration.showNotification(title, options))
})

self.addEventListener("notificationclick", (event) => {
  event.notification.close()
  event.waitUntil(clients.openWindow(event.notification.data.url))
})
