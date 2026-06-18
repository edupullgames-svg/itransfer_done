/**
 * Enterprise Chat System with Real-time Features
 */

class ChatSystem {
  constructor() {
    this.currentConversationId = null
    this.currentReceiverId = null
    this.messagePollingInterval = null
    this.typingTimeout = null
    this.lastMessageCount = 0
    this.searchQuery = ""

    this.init()
  }

  init() {
    this.setupEventListeners()
    this.startMessagePolling()
    this.setupSearchFunctionality()
    this.setupMobileToggle()
  }

  setupEventListeners() {
    // Send message on button click
    const sendBtn = document.getElementById("sendMessageBtn")
    if (sendBtn) {
      sendBtn.addEventListener("click", () => this.sendMessage())
    }

    // Send message on Enter key
    const messageInput = document.getElementById("messageInput")
    if (messageInput) {
      messageInput.addEventListener("keypress", (e) => {
        if (e.key === "Enter" && !e.shiftKey) {
          e.preventDefault()
          this.sendMessage()
        }
      })

      // Typing indicator
      messageInput.addEventListener("input", () => {
        this.handleTyping()
      })
    }

    // Conversation click handlers
    document.querySelectorAll(".conversation-item").forEach((item) => {
      item.addEventListener("click", (e) => {
        const conversationId = item.dataset.conversationId
        const receiverId = item.dataset.receiverId
        this.loadConversation(conversationId, receiverId)
      })
    })
  }

  setupSearchFunctionality() {
    const searchInput = document.getElementById("conversationSearch")
    if (searchInput) {
      searchInput.addEventListener("input", (e) => {
        this.searchQuery = e.target.value.toLowerCase()
        this.filterConversations()
        this.highlightMessagesInCurrentChat()
      })
    }
  }

  filterConversations() {
    document.querySelectorAll(".conversation-item").forEach((item) => {
      const name = item.querySelector(".font-semibold")?.textContent.toLowerCase() || ""
      const lastMessage = item.querySelector(".text-sm.text-gray-600")?.textContent.toLowerCase() || ""

      if (name.includes(this.searchQuery) || lastMessage.includes(this.searchQuery)) {
        item.style.display = "block"
      } else {
        item.style.display = "none"
      }
    })
  }

  highlightMessagesInCurrentChat() {
    const messagesContainer = document.getElementById("messagesContainer")
    if (!messagesContainer || !this.searchQuery) {
      // Remove all highlights if search is empty
      document.querySelectorAll(".message-highlight").forEach((el) => {
        el.outerHTML = el.textContent
      })
      return
    }

    messagesContainer.querySelectorAll(".message-bubble").forEach((bubble) => {
      const originalText = bubble.textContent
      if (this.searchQuery && originalText.toLowerCase().includes(this.searchQuery)) {
        const regex = new RegExp(`(${this.searchQuery})`, "gi")
        bubble.innerHTML = originalText.replace(regex, '<span class="message-highlight">$1</span>')
      }
    })
  }

  setupMobileToggle() {
    const toggleBtn = document.getElementById("mobileSidebarToggle")
    const sidebar = document.querySelector(".chat-sidebar")

    if (toggleBtn && sidebar) {
      toggleBtn.addEventListener("click", () => {
        sidebar.classList.toggle("open")
      })

      // Close sidebar when conversation is selected on mobile
      if (window.innerWidth <= 768) {
        document.querySelectorAll(".conversation-item").forEach((item) => {
          item.addEventListener("click", () => {
            sidebar.classList.remove("open")
          })
        })
      }
    }
  }

  loadConversation(conversationId, receiverId) {
    this.currentConversationId = conversationId
    this.currentReceiverId = receiverId

    // Update active state
    document.querySelectorAll(".conversation-item").forEach((item) => {
      item.classList.remove("active")
    })
    event.currentTarget?.classList.add("active")

    // Load messages
    this.fetchMessages()
  }

  async fetchMessages() {
    if (!this.currentConversationId) return

    try {
      const response = await fetch(`/api/messages/get.php?conversation_id=${this.currentConversationId}`)
      const data = await response.json()

      if (data.success) {
        this.renderMessages(data.messages)
        this.markMessagesAsRead()
      }
    } catch (error) {
      console.error("Error fetching messages:", error)
    }
  }

