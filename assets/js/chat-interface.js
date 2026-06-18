class ChatInterface {
  constructor(config) {
    this.userId = config.userId
    this.isPremium = config.isPremium
    this.isStandard = config.isStandard

    this.currentConversationId = null
    this.currentReceiverId = null
    this.currentReceiverName = ""
    this.currentReceiverAvatar = ""

    this.messagePolling = null
    this.lastMessageCount = 0

    this.init()
  }

  init() {
    this.loadConversations()
    this.setupEventListeners()
    this.startPolling()
  }

  setupEventListeners() {
    // Search conversations
    const searchInput = document.getElementById("search-conversations")
    if (searchInput) {
      searchInput.addEventListener("input", (e) => this.filterConversations(e.target.value))
    }

    // Message form submission
    const messageForm = document.getElementById("message-form")
    if (messageForm) {
      messageForm.addEventListener("submit", (e) => {
        e.preventDefault()
        this.sendMessage()
      })
    }

    // Auto-resize textarea
    const messageInput = document.getElementById("message-input")
    if (messageInput) {
      messageInput.addEventListener("input", (e) => {
        e.target.style.height = "auto"
        e.target.style.height = e.target.scrollHeight + "px"
      })

      // Send on Enter (not Shift+Enter)
      messageInput.addEventListener("keydown", (e) => {
        if (e.key === "Enter" && !e.shiftKey) {
          e.preventDefault()
          this.sendMessage()
        }
      })
    }

    // Show scroll to bottom button when scrolling up
    const messagesContainer = document.getElementById("messages-container")
    if (messagesContainer) {
      messagesContainer.addEventListener("scroll", () => {
        const scrollBtn = document.getElementById("scroll-to-bottom")
        const isAtBottom =
          messagesContainer.scrollHeight - messagesContainer.scrollTop - messagesContainer.clientHeight < 100

        if (scrollBtn) {
          scrollBtn.classList.toggle("hidden", isAtBottom)
        }
      })
    }

    // Offer form submission
    const offerForm = document.getElementById("offer-form")
    if (offerForm) {
      offerForm.addEventListener("submit", (e) => {
        e.preventDefault()
        this.submitOffer()
      })
    }
  }

  async loadConversations() {
    try {
      const response = await fetch(`/api/messages/conversations.php`)
      const data = await response.json()

      if (data.success) {
        this.renderConversations(data.conversations)
      }
    } catch (error) {
      console.error("[v0] Error loading conversations:", error)
    }
  }

  renderConversations(conversations) {
    const listContainer = document.getElementById("conversations-list")

    if (!conversations || conversations.length === 0) {
      listContainer.innerHTML = `
                <div class="empty-state-text" style="padding: 32px; text-align: center; color: #6b7280;">
                    No conversations yet. Start chatting with matches!
                </div>
            `
      return
    }

    listContainer.innerHTML = conversations
      .map(
        (conv) => `
            <div class="conversation-item" data-conversation-id="${conv.conversation_id}" data-receiver-id="${conv.other_user_id}" data-receiver-name="${this.escapeHtml(conv.other_user_name)}" data-receiver-avatar="${conv.other_user_avatar || ""}">
                <div class="conversation-avatar-wrapper">
                    <img src="${conv.other_user_avatar || "/assets/images/avatars/male.webp"}" alt="${this.escapeHtml(conv.other_user_name)}" class="conversation-avatar" />
                    ${conv.is_online ? '<span class="conversation-status"></span>' : ""}
                </div>
                <div class="conversation-content">
                    <div class="conversation-header">
                        <span class="conversation-name">${this.escapeHtml(conv.other_user_name)}</span>
                        <span class="conversation-time">${this.formatTime(conv.last_message_time)}</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <p class="conversation-preview">${this.escapeHtml(conv.last_message || "No messages yet")}</p>
                        ${conv.unread_count > 0 ? `<span class="conversation-unread">${conv.unread_count}</span>` : ""}
                    </div>
                </div>
            </div>
        `,
      )
      .join("")

    // Attach click handlers
    document.querySelectorAll(".conversation-item").forEach((item) => {
      item.addEventListener("click", () => {
        const conversationId = item.dataset.conversationId
        const receiverId = item.dataset.receiverId
        const receiverName = item.dataset.receiverName
        const receiverAvatar = item.dataset.receiverAvatar

        this.openConversation(conversationId, receiverId, receiverName, receiverAvatar)
      })
    })
  }

  filterConversations(query) {
    const items = document.querySelectorAll(".conversation-item")
    const lowerQuery = query.toLowerCase()

    items.forEach((item) => {
      const name = item.dataset.receiverName.toLowerCase()
      const preview = item.querySelector(".conversation-preview").textContent.toLowerCase()

      if (name.includes(lowerQuery) || preview.includes(lowerQuery)) {
        item.style.display = "flex"
      } else {
        item.style.display = "none"
      }
    })
  }

  openConversation(conversationId, receiverId, receiverName, receiverAvatar) {
    this.currentConversationId = conversationId
    this.currentReceiverId = receiverId
    this.currentReceiverName = receiverName
    this.currentReceiverAvatar = receiverAvatar

    // Update active state
    document.querySelectorAll(".conversation-item").forEach((item) => {
      item.classList.toggle("active", item.dataset.conversationId === conversationId)
    })

    // Update chat header
    document.getElementById("chat-header-name").textContent = receiverName
    document.getElementById("chat-header-avatar").src = receiverAvatar || "/assets/images/avatars/male.webp"

    // Show chat, hide empty state
    document.getElementById("chat-empty-state").classList.add("hidden")
    document.getElementById("chat-active").classList.remove("hidden")

    // Show make offer button if premium/standard
    if (this.isPremium || this.isStandard) {
      document.getElementById("btn-make-offer").classList.remove("hidden")
    }

    // Load messages
    this.loadMessages()

    // Show chat on mobile
    document.getElementById("chat-window").classList.add("mobile-active")
    document.getElementById("chat-sidebar").classList.add("mobile-hidden")

    // Recreate icons after DOM update
    // Declare lucide variable before using it
    const lucide = window.lucide
    if (lucide) {
      lucide.createIcons()
    }
  }

  closeMobileChat() {
    document.getElementById("chat-window").classList.remove("mobile-active")
    document.getElementById("chat-sidebar").classList.remove("mobile-hidden")
  }

  async loadMessages() {
    if (!this.currentConversationId) return

    try {
      const response = await fetch(`/api/messages/get.php?conversation_id=${this.currentConversationId}`)
      const data = await response.json()

      if (data.success) {
        this.renderMessages(data.messages)
        this.lastMessageCount = data.messages.length
        this.markAsRead()
      }
    } catch (error) {
      console.error("[v0] Error loading messages:", error)
    }
  }

  renderMessages(messages) {
    const container = document.getElementById("messages-container")
    if (!container) return

    const shouldScroll = container.scrollHeight - container.scrollTop - container.clientHeight < 100

    container.innerHTML = messages
      .map((msg) => {
        const isSent = msg.sender_id == this.userId
        const groupClass = isSent ? "sent" : "received"

        return `
                <div class="message-group ${groupClass}">
                    <div class="message-bubble">
                        <div>${this.escapeHtml(msg.content)}</div>
                        <div class="message-time">
                            ${this.formatTime(msg.created_at)}
                            ${isSent && msg.is_read ? '<span class="message-checkmarks">✓✓</span>' : isSent ? "<span>✓</span>" : ""}
                        </div>
                    </div>
                </div>
            `
      })
      .join("")

    if (shouldScroll) {
      this.scrollToBottom()
    }
  }

  async sendMessage() {
    const input = document.getElementById("message-input")
    const content = input.value.trim()

    if (!content || !this.currentReceiverId) return

    const sendBtn = document.querySelector(".chat-send-btn")
    sendBtn.disabled = true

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
        input.style.height = "auto"
        this.loadMessages()
        this.loadConversations() // Refresh conversation list
      } else {
        alert(data.message || "Failed to send message")
      }
    } catch (error) {
      console.error("[v0] Error sending message:", error)
      alert("Failed to send message")
    } finally {
      sendBtn.disabled = false
    }
  }

  async markAsRead() {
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
      console.error("[v0] Error marking messages as read:", error)
    }
  }

  scrollToBottom() {
    const container = document.getElementById("messages-container")
    if (container) {
      container.scrollTop = container.scrollHeight
    }
  }

  startPolling() {
    // Poll for new messages every 5 seconds
    this.messagePolling = setInterval(() => {
      if (this.currentConversationId) {
        this.checkNewMessages()
      }
      this.loadConversations() // Refresh conversation list
    }, 5000)
  }

  async checkNewMessages() {
    try {
      const response = await fetch(`/api/messages/get.php?conversation_id=${this.currentConversationId}`)
      const data = await response.json()

      if (data.success && data.messages.length > this.lastMessageCount) {
        this.renderMessages(data.messages)
        this.lastMessageCount = data.messages.length
      }
    } catch (error) {
      console.error("[v0] Error checking new messages:", error)
    }
  }

  openMakeOfferModal() {
    const modal = document.getElementById("make-offer-modal")
    if (modal) {
      document.getElementById("offer-payee-id").value = this.currentReceiverId
      document.getElementById("offer-conversation-id").value = this.currentConversationId
      modal.classList.remove("hidden")
    }
  }

  closeMakeOfferModal() {
    const modal = document.getElementById("make-offer-modal")
    if (modal) {
      modal.classList.add("hidden")
      document.getElementById("offer-form").reset()
    }
  }

  async submitOffer() {
    const form = document.getElementById("offer-form")
    const formData = new FormData(form)

    try {
      const response = await fetch("/api/escrow/create-offer.php", {
        method: "POST",
        body: formData,
      })

      const data = await response.json()

      if (data.success) {
        this.closeMakeOfferModal()
        alert("Offer sent successfully!")
      } else {
        alert(data.message || "Failed to send offer")
      }
    } catch (error) {
      console.error("[v0] Error submitting offer:", error)
      alert("Failed to send offer")
    }
  }

  escapeHtml(text) {
    const div = document.createElement("div")
    div.textContent = text
    return div.innerHTML
  }

  formatTime(timestamp) {
    if (!timestamp) return ""

    const date = new Date(timestamp)
    const now = new Date()
    const diff = now - date

    // Less than 1 minute
    if (diff < 60000) return "Just now"

    // Less than 1 hour
    if (diff < 3600000) {
      const mins = Math.floor(diff / 60000)
      return `${mins}m`
    }

    // Less than 24 hours
    if (diff < 86400000) {
      const hours = Math.floor(diff / 3600000)
      return `${hours}h`
    }

    // Less than 7 days
    if (diff < 604800000) {
      const days = Math.floor(diff / 86400000)
      return `${days}d`
    }

    // Format as date
    return date.toLocaleDateString("en-US", { month: "short", day: "numeric" })
  }

  destroy() {
    if (this.messagePolling) {
      clearInterval(this.messagePolling)
    }
  }
}
