/**
 * Shared Dashboard Utilities
 * Common functions used across all dashboard types (Free, Standard, Premium)
 * This eliminates code duplication and ensures consistent behavior
 *
 * Added role-aware card rendering with role-specific colors
 */

// Role color configurations
const ROLE_COLORS = {
  teacher: {
    accent: "blue",
    border: "border-blue-200",
    borderHover: "hover:border-blue-300",
    badgeBg: "bg-blue-100",
    badgeText: "text-blue-700",
    premiumBorder: "border-blue-500/30",
    premiumBorderHover: "hover:border-blue-500/50",
  },
  hod: {
    accent: "purple",
    border: "border-purple-200",
    borderHover: "hover:border-purple-300",
    badgeBg: "bg-purple-100",
    badgeText: "text-purple-700",
    premiumBorder: "border-purple-500/30",
    premiumBorderHover: "hover:border-purple-500/50",
  },
  principal: {
    accent: "emerald",
    border: "border-emerald-200",
    borderHover: "hover:border-emerald-300",
    badgeBg: "bg-emerald-100",
    badgeText: "text-emerald-700",
    premiumBorder: "border-emerald-500/30",
    premiumBorderHover: "hover:border-emerald-500/50",
  },
  secretary: {
    accent: "amber",
    border: "border-amber-200",
    borderHover: "hover:border-amber-300",
    badgeBg: "bg-amber-100",
    badgeText: "text-amber-700",
    premiumBorder: "border-amber-500/30",
    premiumBorderHover: "hover:border-amber-500/50",
  },
}

