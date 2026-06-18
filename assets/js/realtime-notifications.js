/**
 * Real-Time Notification Manager for iTransfer Namibia
 * Handles polling for notifications, messages, and matches with toast alerts
 */
class RealTimeNotificationManager {
  constructor(options = {}) {
    this.basePath = options.basePath || ""
    this.pollInterval = options.pollInterval || 120000 // 120 seconds (was 60s)
    this.matchPollInterval = options.matchPollInterval || 180000 // 180 seconds (was 120s)
    this.onNotification = options.onNotification || null
    this.onMessage = options.onMessage || null
    this.onMatch = options.onMatch || null
    this.onCountUpdate = options.onCountUpdate || null

    // State tracking
    this.lastNotificationId = this.getLastSeenNotificationId()
    this.lastMessageId = this.getLastSeenMessageId()
    this.lastMatchCheck = this.getLastMatchCheck()
    this.isPolling = false
    this.pollTimer = null
    this.matchPollTimer = null

    this.shownNotifications = new Set(this.getShownNotifications())
    this.shownMatches = new Set(this.getShownMatches())
    this.dismissedNotifications = new Set(this.getDismissedNotifications())

    this.suppressedPaths = [
      "/admin/",
      "/settings",
      "/profile/edit",
      "/create-request",
      "/verification",
      "/register",
      "/login",
      "/checkout",
      "/subscription",
      "/payments",
      "/edit-phases",
    ]

    this.notificationSound = null
    this.matchSound = null
    this.messageSound = null

    this.initSounds()
  }

  initSounds() {
    // Create audio elements for notifications
    try {
      this.notificationSound = new Audio(
        "data:audio/wav;base64,UklGRnoGAABXQVZFZm10IBAAAAABAAEAQB8AAEAfAAABAAgAZGF0YQoGAACBhYqFbF1fdH2Onp+dnJubnJuamZiYl5eWlZSTkpGQj46NjIuKiYiHhoWEg4KBgH9+fXx7",
      )
      this.matchSound = new Audio(
        "data:audio/wav;base64,UklGRnoGAABXQVZFZm10IBAAAAABAAEAQB8AAEAfAAABAAgAZGF0YQoGAACBhYqFbF1fdH2Onp+dnJubnJuamZiYl5eWlZSTkpGQj46NjIuKiYiHhoWEg4KBgH9+fXx7",
      )
    } catch (e) {
      console.log("Audio not supported")
    }
  }

  start() {
    if (this.isPolling) return
    this.isPolling = true
    this.poll()
    this.pollMatches()
    console.log("[iTransfer] Real-time notifications started (Enhanced)")
  }

  stop() {
    this.isPolling = false
    if (this.pollTimer) {
      clearTimeout(this.pollTimer)
      this.pollTimer = null
    }
    if (this.matchPollTimer) {
      clearTimeout(this.matchPollTimer)
      this.matchPollTimer = null
    }
    console.log("[iTransfer] Real-time notifications stopped")
  }

  async poll() {
    if (!this.isPolling) return

    try {
      const params = new URLSearchParams({
        last_notification_id: this.lastNotificationId,
        last_message_id: this.lastMessageId,
        last_match_check: this.lastMatchCheck,
      })

      const response = await fetch(`${this.basePath}/api/notifications/realtime.php?${params}`)
      const data = await response.json()

      if (data.success) {
        this.processResponse(data)
      }
    } catch (error) {
      console.error("[iTransfer] Polling error:", error)
    }

    // Schedule next poll
    this.pollTimer = setTimeout(() => this.poll(), this.pollInterval)
  }

  async pollMatches() {
    if (!this.isPolling) return

    try {
      const response = await fetch(`${this.basePath}/api/matches/check-new.php?last_check=${this.lastMatchCheck}`)
      const data = await response.json()

      if (data.success && data.data.new_matches && data.data.new_matches.length > 0) {
        data.data.new_matches.forEach((match) => {
          this.showNewMatchToast(match)
          if (this.onMatch) this.onMatch(match)
        })

        if (window.updateMatchCounts) window.updateMatchCounts(data.data.total_matches)
      }

      this.lastMatchCheck = data.timestamp || Date.now()
    } catch (error) {
      console.error("[iTransfer] Match polling error:", error)
    }

    this.matchPollTimer = setTimeout(() => this.pollMatches(), this.matchPollInterval)
  }

