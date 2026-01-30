<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_section']) && isset($_POST['data'])) {
    $section = $_POST['save_section'];
    $data = $_POST['data'];

    $conn = new mysqli("localhost", "root", "", "myproject");
    if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

    // Clean old entries for that section
    $conn->query("DELETE FROM final_timetable WHERE section = '$section'");

    // Get subject ↔ faculty mapping
    $subjectFacultyMap = [];
    $res = $conn->query("SELECT subject, employee_name, section_1, section_2, section_3 FROM subject_allocate");
    while ($row = $res->fetch_assoc()) {
        for ($i = 1; $i <= 3; $i++) {
            if (trim($row["section_$i"]) === $section) {
                $subjectFacultyMap[$row['subject']] = $row['employee_name'];
                break;
            }
        }
    }

    // Lab ↔ faculty mapping
    $labFacultyMap = [];
    $res = $conn->query("SELECT lab, employee_name, section_1, section_2, section_3 FROM lab_allocate");
    while ($row = $res->fetch_assoc()) {
        for ($i = 1; $i <= 3; $i++) {
            if (trim($row["section_$i"]) === $section) {
                $labFacultyMap[$row['lab']] = $row['employee_name'];
                break;
            }
        }
    }

    // Special hour ↔ faculty mapping
    $specialFacultyMap = [];
    $res = $conn->query("SELECT special_hour, employee_name, section_1, section_2, section_3 FROM special_hours_allocate");
    while ($row = $res->fetch_assoc()) {
        for ($i = 1; $i <= 3; $i++) {
            if (trim($row["section_$i"]) === $section) {
                $specialFacultyMap[strtoupper($row['special_hour'])] = $row['employee_name'];
                break;
            }
        }
    }

    // Insert each day's data
    foreach ($data as $day => $hours) {
        $hourValues = [];
        $facultyCount = [];

        for ($i = 1; $i <= 7; $i++) {
            $key = "hour$i";
            $val = $conn->real_escape_string($hours[$key] ?? '');
            $hourValues[] = "'$val'";

            $fac = null;

            // Find subject faculty
            foreach ($subjectFacultyMap as $sub => $f) {
                if (strpos($val, $sub) !== false) {
                    $fac = $f;
                    break;
                }
            }

            // Lab faculty
            if (!$fac) {
                foreach ($labFacultyMap as $lab => $f) {
                    if (strpos($val, $lab) !== false) {
                        $fac = $f;
                        break;
                    }
                }
            }

            // Special hour faculty
            if (!$fac) {
                $up = strtoupper($val);
                if (isset($specialFacultyMap[$up])) {
                    $fac = $specialFacultyMap[$up];
                }
            }

            if ($fac) {
                $facultyCount[$fac] = ($facultyCount[$fac] ?? 0) + 1;
            }
        }

        // Pick the most frequent faculty name
        $fname = 'AUTO GENERATED';
        if (!empty($facultyCount)) {
            arsort($facultyCount); // highest first
            $fname = array_key_first($facultyCount);
        }

        $value_str = implode(',', $hourValues);

        $sql = "INSERT INTO final_timetable (section, fname, day, hour1, hour2, hour3, hour4, hour5, hour6, hour7)
                VALUES ('$section', '$fname', '$day', $value_str)";
        $conn->query($sql);
    }

    echo "<p style='color: green;'>✅ Timetable for section <strong>$section</strong> saved successfully!</p>";
    echo "<a href='select_sections.html'>← Back to timetable</a>";
} else {
    echo "<p style='color: red;'>❌ Invalid submission.</p>";
}
?>
