<?php
// main.php - Main timetable generator file

require_once 'config.php';
require_once 'Database.php';
require_once 'DataLoader.php';
require_once 'Helpers.php';
require_once 'LabAssigner.php';
require_once 'LeastPreferenceAllocator.php';
require_once 'SpecialHoursAssigner.php';
require_once 'SubjectAssigner.php';
require_once 'OutputRenderer.php';
require_once 'DatabaseSaver.php';

// Initialize database
$db = new Database();
$dataLoader = new DataLoader($db);
$dbSaver = new DatabaseSaver($db);

// Handle form actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['save_timetable'])) {
        saveTimetableToDatabase($dbSaver);
    } elseif (isset($_POST['reset_timetable'])) {
        resetTimetableInDatabase($dbSaver);
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    } elseif (isset($_POST['debug_data'])) {
        // Debug mode to see what data will be saved
        global $timetableData;
        $dbSaver->debugTimetableData($timetableData);
        exit();
    }
}

// Load master data
$labRooms = $dataLoader->loadLabRooms();
$facultyList = $dataLoader->loadFacultyList();
$leastPrefSubjects = $dataLoader->loadLeastPreferenceSubjects();
$allSections = $dataLoader->loadAllSections();

// Initialize availability grids
$facultyAvail = TimetableHelpers::initializeAvailability($facultyList);
$sectionAvail = TimetableHelpers::initializeAvailability($allSections);
$roomAvail = TimetableHelpers::initializeAvailability($labRooms);

$facultyHourSection = [];
$timetableData = [];

// Process each year-course-branch combination
$ycbList = $dataLoader->loadYearCourseBranch();

foreach ($ycbList as $ycb) {
    $year = $ycb['year'];
    $course = $ycb['course'];
    $branch = $ycb['branch'];
    
    OutputRenderer::displaySectionHeader($year, $course, $branch);
    
    $sections = $dataLoader->loadSectionsForYCB($year, $course, $branch);
    
    if (empty($sections)) {
        continue;
    }
    
    // Process each section
    foreach ($sections as $sectionKey) {
        [$yDisp, $cDisp, $bDisp, $secDisp] = explode('|', $sectionKey);
        
        // Initialize empty timetable
        $timetable = [];
        foreach (DAYS as $day) {
            for ($h = 1; $h <= HOURS_PER_DAY; $h++) {
                $timetable[$sectionKey][$day]["hour$h"] = "";
            }
        }
        
        // Load section-specific data
        $sectionLabs = $dataLoader->loadLabAllocations($year, $course, $branch, $sectionKey);
        $specialHours = $dataLoader->loadSpecialHours($year, $course, $branch, $sectionKey);
        $subjectAllocations = $dataLoader->loadSubjectAllocations($year, $course, $branch, $sectionKey);
        
        // Build faculty maps
        $subjectFacultyMap = [];
        $labFacultyMap = [];
        $specialFacultyMap = [];
        
        foreach ($subjectAllocations as $alloc) {
            $subjectFacultyMap[$alloc['subject']] = $alloc['faculty'];
        }
        
        foreach ($sectionLabs as $lab) {
            $labFacultyMap[$lab['lab_name']] = $lab['faculty'];
        }
        
        // Initialize subject usage tracking
        $subjectUsageWeekly = [];
        foreach ($subjectAllocations as $alloc) {
            $subjectUsageWeekly[$alloc['subject']] = 0;
        }
        
        // === TIMETABLE GENERATION STEPS ===
        
        // 1. Assign Labs
        $labFixedSession = LabAssigner::assignLabs(
            $sectionKey, $sectionLabs, $timetable, $roomAvail,
            $facultyAvail, $facultyHourSection, $sectionAvail, $labRooms
        );
        
        // 2. Assign Special Hours
        SpecialHoursAssigner::assign(
            $sectionKey, $specialHours, $timetable,
            $facultyHourSection, $facultyAvail, $sectionAvail,
            $specialFacultyMap
        );
        
        // 3. Allocate Least Preference Subjects (exactly 4 times)
        LeastPreferenceAllocator::allocate(
            $sectionKey, $timetable, $facultyHourSection,
            $facultyAvail, $sectionAvail, $subjectUsageWeekly,
            $subjectAllocations, $leastPrefSubjects
        );
        
        // 4. Main Theory Allocation
        SubjectAssigner::allocateTheory(
            $sectionKey, $subjectAllocations, $timetable,
            $facultyHourSection, $facultyAvail, $sectionAvail,
            $subjectUsageWeekly, $leastPrefSubjects
        );
        
        // 5. Gap Filling
        SubjectAssigner::fillGaps(
            $sectionKey, $subjectAllocations, $timetable,
            $facultyHourSection, $facultyAvail, $sectionAvail,
            $subjectUsageWeekly, $leastPrefSubjects
        );
        
        // 6. Final Fallback
        SubjectAssigner::assignFinalFallback(
            $sectionKey, $subjectAllocations, $timetable,
            $facultyHourSection, $facultyAvail, $sectionAvail,
            $subjectUsageWeekly, $leastPrefSubjects
        );
        
        // Store timetable data for saving
        $timetableData[$sectionKey] = [
            'timetable' => $timetable[$sectionKey],
            'year' => $yDisp,
            'course' => $cDisp,
            'branch' => $bDisp,
            'section' => $secDisp,
            'subjectFacultyMap' => $subjectFacultyMap,
            'labFacultyMap' => $labFacultyMap,
            'specialFacultyMap' => $specialFacultyMap
        ];
        
        // Display timetable
        OutputRenderer::displaySectionTimetable($sectionKey, $timetable);
        OutputRenderer::displayFacultyMapping($subjectFacultyMap, $labFacultyMap, $specialFacultyMap);
    }
}

// Display action buttons (with debug option)
echo '<form method="post" style="margin: 20px 0;">';
echo '<input type="submit" name="save_timetable" value="Save Timetable to Database" 
       style="padding: 10px 20px; margin-right: 10px; background-color: #4CAF50; 
       color: white; border: none; border-radius: 4px; cursor: pointer;">';
echo '<input type="submit" name="reset_timetable" value="Reset/Shuffle Timetable" 
       style="padding: 10px 20px; margin-right: 10px; background-color: #f44336; color: white; 
       border: none; border-radius: 4px; cursor: pointer;">';
echo '<input type="submit" name="debug_data" value="Debug Data" 
       style="padding: 10px 20px; background-color: #2196F3; color: white; 
       border: none; border-radius: 4px; cursor: pointer;">';
echo '</form>';

// Close database connection
$db->close();

/**
 * Save timetable to database
 */
function saveTimetableToDatabase($dbSaver) {
    global $timetableData;
    
    try {
        $dbSaver->saveTimetable($timetableData);
        OutputRenderer::displaySuccessMessage("Timetable saved to database successfully!");
    } catch (Exception $e) {
        OutputRenderer::displayErrorMessage("Error saving timetable: " . $e->getMessage());
    }
}

/**
 * Reset timetable in database
 */
function resetTimetableInDatabase($dbSaver) {
    try {
        $dbSaver->resetTimetable();
        OutputRenderer::displaySuccessMessage("Timetable reset successfully! The page will refresh to generate a new timetable.");
    } catch (Exception $e) {
        OutputRenderer::displayErrorMessage("Error resetting timetable: " . $e->getMessage());
    }
}
?>