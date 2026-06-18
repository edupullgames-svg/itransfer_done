/**
 * Checkout Page JavaScript
 * Handles payment method selection, form validation, and POP upload
 */

document.addEventListener("DOMContentLoaded", () => {
  const form = document.getElementById("checkoutForm")
  const paymentMethodInputs = document.querySelectorAll('input[name="payment_method"]')
  const bankDetails = document.getElementById("bankDetails")
  const mobileDetails = document.getElementById("mobileDetails")
  const uploadSection = document.getElementById("uploadSection")
  const submitSection = document.getElementById("submitSection")
  const submitBtn = document.getElementById("submitBtn")
  const popFile = document.getElementById("popFile")
  const providerSelect = document.getElementById("providerSelect")
  const providerBanner = document.getElementById("providerBanner")
  const selectedProviderName = document.getElementById("selectedProviderName")

  let selectedPaymentMethod = null
  let fileSelected = false

  // Payment method selection handler
  paymentMethodInputs.forEach((input) => {
    input.addEventListener("change", function () {
      selectedPaymentMethod = this.value

      // Hide all sections first
      bankDetails.classList.add("hidden")
      mobileDetails.classList.add("hidden")
      uploadSection.classList.add("hidden")
      submitSection.classList.add("hidden")

      // Show relevant section with smooth animation
      if (selectedPaymentMethod === "bank") {
        setTimeout(() => {
          bankDetails.classList.remove("hidden")
          uploadSection.classList.remove("hidden")
          submitSection.classList.remove("hidden")
        }, 150)
      } else if (selectedPaymentMethod === "mobile") {
        setTimeout(() => {
          mobileDetails.classList.remove("hidden")
          uploadSection.classList.remove("hidden")
          submitSection.classList.remove("hidden")
        }, 150)
      }

      updateSubmitButton()
    })
  })

  // Mobile provider selection handler
  if (providerSelect) {
    providerSelect.addEventListener("change", function () {
      if (this.value) {
        const providerText = this.options[this.selectedIndex].text
        selectedProviderName.textContent = providerText
        providerBanner.classList.remove("hidden")
      } else {
        providerBanner.classList.add("hidden")
      }
      updateSubmitButton()
    })
  }

  // File upload handler with preview
  if (popFile) {
    popFile.addEventListener("change", function () {
      if (this.files && this.files[0]) {
        const file = this.files[0]
        const fileName = file.name
        const fileSize = (file.size / 1024 / 1024).toFixed(2) // MB

        // Validate file size (max 10MB)
        if (file.size > 10 * 1024 * 1024) {
          alert("File size must be less than 10MB")
          this.value = ""
          fileSelected = false
          updateSubmitButton()
          return
        }

        // Validate file type
        const validTypes = ["image/jpeg", "image/jpg", "image/png", "application/pdf"]
        if (!validTypes.includes(file.type)) {
          alert("Only JPG, PNG, or PDF files are allowed")
          this.value = ""
          fileSelected = false
          updateSubmitButton()
          return
        }

        // Show preview
        document.getElementById("uploadPlaceholder").classList.add("hidden")
        document.getElementById("uploadPreview").classList.remove("hidden")
        document.getElementById("fileName").textContent = `${fileName} (${fileSize} MB)`

        fileSelected = true
        updateSubmitButton()
      }
    })
  }

  // Update submit button state
  function updateSubmitButton() {
    let canSubmit = false

    if (selectedPaymentMethod === "bank") {
      canSubmit = fileSelected
    } else if (selectedPaymentMethod === "mobile") {
      const providerSelected = providerSelect && providerSelect.value
      const senderName = document.getElementById("senderName")?.value.trim()
      const senderMobile = document.getElementById("senderMobile")?.value.trim()
      canSubmit = fileSelected && providerSelected && senderName && senderMobile
    }

    submitBtn.disabled = !canSubmit
  }
  // Monitor required fields for mobile payment
  ;["senderName", "senderMobile"].forEach((id) => {
    const field = document.getElementById(id)
    if (field) {
      field.addEventListener("input", updateSubmitButton)
    }
  })

  // Form submission handler
  if (form) {
    form.addEventListener("submit", async (e) => {
      e.preventDefault()

      if (submitBtn.disabled) return

      // Disable submit button
      submitBtn.disabled = true
      submitBtn.innerHTML = '<i data-lucide="loader-2" class="w-5 h-5 animate-spin"></i> Processing...'

      // Show progress bar
      const progressSection = document.getElementById("uploadProgress")
      const progressBar = document.getElementById("progressBar")
      const progressText = document.getElementById("progressText")

      if (progressSection) {
        progressSection.classList.remove("hidden")
      }

      // Prepare form data
      const formData = new FormData(form)

      try {
        // Simulate upload progress
        let progress = 0
        const progressInterval = setInterval(() => {
          progress += 10
          if (progress <= 90) {
            progressBar.style.width = progress + "%"
            progressText.textContent = `Uploading... ${progress}%`
          }
        }, 200)

        // Submit form
        const response = await fetch("<?= BASE_PATH ?>/api/payments/submit-payment.php", {
          method: "POST",
          body: formData,
        })

        clearInterval(progressInterval)

        const result = await response.json()

        if (result.success) {
          // Complete progress
          progressBar.style.width = "100%"
          progressText.textContent = "Upload complete!"

          // Show success message
          setTimeout(() => {
            window.location.href = "<?= BASE_PATH ?>/dashboard/subscription/success"
          }, 1000)
        } else {
          throw new Error(result.message || "Payment submission failed")
        }
      } catch (error) {
        console.error("Checkout error:", error)
        alert("Error: " + error.message)

        // Reset button
        submitBtn.disabled = false
        submitBtn.innerHTML = '<i data-lucide="upload" class="w-5 h-5"></i> Upload POP & Submit Payment'

        if (progressSection) {
          progressSection.classList.add("hidden")
        }
      }
    })
  }

  // Initialize lucide icons
  window.lucide = window.lucide || {}
  window.lucide.createIcons = window.lucide.createIcons || (() => {})
  window.lucide.createIcons()
})