const DashboardUtils = {
  /**
   * Format a date string to relative time
   */
  formatTimeAgo(dateString) {
    const date = new Date(dateString)
    const now = new Date()
    const seconds = Math.floor((now - date) / 1000)

    if (seconds < 60) return "Just now"
    if (seconds < 3600) return Math.floor(seconds / 60) + " min ago"
    if (seconds < 86400) return Math.floor(seconds / 3600) + " hours ago"
    if (seconds < 604800) return Math.floor(seconds / 86400) + " days ago"
    return date.toLocaleDateString()
  },

  /**
   * Build location string from school, circuit, region
   */
  buildLocationString(school, circuit, region) {
    const parts = []
    if (school && school !== "School not specified") parts.push(school)
    if (circuit) parts.push(circuit + " Circuit")
    if (region && region !== "Region not specified" && region !== "Flexible") parts.push(region)
    return parts.length > 0 ? parts.join(", ") : "Not specified"
  },

  /**
   * Get role color configuration
   */
  getRoleColor(role) {
    const normalizedRole = (role || "teacher").toLowerCase()
    return ROLE_COLORS[normalizedRole] || ROLE_COLORS.teacher
  },

  /**
   * Open the message modal
   */
  openMessageModal(userId, userName) {
    const modal = document.getElementById("message-modal")
    const recipientId = document.getElementById("modal-recipient-id")
    const recipientName = document.getElementById("modal-recipient-name")
    const messageContent = document.getElementById("message-content")

    if (modal && recipientId && recipientName && messageContent) {
      recipientId.value = userId
      recipientName.textContent = userName
      messageContent.value = ""
      modal.classList.remove("hidden")

      // Ensure lucide is declared or imported before use
      const lucide = window.lucide
      if (lucide) {
        lucide.createIcons()
      }
    } else {
      console.error("[v0] Message modal elements not found. Make sure message-modal.php is included.")
    }
  },

  /**
   * Close the message modal
   */
  closeMessageModal() {
    const modal = document.getElementById("message-modal")
    if (modal) {
      modal.classList.add("hidden")
    }
  },

  /**
   * Submit a message via the modal form
   */
  async submitMessage(e, basePath) {
    e.preventDefault()
    const btn = document.getElementById("btn-send-message")
    if (!btn) return

    const originalText = btn.innerHTML
    btn.disabled = true
    btn.innerHTML =
      '<span class="animate-spin inline-block w-4 h-4 border-2 border-current border-t-transparent rounded-full"></span> Sending...'

    try {
      const receiverId = document.getElementById("modal-recipient-id")?.value
      const content = document.getElementById("message-content")?.value

      if (!receiverId || !content) {
        throw new Error("Missing required fields")
      }

      const response = await fetch(`${basePath}/api/messages/send.php`, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          receiver_id: receiverId,
          content: content,
        }),
      })

      const result = await response.json()

      if (result.success) {
        DashboardUtils.closeMessageModal()
        DashboardUtils.showToast("Message sent successfully!")
      } else {
        throw new Error(result.message || "Failed to send message")
      }
    } catch (error) {
      console.error("[v0] Message send error:", error)
      DashboardUtils.showToast(error.message || "Failed to send message", "error")
    } finally {
      btn.disabled = false
      btn.innerHTML = originalText
    }
  },

  /**
   * Show toast notification
   */
  showToast(message, type = "success") {
    // Try to find or create toast container
    let container = document.getElementById("toast-container")
    if (!container) {
      container = document.createElement("div")
      container.id = "toast-container"
      container.className = "fixed top-20 right-4 z-50 space-y-2"
      document.body.appendChild(container)
    }

    const toast = document.createElement("div")
    const bgColor = type === "success" ? "bg-green-500" : type === "error" ? "bg-red-500" : "bg-blue-500"
    const icon =
      type === "success"
        ? '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>'
        : type === "error"
          ? '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"></path>'
          : '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>'

    toast.className = `${bgColor} text-white px-6 py-3 rounded-xl shadow-lg flex items-center gap-2 transform translate-x-full transition-transform duration-300`
    toast.innerHTML = `
      <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        ${icon}
      </svg>
      <span>${message}</span>
    `

    container.appendChild(toast)

    // Animate in
    requestAnimationFrame(() => {
      toast.classList.remove("translate-x-full")
      toast.classList.add("translate-x-0")
    })

    // Remove after delay
    setTimeout(() => {
      toast.classList.remove("translate-x-0")
      toast.classList.add("translate-x-full", "opacity-0")
      setTimeout(() => toast.remove(), 300)
    }, 3000)
  },

  /**
   * Hide toast (for manual dismissal)
   */
  hideToast() {
    const container = document.getElementById("toast-container")
    if (container) {
      container.innerHTML = ""
    }
  },

  /**
   * Display error message on dashboard with diagnostic details
   */
  showFeedError(message, details = "") {
    const errorDisplay = document.getElementById("page-error-display")
    const errorTitle = document.getElementById("error-title")
    const errorMessage = document.getElementById("error-message")
    const errorDetails = document.getElementById("error-details")

    if (errorDisplay && errorMessage) {
      errorDisplay.classList.remove("hidden")
      if (errorTitle) errorTitle.textContent = "Feed Loading Error"
      errorMessage.textContent = message
      if (errorDetails && details) {
        errorDetails.textContent = details
      }

      // Log to diagnostic system if available
      if (window.errorDiagnostic) {
        window.errorDiagnostic.addError({
          type: "feed",
          severity: "critical",
          message: message,
          details: details,
          timestamp: new Date().toISOString(),
        })
      }
    }
  },

  /**
   * Track ad click for analytics
   */
  trackAdClick(adId, basePath) {
    // Fire and forget - don't block the user
    try {
      fetch(`${basePath}/api/track_click.php`, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ advert_id: adId }),
      }).catch((e) => console.error("[v0] Ad tracking failed:", e))
    } catch (e) {
      console.error("[v0] Ad tracking error:", e)
    }
  },

  /**
   * Get default avatar based on gender
   */
  getDefaultAvatar(gender, basePath) {
    const g = (gender || "male").toLowerCase()
    const genderPath = g === "female" ? "female" : "male"
    return `/serve-image.php?path=${encodeURIComponent("/assets/images/avatars/" + genderPath + ".webp")}`
  },

  /**
   * Render loading skeleton for feed
   */
  renderLoadingSkeleton(isPremium) {
    const bgClass = isPremium ? "bg-slate-700/50" : "bg-gray-50"
    const borderClass = isPremium ? "border-slate-600" : "border-gray-100"
    const skeletonBg = isPremium ? "bg-slate-600" : "bg-gray-200"

    return `
      <div class="animate-pulse">
        <div class="${bgClass} rounded-2xl p-6 border ${borderClass}">
          <div class="flex items-center gap-4 mb-4">
            <div class="w-14 h-14 ${skeletonBg} rounded-full"></div>
            <div class="flex-1">
              <div class="h-4 ${skeletonBg} rounded w-1/3 mb-2"></div>
              <div class="h-3 ${skeletonBg} rounded w-1/4"></div>
            </div>
          </div>
          <div class="grid grid-cols-2 gap-4">
            <div class="h-20 ${skeletonBg} rounded-xl opacity-50"></div>
            <div class="h-20 ${skeletonBg} rounded-xl opacity-50"></div>
          </div>
        </div>
      </div>
    `
  },

  /**
   * Render empty state for feed
   */
  renderEmptyState(isPremium, basePath) {
    const textClass = isPremium ? "text-slate-400" : "text-gray-500"
    const headingClass = isPremium ? "text-white" : "text-gray-900"
    const iconBg = isPremium ? "bg-slate-700" : "bg-gray-100"
    const btnClass = isPremium ? "bg-amber-500 text-slate-900" : "bg-blue-600 text-white"

    return `
      <div class="text-center py-12 ${textClass}">
        <div class="w-20 h-20 ${iconBg} rounded-full flex items-center justify-center mx-auto mb-4">
          <i data-lucide="inbox" class="w-10 h-10 opacity-50"></i>
        </div>
        <h3 class="font-bold ${headingClass} mb-2">No Transfer Requests Yet</h3>
        <p class="text-sm mb-6">Be the first to create a transfer request in your area!</p>
        <a href="${basePath}/dashboard/create-request" class="inline-flex items-center gap-2 px-6 py-3 ${btnClass} rounded-xl font-bold shadow-lg transition">
          <i data-lucide="plus" class="w-5 h-5"></i>
          Create Request
        </a>
      </div>
    `
  },

  /**
   * Render a transfer request feed card with role-aware styling
   * Added role-specific border colors and simplified secretary cards
   */
  renderFeedCard(req, isPremium, basePath, currentUserRole = "teacher") {
    const avatarUrl = req.user_avatar || req.profile_picture_url || this.getDefaultAvatar(req.gender, basePath)
    const timeAgo = this.formatTimeAgo(req.created_at)
    const userName = req.user_name || "Anonymous"
    const userRole = req.user_role || "Teacher"
    const roleColor = this.getRoleColor(userRole)
    const isSecretary = userRole.toLowerCase() === "secretary"

    // Current location info
    const currentSchool = req.current_school || "School not specified"
    const currentCircuit = req.current_circuit || ""
    const currentRegion = req.current_region || "Region not specified"

    // Desired location info
    const desiredSchool = req.desired_school || ""
    const desiredCircuit = req.desired_circuit || ""
    const desiredRegions = req.desired_regions || "Flexible"

    // Subjects and grades (not shown for secretary)
    const subjects = req.subjects || ""
    const grades = req.grades || ""

    // Featured badge
    const featuredBadge = req.is_featured
      ? `
      <span class="absolute top-3 right-3 px-2 py-1 ${isPremium ? "bg-amber-500 text-amber-900" : "bg-yellow-400 text-yellow-900"} text-xs font-bold rounded-full flex items-center gap-1 shadow-lg">
        <i data-lucide="star" class="w-3 h-3 fill-current"></i>
        Featured
      </span>
    `
      : ""

    // Premium verified badge
    const verifiedBadge =
      req.subscription_plan === "premium" || req.subscription_plan === "standard"
        ? `
      <span class="ml-1 inline-flex items-center justify-center w-4 h-4 ${isPremium ? "bg-amber-500" : "bg-blue-500"} rounded-full" title="Verified User">
        <i data-lucide="check" class="w-2.5 h-2.5 text-white"></i>
      </span>
    `
        : ""

    const cardBg = isPremium
      ? `bg-slate-800/50 ${roleColor.premiumBorder} ${roleColor.premiumBorderHover}`
      : `bg-white ${roleColor.border} ${roleColor.borderHover} hover:shadow-md`

    const headerText = isPremium ? "text-white" : "text-gray-900"
    const mutedText = isPremium ? "text-slate-400" : "text-gray-500"
    const fromBg = isPremium ? "bg-red-500/10 border-red-500/20" : "bg-red-50 border-red-100"
    const fromLabel = isPremium ? "text-red-400" : "text-red-600"
    const toBg = isPremium ? "bg-green-500/10 border-green-500/20" : "bg-green-50 border-green-100"
    const toLabel = isPremium ? "text-green-400" : "text-green-600"
    const btnClass = isPremium
      ? "bg-amber-500 hover:bg-amber-400 text-slate-900"
      : "bg-blue-600 hover:bg-blue-700 text-white"
    const btnOutline = isPremium
      ? "border-slate-600 text-slate-300 hover:bg-slate-700"
      : "border-gray-200 text-gray-600 hover:bg-gray-50"

    const roleIcon = isSecretary
      ? "clipboard-list"
      : userRole.toLowerCase() === "principal"
        ? "award"
        : userRole.toLowerCase() === "hod"
          ? "users"
          : "book-open"

    const subjectPills =
      !isSecretary && (subjects || grades)
        ? `
      <div class="flex flex-wrap gap-2 mb-4">
        ${
          subjects
            ? `
          <span class="inline-flex items-center gap-1 px-3 py-1 ${isPremium ? "bg-slate-700 text-slate-300" : "bg-gray-100 text-gray-600"} text-xs font-medium rounded-full">
            <i data-lucide="book-open" class="w-3 h-3"></i>
            ${subjects.length > 40 ? subjects.substring(0, 40) + "..." : subjects}
          </span>
        `
            : ""
        }
        ${
          grades
            ? `
          <span class="inline-flex items-center gap-1 px-3 py-1 ${isPremium ? "bg-slate-700 text-slate-300" : "bg-gray-100 text-gray-600"} text-xs font-medium rounded-full">
            <i data-lucide="graduation-cap" class="w-3 h-3"></i>
            ${grades}
          </span>
        `
            : ""
        }
      </div>
    `
        : ""

    return `
      <div class="${cardBg} rounded-2xl p-5 border transition-all duration-300 relative overflow-hidden group">
        ${featuredBadge}
        
        <!-- User Header with Role Badge -->
        <div class="flex items-start gap-4 mb-4">
          <div class="relative shrink-0">
            <img src="${avatarUrl}" alt="${userName}" 
              class="w-14 h-14 rounded-full object-cover border-2 ${isPremium ? "border-slate-600" : "border-gray-200"}" 
              onerror="this.src='${basePath}/assets/images/avatars/male.webp'">
            <!-- Role indicator dot -->
            <div class="absolute -bottom-1 -right-1 px-1.5 py-0.5 ${roleColor.badgeBg} ${roleColor.badgeText} text-[10px] font-bold rounded-full uppercase border border-white">
              ${userRole.substring(0, 3)}
            </div>
          </div>
          <div class="flex-1 min-w-0">
            <div class="flex items-center gap-1 mb-1 flex-wrap">
              <h4 class="font-bold ${headerText} truncate">${userName}</h4>
              ${verifiedBadge}
            </div>
            <!-- Role Badge -->
            <div class="flex items-center gap-2 flex-wrap">
              <span class="inline-flex items-center gap-1 px-2 py-0.5 ${roleColor.badgeBg} ${roleColor.badgeText} text-xs font-bold rounded-full">
                <i data-lucide="${roleIcon}" class="w-3 h-3"></i>
                ${userRole}
              </span>
              <span class="text-xs ${mutedText} flex items-center gap-1">
                <i data-lucide="clock" class="w-3 h-3"></i>
                ${timeAgo}
              </span>
            </div>
          </div>
          
          <!-- Quick Message Button -->
          <button onclick="DashboardUtils.openMessageModal(${req.user_id}, '${userName.replace(/'/g, "\\'")}')" 
            class="p-2 ${isPremium ? "text-slate-400 hover:text-amber-400 hover:bg-slate-700" : "text-gray-400 hover:text-blue-600 hover:bg-blue-50"} rounded-lg transition shrink-0"
            title="Send Message">
            <i data-lucide="message-circle" class="w-5 h-5"></i>
          </button>
        </div>
        
        <!-- Location Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-4">
          <!-- Current Location -->
          <div class="${fromBg} rounded-xl p-4 border">
            <div class="flex items-center gap-2 mb-2">
              <div class="w-6 h-6 rounded-full bg-red-500/20 flex items-center justify-center">
                <i data-lucide="map-pin" class="w-3 h-3 ${fromLabel}"></i>
              </div>
              <span class="text-xs font-bold ${fromLabel} uppercase tracking-wider">Current</span>
            </div>
            <div class="space-y-1">
              <p class="font-semibold ${headerText} text-sm leading-tight line-clamp-1">${currentSchool}</p>
              ${currentCircuit ? `<p class="text-xs ${mutedText} line-clamp-1">${currentCircuit} Circuit</p>` : ""}
              <p class="text-xs ${mutedText} flex items-center gap-1">
                <i data-lucide="navigation" class="w-3 h-3"></i>
                ${currentRegion}
              </p>
            </div>
          </div>
          
          <!-- Desired Location -->
          <div class="${toBg} rounded-xl p-4 border">
            <div class="flex items-center gap-2 mb-2">
              <div class="w-6 h-6 rounded-full bg-green-500/20 flex items-center justify-center">
                <i data-lucide="target" class="w-3 h-3 ${toLabel}"></i>
              </div>
              <span class="text-xs font-bold ${toLabel} uppercase tracking-wider">Preferred</span>
            </div>
            <div class="space-y-1">
              ${desiredSchool ? `<p class="font-semibold ${headerText} text-sm leading-tight line-clamp-1">${desiredSchool}</p>` : ""}
              ${desiredCircuit ? `<p class="text-xs ${mutedText} line-clamp-1">${desiredCircuit} Circuit</p>` : ""}
              <p class="${desiredSchool ? "text-xs " + mutedText : "font-semibold " + headerText + " text-sm"} flex items-center gap-1">
                <i data-lucide="navigation" class="w-3 h-3"></i>
                ${desiredRegions}
              </p>
            </div>
          </div>
        </div>
        
        <!-- Subjects & Grades (not for secretary) -->
        ${subjectPills}
        
        <!-- Notes if available -->
        ${
          req.notes
            ? `
          <div class="${isPremium ? "bg-slate-700/50 border-slate-600" : "bg-gray-50 border-gray-100"} rounded-xl p-3 mb-4 border">
            <p class="text-sm ${mutedText} italic line-clamp-2">"${req.notes}"</p>
          </div>
        `
            : ""
        }
        
        <!-- Action Buttons -->
        <div class="flex items-center gap-3 pt-3 border-t ${isPremium ? "border-slate-700" : "border-gray-100"}">
          <a href="${basePath}/dashboard/request-detail?id=${req.id}" 
            class="flex-1 py-2.5 px-4 ${btnClass} font-bold text-sm rounded-xl transition flex items-center justify-center gap-2">
            <i data-lucide="eye" class="w-4 h-4"></i>
            View
          </a>
          <button onclick="DashboardUtils.openMessageModal(${req.user_id}, '${userName.replace(/'/g, "\\'")}')"
            class="py-2.5 px-4 border ${btnOutline} font-bold text-sm rounded-lg transition flex items-center gap-2">
            <i data-lucide="send" class="w-4 h-4"></i>
            Message
          </button>
        </div>
      </div>
    `
  },

  /**
   * Render a sponsored advertisement card
   */
  renderAdCard(ad, isPremium, basePath) {
    if (!ad) return ""

    const imageUrl = ad.image_url || `/placeholder.svg?height=64&width=96&query=advertisement`
    const title = ad.title || "Featured Advertisement"
    const description = ad.description || ""
    const ctaText = ad.cta_text || "Learn More"
    const ctaUrl = ad.cta_url || "#"

    const cardBg = isPremium
      ? "bg-gradient-to-br from-amber-500/10 to-orange-500/10 border-amber-500/20"
      : "bg-gradient-to-br from-blue-50 to-indigo-50 border-blue-100"
    const textClass = isPremium ? "text-white" : "text-gray-900"
    const mutedText = isPremium ? "text-slate-400" : "text-gray-600"
    const btnClass = isPremium
      ? "bg-amber-500 hover:bg-amber-400 text-slate-900"
      : "bg-blue-600 hover:bg-blue-700 text-white"

    return `
      <div class="${cardBg} rounded-2xl p-5 border overflow-hidden group relative">
        <span class="absolute top-3 right-3 px-2 py-1 bg-purple-500/90 text-white text-[10px] font-bold rounded-full uppercase tracking-wider">
          Sponsored
        </span>
        
        <div class="flex gap-4">
          <img src="${imageUrl}" 
               alt="${title}" 
               class="w-24 h-16 rounded-xl object-cover border ${isPremium ? "border-slate-600" : "border-gray-200"}" 
               onerror="this.src='/generic-advertisement.png'">
          
          <div class="flex-1 min-w-0">
            <h4 class="font-bold ${textClass} mb-1 line-clamp-1">${title}</h4>
            <p class="text-sm ${mutedText} mb-3 line-clamp-2">${description}</p>
            <a href="${ctaUrl}" 
               onclick="DashboardUtils.trackAdClick(${ad.id}, '${basePath}')"
               target="_blank" 
               class="inline-flex items-center gap-1 px-4 py-2 ${btnClass} text-xs font-bold rounded-lg transition">
              ${ctaText}
              <i data-lucide="external-link" class="w-3 h-3"></i>
            </a>
          </div>
        </div>
      </div>
    `
  },
}

// Export for global use
window.DashboardUtils = DashboardUtils

// Shorthand global functions for backwards compatibility
window.formatTimeAgo = DashboardUtils.formatTimeAgo
window.openMessageModal = DashboardUtils.openMessageModal
window.closeMessageModal = DashboardUtils.closeMessageModal
window.showToast = DashboardUtils.showToast
window.hideToast = DashboardUtils.hideToast
window.trackAdClick = DashboardUtils.trackAdClick
