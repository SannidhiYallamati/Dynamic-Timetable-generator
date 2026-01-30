<?php
// LeastPreferenceAllocator.php - Handles least preference subjects allocation

require_once 'config.php';
require_once 'Helpers.php';

class LeastPreferenceAllocator {
    
    // Allocate least preference subjects (exactly 4 times per week)
    public static function allocate($sectionKey, &$timetable, &$facultyHourSection,
                                    &$facultyAvail, &$sectionAvail, &$subjectUsageWeekly,
                                    $subjectAllocations, $leastPrefSubjects) {
        
        $subjectFacultyMap = [];
        foreach ($subjectAllocations as $alloc) {
            $subjectFacultyMap[$alloc['subject']] = $alloc['faculty'];
        }
        
        // Get least preference subjects that need allocation
        $toAllocate = [];
        foreach ($leastPrefSubjects as $subject) {
            if (isset($subjectFacultyMap[$subject])) {
                $toAllocate[] = $subject;
                if (!isset($subjectUsageWeekly[$subject])) {
                    $subjectUsageWeekly[$subject] = 0;
                }
            }
        }
        
        if (empty($toAllocate)) {
            return;
        }
        
        foreach ($toAllocate as $subject) {
            self::allocateSubjectExactly($subject, $sectionKey, $subjectFacultyMap[$subject] ?? '',
                                         $timetable, $facultyHourSection, $facultyAvail,
                                         $sectionAvail, $subjectUsageWeekly);
        }
    }
    
    private static function allocateSubjectExactly($subject, $sectionKey, $faculty,
                                                   &$timetable, &$facultyHourSection,
                                                   &$facultyAvail, &$sectionAvail,
                                                   &$subjectUsageWeekly) {
        
        $targetAllocations = LEAST_PREF_WEEKLY_CAP;
        
        // Try to allocate up to target count
        while (($subjectUsageWeekly[$subject] ?? 0) < $targetAllocations) {
            if (!self::allocateOneSlot($subject, $sectionKey, $faculty, $timetable,
                                       $facultyHourSection, $facultyAvail,
                                       $sectionAvail, $subjectUsageWeekly)) {
                break; // No more slots available
            }
        }
        
        // Remove excess allocations if any
        while (($subjectUsageWeekly[$subject] ?? 0) > $targetAllocations) {
            self::removeOneSlot($subject, $sectionKey, $faculty, $timetable,
                                $facultyHourSection, $facultyAvail,
                                $sectionAvail, $subjectUsageWeekly);
        }
    }
    
    private static function allocateOneSlot($subject, $sectionKey, $faculty,
                                            &$timetable, &$facultyHourSection,
                                            &$facultyAvail, &$sectionAvail,
                                            &$subjectUsageWeekly) {
        
        $slots = TimetableHelpers::getAvailableSlots($timetable, $sectionKey);
        if (empty($slots)) {
            return false;
        }
        
        // Sort slots by daily count of this subject
        $slots = self::sortSlotsByDailyCount($slots, $timetable, $sectionKey, $subject);
        
        foreach ($slots as $slot) {
            $day = $slot['day'];
            $hour = $slot['hour'];
            
            // Check daily limit
            if (self::getDailyCount($timetable, $sectionKey, $day, $subject) >= MAX_DAILY_SUBJECT) {
                continue;
            }
            
            // Check session compatibility
            if (!TimetableHelpers::isSessionCompatible($timetable, $sectionKey, $day, $subject, $hour)) {
                continue;
            }
            
            // Check consecutive subject
            if (TimetableHelpers::hasConsecutiveSubject($timetable, $sectionKey, $day, $hour, $subject)) {
                continue;
            }
            
            // Try with faculty constraint first
            if ($faculty && $faculty !== 'Unassigned') {
                if (!isset($facultyHourSection[$day][$hour][$faculty]) &&
                    isset($facultyAvail[$faculty][$day][$hour]) && 
                    $facultyAvail[$faculty][$day][$hour]) {
                    
                    self::assignSlot($subject, $sectionKey, $faculty, $day, $hour,
                                     $timetable, $facultyHourSection, $facultyAvail, $sectionAvail);
                    $subjectUsageWeekly[$subject]++;
                    return true;
                }
            }
            
            // Try without faculty constraint
            self::assignSlot($subject, $sectionKey, '', $day, $hour,
                             $timetable, $facultyHourSection, $facultyAvail, $sectionAvail);
            $subjectUsageWeekly[$subject]++;
            return true;
        }
        
        return false;
    }
    
    private static function sortSlotsByDailyCount($slots, $timetable, $sectionKey, $subject) {
        $dailyCount = [];
        foreach (DAYS as $day) {
            $dailyCount[$day] = self::getDailyCount($timetable, $sectionKey, $day, $subject);
        }
        
        usort($slots, function($a, $b) use ($dailyCount) {
            if ($dailyCount[$a['day']] === $dailyCount[$b['day']]) {
                return $a['hour'] <=> $b['hour'];
            }
            return $dailyCount[$a['day']] <=> $dailyCount[$b['day']];
        });
        
        return $slots;
    }
    
    private static function getDailyCount($timetable, $sectionKey, $day, $subject) {
        $count = 0;
        for ($h = 1; $h <= HOURS_PER_DAY; $h++) {
            if (($timetable[$sectionKey][$day]["hour$h"] ?? '') === $subject) {
                $count++;
            }
        }
        return $count;
    }
    
    private static function assignSlot($subject, $sectionKey, $faculty, $day, $hour,
                                       &$timetable, &$facultyHourSection,
                                       &$facultyAvail, &$sectionAvail) {
        
        $timetable[$sectionKey][$day]["hour$hour"] = $subject;
        $sectionAvail[$sectionKey][$day][$hour] = false;
        
        if ($faculty && $faculty !== 'Unassigned') {
            $facultyHourSection[$day][$hour][$faculty] = $sectionKey;
            $facultyAvail[$faculty][$day][$hour] = false;
        }
    }
    
    private static function removeOneSlot($subject, $sectionKey, $faculty,
                                          &$timetable, &$facultyHourSection,
                                          &$facultyAvail, &$sectionAvail,
                                          &$subjectUsageWeekly) {
        
        foreach (DAYS as $day) {
            for ($h = 1; $h <= HOURS_PER_DAY; $h++) {
                if (($timetable[$sectionKey][$day]["hour$h"] ?? '') === $subject) {
                    $timetable[$sectionKey][$day]["hour$h"] = '';
                    $sectionAvail[$sectionKey][$day][$h] = true;
                    
                    if ($faculty && $faculty !== 'Unassigned' && 
                        isset($facultyHourSection[$day][$h][$faculty])) {
                        unset($facultyHourSection[$day][$h][$faculty]);
                        $facultyAvail[$faculty][$day][$h] = true;
                    }
                    
                    $subjectUsageWeekly[$subject]--;
                    return;
                }
            }
        }
    }
}
?>