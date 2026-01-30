<?php
// OutputRenderer.php - Handles HTML output

require_once 'config.php';

class OutputRenderer {
    
    // Display section header
    public static function displaySectionHeader($year, $course, $branch) {
        echo "<h1 style='background:#f3f3f3;padding:8px;'>Year: " . 
             htmlspecialchars($year) . " — Course: " . htmlspecialchars($course) . 
             " — Branch: " . htmlspecialchars($branch) . "</h1>";
    }
    
    // Display section timetable
    public static function displaySectionTimetable($sectionKey, $timetable) {
        [$year, $course, $branch, $section] = explode('|', $sectionKey);
        
        echo "<h3>Section: " . htmlspecialchars($section) . 
             " (Year: " . htmlspecialchars($year) . 
             ", Course: " . htmlspecialchars($course) . 
             ", Branch: " . htmlspecialchars($branch) . ")</h3>";
        
        echo "<table border='1' cellpadding='6' cellspacing='0' style='border-collapse:collapse; min-width:920px;'>";
        echo "<thead><tr><th>Day</th>";
        
        // Morning hours
        for ($h = 1; $h <= MORNING_END; $h++) {
            echo "<th>Hour $h</th>";
        }
        
        echo "<th style='background:#f8f8f8;'>Lunch</th>";
        
        // Evening hours
        for ($h = EVENING_START; $h <= HOURS_PER_DAY; $h++) {
            echo "<th>Hour $h</th>";
        }
        
        echo "</tr></thead><tbody>";
        
        foreach (DAYS as $day) {
            echo "<tr>";
            echo "<td><b>" . htmlspecialchars($day) . "</b></td>";
            
            // Morning slots
            for ($h = 1; $h <= MORNING_END; $h++) {
                $value = $timetable[$sectionKey][$day]["hour$h"] ?? '';
                echo "<td>" . htmlspecialchars($value) . "</td>";
            }
            
            // Lunch break
            echo "<td style='text-align:center;background:#f8f8f8;'>—</td>";
            
            // Evening slots
            for ($h = EVENING_START; $h <= HOURS_PER_DAY; $h++) {
                $value = $timetable[$sectionKey][$day]["hour$h"] ?? '';
                echo "<td>" . htmlspecialchars($value) . "</td>";
            }
            
            echo "</tr>";
        }
        
        echo "</tbody></table><br>";
    }
    
    // Display faculty mapping
    public static function displayFacultyMapping($subjectFacultyMap, $labFacultyMap, $specialFacultyMap) {
        echo "<h4>Faculty Mapping:</h4><ul>";
        
        foreach ($subjectFacultyMap as $subject => $faculty) {
            echo "<li>" . htmlspecialchars($subject) . " — " . htmlspecialchars($faculty) . "</li>";
        }
        
        foreach ($labFacultyMap as $lab => $faculty) {
            echo "<li>" . htmlspecialchars($lab) . " (Lab) — " . htmlspecialchars($faculty) . "</li>";
        }
        
        foreach ($specialFacultyMap as $special => $faculty) {
            echo "<li>" . htmlspecialchars($special) . " — " . htmlspecialchars($faculty) . "</li>";
        }
        
        echo "</ul><hr>";
    }
    
    // Display action buttons
    public static function displayActionButtons() {
        echo '<form method="post" style="margin: 20px 0;">';
        echo '<input type="submit" name="save_timetable" value="Save Timetable to Database" 
               style="padding: 10px 20px; margin-right: 10px; background-color: #4CAF50; 
               color: white; border: none; border-radius: 4px; cursor: pointer;">';
        echo '<input type="submit" name="reset_timetable" value="Reset/Shuffle Timetable" 
               style="padding: 10px 20px; background-color: #f44336; color: white; 
               border: none; border-radius: 4px; cursor: pointer;">';
        echo '</form>';
    }
    
    // Display success message
    public static function displaySuccessMessage($message) {
        echo "<p style='color: green; font-weight: bold;'>$message</p>";
    }
    
    // Display error message
    public static function displayErrorMessage($message) {
        echo "<p style='color: red; font-weight: bold;'>$message</p>";
    }
}
?>