  renderMessages(messages) {
    const container = document.getElementById("messagesContainer")
    if (!container) return

    const currentUserId = container.dataset.currentUserId

    container.innerHTML = messages
      .map((msg) => {
        const isSent = msg.sender_id == currentUserId
        const bubbleClass = isSent ? "sent" : "received"

        return `
                <div class="flex ${isSent ? "justify-end" : "justify-start"} mb-4">
                    <div class="message-bubble ${bubbleClass}">
                        <div>${this.escapeHtml(msg.content)}</div>
                        <div class="message-timestamp text-right">
                            ${this.formatTime(msg.created_at)}
                            ${isSent && msg.is_read ? '<span class="ml-1">✓✓</span>' : ""}
                        </div>
                    </div>
                </div>
            `
      })
      .join("")

    // Scroll to bottom
    container.scrollTop = container.scrollHeight

    // Apply search highlighting if active
    if (this.searchQuery) {
      this.highlightMessagesInCurrentChat()
    }

    this.lastMessageCount = messages.length
  }

  async sendMessage() {
    const input = document.getElementById("messageInput")
    const content = input?.value.trim()

    if (!content || !this.currentReceiverId) return

    const sendBtn = document.getElementById("sendMessageBtn")
    if (sendBtn) sendBtn.disabled = true

    try {
      const response = await fetch("/api/messages/send.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          receiver_id: this.currentReceiverId,
          content: content,
        }),
      })

      const data = await response.json()

      if (data.success) {
        input.value = ""
        this.fetchMessages()

        // Update conversation list
        this.updateConversationPreview(content)
      } else if (data.limit_reached) {
        this.showUpgradeModal(data)
      } else {
        alert(data.message || "Failed to send message")
      }
    } catch (error) {
      console.error("Error sending message:", error)
      alert("Failed to send message")
    } finally {
      if (sendBtn) sendBtn.disabled = false
    }
  }

  updateConversationPreview(lastMessage) {
    const activeConversation = document.querySelector(".conversation-item.active")
    if (activeConversation) {
      const preview = activeConversation.querySelector(".text-sm.text-gray-600")
      if (preview) {
        preview.textContent = lastMessage.substring(0, 50) + (lastMessage.length > 50 ? "..." : "")
      }
    }
  }

  handleTyping() {
    // Show typing indicator to other user (requires WebSocket for real implementation)
    // For now, this is a placeholder for future WebSocket integration

    clearTimeout(this.typingTimeout)

    this.typingTimeout = setTimeout(() => {
      // Stop typing indicator after 2 seconds of inactivity
    }, 2000)
  }

  showTypingIndicator(show = true) {
    const container = document.getElementById("messagesContainer")
    if (!container) return

    const existingIndicator = container.querySelector(".typing-indicator")

    if (show && !existingIndicator) {
      const indicator = document.createElement("div")
      indicator.className = "typing-indicator"
      indicator.innerHTML = `
                <div class="typing-dot"></div>
                <div class="typing-dot"></div>
                <div class="typing-dot"></div>
            `
      container.appendChild(indicator)
      container.scrollTop = container.scrollHeight
    } else if (!show && existingIndicator) {
      existingIndicator.remove()
    }
  }

  startMessagePolling() {
    // Poll for new messages every 5 seconds when conversation is active
    this.messagePollingInterval = setInterval(() => {
      if (this.currentConversationId) {
        this.checkForNewMessages()
      }
    }, 5000)
  }

  async checkForNewMessages() {
    try {
      const response = await fetch(`/api/messages/get.php?conversation_id=${this.currentConversationId}`)
      const data = await response.json()

      if (data.success && data.messages.length > this.lastMessageCount) {
        this.renderMessages(data.messages)
      }
    } catch (error) {
      console.error("Error polling messages:", error)
    }
  }

  async markMessagesAsRead() {
    if (!this.currentConversationId) return

    try {
      await fetch("/api/messages/mark-read.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          conversation_id: this.currentConversationId,
        }),
      })
    } catch (error) {
      console.error("Error marking messages as read:", error)
    }
  }

  showUpgradeModal(data) {
    window.location.href = data.upgrade_url || "/dashboard/subscription/checkout"
  }

  escapeHtml(text) {
    const div = document.createElement("div")
    div.textContent = text
    return div.innerHTML
  }

  formatTime(timestamp) {
    const date = new Date(timestamp)
    const now = new Date()
    const diff = now - date

    if (diff < 60000) return "Just now"
    if (diff < 3600000) return Math.floor(diff / 60000) + "m ago"
    if (diff < 86400000) return Math.floor(diff / 3600000) + "h ago"

    return date.toLocaleTimeString("en-US", { hour: "2-digit", minute: "2-digit" })
  }

  destroy() {
    if (this.messagePollingInterval) {
      clearInterval(this.messagePollingInterval)
    }
    if (this.typingTimeout) {
      clearTimeout(this.typingTimeout)
    }
  }
}

// Initialize chat system when DOM is ready
document.addEventListener("DOMContentLoaded", () => {
  window.chatSystem = new ChatSystem()
})
