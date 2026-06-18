/**
 * CSRF Helper for JavaScript
 * Automatically adds CSRF tokens to all AJAX requests
 */

;(() => {
  // Get CSRF token from meta tag or page
  function getCsrfToken() {
    const metaToken = document.querySelector('meta[name="csrf-token"]')
    if (metaToken) {
      return metaToken.getAttribute("content")
    }

    const inputToken = document.querySelector('input[name="csrf_token"]')
    if (inputToken) {
      return inputToken.value
    }

    return null
  }

  function updateCsrfToken(newToken) {
    if (!newToken) return

    window.csrfToken = newToken

    const metaToken = document.querySelector('meta[name="csrf-token"]')
    if (metaToken) {
      metaToken.setAttribute("content", newToken)
    }

    console.log("[Security] CSRF token refreshed")
  }

  window.csrfToken = getCsrfToken()
  window.updateCsrfToken = updateCsrfToken

  // Intercept fetch requests
  const originalFetch = window.fetch
  window.fetch = (url, options = {}) => {
    if (!url.startsWith("http") || url.startsWith(window.location.origin)) {
      const method = (options.method || "GET").toUpperCase()

      if (["POST", "PUT", "PATCH", "DELETE"].includes(method)) {
        const token = window.csrfToken || getCsrfToken()

        if (token) {
          if (
            options.headers &&
            (options.headers["Content-Type"] === "application/json" ||
              options.headers["content-type"] === "application/json")
          ) {
            if (options.body && typeof options.body === "string") {
              try {
                const body = JSON.parse(options.body)
                body.csrf_token = token
                options.body = JSON.stringify(body)
              } catch (e) {
                console.error("[Security] Failed to add CSRF token to JSON body", e)
              }
            }
          } else {
            if (options.body instanceof FormData) {
              options.body.append("csrf_token", token)
            } else {
              const formData = new FormData()
              formData.append("csrf_token", token)

              if (options.body) {
                const params = new URLSearchParams(options.body)
                for (const [key, value] of params) {
                  formData.append(key, value)
                }
              }

              options.body = formData
            }
          }
        } else {
          console.warn("[Security] No CSRF token available for request")
        }
      }
    }

    return originalFetch(url, options).then((response) => {
      if (response.ok && response.headers.get("content-type")?.includes("application/json")) {
        return response
          .clone()
          .json()
          .then((data) => {
            if (data.csrf_token) {
              updateCsrfToken(data.csrf_token)
            }
            return response
          })
          .catch(() => response)
      }
      return response
    })
  }

  // Intercept XMLHttpRequest
  const originalOpen = XMLHttpRequest.prototype.open
  const originalSend = XMLHttpRequest.prototype.send

  XMLHttpRequest.prototype.open = function (method, url, ...args) {
    this._method = method.toUpperCase()
    this._url = url
    return originalOpen.apply(this, [method, url, ...args])
  }

  XMLHttpRequest.prototype.send = function (data) {
    if (["POST", "PUT", "PATCH", "DELETE"].includes(this._method)) {
      const token = window.csrfToken || getCsrfToken()

      if (token) {
        if (data instanceof FormData) {
          data.append("csrf_token", token)
        } else if (typeof data === "string") {
          try {
            const jsonData = JSON.parse(data)
            jsonData.csrf_token = token
            data = JSON.stringify(jsonData)
          } catch (e) {
            const params = new URLSearchParams(data)
            params.append("csrf_token", token)
            data = params.toString()
          }
        }
      }
    }

    return originalSend.apply(this, [data])
  }

  // Add token to all forms on submit
  document.addEventListener("submit", (e) => {
    const form = e.target

    if (form.method.toUpperCase() !== "GET") {
      const existingToken = form.querySelector('input[name="csrf_token"]')

      if (!existingToken) {
        const token = window.csrfToken || getCsrfToken()

        if (token) {
          const input = document.createElement("input")
          input.type = "hidden"
          input.name = "csrf_token"
          input.value = token
          form.appendChild(input)
        }
      }
    }
  })

  window.apiCall = async (url, options = {}) => {
    const token = window.csrfToken || getCsrfToken()

    const defaultOptions = {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
      },
      ...options,
    }

    if (defaultOptions.body && typeof defaultOptions.body === "object") {
      defaultOptions.body = JSON.stringify({
        ...defaultOptions.body,
        csrf_token: token,
      })
    }

    try {
      const response = await fetch(url, defaultOptions)
      const data = await response.json()

      if (data.csrf_token) {
        updateCsrfToken(data.csrf_token)
      }

      return data
    } catch (error) {
      console.error("[API] Request failed:", error)
      throw error
    }
  }

  console.log("[Security] CSRF protection initialized with auto-refresh")
})()
