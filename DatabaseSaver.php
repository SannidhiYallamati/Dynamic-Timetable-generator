<?php
// DatabaseSaver.php - Handles saving timetable to database

require_once 'config.php';
require_once 'Database.php';

class DatabaseSaver {
    
    private $db;
    
    public function __construct(Database $db) {
        $this->db = $db;
    }
    
    // Save timetable data to database
    public function saveTimetable($timetableData) {
        try {
            $this->db->beginTransaction();
            
            // Clear existing timetable
            $this->db->query("DELETE FROM final_timetable");
            
            // Prepare insert statement
            $stmt = $this->db->prepare("
                INSERT INTO final_timetable (section, fname, day, hour1, hour2, hour3, hour4, hour5, hour6, hour7) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $this->db->getConnection()->error);
            }
            
            foreach ($timetableData as $sectionKey => $sectionData) {
                $this->saveSectionTimetable($sectionData, $stmt);
            }
            
            $stmt->close();
            $this->db->commit();
            
            return true;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    private function saveSectionTimetable($sectionData, $stmt) {
        $section = $sectionData['section'];
        $subjectFacultyMap = $sectionData['subjectFacultyMap'];
        $labFacultyMap = $sectionData['labFacultyMap'];
        $specialFacultyMap = $sectionData['specialFacultyMap'];
        $timetable = $sectionData['timetable'];
        
        foreach (DAYS as $day) {
            if (isset($timetable[$day])) {
                $hourValues = [];
                for ($h = 1; $h <= HOURS_PER_DAY; $h++) {
                    $hourValues[] = $timetable[$day]["hour$h"] ?? '';
                }
                
                $facultyName = $this->determineFacultyForDay($hourValues, $subjectFacultyMap, 
                                                             $labFacultyMap, $specialFacultyMap);
                
                // Debug output
                // echo "Inserting: Section=$section, Day=$day, Faculty=$facultyName<br>";
                
                $stmt->bind_param("ssssssssss", 
                    $section, $facultyName, $day,
                    $hourValues[0], $hourValues[1], $hourValues[2], 
                    $hourValues[3], $hourValues[4], $hourValues[5], $hourValues[6]);
                
                if (!$stmt->execute()) {
                    throw new Exception("Execute failed: " . $stmt->error);
                }
            }
        }
    }
    
    private function determineFacultyForDay($hourValues, $subjectFacultyMap, 
                                           $labFacultyMap, $specialFacultyMap) {
        
        for ($h = 0; $h < HOURS_PER_DAY; $h++) {
            $subject = $hourValues[$h];
            
            if (empty($subject)) {
                continue;
            }
            
            // Check for lab
            if (strpos($subject, '(Lab)') !== false) {
                // Extract lab name (everything before " (Lab)")
                $labParts = explode(' (Lab)', $subject);
                $labName = trim($labParts[0]);
                if (isset($labFacultyMap[$labName])) {
                    return $labFacultyMap[$labName];
                }
            }
            
            // Check for special hour
            if (in_array($subject, SPECIAL_HOURS_ORDER)) {
                if (isset($specialFacultyMap[$subject])) {
                    return $specialFacultyMap[$subject];
                }
            }
            
            // Regular subject
            if (isset($subjectFacultyMap[$subject])) {
                return $subjectFacultyMap[$subject];
            }
        }
        
        return 'Unassigned';
    }
    
    // Reset timetable in database
    public function resetTimetable() {
        $result = $this->db->query("DELETE FROM final_timetable");
        if (!$result) {
            throw new Exception("Reset failed: " . $this->db->getConnection()->error);
        }
        return true;
    }
    
    // Debug function to check what's being saved
    public function debugTimetableData($timetableData) {
        echo "<h3>Debug: Timetable Data to be Saved</h3>";
        echo "<pre>";
        foreach ($timetableData as $sectionKey => $sectionData) {
            echo "Section: " . $sectionData['section'] . "\n";
            echo "Subject Faculty Map: \n";
            print_r($sectionData['subjectFacultyMap']);
            echo "\nTimetable:\n";
            print_r($sectionData['timetable']);
            echo "\n---\n";
        }
        echo "</pre>";
    }
}
?>