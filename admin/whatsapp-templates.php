<?php
/**
 * WhatsApp Template Management
 * Manage message templates for admin-to-user communication
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/Auth.php';

requireLogin();
$adminUser = requireAdminAccess();

$pageTitle = 'WhatsApp Templates';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?> - iTransfer Namibia</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/toastify-js/src/toastify.min.css">
    <script src="https://cdn.jsdelivr.net/npm/toastify-js"></script>
</head>
<body class="bg-gray-50 min-h-screen" x-data="templateManager()">
    
    <!-- Navigation -->
    <nav class="bg-white border-b border-gray-200 sticky top-0 z-50 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <div class="flex items-center gap-4">
                    <a href="<?= BASE_PATH ?>/admin/dashboard.php" class="flex items-center gap-2 text-gray-600 hover:text-gray-900 transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                        </svg>
                        <span class="font-medium">Back to Dashboard</span>
                    </a>
                    <div class="h-6 w-px bg-gray-300"></div>
                    <h1 class="text-xl font-bold text-gray-900"><?= $pageTitle ?></h1>
                </div>
                
                <button @click="createTemplate()" class="px-4 py-2 text-sm font-medium text-white bg-green-600 rounded-lg hover:bg-green-700 transition flex items-center gap-2">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"></path>
                    </svg>
                    New Template
                </button>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        
        <!-- Category Filter -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4 mb-6">
            <div class="flex items-center gap-3">
                <label class="text-sm font-medium text-gray-700">Filter by category:</label>
                <div class="flex gap-2">
                    <button @click="filterCategory = 'all'" :class="{'px-4 py-2 text-sm font-medium rounded-lg transition': true, 'bg-blue-600 text-white': filterCategory === 'all', 'bg-gray-100 text-gray-700 hover:bg-gray-200': filterCategory !== 'all'}">
                        All
                    </button>
                    <button @click="filterCategory = 'reminder'" :class="{'px-4 py-2 text-sm font-medium rounded-lg transition': true, 'bg-blue-600 text-white': filterCategory === 'reminder', 'bg-gray-100 text-gray-700 hover:bg-gray-200': filterCategory !== 'reminder'}">
                        Reminders
                    </button>
                    <button @click="filterCategory = 'upgrade'" :class="{'px-4 py-2 text-sm font-medium rounded-lg transition': true, 'bg-blue-600 text-white': filterCategory === 'upgrade', 'bg-gray-100 text-gray-700 hover:bg-gray-200': filterCategory !== 'upgrade'}">
                        Upgrade
                    </button>
                    <button @click="filterCategory = 'notification'" :class="{'px-4 py-2 text-sm font-medium rounded-lg transition': true, 'bg-blue-600 text-white': filterCategory === 'notification', 'bg-gray-100 text-gray-700 hover:bg-gray-200': filterCategory !== 'notification'}">
                        Notifications
                    </button>
                    <button @click="filterCategory = 'general'" :class="{'px-4 py-2 text-sm font-medium rounded-lg transition': true, 'bg-blue-600 text-white': filterCategory === 'general', 'bg-gray-100 text-gray-700 hover:bg-gray-200': filterCategory !== 'general'}">
                        General
                    </button>
                </div>
            </div>
        </div>

        <!-- Templates Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <template x-for="template in filteredTemplates" :key="template.id">
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 hover:shadow-md transition">
                    <div class="flex items-start justify-between mb-4">
                        <div class="flex-1">
                            <h3 class="text-lg font-bold text-gray-900 mb-1" x-text="template.title"></h3>
                            <span :class="{
                                'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium': true,
                                'bg-amber-100 text-amber-800': template.category === 'reminder',
                                'bg-purple-100 text-purple-800': template.category === 'upgrade',
                                'bg-blue-100 text-blue-800': template.category === 'notification',
                                'bg-gray-100 text-gray-800': template.category === 'general'
                            }" x-text="template.category"></span>
                        </div>
                        <button @click="toggleTemplate(template)" :class="{
                            'ml-3 inline-flex items-center px-3 py-1 rounded-full text-xs font-medium': true,
                            'bg-green-100 text-green-800': template.is_active,
                            'bg-gray-100 text-gray-600': !template.is_active
                        }">
                            <span x-text="template.is_active ? 'Active' : 'Inactive'"></span>
                        </button>
                    </div>
                    
                    <div class="bg-gray-50 rounded-lg p-4 mb-4 max-h-48 overflow-y-auto">
                        <p class="text-sm text-gray-700 whitespace-pre-wrap" x-text="template.message_template"></p>
                    </div>
                    
                    <div class="flex items-center justify-between text-sm text-gray-500 mb-4">
                        <span>Used <span x-text="template.usage_count"></span> times</span>
                    </div>
                    
                    <div class="flex gap-2">
                        <button @click="editTemplate(template)" class="flex-1 px-4 py-2 text-sm font-medium text-blue-600 bg-blue-50 rounded-lg hover:bg-blue-100 transition">
                            Edit
                        </button>
                        <button @click="previewTemplate(template)" class="flex-1 px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 transition">
                            Preview
                        </button>
                    </div>
                </div>
            </template>
        </div>

        <!-- Empty State -->
        <div x-show="filteredTemplates.length === 0" class="text-center py-12">
            <svg class="w-16 h-16 text-gray-400 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"></path>
            </svg>
            <p class="text-gray-600 font-medium">No templates found</p>
            <p class="text-sm text-gray-500 mt-2">Try adjusting your filter or create a new template</p>
        </div>

    </div>

    <script>
        const BASE_PATH = '<?= BASE_PATH ?>';
        
        function templateManager() {
            return {
                templates: [],
                filterCategory: 'all',
                
                init() {
                    this.loadTemplates();
                },
                
                get filteredTemplates() {
                    if (this.filterCategory === 'all') {
                        return this.templates;
                    }
                    return this.templates.filter(t => t.category === this.filterCategory);
                },
                
                async loadTemplates() {
                    try {
                        const response = await fetch(`${BASE_PATH}/api/admin/v2/whatsapp-templates.php`);
                        const data = await response.json();
                        
                        if (data.success) {
                            this.templates = data.templates;
                        }
                    } catch (error) {
                        console.error('Error loading templates:', error);
                        this.showError('Failed to load templates');
                    }
                },
                
                async createTemplate() {
                    const { value: formValues } = await Swal.fire({
                        title: 'Create New Template',
                        html: `
                            <div class="text-left space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Title</label>
                                    <input id="swal-title" class="w-full px-3 py-2 border border-gray-300 rounded-lg" placeholder="Template title">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Category</label>
                                    <select id="swal-category" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                                        <option value="reminder">Reminder</option>
                                        <option value="upgrade">Upgrade</option>
                                        <option value="notification">Notification</option>
                                        <option value="general">General</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Message Template</label>
                                    <textarea id="swal-message" rows="6" class="w-full px-3 py-2 border border-gray-300 rounded-lg" placeholder="Use {{name}}, {{greeting}}, etc."></textarea>
                                </div>
                                <div class="bg-blue-50 border border-blue-200 rounded-lg p-3">
                                    <p class="text-xs text-blue-800 font-medium mb-1">Available placeholders:</p>
                                    <p class="text-xs text-blue-700">{{name}}, {{greeting}}, {{email}}, {{phone}}, {{current_plan}}, {{upgrade_url}}, {{profile_url}}</p>
                                </div>
                            </div>
                        `,
                        focusConfirm: false,
                        showCancelButton: true,
                        confirmButtonText: 'Create',
                        width: 600,
                        preConfirm: () => {
                            return {
                                title: document.getElementById('swal-title').value,
                                category: document.getElementById('swal-category').value,
                                message: document.getElementById('swal-message').value
                            }
                        }
                    });
                    
                    if (formValues) {
                        // API call to create template would go here
                        this.showSuccess('Template creation functionality ready');
                    }
                },
                
                async editTemplate(template) {
                    const { value: formValues } = await Swal.fire({
                        title: 'Edit Template',
                        html: `
                            <div class="text-left space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Title</label>
                                    <input id="swal-title" class="w-full px-3 py-2 border border-gray-300 rounded-lg" value="${template.title}">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Category</label>
                                    <select id="swal-category" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                                        <option value="reminder" ${template.category === 'reminder' ? 'selected' : ''}>Reminder</option>
                                        <option value="upgrade" ${template.category === 'upgrade' ? 'selected' : ''}>Upgrade</option>
                                        <option value="notification" ${template.category === 'notification' ? 'selected' : ''}>Notification</option>
                                        <option value="general" ${template.category === 'general' ? 'selected' : ''}>General</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Message Template</label>
                                    <textarea id="swal-message" rows="8" class="w-full px-3 py-2 border border-gray-300 rounded-lg">${template.message_template}</textarea>
                                </div>
                            </div>
                        `,
                        focusConfirm: false,
                        showCancelButton: true,
                        confirmButtonText: 'Save Changes',
                        width: 600,
                        preConfirm: () => {
                            return {
                                title: document.getElementById('swal-title').value,
                                category: document.getElementById('swal-category').value,
                                message: document.getElementById('swal-message').value
                            }
                        }
                    });
                    
                    if (formValues) {
                        this.showSuccess('Template edit functionality ready');
                    }
                },
                
                async previewTemplate(template) {
                    await Swal.fire({
                        title: template.title,
                        html: `
                            <div class="text-left">
                                <div class="bg-green-50 border border-green-200 rounded-lg p-4 mb-4">
                                    <p class="text-sm text-green-800 font-medium mb-2">WhatsApp Preview</p>
                                    <div class="bg-white rounded-lg p-3 border border-green-300">
                                        <p class="text-sm text-gray-800 whitespace-pre-wrap">${template.message_template}</p>
                                    </div>
                                </div>
                                <p class="text-xs text-gray-600">Note: Placeholders like {{name}} will be replaced with actual user data when sent.</p>
                            </div>
                        `,
                        width: 500,
                        confirmButtonText: 'Close'
                    });
                },
                
                async toggleTemplate(template) {
                    template.is_active = !template.is_active;
                    this.showSuccess(`Template ${template.is_active ? 'activated' : 'deactivated'}`);
                },
                
                showSuccess(message) {
                    Toastify({
                        text: message,
                        duration: 3000,
                        gravity: 'top',
                        position: 'right',
                        backgroundColor: 'linear-gradient(to right, #10b981, #059669)',
                    }).showToast();
                },
                
                showError(message) {
                    Toastify({
                        text: message,
                        duration: 4000,
                        gravity: 'top',
                        position: 'right',
                        backgroundColor: 'linear-gradient(to right, #ef4444, #dc2626)',
                    }).showToast();
                }
            }
        }
    </script>

</body>
</html>
