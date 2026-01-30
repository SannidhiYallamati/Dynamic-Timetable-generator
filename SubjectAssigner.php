<?php
// SubjectAssigner.php - Handles theory subject assignments

require_once 'config.php';
require_once 'Helpers.php';
require_once 'AssignmentRules.php';

class SubjectAssigner {
    
    // Main theory allocation pass
    public static function allocateTheory($sectionKey, $subjectAllocations, &$timetable,
                                          &$facultyHourSection, &$facultyAvail, &$sectionAvail,
                                          &$subjectUsageWeekly, $leastPrefSubjects) {
        
        $maxAttempts = 120;
        
        for ($attempt = 0; $attempt < $maxAttempts; $attempt++) {
            $allFilled = true;
            
            foreach (DAYS as $day) {
                $subjectUsageDay = TimetableHelpers::countDailySubjects($timetable, $sectionKey, $day);
                $dayFilled = self::allocateForDay($sectionKey, $day, $subjectAllocations, $subjectUsageDay,
                                                  $timetable, $facultyHourSection, $facultyAvail,
                                                  $sectionAvail, $subjectUsageWeekly, $leastPrefSubjects);
                
                if (!$dayFilled) {
                    $allFilled = false;
                }
            }
            
            if ($allFilled) {
                break;
            }
        }
    }
    
    private static function allocateForDay($sectionKey, $day, $subjectAllocations, $subjectUsageDay,
                                           &$timetable, &$facultyHourSection, &$facultyAvail,
                                           &$sectionAvail, &$subjectUsageWeekly, $leastPrefSubjects) {
        
        $dayFilled = true;
        
        for ($hour = 1; $hour <= HOURS_PER_DAY; $hour++) {
            if (!empty($timetable[$sectionKey][$day]["hour$hour"])) {
                continue;
            }
            
            $dayFilled = false;
            $subjectAllocationsSorted = self::sortSubjectsByWeeklyCount($subjectAllocations, $subjectUsageWeekly);
            
            foreach ($subjectAllocationsSorted as $alloc) {
                $subject = $alloc['subject'];
                $faculty = $alloc['faculty'];
                
                // Skip least preference subjects in main allocation
                if (in_array($subject, $leastPrefSubjects, true)) {
                    continue;
                }
                
                if (AssignmentRules::canAssignStrict(
                    $sectionKey, $day, $hour, $subject, $timetable,
                    $facultyHourSection, $faculty, $subjectUsageDay,
                    $subjectUsageWeekly, $facultyAvail, $leastPrefSubjects
                )) {
                    self::assignSubject($subject, $sectionKey, $day, $hour, $faculty,
                                        $timetable, $facultyHourSection, $facultyAvail, $sectionAvail);
                    
                    $subjectUsageDay[$subject] = ($subjectUsageDay[$subject] ?? 0) + 1;
                    $subjectUsageWeekly[$subject] = ($subjectUsageWeekly[$subject] ?? 0) + 1;
                    break;
                }
            }
        }
        
        return $dayFilled;
    }
    
    // Gap filling
    public static function fillGaps($sectionKey, $subjectAllocations, &$timetable,
                                    &$facultyHourSection, &$facultyAvail, &$sectionAvail,
                                    &$subjectUsageWeekly, $leastPrefSubjects) {
        
        $maxIterations = 50;
        
        for ($iteration = 0; $iteration < $maxIterations; $iteration++) {
            $filledAll = true;
            $subjectAllocationsSorted = self::sortSubjectsByWeeklyCount($subjectAllocations, $subjectUsageWeekly);
            
            foreach (DAYS as $day) {
                $subjectUsageDay = TimetableHelpers::countDailySubjects($timetable, $sectionKey, $day);
                
                for ($hour = 1; $hour <= HOURS_PER_DAY; $hour++) {
                    if (!empty($timetable[$sectionKey][$day]["hour$hour"])) {
                        continue;
                    }
                    
                    $filledAll = false;
                    $placed = false;
                    
                    foreach ($subjectAllocationsSorted as $alloc) {
                        $subject = $alloc['subject'];
                        $faculty = $alloc['faculty'];
                        
                        // Least preference subjects not allowed in gap fill
                        if (in_array($subject, $leastPrefSubjects, true)) {
                            continue;
                        }
                        
                        if (($subjectUsageWeekly[$subject] ?? 0) >= MAX_WEEKLY_GAP_FILL) {
                            continue;
                        }
                        
                        if (($subjectUsageDay[$subject] ?? 0) >= MAX_DAILY_SUBJECT) {
                            continue;
                        }
                        
                        if (AssignmentRules::canAssignGapFill(
                            $sectionKey, $day, $hour, $subject, $timetable,
                            $facultyHourSection, $faculty, $facultyAvail,
                            $subjectUsageWeekly, $leastPrefSubjects
                        )) {
                            self::assignSubject($subject, $sectionKey, $day, $hour, $faculty,
                                                $timetable, $facultyHourSection, $facultyAvail, $sectionAvail);
                            
                            $subjectUsageWeekly[$subject] = ($subjectUsageWeekly[$subject] ?? 0) + 1;
                            $subjectUsageDay[$subject] = ($subjectUsageDay[$subject] ?? 0) + 1;
                            $placed = true;
                            break;
                        }
                    }
                    
                    if (!$placed) {
                        $placed = self::assignFallbackGap($sectionKey, $day, $hour, $subjectAllocationsSorted,
                                                         $timetable, $facultyHourSection, $facultyAvail,
                                                         $sectionAvail, $subjectUsageWeekly, $leastPrefSubjects);
                    }
                }
            }
            
            if ($filledAll) {
                break;
            }
        }
    }
    
