class TypeAheadDropdown {
  constructor(inputId, apiEndpoint, options = {}) {
    this.input = document.getElementById(inputId)
    this.apiEndpoint = apiEndpoint
    this.options = {
      minChars: 2,
      debounceTime: 300,
      placeholder: "Type to search...",
      onSelect: () => {},
      onCreate: null,
      ...options,
    }

    this.dropdown = null
    this.debounceTimer = null
    this.selectedItem = null

    this.init()
  }

  init() {
    this.input.setAttribute("autocomplete", "off")
    this.input.placeholder = this.options.placeholder

    // Create dropdown container
    this.dropdown = document.createElement("div")
    this.dropdown.className =
      "type-ahead-dropdown hidden absolute z-50 w-full mt-1 bg-white border-2 border-blue-500 rounded-lg shadow-2xl max-h-64 overflow-y-auto"
    this.input.parentElement.style.position = "relative"
    this.input.parentElement.appendChild(this.dropdown)

    // Event listeners
    this.input.addEventListener("input", (e) => this.handleInput(e))
    this.input.addEventListener("focus", (e) => this.handleInput(e))
    this.input.addEventListener("blur", () => {
      setTimeout(() => this.hideDropdown(), 200)
    })

    // Add custom styles
    if (!document.getElementById("type-ahead-styles")) {
      const style = document.createElement("style")
      style.id = "type-ahead-styles"
      style.textContent = `
                .type-ahead-dropdown { animation: slideDown 0.2s ease-out; }
                @keyframes slideDown {
                    from { opacity: 0; transform: translateY(-10px); }
                    to { opacity: 1; transform: translateY(0); }
                }
                .type-ahead-item:hover { background: linear-gradient(to right, #EFF6FF, #DBEAFE); }
            `
      document.head.appendChild(style)
    }
  }

  handleInput(e) {
    const query = e.target.value.trim()

    clearTimeout(this.debounceTimer)

    if (query.length < this.options.minChars) {
      this.hideDropdown()
      return
    }

    this.debounceTimer = setTimeout(() => {
      this.search(query)
    }, this.options.debounceTime)
  }

  async search(query) {
    try {
      const url = new URL(this.apiEndpoint, window.location.origin)
      url.searchParams.append("q", query)

      const response = await fetch(url)
      const data = await response.json()

      if (data.success && data.data.length > 0) {
        this.showResults(data.data)
      } else {
        this.showNoResults(query)
      }
    } catch (error) {
      console.error("[v0] Type-ahead search error:", error)
      this.hideDropdown()
    }
  }

  showResults(results) {
    this.dropdown.innerHTML = ""

    results.forEach((item) => {
      const div = document.createElement("div")
      div.className = "type-ahead-item px-4 py-3 cursor-pointer border-b border-gray-100 last:border-0 transition-all"
      div.innerHTML = this.formatItem(item)
      div.onclick = () => this.selectItem(item)
      this.dropdown.appendChild(div)
    })

    this.dropdown.classList.remove("hidden")
  }

  showNoResults(query) {
    this.dropdown.innerHTML = `
            <div class="px-4 py-6 text-center">
                <i data-lucide="search-x" class="w-12 h-12 text-gray-300 mx-auto mb-3"></i>
                <p class="text-gray-500 font-medium mb-3">No results found for "${query}"</p>
                ${
                  this.options.onCreate
                    ? `
                    <button onclick="typeAheadInstance.createNew('${query}')" class="px-4 py-2 bg-blue-600 text-white font-semibold rounded-lg hover:bg-blue-700 transition">
                        Create "${query}"
                    </button>
                `
                    : ""
                }
            </div>
        `
    this.dropdown.classList.remove("hidden")
    // Declare lucide variable or import it before using it
    const lucide = window.lucide // Assuming lucide is available in window
    if (lucide && lucide.createIcons) {
      lucide.createIcons()
    }
  }

  formatItem(item) {
    // Override this method for custom formatting
    return `<div class="font-semibold text-gray-900">${item.name}</div>`
  }

  selectItem(item) {
    this.selectedItem = item
    this.input.value = item.name
    this.hideDropdown()
    this.options.onSelect(item)

    // Show success toast
    const showToast = window.showToast // Assuming showToast is available in window
    if (showToast) {
      showToast(`Selected: ${item.name}`, "success")
    }
  }

  async createNew(name) {
    if (this.options.onCreate) {
      const result = await this.options.onCreate(name)
      if (result) {
        this.selectItem(result)
      }
    }
  }

  hideDropdown() {
    this.dropdown.classList.add("hidden")
  }

  getSelectedItem() {
    return this.selectedItem
  }

  reset() {
    this.input.value = ""
    this.selectedItem = null
    this.hideDropdown()
  }
}

// Global instance reference for creating new items
const typeAheadInstance = null
