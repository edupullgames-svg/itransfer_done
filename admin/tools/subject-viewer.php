<?php
/**
 * Subject Catalog Viewer and Diagnostic Tool
 * View all subjects in database, test API, and diagnose issues
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

requireLogin();
requireAdminAccess();

$pageTitle = 'Subject Catalog Viewer';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?> - iTransfer Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="bg-gray-50">
    <div class="min-h-screen p-6">
        <div class="max-w-7xl mx-auto">
            <!-- Header -->
            <div class="bg-white rounded-xl shadow-lg p-6 mb-6">
                <div class="flex items-center justify-between">
                    <div>
                        <h1 class="text-3xl font-bold text-gray-900"><?= $pageTitle ?></h1>
                        <p class="text-gray-600 mt-1">View and test subject catalog system</p>
                    </div>
                    <a href="<?= BASE_PATH ?>/admin/dashboard.php" class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700">
                        Back to Dashboard
                    </a>
                </div>
            </div>

            <!-- API Test Section -->
            <div class="bg-white rounded-xl shadow-lg p-6 mb-6">
                <h2 class="text-xl font-bold text-gray-900 mb-4 flex items-center gap-2">
                    <i data-lucide="zap" class="w-5 h-5 text-blue-600"></i>
                    API Test
                </h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Select Phase:</label>
                        <select id="test-phase" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            <option value="">-- Select Phase --</option>
                            <option value="Junior Primary">Junior Primary</option>
                            <option value="Upper Primary">Upper Primary</option>
                            <option value="Junior Secondary">Junior Secondary</option>
                            <option value="Senior Secondary">Senior Secondary</option>
                        </select>
                    </div>
                    <div class="flex items-end">
                        <button onclick="testAPI()" class="w-full px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 font-semibold flex items-center justify-center gap-2">
                            <i data-lucide="play-circle" class="w-5 h-5"></i>
                            Test API
                        </button>
                    </div>
                </div>
                <div id="api-result" class="hidden mt-4 p-4 bg-gray-50 rounded-lg border">
                    <div class="flex items-start gap-3">
                        <i data-lucide="info" class="w-5 h-5 text-blue-600 flex-shrink-0 mt-1"></i>
                        <div class="flex-1">
                            <h3 class="font-bold text-gray-900 mb-2">API Response:</h3>
                            <pre id="api-response" class="text-sm bg-white p-3 rounded border overflow-x-auto"></pre>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Database View -->
            <div class="bg-white rounded-xl shadow-lg p-6">
                <h2 class="text-xl font-bold text-gray-900 mb-4 flex items-center gap-2">
                    <i data-lucide="database" class="w-5 h-5 text-green-600"></i>
                    Subject Catalog Database
                </h2>
                <div id="subject-catalog" class="space-y-4">
                    <div class="flex justify-center py-8">
                        <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Load subjects on page load
        document.addEventListener('DOMContentLoaded', () => {
            loadSubjectCatalog();
            lucide.createIcons();
        });

        async function testAPI() {
            const phase = document.getElementById('test-phase').value;
            const resultDiv = document.getElementById('api-result');
            const responseDiv = document.getElementById('api-response');
            
            if (!phase) {
                alert('Please select a phase first');
                return;
            }
            
            console.log('[v0] Testing API for phase:', phase);
            
            try {
                const response = await fetch(`/api/subjects/get-by-phase.php?phase=${encodeURIComponent(phase)}`);
                const data = await response.json();
                
                console.log('[v0] API Response:', data);
                
                resultDiv.classList.remove('hidden');
                responseDiv.textContent = JSON.stringify(data, null, 2);
                
                if (data.success) {
                    resultDiv.classList.remove('bg-red-50', 'border-red-200');
                    resultDiv.classList.add('bg-green-50', 'border-green-200');
                } else {
                    resultDiv.classList.remove('bg-green-50', 'border-green-200');
                    resultDiv.classList.add('bg-red-50', 'border-red-200');
                }
                
                lucide.createIcons();
            } catch (error) {
                console.error('[v0] API Test Error:', error);
                resultDiv.classList.remove('hidden');
                resultDiv.classList.add('bg-red-50', 'border-red-200');
                responseDiv.textContent = `Error: ${error.message}`;
            }
        }

        async function loadSubjectCatalog() {
            const container = document.getElementById('subject-catalog');
            
            try {
                const response = await fetch(`/admin/api/get-subject-catalog.php`);
                const data = await response.json();
                
                if (!data.success) {
                    throw new Error(data.message || 'Failed to load subjects');
                }
                
                const subjects = data.data || [];
                const byPhase = {};
                
                subjects.forEach(subject => {
                    if (!byPhase[subject.phase]) {
                        byPhase[subject.phase] = {};
                    }
                    const type = subject.subject_type || 'Other';
                    if (!byPhase[subject.phase][type]) {
                        byPhase[subject.phase][type] = [];
                    }
                    byPhase[subject.phase][type].push(subject);
                });
                
                let html = '';
                const phaseNames = {
                    'junior-primary': 'Junior Primary (Grades R-3)',
                    'upper-primary': 'Upper Primary (Grades 4-7)',
                    'junior-secondary': 'Junior Secondary (Grades 8-10)',
                    'senior-secondary': 'Senior Secondary (Grades 11-12)'
                };
                
                Object.keys(byPhase).forEach(phase => {
                    const types = byPhase[phase];
                    const totalSubjects = Object.values(types).flat().length;
                    
                    html += `
                        <div class="border border-gray-200 rounded-lg p-4">
                            <div class="flex items-center justify-between mb-3">
                                <h3 class="text-lg font-bold text-gray-900">${phaseNames[phase] || phase}</h3>
                                <span class="px-3 py-1 bg-blue-100 text-blue-700 rounded-full text-sm font-semibold">
                                    ${totalSubjects} subjects
                                </span>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    `;
                    
                    Object.keys(types).forEach(type => {
                        html += `
                            <div class="bg-gray-50 rounded-lg p-3">
                                <div class="text-sm font-semibold text-gray-700 mb-2">${type}</div>
                                <ul class="space-y-1 text-sm text-gray-600">
                                    ${types[type].map(s => `<li>• ${s.subject_name}</li>`).join('')}
                                </ul>
                            </div>
                        `;
                    });
                    
                    html += `</div></div>`;
                });
                
                if (html === '') {
                    html = `
                        <div class="text-center py-12">
                            <i data-lucide="alert-circle" class="w-12 h-12 text-red-500 mx-auto mb-4"></i>
                            <p class="text-gray-900 font-bold">No subjects found in database</p>
                            <p class="text-gray-600 text-sm mt-2">Please run the subject migration script</p>
                        </div>
                    `;
                }
                
                container.innerHTML = html;
                lucide.createIcons();
                
            } catch (error) {
                console.error('[v0] Error loading subject catalog:', error);
                container.innerHTML = `
                    <div class="text-center py-12">
                        <i data-lucide="x-circle" class="w-12 h-12 text-red-500 mx-auto mb-4"></i>
                        <p class="text-red-600 font-bold">Failed to load subject catalog</p>
                        <p class="text-red-500 text-sm mt-2">${error.message}</p>
                    </div>
                `;
                lucide.createIcons();
            }
        }
    </script>
</body>
</html>
