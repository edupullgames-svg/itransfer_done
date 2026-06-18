<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/Auth.php';

try {
    if (!isLoggedIn()) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }

    function calculatePhasesFromGrades($grades) {
        if (empty($grades)) return [];
        
        $gradeArray = array_map('trim', explode(',', $grades));
        $validGrades = array_filter($gradeArray, function($g) {
            return is_numeric($g) && $g >= 1 && $g <= 12;
        });
        
        if (empty($validGrades)) return [];
        
        $phases = [];
        $validGrades = array_map('intval', $validGrades);
        
        if (array_intersect($validGrades, [1, 2, 3])) $phases[] = "Junior Primary";
        if (array_intersect($validGrades, [4, 5, 6, 7])) $phases[] = "Upper Primary";
        if (array_intersect($validGrades, [8, 9])) $phases[] = "Junior Secondary";
        if (array_intersect($validGrades, [10, 11, 12])) $phases[] = "Senior Secondary";
        
        return $phases;
    }
    
    function getGradesForPhase($grades, $phase) {
        if (empty($grades)) return [];
        
        $gradeArray = array_map('intval', array_filter(array_map('trim', explode(',', $grades)), 'is_numeric'));
        
        switch ($phase) {
            case "Junior Primary": return array_values(array_intersect($gradeArray, [1, 2, 3]));
            case "Upper Primary": return array_values(array_intersect($gradeArray, [4, 5, 6, 7]));
            case "Junior Secondary": return array_values(array_intersect($gradeArray, [8, 9]));
            case "Senior Secondary": return array_values(array_intersect($gradeArray, [10, 11, 12]));
            default: return [];
        }
    }

    $userId = $_SESSION['user_id'];
    $basePath = defined('BASE_PATH') ? BASE_PATH : '';

    error_log("[TransferRequests] Fetching requests for user_id: $userId");

    // Get user's transfer requests with complete location information
    $stmt = $pdo->prepare("
        SELECT 
            tr.id,
            tr.user_id,
            tr.notes as reason,
            tr.notes,
            tr.subjects,
            tr.grades,
            tr.status,
            tr.is_featured,
            tr.created_at,
            tr.updated_at,
            tr.expires_at,
            tr.current_region_id,
            tr.desired_region_id,
            tr.current_school_id,
            
            -- Current location from user profile
            u.name as user_name,
            u.email as user_email,
            u.gender,
            u.profile_picture_url,
            u.role as user_role,
            
            -- Add grades_taught and subjects_taught from profiles for phase calculation
            p.grades_taught,
            p.subjects_taught,
            
            -- Current school info - check multiple sources
            COALESCE(
                cs.name,
                s.name, 
                'School not specified'
            ) as current_school_name,
            
            -- Current circuit - check multiple sources  
            COALESCE(
                cc.name,
                c.name, 
                ''
            ) as current_circuit_name,
            
            -- Current region - check multiple sources
            COALESCE(
                ccr.name,
                cr.name,
                r.name, 
                'Region not specified'
            ) as current_region_name,
            
            -- Desired region from transfer request
            COALESCE(dr.name, '') as desired_region_name,
            
            -- Get all preferred destinations
            (SELECT GROUP_CONCAT(DISTINCT reg.name SEPARATOR ', ') 
             FROM transfer_request_destinations trd 
             LEFT JOIN regions reg ON trd.region_id = reg.id 
             WHERE trd.request_id = tr.id) as preferred_regions,
             
            -- Get preferred circuits
            (SELECT GROUP_CONCAT(DISTINCT circ.name SEPARATOR ', ') 
             FROM transfer_request_destinations trd 
             LEFT JOIN circuits circ ON trd.circuit_id = circ.id 
             WHERE trd.request_id = tr.id AND trd.circuit_id IS NOT NULL) as preferred_circuits,
             
            -- Get preferred schools
            (SELECT GROUP_CONCAT(DISTINCT sch.name SEPARATOR ', ') 
             FROM transfer_request_destinations trd 
             LEFT JOIN schools sch ON trd.school_id = sch.id 
             WHERE trd.request_id = tr.id AND trd.school_id IS NOT NULL) as preferred_schools,
             
            -- Subject name for display
            COALESCE(tr.subjects, p.subjects_taught, 'General') as subject_name
            
        FROM transfer_requests tr
        JOIN users u ON tr.user_id = u.id
        LEFT JOIN profiles p ON u.id = p.user_id
        
        -- Current school from transfer request directly
        LEFT JOIN schools cs ON tr.current_school_id = cs.id
        LEFT JOIN circuits cc ON cs.circuit_id = cc.id
        LEFT JOIN regions ccr ON cc.region_id = ccr.id
        
        -- Current school from profile/user
        LEFT JOIN schools s ON COALESCE(p.current_school_id, u.current_school_id) = s.id
        LEFT JOIN circuits c ON s.circuit_id = c.id
        LEFT JOIN regions r ON c.region_id = r.id
        
        -- Regions from transfer request
        LEFT JOIN regions cr ON tr.current_region_id = cr.id
        LEFT JOIN regions dr ON tr.desired_region_id = dr.id
        
        WHERE tr.user_id = ?
        ORDER BY tr.created_at DESC
    ");
    
    $stmt->execute([$userId]);
    $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

    error_log("[TransferRequests] Found " . count($requests) . " requests for user_id: $userId");

    // Post-process to add avatar URLs and format data
    foreach ($requests as &$req) {
        $gender = strtolower($req['gender'] ?? 'male');
        if ($gender !== 'male' && $gender !== 'female') {
            $gender = 'male';
        }
        $defaultAvatar = $basePath . '/assets/images/avatars/' . $gender . '.webp';
        
        if (empty($req['profile_picture_url'])) {
            $req['user_avatar'] = $defaultAvatar;
        } else {
            $req['user_avatar'] = $req['profile_picture_url'];
        }
        
        // Format preferred regions display
        if (empty($req['preferred_regions']) && !empty($req['desired_region_name'])) {
            $req['preferred_regions'] = $req['desired_region_name'];
        }
        if (empty($req['preferred_regions'])) {
            $req['preferred_regions'] = 'Any Region';
        }
        
        $grades = $req['grades_taught'] ?? $req['grades'] ?? '';
        $subjects = $req['subjects_taught'] ?? $req['subjects'] ?? '';
        
        $calculatedPhases = calculatePhasesFromGrades($grades);
        $req['calculated_phases'] = $calculatedPhases;
        
        // Calculate phase-grade mapping
        $phaseGradeMapping = [];
        foreach ($calculatedPhases as $phase) {
            $phaseGrades = getGradesForPhase($grades, $phase);
            if (!empty($phaseGrades)) {
                sort($phaseGrades);
                $phaseGradeMapping[$phase] = $phaseGrades;
            }
        }
        $req['phase_grade_mapping'] = $phaseGradeMapping;
        $req['display_grades'] = $grades;
        $req['display_subjects'] = $subjects;
    }

    echo json_encode(['success' => true, 'data' => $requests]);

} catch (Exception $e) {
    error_log("My Requests API Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
?>
