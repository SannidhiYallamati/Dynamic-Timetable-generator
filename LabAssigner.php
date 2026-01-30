<?php
// LabAssigner.php - Handles lab assignments

require_once 'config.php';
require_once 'Helpers.php';

class LabAssigner {
    
    // Assign labs to a section
    public static function assignLabs($sectionKey, $sectionLabs, &$timetable, &$roomAvail, 
                                      &$facultyAvail, &$facultyHourSection, &$sectionAvail,
                                      $labRooms) {
        
        $labAssignedThisWeek = [];
        $labFixedSession = [];
        
        foreach ($sectionLabs as $labEntry) {
            $labName = $labEntry['lab_name'];
            $labFac = $labEntry['faculty'];
            
            if (!empty($labAssignedThisWeek[$labName])) {
                continue;
            }
            
            $assigned = self::findAndAssignLabSlot($sectionKey, $labName, $labFac, $timetable, 
                                                   $roomAvail, $facultyAvail, $facultyHourSection,
                                                   $sectionAvail, $labRooms, $labFixedSession);
            
            if ($assigned) {
                $labAssignedThisWeek[$labName] = true;
            } else {
                echo "<b style='color:red;'>Warning: Could not assign lab " . 
                     htmlspecialchars($labName) . " for section " . 
                     htmlspecialchars(explode('|', $sectionKey)[3]) . "</b><br>";
            }
        }
        
        return $labFixedSession;
    }
    
    private static function findAndAssignLabSlot($sectionKey, $labName, $labFac, &$timetable,
                                                 &$roomAvail, &$facultyAvail, &$facultyHourSection,
                                                 &$sectionAvail, $labRooms, &$labFixedSession) {
        
        foreach ($labRooms as $room) {
            foreach (DAYS as $day) {
                $assigned = self::tryAssignLabToDay($sectionKey, $labName, $labFac, $room, $day,
                                                    $timetable, $roomAvail, $facultyAvail,
                                                    $facultyHourSection, $sectionAvail, $labFixedSession);
                if ($assigned) {
                    return true;
                }
            }
        }
        return false;
    }
    
    private static function tryAssignLabToDay($sectionKey, $labName, $labFac, $room, $day,
                                              &$timetable, &$roomAvail, &$facultyAvail,
                                              &$facultyHourSection, &$sectionAvail, &$labFixedSession) {
        
        // Check session preferences
        $sessions = ['M', 'E'];
        if (isset($labFixedSession[$labName])) {
            $sessions = [$labFixedSession[$labName]];
        }
        
        foreach ($sessions as $session) {
            $startH = ($session === 'M') ? 1 : EVENING_START;
            $endH = ($session === 'M') ? MORNING_END : HOURS_PER_DAY;
            
            for ($len = MAX_LAB_BLOCK; $len >= MIN_LAB_BLOCK; $len--) {
                for ($sH = $startH; $sH <= $endH - $len + 1; $sH++) {
                    if (self::isLabSlotAvailable($sectionKey, $labFac, $room, $day, $sH, $len, 
                                                 $timetable, $roomAvail, $facultyAvail)) {
                        self::assignLabSlot($sectionKey, $labName, $labFac, $room, $day, $sH, $len,
                                            $timetable, $roomAvail, $facultyAvail,
                                            $facultyHourSection, $sectionAvail);
                        
                        $labFixedSession[$labName] = $session;
                        return true;
                    }
                }
            }
        }
        return false;
    }
    
    private static function isLabSlotAvailable($sectionKey, $labFac, $room, $day, $startHour, 
                                               $length, $timetable, $roomAvail, $facultyAvail) {
        
        // Check if lab fits entirely in one session
        $endHour = $startHour + $length - 1;
        $startSession = TimetableHelpers::getSessionType($startHour);
        $endSession = TimetableHelpers::getSessionType($endHour);
        if ($startSession !== $endSession) {
            return false;
        }
        
        // Check each hour in the block
        for ($off = 0; $off < $length; $off++) {
            $hh = $startHour + $off;
            
            // Check room availability
            if (!isset($roomAvail[$room][$day][$hh]) || !$roomAvail[$room][$day][$hh]) {
                return false;
            }
            
            // Check faculty availability
            if ($labFac && (!isset($facultyAvail[$labFac][$day][$hh]) || !$facultyAvail[$labFac][$day][$hh])) {
                return false;
            }
            
            // Check section availability
            if (!empty($timetable[$sectionKey][$day]["hour$hh"])) {
                return false;
            }
        }
        return true;
    }
    
    private static function assignLabSlot($sectionKey, $labName, $labFac, $room, $day, $startHour,
                                          $length, &$timetable, &$roomAvail, &$facultyAvail,
                                          &$facultyHourSection, &$sectionAvail) {
        
        for ($off = 0; $off < $length; $off++) {
            $hh = $startHour + $off;
            $timetable[$sectionKey][$day]["hour$hh"] = "{$labName} (Lab) [$room]";
            $roomAvail[$room][$day][$hh] = false;
            
            if ($labFac) {
                $facultyAvail[$labFac][$day][$hh] = false;
                $facultyHourSection[$day][$hh][$labFac] = $sectionKey;
            }
            
            $sectionAvail[$sectionKey][$day][$hh] = false;
        }
    }
}
?>