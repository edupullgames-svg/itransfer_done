<?php
/**
 * Legacy User Phase Assignment Tool
 * Automatically assigns teaching phases based on subjects and grades
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

requireLogin();
$adminUser = requireAdminAccess();

// Phase assignment rules based on grades
$phaseRules = [
    'Junior Primary' => ['Grade 0', 'Grade 1', 'Grade 2', 'Grade 3', 'R', 'Grade R'],
    'Upper Primary' => ['Grade 4', 'Grade 5', 'Grade 6', 'Grade 7'],
    'Junior Secondary' => ['Grade 8', 'Grade 9', 'Grade 10'],
    'Senior Secondary' => ['Grade 11', 'Grade 12']
];

$usersToFix = [];
$totalUsers = 0;
$fixedCount = 0;
$errors = [];

try {
    // Check if columns exist first
    $columnsCheck = $pdo->query("SHOW COLUMNS FROM profiles LIKE 'teaching_phase'")->fetch();
    $primaryPhaseCheck = $pdo->query("SHOW COLUMNS FROM profiles LIKE 'primary_teaching_phase'")->fetch();
    
    if (!$columnsCheck) {
        $errors[] = "Column 'teaching_phase' does not exist in profiles table. Please run migration 008.";
    } else {
        $stmt = $pdo->query("
            SELECT p.user_id, p.subjects_taught as subjects, p.grades_taught as grades, u.name, u.email
            FROM profiles p
            JOIN users u ON p.user_id = u.id
            WHERE (p.teaching_phase IS NULL OR p.teaching_phase = '' OR p.teaching_phase = 'Not specified')
            AND u.role = 'teacher'
            AND p.grades_taught IS NOT NULL AND p.grades_taught != ''
        ");
        
        $usersToFix = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $totalUsers = count($usersToFix);
    }
} catch (Exception $e) {
    $errors[] = "Database error: " . $e->getMessage();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['execute']) && $totalUsers > 0) {
    $pdo->beginTransaction();
    
    try {
        foreach ($usersToFix as $user) {
            $grades = array_filter(array_map('trim', explode(',', $user['grades'])));
            
            // Normalize grade format (remove "Grade " prefix if present)
            $normalizedGrades = array_map(function($grade) {
                return str_replace('Grade ', '', trim($grade));
            }, $grades);
            
            // Determine phases based on grades (can be multiple phases)
            $assignedPhases = [];
            foreach ($phaseRules as $phase => $phaseGrades) {
                // Normalize phase grades for comparison
                $normalizedPhaseGrades = array_map(function($g) {
                    return str_replace('Grade ', '', trim($g));
                }, $phaseGrades);
                
                $matchCount = count(array_intersect($normalizedGrades, $normalizedPhaseGrades));
                if ($matchCount > 0) {
                    $assignedPhases[] = $phase;
                }
            }
            
            if (!empty($assignedPhases)) {
                // Primary phase is the first one
                $primaryPhase = $assignedPhases[0];
                
                // Build teaching_phases JSON
                $teachingPhasesData = [];
                foreach ($assignedPhases as $phase) {
                    $subjects = $user['subjects'] ? array_filter(array_map('trim', explode(',', $user['subjects']))) : [];
                    $teachingPhasesData[$phase] = [
                        'subjects' => $subjects,
                        'grades' => $grades
                    ];
                }
                
                // Update with both old and new columns
                $updateSql = "UPDATE profiles SET teaching_phase = ?";
                $params = [$primaryPhase];
                
                if ($primaryPhaseCheck) {
                    $updateSql .= ", primary_teaching_phase = ?, teaching_phases = ?";
                    $params[] = $primaryPhase;
                    $params[] = json_encode($teachingPhasesData);
                }
                
                $updateSql .= " WHERE user_id = ?";
                $params[] = $user['user_id'];
                
                $stmt = $pdo->prepare($updateSql);
                $stmt->execute($params);
                $fixedCount++;
            } else {
                $errors[] = "User {$user['name']} ({$user['email']}): Could not determine phase from grades: {$user['grades']}";
            }
        }
        
        $pdo->commit();
        $success = true;
    } catch (Exception $e) {
        $pdo->rollBack();
        $errors[] = "Transaction failed: " . $e->getMessage();
        $success = false;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Legacy User Phase Assignment Tool</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 p-8">
    <div class="max-w-4xl mx-auto">
        <div class="bg-white rounded-lg shadow-lg p-8">
            <h1 class="text-2xl font-bold mb-6">Legacy User Phase Assignment Tool</h1>
            
            <!-- Added back button -->
            <a href="../dashboard.php" class="inline-block mb-4 text-blue-600 hover:text-blue-800">← Back to Admin Dashboard</a>
            
            <?php if (isset($success) && $success): ?>
                <div class="bg-green-50 border border-green-200 rounded-lg p-4 mb-6">
                    <h3 class="font-bold text-green-800">Success!</h3>
                    <p class="text-green-700">Fixed <?= $fixedCount ?> out of <?= $totalUsers ?> users.</p>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($errors)): ?>
                <div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-6">
                    <h3 class="font-bold text-red-800">Errors:</h3>
                    <ul class="list-disc list-inside text-red-700">
                        <?php foreach ($errors as $error): ?>
                            <li><?= htmlspecialchars($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            
            <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-6">
                <h3 class="font-bold text-blue-800">Found <?= $totalUsers ?> users without teaching phase</h3>
                <p class="text-blue-700">This tool will automatically assign phases based on their grade levels.</p>
                <p class="text-blue-600 text-sm mt-2">Note: Users can teach multiple phases if their grades span across phases.</p>
            </div>
            
            <?php if ($totalUsers > 0): ?>
                <div class="mb-6">
                    <h3 class="font-semibold mb-3">Preview (first 10):</h3>
                    <div class="overflow-x-auto">
                        <table class="min-w-full border">
                            <thead class="bg-gray-100">
                                <tr>
                                    <th class="border px-4 py-2">Name</th>
                                    <th class="border px-4 py-2">Email</th>
                                    <th class="border px-4 py-2">Grades</th>
                                    <th class="border px-4 py-2">Will Assign</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach (array_slice($usersToFix, 0, 10) as $user): 
                                    $grades = array_filter(array_map('trim', explode(',', $user['grades'])));
                                    $normalizedGrades = array_map(function($g) {
                                        return str_replace('Grade ', '', trim($g));
                                    }, $grades);
                                    
                                    $assignedPhases = [];
                                    foreach ($phaseRules as $phase => $phaseGrades) {
                                        $normalizedPhaseGrades = array_map(function($g) {
                                            return str_replace('Grade ', '', trim($g));
                                        }, $phaseGrades);
                                        
                                        if (count(array_intersect($normalizedGrades, $normalizedPhaseGrades)) > 0) {
                                            $assignedPhases[] = $phase;
                                        }
                                    }
                                    $assignedPhaseStr = !empty($assignedPhases) ? implode(', ', $assignedPhases) : 'Unknown';
                                ?>
                                    <tr>
                                        <td class="border px-4 py-2"><?= htmlspecialchars($user['name']) ?></td>
                                        <td class="border px-4 py-2"><?= htmlspecialchars($user['email']) ?></td>
                                        <td class="border px-4 py-2"><?= htmlspecialchars($user['grades']) ?></td>
                                        <td class="border px-4 py-2 font-semibold">
                                            <?= htmlspecialchars($assignedPhaseStr) ?>
                                            <?php if (count($assignedPhases) > 1): ?>
                                                <span class="text-xs text-purple-600">(Multi-phase)</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <form method="POST" onsubmit="return confirm('Are you sure you want to assign phases to <?= $totalUsers ?> users?');">
                    <button type="submit" name="execute" value="1" class="px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 font-bold">
                        Execute Phase Assignment for All <?= $totalUsers ?> Users
                    </button>
                </form>
            <?php else: ?>
                <p class="text-green-600 font-semibold">All users already have teaching phases assigned!</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
