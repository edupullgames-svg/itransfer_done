/**
     * Get available subjects for a specific phase
     */
    public function getSubjectsForPhase($phase) {
        $sql = "SELECT DISTINCT subject 
                FROM syllabus 
                WHERE phase = ? 
                ORDER BY subject";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$phase]);
        
        $subjects = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $subjects[] = $row['subject'];
        }
        
        return $subjects;
    }
    
    /**
     * Get available grades for a specific phase
     */
    public function getGradesForPhase($phase) {
        $sql = "SELECT DISTINCT grade 
                FROM syllabus 
                WHERE phase = ? 
                ORDER BY grade";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$phase]);
        
        $grades = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $grades[] = $row['grade'];
        }
        
        return $grades;
    }