  processResponse(data) {
    const { notifications, new_matches, new_messages, counts } = data.data
    const { last_notification_id, last_match_check, last_message_id } = data.timestamps

    // Update tracking state
    if (last_notification_id > this.lastNotificationId) {
      this.lastNotificationId = last_notification_id
      this.setLastSeenNotificationId(last_notification_id)
    }
    if (last_message_id > this.lastMessageId) {
      this.lastMessageId = last_message_id
      this.setLastSeenMessageId(last_message_id)
    }
    this.lastMatchCheck = last_match_check
    this.setLastMatchCheck(last_match_check)

    const suppressToasts = this.shouldSuppressToasts()

    if (notifications && notifications.length > 0) {
      notifications.forEach((notification) => {
        const notifKey = `${notification.id}-${notification.type}`

        if (this.dismissedNotifications.has(notifKey)) {
          console.log("[v0] Notification already dismissed:", notifKey)
          return
        }

        const lastShown = this.getNotificationLastShown(notifKey)
        const now = Date.now()
        const twoHours = 2 * 60 * 60 * 1000

        if (lastShown && now - lastShown < twoHours) {
          console.log("[v0] Notification shown recently, skipping:", notifKey)
          return
        }

        if (!this.shownNotifications.has(notifKey)) {
          if (!suppressToasts) {
            if (notification.type === "match") {
              this.showMatchToast(notification)
            } else {
              this.showNotificationToast(notification)
            }
          }
          if (this.onNotification) this.onNotification(notification)

          this.shownNotifications.add(notifKey)
          this.setNotificationLastShown(notifKey, now)
          this.saveShownNotifications()
        }
      })
    }

    if (new_messages && new_messages.length > 0) {
      new_messages.forEach((message) => {
        const msgKey = `${message.id}`
        if (!this.shownNotifications.has(msgKey)) {
          if (!suppressToasts) {
            this.showMessageToast(message)
          }
          if (this.onMessage) this.onMessage(message)

          this.shownNotifications.add(msgKey)
          this.saveShownNotifications()
        }
      })
    }

    if (new_matches && new_matches.length > 0) {
      new_matches.forEach((match) => {
        const matchKey = `${match.id || match.user_id}-${match.request_id || "match"}`
        if (!this.shownMatches.has(matchKey)) {
          if (!suppressToasts) {
            this.showNewMatchToast(match)
          }
          if (this.onMatch) this.onMatch(match)

          this.shownMatches.add(matchKey)
          this.saveShownMatches()
        }
      })
    }

    // Update badge counts
    this.updateBadges(counts)
    if (this.onCountUpdate) this.onCountUpdate(counts)
  }

  updateBadges(counts) {
    // Update notification badge
    const notifBadge = document.getElementById("nav-notification-badge")
    if (notifBadge) {
      if (counts.unread_notifications > 0) {
        notifBadge.textContent = counts.unread_notifications > 9 ? "9+" : counts.unread_notifications
        notifBadge.classList.remove("hidden")
      } else {
        notifBadge.classList.add("hidden")
      }
    }

    // Update message badge
    const msgBadge = document.getElementById("nav-unread-badge")
    if (msgBadge) {
      if (counts.unread_messages > 0) {
        msgBadge.textContent = counts.unread_messages > 9 ? "9+" : counts.unread_messages
        msgBadge.classList.remove("hidden")
      } else {
        msgBadge.classList.add("hidden")
      }
    }

    // Update mobile nav badges
    const footerMsgBadge = document.getElementById("footer-unread-badge")
    if (footerMsgBadge) {
      if (counts.unread_messages > 0) {
        footerMsgBadge.classList.remove("hidden")
      } else {
        footerMsgBadge.classList.add("hidden")
      }
    }

    const matchBadge = document.getElementById("matches-badge")
    if (matchBadge && counts.total_matches > 0) {
      matchBadge.textContent = counts.total_matches
      matchBadge.classList.remove("hidden")
    } else if (matchBadge) {
      matchBadge.classList.add("hidden")
    }
  }

  showNotificationToast(notification) {
    const icons = {
      info: "info",
      success: "check-circle",
      warning: "alert-triangle",
      error: "x-circle",
      match: "users",
      message: "message-circle",
      payment: "credit-card",
    }

    const colors = {
      info: "bg-blue-500",
      success: "bg-green-500",
      warning: "bg-amber-500",
      error: "bg-red-500",
      match: "bg-purple-500",
      message: "bg-indigo-500",
      payment: "bg-emerald-500",
    }

    this.createToast({
      title: notification.title,
      message: notification.message,
      icon: icons[notification.type] || "bell",
      color: colors[notification.type] || "bg-blue-500",
      actionUrl: notification.action_url,
    })

    this.playSound("notification")
  }

