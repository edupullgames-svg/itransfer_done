<?php 
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/SearchService.php';

requireLogin();

$searchService = new SearchService($pdo);
$searches = $searchService->getSavedSearches(Auth::id());

require_once __DIR__ . '/../partials/header.php';
?>

<div class="min-h-screen bg-gray-50 pt-8 pb-12">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="mb-8 flex justify-between items-center">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Saved Searches</h1>
                <p class="text-gray-600 mt-1">Manage your job alerts and saved criteria.</p>
            </div>
            <a href="<?= BASE_PATH ?>/dashboard/browse" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition flex items-center gap-2">
                <i data-lucide="plus" class="w-4 h-4"></i>
                Create New
            </a>
        </div>

        <?php if (empty($searches)): ?>
            <div class="bg-white rounded-xl shadow-sm p-12 text-center">
                <div class="w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i data-lucide="search" class="w-8 h-8 text-blue-600"></i>
                </div>
                <h3 class="text-lg font-medium text-gray-900 mb-2">No saved searches yet</h3>
                <p class="text-gray-500 mb-6">Save your search criteria to get notified about new opportunities.</p>
                <a href="<?= BASE_PATH ?>/dashboard/browse" class="text-blue-600 font-medium hover:text-blue-800">Browse Opportunities &rarr;</a>
            </div>
        <?php else: ?>
            <div class="grid gap-6">
                <?php foreach ($searches as $search): 
                    $criteria = json_decode($search['criteria'], true);
                ?>
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4" id="search-<?= $search['id'] ?>">
                        <div>
                            <div class="flex items-center gap-3 mb-2">
                                <h3 class="text-lg font-bold text-gray-900"><?= htmlspecialchars($search['name']) ?></h3>
                                <?php if ($search['email_alerts']): ?>
                                    <span class="px-2 py-1 bg-green-100 text-green-700 text-xs font-bold rounded-full flex items-center gap-1">
                                        <i data-lucide="bell" class="w-3 h-3"></i> Alerts On
                                    </span>
                                <?php else: ?>
                                    <span class="px-2 py-1 bg-gray-100 text-gray-600 text-xs font-bold rounded-full">Alerts Off</span>
                                <?php endif; ?>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <?php foreach ($criteria as $key => $value): ?>
                                    <?php if ($value): ?>
                                        <span class="px-2 py-1 bg-blue-50 text-blue-700 text-xs rounded-md border border-blue-100">
                                            <?= ucfirst($key) ?>: <?= htmlspecialchars($value) ?>
                                        </span>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="flex items-center gap-3 w-full sm:w-auto">
                            <a href="<?= BASE_PATH ?>/dashboard/browse?<?= http_build_query($criteria) ?>" class="flex-1 sm:flex-none px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition text-center">
                                Run Search
                            </a>
                            <button onclick="deleteSearch(<?= $search['id'] ?>)" class="p-2 text-red-600 hover:bg-red-50 rounded-lg transition" title="Delete Search">
                                <i data-lucide="trash-2" class="w-5 h-5"></i>
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
async function deleteSearch(id) {
    if (!confirm('Are you sure you want to delete this saved search?')) return;

    try {
        const res = await fetch('<?= BASE_PATH ?>/api/search/delete.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id })
        });
        const data = await res.json();
        
        if (data.success) {
            document.getElementById(`search-${id}`).remove();
            if (document.querySelectorAll('[id^="search-"]').length === 0) {
                location.reload();
            }
        } else {
            alert('Failed to delete search');
        }
    } catch (e) {
        console.error(e);
        alert('An error occurred');
    }
}
</script>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>
