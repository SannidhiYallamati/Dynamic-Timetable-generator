<?php
// SpecialHoursAssigner.php - Handles special hours assignments

require_once 'config.php';
require_once 'Helpers.php';

class SpecialHoursAssigner {
    
    // Assign special hours to a section
    public static function assign($sectionKey, $specialHours, &$timetable,
                                  &$facultyHourSection, &$facultyAvail, &$sectionAvail,
                                  &$specialFacultyMap) {
        
        $assignedSpecialTypes = [];
        
        foreach (SPECIAL_HOURS_ORDER as $specialType) {
            if (in_array($specialType, $assignedSpecialTypes, true)) {
                continue;
            }
            
            $assigned = self::tryAssignSpecialHour($sectionKey, $specialType, $specialHours,
                                                   $timetable, $facultyHourSection,
                                                   $facultyAvail, $sectionAvail,
                                                   $specialFacultyMap);
            
            if ($assigned) {
                $assignedSpecialTypes[] = $specialType;
            }
        }
    }
    
    private static function tryAssignSpecialHour($sectionKey, $specialType, $specialHours,
                                                 &$timetable, &$facultyHourSection,
                                                 &$facultyAvail, &$sectionAvail,
                                                 &$specialFacultyMap) {
        
        foreach (DAYS as $day) {
            // Check if last hour is available
            $lastHourKey = "hour" . HOURS_PER_DAY;
            if (!empty($timetable[$sectionKey][$day][$lastHourKey])) {
                continue;
            }
            
            // Check if day has a lab
            if (self::hasLabOnDay($timetable, $sectionKey, $day)) {
                continue;
            }
            
            // Find special hour entry
            $entry = self::findSpecialHourEntry($specialHours, $specialType);
            if (!$entry) {
                continue;
            }
            
            $faculty = trim($entry['faculty'] ?? '');
            
            // Check faculty availability
            if ($faculty && $faculty !== 'Unassigned') {
                if (isset($facultyHourSection[$day][HOURS_PER_DAY][$faculty])) {
                    continue;
                }
                if (!isset($facultyAvail[$faculty][$day][HOURS_PER_DAY]) || 
                    !$facultyAvail[$faculty][$day][HOURS_PER_DAY]) {
                    continue;
                }
            }
            
            // Assign special hour
            $timetable[$sectionKey][$day][$lastHourKey] = $specialType;
            
            if ($faculty && $faculty !== 'Unassigned') {
                $facultyHourSection[$day][HOURS_PER_DAY][$faculty] = $sectionKey;
                $facultyAvail[$faculty][$day][HOURS_PER_DAY] = false;
                $specialFacultyMap[$specialType] = $faculty;
            }
            
            $sectionAvail[$sectionKey][$day][HOURS_PER_DAY] = false;
            return true;
        }
        
        return false;
    }
    
    private static function hasLabOnDay($timetable, $sectionKey, $day) {
        for ($hour = 1; $hour <= HOURS_PER_DAY; $hour++) {
            $slot = $timetable[$sectionKey][$day]["hour$hour"] ?? '';
            if ($slot && strpos($slot, "(Lab)") !== false) {
                return true;
            }
        }
        return false;
    }
    
    private static function findSpecialHourEntry($specialHours, $specialType) {
        foreach ($specialHours as $sp) {
            if (strtoupper($sp['special_hour']) === $specialType) {
                return $sp;
            }
        }
        return null;
    }
}
?>