  showMessageToast(message) {
    this.createToast({
      title: `New message from ${message.sender_name}`,
      message: message.content.substring(0, 50) + (message.content.length > 50 ? "..." : ""),
      icon: "message-circle",
      color: "bg-indigo-500",
      actionUrl: `${this.basePath}/dashboard/chat?user_id=${message.sender_id}`,
      avatar: message.sender_avatar,
    })

    this.playSound("message")
  }

  showNewMatchToast(match) {
    const isPerfect = match.is_perfect_match == 1

    this.createToast({
      title: isPerfect ? "🎯 Perfect Match Found!" : "✨ New Match Found!",
      message: `${match.user_name} from ${match.current_region_name || "Unknown"} matches your preferences!`,
      icon: "users",
      color: isPerfect ? "bg-gradient-to-r from-purple-500 via-pink-500 to-purple-500" : "bg-purple-500",
      actionUrl: `${this.basePath}/dashboard/matches`,
      avatar: match.profile_picture_url,
      isPerfect: isPerfect,
      duration: 6000, // Reduced from 8000ms to 6000ms - less intrusive
    })

    this.playSound("match")
  }

  showMatchToast(notification) {
    this.createToast({
      title: notification.title,
      message: notification.message,
      icon: "users",
      color: "bg-purple-500",
      actionUrl: notification.action_url,
      duration: 6000,
    })

    this.playSound("match")
  }

  createToast({ title, message, icon, color, actionUrl, avatar, isPerfect, duration = 3000 }) {
    // Get or create toast container
    let container = document.getElementById("realtime-toast-container")
    if (!container) {
      container = document.createElement("div")
      container.id = "realtime-toast-container"
      container.className = "fixed top-20 right-4 z-[9999] space-y-3 max-w-sm w-full pointer-events-none"
      document.body.appendChild(container)
    }

    // Create toast element
    const toast = document.createElement("div")
    toast.className = `
            pointer-events-auto transform translate-x-full opacity-0 transition-all duration-300 ease-out
            bg-white dark:bg-slate-800 rounded-2xl shadow-2xl border border-gray-100 dark:border-slate-700
            overflow-hidden ${isPerfect ? "ring-2 ring-purple-500 ring-offset-2" : ""}
        `

    const avatarHtml = avatar
      ? `<img src="${avatar}" alt="" class="w-10 h-10 rounded-full object-cover" onerror="this.style.display='none'">`
      : `<div class="w-10 h-10 rounded-full ${color} flex items-center justify-center text-white">
                 <i data-lucide="${icon}" class="w-5 h-5"></i>
               </div>`

    const notifId = `notif-${Date.now()}-${Math.random().toString(36).substr(2, 9)}`

    toast.innerHTML = `
            <div class="p-4" data-notif-id="${notifId}">
                <div class="flex items-start gap-3">
                    ${avatarHtml}
                    <div class="flex-1 min-w-0">
                        <p class="font-semibold text-gray-900 dark:text-white text-sm">${title}</p>
                        <p class="text-gray-600 dark:text-gray-300 text-xs mt-0.5 line-clamp-2">${message}</p>
                        ${
                          actionUrl
                            ? `
                            <a href="${actionUrl}" class="inline-flex items-center gap-1 text-xs font-medium text-blue-600 dark:text-blue-400 mt-2 hover:underline">
                                View Details
                                <i data-lucide="arrow-right" class="w-3 h-3"></i>
                            </a>
                        `
                            : ""
                        }
                    </div>
                    <button onclick="window.iTransferNotifications.dismissNotification('${notifId}')" 
                            class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 p-1 -mr-1 -mt-1"
                            title="Don't show again">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>
            </div>
            ${
              isPerfect
                ? `
                <div class="h-1 bg-gradient-to-r from-purple-500 via-pink-500 to-purple-500 animate-pulse"></div>
            `
                : ""
            }
        `

    container.appendChild(toast)

    const lucide = window.lucide // Declare lucide variable
    if (typeof lucide !== "undefined") {
      lucide.createIcons({ icons: lucide.icons, root: toast })
    }

    // Animate in
    requestAnimationFrame(() => {
      toast.classList.remove("translate-x-full", "opacity-0")
      toast.classList.add("translate-x-0", "opacity-100")
    })

    // Auto dismiss
    setTimeout(() => {
      toast.classList.add("translate-x-full", "opacity-0")
      setTimeout(() => toast.remove(), 300)
    }, duration)
  }

