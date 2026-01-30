<?php
// Helpers.php - Helper functions

require_once 'config.php';

class TimetableHelpers {
    
    // Build a unique section key
    public static function buildSectionKey($year, $course, $branch, $section) {
        return trim("$year|$course|$branch|$section");
    }
    
    // Initialize availability grid for entities
    public static function initializeAvailability(array $entities) {
        $avail = [];
        foreach ($entities as $e) {
            foreach (DAYS as $day) {
                for ($h = 1; $h <= HOURS_PER_DAY; $h++) {
                    $avail[$e][$day][$h] = true;
                }
            }
        }
        return $avail;
    }
    
    // Get session type (Morning/Evening) for a given hour
    public static function getSessionType($hour) {
        return ($hour <= MORNING_END) ? SESSION_MORNING : SESSION_EVENING;
    }
    
    // Check if a subject is session-compatible
    public static function isSessionCompatible($timetable, $sectionKey, $day, $subject, $hour) {
        $targetSession = self::getSessionType($hour);
        
        for ($h = 1; $h <= HOURS_PER_DAY; $h++) {
            $val = $timetable[$sectionKey][$day]["hour$h"] ?? '';
            if ($val === $subject) {
                if (self::getSessionType($h) !== $targetSession) {
                    return false;
                }
            }
        }
        return true;
    }
    
    // Check if consecutive hours have same subject
    public static function hasConsecutiveSubject($timetable, $sectionKey, $day, $hour, $subject) {
        $prev = $timetable[$sectionKey][$day]["hour" . ($hour - 1)] ?? '';
        $next = $timetable[$sectionKey][$day]["hour" . ($hour + 1)] ?? '';
        
        return ($hour > 1 && $prev === $subject) || ($hour < HOURS_PER_DAY && $next === $subject);
    }
    
    // Get available slots for a section
    public static function getAvailableSlots($timetable, $sectionKey) {
        $slots = [];
        foreach (DAYS as $day) {
            for ($h = 1; $h <= HOURS_PER_DAY; $h++) {
                if (empty($timetable[$sectionKey][$day]["hour$h"])) {
                    $slots[] = ['day' => $day, 'hour' => $h];
                }
            }
        }
        return $slots;
    }
    
    // Count daily subject occurrences
    public static function countDailySubjects($timetable, $sectionKey, $day) {
        $dailyCount = [];
        for ($h = 1; $h <= HOURS_PER_DAY; $h++) {
            $subject = $timetable[$sectionKey][$day]["hour$h"] ?? '';
            if ($subject && !str_contains($subject, '(Lab)') && !in_array($subject, SPECIAL_HOURS_ORDER)) {
                $dailyCount[$subject] = ($dailyCount[$subject] ?? 0) + 1;
            }
        }
        return $dailyCount;
    }
}
?>