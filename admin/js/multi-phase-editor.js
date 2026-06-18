class MultiPhaseEditor {
  constructor(userId) {
    this.userId = userId
    this.currentProfile = null
    this.phases = ["Junior Primary", "Upper Primary", "Junior Secondary", "Senior Secondary"]
    this.phaseGradeRanges = {
      "Junior Primary": [0, 1, 2, 3],
      "Upper Primary": [4, 5, 6, 7],
      "Junior Secondary": [8, 9, 10],
      "Senior Secondary": [11, 12],
    }
    this.allSubjects = []
    this.phaseSubjects = {}
    this.CONFIG = window.CONFIG || { basePath: "" }
    this.lucide = window.lucide || { createIcons: () => {} }
    this.containerId = "multi_phase_editor_container"
  }

  async initialize() {
    try {
      console.log("[v0] Initializing MultiPhaseEditor for user", this.userId)

      const response = await fetch(`${this.CONFIG.basePath}/api/admin/get-teaching-profile.php?user_id=${this.userId}`)

      if (!response.ok) {
        throw new Error(`HTTP ${response.status}: ${response.statusText}`)
      }

      const data = await response.json()

      if (!data.success) {
        throw new Error(data.message || "Failed to load teaching profile")
      }

      this.currentProfile = data.data

      // Load subjects catalog
      const subjectsResponse = await fetch(`${this.CONFIG.basePath}/api/subjects/list.php`)
      if (subjectsResponse.ok) {
        const subjectsData = await subjectsResponse.json()
        if (subjectsData.success) {
          this.allSubjects = subjectsData.subjects || []
        }
      }

      console.log("[v0] MultiPhaseEditor initialized with profile:", this.currentProfile)
      return true
    } catch (error) {
      console.error("[v0] MultiPhaseEditor initialization failed:", error)
      throw error
    }
  }

  render(containerElement = null) {
    const container = containerElement || document.getElementById(this.containerId)
    if (!container) {
      console.error("[v0] Container not found:", this.containerId)
      return
    }

    const hasPhases =
      this.currentProfile && this.currentProfile.phase_details && this.currentProfile.phase_details.length > 0

    const html = `
      <div class="space-y-6">
        ${hasPhases ? this.renderCurrentPhases() : this.renderNoPhases()}
        ${this.renderPhaseForm()}
      </div>
    `

    container.innerHTML = html
    this.attachEventListeners()

    if (this.lucide) {
      this.lucide.createIcons()
    }
  }

  renderCurrentPhases() {
    const phaseColors = {
      "Junior Primary": "bg-pink-100 text-pink-700 border-pink-300",
      "Upper Primary": "bg-blue-100 text-blue-700 border-blue-300",
      "Junior Secondary": "bg-green-100 text-green-700 border-green-300",
      "Senior Secondary": "bg-orange-100 text-orange-700 border-orange-300",
    }

    let html =
      '<div class="mb-6"><h4 class="text-sm font-semibold text-gray-700 mb-3">Current Teaching Phases:</h4><div class="grid grid-cols-1 md:grid-cols-2 gap-3">'

    this.currentProfile.phase_details.forEach((phase) => {
      const colorClass = phaseColors[phase.phase] || "bg-gray-100 text-gray-700 border-gray-300"
      const isPrimary = phase.is_primary
        ? '<span class="text-xs bg-yellow-100 text-yellow-700 px-2 py-0.5 rounded-full ml-2">Primary</span>'
        : ""

      html += `
        <div class="border-2 ${colorClass} rounded-lg p-3">
          <div class="font-bold text-sm mb-2">${phase.phase}${isPrimary}</div>
          <div class="text-xs space-y-1">
            <div><strong>Grades:</strong> ${phase.grades.join(", ")}</div>
            <div><strong>Subjects:</strong> ${phase.subjects.map((s) => s.name).join(", ")}</div>
          </div>
        </div>
      `
    })

    html += "</div></div>"
    return html
  }

  renderNoPhases() {
    return `
      <div class="bg-gray-50 border border-gray-200 rounded-lg p-4 text-center">
        <p class="text-sm text-gray-600">No teaching phases configured yet. Use the form below to add phases.</p>
      </div>
    `
  }

  renderPhaseForm() {
    const profile = this.currentProfile?.profile
    const phaseDetails = this.currentProfile?.phase_details || []

    return `
            <div class="space-y-6">
                <!-- Primary Phase Selection -->
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        Primary Teaching Phase *
                    </label>
                    <select id="primary_phase_select" 
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500"
                            onchange="multiPhaseEditor.onPrimaryPhaseChange(this.value)">
                        <option value="">Select primary phase...</option>
                        ${this.phases
                          .map(
                            (phase) => `
                            <option value="${phase}" 
                                    ${profile?.primary_phase === phase ? "selected" : ""}>
                                ${phase}
                            </option>
                        `,
                          )
                          .join("")}
                    </select>
                    <p class="text-xs text-gray-500 mt-1">
                        This is the main phase where the teacher primarily operates
                    </p>
                </div>
                
                <!-- Primary Phase Configuration -->
                <div id="primary_phase_config" class="hidden">
                    <!-- Will be populated dynamically -->
                </div>
                
                <!-- Secondary Phases -->
                <div class="border-t pt-6">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <h4 class="text-sm font-bold text-gray-900">Additional Teaching Phases</h4>
                            <p class="text-xs text-gray-500 mt-1">
                                Teachers can teach in multiple phases for better flexibility
                            </p>
                        </div>
                        <button type="button"
                                onclick="multiPhaseEditor.addSecondaryPhase()"
                                class="px-3 py-1.5 bg-blue-50 text-blue-700 rounded-lg text-sm font-semibold hover:bg-blue-100 transition-colors flex items-center gap-2">
                            <i data-lucide="plus" class="w-4 h-4"></i>
                            Add Phase
                        </button>
                    </div>
                    
                    <div id="secondary_phases_container" class="space-y-4">
                        <!-- Secondary phases will be rendered here -->
                    </div>
                </div>
                
                <!-- Profile Status -->
                <div class="bg-gray-50 rounded-lg p-4 border border-gray-200">
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        Profile Status
                    </label>
                    <select id="profile_status_select" 
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500">
                        <option value="draft" ${profile?.profile_status === "draft" ? "selected" : ""}>
                            Draft
                        </option>
                        <option value="complete" ${profile?.profile_status === "complete" ? "selected" : ""}>
                            Complete
                        </option>
                        <option value="verified" ${profile?.profile_status === "verified" ? "selected" : ""}>
                            Verified
                        </option>
                        <option value="needs_review" ${profile?.profile_status === "needs_review" ? "selected" : ""}>
                            Needs Review
                        </option>
                    </select>
                </div>
                
                <!-- Admin Notes -->
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        Admin Notes (Optional)
                    </label>
                    <textarea id="profile_notes_textarea"
                              rows="3"
                              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500"
                              placeholder="Add any notes about this profile...">${profile?.notes || ""}</textarea>
                </div>
                
                <!-- Action Buttons -->
                <div class="flex items-center justify-between pt-4 border-t">
                    <button type="button"
                            onclick="multiPhaseEditor.resetToDefault()"
                            class="px-4 py-2 text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 transition-colors">
                        Reset to Default
                    </button>
                    <div class="flex gap-3">
                        <button type="button"
                                onclick="closeMultiPhaseEditor()"
                                class="px-6 py-2 text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
                            Cancel
                        </button>
                        <button type="button"
                                onclick="multiPhaseEditor.save()"
                                class="px-6 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-colors font-semibold">
                            Save Profile
                        </button>
                    </div>
                </div>
            </div>
        `
  }

  onPrimaryPhaseChange(phase) {
    const configContainer = document.getElementById("primary_phase_config")
    if (!phase) {
      configContainer.classList.add("hidden")
      return
    }

    configContainer.classList.remove("hidden")

    const phaseDetail = this.currentProfile?.phase_details?.find((p) => p.phase === phase && p.is_primary)
    const selectedGrades = phaseDetail?.grades || []
    const selectedSubjects = phaseDetail?.subjects || []

    configContainer.innerHTML = this.renderPhaseConfig(phase, "primary", selectedGrades, selectedSubjects)

    this.lucide.createIcons()
  }

  renderPhaseConfig(phase, prefix, selectedGrades = [], selectedSubjects = []) {
    const grades = this.phaseGradeRanges[phase] || []
    const subjects = this.getSubjectsForPhase(phase)

    const gradeLabels = {
      0: "Reception",
      1: "Grade 1",
      2: "Grade 2",
      3: "Grade 3",
      4: "Grade 4",
      5: "Grade 5",
      6: "Grade 6",
      7: "Grade 7",
      8: "Grade 8",
      9: "Grade 9",
      10: "Grade 10",
      11: "Grade 11",
      12: "Grade 12",
    }

    return `
            <div class="bg-gradient-to-br from-purple-50 to-blue-50 rounded-lg p-6 border-2 border-purple-200">
                <h4 class="font-bold text-gray-900 mb-4 flex items-center gap-2">
                    <i data-lucide="book-open" class="w-5 h-5 text-purple-600"></i>
                    ${phase} Configuration
                </h4>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Grades -->
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-3">
                            Grades Taught *
                        </label>
                        <div class="space-y-2 max-h-60 overflow-y-auto">
                            ${grades
                              .map((grade) => {
                                const isChecked = selectedGrades.includes(grade)
                                return `
                                    <label class="flex items-center gap-2 p-2 rounded hover:bg-white/50 cursor-pointer">
                                        <input type="checkbox"
                                               name="${prefix}_grades_${phase.replace(/\s+/g, "_")}"
                                               value="${grade}"
                                               ${isChecked ? "checked" : ""}
                                               class="w-4 h-4 text-purple-600 rounded focus:ring-purple-500">
                                        <span class="text-sm">${gradeLabels[grade]}</span>
                                    </label>
                                `
                              })
                              .join("")}
                        </div>
                    </div>
                    
                    <!-- Subjects -->
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-3">
                            Subjects *
                        </label>
                        <div class="space-y-2 max-h-60 overflow-y-auto">
                            ${subjects
                              .map((subject) => {
                                const isChecked = selectedSubjects.some((s) => s.id == subject.id)
                                return `
                                    <label class="flex items-center gap-2 p-2 rounded hover:bg-white/50 cursor-pointer">
                                        <input type="checkbox"
                                               name="${prefix}_subjects_${phase.replace(/\s+/g, "_")}"
                                               value="${subject.id}"
                                               data-subject-name="${subject.name}"
                                               ${isChecked ? "checked" : ""}
                                               class="w-4 h-4 text-purple-600 rounded focus:ring-purple-500">
                                        <span class="text-sm">${subject.name}</span>
                                    </label>
                                `
                              })
                              .join("")}
                        </div>
                    </div>
                </div>
            </div>
        `
  }

  getSubjectsForPhase(phase) {
    // Return subjects for specific phase or all phases
    return this.phaseSubjects[phase] || this.phaseSubjects["All Phases"] || this.allSubjects
  }

  addSecondaryPhase() {
    const primaryPhase = document.getElementById("primary_phase_select").value
    if (!primaryPhase) {
      alert("Please select a primary phase first")
      return
    }

    // Get available phases (exclude primary)
    const availablePhases = this.phases.filter((p) => p !== primaryPhase)
    const existingSecondaryPhases = Array.from(document.querySelectorAll("[data-secondary-phase]")).map(
      (el) => el.dataset.secondaryPhase,
    )

    const remainingPhases = availablePhases.filter((p) => !existingSecondaryPhases.includes(p))

    if (remainingPhases.length === 0) {
      alert("All phases have been added")
      return
    }

    // Add first available phase
    this.renderSecondaryPhase(remainingPhases[0])
  }

  renderSecondaryPhase(phase, existingData = null) {
    const container = document.getElementById("secondary_phases_container")
    const phaseId = phase.replace(/\s+/g, "_")

    const phaseCard = document.createElement("div")
    phaseCard.className = "bg-white rounded-lg border-2 border-gray-200 p-4"
    phaseCard.dataset.secondaryPhase = phase

    const selectedGrades = existingData?.grades || []
    const selectedSubjects = existingData?.subjects || []

    phaseCard.innerHTML = `
            <div class="flex items-center justify-between mb-4">
                <h5 class="font-bold text-gray-900">${phase}</h5>
                <button type="button"
                        onclick="multiPhaseEditor.removeSecondaryPhase('${phase}')"
                        class="text-red-600 hover:text-red-700 p-1">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
            ${this.renderPhaseConfig(phase, "secondary", selectedGrades, selectedSubjects)}
        `

    container.appendChild(phaseCard)

    this.lucide.createIcons()
  }

  removeSecondaryPhase(phase) {
    const card = document.querySelector(`[data-secondary-phase="${phase}"]`)
    if (card) {
      card.remove()
    }
  }

  async save() {
    try {
      const primaryPhase = document.getElementById("primary_phase_select").value
      if (!primaryPhase) {
        alert("Please select a primary teaching phase")
        return
      }

      // Collect primary phase data
      const teachingPhases = {}
      const primaryGrades = this.collectSelectedValues(`primary_grades_${primaryPhase.replace(/\s+/g, "_")}`)
      const primarySubjects = this.collectSelectedSubjects(`primary_subjects_${primaryPhase.replace(/\s+/g, "_")}`)

      if (primaryGrades.length === 0) {
        alert("Please select at least one grade for the primary phase")
        return
      }

      if (primarySubjects.length === 0) {
        alert("Please select at least one subject for the primary phase")
        return
      }

      teachingPhases[primaryPhase] = {
        grades: primaryGrades,
        subjects: primarySubjects.map((s) => s.name),
      }

      // Collect secondary phases
      const secondaryPhases = []
      const secondaryCards = document.querySelectorAll("[data-secondary-phase]")

      secondaryCards.forEach((card) => {
        const phase = card.dataset.secondaryPhase
        const grades = this.collectSelectedValues(`secondary_grades_${phase.replace(/\s+/g, "_")}`)
        const subjects = this.collectSelectedSubjects(`secondary_subjects_${phase.replace(/\s+/g, "_")}`)

        if (grades.length > 0 && subjects.length > 0) {
          teachingPhases[phase] = {
            grades: grades,
            subjects: subjects.map((s) => s.name),
          }
          secondaryPhases.push(phase)
        }
      })

      const profileData = {
        user_id: this.userId,
        primary_teaching_phase: primaryPhase, // Fixed field name
        teaching_phases: teachingPhases,
        profile_status: "complete",
        notes: "",
      }

      console.log("[v0] Saving multi-phase profile via admin:", profileData)

      const response = await fetch(`${this.CONFIG.basePath}/api/admin/user-update.php`, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify(profileData),
      })

      const data = await response.json()

      if (data.success) {
        alert("Teaching profile updated successfully!")

        // Reload the page to show updated data
        window.location.reload()
      } else {
        throw new Error(data.message || "Update failed")
      }
    } catch (error) {
      console.error("[v0] Save failed:", error)
      alert("Failed to save profile: " + error.message)
    }
  }

  collectSelectedValues(name) {
    return Array.from(document.querySelectorAll(`input[name="${name}"]:checked`)).map((input) =>
      Number.parseInt(input.value),
    )
  }

  collectSelectedSubjects(name) {
    return Array.from(document.querySelectorAll(`input[name="${name}"]:checked`)).map((input) => ({
      id: Number.parseInt(input.value),
      name: input.dataset.subjectName,
    }))
  }

  resetToDefault() {
    if (confirm("Are you sure you want to reset this profile to default values?")) {
      this.render()
    }
  }

  attachEventListeners() {
    // Attach event listeners here
  }
}

