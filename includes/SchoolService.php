<?php
// config.php is already loaded by the main entry point

class SchoolService {
    private $pdo;

    public function __construct($pdo = null) {
        if ($pdo !== null) {
            $this->pdo = $pdo;
        } elseif (isset($GLOBALS['pdo'])) {
            $this->pdo = $GLOBALS['pdo'];
        } else {
            throw new Exception("Database connection not available - SchoolService requires PDO");
        }
    }

    // ============================================================================
    // REGIONS CRUD
    // ============================================================================
    
    public function getAllRegions() {
        $stmt = $this->pdo->query("SELECT * FROM regions ORDER BY name");
        return $stmt->fetchAll();
    }

    public function getRegionById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM regions WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function createRegion($name) {
        $stmt = $this->pdo->prepare("INSERT INTO regions (name) VALUES (?)");
        return $stmt->execute([$name]);
    }

    public function updateRegion($id, $name) {
        $stmt = $this->pdo->prepare("UPDATE regions SET name = ? WHERE id = ?");
        return $stmt->execute([$name, $id]);
    }

    public function deleteRegion($id) {
        $stmt = $this->pdo->prepare("DELETE FROM regions WHERE id = ?");
        return $stmt->execute([$id]);
    }

    // ============================================================================
    // CIRCUITS CRUD
    // ============================================================================
    
    public function getAllCircuits() {
        $stmt = $this->pdo->query("
            SELECT c.*, r.name as region_name 
            FROM circuits c 
            JOIN regions r ON c.region_id = r.id 
            ORDER BY r.name, c.name
        ");
        return $stmt->fetchAll();
    }

    public function getCircuitsByRegion($regionId) {
        $stmt = $this->pdo->prepare("
            SELECT c.*, r.name as region_name 
            FROM circuits c 
            JOIN regions r ON c.region_id = r.id 
            WHERE c.region_id = ? 
            ORDER BY c.name
        ");
        $stmt->execute([$regionId]);
        return $stmt->fetchAll();
    }

    public function getCircuitById($id) {
        $stmt = $this->pdo->prepare("
            SELECT c.*, r.name as region_name 
            FROM circuits c 
            JOIN regions r ON c.region_id = r.id 
            WHERE c.id = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function createCircuit($regionId, $name) {
        $stmt = $this->pdo->prepare("INSERT INTO circuits (region_id, name) VALUES (?, ?)");
        return $stmt->execute([$regionId, $name]);
    }

    public function updateCircuit($id, $regionId, $name) {
        $stmt = $this->pdo->prepare("UPDATE circuits SET region_id = ?, name = ? WHERE id = ?");
        return $stmt->execute([$regionId, $name, $id]);
    }

    public function deleteCircuit($id) {
        $stmt = $this->pdo->prepare("DELETE FROM circuits WHERE id = ?");
        return $stmt->execute([$id]);
    }

    // ============================================================================
    // SCHOOLS CRUD
    // ============================================================================
    
    public function getAllSchools() {
        $stmt = $this->pdo->query("
            SELECT s.*, c.name as circuit_name, r.name as region_name 
            FROM schools s 
            JOIN circuits c ON s.circuit_id = c.id 
            JOIN regions r ON c.region_id = r.id 
            ORDER BY r.name, c.name, s.name
        ");
        return $stmt->fetchAll();
    }

    public function getSchoolsByCircuit($circuitId) {
        $stmt = $this->pdo->prepare("
            SELECT s.*, c.name as circuit_name, r.name as region_name 
            FROM schools s 
            JOIN circuits c ON s.circuit_id = c.id 
            JOIN regions r ON c.region_id = r.id 
            WHERE s.circuit_id = ? 
            ORDER BY s.name
        ");
        $stmt->execute([$circuitId]);
        return $stmt->fetchAll();
    }

    public function getSchoolsByRegion($regionId) {
        $stmt = $this->pdo->prepare("
            SELECT s.*, c.name as circuit_name, r.name as region_name 
            FROM schools s 
            JOIN circuits c ON s.circuit_id = c.id 
            JOIN regions r ON c.region_id = r.id 
            WHERE c.region_id = ? 
            ORDER BY s.name
        ");
        $stmt->execute([$regionId]);
        return $stmt->fetchAll();
    }

    public function getSchoolById($id) {
        $stmt = $this->pdo->prepare("
            SELECT s.*, c.name as circuit_name, r.name as region_name, c.region_id 
            FROM schools s 
            JOIN circuits c ON s.circuit_id = c.id 
            JOIN regions r ON c.region_id = r.id 
            WHERE s.id = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function createSchool($circuitId, $name, $type = 'Primary') {
        $stmt = $this->pdo->prepare("INSERT INTO schools (circuit_id, name, type) VALUES (?, ?, ?)");
        return $stmt->execute([$circuitId, $name, $type]);
    }

    public function updateSchool($id, $circuitId, $name, $type) {
        $stmt = $this->pdo->prepare("UPDATE schools SET circuit_id = ?, name = ?, type = ? WHERE id = ?");
        return $stmt->execute([$circuitId, $name, $type, $id]);
    }

    public function deleteSchool($id) {
        $stmt = $this->pdo->prepare("DELETE FROM schools WHERE id = ?");
        return $stmt->execute([$id]);
    }

    // ============================================================================
    // BULK IMPORT FROM EXCEL
    // ============================================================================
    
    public function bulkImportRegions($regions) {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare("INSERT INTO regions (name) VALUES (?) ON DUPLICATE KEY UPDATE name = VALUES(name)");
            foreach ($regions as $region) {
                $stmt->execute([$region['name']]);
            }
            $this->pdo->commit();
            return true;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function bulkImportCircuits($circuits) {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare("INSERT INTO circuits (region_id, name) VALUES (?, ?)");
            foreach ($circuits as $circuit) {
                $stmt->execute([$circuit['region_id'], $circuit['name']]);
            }
            $this->pdo->commit();
            return true;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function bulkImportSchools($schools) {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare("INSERT INTO schools (circuit_id, name, type) VALUES (?, ?, ?)");
            foreach ($schools as $school) {
                $stmt->execute([$school['circuit_id'], $school['name'], $school['type']]);
            }
            $this->pdo->commit();
            return true;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    // ============================================================================
    // SEARCH & FILTER
    // ============================================================================
    
    public function searchSchools($query) {
        $stmt = $this->pdo->prepare("
            SELECT s.*, c.name as circuit_name, r.name as region_name 
            FROM schools s 
            JOIN circuits c ON s.circuit_id = c.id 
            JOIN regions r ON c.region_id = r.id 
            WHERE s.name LIKE ? OR c.name LIKE ? OR r.name LIKE ?
            ORDER BY s.name
            LIMIT 50
        ");
        $searchTerm = "%{$query}%";
        $stmt->execute([$searchTerm, $searchTerm, $searchTerm]);
        return $stmt->fetchAll();
    }
}
?>
