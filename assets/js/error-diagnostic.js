/**
 * Error Diagnostic System for iTransfer Dashboard
 * Real-time error tracking, monitoring, and display system
 * Tracks: Network errors, image loading failures, API errors, console errors
 */

class ErrorDiagnostic {
  constructor() {
    this.errors = []
    this.networkErrors = []
    this.imageErrors = []
    this.apiErrors = []
    this.isOpen = false
    this.basePath = window.BASE_PATH || ""
    this.maxErrors = 50
    this.init()
  }

  init() {
    this.createUI()
    this.interceptConsoleErrors()
    this.interceptFetchErrors()
    this.monitorImageErrors()
    this.startHealthChecks()
  }

  createUI() {
    // Create floating diagnostic button
    const button = document.createElement("button")
    button.id = "diagnostic-toggle"
    button.className =
      "fixed bottom-24 right-4 z-50 w-12 h-12 bg-red-500 hover:bg-red-600 text-white rounded-full shadow-lg flex items-center justify-center transition-all hidden"
    button.innerHTML = `
      <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
      </svg>
      <span id="error-count-badge" class="absolute -top-1 -right-1 w-6 h-6 bg-white text-red-600 text-xs font-bold flex items-center justify-center rounded-full border-2 border-red-500">0</span>
    `
    button.onclick = () => this.togglePanel()
    document.body.appendChild(button)

    // Create diagnostic panel
    const panel = document.createElement("div")
    panel.id = "diagnostic-panel"
    panel.className = "fixed inset-0 bg-black/50 z-50 hidden"
    panel.innerHTML = `
      <div class="absolute right-0 top-0 bottom-0 w-full md:w-[600px] bg-white shadow-2xl flex flex-col">
        <!-- Header -->
        <div class="bg-gradient-to-r from-red-600 to-red-700 text-white p-4 flex items-center justify-between">
          <div class="flex items-center gap-3">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
            </svg>
            <div>
              <h2 class="text-lg font-bold">Error Diagnostics</h2>
              <p class="text-xs text-red-100">Real-time system monitoring</p>
            </div>
          </div>
          <div class="flex items-center gap-2">
            <button onclick="window.errorDiagnostic.exportLog()" class="p-2 hover:bg-red-800 rounded-lg transition" title="Export Log">
              <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
              </svg>
            </button>
            <button onclick="window.errorDiagnostic.clearErrors()" class="p-2 hover:bg-red-800 rounded-lg transition" title="Clear All">
              <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
              </svg>
            </button>
            <button onclick="window.errorDiagnostic.togglePanel()" class="p-2 hover:bg-red-800 rounded-lg transition">
              <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
              </svg>
            </button>
          </div>
        </div>

        <!-- System Status -->
        <div id="system-status" class="p-4 bg-gray-50 border-b">
          <div class="grid grid-cols-3 gap-3">
            <div class="bg-white rounded-lg p-3 border border-gray-200">
              <div class="flex items-center justify-between mb-1">
                <span class="text-xs text-gray-600 font-semibold">Images</span>
                <div id="status-images" class="w-2 h-2 rounded-full bg-gray-400"></div>
              </div>
              <p id="count-images" class="text-lg font-black text-gray-900">0</p>
            </div>
            <div class="bg-white rounded-lg p-3 border border-gray-200">
              <div class="flex items-center justify-between mb-1">
                <span class="text-xs text-gray-600 font-semibold">API Calls</span>
                <div id="status-api" class="w-2 h-2 rounded-full bg-gray-400"></div>
              </div>
              <p id="count-api" class="text-lg font-black text-gray-900">0</p>
            </div>
            <div class="bg-white rounded-lg p-3 border border-gray-200">
              <div class="flex items-center justify-between mb-1">
                <span class="text-xs text-gray-600 font-semibold">Errors</span>
                <div id="status-errors" class="w-2 h-2 rounded-full bg-gray-400"></div>
              </div>
              <p id="count-errors" class="text-lg font-black text-gray-900">0</p>
            </div>
          </div>
        </div>

        <!-- Error List -->
        <div class="flex-1 overflow-y-auto">
          <div id="error-list" class="p-4 space-y-3">
            <div class="text-center py-12 text-gray-400">
              <svg class="w-16 h-16 mx-auto mb-4 opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
              </svg>
              <p class="font-semibold">No errors detected</p>
              <p class="text-sm mt-1">System is running smoothly</p>
            </div>
          </div>
        </div>
      </div>
    `
    panel.onclick = (e) => {
      if (e.target === panel) this.togglePanel()
    }
    document.body.appendChild(panel)
  }

