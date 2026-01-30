<?php
// DataLoader.php - Load data from database

require_once 'Database.php';
require_once 'Helpers.php';

class DataLoader {
    private $db;
    
    public function __construct(Database $db) {
        $this->db = $db;
    }
    
    // Load lab rooms
    public function loadLabRooms() {
        $rooms = [];
        $result = $this->db->fetchAll("SELECT TRIM(lab_room_name) AS lab_room_name FROM lab_rooms ORDER BY lab_room_name ASC");
        foreach ($result as $row) {
            $rooms[] = $row['lab_room_name'];
        }
        return $rooms;
    }
    
    // Load faculty list
    public function loadFacultyList() {
        $faculty = [];
        
        // From subject_allocate
        $result1 = $this->db->fetchAll("SELECT DISTINCT TRIM(employee_name) AS employee_name FROM subject_allocate");
        foreach ($result1 as $row) {
            if (!empty($row['employee_name'])) {
                $faculty[] = $row['employee_name'];
            }
        }
        
        // From lab_allocate
        $result2 = $this->db->fetchAll("SELECT DISTINCT TRIM(employee_name) AS employee_name FROM lab_allocate");
        foreach ($result2 as $row) {
            if (!empty($row['employee_name'])) {
                $faculty[] = $row['employee_name'];
            }
        }
        
        return array_unique($faculty);
    }
    
    // Load least preference subjects
    public function loadLeastPreferenceSubjects() {
        $subjects = [];
        $result = $this->db->fetchAll("SELECT TRIM(subject_name) AS subject FROM least_preference_subjects");
        foreach ($result as $row) {
            if (!empty($row['subject'])) {
                $subjects[] = $row['subject'];
            }
        }
        return array_unique($subjects);
    }
    
    // Load all sections
    public function loadAllSections() {
        $sections = [];
        $result = $this->db->fetchAll("SELECT DISTINCT TRIM(year) AS year, TRIM(course) AS course, TRIM(branch) AS branch, sec1, sec2, sec3, sec4, sec5, sec6, sec7, sec8 FROM section_details");
        
        foreach ($result as $row) {
            for ($i = 1; $i <= 8; $i++) {
                $section = trim($row["sec$i"] ?? '');
                if ($section) {
                    $key = TimetableHelpers::buildSectionKey($row['year'], $row['course'], $row['branch'], $section);
                    if (!in_array($key, $sections)) {
                        $sections[] = $key;
                    }
                }
            }
        }
        return $sections;
    }
    
    // Load year-course-branch combinations
    public function loadYearCourseBranch() {
        return $this->db->fetchAll("SELECT DISTINCT TRIM(year) AS year, TRIM(course) AS course, TRIM(branch) AS branch FROM section_details");
    }
    
    // Load sections for a specific YCB
    public function loadSectionsForYCB($year, $course, $branch) {
        $sections = [];
        $sql = "SELECT sec1,sec2,sec3,sec4,sec5,sec6,sec7,sec8 FROM section_details WHERE TRIM(year)='" . 
               $this->db->escape($year) . "' AND TRIM(course)='" . $this->db->escape($course) . 
               "' AND TRIM(branch)='" . $this->db->escape($branch) . "'";
        
        $result = $this->db->fetchAll($sql);
        foreach ($result as $row) {
            for ($i = 1; $i <= 8; $i++) {
                $section = trim($row["sec$i"] ?? '');
                if ($section) {
                    $key = TimetableHelpers::buildSectionKey($year, $course, $branch, $section);
                    if (!in_array($key, $sections)) {
                        $sections[] = $key;
                    }
                }
            }
        }
        return $sections;
    }
    
    // Load lab allocations for a section
    public function loadLabAllocations($year, $course, $branch, $sectionKey) {
        $labs = [];
        $sql = "SELECT TRIM(lab) AS lab, TRIM(employee_name) AS employee_name, 
                       TRIM(section_1) AS section_1, TRIM(section_2) AS section_2, TRIM(section_3) AS section_3,
                       TRIM(section_4) AS section_4, TRIM(section_5) AS section_5, TRIM(section_6) AS section_6,
                       TRIM(section_7) AS section_7, TRIM(section_8) AS section_8
                FROM lab_allocate
                WHERE TRIM(year)='" . $this->db->escape($year) . "' AND TRIM(course)='" . $this->db->escape($course) . "'";
        
        $result = $this->db->fetchAll($sql);
        foreach ($result as $row) {
            $labName = trim($row['lab'] ?? '');
            $faculty = trim($row['employee_name'] ?? '');
            
            if (!$labName) continue;
            
            // Check if this lab is for our section
            for ($i = 1; $i <= 8; $i++) {
                $sec = trim($row["section_$i"] ?? '');
                if (!$sec) continue;
                
                $candidateKey = TimetableHelpers::buildSectionKey($year, $course, $branch, $sec);
                if ($candidateKey === $sectionKey) {
                    $labs[] = ['lab_name' => $labName, 'faculty' => $faculty];
                    break;
                }
            }
        }
        return $labs;
    }
    