    // Final fallback assignment
    public static function assignFinalFallback($sectionKey, $subjectAllocations, &$timetable,
                                              &$facultyHourSection, &$facultyAvail, &$sectionAvail,
                                              &$subjectUsageWeekly, $leastPrefSubjects) {
        
        foreach (DAYS as $day) {
            $subjectUsageDay = TimetableHelpers::countDailySubjects($timetable, $sectionKey, $day);
            
            for ($hour = 1; $hour <= HOURS_PER_DAY; $hour++) {
                if (!empty($timetable[$sectionKey][$day]["hour$hour"])) {
                    continue;
                }
                
                $subject = self::findLeastAllocatedSubject($subjectAllocations, $subjectUsageWeekly, $leastPrefSubjects);
                
                if ($subject) {
                    $timetable[$sectionKey][$day]["hour$hour"] = $subject;
                    $subjectUsageWeekly[$subject] = ($subjectUsageWeekly[$subject] ?? 0) + 1;
                    $subjectUsageDay[$subject] = ($subjectUsageDay[$subject] ?? 0) + 1;
                }
            }
        }
    }
    
    private static function sortSubjectsByWeeklyCount($subjectAllocations, $subjectUsageWeekly) {
        usort($subjectAllocations, function($a, $b) use ($subjectUsageWeekly) {
            return ($subjectUsageWeekly[$a['subject']] ?? 0) <=> ($subjectUsageWeekly[$b['subject']] ?? 0);
        });
        return $subjectAllocations;
    }
    
    private static function assignSubject($subject, $sectionKey, $day, $hour, $faculty,
                                          &$timetable, &$facultyHourSection, &$facultyAvail, &$sectionAvail) {
        
        $timetable[$sectionKey][$day]["hour$hour"] = $subject;
        
        if ($faculty && $faculty !== 'Unassigned') {
            $facultyHourSection[$day][$hour][$faculty] = $sectionKey;
            $facultyAvail[$faculty][$day][$hour] = false;
        }
        
        $sectionAvail[$sectionKey][$day][$hour] = false;
    }
    
    private static function assignFallbackGap($sectionKey, $day, $hour, $subjectAllocationsSorted,
                                             &$timetable, &$facultyHourSection, &$facultyAvail,
                                             &$sectionAvail, &$subjectUsageWeekly, $leastPrefSubjects) {
        
        foreach ($subjectAllocationsSorted as $alloc) {
            $subject = $alloc['subject'];
            $faculty = $alloc['faculty'];
            
            if (in_array($subject, $leastPrefSubjects, true)) {
                continue;
            }
            
            if (($subjectUsageWeekly[$subject] ?? 0) >= MAX_WEEKLY_GAP_FILL) {
                continue;
            }
            
            if ($faculty && $faculty !== 'Unassigned') {
                if (isset($facultyHourSection[$day][$hour][$faculty])) {
                    continue;
                }
                if (!isset($facultyAvail[$faculty][$day][$hour]) || !$facultyAvail[$faculty][$day][$hour]) {
                    continue;
                }
            }
            
            self::assignSubject($subject, $sectionKey, $day, $hour, $faculty,
                                $timetable, $facultyHourSection, $facultyAvail, $sectionAvail);
            
            $subjectUsageWeekly[$subject] = ($subjectUsageWeekly[$subject] ?? 0) + 1;
            return true;
        }
        
        return false;
    }
    
    private static function findLeastAllocatedSubject($subjectAllocations, $subjectUsageWeekly, $leastPrefSubjects) {
        $leastSubject = '';
        $minAllocations = PHP_INT_MAX;
        
        foreach ($subjectAllocations as $alloc) {
            $subject = $alloc['subject'];
            
            if (in_array($subject, $leastPrefSubjects, true)) {
                continue;
            }
            
            $allocCount = $subjectUsageWeekly[$subject] ?? 0;
            
            if ($allocCount < $minAllocations) {
                $minAllocations = $allocCount;
                $leastSubject = $subject;
            }
        }
        
        // If no non-least preference subject found
        if (!$leastSubject) {
            foreach ($subjectAllocations as $alloc) {
                $subject = $alloc['subject'];
                if (in_array($subject, $leastPrefSubjects, true)) {
                    continue;
                }
                
                $allocCount = $subjectUsageWeekly[$subject] ?? 0;
                if ($allocCount < $minAllocations) {
                    $minAllocations = $allocCount;
                    $leastSubject = $subject;
                }
            }
        }
        
        return $leastSubject;
    }
}
?>