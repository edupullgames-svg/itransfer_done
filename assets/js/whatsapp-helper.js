/**
 * WhatsApp Helper
 * Utility functions for WhatsApp integration
 */

const WhatsAppHelper = {
  /**
   * Format phone number for WhatsApp
   */
  formatPhoneNumber(phone) {
    // Remove all non-numeric characters except +
    let cleaned = phone.replace(/[^0-9+]/g, "")

    // If starts with 00, replace with +
    if (cleaned.startsWith("00")) {
      cleaned = "+" + cleaned.substring(2)
    }

    // If doesn't start with +, assume Namibia code
    if (!cleaned.startsWith("+")) {
      cleaned = "+264" + cleaned
    }

    return cleaned
  },

  /**
   * Build WhatsApp URL
   */
  buildWhatsAppUrl(phone, message) {
    const formattedPhone = this.formatPhoneNumber(phone)
    const encodedMessage = encodeURIComponent(message)
    return `https://wa.me/${formattedPhone}?text=${encodedMessage}`
  },

  /**
   * Get time-based greeting
   */
  getGreeting() {
    const hour = new Date().getHours()
    if (hour < 12) return "Good morning"
    if (hour < 17) return "Good afternoon"
    return "Good evening"
  },

  /**
   * Replace placeholders in template
   */
  replacePlaceholders(template, data) {
    let message = template

    const replacements = {
      "{{name}}": data.name || "User",
      "{{greeting}}": this.getGreeting(),
      "{{email}}": data.email || "",
      "{{phone}}": data.phone || "",
      "{{current_plan}}": data.plan ? data.plan.charAt(0).toUpperCase() + data.plan.slice(1) : "Free",
      "{{new_plan}}": data.new_plan || "",
      "{{upgrade_url}}": data.upgrade_url || window.location.origin + "/pricing",
      "{{profile_url}}": data.profile_url || window.location.origin + "/dashboard/profile",
      "{{documents_url}}": data.documents_url || window.location.origin + "/dashboard/documents",
      "{{match_url}}": data.match_url || window.location.origin + "/dashboard",
      "{{match_details}}": data.match_details || "",
      "{{missing_documents}}": data.missing_documents || "",
      "{{plan_benefits}}": data.plan_benefits || "",
      "{{message}}": data.custom_message || "",
    }

    for (const [placeholder, value] of Object.entries(replacements)) {
      message = message.replace(new RegExp(placeholder, "g"), value)
    }

    return message
  },

  /**
   * Send WhatsApp message (opens WhatsApp Web/App)
   */
  send(phone, message, callback) {
    const url = this.buildWhatsAppUrl(phone, message)

    // Open in new window
    const whatsappWindow = window.open(url, "_blank")

    // Check if popup was blocked
    if (!whatsappWindow || whatsappWindow.closed || typeof whatsappWindow.closed == "undefined") {
      // Popup blocked, try direct navigation
      window.location.href = url
    }

    // Call callback after short delay (assuming message was sent)
    if (callback && typeof callback === "function") {
      setTimeout(callback, 2000)
    }
  },

  /**
   * Validate phone number
   */
  isValidPhone(phone) {
    const cleaned = phone.replace(/[^0-9+]/g, "")
    return cleaned.length >= 10 && cleaned.length <= 15
  },
}

// Export for use in other scripts
if (typeof module !== "undefined" && module.exports) {
  module.exports = WhatsAppHelper
}