    // Load special hours for a section
    public function loadSpecialHours($year, $course, $branch, $sectionKey) {
        $specialHours = [];
        
        // Try allocated special hours first
        $sql = "SELECT TRIM(special_hour) AS special_hour, TRIM(employee_name) AS employee_name,
                       TRIM(section_1) AS section_1, TRIM(section_2) AS section_2, TRIM(section_3) AS section_3
                FROM special_hours_allocate
                WHERE TRIM(year)='" . $this->db->escape($year) . "' AND TRIM(course)='" . $this->db->escape($course) . "'";
        
        $result = $this->db->fetchAll($sql);
        foreach ($result as $row) {
            $sh = strtoupper(trim($row['special_hour'] ?? ''));
            $faculty = trim($row['employee_name'] ?? '');
            
            if (!$sh) continue;
            
            for ($i = 1; $i <= 3; $i++) {
                $sec = trim($row["section_$i"] ?? '');
                if (!$sec) continue;
                
                $candidateKey = TimetableHelpers::buildSectionKey($year, $course, $branch, $sec);
                if ($candidateKey === $sectionKey) {
                    $specialHours[] = ['special_hour' => $sh, 'faculty' => $faculty];
                }
            }
        }
        
        // If no allocated special hours, get default ones
        if (empty($specialHours)) {
            $sql = "SELECT hour1, hour2, hour3 FROM special_hours 
                    WHERE TRIM(year)='" . $this->db->escape($year) . "' 
                    AND TRIM(course)='" . $this->db->escape($course) . "' 
                    AND TRIM(branch)='" . $this->db->escape($branch) . "' 
                    LIMIT 1";
            
            $row = $this->db->fetchOne($sql);
            if ($row) {
                foreach ($row as $sh) {
                    $sh = strtoupper(trim($sh ?? ''));
                    if ($sh) {
                        $specialHours[] = ['special_hour' => $sh, 'faculty' => 'Unassigned'];
                    }
                }
            }
        }
        
        return $specialHours;
    }
    
    // Load subject allocations for a section
    public function loadSubjectAllocations($year, $course, $branch, $sectionKey) {
        $allocations = [];
        
        // From subject_allocate table
        $sql = "SELECT TRIM(subject) AS subject, TRIM(employee_name) AS employee_name,
                       TRIM(section_1) AS section_1, TRIM(section_2) AS section_2, TRIM(section_3) AS section_3
                FROM subject_allocate
                WHERE TRIM(year)='" . $this->db->escape($year) . "' AND TRIM(course)='" . $this->db->escape($course) . "'";
        
        $result = $this->db->fetchAll($sql);
        foreach ($result as $row) {
            $subject = trim($row['subject'] ?? '');
            $faculty = trim($row['employee_name'] ?? '');
            
            if (!$subject) continue;
            
            for ($i = 1; $i <= 3; $i++) {
                $sec = trim($row["section_$i"] ?? '');
                if (!$sec) continue;
                
                $candidateKey = TimetableHelpers::buildSectionKey($year, $course, $branch, $sec);
                if ($candidateKey === $sectionKey) {
                    $allocations[] = ['subject' => $subject, 'faculty' => $faculty];
                    break;
                }
            }
        }
        
        // Add subjects from subject_details that weren't allocated
        $sql = "SELECT sub1, sub2, sub3, sub4, sub5, sub6, sub7, sub8 
                FROM subject_details 
                WHERE TRIM(year)='" . $this->db->escape($year) . "' 
                AND TRIM(course)='" . $this->db->escape($course) . "' 
                AND TRIM(branch)='" . $this->db->escape($branch) . "' 
                LIMIT 1";
        
        $row = $this->db->fetchOne($sql);
        if ($row) {
            $allocatedSubjects = array_column($allocations, 'subject');
            foreach ($row as $subject) {
                $subject = trim($subject ?? '');
                if ($subject && !in_array($subject, $allocatedSubjects)) {
                    $allocations[] = ['subject' => $subject, 'faculty' => 'Unassigned'];
                }
            }
        }
        
        return $allocations;
    }
}
?>