  interceptConsoleErrors() {
    const originalError = console.error
    console.error = (...args) => {
      originalError.apply(console, args)
      const errorMessage = args.map((arg) => (typeof arg === "object" ? JSON.stringify(arg) : String(arg))).join(" ")
      this.addError({
        type: "console",
        severity: "error",
        message: errorMessage,
        timestamp: new Date().toISOString(),
      })
    }

    window.addEventListener("error", (event) => {
      this.addError({
        type: "runtime",
        severity: "critical",
        message: event.message,
        file: event.filename,
        line: event.lineno,
        column: event.colno,
        timestamp: new Date().toISOString(),
      })
    })

    window.addEventListener("unhandledrejection", (event) => {
      this.addError({
        type: "promise",
        severity: "critical",
        message: event.reason?.message || String(event.reason),
        timestamp: new Date().toISOString(),
      })
    })
  }

  interceptFetchErrors() {
    const originalFetch = window.fetch
    window.fetch = async (...args) => {
      const [url, options] = args
      const startTime = Date.now()

      try {
        const response = await originalFetch(...args)
        const duration = Date.now() - startTime

        // Track all API calls
        this.trackAPICall(url, response.status, duration)

        if (!response.ok) {
          this.addError({
            type: "api",
            severity: response.status >= 500 ? "critical" : "warning",
            message: `HTTP ${response.status}: ${response.statusText}`,
            url: url,
            status: response.status,
            duration: duration,
            timestamp: new Date().toISOString(),
          })
        }

        return response
      } catch (error) {
        const duration = Date.now() - startTime
        this.addError({
          type: "network",
          severity: "critical",
          message: error.message,
          url: url,
          duration: duration,
          timestamp: new Date().toISOString(),
        })
        throw error
      }
    }
  }

  monitorImageErrors() {
    // Monitor all images on page load
    document.addEventListener(
      "error",
      (e) => {
        if (e.target.tagName === "IMG") {
          this.addError({
            type: "image",
            severity: "warning",
            message: `Failed to load image`,
            url: e.target.src,
            alt: e.target.alt || "No alt text",
            timestamp: new Date().toISOString(),
          })
        }
      },
      true,
    )
  }

  startHealthChecks() {
    // Check critical endpoints every 30 seconds
    setInterval(() => this.checkEndpointHealth(), 30000)
    this.checkEndpointHealth()
  }

  async checkEndpointHealth() {
    const endpoints = [
      { name: "Image Server", url: `${this.basePath}/serve-image.php?path=%2Fassets%2Fimages%2Favatars%2Fmale.webp` },
      { name: "Feed API", url: `${this.basePath}/api/transfer/feed.php` },
    ]

    for (const endpoint of endpoints) {
      try {
        const response = await fetch(endpoint.url)
        if (!response.ok) {
          console.log(`[v0] Health check failed for ${endpoint.name}: ${response.status}`)
        }
      } catch (error) {
        console.log(`[v0] Health check error for ${endpoint.name}:`, error)
      }
    }
  }

  trackAPICall(url, status, duration) {
    this.apiErrors.push({ url, status, duration, timestamp: Date.now() })
    if (this.apiErrors.length > 100) this.apiErrors.shift()
    this.updateCounts()
  }

  addError(error) {
    this.errors.unshift(error)
    if (this.errors.length > this.maxErrors) this.errors.pop()

    // Categorize
    if (error.type === "image") {
      this.imageErrors.unshift(error)
      if (this.imageErrors.length > 20) this.imageErrors.pop()
    }

    this.updateUI()
    this.showButton()
  }

  showButton() {
    const button = document.getElementById("diagnostic-toggle")
    const badge = document.getElementById("error-count-badge")
    if (button && this.errors.length > 0) {
      button.classList.remove("hidden")
      if (badge) {
        badge.textContent = this.errors.length > 99 ? "99+" : this.errors.length
      }
    }
  }

  updateUI() {
    this.updateCounts()
    this.renderErrorList()
  }

  updateCounts() {
    // Update status indicators
    const imageCount = this.imageErrors.length
    const apiCount = this.apiErrors.filter((a) => a.status >= 400).length
    const errorCount = this.errors.length

    document.getElementById("count-images").textContent = imageCount
    document.getElementById("count-api").textContent = apiCount
    document.getElementById("count-errors").textContent = errorCount

    // Update status dots
    this.updateStatusDot("status-images", imageCount)
    this.updateStatusDot("status-api", apiCount)
    this.updateStatusDot("status-errors", errorCount)
  }

  updateStatusDot(id, count) {
    const dot = document.getElementById(id)
    if (dot) {
      dot.className =
        "w-2 h-2 rounded-full " + (count === 0 ? "bg-green-500" : count < 5 ? "bg-yellow-500" : "bg-red-500")
    }
  }

