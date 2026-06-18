<?php
/**
 * Migration Script: Populate user_grades and user_subjects from profiles table
 * This fixes the issue where users have data in profiles but not in normalized tables
 */

require_once 'config.php';

// Set execution time and memory limits
set_time_limit(300);
ini_set('memory_limit', '256M');

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>User Data Normalization Migration</title>
    <style>
        body { font-family: monospace; padding: 20px; background: #f5f5f5; }
        .success { color: green; font-weight: bold; }
        .error { color: red; font-weight: bold; }
        .info { color: blue; }
        .section { background: white; padding: 15px; margin: 10px 0; border-radius: 5px; }
        table { border-collapse: collapse; width: 100%; margin: 10px 0; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #4CAF50; color: white; }
    </style>
</head>
<body>

<h1>User Data Normalization Migration</h1>

<?php

try {
    // Database connection
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    
    echo "<div class='section'>";
    echo "<h2>Step 1: Identify Users Needing Migration</h2>";
    
    // Find users with data in profiles but missing from normalized tables
    $query = "
        SELECT 
            p.user_id,
            p.grades_taught,
            p.subjects_taught
        FROM profiles p
        INNER JOIN users u ON p.user_id = u.id
        WHERE (p.grades_taught IS NOT NULL AND p.grades_taught != '')
           OR (p.subjects_taught IS NOT NULL AND p.subjects_taught != '')
    ";
    
    $result = $conn->query($query);
    $usersToMigrate = [];
    
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $usersToMigrate[] = $row;
        }
    }
    
    echo "<p class='info'>Found " . count($usersToMigrate) . " users with profile data</p>";
    echo "</div>";
    
    // Get all subjects for mapping
    echo "<div class='section'>";
    echo "<h2>Step 2: Load Subject Mappings</h2>";
    
    $subjectsMap = [];
    $subjectsQuery = "SELECT id, name FROM subjects";
    $subjectsResult = $conn->query($subjectsQuery);
    
    if ($subjectsResult) {
        while ($subject = $subjectsResult->fetch_assoc()) {
            $subjectsMap[strtolower(trim($subject['name']))] = $subject['id'];
        }
    }
    
    echo "<p class='info'>Loaded " . count($subjectsMap) . " subjects for mapping</p>";
    echo "</div>";
    
    // Start migration
    echo "<div class='section'>";
    echo "<h2>Step 3: Migrate Data</h2>";
    
    $gradesInserted = 0;
    $subjectsInserted = 0;
    $errors = [];
    
    foreach ($usersToMigrate as $user) {
        $userId = $user['user_id'];
        
        // Migrate GRADES
        if (!empty($user['grades_taught'])) {
            $grades = explode(',', $user['grades_taught']);
            
            foreach ($grades as $grade) {
                $grade = trim($grade);
                if (is_numeric($grade)) {
                    $gradeNum = intval($grade);
                    $isPrimary = ($gradeNum >= 0 && $gradeNum <= 7) ? 1 : 0;
                    
                    // Check if already exists
                    $checkStmt = $conn->prepare("SELECT id FROM user_grades WHERE user_id = ? AND grade_level = ?");
                    $checkStmt->bind_param("ii", $userId, $gradeNum);
                    $checkStmt->execute();
                    $checkResult = $checkStmt->get_result();
                    
                    if ($checkResult->num_rows == 0) {
                        // Insert new grade
                        $insertStmt = $conn->prepare("INSERT INTO user_grades (user_id, grade_level, is_primary, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())");
                        $insertStmt->bind_param("iii", $userId, $gradeNum, $isPrimary);
                        
                        if ($insertStmt->execute()) {
                            $gradesInserted++;
                        } else {
                            $errors[] = "Failed to insert grade $gradeNum for user $userId: " . $insertStmt->error;
                        }
                        $insertStmt->close();
                    }
                    $checkStmt->close();
                }
            }
        }
        
        // Migrate SUBJECTS
        if (!empty($user['subjects_taught'])) {
            $subjects = explode(',', $user['subjects_taught']);
            
            foreach ($subjects as $subjectName) {
                $subjectName = trim($subjectName);
                $subjectKey = strtolower($subjectName);
                
                // Try exact match first
                $subjectId = null;
                if (isset($subjectsMap[$subjectKey])) {
                    $subjectId = $subjectsMap[$subjectKey];
                } else {
                    // Try fuzzy match
                    foreach ($subjectsMap as $name => $id) {
                        if (stripos($name, $subjectName) !== false || stripos($subjectName, $name) !== false) {
                            $subjectId = $id;
                            break;
                        }
                    }
                }
                
                if ($subjectId) {
                    // Check if already exists
                    $checkStmt = $conn->prepare("SELECT id FROM user_subjects WHERE user_id = ? AND subject_id = ?");
                    $checkStmt->bind_param("ii", $userId, $subjectId);
                    $checkStmt->execute();
                    $checkResult = $checkStmt->get_result();
                    
                    if ($checkResult->num_rows == 0) {
                        // Insert new subject
                        $insertStmt = $conn->prepare("INSERT INTO user_subjects (user_id, subject_id, created_at, updated_at) VALUES (?, ?, NOW(), NOW())");
                        $insertStmt->bind_param("ii", $userId, $subjectId);
                        
                        if ($insertStmt->execute()) {
                            $subjectsInserted++;
                        } else {
                            $errors[] = "Failed to insert subject $subjectName for user $userId: " . $insertStmt->error;
                        }
                        $insertStmt->close();
                    }
                    $checkStmt->close();
                } else {
                    $errors[] = "Could not map subject '$subjectName' for user $userId";
                }
            }
        }
    }
    
    echo "<p class='success'>✓ Inserted $gradesInserted grade records</p>";
    echo "<p class='success'>✓ Inserted $subjectsInserted subject records</p>";
    
    if (!empty($errors)) {
        echo "<h3 class='error'>Errors encountered:</h3>";
        echo "<ul>";
        foreach (array_slice($errors, 0, 20) as $error) {
            echo "<li class='error'>$error</li>";
        }
        if (count($errors) > 20) {
            echo "<li class='info'>... and " . (count($errors) - 20) . " more errors</li>";
        }
        echo "</ul>";
    }
    echo "</div>";
    
    // Verify specific users
    echo "<div class='section'>";
    echo "<h2>Step 4: Verify User 672, 676, 639</h2>";
    
    $verifyUsers = [672, 676, 639];
    
    echo "<table>";
    echo "<tr><th>User ID</th><th>Grades Count</th><th>Subjects Count</th><th>Status</th></tr>";
    
    foreach ($verifyUsers as $verifyUserId) {
        $stmt = $conn->prepare("
            SELECT 
                (SELECT COUNT(*) FROM user_grades WHERE user_id = ?) as grades_count,
                (SELECT COUNT(*) FROM user_subjects WHERE user_id = ?) as subjects_count
        ");
        $stmt->bind_param("ii", $verifyUserId, $verifyUserId);
        $stmt->execute();
        $result = $stmt->get_result();
        $data = $result->fetch_assoc();
        
        $status = ($data['grades_count'] > 0 && $data['subjects_count'] > 0) ? 
                  "<span class='success'>✓ COMPLETE</span>" : 
                  "<span class='error'>✗ INCOMPLETE</span>";
        
        echo "<tr>";
        echo "<td>$verifyUserId</td>";
        echo "<td>{$data['grades_count']}</td>";
        echo "<td>{$data['subjects_count']}</td>";
        echo "<td>$status</td>";
        echo "</tr>";
        
        $stmt->close();
    }
    
    echo "</table>";
    echo "</div>";
    
    // Overall statistics
    echo "<div class='section'>";
    echo "<h2>Step 5: Overall Statistics</h2>";
    
    $statsQuery = "
        SELECT 
            COUNT(DISTINCT ug.user_id) as users_with_grades,
            COUNT(DISTINCT us.user_id) as users_with_subjects,
            COUNT(DISTINCT p.user_id) as total_profiles
        FROM profiles p
        LEFT JOIN user_grades ug ON p.user_id = ug.user_id
        LEFT JOIN user_subjects us ON p.user_id = us.user_id
    ";
    
    $statsResult = $conn->query($statsQuery);
    $stats = $statsResult->fetch_assoc();
    
    echo "<table>";
    echo "<tr><th>Metric</th><th>Count</th></tr>";
    echo "<tr><td>Total Profiles</td><td>{$stats['total_profiles']}</td></tr>";
    echo "<tr><td>Users with Grades</td><td>{$stats['users_with_grades']}</td></tr>";
    echo "<tr><td>Users with Subjects</td><td>{$stats['users_with_subjects']}</td></tr>";
    echo "</table>";
    
    echo "</div>";
    
    $conn->close();
    
    echo "<div class='section success'>";
    echo "<h2>✓ Migration Complete!</h2>";
    echo "<p>Users 672, 676, and others should now display subjects and grades correctly in the match system.</p>";
    echo "<p><strong>Next Step:</strong> Visit the match diagnostic tool to verify: <a href='admin/tools/diagnose-match-score.php'>diagnose-match-score.php</a></p>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div class='section error'>";
    echo "<h2>Error</h2>";
    echo "<p>" . $e->getMessage() . "</p>";
    echo "</div>";
}

?>

</body>
</html>
