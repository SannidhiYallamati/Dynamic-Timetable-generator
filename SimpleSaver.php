<?php
// SimpleSaver.php - Simple database saving with debugging

require_once 'config.php';
require_once 'Database.php';

class SimpleSaver {
    private $db;
    
    public function __construct(Database $db) {
        $this->db = $db;
    }
    
    public function saveTimetable($timetableData) {
        echo "<h3>Attempting to save timetable...</h3>";
        
        // First, delete existing data
        $deleteResult = $this->db->query("DELETE FROM final_timetable");
        if (!$deleteResult) {
            echo "<p style='color:red;'>Error deleting old data: " . $this->db->getConnection()->error . "</p>";
            return false;
        }
        echo "<p>Deleted old timetable data</p>";
        
        // Count records to insert
        $totalRecords = 0;
        foreach ($timetableData as $sectionData) {
            $totalRecords += count(DAYS);
        }
        echo "<p>Preparing to insert $totalRecords records</p>";
        
        // Insert each day's schedule
        $inserted = 0;
        foreach ($timetableData as $sectionKey => $sectionData) {
            $inserted += $this->insertSectionData($sectionData);
        }
        
        echo "<p style='color:green; font-weight:bold;'>Successfully inserted $inserted records into database!</p>";
        return true;
    }
    
    private function insertSectionData($sectionData) {
        $inserted = 0;
        $section = $sectionData['section'];
        $timetable = $sectionData['timetable'];
        
        foreach (DAYS as $day) {
            if (!isset($timetable[$day])) {
                continue;
            }
            
            // Get hour values
            $hourValues = [];
            for ($h = 1; $h <= HOURS_PER_DAY; $h++) {
                $hourValues[] = $timetable[$day]["hour$h"] ?? '';
            }
            
            // Determine faculty for this day
            $facultyName = $this->getFacultyForDay($hourValues, $sectionData);
            
            // Build SQL query
            $sql = "INSERT INTO final_timetable (section, fname, day, hour1, hour2, hour3, hour4, hour5, hour6, hour7) 
                    VALUES ('" . 
                    $this->db->escape($section) . "', '" .
                    $this->db->escape($facultyName) . "', '" .
                    $this->db->escape($day) . "', '" .
                    $this->db->escape($hourValues[0]) . "', '" .
                    $this->db->escape($hourValues[1]) . "', '" .
                    $this->db->escape($hourValues[2]) . "', '" .
                    $this->db->escape($hourValues[3]) . "', '" .
                    $this->db->escape($hourValues[4]) . "', '" .
                    $this->db->escape($hourValues[5]) . "', '" .
                    $this->db->escape($hourValues[6]) . "')";
            
            // Execute query
            $result = $this->db->query($sql);
            if ($result) {
                $inserted++;
            } else {
                echo "<p style='color:red;'>Error inserting record: " . $this->db->getConnection()->error . "</p>";
                echo "<p>SQL: " . htmlspecialchars($sql) . "</p>";
            }
        }
        
        return $inserted;
    }
    
    private function getFacultyForDay($hourValues, $sectionData) {
        $subjectFacultyMap = $sectionData['subjectFacultyMap'];
        $labFacultyMap = $sectionData['labFacultyMap'];
        $specialFacultyMap = $sectionData['specialFacultyMap'];
        
        for ($h = 0; $h < HOURS_PER_DAY; $h++) {
            $subject = $hourValues[$h];
            
            if (empty($subject)) {
                continue;
            }
            
            // Check for lab
            if (strpos($subject, '(Lab)') !== false) {
                $labName = trim(strstr($subject, ' (Lab)', true));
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
    
    public function resetTimetable() {
        $result = $this->db->query("DELETE FROM final_timetable");
        if ($result) {
            echo "<p style='color:green;'>Timetable reset successfully!</p>";
            return true;
        } else {
            echo "<p style='color:red;'>Error resetting timetable: " . $this->db->getConnection()->error . "</p>";
            return false;
        }
    }
    
    // Debug function
    public function debugData($timetableData) {
        echo "<h3>DEBUG: Timetable Data Structure</h3>";
        echo "<pre>";
        echo "Number of sections: " . count($timetableData) . "\n\n";
        
        foreach ($timetableData as $sectionKey => $sectionData) {
            echo "Section Key: $sectionKey\n";
            echo "Section Name: " . $sectionData['section'] . "\n";
            
            echo "\nSubject Faculty Map:\n";
            foreach ($sectionData['subjectFacultyMap'] as $subject => $faculty) {
                echo "  $subject => $faculty\n";
            }
            
            echo "\nSample Day (Monday):\n";
            if (isset($sectionData['timetable']['Monday'])) {
                foreach ($sectionData['timetable']['Monday'] as $hour => $value) {
                    echo "  $hour: $value\n";
                }
            }
            
            echo "\n---\n";
        }
        echo "</pre>";
    }
}
?>