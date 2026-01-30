<?php
// AssignmentRules.php - Rules for timetable assignment

require_once 'config.php';
require_once 'Helpers.php';

class AssignmentRules {
    
    // Check if subject can be assigned with strict rules
    public static function canAssignStrict($sectionKey, $day, $hour, $subject, $timetable, 
                                          $facultyHourSection, $faculty, $subjectUsageDay, 
                                          $subjectWeeklyCount, $facultyAvail, $leastPrefSubjects) {
        
        // Slot must be empty
        if (!empty($timetable[$sectionKey][$day]["hour$hour"])) {
            return false;
        }
        
        // Faculty must be available
        if ($faculty && $faculty !== 'Unassigned') {
            if (isset($facultyHourSection[$day][$hour][$faculty])) {
                return false;
            }
            if (!isset($facultyAvail[$faculty][$day][$hour]) || !$facultyAvail[$faculty][$day][$hour]) {
                return false;
            }
        }
        
        // Check daily subject limit
        if (($subjectUsageDay[$subject] ?? 0) >= MAX_DAILY_SUBJECT) {
            return false;
        }
        
        // Check weekly subject limit
        $allowedWeekly = in_array($subject, $leastPrefSubjects, true) ? 
                         LEAST_PREF_WEEKLY_CAP : MAX_WEEKLY_SUBJECT;
        if (($subjectWeeklyCount[$subject] ?? 0) >= $allowedWeekly) {
            return false;
        }
        
        // Check session compatibility
        if (!TimetableHelpers::isSessionCompatible($timetable, $sectionKey, $day, $subject, $hour)) {
            return false;
        }
        
        // Check consecutive subject rule
        if (TimetableHelpers::hasConsecutiveSubject($timetable, $sectionKey, $day, $hour, $subject)) {
            return false;
        }
        
        return true;
    }
    
    // Check if subject can be assigned during gap filling
    public static function canAssignGapFill($sectionKey, $day, $hour, $subject, $timetable,
                                           $facultyHourSection, $faculty, $facultyAvail,
                                           $subjectWeeklyCount, $leastPrefSubjects) {
        
        // Slot must be empty
        if (!empty($timetable[$sectionKey][$day]["hour$hour"])) {
            return false;
        }
        
        // Faculty must be available
        if ($faculty && $faculty !== 'Unassigned') {
            if (isset($facultyHourSection[$day][$hour][$faculty])) {
                return false;
            }
            if (!isset($facultyAvail[$faculty][$day][$hour]) || !$facultyAvail[$faculty][$day][$hour]) {
                return false;
            }
        }
        
        // Check session compatibility
        if (!TimetableHelpers::isSessionCompatible($timetable, $sectionKey, $day, $subject, $hour)) {
            return false;
        }
        
        // Least preference subjects are not allowed in gap fill
        if (in_array($subject, $leastPrefSubjects, true)) {
            return false;
        }
        
        // Check weekly limit for gap filling
        if (($subjectWeeklyCount[$subject] ?? 0) >= MAX_WEEKLY_GAP_FILL) {
            return false;
        }
        
        // Check consecutive subject rule
        if (TimetableHelpers::hasConsecutiveSubject($timetable, $sectionKey, $day, $hour, $subject)) {
            return false;
        }
        
        return true;
    }
}
?>