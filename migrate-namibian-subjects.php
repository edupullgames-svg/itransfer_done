<?php
/**
 * NAMIBIAN CURRICULUM SUBJECTS MIGRATION SCRIPT
 * This script safely replaces all subjects with official Namibian curriculum
 * Run this file in your browser: http://yourdomain.com/migrate-namibian-subjects.php
 */

require_once 'config.php';

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Namibian Subjects Migration</title>
    <style>
        body { font-family: system-ui; max-width: 1200px; margin: 50px auto; padding: 20px; }
        .success { color: green; }
        .error { color: red; }
        .warning { color: orange; }
        .info { color: blue; }
        pre { background: #f5f5f5; padding: 15px; border-radius: 5px; overflow-x: auto; }
        .phase-section { margin: 20px 0; padding: 15px; border: 1px solid #ddd; border-radius: 5px; }
    </style>
</head>
<body>
    <h1>🇳🇦 Namibian Curriculum Subjects Migration</h1>
    
<?php

try {
    // Step 1: Check current table structure
    echo "<div class='phase-section'>";
    echo "<h2>Step 1: Checking Table Structure</h2>";
    
    $stmt = $pdo->query("DESCRIBE subject_catalog");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p class='info'>Current table columns:</p><pre>";
    foreach ($columns as $col) {
        echo $col['Field'] . " - " . $col['Type'] . "\n";
    }
    echo "</pre>";
    echo "</div>";
    
    // Step 2: Show current data count
    echo "<div class='phase-section'>";
    echo "<h2>Step 2: Current Data</h2>";
    
    $stmt = $pdo->query("SELECT phase, COUNT(*) as count FROM subject_catalog GROUP BY phase");
    $currentData = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p class='warning'>Subjects currently in database:</p><pre>";
    foreach ($currentData as $row) {
        echo ($row['phase'] ?: 'NULL/EMPTY') . ": " . $row['count'] . " subjects\n";
    }
    echo "</pre>";
    echo "</div>";
    
    // Step 3: Delete all existing subjects
    echo "<div class='phase-section'>";
    echo "<h2>Step 3: Clearing Existing Data</h2>";
    
    $stmt = $pdo->exec("DELETE FROM subject_catalog");
    echo "<p class='success'>✓ Deleted all existing subjects (affected rows: $stmt)</p>";
    echo "</div>";
    
    // Step 4: Insert Namibian curriculum subjects
    echo "<div class='phase-section'>";
    echo "<h2>Step 4: Installing Namibian Curriculum</h2>";
    
    // All official Namibian subjects organized by phase
    $namibianSubjects = [
        'Junior Primary' => [
            ['name' => 'Mathematics', 'type' => 'Core', 'order' => 1],
            ['name' => 'Environmental Studies', 'type' => 'Core', 'order' => 2],
            ['name' => 'Life Skills', 'type' => 'Core', 'order' => 3],
            ['name' => 'Religious and Moral Education', 'type' => 'Core', 'order' => 4],
            ['name' => 'English', 'type' => 'Language', 'order' => 10],
            ['name' => 'Afrikaans', 'type' => 'Language', 'order' => 11],
            ['name' => 'Oshiwambo', 'type' => 'Language', 'order' => 12],
            ['name' => 'Otjiherero', 'type' => 'Language', 'order' => 13],
            ['name' => 'Silozi', 'type' => 'Language', 'order' => 14],
            ['name' => 'Rukwangali', 'type' => 'Language', 'order' => 15],
            ['name' => 'Khoekhoegowab', 'type' => 'Language', 'order' => 16],
            ['name' => 'Rumanyo', 'type' => 'Language', 'order' => 17],
            ['name' => 'Thimbukushu', 'type' => 'Language', 'order' => 18],
            ['name' => 'German', 'type' => 'Language', 'order' => 19],
        ],
        'Upper Primary' => [
            ['name' => 'English', 'type' => 'Compulsory', 'order' => 1],
            ['name' => 'Mathematics', 'type' => 'Compulsory', 'order' => 2],
            ['name' => 'Afrikaans', 'type' => 'Language', 'order' => 10],
            ['name' => 'Oshiwambo', 'type' => 'Language', 'order' => 11],
            ['name' => 'Otjiherero', 'type' => 'Language', 'order' => 12],
            ['name' => 'Silozi', 'type' => 'Language', 'order' => 13],
            ['name' => 'Rukwangali', 'type' => 'Language', 'order' => 14],
            ['name' => 'Khoekhoegowab', 'type' => 'Language', 'order' => 15],
            ['name' => 'Rumanyo', 'type' => 'Language', 'order' => 16],
            ['name' => 'Thimbukushu', 'type' => 'Language', 'order' => 17],
            ['name' => 'German', 'type' => 'Language', 'order' => 18],
            ['name' => 'Natural Science and Health Education', 'type' => 'Core', 'order' => 20],
            ['name' => 'Social Studies', 'type' => 'Core', 'order' => 21],
            ['name' => 'Religious and Moral Education', 'type' => 'Core', 'order' => 22],
            ['name' => 'Physical Education', 'type' => 'Core', 'order' => 23],
            ['name' => 'Art', 'type' => 'Elective', 'order' => 30],
            ['name' => 'Performing Arts', 'type' => 'Elective', 'order' => 31],
        ],
        'Junior Secondary' => [
            ['name' => 'English', 'type' => 'Compulsory', 'order' => 1],
            ['name' => 'Mathematics', 'type' => 'Compulsory', 'order' => 2],
            ['name' => 'Afrikaans', 'type' => 'Language', 'order' => 10],
            ['name' => 'Oshiwambo', 'type' => 'Language', 'order' => 11],
            ['name' => 'Otjiherero', 'type' => 'Language', 'order' => 12],
            ['name' => 'Silozi', 'type' => 'Language', 'order' => 13],
            ['name' => 'Rukwangali', 'type' => 'Language', 'order' => 14],
            ['name' => 'Khoekhoegowab', 'type' => 'Language', 'order' => 15],
            ['name' => 'Rumanyo', 'type' => 'Language', 'order' => 16],
            ['name' => 'Thimbukushu', 'type' => 'Language', 'order' => 17],
            ['name' => 'German', 'type' => 'Language', 'order' => 18],
            ['name' => 'Portuguese', 'type' => 'Language', 'order' => 19],
            ['name' => 'French', 'type' => 'Language', 'order' => 20],
            ['name' => 'Life Science', 'type' => 'Core', 'order' => 30],
            ['name' => 'Physical Science', 'type' => 'Core', 'order' => 31],
            ['name' => 'Biology', 'type' => 'Core', 'order' => 32],
            ['name' => 'Agricultural Science', 'type' => 'Elective', 'order' => 40],
            ['name' => 'Computer Studies', 'type' => 'Elective', 'order' => 41],
            ['name' => 'Business Studies', 'type' => 'Elective', 'order' => 42],
            ['name' => 'Accounting', 'type' => 'Elective', 'order' => 43],
            ['name' => 'Economics', 'type' => 'Elective', 'order' => 44],
            ['name' => 'Geography', 'type' => 'Elective', 'order' => 45],
            ['name' => 'History', 'type' => 'Elective', 'order' => 46],
            ['name' => 'Religious and Moral Education', 'type' => 'Elective', 'order' => 47],
            ['name' => 'Physical Education', 'type' => 'Elective', 'order' => 48],
            ['name' => 'Art and Design', 'type' => 'Elective', 'order' => 49],
            ['name' => 'Home Ecology', 'type' => 'Elective', 'order' => 50],
            ['name' => 'Entrepreneurship', 'type' => 'Elective', 'order' => 51],
        ],
        'Senior Secondary' => [
            ['name' => 'English', 'type' => 'Compulsory', 'order' => 1],
            ['name' => 'Mathematics', 'type' => 'Compulsory', 'order' => 2],
            ['name' => 'Mathematics Extended', 'type' => 'Elective', 'order' => 3],
            ['name' => 'Afrikaans', 'type' => 'Language', 'order' => 10],
            ['name' => 'Oshiwambo', 'type' => 'Language', 'order' => 11],
            ['name' => 'Otjiherero', 'type' => 'Language', 'order' => 12],
            ['name' => 'Silozi', 'type' => 'Language', 'order' => 13],
            ['name' => 'Rukwangali', 'type' => 'Language', 'order' => 14],
            ['name' => 'Khoekhoegowab', 'type' => 'Language', 'order' => 15],
            ['name' => 'Rumanyo', 'type' => 'Language', 'order' => 16],
            ['name' => 'Thimbukushu', 'type' => 'Language', 'order' => 17],
            ['name' => 'German', 'type' => 'Language', 'order' => 18],
            ['name' => 'Portuguese', 'type' => 'Language', 'order' => 19],
            ['name' => 'French', 'type' => 'Language', 'order' => 20],
            ['name' => 'Biology', 'type' => 'Core', 'order' => 30],
            ['name' => 'Chemistry', 'type' => 'Core', 'order' => 31],
            ['name' => 'Physics', 'type' => 'Core', 'order' => 32],
            ['name' => 'Physical Science', 'type' => 'Core', 'order' => 33],
            ['name' => 'Agricultural Science', 'type' => 'Core', 'order' => 34],
            ['name' => 'Geography', 'type' => 'Core', 'order' => 40],
            ['name' => 'History', 'type' => 'Core', 'order' => 41],
            ['name' => 'Development Studies', 'type' => 'Core', 'order' => 42],
            ['name' => 'Religious and Moral Education', 'type' => 'Core', 'order' => 43],
            ['name' => 'Accounting', 'type' => 'Core', 'order' => 50],
            ['name' => 'Business Studies', 'type' => 'Core', 'order' => 51],
            ['name' => 'Economics', 'type' => 'Core', 'order' => 52],
            ['name' => 'Entrepreneurship', 'type' => 'Core', 'order' => 53],
            ['name' => 'Information Technology', 'type' => 'Elective', 'order' => 60],
            ['name' => 'Computer Studies', 'type' => 'Elective', 'order' => 61],
            ['name' => 'Art and Design', 'type' => 'Elective', 'order' => 62],
            ['name' => 'Home Ecology', 'type' => 'Elective', 'order' => 63],
            ['name' => 'Physical Education', 'type' => 'Elective', 'order' => 64],
            ['name' => 'Music', 'type' => 'Elective', 'order' => 65],
        ]
    ];
    
    $stmt = $pdo->prepare("
        INSERT INTO subject_catalog (phase, subject_name, subject_type, display_order) 
        VALUES (?, ?, ?, ?)
    ");
    
    $totalInserted = 0;
    foreach ($namibianSubjects as $phase => $subjects) {
        echo "<p class='info'><strong>" . $phase . "</strong></p>";
        echo "<ul>";
        
        foreach ($subjects as $subject) {
            $stmt->execute([
                $phase,
                $subject['name'],
                $subject['type'],
                $subject['order']
            ]);
            echo "<li class='success'>✓ {$subject['name']} ({$subject['type']})</li>";
            $totalInserted++;
        }
        
        echo "</ul>";
    }
    
    echo "<p class='success'><strong>✓ Successfully installed $totalInserted Namibian curriculum subjects!</strong></p>";
    echo "</div>";
    
    // Step 5: Verify installation
    echo "<div class='phase-section'>";
    echo "<h2>Step 5: Verification</h2>";
    
    $stmt = $pdo->query("SELECT phase, COUNT(*) as count FROM subject_catalog GROUP BY phase ORDER BY phase");
    $verification = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p class='success'>Subjects now in database:</p><pre>";
    foreach ($verification as $row) {
        echo strtoupper($row['phase']) . ": " . $row['count'] . " subjects\n";
    }
    echo "</pre>";
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM subject_catalog");
    $total = $stmt->fetch()['total'];
    echo "<p class='success'><strong>Total: $total subjects installed</strong></p>";
    echo "</div>";
    
    echo "<div class='phase-section' style='background: #d4edda; border-color: #c3e6cb;'>";
    echo "<h2>✅ Migration Complete!</h2>";
    echo "<p>The Namibian curriculum has been successfully installed.</p>";
    echo "<p><strong>Next steps:</strong></p>";
    echo "<ul>";
    echo "<li>Test onboarding flow (Step 3 - Subjects & Grades)</li>";
    echo "<li>Test admin user detail edit (Subjects section)</li>";
    echo "<li>Verify Junior Primary auto-selection works correctly</li>";
    echo "<li>Delete this file for security: <code>migrate-namibian-subjects.php</code></li>";
    echo "</ul>";
    echo "</div>";
    
} catch (PDOException $e) {
    echo "<div class='phase-section' style='background: #f8d7da; border-color: #f5c6cb;'>";
    echo "<h2 class='error'>❌ Error</h2>";
    echo "<p class='error'>Database error: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
    echo "</div>";
}

?>

</body>
</html>