  playSound(type) {
    try {
      if (type === "match" && this.matchSound) {
        this.matchSound.play().catch(() => {})
      } else if (type === "message" && this.messageSound) {
        this.messageSound.play().catch(() => {})
      } else if (this.notificationSound) {
        this.notificationSound.play().catch(() => {})
      }
    } catch (e) {
      // Ignore audio errors
    }
  }

  dismissNotification(notifId) {
    const toast = document.querySelector(`[data-notif-id="${notifId}"]`)
    if (toast) {
      const parent = toast.closest(".pointer-events-auto")
      if (parent) {
        parent.classList.add("translate-x-full", "opacity-0")
        setTimeout(() => parent.remove(), 300)
      }
    }

    this.dismissedNotifications.add(notifId)
    this.saveDismissedNotifications()
    console.log("[v0] Notification permanently dismissed:", notifId)
  }

  getLastSeenNotificationId() {
    return Number.parseInt(localStorage.getItem("last_notification_id") || "0", 10)
  }

  setLastSeenNotificationId(id) {
    localStorage.setItem("last_notification_id", id.toString())
  }

  getLastSeenMessageId() {
    return Number.parseInt(localStorage.getItem("last_message_id") || "0", 10)
  }

  setLastSeenMessageId(id) {
    localStorage.setItem("last_message_id", id.toString())
  }

  getLastMatchCheck() {
    return Number.parseInt(localStorage.getItem("last_match_check") || "0", 10)
  }

  setLastMatchCheck(timestamp) {
    localStorage.setItem("last_match_check", timestamp.toString())
  }

  getShownNotifications() {
    try {
      return JSON.parse(localStorage.getItem("shown_notifications") || "[]")
    } catch {
      return []
    }
  }

  saveShownNotifications() {
    localStorage.setItem("shown_notifications", JSON.stringify([...this.shownNotifications]))
  }

  getDismissedNotifications() {
    try {
      return JSON.parse(localStorage.getItem("dismissed_notifications") || "[]")
    } catch {
      return []
    }
  }

  saveDismissedNotifications() {
    localStorage.setItem("dismissed_notifications", JSON.stringify([...this.dismissedNotifications]))
  }

  getNotificationLastShown(notifKey) {
    try {
      const times = JSON.parse(localStorage.getItem("notification_show_times") || "{}")
      return times[notifKey] || null
    } catch {
      return null
    }
  }

  setNotificationLastShown(notifKey, timestamp) {
    try {
      const times = JSON.parse(localStorage.getItem("notification_show_times") || "{}")
      times[notifKey] = timestamp
      localStorage.setItem("notification_show_times", JSON.stringify(times))
    } catch {
      // Ignore errors
    }
  }

  getShownMatches() {
    try {
      return JSON.parse(localStorage.getItem("shown_matches") || "[]")
    } catch {
      return []
    }
  }

  saveShownMatches() {
    localStorage.setItem("shown_matches", JSON.stringify([...this.shownMatches]))
  }

  shouldSuppressToasts() {
    const currentPath = window.location.pathname
    return this.suppressedPaths.some((path) => currentPath.includes(path))
  }

  cleanupOldLocalStorage() {
    try {
      const sevenDaysAgo = Date.now() - 7 * 24 * 60 * 60 * 1000
      const times = JSON.parse(localStorage.getItem("notification_show_times") || "{}")
      let cleaned = false

      for (const key in times) {
        if (times[key] < sevenDaysAgo) {
          delete times[key]
          cleaned = true
        }
      }

      if (cleaned) {
        localStorage.setItem("notification_show_times", JSON.stringify(times))
        console.log("[v0] Cleaned old notification timestamps")
      }
    } catch (e) {
      // Ignore errors
    }
  }
}

// Auto-initialize on DOM ready
document.addEventListener("DOMContentLoaded", () => {
  // Only initialize if user is logged in (check for dashboard elements)
  if (document.querySelector("[data-realtime-enabled]") || window.location.pathname.includes("/dashboard")) {
    window.iTransferNotifications = new RealTimeNotificationManager({
      basePath: window.BASE_PATH || "",
      pollInterval: 120000, // 120 seconds (was 60s)
      matchPollInterval: 180000, // 180 seconds (was 120s)
    })

    window.iTransferNotifications.cleanupOldLocalStorage()

    window.iTransferNotifications.start()
  }
})

// Export for module usage
if (typeof module !== "undefined" && module.exports) {
  module.exports = RealTimeNotificationManager
}