  renderErrorList() {
    const list = document.getElementById("error-list")
    if (!list) return

    if (this.errors.length === 0) {
      list.innerHTML = `
        <div class="text-center py-12 text-gray-400">
          <svg class="w-16 h-16 mx-auto mb-4 opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
          </svg>
          <p class="font-semibold">No errors detected</p>
          <p class="text-sm mt-1">System is running smoothly</p>
        </div>
      `
      return
    }

    list.innerHTML = this.errors.map((error, index) => this.renderErrorCard(error, index)).join("")
  }

  renderErrorCard(error, index) {
    const severityColors = {
      critical: { bg: "bg-red-50", border: "border-red-200", text: "text-red-700", badge: "bg-red-600" },
      error: { bg: "bg-orange-50", border: "border-orange-200", text: "text-orange-700", badge: "bg-orange-600" },
      warning: { bg: "bg-yellow-50", border: "border-yellow-200", text: "text-yellow-700", badge: "bg-yellow-600" },
    }

    const colors = severityColors[error.severity] || severityColors.warning

    const typeIcons = {
      image: `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>`,
      api: `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l3 3-3 3m5 0h3M5 20h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>`,
      network: `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 10-9.78 2.096A4.001 4.001 0 003 15z"></path>`,
      console: `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l3 3-3 3m5 0h3M5 20h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>`,
      runtime: `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>`,
      promise: `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>`,
    }

    const icon = typeIcons[error.type] || typeIcons.console

    const time = new Date(error.timestamp).toLocaleTimeString()

    return `
      <div class="${colors.bg} ${colors.border} border rounded-lg p-4">
        <div class="flex items-start gap-3">
          <div class="shrink-0">
            <svg class="w-5 h-5 ${colors.text}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              ${icon}
            </svg>
          </div>
          <div class="flex-1 min-w-0">
            <div class="flex items-center gap-2 mb-2">
              <span class="${colors.badge} text-white text-xs font-bold px-2 py-0.5 rounded uppercase">${error.type}</span>
              <span class="text-xs ${colors.text} font-medium">${time}</span>
            </div>
            <p class="font-semibold ${colors.text} text-sm mb-1">${this.escapeHtml(error.message)}</p>
            ${error.url ? `<p class="text-xs ${colors.text} opacity-75 break-all">${this.escapeHtml(error.url)}</p>` : ""}
            ${error.status ? `<p class="text-xs ${colors.text} opacity-75">Status: ${error.status}</p>` : ""}
            ${error.duration ? `<p class="text-xs ${colors.text} opacity-75">Duration: ${error.duration}ms</p>` : ""}
            ${error.file ? `<p class="text-xs ${colors.text} opacity-75">${error.file}:${error.line}:${error.column}</p>` : ""}
          </div>
          <button onclick="window.errorDiagnostic.copyError(${index})" class="shrink-0 p-1 hover:bg-white rounded transition" title="Copy details">
            <svg class="w-4 h-4 ${colors.text}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"></path>
            </svg>
          </button>
        </div>
      </div>
    `
  }

  escapeHtml(text) {
    const div = document.createElement("div")
    div.textContent = text
    return div.innerHTML
  }

  togglePanel() {
    const panel = document.getElementById("diagnostic-panel")
    if (panel) {
      this.isOpen = !this.isOpen
      panel.classList.toggle("hidden")
    }
  }

  clearErrors() {
    if (confirm("Clear all error logs?")) {
      this.errors = []
      this.imageErrors = []
      this.networkErrors = []
      this.updateUI()
      const button = document.getElementById("diagnostic-toggle")
      if (button) button.classList.add("hidden")
    }
  }

  copyError(index) {
    const error = this.errors[index]
    if (error) {
      const text = JSON.stringify(error, null, 2)
      navigator.clipboard.writeText(text).then(
        () => alert("Error details copied to clipboard!"),
        () => alert("Failed to copy"),
      )
    }
  }

  exportLog() {
    const log = {
      timestamp: new Date().toISOString(),
      userAgent: navigator.userAgent,
      url: window.location.href,
      errors: this.errors,
      imageErrors: this.imageErrors,
      apiErrors: this.apiErrors,
    }

    const blob = new Blob([JSON.stringify(log, null, 2)], { type: "application/json" })
    const url = URL.createObjectURL(blob)
    const a = document.createElement("a")
    a.href = url
    a.download = `error-log-${Date.now()}.json`
    a.click()
    URL.revokeObjectURL(url)
  }
}

// Initialize on page load
if (document.readyState === "loading") {
  document.addEventListener("DOMContentLoaded", () => {
    window.errorDiagnostic = new ErrorDiagnostic()
  })
} else {
  window.errorDiagnostic = new ErrorDiagnostic()
}
