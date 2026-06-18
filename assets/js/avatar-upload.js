/**
 * Avatar Upload Handler - Real-time profile picture upload
 * Handles file selection, upload, and UI updates
 */

const BASE_PATH = "/your/base/path" // Declare BASE_PATH variable here

function uploadAvatar(input) {
  const file = input.files[0]

  if (!file) {
    console.log("[v0] No file selected")
    return
  }

  // Validate file type
  const allowedTypes = ["image/jpeg", "image/jpg", "image/png", "image/gif", "image/webp"]
  if (!allowedTypes.includes(file.type)) {
    showError("Please select a valid image file (JPG, PNG, GIF, or WEBP)")
    input.value = ""
    return
  }

  // Validate file size (5MB max)
  const maxSize = 5 * 1024 * 1024
  if (file.size > maxSize) {
    showError("File is too large. Maximum size is 5MB.")
    input.value = ""
    return
  }

  // Show loading state
  const avatarDisplay = document.getElementById("user-avatar-display")
  const originalSrc = avatarDisplay ? avatarDisplay.src : null

  if (avatarDisplay) {
    avatarDisplay.style.opacity = "0.5"
  }

  showInfo("Uploading profile picture...")

  // Create form data
  const formData = new FormData()
  formData.append("avatar", file)

  // Upload via fetch API
  fetch(BASE_PATH + "/api/user/upload-avatar.php", {
    method: "POST",
    body: formData,
  })
    .then((response) => response.json())
    .then((data) => {
      console.log("[v0] Avatar upload response:", data)

      if (data.success) {
        // Update all avatar images on the page
        updateAllAvatars(data.avatar_url)
        showSuccess("Profile picture updated successfully!")

        // Reload page after 1 second to ensure all avatars are updated
        setTimeout(() => {
          window.location.reload()
        }, 1000)
      } else {
        showError(data.message || "Failed to upload profile picture")
        if (avatarDisplay && originalSrc) {
          avatarDisplay.src = originalSrc
          avatarDisplay.style.opacity = "1"
        }
      }
    })
    .catch((error) => {
      console.error("[v0] Avatar upload error:", error)
      showError("Network error: Could not upload profile picture")
      if (avatarDisplay && originalSrc) {
        avatarDisplay.src = originalSrc
        avatarDisplay.style.opacity = "1"
      }
    })
    .finally(() => {
      // Clear input to allow re-uploading same file
      input.value = ""
    })
}

function updateAllAvatars(newUrl) {
  console.log("[v0] Updating all avatars to:", newUrl)

  // Update main avatar display
  const mainAvatar = document.getElementById("user-avatar-display")
  if (mainAvatar) {
    mainAvatar.src = newUrl
    mainAvatar.style.opacity = "1"
  }

  // Update all other avatar instances on the page
  document.querySelectorAll('img[alt*="Profile"], img[src*="avatar"]').forEach((img) => {
    // Only update user's own avatars, not other users'
    if (img.id === "user-avatar-display" || img.closest("[data-user-avatar]")) {
      img.src = newUrl
      img.style.opacity = "1"
    }
  })
}

function showSuccess(message) {
  showNotification(message, "success")
}

function showError(message) {
  showNotification(message, "error")
}

function showInfo(message) {
  showNotification(message, "info")
}

function showNotification(message, type = "info") {
  // Remove existing notifications
  const existingNotification = document.getElementById("upload-notification")
  if (existingNotification) {
    existingNotification.remove()
  }

  // Create notification element
  const notification = document.createElement("div")
  notification.id = "upload-notification"
  notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        z-index: 10000;
        padding: 16px 24px;
        border-radius: 12px;
        font-weight: 600;
        box-shadow: 0 10px 40px rgba(0,0,0,0.2);
        animation: slideIn 0.3s ease-out;
        max-width: 400px;
    `

  const colors = {
    success: { bg: "#10b981", text: "#ffffff" },
    error: { bg: "#ef4444", text: "#ffffff" },
    info: { bg: "#3b82f6", text: "#ffffff" },
  }

  const color = colors[type] || colors.info
  notification.style.backgroundColor = color.bg
  notification.style.color = color.text

  notification.textContent = message
  document.body.appendChild(notification)

  // Add slide-in animation
  const style = document.createElement("style")
  style.textContent = `
        @keyframes slideIn {
            from {
                transform: translateX(400px);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
    `
  document.head.appendChild(style)

  // Auto-remove after 4 seconds
  setTimeout(() => {
    notification.style.animation = "slideOut 0.3s ease-out"
    notification.style.transform = "translateX(400px)"
    notification.style.opacity = "0"
    setTimeout(() => notification.remove(), 300)
  }, 4000)
}

// Initialize on page load
document.addEventListener("DOMContentLoaded", () => {
  console.log("[v0] Avatar upload handler initialized")
})