// Global instance
let multiPhaseEditor = null

function openMultiPhaseEditor(userId) {
  multiPhaseEditor = new MultiPhaseEditor(userId)
  multiPhaseEditor
    .initialize()
    .then(() => {
      document.getElementById("multi_phase_modal").classList.remove("hidden")
      document.getElementById("multi_phase_modal").classList.add("flex")
    })
    .catch((error) => {
      alert("Failed to load teaching profile editor: " + error.message)
    })
}

// Admin-specific wrapper function
function openMultiPhaseEditorForAdmin(userId) {
  if (!userId) {
    alert("No user ID available")
    return
  }

  if (typeof MultiPhaseEditor === "undefined") {
    alert("Multi-phase editor not loaded. Please refresh the page.")
    return
  }

  multiPhaseEditor = new MultiPhaseEditor(userId)
  multiPhaseEditor.CONFIG = window.CONFIG
  multiPhaseEditor.lucide = window.lucide

  multiPhaseEditor
    .initialize()
    .then(() => {
      const modal = document.createElement("div")
      modal.id = "multi_phase_modal"
      modal.className = "fixed inset-0 z-[60] flex items-center justify-center bg-black/60 backdrop-blur-sm"
      modal.innerHTML = `
      <div class="bg-white rounded-2xl shadow-2xl max-w-5xl w-full max-h-[90vh] overflow-hidden m-4 flex flex-col">
        <div class="sticky top-0 bg-gradient-to-r from-purple-600 to-indigo-600 px-6 py-4 flex items-center justify-between">
          <div>
            <h3 class="text-xl font-bold text-white">Edit Multi-Phase Teaching Profile</h3>
            <p class="text-sm text-purple-100 mt-1">Configure teaching phases, grades, and subjects</p>
          </div>
          <button onclick="closeMultiPhaseEditor()" class="text-white/80 hover:text-white transition-colors">
            <i data-lucide="x" class="w-6 h-6"></i>
          </button>
        </div>
        <div id="multi_phase_editor_container" class="p-6 overflow-y-auto flex-1"></div>
      </div>
    `
      document.body.appendChild(modal)
      window.lucide.createIcons()

      multiPhaseEditor.render(modal.querySelector("#multi_phase_editor_container"))
    })
    .catch((error) => {
      console.error("[v0] Failed to open editor:", error)
      alert("Failed to load editor: " + error.message)
    })
}

function closeMultiPhaseEditor() {
  const modal = document.getElementById("multi_phase_modal")
  if (modal) {
    modal.remove()
  }
  multiPhaseEditor = null
}
